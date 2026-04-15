<?php

namespace App\Http\Controllers;

use Barryvdh\DomPDF\Facade\Pdf;
use App\Models\Classroom;
use App\Models\ProjectAssignment;
use App\Models\ProjectPreference;
use App\Models\ProjectWeek;
use App\Models\ProjectWeekDraftGroup;
use App\Models\ProjectWeekDraftGroupMember;
use App\Models\ProjectWeekGroupDraft;
use App\Models\ProjectWeekPublishedGroup;
use App\Models\ProjectWeekPublishedGroupMember;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class TeacherProjectWeekController extends Controller
{
    private const TARGET_FRONTEND_PER_GROUP = 1;
    private const TARGET_BACKEND_PER_GROUP = 1;

    public function overview(): Response
    {
        return Inertia::render('Teacher/Overview', [
            'metrics' => $this->metrics(),
            'recentProjectWeeks' => ProjectWeek::query()
                ->withCount(['assignments', 'publishedGroups'])
                ->orderByDesc('start_date')
                ->limit(5)
                ->get(['id', 'name', 'start_date', 'end_date', 'is_published']),
        ]);
    }

    public function index(): Response
    {
        $projectWeeks = ProjectWeek::query()
            ->withCount(['assignments', 'publishedGroups'])
            ->orderByDesc('start_date')
            ->get([
                'id',
                'name',
                'description',
                'client_name',
                'start_date',
                'end_date',
                'is_published',
                'published_at',
            ]);

        return Inertia::render('Teacher/ProjectWeeks/Index', [
            'projectWeeks' => $projectWeeks,
            'metrics' => $this->metrics(),
        ]);
    }

    public function classesIndex(): Response
    {
        $classes = Classroom::query()
            ->withCount('users')
            ->orderBy('name')
            ->get(['id', 'name', 'slug']);

        return Inertia::render('Teacher/Classes/Index', [
            'classes' => $classes,
            'metrics' => $this->metrics(),
        ]);
    }

    public function studentsIndex(): Response
    {
        $search = trim((string) request()->query('search', ''));
        $classId = request()->query('class_id');

        $studentsPaginator = User::query()
            ->where('is_teacher', false)
            ->with('classroom:id,name')
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($builder) use ($search): void {
                    $builder
                        ->where('name', 'like', '%'.$search.'%')
                        ->orWhere('email', 'like', '%'.$search.'%')
                        ->orWhere('student_number', 'like', '%'.$search.'%');
                });
            })
            ->when(is_numeric($classId), fn ($query) => $query->where('class_id', (int) $classId))
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        $students = $studentsPaginator
            ->getCollection()
            ->map(fn (User $student): array => [
                'id' => $student->id,
                'name' => $student->name,
                'email' => $student->email,
                'student_number' => $student->student_number,
                'developer_type' => $student->developer_type,
                'class_id' => $student->class_id,
                'class_name' => $student->classroom?->name,
            ]);

        return Inertia::render('Teacher/Students/Index', [
            'students' => $students->values(),
            'pagination' => [
                'current_page' => $studentsPaginator->currentPage(),
                'last_page' => $studentsPaginator->lastPage(),
                'per_page' => $studentsPaginator->perPage(),
                'total' => $studentsPaginator->total(),
            ],
            'filters' => [
                'search' => $search,
                'class_id' => is_numeric($classId) ? (string) $classId : '',
            ],
            'classes' => Classroom::query()->orderBy('name')->get(['id', 'name']),
            'developerTypes' => array_values(config('onboarding.developer_types', [])),
            'metrics' => $this->metrics(),
        ]);
    }

    public function teachersIndex(): Response
    {
        $teachers = User::query()
            ->where('is_teacher', true)
            ->orderBy('name')
            ->get(['id', 'name', 'email'])
            ->map(fn (User $teacher): array => [
                'id' => $teacher->id,
                'name' => $teacher->name,
                'email' => $teacher->email,
            ]);

        return Inertia::render('Teacher/Teachers/Index', [
            'teachers' => $teachers->values(),
            'metrics' => $this->metrics(),
        ]);
    }

    public function storeTeacher(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:users,email'],
        ]);

        User::query()->create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'student_number' => 'teacher-'.Str::lower(Str::random(10)),
            'password' => Str::random(32),
            'is_teacher' => true,
            'onboarding_completed_at' => now(),
        ]);

        return back()->with('status', 'Docent aangemaakt.');
    }

    public function storeStudent(Request $request): RedirectResponse
    {
        $developerTypes = array_values(config('onboarding.developer_types', []));
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:users,email'],
            'student_number' => ['required', 'string', 'max:50', 'unique:users,student_number'],
            'developer_type' => ['required', 'string', Rule::in($developerTypes)],
            'class_id' => ['required', 'integer', 'exists:classes,id'],
            'password' => ['required', 'string', 'min:8'],
        ]);

        User::query()->create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'student_number' => $validated['student_number'],
            'developer_type' => $validated['developer_type'],
            'class_id' => (int) $validated['class_id'],
            'password' => $validated['password'],
            'is_teacher' => false,
            'onboarding_completed_at' => now(),
        ]);

        return back()->with('status', 'Student aangemaakt.');
    }

    public function updateStudent(Request $request, User $student): RedirectResponse
    {
        abort_if($student->is_teacher, 404);

        $developerTypes = array_values(config('onboarding.developer_types', []));
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique('users', 'email')->ignore($student->id)],
            'student_number' => ['required', 'string', 'max:50', Rule::unique('users', 'student_number')->ignore($student->id)],
            'developer_type' => ['required', 'string', Rule::in($developerTypes)],
            'class_id' => ['required', 'integer', 'exists:classes,id'],
            'password' => ['nullable', 'string', 'min:8'],
        ]);

        $student->fill([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'student_number' => $validated['student_number'],
            'developer_type' => $validated['developer_type'],
            'class_id' => (int) $validated['class_id'],
        ]);

        if (filled($validated['password'] ?? null)) {
            $student->password = $validated['password'];
        }

        $student->save();

        return back()->with('status', 'Student bijgewerkt.');
    }

    public function storeWeek(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string'],
            'client_name' => ['required', 'string', 'max:255'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'grouping_mode' => ['required', 'string', Rule::in([
                ProjectWeek::GROUPING_MODE_TEACHER_MANAGED,
                ProjectWeek::GROUPING_MODE_STUDENT_SELF_SERVICE,
            ])],
            'self_group_max_students' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);
        if ($validated['grouping_mode'] === ProjectWeek::GROUPING_MODE_TEACHER_MANAGED) {
            $validated['self_group_max_students'] = null;
        }

        ProjectWeek::query()->create($validated);

        return back()->with('status', 'Projectweek aangemaakt.');
    }

    public function updateWeek(Request $request, ProjectWeek $projectWeek): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string'],
            'client_name' => ['required', 'string', 'max:255'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'grouping_mode' => ['required', 'string', Rule::in([
                ProjectWeek::GROUPING_MODE_TEACHER_MANAGED,
                ProjectWeek::GROUPING_MODE_STUDENT_SELF_SERVICE,
            ])],
            'self_group_max_students' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);
        if ($validated['grouping_mode'] === ProjectWeek::GROUPING_MODE_TEACHER_MANAGED) {
            $validated['self_group_max_students'] = null;
        }

        $projectWeek->update($validated);

        return back()->with('status', 'Projectweek bijgewerkt.');
    }

    public function destroyWeek(ProjectWeek $projectWeek): RedirectResponse
    {
        $projectWeek->delete();

        return back()->with('status', 'Projectweek verwijderd.');
    }

    public function show(ProjectWeek $projectWeek): Response
    {
        $projectWeek->load('assignments');
        $projectWeek->load([
            'publishedGroups.members.user:id,name,email,developer_type',
            'publishedGroups.assignment:id,name,max_students',
            'publishedGroups.creator:id,name',
        ]);

        $draft = ProjectWeekGroupDraft::query()
            ->where('project_week_id', $projectWeek->id)
            ->with([
                'groups.assignment:id,name,max_students',
                'groups.members.user:id,name,email,developer_type,class_id',
                'groups.members.user.classroom:id,name',
            ])
            ->first();

        $students = $this->studentsForWeek($projectWeek);
        $preferenceStats = $this->preferenceCountsForWeek($projectWeek);

        return Inertia::render('Teacher/ProjectWeeks/Show', [
            'projectWeek' => [
                'id' => $projectWeek->id,
                'name' => $projectWeek->name,
                'description' => $projectWeek->description,
                'client_name' => $projectWeek->client_name,
                'start_date' => $projectWeek->start_date?->toDateString(),
                'end_date' => $projectWeek->end_date?->toDateString(),
                'is_published' => $projectWeek->is_published,
                'grouping_mode' => $projectWeek->grouping_mode,
                'self_group_max_students' => $projectWeek->self_group_max_students,
                'assignments' => $projectWeek->assignments->map(fn (ProjectAssignment $assignment): array => [
                    'id' => $assignment->id,
                    'name' => $assignment->name,
                    'description' => $assignment->description,
                    'contact_person' => $assignment->contact_person,
                    'max_students' => $assignment->max_students,
                    'attachments' => $this->normalizeAttachments($assignment->attachments),
                ]),
            ],
            'stats' => [
                'preferences_per_assignment' => $preferenceStats,
                'students_without_preference' => $this->studentsWithoutPreferenceCount($projectWeek, $students->pluck('id')->all()),
            ],
            'students' => $students,
            'classes' => Classroom::query()->orderBy('name')->get(['id', 'name']),
            'draft' => $draft ? $this->serializeDraft($draft) : null,
            'selfServiceGroups' => $projectWeek->publishedGroups->map(fn (ProjectWeekPublishedGroup $group): array => [
                'id' => $group->id,
                'name' => $group->name,
                'assignment_name' => $group->assignment?->name,
                'created_by_name' => $group->creator?->name,
                'members' => $group->members->map(fn (ProjectWeekPublishedGroupMember $member): array => [
                    'id' => $member->user_id,
                    'name' => $member->user?->name,
                    'email' => $member->user?->email,
                ])->values(),
            ])->values(),
        ]);
    }

    public function storeAssignment(Request $request, ProjectWeek $projectWeek): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string'],
            'contact_person' => ['nullable', 'string', 'max:255'],
            'max_students' => ['required', 'integer', 'min:1', 'max:100'],
            'attachments' => ['nullable', 'array'],
            'attachments.*' => ['file', 'max:10240'],
        ]);

        $uploadedAttachments = $this->storeUploadedAttachments($request);

        $projectWeek->assignments()->create([
            ...$validated,
            'attachments' => $uploadedAttachments,
        ]);

        return back()->with('status', 'Opdracht toegevoegd.');
    }

    public function updateAssignment(Request $request, ProjectWeek $projectWeek, ProjectAssignment $assignment): RedirectResponse
    {
        abort_unless($assignment->project_week_id === $projectWeek->id, 404);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string'],
            'contact_person' => ['nullable', 'string', 'max:255'],
            'max_students' => ['required', 'integer', 'min:1', 'max:100'],
            'attachments' => ['nullable', 'array'],
            'attachments.*' => ['file', 'max:10240'],
        ]);

        $existingAttachments = $this->sanitizeStoredAttachments($assignment->attachments);
        $uploadedAttachments = $this->storeUploadedAttachments($request);

        $assignment->update([
            ...$validated,
            'attachments' => [...$existingAttachments, ...$uploadedAttachments],
        ]);

        return back()->with('status', 'Opdracht bijgewerkt.');
    }

    public function generateDraft(ProjectWeek $projectWeek): RedirectResponse
    {
        $validated = request()->validate([
            'class_ids' => ['required', 'array', 'min:1'],
            'class_ids.*' => ['integer', 'exists:classes,id'],
        ]);

        $selectedClassIds = collect($validated['class_ids'])
            ->map(fn (mixed $classId): int => (int) $classId)
            ->unique()
            ->values()
            ->all();

        $students = User::query()
            ->where('is_teacher', false)
            ->whereIn('class_id', $selectedClassIds)
            ->with('classroom:id,name')
            ->orderBy('name')
            ->get(['id', 'name', 'email', 'developer_type', 'class_id']);

        $usedClassFallback = false;
        if ($students->isEmpty()) {
            $students = User::query()
                ->where('is_teacher', false)
                ->with('classroom:id,name')
                ->orderBy('name')
                ->get(['id', 'name', 'email', 'developer_type', 'class_id']);
            $usedClassFallback = true;
        }
        $studentIds = $students->pluck('id')->all();

        $usedFallback = false;
        $preferenceOverrides = 0;
        $extraGroupsCreated = 0;

        DB::transaction(function () use ($projectWeek, $studentIds, $students, &$usedFallback, &$preferenceOverrides, &$extraGroupsCreated): void {
            $draft = ProjectWeekGroupDraft::query()->updateOrCreate(
                ['project_week_id' => $projectWeek->id],
                ['generated_at' => now()],
            );

            ProjectWeekDraftGroupMember::query()
                ->whereIn('project_week_draft_group_id', $draft->groups()->pluck('id'))
                ->delete();
            $draft->groups()->delete();

            $assignments = $projectWeek->assignments()->get(['id', 'name', 'max_students'])->keyBy('id');
            $groupsByAssignment = [];

            $studentProfiles = $students
                ->keyBy('id')
                ->map(
                    fn (User $student): array => [
                        'developer_type' => $this->normalizeDeveloperType($student->developer_type),
                    ],
                )
                ->all();
            $groupStates = [];

            if ($assignments->isEmpty()) {
                $unassigned = ProjectWeekDraftGroup::query()->firstOrCreate([
                    'project_week_group_draft_id' => $draft->id,
                    'project_assignment_id' => null,
                    'name' => 'Nog niet ingedeeld',
                ]);
                foreach (collect($studentIds)->shuffle()->all() as $studentId) {
                    $unassigned->members()->create(['user_id' => $studentId]);
                }

                return;
            }

            $preferencesByStudent = ProjectPreference::query()
                ->where('project_week_id', $projectWeek->id)
                ->whereIn('user_id', $studentIds)
                ->orderBy('rank')
                ->get(['user_id', 'project_assignment_id', 'rank'])
                ->groupBy('user_id');

            $preferenceDemand = ProjectPreference::query()
                ->selectRaw('project_assignment_id, count(*) as total_preferences')
                ->where('project_week_id', $projectWeek->id)
                ->whereIn('user_id', $studentIds)
                ->whereIn('project_assignment_id', $assignments->keys())
                ->groupBy('project_assignment_id')
                ->pluck('total_preferences', 'project_assignment_id');

            $groupCountByAssignment = [];
            $capacityByAssignment = [];

            foreach ($assignments as $assignment) {
                $maxStudents = max(1, (int) $assignment->max_students);
                $groupsByAssignment[$assignment->id] = [];
                $groupCountByAssignment[$assignment->id] = 0;
                $capacityByAssignment[$assignment->id] = 0;

                $group = ProjectWeekDraftGroup::query()->create([
                    'project_week_group_draft_id' => $draft->id,
                    'project_assignment_id' => $assignment->id,
                    'name' => $assignment->name.' - Groep 1',
                ]);

                $groupsByAssignment[$assignment->id][] = $group;
                $groupStates[$group->id] = [
                    'group_id' => $group->id,
                    'assignment_id' => $assignment->id,
                    'max_students' => $maxStudents,
                    'members' => [],
                ];
                $groupCountByAssignment[$assignment->id] = 1;
                $capacityByAssignment[$assignment->id] = $maxStudents;
            }

            $totalCapacity = array_sum($capacityByAssignment);
            while ($totalCapacity < count($studentIds)) {
                $nextAssignmentId = collect($assignments->keys())
                    ->sortBy(function (int $assignmentId) use ($groupCountByAssignment, $preferenceDemand): array {
                        return [
                            $groupCountByAssignment[$assignmentId] ?? 0,
                            -((int) ($preferenceDemand[$assignmentId] ?? 0)),
                            random_int(0, 1000),
                        ];
                    })
                    ->first();

                if (! is_int($nextAssignmentId)) {
                    break;
                }

                $assignment = $assignments[$nextAssignmentId];
                $nextGroupNumber = ($groupCountByAssignment[$nextAssignmentId] ?? 0) + 1;
                $group = ProjectWeekDraftGroup::query()->create([
                    'project_week_group_draft_id' => $draft->id,
                    'project_assignment_id' => $nextAssignmentId,
                    'name' => $assignment->name.' - Groep '.$nextGroupNumber,
                ]);

                $groupsByAssignment[$nextAssignmentId][] = $group;
                $groupStates[$group->id] = [
                    'group_id' => $group->id,
                    'assignment_id' => $nextAssignmentId,
                    'max_students' => max(1, (int) $assignment->max_students),
                    'members' => [],
                ];
                $groupCountByAssignment[$nextAssignmentId] = $nextGroupNumber;
                $capacityByAssignment[$nextAssignmentId] += max(1, (int) $assignment->max_students);
                $totalCapacity += max(1, (int) $assignment->max_students);
                $extraGroupsCreated++;
            }

            $assignedCountByAssignment = collect($assignments->keys())->mapWithKeys(
                fn (int $assignmentId): array => [$assignmentId => 0],
            )->all();

            $studentOrder = collect($studentIds)->shuffle()->values();
            foreach ($studentOrder as $studentId) {
                $studentPreferredAssignments = collect($preferencesByStudent->get($studentId, collect()))
                    ->sortBy('rank')
                    ->pluck('project_assignment_id')
                    ->map(fn (mixed $assignmentId): int => (int) $assignmentId)
                    ->filter(fn (int $assignmentId): bool => isset($groupsByAssignment[$assignmentId]))
                    ->values()
                    ->all();

                $targetAssignmentId = $this->pickAssignmentForStudent(
                    $studentPreferredAssignments,
                    $groupsByAssignment,
                    $groupStates,
                    $assignedCountByAssignment,
                );

                if ($targetAssignmentId === null) {
                    $targetAssignmentId = $this->pickAssignmentForStudent(
                        [],
                        $groupsByAssignment,
                        $groupStates,
                        $assignedCountByAssignment,
                    );
                    if ($targetAssignmentId !== null && count($studentPreferredAssignments) > 0) {
                        $preferenceOverrides++;
                    }
                }

                $targetGroupId = null;
                if ($targetAssignmentId !== null) {
                    $assignmentGroupIds = collect($groupsByAssignment[$targetAssignmentId] ?? [])
                        ->map(fn (ProjectWeekDraftGroup $group): int => $group->id)
                        ->all();

                    $targetGroupId = $this->pickBestGroupForStudent(
                        $studentId,
                        $assignmentGroupIds,
                        $groupStates,
                        $studentProfiles,
                        true,
                    );
                }

                if ($targetGroupId === null) {
                    $unassigned = ProjectWeekDraftGroup::query()->firstOrCreate([
                        'project_week_group_draft_id' => $draft->id,
                        'project_assignment_id' => null,
                        'name' => 'Nog niet ingedeeld',
                    ]);
                    $unassigned->members()->create(['user_id' => $studentId]);
                    continue;
                }

                $targetGroup = collect($groupsByAssignment)
                    ->flatten(1)
                    ->first(
                    fn (ProjectWeekDraftGroup $group): bool => $group->id === $targetGroupId,
                    );

                if (! $targetGroup instanceof ProjectWeekDraftGroup) {
                    continue;
                }

                $targetGroup->members()->create(['user_id' => $studentId]);
                $groupStates[$targetGroupId]['members'][] = $studentId;
                $assignedCountByAssignment[$groupStates[$targetGroupId]['assignment_id']]++;

                if ($this->groupNeedsFallback($groupStates[$targetGroupId], $studentProfiles)) {
                    $usedFallback = true;
                }
            }

            foreach ($groupStates as $groupState) {
                if ($this->groupNeedsFallback($groupState, $studentProfiles)) {
                    $usedFallback = true;
                    break;
                }
            }
        });

        $redirect = back()->with('status', 'Conceptgroepjes random gegenereerd.');
        if (count($studentIds) === 0) {
            $redirect->with(
                'warning',
                'Er zijn geen studenten gevonden in de geselecteerde klassen. Lege conceptgroepen zijn aangemaakt.',
            );
        }
        $warnings = [];
        if ($usedClassFallback && count($studentIds) > 0) {
            $warnings[] = 'Geen studenten gevonden in de gekozen klassen; generator heeft alle beschikbare studenten gebruikt.';
        }
        if ($extraGroupsCreated > 0) {
            $warnings[] = $extraGroupsCreated.' extra groep(en) zijn automatisch toegevoegd voor eerlijke verdeling.';
        } else {
            $warnings[] = 'Per opdracht is minimaal 1 basisgroep aangemaakt.';
        }
        if ($preferenceOverrides > 0) {
            $warnings[] = $preferenceOverrides.' student(en) zijn buiten voorkeur geplaatst om de verdeling eerlijk te houden.';
        }
        if ($usedFallback) {
            $warnings[] = 'Niet alle groepen konden aan de doelmix (1 frontend + 1 backend) voldoen. Best-effort verdeling toegepast.';
        }
        if (count($warnings) > 0) {
            $redirect->with('warning', implode(' ', $warnings));
        }

        return $redirect;
    }

    public function fillSelfServiceGroups(ProjectWeek $projectWeek): RedirectResponse
    {
        if ($projectWeek->grouping_mode !== ProjectWeek::GROUPING_MODE_STUDENT_SELF_SERVICE) {
            abort(403);
        }

        $validated = request()->validate([
            'class_ids' => ['required', 'array', 'min:1'],
            'class_ids.*' => ['integer', 'exists:classes,id'],
        ]);

        $selectedClassIds = collect($validated['class_ids'])
            ->map(fn (mixed $classId): int => (int) $classId)
            ->unique()
            ->values()
            ->all();

        $students = User::query()
            ->where('is_teacher', false)
            ->whereIn('class_id', $selectedClassIds)
            ->with('classroom:id,name')
            ->orderBy('name')
            ->get(['id', 'name', 'email', 'developer_type', 'class_id']);

        $usedClassFallback = false;
        if ($students->isEmpty()) {
            $students = User::query()
                ->where('is_teacher', false)
                ->with('classroom:id,name')
                ->orderBy('name')
                ->get(['id', 'name', 'email', 'developer_type', 'class_id']);
            $usedClassFallback = true;
        }

        $allStudentIds = $students->pluck('id')->all();
        if (count($allStudentIds) === 0) {
            return back()->with('warning', 'Er zijn geen studenten gevonden om te verwerken.');
        }

        $alreadyAssignedIds = ProjectWeekPublishedGroupMember::query()
            ->whereIn('user_id', $allStudentIds)
            ->whereHas('group', fn ($query) => $query->where('project_week_id', $projectWeek->id))
            ->pluck('user_id')
            ->all();

        $remainingStudents = $students
            ->filter(fn (User $student): bool => ! in_array($student->id, $alreadyAssignedIds, true))
            ->values();

        if ($remainingStudents->isEmpty()) {
            return back()->with('status', 'Iedereen heeft al een groepje. Er is niets aangepast.');
        }

        $assignments = $projectWeek->assignments()->get(['id', 'name', 'max_students'])->keyBy('id');
        if ($assignments->isEmpty()) {
            return back()->with('warning', 'Er zijn geen opdrachten beschikbaar om groepjes mee aan te vullen.');
        }

        $placedCount = 0;
        $createdGroups = 0;
        $unplacedCount = 0;

        DB::transaction(function () use (
            $projectWeek,
            $remainingStudents,
            $assignments,
            &$placedCount,
            &$createdGroups,
            &$unplacedCount
        ): void {
            $existingGroups = ProjectWeekPublishedGroup::query()
                ->where('project_week_id', $projectWeek->id)
                ->whereNotNull('project_assignment_id')
                ->with('members:id,project_week_published_group_id,user_id')
                ->get();

            $groupsByAssignment = [];
            foreach ($existingGroups as $group) {
                if ($group->project_assignment_id === null) {
                    continue;
                }
                if (! isset($groupsByAssignment[$group->project_assignment_id])) {
                    $groupsByAssignment[$group->project_assignment_id] = [];
                }
                $groupsByAssignment[$group->project_assignment_id][] = $group;
            }

            foreach ($remainingStudents as $student) {
                $targetGroup = null;

                foreach ($assignments as $assignment) {
                    $assignmentId = (int) $assignment->id;
                    $candidateGroups = $groupsByAssignment[$assignmentId] ?? [];

                    foreach ($candidateGroups as $group) {
                        $capacity = $projectWeek->self_group_max_students !== null
                            ? max(1, (int) $projectWeek->self_group_max_students)
                            : max(1, (int) $assignment->max_students);
                        if ($group->members->count() < $capacity) {
                            $targetGroup = $group;
                            break 2;
                        }
                    }
                }

                if (! $targetGroup instanceof ProjectWeekPublishedGroup) {
                    /** @var ProjectAssignment|null $fallbackAssignment */
                    $fallbackAssignment = $assignments->sortBy('id')->first();
                    if (! $fallbackAssignment instanceof ProjectAssignment) {
                        $unplacedCount++;
                        continue;
                    }

                    $existingCount = ProjectWeekPublishedGroup::query()
                        ->where('project_week_id', $projectWeek->id)
                        ->where('project_assignment_id', $fallbackAssignment->id)
                        ->count();

                    $targetGroup = ProjectWeekPublishedGroup::query()->create([
                        'project_week_id' => $projectWeek->id,
                        'project_assignment_id' => $fallbackAssignment->id,
                        'name' => $fallbackAssignment->name.' - Groep '.($existingCount + 1),
                        'created_by_user_id' => null,
                    ]);
                    $targetGroup->setRelation('members', collect());
                    $groupsByAssignment[$fallbackAssignment->id][] = $targetGroup;
                    $createdGroups++;
                }

                $targetGroup->members()->create([
                    'user_id' => $student->id,
                ]);
                $targetGroup->members->push(
                    new ProjectWeekPublishedGroupMember([
                        'user_id' => $student->id,
                        'project_week_published_group_id' => $targetGroup->id,
                    ]),
                );
                $placedCount++;
            }
        });

        $messages = [];
        $messages[] = $placedCount.' student(en) zonder groep zijn toegevoegd.';
        if ($createdGroups > 0) {
            $messages[] = $createdGroups.' nieuwe self-service groep(en) zijn aangemaakt.';
        }
        if ($unplacedCount > 0) {
            $messages[] = $unplacedCount.' student(en) konden niet geplaatst worden.';
        }

        $redirect = back()->with('status', implode(' ', $messages));
        if ($usedClassFallback) {
            $redirect->with(
                'warning',
                'Geen studenten gevonden in de gekozen klassen; alle beschikbare studenten zijn gecontroleerd.',
            );
        }

        return $redirect;
    }

    /**
     * @param array<int, int> $preferredAssignmentIds
     * @param array<int, array<int, ProjectWeekDraftGroup>> $groupsByAssignment
     * @param array<int, array{group_id: int, assignment_id: int, max_students: int, members: array<int, int>}> $groupStates
     * @param array<int, int> $assignedCountByAssignment
     */
    private function pickAssignmentForStudent(
        array $preferredAssignmentIds,
        array $groupsByAssignment,
        array $groupStates,
        array $assignedCountByAssignment,
    ): ?int {
        $candidateAssignments = count($preferredAssignmentIds) > 0
            ? $preferredAssignmentIds
            : array_keys($groupsByAssignment);

        $scored = collect($candidateAssignments)
            ->map(fn (int $assignmentId): int => (int) $assignmentId)
            ->filter(fn (int $assignmentId): bool => isset($groupsByAssignment[$assignmentId]))
            ->filter(function (int $assignmentId) use ($groupsByAssignment, $groupStates): bool {
                return collect($groupsByAssignment[$assignmentId])
                    ->contains(fn (ProjectWeekDraftGroup $group): bool => count($groupStates[$group->id]['members']) < $groupStates[$group->id]['max_students']);
            })
            ->map(function (int $assignmentId) use ($groupsByAssignment, $assignedCountByAssignment): array {
                $groupCount = max(1, count($groupsByAssignment[$assignmentId]));
                $loadScore = ($assignedCountByAssignment[$assignmentId] ?? 0) / $groupCount;

                return [
                    'assignment_id' => $assignmentId,
                    'score' => (int) floor($loadScore * 1000) + random_int(0, 5),
                ];
            })
            ->sortBy('score')
            ->first();

        return is_array($scored) ? (int) $scored['assignment_id'] : null;
    }

    public function storeDraftGroup(Request $request, ProjectWeek $projectWeek): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'project_assignment_id' => ['nullable', 'integer', 'exists:project_assignments,id'],
        ]);

        $draft = ProjectWeekGroupDraft::query()->firstOrCreate([
            'project_week_id' => $projectWeek->id,
        ]);

        if ($validated['project_assignment_id'] !== null) {
            $assignment = $projectWeek->assignments()->findOrFail($validated['project_assignment_id']);
            $validated['project_assignment_id'] = $assignment->id;
        }

        ProjectWeekDraftGroup::query()->create([
            'project_week_group_draft_id' => $draft->id,
            'project_assignment_id' => $validated['project_assignment_id'],
            'name' => $validated['name'],
        ]);

        return back()->with('status', 'Groep toegevoegd.');
    }

    public function moveDraftMember(Request $request, ProjectWeek $projectWeek): RedirectResponse
    {
        $draft = ProjectWeekGroupDraft::query()->where('project_week_id', $projectWeek->id)->first();
        if ($draft === null) {
            return back()->withErrors([
                'move_member' => 'Genereer eerst conceptgroepjes voordat je studenten verplaatst.',
            ]);
        }

        $draftGroupIds = $draft->groups()->pluck('id');
        if ($draftGroupIds->isEmpty()) {
            return back()->withErrors([
                'move_member' => 'Er zijn nog geen groepen beschikbaar om te verplaatsen.',
            ]);
        }

        $allowedStudentIds = User::query()
            ->where('is_teacher', false)
            ->pluck('id')
            ->all();
        if (count($allowedStudentIds) === 0) {
            return back()->withErrors([
                'move_member' => 'Er zijn geen geldige studenten om te verplaatsen.',
            ]);
        }

        $validated = $request->validate([
            'user_id' => ['required', 'integer', Rule::in($allowedStudentIds)],
            'to_group_id' => ['required', 'integer', 'exists:project_week_draft_groups,id'],
        ]);

        $toGroup = ProjectWeekDraftGroup::query()
            ->where('project_week_group_draft_id', $draft->id)
            ->with('assignment:id,max_students')
            ->findOrFail($validated['to_group_id']);

        ProjectWeekDraftGroupMember::query()
            ->whereIn(
                'project_week_draft_group_id',
                $draft->groups()->pluck('id'),
            )
            ->where('user_id', $validated['user_id'])
            ->delete();

        $toGroup->members()->create(['user_id' => $validated['user_id']]);

        return back()->with('status', 'Student verplaatst.');
    }

    public function searchStudents(Request $request, ProjectWeek $projectWeek): JsonResponse
    {
        $query = trim((string) $request->query('q', ''));

        if (mb_strlen($query) < 2) {
            return response()->json(['students' => []]);
        }

        $students = User::query()
            ->where('is_teacher', false)
            ->where(function ($builder) use ($query): void {
                $builder
                    ->where('name', 'like', '%'.$query.'%')
                    ->orWhere('email', 'like', '%'.$query.'%');
            })
            ->orderBy('name')
            ->limit(10)
            ->get(['id', 'name', 'email', 'developer_type'])
            ->map(
                fn (User $student): array => [
                    'id' => $student->id,
                    'name' => $student->name,
                    'email' => $student->email,
                    'developer_type' => $student->developer_type,
                ],
            );

        return response()->json([
            'students' => $students->values(),
        ]);
    }

    public function storeClass(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:classes,name'],
        ]);

        Classroom::query()->create([
            'name' => $validated['name'],
            'slug' => Str::slug($validated['name']).'-'.Str::lower(Str::random(4)),
        ]);

        return back()->with('status', 'Klas toegevoegd.');
    }

    public function updateClass(Request $request, Classroom $classroom): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('classes', 'name')->ignore($classroom->id)],
        ]);

        $classroom->update([
            'name' => $validated['name'],
            'slug' => Str::slug($validated['name']).'-'.$classroom->id,
        ]);

        return back()->with('status', 'Klas bijgewerkt.');
    }

    public function publish(ProjectWeek $projectWeek): RedirectResponse
    {
        $assignmentCount = $projectWeek->assignments()->count();
        if ($assignmentCount === 0) {
            return back()->withErrors([
                'publish' => 'Voeg eerst minimaal 1 opdracht toe voordat je publiceert.',
            ]);
        }

        if ($projectWeek->grouping_mode === ProjectWeek::GROUPING_MODE_STUDENT_SELF_SERVICE) {
            $projectWeek->update([
                'is_published' => true,
                'published_at' => now(),
            ]);

            return back()->with(
                'status',
                'Projectweek gepubliceerd. Studenten kunnen nu zelf groepjes maken of joinen.',
            );
        }

        $draft = ProjectWeekGroupDraft::query()
            ->where('project_week_id', $projectWeek->id)
            ->with('groups.members')
            ->first();

        $canPublishGroups = false;
        $hasUnassignedMembers = false;
        if ($draft !== null && $draft->groups->isNotEmpty()) {
            $hasAssignedMembers = $draft->groups->contains(
                fn (ProjectWeekDraftGroup $group): bool => $group->members->isNotEmpty(),
            );
            $hasUnassignedMembers = $draft->groups
                ->where('project_assignment_id', null)
                ->contains(fn (ProjectWeekDraftGroup $group): bool => $group->members->isNotEmpty());

            // Sync all assigned groups even if some students are still unassigned.
            $canPublishGroups = $hasAssignedMembers;
        }

        DB::transaction(function () use ($projectWeek, $draft, $canPublishGroups): void {
            if ($canPublishGroups) {
                $projectWeek->publishedGroups()->delete();

                foreach ($draft?->groups ?? [] as $draftGroup) {
                    if ($draftGroup->project_assignment_id === null) {
                        continue;
                    }

                    $publishedGroup = ProjectWeekPublishedGroup::query()->create([
                        'project_week_id' => $projectWeek->id,
                        'project_assignment_id' => $draftGroup->project_assignment_id,
                        'name' => $draftGroup->name,
                    ]);

                    foreach ($draftGroup->members as $member) {
                        $publishedGroup->members()->create([
                            'user_id' => $member->user_id,
                        ]);
                    }
                }
            }

            $projectWeek->update([
                'is_published' => true,
                'published_at' => now(),
            ]);
        });

        $redirect = back()->with('status', 'Projectweek gepubliceerd. Studenten kunnen zich nu inschrijven.');
        if (! $canPublishGroups) {
            $redirect->with(
                'warning',
                'Projectweek is gepubliceerd voor inschrijvingen. Groepen zijn nog niet gepubliceerd omdat de conceptindeling nog niet volledig is.',
            );
        } elseif ($hasUnassignedMembers) {
            $redirect->with(
                'warning',
                'Toegewezen groepen zijn gepubliceerd. Studenten in "Nog niet ingedeeld" zijn niet meegenomen tot ze handmatig zijn geplaatst.',
            );
        }

        return $redirect;
    }

    public function exportPdf(ProjectWeek $projectWeek): HttpResponse
    {
        $projectWeek->load('assignments:id,project_week_id,name,description,contact_person,max_students');
        $exportMode = $projectWeek->grouping_mode;
        $assignmentGroups = collect();
        $unassignedGroups = collect();

        if ($projectWeek->grouping_mode === ProjectWeek::GROUPING_MODE_STUDENT_SELF_SERVICE) {
            $projectWeek->load([
                'publishedGroups.assignment:id,name,max_students',
                'publishedGroups.members.user:id,name,email,developer_type',
            ]);

            $assignmentGroups = $projectWeek->assignments
                ->map(function (ProjectAssignment $assignment) use ($projectWeek): array {
                    $groups = $projectWeek->publishedGroups
                        ->filter(fn (ProjectWeekPublishedGroup $group): bool => $group->project_assignment_id === $assignment->id)
                        ->map(function (ProjectWeekPublishedGroup $group): array {
                            return [
                                'name' => $group->name,
                                'members' => $group->members->map(fn (ProjectWeekPublishedGroupMember $member): array => [
                                    'name' => $member->user?->name,
                                    'email' => $member->user?->email,
                                    'developer_type' => $member->user?->developer_type,
                                ])->values(),
                            ];
                        })
                        ->values();

                    return [
                        'assignment' => $assignment,
                        'groups' => $groups,
                    ];
                })
                ->values();
        } else {
            $draft = ProjectWeekGroupDraft::query()
                ->where('project_week_id', $projectWeek->id)
                ->with([
                    'groups.assignment:id,name,max_students',
                    'groups.members.user:id,name,email,developer_type',
                ])
                ->first();

            $assignmentGroups = $projectWeek->assignments
                ->map(function (ProjectAssignment $assignment) use ($draft): array {
                    $groups = collect($draft?->groups ?? [])
                        ->filter(fn (ProjectWeekDraftGroup $group): bool => $group->project_assignment_id === $assignment->id)
                        ->map(fn (ProjectWeekDraftGroup $group): array => [
                            'name' => $group->name,
                            'members' => $group->members->map(fn (ProjectWeekDraftGroupMember $member): array => [
                                'name' => $member->user?->name,
                                'email' => $member->user?->email,
                                'developer_type' => $member->user?->developer_type,
                            ])->values(),
                        ])
                        ->values();

                    return [
                        'assignment' => $assignment,
                        'groups' => $groups,
                    ];
                })
                ->values();

            $unassignedGroups = collect($draft?->groups ?? [])
                ->filter(fn (ProjectWeekDraftGroup $group): bool => $group->project_assignment_id === null)
                ->map(fn (ProjectWeekDraftGroup $group): array => [
                    'name' => $group->name,
                    'members' => $group->members->map(fn (ProjectWeekDraftGroupMember $member): array => [
                        'name' => $member->user?->name,
                        'email' => $member->user?->email,
                        'developer_type' => $member->user?->developer_type,
                    ])->values(),
                ])
                ->values();
        }

        $pdf = Pdf::loadView('teacher.project-weeks.export-pdf', [
            'projectWeek' => $projectWeek,
            'assignmentGroups' => $assignmentGroups,
            'unassignedGroups' => $unassignedGroups,
            'exportMode' => $exportMode,
            'exportedAt' => now(),
        ])->setPaper('a4');

        $safeWeekName = Str::slug($projectWeek->name);
        if ($safeWeekName === '') {
            $safeWeekName = 'projectweek-'.$projectWeek->id;
        }

        return $pdf->download('bitmatch-groepjes-'.$safeWeekName.'.pdf');
    }

    private function studentsForWeek(ProjectWeek $projectWeek): Collection
    {
        $studentIds = ProjectPreference::query()
            ->where('project_week_id', $projectWeek->id)
            ->distinct()
            ->pluck('user_id')
            ->all();

        if (count($studentIds) === 0) {
            return collect();
        }

        return User::query()
            ->where('is_teacher', false)
            ->with('classroom:id,name')
            ->whereIn('id', $studentIds)
            ->orderBy('name')
            ->get(['id', 'name', 'email', 'developer_type', 'class_id']);
    }

    /**
     * @return array<int, array{id: int, name: string, preference_count: int}>
     */
    private function preferenceCountsForWeek(ProjectWeek $projectWeek): array
    {
        $counts = ProjectPreference::query()
            ->selectRaw('project_assignment_id, count(*) as total_preferences')
            ->where('project_week_id', $projectWeek->id)
            ->groupBy('project_assignment_id')
            ->pluck('total_preferences', 'project_assignment_id');

        return $projectWeek->assignments()
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(fn (ProjectAssignment $assignment): array => [
                'id' => $assignment->id,
                'name' => $assignment->name,
                'preference_count' => (int) ($counts[$assignment->id] ?? 0),
            ])
            ->all();
    }

    /**
     * @param array<int> $studentIds
     */
    private function studentsWithoutPreferenceCount(ProjectWeek $projectWeek, array $studentIds): int
    {
        if (count($studentIds) === 0) {
            return 0;
        }

        $studentsWithPreference = ProjectPreference::query()
            ->where('project_week_id', $projectWeek->id)
            ->whereIn('user_id', $studentIds)
            ->distinct()
            ->count('user_id');

        return count($studentIds) - $studentsWithPreference;
    }

    private function serializeDraft(ProjectWeekGroupDraft $draft): array
    {
        return [
            'id' => $draft->id,
            'generated_at' => $draft->generated_at?->toIso8601String(),
            'groups' => $draft->groups->map(fn (ProjectWeekDraftGroup $group): array => [
                'id' => $group->id,
                'name' => $group->name,
                'project_assignment_id' => $group->project_assignment_id,
                'project_assignment_name' => $group->assignment?->name,
                'max_students' => $group->assignment?->max_students,
                'role_counts' => [
                    'frontend' => $group->members->filter(fn (ProjectWeekDraftGroupMember $member): bool => $this->memberHasFrontendSkill($member))->count(),
                    'backend' => $group->members->filter(fn (ProjectWeekDraftGroupMember $member): bool => $this->memberHasBackendSkill($member))->count(),
                    'fullstack' => $group->members->filter(fn (ProjectWeekDraftGroupMember $member): bool => $this->normalizeDeveloperType($member->user?->developer_type) === 'fullstack')->count(),
                ],
                'members' => $group->members->map(fn (ProjectWeekDraftGroupMember $member): array => [
                    'user_id' => $member->user_id,
                    'name' => $member->user?->name,
                    'email' => $member->user?->email,
                    'developer_type' => $member->user?->developer_type,
                    'class_name' => $member->user?->classroom?->name,
                ])->values(),
            ])->values(),
        ];
    }

    /**
     * @param array<int, mixed> $candidateGroupIds
     * @param array<int, array{group_id: int, assignment_id: int, max_students: int, members: array<int, int>}> $groupStates
     * @param array<int, array{developer_type: string}> $studentProfiles
     */
    private function pickBestGroupForStudent(
        int $studentId,
        array $candidateGroupIds,
        array $groupStates,
        array $studentProfiles,
        bool $allowFallback,
    ): ?int {
        $type = $studentProfiles[$studentId]['developer_type'] ?? 'backend';
        $candidates = collect($candidateGroupIds)
            ->map(fn (mixed $groupId): int => (int) $groupId)
            ->filter(fn (int $groupId): bool => isset($groupStates[$groupId]))
            ->filter(fn (int $groupId): bool => count($groupStates[$groupId]['members']) < $groupStates[$groupId]['max_students'])
            ->values();

        if ($candidates->isEmpty()) {
            return null;
        }

        $scored = $candidates->map(function (int $groupId) use ($groupStates, $studentProfiles, $type, $allowFallback): array {
            $state = $groupStates[$groupId];
            $counts = $this->calculateRoleCounts($state['members'], $studentProfiles);
            $missingFrontend = max(0, self::TARGET_FRONTEND_PER_GROUP - $counts['frontend']);
            $missingBackend = max(0, self::TARGET_BACKEND_PER_GROUP - $counts['backend']);

            $frontendGain = ($type === 'frontend' || $type === 'fullstack') && $missingFrontend > 0 ? 1 : 0;
            $backendGain = ($type === 'backend' || $type === 'fullstack') && $missingBackend > 0 ? 1 : 0;
            $fitScore = ($frontendGain * 2) + $backendGain;
            $spaceScore = $state['max_students'] - count($state['members']);
            $fallbackPenalty = $allowFallback ? 0 : ($fitScore === 0 ? -3 : 0);

            return [
                'group_id' => $groupId,
                'score' => ($fitScore * 10) + $spaceScore + $fallbackPenalty + random_int(0, 2),
            ];
        });

        $best = $scored->sortByDesc('score')->first();

        return is_array($best) ? (int) $best['group_id'] : null;
    }

    /**
     * @param array{group_id: int, assignment_id: int, max_students: int, members: array<int, int>} $groupState
     * @param array<int, array{developer_type: string}> $studentProfiles
     */
    private function groupNeedsFallback(array $groupState, array $studentProfiles): bool
    {
        if ($groupState['assignment_id'] === null || count($groupState['members']) === 0) {
            return false;
        }

        $counts = $this->calculateRoleCounts($groupState['members'], $studentProfiles);

        return $counts['frontend'] < self::TARGET_FRONTEND_PER_GROUP
            || $counts['backend'] < self::TARGET_BACKEND_PER_GROUP;
    }

    /**
     * @param array<int, int> $memberIds
     * @param array<int, array{developer_type: string}> $studentProfiles
     * @return array{frontend: int, backend: int, fullstack: int}
     */
    private function calculateRoleCounts(array $memberIds, array $studentProfiles): array
    {
        $counts = [
            'frontend' => 0,
            'backend' => 0,
            'fullstack' => 0,
        ];

        foreach ($memberIds as $memberId) {
            $type = $studentProfiles[$memberId]['developer_type'] ?? 'backend';

            if ($type === 'fullstack') {
                $counts['fullstack']++;
                $counts['frontend']++;
                $counts['backend']++;
                continue;
            }

            if ($type === 'frontend') {
                $counts['frontend']++;
                continue;
            }

            $counts['backend']++;
        }

        return $counts;
    }

    private function normalizeDeveloperType(?string $developerType): string
    {
        $normalized = Str::lower(trim((string) $developerType));

        return match ($normalized) {
            'front-end', 'frontend' => 'frontend',
            'back-end', 'backend' => 'backend',
            'full-stack', 'fullstack' => 'fullstack',
            default => 'backend',
        };
    }

    private function memberHasFrontendSkill(ProjectWeekDraftGroupMember $member): bool
    {
        $type = $this->normalizeDeveloperType($member->user?->developer_type);

        return $type === 'frontend' || $type === 'fullstack';
    }

    private function memberHasBackendSkill(ProjectWeekDraftGroupMember $member): bool
    {
        $type = $this->normalizeDeveloperType($member->user?->developer_type);

        return $type === 'backend' || $type === 'fullstack';
    }

    /**
     * @param mixed $attachments
     * @return array<int, array{name: string, url: string}>
     */
    private function normalizeAttachments(mixed $attachments): array
    {
        if (! is_array($attachments)) {
            return [];
        }

        return collect($attachments)
            ->filter(fn (mixed $attachment): bool => is_array($attachment))
            ->map(function (array $attachment): array {
                $name = (string) ($attachment['name'] ?? 'Bestand');
                $url = (string) ($attachment['url'] ?? '');

                if ($url === '') {
                    return ['name' => $name, 'url' => ''];
                }

                if (str_starts_with($url, 'http://') || str_starts_with($url, 'https://') || str_starts_with($url, '/')) {
                    return ['name' => $name, 'url' => $url];
                }

                return ['name' => $name, 'url' => '/storage/'.ltrim($url, '/')];
            })
            ->filter(fn (array $attachment): bool => $attachment['url'] !== '')
            ->values()
            ->all();
    }

    /**
     * @return array<int, array{name: string, url: string}>
     */
    private function storeUploadedAttachments(Request $request): array
    {
        $files = $request->file('attachments', []);

        if (! is_array($files)) {
            $files = [$files];
        }

        return collect($files)
            ->filter(fn (mixed $file): bool => $file instanceof UploadedFile)
            ->map(function (UploadedFile $file): array {
                $path = $file->store('project-assignments', 'public');

                return [
                    'name' => $file->getClientOriginalName(),
                    'url' => $path,
                ];
            })
            ->values()
            ->all();
    }

    /**
     * @param mixed $attachments
     * @return array<int, array{name: string, url: string}>
     */
    private function sanitizeStoredAttachments(mixed $attachments): array
    {
        if (! is_array($attachments)) {
            return [];
        }

        return collect($attachments)
            ->filter(fn (mixed $attachment): bool => is_array($attachment))
            ->map(function (array $attachment): array {
                $name = (string) ($attachment['name'] ?? 'Bestand');
                $url = (string) ($attachment['url'] ?? '');

                if ($url === '') {
                    return ['name' => $name, 'url' => ''];
                }

                if (str_starts_with($url, '/storage/')) {
                    return ['name' => $name, 'url' => ltrim(Str::after($url, '/storage/'), '/')];
                }

                return ['name' => $name, 'url' => $url];
            })
            ->filter(fn (array $attachment): bool => $attachment['url'] !== '')
            ->values()
            ->all();
    }

    /**
     * @return array<string, int>
     */
    private function metrics(): array
    {
        return [
            'project_weeks' => ProjectWeek::query()->count(),
            'assignments' => ProjectAssignment::query()->count(),
            'groups' => ProjectWeekPublishedGroup::query()->count(),
            'students' => \App\Models\User::query()->where('is_teacher', false)->count(),
        ];
    }
}
