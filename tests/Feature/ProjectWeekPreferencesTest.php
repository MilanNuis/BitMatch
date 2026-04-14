<?php

namespace Tests\Feature;

use App\Models\ProjectWeek;
use App\Models\User;
use Database\Seeders\ProjectWeekSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProjectWeekPreferencesTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_shows_projectweeks(): void
    {
        $this->seed(ProjectWeekSeeder::class);
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get('/dashboard');

        $response->assertOk();
        $response->assertSee('Projectweek 1 - BitMatch Testweek');
    }

    public function test_user_can_store_up_to_two_preferences(): void
    {
        $this->seed(ProjectWeekSeeder::class);
        $user = User::factory()->create();
        $projectWeek = ProjectWeek::query()->firstOrFail();
        $assignments = $projectWeek->assignments()->get();

        $response = $this->actingAs($user)->post(
            route('project-weeks.preferences.store', $projectWeek),
            [
                'preferences' => [
                    [
                        'rank' => 1,
                        'project_assignment_id' => $assignments[0]->id,
                    ],
                    [
                        'rank' => 2,
                        'project_assignment_id' => $assignments[1]->id,
                    ],
                ],
            ],
        );

        $response->assertRedirect(route('project-weeks.show', $projectWeek));
        $this->assertDatabaseCount('project_preferences', 2);
    }

    public function test_user_cannot_choose_same_assignment_twice(): void
    {
        $this->seed(ProjectWeekSeeder::class);
        $user = User::factory()->create();
        $projectWeek = ProjectWeek::query()->firstOrFail();
        $assignment = $projectWeek->assignments()->firstOrFail();

        $response = $this->actingAs($user)
            ->from(route('project-weeks.show', $projectWeek))
            ->post(route('project-weeks.preferences.store', $projectWeek), [
                'preferences' => [
                    [
                        'rank' => 1,
                        'project_assignment_id' => $assignment->id,
                    ],
                    [
                        'rank' => 2,
                        'project_assignment_id' => $assignment->id,
                    ],
                ],
            ]);

        $response->assertRedirect(route('project-weeks.show', $projectWeek));
        $response->assertSessionHasErrors('preferences');
        $this->assertDatabaseCount('project_preferences', 0);
    }
}
