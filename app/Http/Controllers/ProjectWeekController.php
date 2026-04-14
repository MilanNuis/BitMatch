<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreProjectPreferencesRequest;
use App\Models\ProjectPreference;
use App\Models\ProjectWeek;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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
                    'attachments' => $this->normalizeAttachments($assignment->attachments),
                    'preference_count' => (int) ($counts[$assignment->id] ?? 0),
                ])->values(),
                'published_groups' => $projectWeek->publishedGroups->map(fn ($group): array => [
                    'id' => $group->id,
                    'name' => $group->name,
                    'assignment_name' => $group->assignment?->name,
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
