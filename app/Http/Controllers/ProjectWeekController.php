<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreProjectPreferencesRequest;
use App\Models\ProjectAssignment;
use App\Models\ProjectPreference;
use App\Models\ProjectWeek;
use App\Models\ProjectWeekPublishedGroup;
use App\Models\ProjectWeekPublishedGroupMember;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class ProjectWeekController extends Controller
{
    /**
     * Display project week list.
     */
    public function index(): Response
    {
        $projectWeeks = ProjectWeek::query()
            ->where('is_published', true)
            ->orderBy('start_date')
            ->get(['id', 'name', 'description', 'client_name', 'start_date', 'end_date']);

        return Inertia::render('Dashboard', [
            'projectWeeks' => $projectWeeks,
        ]);
    }

    /**
     * Display a specific project week.
     */
    public function show(Request $request, ProjectWeek $projectWeek): Response
    {
        abort_unless($projectWeek->is_published, 404);

        $projectWeek->load([
            'assignments',
            'publishedGroups.members.user:id,name,email,developer_type',
            'publishedGroups.assignment:id,name',
            'publishedGroups.creator:id,name,email',
        ]);

        $counts = ProjectPreference::query()
            ->selectRaw('project_assignment_id, count(*) as total_preferences')
            ->where('project_week_id', $projectWeek->id)
            ->groupBy('project_assignment_id')
            ->pluck('total_preferences', 'project_assignment_id');

        $userPreferences = ProjectPreference::query()
            ->where('project_week_id', $projectWeek->id)
            ->where('user_id', $request->user()->id)
            ->get(['project_assignment_id', 'rank'])
            ->keyBy('rank');

        return Inertia::render('ProjectWeeks/Show', [
            'projectWeek' => [
                'id' => $projectWeek->id,
                'name' => $projectWeek->name,
                'description' => $projectWeek->description,
                'client_name' => $projectWeek->client_name,
                'start_date' => $projectWeek->start_date?->toDateString(),
                'end_date' => $projectWeek->end_date?->toDateString(),
                'attachments' => $this->normalizeAttachments($projectWeek->attachments),
                'assignments' => $projectWeek->assignments->map(fn ($assignment): array => [
                    'id' => $assignment->id,
                    'name' => $assignment->name,
                    'description' => $assignment->description,
                    'contact_person' => $assignment->contact_person,
                    'max_students' => $assignment->max_students,
                    'attachments' => $this->normalizeAttachments($assignment->attachments),
                    'preference_count' => (int) ($counts[$assignment->id] ?? 0),
                ])->values(),
                'grouping_mode' => $projectWeek->grouping_mode,
                'self_group_max_students' => $projectWeek->self_group_max_students,
                'published_groups' => $projectWeek->publishedGroups->map(fn ($group): array => [
                    'id' => $group->id,
                    'name' => $group->name,
                    'assignment_id' => $group->project_assignment_id,
                    'assignment_name' => $group->assignment?->name,
                    'capacity' => $this->groupCapacityForAssignment($projectWeek, $group->assignment),
                    'created_by_user_id' => $group->created_by_user_id,
                    'created_by_name' => $group->creator?->name,
                    'can_manage' => $this->canManageGroup($request->user(), $group),
                    'members' => $group->members->map(fn ($member): array => [
                        'id' => $member->user_id,
                        'name' => $member->user?->name,
                        'email' => $member->user?->email,
                        'developer_type' => $member->user?->developer_type,
                    ])->values(),
                ])->values(),
            ],
            'userPreferences' => [
                'first' => $userPreferences->get(1)?->project_assignment_id,
                'second' => $userPreferences->get(2)?->project_assignment_id,
            ],
        ]);
    }

    /**
     * Save user preferences for a project week.
     */
    public function storePreferences(
        StoreProjectPreferencesRequest $request,
        ProjectWeek $projectWeek,
    ): RedirectResponse {
        $preferences = collect($request->validated('preferences', []));

        $assignmentIds = $projectWeek->assignments()->pluck('id');

        if ($preferences->pluck('rank')->duplicates()->isNotEmpty()) {
            return back()->withErrors([
                'preferences' => 'Voorkeur 1 en 2 moeten verschillende posities hebben.',
            ]);
        }

        if ($preferences->pluck('project_assignment_id')->duplicates()->isNotEmpty()) {
            return back()->withErrors([
                'preferences' => 'Je kunt dezelfde opdracht niet twee keer kiezen.',
            ]);
        }

        if ($preferences->pluck('project_assignment_id')->diff($assignmentIds)->isNotEmpty()) {
            return back()->withErrors([
                'preferences' => 'Een of meer gekozen opdrachten horen niet bij deze projectweek.',
            ]);
        }

        ProjectPreference::query()
            ->where('project_week_id', $projectWeek->id)
            ->where('user_id', $request->user()->id)
            ->delete();

        foreach ($preferences as $preference) {
            ProjectPreference::query()->create([
                'user_id' => $request->user()->id,
                'project_week_id' => $projectWeek->id,
                'project_assignment_id' => $preference['project_assignment_id'],
                'rank' => $preference['rank'],
            ]);
        }

        return redirect()->route('project-weeks.show', $projectWeek)
            ->with('status', 'Voorkeuren opgeslagen.');
    }

    public function storeSelfServiceGroup(Request $request, ProjectWeek $projectWeek): RedirectResponse
    {
        $this->ensureSelfServiceAvailable($projectWeek);

        $validated = $request->validate([
            'project_assignment_id' => ['required', 'integer', 'exists:project_assignments,id'],
            'name' => ['required', 'string', 'max:255'],
        ]);

        $assignment = $projectWeek->assignments()->findOrFail($validated['project_assignment_id']);
        $user = $request->user();
        if ($user->is_teacher) {
            return back()->withErrors([
                'group' => 'Alleen studenten kunnen self-service groepjes maken.',
            ]);
        }

        $existingMembership = ProjectWeekPublishedGroupMember::query()
            ->where('user_id', $user->id)
            ->whereHas('group', fn ($query) => $query->where('project_week_id', $projectWeek->id))
            ->exists();
        if ($existingMembership) {
            return back()->withErrors([
                'group' => 'Je zit al in een groep binnen deze projectweek.',
            ]);
        }

        DB::transaction(function () use ($projectWeek, $assignment, $validated, $user): void {
            $group = ProjectWeekPublishedGroup::query()->create([
                'project_week_id' => $projectWeek->id,
                'project_assignment_id' => $assignment->id,
                'name' => $validated['name'],
                'created_by_user_id' => $user->id,
            ]);

            $group->members()->create([
                'user_id' => $user->id,
            ]);
        });

        return back()->with('status', 'Groep aangemaakt en je bent toegevoegd.');
    }

    public function joinSelfServiceGroup(Request $request, ProjectWeek $projectWeek, ProjectWeekPublishedGroup $group): RedirectResponse
    {
        $this->ensureSelfServiceAvailable($projectWeek);
        if ($group->project_week_id !== $projectWeek->id) {
            abort(404);
        }
        if ($group->project_assignment_id === null) {
            return back()->withErrors([
                'group' => 'Je kunt niet joinen in een groep zonder opdracht.',
            ]);
        }

        $user = $request->user();
        if ($user->is_teacher) {
            return back()->withErrors([
                'group' => 'Alleen studenten kunnen self-service groepjes joinen.',
            ]);
        }

        $existingMembership = ProjectWeekPublishedGroupMember::query()
            ->where('user_id', $user->id)
            ->whereHas('group', fn ($query) => $query->where('project_week_id', $projectWeek->id))
            ->first();
        if ($existingMembership !== null) {
            $currentGroup = ProjectWeekPublishedGroup::query()->find($existingMembership->project_week_published_group_id);
            if ($currentGroup?->id === $group->id) {
                return back()->with('status', 'Je zit al in deze groep.');
            }

            return back()->withErrors([
                'group' => 'Je zit al in een andere groep binnen deze projectweek.',
            ]);
        }

        $group->loadMissing('assignment:id,max_students', 'members:id,project_week_published_group_id,user_id');
        $capacity = $this->groupCapacityForAssignment($projectWeek, $group->assignment);
        if ($group->members->count() >= $capacity) {
            return back()->withErrors([
                'group' => 'Deze groep zit vol.',
            ]);
        }

        $group->members()->create([
            'user_id' => $user->id,
        ]);

        return back()->with('status', 'Je bent toegevoegd aan het groepje.');
    }

    public function removeSelfServiceGroupMember(
        Request $request,
        ProjectWeek $projectWeek,
        ProjectWeekPublishedGroup $group,
        User $member,
    ): RedirectResponse {
        $this->ensureSelfServiceAvailable($projectWeek);
        if ($group->project_week_id !== $projectWeek->id) {
            abort(404);
        }
        if (! $this->canManageGroup($request->user(), $group)) {
            abort(403);
        }

        $membership = ProjectWeekPublishedGroupMember::query()
            ->where('project_week_published_group_id', $group->id)
            ->where('user_id', $member->id)
            ->first();
        if ($membership === null) {
            return back()->withErrors([
                'group' => 'Deze student zit niet in dit groepje.',
            ]);
        }

        $membership->delete();

        return back()->with('status', 'Student uit het groepje verwijderd.');
    }

    public function destroySelfServiceGroup(
        Request $request,
        ProjectWeek $projectWeek,
        ProjectWeekPublishedGroup $group,
    ): RedirectResponse {
        $this->ensureSelfServiceAvailable($projectWeek);
        if ($group->project_week_id !== $projectWeek->id) {
            abort(404);
        }
        if (! $this->canManageGroup($request->user(), $group)) {
            abort(403);
        }

        $group->delete();

        return back()->with('status', 'Groepje verwijderd.');
    }

    private function ensureSelfServiceAvailable(ProjectWeek $projectWeek): void
    {
        abort_unless($projectWeek->is_published, 404);
        abort_unless($projectWeek->grouping_mode === ProjectWeek::GROUPING_MODE_STUDENT_SELF_SERVICE, 403);
    }

    private function groupCapacityForAssignment(ProjectWeek $projectWeek, ?ProjectAssignment $assignment): int
    {
        $selfServiceCapacity = (int) ($projectWeek->self_group_max_students ?? 0);
        if ($selfServiceCapacity > 0) {
            return $selfServiceCapacity;
        }

        return max(1, (int) ($assignment?->max_students ?? 1));
    }

    private function canManageGroup(User $user, ProjectWeekPublishedGroup $group): bool
    {
        return (bool) ($user->is_teacher || $group->created_by_user_id === $user->id);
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
}
