<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

function analyticsTestUser(string $id, string $roleName, bool $isActive = true): User
{
    $roleId = DB::table('roles')->where('role_name', $roleName)->value('role_id');
    if ($roleId === null) {
        $roleId = 'ROLE-'.str_replace(' ', '-', strtoupper($roleName));
        DB::table('roles')->insert([
            'role_id' => $roleId,
            'role_name' => $roleName,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
    $userId = 'USER-'.$id;

    DB::table('users')->insert([
        'user_id' => $userId,
        'role_id' => $roleId,
        'name' => 'User '.$id,
        'email' => strtolower($id).'@example.test',
        'password_hash' => Hash::make('password'),
        'is_active' => $isActive,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    return User::query()->findOrFail($userId);
}

function analyticsTestPeriod(string $id, bool $isActive): void
{
    DB::table('mentoring_periods')->insert([
        'period_id' => 'PERIOD-'.$id,
        'period_name' => 'Periode '.$id,
        'is_active' => $isActive,
        'start_date' => '2026-01-01',
        'end_date' => '2026-12-31',
        'created_at' => now(),
        'updated_at' => now(),
    ]);
}

function analyticsTestProject(string $id, User $creator, string $periodId, string $fieldId, string $status): string
{
    $projectId = 'PROJECT-'.$id;
    DB::table('projects')->insert([
        'project_id' => $projectId,
        'field_id' => $fieldId,
        'period_id' => $periodId,
        'created_by' => $creator->user_id,
        'title' => 'Project '.$id,
        'status' => $status,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    return $projectId;
}

test('analytics aggregates the selected period and limits access to Pengurus', function () {
    $pengurus = analyticsTestUser('PENGURUS', 'Pengurus KSM');
    $participant = analyticsTestUser('PESERTA', 'Peserta');
    $secondParticipant = analyticsTestUser('PESERTA2', 'Peserta');
    $mentor = analyticsTestUser('MENTOR', 'Mentor');

    analyticsTestPeriod('ACTIVE', true);
    analyticsTestPeriod('OTHER', false);
    analyticsTestPeriod('EMPTY', false);
    DB::table('mentoring_fields')->insert([
        'field_id' => 'FIELD-WEB',
        'field_name' => 'Web Dev',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $publishedProjectId = analyticsTestProject('PUB', $participant, 'PERIOD-ACTIVE', 'FIELD-WEB', 'Published');
    $submittedProjectId = analyticsTestProject('SUB', $participant, 'PERIOD-ACTIVE', 'FIELD-WEB', 'Submitted');
    analyticsTestProject('DRAFT', $secondParticipant, 'PERIOD-OTHER', 'FIELD-WEB', 'Draft');

    DB::table('project_members')->insert([
        [
            'project_id' => $publishedProjectId,
            'user_id' => $secondParticipant->user_id,
            'member_role' => 'Designer',
            'created_at' => now(),
            'updated_at' => now(),
        ],
        [
            'project_id' => $submittedProjectId,
            'user_id' => $participant->user_id,
            'member_role' => 'Developer',
            'created_at' => now(),
            'updated_at' => now(),
        ],
    ]);

    foreach ([[$publishedProjectId, 80], [$submittedProjectId, 60]] as $index => [$projectId, $score]) {
        DB::table('reviews')->insert([
            'review_id' => 'REVIEW-'.$index,
            'project_id' => $projectId,
            'reviewer_id' => $mentor->user_id,
            'comment' => 'Evaluasi project',
            'score' => $score,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    $this->get(route('pengurus.analytics'))->assertRedirect(route('login'));
    $this->actingAs($participant)->get(route('pengurus.analytics'))->assertForbidden();
    $this->actingAs($mentor)->get(route('pengurus.analytics'))->assertForbidden();

    $response = $this->actingAs($pengurus)->get(route('pengurus.analytics'));

    $response->assertOk()
        ->assertSee('analytics-period-submit')
        ->assertSee('aria-label="Terapkan filter periode"', false)
        ->assertDontSee('pengurus-stat-progress')
        ->assertDontSee('↗')
        ->assertViewHas('selectedPeriod', 'PERIOD-ACTIVE')
        ->assertViewHas('analytics', function (array $analytics): bool {
            return $analytics['total_submissions'] === 2
                && $analytics['published_count'] === 1
                && $analytics['publish_rate'] === 50.0
                && $analytics['review_process_count'] === 1
                && $analytics['average_score'] === 70.0
                && $analytics['draft_count'] === 0
                && $analytics['participation']['participants'] === 2
                && $analytics['participation']['active_participants'] === 2
                && $analytics['participation']['mentor_reviewers'] === 1
                && $analytics['fields'][0]['submission_count'] === 2
                && $analytics['fields'][0]['participant_count'] === 2
                && $analytics['fields'][0]['average_score'] === 70.0;
        });

    $this->actingAs($pengurus)
        ->get(route('pengurus.analytics', ['period_id' => 'PERIOD-EMPTY']))
        ->assertOk()
        ->assertSee('Belum ada submission pada periode ini.')
        ->assertViewHas('analytics', fn (array $analytics): bool => $analytics['total_submissions'] === 0
            && $analytics['publish_rate'] === 0
            && $analytics['average_score'] === null);
});
