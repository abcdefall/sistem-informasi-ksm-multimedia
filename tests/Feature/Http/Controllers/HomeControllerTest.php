<?php

use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

function draftWorkflowUser(string $userId, string $name): User
{
    DB::table('roles')->updateOrInsert(
        ['role_id' => 'ROLE-PESERTA'],
        ['role_name' => 'Peserta', 'created_at' => now(), 'updated_at' => now()],
    );

    DB::table('users')->insert([
        'user_id' => $userId,
        'role_id' => 'ROLE-PESERTA',
        'name' => $name,
        'email' => strtolower($userId).'@example.test',
        'password_hash' => bcrypt('password'),
        'profile_data' => null,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    return User::query()->findOrFail($userId);
}

function draftWorkflowReferences(): void
{
    DB::table('mentoring_fields')->insert([
        'field_id' => 'FIELD-TEST',
        'field_name' => 'Web Dev',
        'description' => null,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    DB::table('mentoring_periods')->insert([
        'period_id' => 'PERIOD-TEST',
        'period_name' => 'Periode Test',
        'is_active' => true,
        'start_date' => '2026-01-01',
        'end_date' => '2026-12-31',
        'created_at' => now(),
        'updated_at' => now(),
    ]);
}

function draftWorkflowProject(User $owner, string $status = 'Draft', ?string $thumbnailUrl = null): Project
{
    return Project::query()->create([
        'project_id' => 'PROJ-'.str_pad(substr($owner->user_id, -10), 10, '0', STR_PAD_LEFT),
        'field_id' => 'FIELD-TEST',
        'period_id' => 'PERIOD-TEST',
        'created_by' => $owner->user_id,
        'title' => 'Draft awal',
        'description' => 'Deskripsi draft',
        'thumbnail_url' => $thumbnailUrl,
        'project_link' => null,
        'status' => $status,
        'submitted_at' => null,
    ]);
}

function draftWorkflowData(string $title = 'Draft baru'): array
{
    return [
        'submission_action' => 'Draft',
        'title' => $title,
        'field_id' => 'FIELD-TEST',
        'period_id' => 'PERIOD-TEST',
        'description' => 'Deskripsi draft yang dapat dilengkapi sebelum dikirim.',
    ];
}

function homeControllerTestPngUpload(string $fileName = 'cover.png', int $paddingBytes = 0): UploadedFile
{
    $contents = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAIAAACQd1PeAAAADUlEQVR4nGP4z8AAAAMBAQDJ/pLvAAAAAElFTkSuQmCC');

    return UploadedFile::fake()->createWithContent($fileName, $contents.str_repeat('x', $paddingBytes));
}

function homeControllerTestFailingMediaDisk(Throwable|string $failure): void
{
    $disk = Mockery::mock();
    $putFile = $disk->shouldReceive('putFileAs')->once();

    if ($failure instanceof Throwable) {
        $putFile->andThrow($failure);
    } else {
        $putFile->andReturn($failure);
    }

    $disk->shouldReceive('delete')
        ->once()
        ->withArgs(fn (string $path): bool => str_starts_with($path, 'projects/'))
        ->andReturnTrue();
    Storage::shouldReceive('disk')->with('public')->twice()->andReturn($disk);
}

it('creates one draft and offers a link to continue it', function () {
    $this->withoutVite();
    draftWorkflowReferences();
    $participant = draftWorkflowUser('USER-PESERTA-01', 'Peserta Satu');
    $this->actingAs($participant);

    $response = $this->post(route('dashboard.peserta.project.store'), draftWorkflowData());

    $project = Project::query()->where('created_by', $participant->user_id)->firstOrFail();
    $response->assertRedirect(route('dashboard.peserta'));
    $response->assertSessionHas('status', 'Draft project berhasil disimpan.');
    expect($project->status)->toBe('Draft');

    $this->get(route('dashboard.peserta'))
        ->assertOk()
        ->assertSee('Lanjutkan Draft')
        ->assertSee(route('dashboard.peserta.project.edit', $project->project_id))
        ->assertSee('Progres Project')
        ->assertDontSee('Daftar Project')
        ->assertSee('Belum ada aktivitas.');

    $this->get(route('dashboard.peserta.projects.index'))
        ->assertRedirect(route('dashboard.peserta.project.edit', $project->project_id));

    $this->get(route('dashboard.peserta.project.create'))
        ->assertRedirect(route('dashboard.peserta.project.edit', $project->project_id));

    $this->post(route('dashboard.peserta.project.store'), draftWorkflowData())
        ->assertSessionHasErrors(['project' => 'Kamu sudah memiliki project.']);
});

it('shows the empty dashboard state and redirects the project menu to create', function () {
    $this->withoutVite();
    draftWorkflowReferences();
    $participant = draftWorkflowUser('USER-PESERTA-08', 'Peserta Tanpa Project');
    $this->actingAs($participant);

    $this->get(route('dashboard.peserta'))
        ->assertOk()
        ->assertSee('Belum ada project')
        ->assertSee('Ajukan Project')
        ->assertDontSee('Progres Project');

    $this->get(route('dashboard.peserta.projects.index'))
        ->assertRedirect(route('dashboard.peserta.project.create'));
});

it('saves a draft, replaces its thumbnail, and moves it to mentor review when submitted', function () {
    $this->withoutVite();
    Storage::fake('public');
    draftWorkflowReferences();
    $participant = draftWorkflowUser('USER-PESERTA-02', 'Peserta Dua');
    $oldThumbnailPath = 'projects/PROJ-0000000002/old-cover.jpg';
    Storage::disk('public')->put($oldThumbnailPath, 'old thumbnail');
    $project = draftWorkflowProject(
        $participant,
        thumbnailUrl: Storage::disk('public')->url($oldThumbnailPath),
    );
    DB::table('project_files')->insert([
        'file_id' => 'FILE-OLD-THUMBNAIL',
        'project_id' => $project->project_id,
        'file_name' => 'old-cover.jpg',
        'file_path' => $oldThumbnailPath,
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    DB::table('project_members')->insert([
        'project_id' => $project->project_id,
        'user_id' => $participant->user_id,
        'member_role' => 'Project Lead',
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    DB::table('project_tools')->insert([
        'tool_id' => 'TOOL-EXISTING-01',
        'project_id' => $project->project_id,
        'tool_name' => 'Figma',
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    $this->actingAs($participant);

    $this->get(route('dashboard.peserta.project.edit', $project->project_id))
        ->assertOk()
        ->assertSee('Lanjutkan Draft Project')
        ->assertSee('old-cover.jpg')
        ->assertSee('src="'.$project->thumbnail_display_url.'"', false)
        ->assertSee('Project Lead')
        ->assertSee('Figma')
        ->assertSee('method="POST"', false)
        ->assertSee('name="_method" value="PUT"', false);

    $legacyThumbnailUrl = "http://localhost:8000/storage/{$oldThumbnailPath}";
    expect(Project::make(['thumbnail_url' => $legacyThumbnailUrl])->thumbnail_display_url)
        ->toBe($legacyThumbnailUrl);

    $this->put(
        route('dashboard.peserta.project.update', $project->project_id),
        [...draftWorkflowData('Draft yang diperbarui'), 'thumbnail' => UploadedFile::fake()->create('new-cover.jpg', 10, 'image/jpeg')],
    )->assertRedirect(route('dashboard.peserta'));

    $project->refresh();
    $newThumbnailPath = DB::table('project_files')
        ->where('project_id', $project->project_id)
        ->value('file_path');
    expect($project->title)->toBe('Draft yang diperbarui')
        ->and($project->status)->toBe('Draft')
        ->and($newThumbnailPath)->not->toBe($oldThumbnailPath);
    Storage::disk('public')->assertMissing($oldThumbnailPath);
    Storage::disk('public')->assertExists($newThumbnailPath);
    $this->assertDatabaseHas('audit_logs', [
        'user_id' => $participant->user_id,
        'action' => 'DRAFT_SAVED',
        'description' => 'Menyimpan draft project "Draft yang diperbarui".',
    ]);

    $submissionData = [
        'submission_action' => 'Submitted',
        'title' => 'Draft yang diperbarui',
        'field_id' => 'FIELD-TEST',
        'period_id' => 'PERIOD-TEST',
        'description' => str_repeat('project ', 150),
        'project_link' => 'https://example.test/project',
        'members' => [
            ['user_id' => $participant->user_id, 'member_role' => 'Project Lead'],
        ],
        'tools' => ['Laravel'],
    ];

    $this->put(
        route('dashboard.peserta.project.update', $project->project_id),
        $submissionData,
    )->assertRedirect(route('dashboard.peserta'));

    $project->refresh();
    expect($project->status)->toBe('Submitted')
        ->and($project->submitted_at)->not->toBeNull()
        ->and($project->thumbnail_url)->toBe($newThumbnailPath);
    $this->assertDatabaseHas('project_members', [
        'project_id' => $project->project_id,
        'user_id' => $participant->user_id,
        'member_role' => 'Project Lead',
    ]);
    $this->assertDatabaseHas('project_tools', [
        'project_id' => $project->project_id,
        'tool_name' => 'Laravel',
    ]);
    $submissionLog = DB::table('audit_logs')
        ->where('user_id', $participant->user_id)
        ->where('action', 'PROJECT_SUBMITTED')
        ->first();
    expect($submissionLog?->description)
        ->toStartWith('Peserta mengajukan project "Draft yang diperbarui" dari draft sebagai versi v1.0 (')
        ->toEndWith(').');

    $this->get(route('dashboard.peserta'))
        ->assertOk()
        ->assertSee('aria-current="step" >Review Mentor', false)
        ->assertSee('Peserta mengajukan project "Draft yang diperbarui" dari draft sebagai versi v1.0')
        ->assertSee('oleh Peserta Dua');
    $this->get(route('dashboard.peserta.project.edit', $project->project_id))
        ->assertNotFound();
    $this->get(route('dashboard.peserta.project.create'))
        ->assertRedirect(route('dashboard.peserta'))
        ->assertSessionHas('status', 'Kamu sudah memiliki project.');
});

it('does not expose another participant draft edit page', function () {
    $this->withoutVite();
    draftWorkflowReferences();
    $owner = draftWorkflowUser('USER-PESERTA-03', 'Pemilik Draft');
    $otherParticipant = draftWorkflowUser('USER-PESERTA-04', 'Peserta Lain');
    $project = draftWorkflowProject($owner);
    $this->actingAs($otherParticipant);

    $this->get(route('dashboard.peserta.project.edit', $project->project_id))
        ->assertNotFound();
    $this->put(
        route('dashboard.peserta.project.update', $project->project_id),
        draftWorkflowData(),
    )->assertForbidden();
});

it('shows submitted projects to members but keeps project actions creator-only', function () {
    $this->withoutVite();
    Storage::fake('public');
    draftWorkflowReferences();
    $owner = draftWorkflowUser('USER-PESERTA-09', 'Andi Peserta');
    $member = draftWorkflowUser('USER-PESERTA-10', 'Dina Peserta');

    $this->actingAs($owner)
        ->post(route('dashboard.peserta.project.store'), [
            'submission_action' => 'Submitted',
            'title' => 'Project Andi dan Dina',
            'field_id' => 'FIELD-TEST',
            'period_id' => 'PERIOD-TEST',
            'description' => str_repeat('Project multimedia ', 150),
            'project_link' => 'https://example.test/project',
            'members' => [
                ['user_id' => $member->user_id, 'member_role' => 'UI Designer'],
            ],
            'tools' => ['Laravel'],
            'thumbnail' => homeControllerTestPngUpload(),
        ])
        ->assertRedirect(route('dashboard.peserta'));

    $project = Project::query()->where('created_by', $owner->user_id)->firstOrFail();
    $this->actingAs($member)
        ->get(route('dashboard.peserta'))
        ->assertOk()
        ->assertSee('Project Andi dan Dina');

    $this->get(route('dashboard.peserta.project.show', $project->project_id))
        ->assertOk()
        ->assertSee('Project Andi dan Dina');
    $this->get(route('dashboard.peserta.project.edit', $project->project_id))
        ->assertNotFound();
    $this->put(route('dashboard.peserta.project.update', $project->project_id), draftWorkflowData())
        ->assertForbidden();

    DB::table('projects')
        ->where('project_id', $project->project_id)
        ->update(['status' => 'Revision Required']);
    $this->post(route('dashboard.peserta.project.resubmit', $project->project_id), [
        'revision_notes' => 'Perbaikan draft.',
        'project_link' => 'https://example.test/project',
        'integrity' => '1',
    ])->assertNotFound();

    $this->get(route('dashboard.peserta.project.create'))
        ->assertRedirect(route('dashboard.peserta'))
        ->assertSessionHas('status', 'Kamu sudah memiliki project.');
    $this->from(route('dashboard.peserta.project.create'))
        ->post(route('dashboard.peserta.project.store'), draftWorkflowData())
        ->assertRedirect(route('dashboard.peserta.project.create'))
        ->assertSessionHasErrors(['project' => 'Kamu sudah memiliki project.']);

    $anotherParticipant = draftWorkflowUser('USER-PESERTA-11', 'Citra Peserta');
    $this->actingAs($anotherParticipant)
        ->get(route('dashboard.peserta.project.create'))
        ->assertOk()
        ->assertDontSee($member->user_id);
    $this->from(route('dashboard.peserta.project.create'))
        ->post(route('dashboard.peserta.project.store'), [
            ...draftWorkflowData(),
            'members' => [
                ['user_id' => $member->user_id, 'member_role' => 'UI Designer'],
            ],
        ])
        ->assertRedirect(route('dashboard.peserta.project.create'))
        ->assertSessionHasErrors('members.0.user_id');
});

it('hides a draft from participants who are only its members', function () {
    $this->withoutVite();
    draftWorkflowReferences();
    $owner = draftWorkflowUser('USER-PESERTA-12', 'Pemilik Draft');
    $member = draftWorkflowUser('USER-PESERTA-13', 'Anggota Draft');
    $project = draftWorkflowProject($owner);
    DB::table('project_members')->insert([
        'project_id' => $project->project_id,
        'user_id' => $member->user_id,
        'member_role' => 'UI Designer',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $this->actingAs($member)
        ->get(route('dashboard.peserta'))
        ->assertOk()
        ->assertSee('Belum ada project')
        ->assertDontSee('Progres Project');
});

it('serves uploaded thumbnails to authenticated users and keeps draft thumbnails private', function () {
    $this->withoutVite();
    Storage::fake('public');
    draftWorkflowReferences();
    $owner = draftWorkflowUser('USER-PESERTA-14', 'Pemilik Thumbnail');
    $unrelatedParticipant = draftWorkflowUser('USER-PESERTA-15', 'Peserta Lain');

    $this->actingAs($owner)
        ->post(route('dashboard.peserta.project.store'), [
            'submission_action' => 'Submitted',
            'title' => 'Project dengan Thumbnail',
            'field_id' => 'FIELD-TEST',
            'period_id' => 'PERIOD-TEST',
            'description' => str_repeat('Project multimedia ', 150),
            'project_link' => 'https://example.test/project',
            'members' => [
                ['user_id' => $owner->user_id, 'member_role' => 'Project Lead'],
            ],
            'tools' => ['Laravel'],
            'thumbnail' => homeControllerTestPngUpload(),
        ])
        ->assertRedirect(route('dashboard.peserta'));

    $project = Project::query()->where('created_by', $owner->user_id)->firstOrFail();
    expect($project->thumbnail_url)->toStartWith("projects/{$project->project_id}/");
    expect($project->thumbnail_display_url)->toStartWith('/media/projects/');
    Storage::disk('public')->assertExists($project->thumbnail_url);

    $this->actingAs($owner)
        ->get($project->thumbnail_display_url)
        ->assertOk()
        ->assertHeader('Cache-Control', 'no-store, private');
    $this->actingAs($unrelatedParticipant)
        ->get($project->thumbnail_display_url)
        ->assertOk();
    $this->get(route('storage.media.show', ['path' => $project->thumbnail_url]))
        ->assertOk();

    $project->update(['status' => 'Draft']);
    $this->actingAs($owner)
        ->get($project->thumbnail_display_url)
        ->assertOk();
    $this->actingAs($unrelatedParticipant)
        ->get($project->thumbnail_display_url)
        ->assertForbidden();

    $project->update(['status' => 'Published']);
    $this->get($project->thumbnail_display_url)
        ->assertOk()
        ->assertHeader('Cache-Control', 'max-age=3600, public');

    $nonThumbnailPath = "projects/{$project->project_id}/supporting-file.png";
    Storage::disk('public')->put($nonThumbnailPath, 'supporting file');
    $this->actingAs($unrelatedParticipant)
        ->get(route('media.show', ['path' => $nonThumbnailPath]))
        ->assertOk()
        ->assertHeader('Cache-Control', 'no-store, private');
});

it('allows guests to access only thumbnails of published projects', function () {
    Storage::fake('public');
    draftWorkflowReferences();
    $publishedOwner = draftWorkflowUser('USER-PESERTA-16', 'Pemilik Published');
    $draftOwner = draftWorkflowUser('USER-PESERTA-17', 'Pemilik Draft');
    $publishedPath = 'projects/PROJ-PESERTA-16/cover.png';
    $draftPath = 'projects/PROJ-PESERTA-17/cover.png';
    $otherFilePath = 'projects/PROJ-PESERTA-16/supporting-file.png';
    draftWorkflowProject($publishedOwner, 'Published', $publishedPath);
    draftWorkflowProject($draftOwner, 'Draft', $draftPath);
    Storage::disk('public')->put($publishedPath, 'published thumbnail');
    Storage::disk('public')->put($draftPath, 'draft thumbnail');
    Storage::disk('public')->put($otherFilePath, 'not a thumbnail');

    $this->get(route('media.show', ['path' => $publishedPath]))
        ->assertOk()
        ->assertHeader('Cache-Control', 'max-age=3600, public');
    $this->get(route('media.show', ['path' => $draftPath]))->assertNotFound();
    $this->get(route('media.show', ['path' => $otherFilePath]))->assertNotFound();
});

it('treats a zero thumbnail value as missing', function () {
    foreach (['0', 0, false, ''] as $thumbnail) {
        expect(Project::make(['thumbnail_url' => $thumbnail])->thumbnail_display_url)->toBeNull();
    }
});

it('returns a thumbnail validation error when storing a new project file fails', function () {
    draftWorkflowReferences();
    $participant = draftWorkflowUser('USER-PESERTA-18', 'Peserta Upload Gagal');
    homeControllerTestFailingMediaDisk(false);
    Log::shouldReceive('error')
        ->once()
        ->with('The uploaded file was not stored at a valid project path.');

    $this->actingAs($participant)
        ->post(route('dashboard.peserta.project.store'), [
            'submission_action' => 'Submitted',
            'title' => 'Project Upload Gagal',
            'field_id' => 'FIELD-TEST',
            'period_id' => 'PERIOD-TEST',
            'description' => str_repeat('Project multimedia ', 150),
            'project_link' => 'https://example.test/project',
            'members' => [
                ['user_id' => $participant->user_id, 'member_role' => 'Project Lead'],
            ],
            'tools' => ['Laravel'],
            'thumbnail' => homeControllerTestPngUpload(),
        ])
        ->assertSessionHasErrors(['thumbnail' => 'Gagal menyimpan file, coba lagi.']);

    $this->assertDatabaseCount('projects', 0);
    $this->assertDatabaseCount('project_files', 0);
});

it('explains when a thumbnail exceeds the application size limit', function () {
    draftWorkflowReferences();
    $participant = draftWorkflowUser('USER-PESERTA-21', 'Peserta Thumbnail Besar');

    $this->actingAs($participant)
        ->post(route('dashboard.peserta.project.store'), [
            ...draftWorkflowData(),
            'thumbnail' => homeControllerTestPngUpload('cover.png', 5 * 1024 * 1024),
        ])
        ->assertSessionHasErrors([
            'thumbnail' => 'Ukuran thumbnail terlalu besar. Maksimal 5 MB.',
        ]);
});

it('explains when a thumbnail has an unsupported file type', function () {
    draftWorkflowReferences();
    $participant = draftWorkflowUser('USER-PESERTA-22', 'Peserta Thumbnail Format');

    $this->actingAs($participant)
        ->post(route('dashboard.peserta.project.store'), [
            ...draftWorkflowData(),
            'thumbnail' => UploadedFile::fake()->create('cover.pdf', 20, 'application/pdf'),
        ])
        ->assertSessionHasErrors([
            'thumbnail' => 'Jenis file tidak didukung. Pilih gambar JPG, PNG, atau WEBP.',
        ]);
});

it('explains when PHP rejects a thumbnail because it exceeds upload_max_filesize', function () {
    draftWorkflowReferences();
    $participant = draftWorkflowUser('USER-PESERTA-23', 'Peserta Batas PHP');
    $temporaryPath = tempnam(sys_get_temp_dir(), 'thumbnail-upload-');
    file_put_contents($temporaryPath, 'oversized upload');
    $thumbnail = new UploadedFile($temporaryPath, 'cover.png', 'image/png', UPLOAD_ERR_INI_SIZE, true);

    try {
        $this->actingAs($participant)
            ->post(route('dashboard.peserta.project.store'), [
                ...draftWorkflowData(),
                'thumbnail' => $thumbnail,
            ])
            ->assertSessionHasErrors([
                'thumbnail' => 'File thumbnail melebihi batas PHP saat ini ('.ini_get('upload_max_filesize').'). Batas aplikasi 5 MB. Ubah upload_max_filesize di php.ini server lokal menjadi minimal 5M, lalu restart server.',
            ]);
    } finally {
        unlink($temporaryPath);
    }
});

it('returns a thumbnail validation error when replacing a draft thumbnail fails', function () {
    draftWorkflowReferences();
    $participant = draftWorkflowUser('USER-PESERTA-19', 'Peserta Update Gagal');
    $project = draftWorkflowProject($participant, 'Draft', 'projects/old-cover.png');
    homeControllerTestFailingMediaDisk(new RuntimeException('storage upload failed'));
    Log::shouldReceive('error')->once()->with('storage upload failed');

    $this->actingAs($participant)
        ->put(route('dashboard.peserta.project.update', $project->project_id), [
            ...draftWorkflowData(),
            'thumbnail' => homeControllerTestPngUpload('new-cover.png'),
        ])
        ->assertSessionHasErrors(['thumbnail' => 'Gagal menyimpan file, coba lagi.']);

    expect($project->fresh()->thumbnail_url)->toBe('projects/old-cover.png');
    $this->assertDatabaseCount('project_files', 0);
});

it('returns a revision file validation error when storing a resubmission fails', function () {
    draftWorkflowReferences();
    $participant = draftWorkflowUser('USER-PESERTA-20', 'Peserta Revisi Gagal');
    $project = draftWorkflowProject($participant, 'Revision Required');
    homeControllerTestFailingMediaDisk(new RuntimeException('revision upload failed'));
    Log::shouldReceive('error')->once()->with('revision upload failed');

    $this->actingAs($participant)
        ->post(route('dashboard.peserta.project.resubmit', $project->project_id), [
            'revision_notes' => 'Perbaikan project.',
            'project_link' => 'https://example.test/project',
            'revision_file' => homeControllerTestPngUpload('revision.png'),
            'integrity' => '1',
        ])
        ->assertSessionHasErrors(['revision_file' => 'Gagal menyimpan file, coba lagi.']);

    expect($project->fresh()->status)->toBe('Revision Required');
    $this->assertDatabaseCount('project_versions', 0);
    $this->assertDatabaseCount('project_files', 0);
});

it('marks each workflow status at the correct progress step', function () {
    $this->withoutVite();
    draftWorkflowReferences();
    $participant = draftWorkflowUser('USER-PESERTA-05', 'Peserta Lima');
    $project = draftWorkflowProject($participant);
    $this->actingAs($participant);

    $activeSteps = [
        'Draft' => 'Draft',
        'Submitted' => 'Review Mentor',
        'In Review' => 'Review Mentor',
        'Resubmitted' => 'Review Mentor',
        'Revision Required' => 'Review Mentor',
        'Approved' => 'Disetujui',
        'Published' => 'Dipublikasi',
    ];

    foreach ($activeSteps as $status => $activeStep) {
        DB::table('projects')
            ->where('project_id', $project->project_id)
            ->update(['status' => $status]);

        $response = $this->get(route('dashboard.peserta'))
            ->assertOk();

        if ($status === 'Published') {
            expect(substr_count($response->getContent(), '✓'))->toBe(5);
        } else {
            $response->assertSee('aria-current="step" >'.$activeStep, false);
        }
    }

    DB::table('projects')
        ->where('project_id', $project->project_id)
        ->update(['status' => 'Revision Required']);
    $this->get(route('dashboard.peserta'))->assertSee('Perlu Revisi');

    DB::table('projects')
        ->where('project_id', $project->project_id)
        ->update(['status' => 'Archived']);
    $archivedResponse = $this->get(route('dashboard.peserta'))
        ->assertOk()
        ->assertSee('Diarsipkan');
    expect(substr_count($archivedResponse->getContent(), '✓'))->toBe(5);
});

it('displays activity actions as readable title case', function () {
    $this->withoutVite();
    draftWorkflowReferences();
    $participant = draftWorkflowUser('USER-PESERTA-06', 'Peserta Enam');
    $project = draftWorkflowProject($participant, 'Published');
    $otherParticipant = draftWorkflowUser('USER-PESERTA-07', 'Peserta Tujuh');
    $otherProject = draftWorkflowProject($otherParticipant, 'Published');

    foreach (['PROJECT_SUBMITTED', 'PROJECT_PUBLISHED'] as $index => $action) {
        DB::table('audit_logs')->insert([
            'log_id' => 'LOG-ACTIVITY-'.$index,
            'user_id' => $participant->user_id,
            'project_id' => $project->project_id,
            'action' => $action,
            'description' => $action,
            'created_at' => now()->addSeconds($index),
            'updated_at' => now()->addSeconds($index),
        ]);
    }

    DB::table('audit_logs')->insert([
        'log_id' => 'LOG-ACTIVITY-OTHER',
        'user_id' => $participant->user_id,
        'project_id' => $otherProject->project_id,
        'action' => 'OTHER_PROJECT_EVENT',
        'description' => 'Aktivitas project lain.',
        'created_at' => now()->addMinute(),
        'updated_at' => now()->addMinute(),
    ]);

    DB::table('reviews')->insert([
        'review_id' => 'REV-ACTIVITY-01',
        'project_id' => $project->project_id,
        'reviewer_id' => $participant->user_id,
        'comment' => 'Review tersimpan.',
        'rating' => '5',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $this->actingAs($participant)
        ->get(route('dashboard.peserta'))
        ->assertOk()
        ->assertSee('Mentor Review')
        ->assertSee('Project Submitted')
        ->assertSee('Project Published')
        ->assertDontSee('Aktivitas project lain.')
        ->assertDontSee('M E N T O R R E V I E W')
        ->assertDontSee('P R O J E C T S U B M I T T E D')
        ->assertDontSee('P R O J E C T P U B L I S H E D');
});
