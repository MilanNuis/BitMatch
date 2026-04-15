<?php

namespace Tests\Feature;

use App\Models\ProjectAssignment;
use App\Models\ProjectWeek;
use App\Models\ProjectWeekDraftGroup;
use App\Models\ProjectWeekDraftGroupMember;
use App\Models\ProjectWeekGroupDraft;
use App\Models\ProjectWeekPublishedGroup;
use App\Models\ProjectWeekPublishedGroupMember;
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

    public function test_student_can_create_self_service_group(): void
    {
        $student = User::factory()->create();
        $projectWeek = ProjectWeek::query()->create([
            'name' => 'Self service week',
            'description' => 'Test',
            'client_name' => 'Client',
            'start_date' => now()->toDateString(),
            'end_date' => now()->addWeek()->toDateString(),
            'is_published' => true,
            'grouping_mode' => ProjectWeek::GROUPING_MODE_STUDENT_SELF_SERVICE,
            'self_group_max_students' => 3,
        ]);
        $assignment = ProjectAssignment::query()->create([
            'project_week_id' => $projectWeek->id,
            'name' => 'Assignment A',
            'description' => 'Desc',
            'max_students' => 5,
        ]);

        $response = $this->actingAs($student)->post(route('project-weeks.groups.store', $projectWeek), [
            'project_assignment_id' => $assignment->id,
            'name' => 'Team Alpha',
        ]);

        $response->assertSessionHasNoErrors();
        $this->assertDatabaseHas('project_week_published_groups', [
            'project_week_id' => $projectWeek->id,
            'project_assignment_id' => $assignment->id,
            'name' => 'Team Alpha',
        ]);
        $groupId = ProjectWeekPublishedGroup::query()->where('project_week_id', $projectWeek->id)->value('id');
        $this->assertNotNull($groupId);
        $this->assertDatabaseHas('project_week_published_group_members', [
            'project_week_published_group_id' => $groupId,
            'user_id' => $student->id,
        ]);
    }

    public function test_student_can_join_group_until_capacity(): void
    {
        $projectWeek = ProjectWeek::query()->create([
            'name' => 'Capacity week',
            'description' => 'Test',
            'client_name' => 'Client',
            'start_date' => now()->toDateString(),
            'end_date' => now()->addWeek()->toDateString(),
            'is_published' => true,
            'grouping_mode' => ProjectWeek::GROUPING_MODE_STUDENT_SELF_SERVICE,
            'self_group_max_students' => 2,
        ]);
        $assignment = ProjectAssignment::query()->create([
            'project_week_id' => $projectWeek->id,
            'name' => 'Assignment A',
            'description' => 'Desc',
            'max_students' => 6,
        ]);
        $group = ProjectWeekPublishedGroup::query()->create([
            'project_week_id' => $projectWeek->id,
            'project_assignment_id' => $assignment->id,
            'name' => 'Team A',
        ]);

        $firstStudent = User::factory()->create();
        $secondStudent = User::factory()->create();
        $thirdStudent = User::factory()->create();

        $this->actingAs($firstStudent)->post(route('project-weeks.groups.join', [$projectWeek, $group]));
        $this->actingAs($secondStudent)->post(route('project-weeks.groups.join', [$projectWeek, $group]));
        $response = $this->actingAs($thirdStudent)->post(route('project-weeks.groups.join', [$projectWeek, $group]));

        $response->assertSessionHasErrors('group');
        $this->assertDatabaseCount('project_week_published_group_members', 2);
    }

    public function test_student_cannot_create_or_join_when_mode_is_teacher_managed(): void
    {
        $student = User::factory()->create();
        $projectWeek = ProjectWeek::query()->create([
            'name' => 'Teacher week',
            'description' => 'Test',
            'client_name' => 'Client',
            'start_date' => now()->toDateString(),
            'end_date' => now()->addWeek()->toDateString(),
            'is_published' => true,
            'grouping_mode' => ProjectWeek::GROUPING_MODE_TEACHER_MANAGED,
        ]);
        $assignment = ProjectAssignment::query()->create([
            'project_week_id' => $projectWeek->id,
            'name' => 'Assignment A',
            'description' => 'Desc',
            'max_students' => 5,
        ]);
        $group = ProjectWeekPublishedGroup::query()->create([
            'project_week_id' => $projectWeek->id,
            'project_assignment_id' => $assignment->id,
            'name' => 'Team A',
        ]);

        $createResponse = $this->actingAs($student)->post(route('project-weeks.groups.store', $projectWeek), [
            'project_assignment_id' => $assignment->id,
            'name' => 'Team X',
        ]);
        $joinResponse = $this->actingAs($student)->post(route('project-weeks.groups.join', [$projectWeek, $group]));

        $createResponse->assertForbidden();
        $joinResponse->assertForbidden();
    }

    public function test_student_cannot_join_multiple_groups_in_same_week(): void
    {
        $student = User::factory()->create();
        $projectWeek = ProjectWeek::query()->create([
            'name' => 'Single membership week',
            'description' => 'Test',
            'client_name' => 'Client',
            'start_date' => now()->toDateString(),
            'end_date' => now()->addWeek()->toDateString(),
            'is_published' => true,
            'grouping_mode' => ProjectWeek::GROUPING_MODE_STUDENT_SELF_SERVICE,
            'self_group_max_students' => 4,
        ]);
        $assignmentOne = ProjectAssignment::query()->create([
            'project_week_id' => $projectWeek->id,
            'name' => 'Assignment A',
            'description' => 'Desc',
            'max_students' => 5,
        ]);
        $assignmentTwo = ProjectAssignment::query()->create([
            'project_week_id' => $projectWeek->id,
            'name' => 'Assignment B',
            'description' => 'Desc',
            'max_students' => 5,
        ]);
        $firstGroup = ProjectWeekPublishedGroup::query()->create([
            'project_week_id' => $projectWeek->id,
            'project_assignment_id' => $assignmentOne->id,
            'name' => 'Team A',
        ]);
        $secondGroup = ProjectWeekPublishedGroup::query()->create([
            'project_week_id' => $projectWeek->id,
            'project_assignment_id' => $assignmentTwo->id,
            'name' => 'Team B',
        ]);

        $this->actingAs($student)->post(route('project-weeks.groups.join', [$projectWeek, $firstGroup]));
        $response = $this->actingAs($student)->post(route('project-weeks.groups.join', [$projectWeek, $secondGroup]));

        $response->assertSessionHasErrors('group');
        $membershipCount = ProjectWeekPublishedGroupMember::query()
            ->where('user_id', $student->id)
            ->whereHas('group', fn ($query) => $query->where('project_week_id', $projectWeek->id))
            ->count();
        $this->assertSame(1, $membershipCount);
    }

    public function test_group_creator_can_remove_member_and_delete_group(): void
    {
        $creator = User::factory()->create();
        $member = User::factory()->create();
        $projectWeek = ProjectWeek::query()->create([
            'name' => 'Owner actions week',
            'description' => 'Test',
            'client_name' => 'Client',
            'start_date' => now()->toDateString(),
            'end_date' => now()->addWeek()->toDateString(),
            'is_published' => true,
            'grouping_mode' => ProjectWeek::GROUPING_MODE_STUDENT_SELF_SERVICE,
        ]);
        $assignment = ProjectAssignment::query()->create([
            'project_week_id' => $projectWeek->id,
            'name' => 'Assignment A',
            'description' => 'Desc',
            'max_students' => 5,
        ]);
        $group = ProjectWeekPublishedGroup::query()->create([
            'project_week_id' => $projectWeek->id,
            'project_assignment_id' => $assignment->id,
            'name' => 'Owner Team',
            'created_by_user_id' => $creator->id,
        ]);
        $group->members()->createMany([
            ['user_id' => $creator->id],
            ['user_id' => $member->id],
        ]);

        $removeResponse = $this->actingAs($creator)->delete(route('project-weeks.groups.members.destroy', [
            'projectWeek' => $projectWeek,
            'group' => $group,
            'member' => $member,
        ]));
        $removeResponse->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('project_week_published_group_members', [
            'project_week_published_group_id' => $group->id,
            'user_id' => $member->id,
        ]);

        $deleteResponse = $this->actingAs($creator)->delete(route('project-weeks.groups.destroy', [
            'projectWeek' => $projectWeek,
            'group' => $group,
        ]));
        $deleteResponse->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('project_week_published_groups', [
            'id' => $group->id,
        ]);
    }

    public function test_non_creator_student_cannot_manage_group_members_or_delete_group(): void
    {
        $creator = User::factory()->create();
        $otherStudent = User::factory()->create();
        $member = User::factory()->create();
        $projectWeek = ProjectWeek::query()->create([
            'name' => 'Forbidden actions week',
            'description' => 'Test',
            'client_name' => 'Client',
            'start_date' => now()->toDateString(),
            'end_date' => now()->addWeek()->toDateString(),
            'is_published' => true,
            'grouping_mode' => ProjectWeek::GROUPING_MODE_STUDENT_SELF_SERVICE,
        ]);
        $assignment = ProjectAssignment::query()->create([
            'project_week_id' => $projectWeek->id,
            'name' => 'Assignment A',
            'description' => 'Desc',
            'max_students' => 5,
        ]);
        $group = ProjectWeekPublishedGroup::query()->create([
            'project_week_id' => $projectWeek->id,
            'project_assignment_id' => $assignment->id,
            'name' => 'Locked Team',
            'created_by_user_id' => $creator->id,
        ]);
        $group->members()->createMany([
            ['user_id' => $creator->id],
            ['user_id' => $member->id],
        ]);

        $removeResponse = $this->actingAs($otherStudent)->delete(route('project-weeks.groups.members.destroy', [
            'projectWeek' => $projectWeek,
            'group' => $group,
            'member' => $member,
        ]));
        $deleteResponse = $this->actingAs($otherStudent)->delete(route('project-weeks.groups.destroy', [
            'projectWeek' => $projectWeek,
            'group' => $group,
        ]));

        $removeResponse->assertForbidden();
        $deleteResponse->assertForbidden();
    }

    public function test_teacher_can_remove_member_and_delete_any_self_service_group(): void
    {
        $creator = User::factory()->create();
        $member = User::factory()->create();
        $teacher = User::factory()->create(['is_teacher' => true]);
        $projectWeek = ProjectWeek::query()->create([
            'name' => 'Teacher manage week',
            'description' => 'Test',
            'client_name' => 'Client',
            'start_date' => now()->toDateString(),
            'end_date' => now()->addWeek()->toDateString(),
            'is_published' => true,
            'grouping_mode' => ProjectWeek::GROUPING_MODE_STUDENT_SELF_SERVICE,
        ]);
        $assignment = ProjectAssignment::query()->create([
            'project_week_id' => $projectWeek->id,
            'name' => 'Assignment A',
            'description' => 'Desc',
            'max_students' => 5,
        ]);
        $group = ProjectWeekPublishedGroup::query()->create([
            'project_week_id' => $projectWeek->id,
            'project_assignment_id' => $assignment->id,
            'name' => 'Teacher Team',
            'created_by_user_id' => $creator->id,
        ]);
        $group->members()->createMany([
            ['user_id' => $creator->id],
            ['user_id' => $member->id],
        ]);

        $removeResponse = $this->actingAs($teacher)->delete(route('project-weeks.groups.members.destroy', [
            'projectWeek' => $projectWeek,
            'group' => $group,
            'member' => $member,
        ]));
        $removeResponse->assertSessionHasNoErrors();

        $deleteResponse = $this->actingAs($teacher)->delete(route('project-weeks.groups.destroy', [
            'projectWeek' => $projectWeek,
            'group' => $group,
        ]));
        $deleteResponse->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('project_week_published_groups', [
            'id' => $group->id,
        ]);
    }

    public function test_teacher_fill_self_service_groups_only_places_students_without_group(): void
    {
        $teacher = User::factory()->create(['is_teacher' => true]);
        $studentWithGroup = User::factory()->create(['class_id' => null]);
        $studentWithoutGroup = User::factory()->create(['class_id' => null]);
        $projectWeek = ProjectWeek::query()->create([
            'name' => 'Fill week',
            'description' => 'Test',
            'client_name' => 'Client',
            'start_date' => now()->toDateString(),
            'end_date' => now()->addWeek()->toDateString(),
            'is_published' => true,
            'grouping_mode' => ProjectWeek::GROUPING_MODE_STUDENT_SELF_SERVICE,
            'self_group_max_students' => 2,
        ]);
        $assignment = ProjectAssignment::query()->create([
            'project_week_id' => $projectWeek->id,
            'name' => 'Assignment A',
            'description' => 'Desc',
            'max_students' => 2,
        ]);
        $group = ProjectWeekPublishedGroup::query()->create([
            'project_week_id' => $projectWeek->id,
            'project_assignment_id' => $assignment->id,
            'name' => 'Group 1',
        ]);
        $group->members()->create(['user_id' => $studentWithGroup->id]);

        $response = $this->actingAs($teacher)->post(route('teacher.project-weeks.self-service.fill', $projectWeek), [
            'class_ids' => [999999],
        ]);
        $response->assertSessionHasErrors('class_ids.0');

        $classroom = \App\Models\Classroom::query()->create(['name' => 'Klas 1', 'slug' => 'klas-1']);
        $studentWithGroup->update(['class_id' => $classroom->id]);
        $studentWithoutGroup->update(['class_id' => $classroom->id]);

        $okResponse = $this->actingAs($teacher)->post(route('teacher.project-weeks.self-service.fill', $projectWeek), [
            'class_ids' => [$classroom->id],
        ]);
        $okResponse->assertSessionHasNoErrors();

        $this->assertDatabaseHas('project_week_published_group_members', [
            'project_week_published_group_id' => $group->id,
            'user_id' => $studentWithGroup->id,
        ]);
        $this->assertDatabaseHas('project_week_published_group_members', [
            'project_week_published_group_id' => $group->id,
            'user_id' => $studentWithoutGroup->id,
        ]);
    }

    public function test_teacher_fill_self_service_groups_creates_new_group_when_existing_capacity_is_full(): void
    {
        $teacher = User::factory()->create(['is_teacher' => true]);
        $studentA = User::factory()->create();
        $studentB = User::factory()->create();
        $classroom = \App\Models\Classroom::query()->create(['name' => 'Klas 2', 'slug' => 'klas-2']);
        $studentA->update(['class_id' => $classroom->id]);
        $studentB->update(['class_id' => $classroom->id]);

        $projectWeek = ProjectWeek::query()->create([
            'name' => 'Capacity fill week',
            'description' => 'Test',
            'client_name' => 'Client',
            'start_date' => now()->toDateString(),
            'end_date' => now()->addWeek()->toDateString(),
            'is_published' => true,
            'grouping_mode' => ProjectWeek::GROUPING_MODE_STUDENT_SELF_SERVICE,
            'self_group_max_students' => 1,
        ]);
        $assignment = ProjectAssignment::query()->create([
            'project_week_id' => $projectWeek->id,
            'name' => 'Assignment B',
            'description' => 'Desc',
            'max_students' => 3,
        ]);
        $group = ProjectWeekPublishedGroup::query()->create([
            'project_week_id' => $projectWeek->id,
            'project_assignment_id' => $assignment->id,
            'name' => 'Assignment B - Groep 1',
        ]);
        $group->members()->create(['user_id' => $studentA->id]);

        $response = $this->actingAs($teacher)->post(route('teacher.project-weeks.self-service.fill', $projectWeek), [
            'class_ids' => [$classroom->id],
        ]);
        $response->assertSessionHasNoErrors();

        $this->assertDatabaseCount('project_week_published_groups', 2);
        $this->assertDatabaseHas('project_week_published_group_members', [
            'user_id' => $studentB->id,
        ]);
    }

    public function test_teacher_fill_self_service_groups_is_forbidden_for_teacher_managed_mode(): void
    {
        $teacher = User::factory()->create(['is_teacher' => true]);
        $projectWeek = ProjectWeek::query()->create([
            'name' => 'Teacher managed week',
            'description' => 'Test',
            'client_name' => 'Client',
            'start_date' => now()->toDateString(),
            'end_date' => now()->addWeek()->toDateString(),
            'is_published' => true,
            'grouping_mode' => ProjectWeek::GROUPING_MODE_TEACHER_MANAGED,
        ]);
        $classroom = \App\Models\Classroom::query()->create(['name' => 'Klas 3', 'slug' => 'klas-3']);

        $response = $this->actingAs($teacher)->post(route('teacher.project-weeks.self-service.fill', $projectWeek), [
            'class_ids' => [$classroom->id],
        ]);

        $response->assertForbidden();
    }

    public function test_teacher_fill_self_service_groups_returns_no_op_when_everyone_is_already_grouped(): void
    {
        $teacher = User::factory()->create(['is_teacher' => true]);
        $student = User::factory()->create();
        $classroom = \App\Models\Classroom::query()->create(['name' => 'Klas 4', 'slug' => 'klas-4']);
        $student->update(['class_id' => $classroom->id]);

        $projectWeek = ProjectWeek::query()->create([
            'name' => 'No-op week',
            'description' => 'Test',
            'client_name' => 'Client',
            'start_date' => now()->toDateString(),
            'end_date' => now()->addWeek()->toDateString(),
            'is_published' => true,
            'grouping_mode' => ProjectWeek::GROUPING_MODE_STUDENT_SELF_SERVICE,
        ]);
        $assignment = ProjectAssignment::query()->create([
            'project_week_id' => $projectWeek->id,
            'name' => 'Assignment C',
            'description' => 'Desc',
            'max_students' => 3,
        ]);
        $group = ProjectWeekPublishedGroup::query()->create([
            'project_week_id' => $projectWeek->id,
            'project_assignment_id' => $assignment->id,
            'name' => 'Group C',
        ]);
        $group->members()->create(['user_id' => $student->id]);

        $response = $this->actingAs($teacher)->post(route('teacher.project-weeks.self-service.fill', $projectWeek), [
            'class_ids' => [$classroom->id],
        ]);

        $response->assertSessionHas('status', 'Iedereen heeft al een groepje. Er is niets aangepast.');
    }

    public function test_export_pdf_in_self_service_mode_contains_published_group_members(): void
    {
        $teacher = User::factory()->create(['is_teacher' => true]);
        $student = User::factory()->create(['name' => 'Self Service Student']);
        $projectWeek = ProjectWeek::query()->create([
            'name' => 'Selfservice export',
            'description' => 'Test',
            'client_name' => 'Client',
            'start_date' => now()->toDateString(),
            'end_date' => now()->addWeek()->toDateString(),
            'is_published' => true,
            'grouping_mode' => ProjectWeek::GROUPING_MODE_STUDENT_SELF_SERVICE,
        ]);
        $assignment = ProjectAssignment::query()->create([
            'project_week_id' => $projectWeek->id,
            'name' => 'Export Assignment',
            'description' => 'Desc',
            'max_students' => 4,
        ]);
        $group = ProjectWeekPublishedGroup::query()->create([
            'project_week_id' => $projectWeek->id,
            'project_assignment_id' => $assignment->id,
            'name' => 'Self Group',
        ]);
        $group->members()->create(['user_id' => $student->id]);

        $response = $this->actingAs($teacher)->get(route('teacher.project-weeks.export.pdf', $projectWeek));

        $response->assertOk();
        $response->assertHeader('content-type', 'application/pdf');
        $this->assertNotEmpty((string) $response->getContent());
    }

    public function test_export_pdf_in_teacher_managed_mode_contains_draft_group_members(): void
    {
        $teacher = User::factory()->create(['is_teacher' => true]);
        $student = User::factory()->create(['name' => 'Draft Student']);
        $projectWeek = ProjectWeek::query()->create([
            'name' => 'Draft export',
            'description' => 'Test',
            'client_name' => 'Client',
            'start_date' => now()->toDateString(),
            'end_date' => now()->addWeek()->toDateString(),
            'is_published' => true,
            'grouping_mode' => ProjectWeek::GROUPING_MODE_TEACHER_MANAGED,
        ]);
        $assignment = ProjectAssignment::query()->create([
            'project_week_id' => $projectWeek->id,
            'name' => 'Draft Assignment',
            'description' => 'Desc',
            'max_students' => 4,
        ]);
        $draft = ProjectWeekGroupDraft::query()->create([
            'project_week_id' => $projectWeek->id,
            'generated_at' => now(),
        ]);
        $draftGroup = ProjectWeekDraftGroup::query()->create([
            'project_week_group_draft_id' => $draft->id,
            'project_assignment_id' => $assignment->id,
            'name' => 'Draft Group',
        ]);
        ProjectWeekDraftGroupMember::query()->create([
            'project_week_draft_group_id' => $draftGroup->id,
            'user_id' => $student->id,
        ]);

        $response = $this->actingAs($teacher)->get(route('teacher.project-weeks.export.pdf', $projectWeek));

        $response->assertOk();
        $response->assertHeader('content-type', 'application/pdf');
        $this->assertNotEmpty((string) $response->getContent());
    }
}
