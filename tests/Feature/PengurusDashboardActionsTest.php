<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

function dashboardActionTestPengurus(): User
{
    DB::table('roles')->insert([
        'role_id' => 'ROLE-PENGURUS',
        'role_name' => 'Pengurus KSM',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    DB::table('users')->insert([
        'user_id' => 'USER-PENGURUS',
        'role_id' => 'ROLE-PENGURUS',
        'name' => 'Pengurus Test',
        'email' => 'pengurus-actions@example.test',
        'password_hash' => Hash::make('password'),
        'is_active' => true,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    return User::query()->findOrFail('USER-PENGURUS');
}

function dashboardActionTestProject(): void
{
    DB::table('roles')->insert([
        'role_id' => 'ROLE-PESERTA',
        'role_name' => 'Peserta',
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    DB::table('users')->insert([
        'user_id' => 'USER-PESERTA',
        'role_id' => 'ROLE-PESERTA',
        'name' => 'Peserta Test',
        'email' => 'peserta-actions@example.test',
        'password_hash' => Hash::make('password'),
        'is_active' => true,
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    DB::table('mentoring_fields')->insert([
        'field_id' => 'FIELD-WEB',
        'field_name' => 'Web Dev',
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    DB::table('mentoring_periods')->insert([
        'period_id' => 'PERIOD-ACTIVE',
        'period_name' => 'Periode Aktif',
        'is_active' => true,
        'start_date' => '2026-01-01',
        'end_date' => '2026-12-31',
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    DB::table('projects')->insert([
        'project_id' => 'PROJECT-EXPORT',
        'field_id' => 'FIELD-WEB',
        'period_id' => 'PERIOD-ACTIVE',
        'created_by' => 'USER-PESERTA',
        'title' => 'Aplikasi Capstone',
        'status' => 'Published',
        'submitted_at' => now(),
        'published_at' => now(),
        'created_at' => now(),
        'updated_at' => now(),
    ]);
}

test('Pengurus can download a PDF recap and refresh dashboard status without changing project status', function () {
    $this->withoutVite();
    $pengurus = dashboardActionTestPengurus();
    dashboardActionTestProject();
    $participant = User::query()->findOrFail('USER-PESERTA');

    $this->get(route('dashboard.pengurus.export'))->assertRedirect(route('login'));
    $this->post(route('dashboard.pengurus.sync-status'))->assertRedirect(route('login'));
    $this->actingAs($participant)->get(route('dashboard.pengurus.export'))->assertForbidden();
    $this->actingAs($participant)->post(route('dashboard.pengurus.sync-status'))->assertForbidden();
    $this->actingAs($pengurus);

    $export = $this->get(route('dashboard.pengurus.export'));

    $export->assertOk()
        ->assertHeader('content-type', 'application/pdf')
        ->assertDownload();
    expect($export->getContent())->toStartWith('%PDF-');

    $this->post(route('dashboard.pengurus.sync-status'), ['field' => 'FIELD-WEB'])
        ->assertRedirect(route('dashboard.pengurus', ['field' => 'FIELD-WEB']))
        ->assertSessionHas('status');

    expect(DB::table('projects')->where('project_id', 'PROJECT-EXPORT')->value('status'))
        ->toBe('Published');
    $this->get(route('dashboard.pengurus', ['field' => 'FIELD-WEB']))
        ->assertOk()
        ->assertSee('Dashboard dimuat ulang dengan data terbaru dari database.')
        ->assertSee('Ekspor Rekap PDF')
        ->assertDontSee('pengurus-stat-progress');
});
