<?php

use App\Actions\Tasks\UploadTaskSubmissionAction;
use App\Exceptions\Tasks\TaskActionException;
use App\Models\Group;
use App\Models\Task;
use App\Models\TaskSubmission;
use App\Models\User;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

function makeSubmissionFixture(bool $withRole = false): array
{
    $leader = User::factory()->create();
    $roleLeader = User::factory()->create();
    $assignee = User::factory()->create();
    $reviewer = User::factory()->create();
    $peer = User::factory()->create();
    $outsider = User::factory()->create();

    $group = Group::create([
        'name' => 'Submission Test Group',
        'creator_user_id' => $leader->id,
        'leader_user_id' => $leader->id,
    ]);

    foreach ([$leader, $roleLeader, $assignee, $reviewer, $peer] as $member) {
        $group->memberships()->create(['user_id' => $member->id]);
    }

    $role = null;
    if ($withRole) {
        $role = $group->roles()->create([
            'name' => 'Backend',
            'leader_user_id' => $roleLeader->id,
        ]);
        $role->members()->attach([$roleLeader->id, $assignee->id]);
    }

    $project = $group->projects()->create([
        'created_by' => $leader->id,
        'title' => 'Submission Project',
    ]);

    $task = $project->tasks()->create([
        'created_by' => $leader->id,
        'role_id' => $role?->id,
        'reviewer_user_id' => $reviewer->id,
        'title' => 'Design Specification',
        'status' => Task::STATUS_IN_PROGRESS,
    ]);
    $task->assignment()->create(['user_id' => $assignee->id]);

    return compact('leader', 'roleLeader', 'assignee', 'reviewer', 'peer', 'outsider', 'group', 'role', 'project', 'task');
}

test('assignee can upload a single file stored privately with a system-generated key', function () {
    Storage::fake(TaskSubmission::STORAGE_DISK);
    $fixture = makeSubmissionFixture();

    $file = UploadedFile::fake()->create('thesis-draft.pdf', 250, 'application/pdf');

    $this->actingAs($fixture['assignee'])
        ->post(route('groups.tasks.submissions.store', [$fixture['group'], $fixture['task']]), [
            'files' => [$file],
        ])
        ->assertRedirect()
        ->assertSessionHas('success', 'Submission version 1 uploaded.');

    $submission = TaskSubmission::firstOrFail();

    expect($submission->version)->toBe(1)
        ->and($submission->task_id)->toBe($fixture['task']->id)
        ->and($submission->user_id)->toBe($fixture['assignee']->id)
        ->and($submission->original_name)->toBe('thesis-draft.pdf')
        ->and($submission->size_bytes)->toBeGreaterThan(0)
        ->and($submission->storage_path)->not->toContain('thesis-draft')
        ->and($submission->storage_path)->toStartWith("submissions/{$fixture['group']->public_id}/{$fixture['task']->public_id}/")
        ->and(Str::isUuid($submission->public_id))->toBeTrue()
        ->and($submission->toArray())->not->toHaveKey('storage_path');

    Storage::disk(TaskSubmission::STORAGE_DISK)->assertExists($submission->storage_path);
});

test('multi-file batch shares one version and revised uploads preserve full history', function () {
    Storage::fake(TaskSubmission::STORAGE_DISK);
    $fixture = makeSubmissionFixture();

    $batchOne = [
        UploadedFile::fake()->create('report.pdf', 100, 'application/pdf'),
        UploadedFile::fake()->create('diagram.png', 50, 'image/png'),
        UploadedFile::fake()->create('notes.txt', 20, 'text/plain'),
    ];

    $this->actingAs($fixture['assignee'])
        ->post(route('groups.tasks.submissions.store', [$fixture['group'], $fixture['task']]), [
            'files' => $batchOne,
        ])
        ->assertRedirect()
        ->assertSessionHas('success', 'Submission version 1 uploaded.');

    $batchTwo = [
        UploadedFile::fake()->create('report-v2.pdf', 120, 'application/pdf'),
        UploadedFile::fake()->create('archive.zip', 200, 'application/zip'),
    ];

    $this->actingAs($fixture['assignee'])
        ->post(route('groups.tasks.submissions.store', [$fixture['group'], $fixture['task']]), [
            'files' => $batchTwo,
        ])
        ->assertRedirect()
        ->assertSessionHas('success', 'Submission version 2 uploaded.');

    $submissions = $fixture['task']->submissions()->orderBy('version')->orderBy('id')->get();

    expect($submissions)->toHaveCount(5)
        ->and($submissions->where('version', 1)->pluck('original_name')->all())
        ->toBe(['report.pdf', 'diagram.png', 'notes.txt'])
        ->and($submissions->where('version', 2)->pluck('original_name')->all())
        ->toBe(['report-v2.pdf', 'archive.zip']);

    foreach ($submissions as $submission) {
        Storage::disk(TaskSubmission::STORAGE_DISK)->assertExists($submission->storage_path);
    }

    expect($submissions->pluck('storage_path')->unique())->toHaveCount(5);
});

test('all allowed document, image, and archive extensions are accepted', function () {
    Storage::fake(TaskSubmission::STORAGE_DISK);
    $fixture = makeSubmissionFixture();

    $allowedFiles = [
        UploadedFile::fake()->create('doc.pdf', 10, 'application/pdf'),
        UploadedFile::fake()->create('legacy.doc', 10, 'application/msword'),
        UploadedFile::fake()->create('modern.docx', 10, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'),
        UploadedFile::fake()->create('slides.ppt', 10, 'application/vnd.ms-powerpoint'),
        UploadedFile::fake()->create('slides.pptx', 10, 'application/vnd.openxmlformats-officedocument.presentationml.presentation'),
        UploadedFile::fake()->create('sheet.xls', 10, 'application/vnd.ms-excel'),
        UploadedFile::fake()->create('sheet.xlsx', 10, 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'),
        UploadedFile::fake()->create('plain.txt', 10, 'text/plain'),
        UploadedFile::fake()->create('readme.md', 10, 'text/markdown'),
        UploadedFile::fake()->create('photo.png', 20, 'image/png'),
        UploadedFile::fake()->create('photo.jpg', 20, 'image/jpeg'),
        UploadedFile::fake()->create('photo.jpeg', 20, 'image/jpeg'),
        UploadedFile::fake()->create('bundle.zip', 10, 'application/zip'),
    ];

    foreach (array_chunk($allowedFiles, TaskSubmission::MAX_FILES_PER_UPLOAD) as $chunk) {
        $this->actingAs($fixture['assignee'])
            ->post(route('groups.tasks.submissions.store', [$fixture['group'], $fixture['task']]), [
                'files' => $chunk,
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success');
    }

    expect(TaskSubmission::count())->toBe(count($allowedFiles));
});

test('banned file types and spoofed mime extensions are rejected', function (string $name, string $mime) {
    Storage::fake(TaskSubmission::STORAGE_DISK);
    $fixture = makeSubmissionFixture();

    $file = UploadedFile::fake()->create($name, 10, $mime);

    $this->actingAs($fixture['assignee'])
        ->post(route('groups.tasks.submissions.store', [$fixture['group'], $fixture['task']]), [
            'files' => [$file],
        ])
        ->assertSessionHasErrors('files.0');

    expect(TaskSubmission::count())->toBe(0);
    expect(Storage::disk(TaskSubmission::STORAGE_DISK)->allFiles())->toBe([]);
})->with([
    'php script' => ['shell.php', 'application/x-php'],
    'executable' => ['payload.exe', 'application/x-msdownload'],
    'html file' => ['xss.html', 'text/html'],
    'svg image' => ['vector.svg', 'image/svg+xml'],
    'spoofed pdf containing php' => ['fake.pdf', 'application/x-php'],
]);

test('oversized files over 10 MB are rejected', function () {
    Storage::fake(TaskSubmission::STORAGE_DISK);
    $fixture = makeSubmissionFixture();

    $oversized = UploadedFile::fake()->create('too-large.pdf', TaskSubmission::MAX_FILE_SIZE_KB + 1, 'application/pdf');

    $this->actingAs($fixture['assignee'])
        ->post(route('groups.tasks.submissions.store', [$fixture['group'], $fixture['task']]), [
            'files' => [$oversized],
        ])
        ->assertSessionHasErrors('files.0');

    expect(TaskSubmission::count())->toBe(0);
    expect(Storage::disk(TaskSubmission::STORAGE_DISK)->allFiles())->toBe([]);
});

test('uploading more than 5 files in one batch is rejected', function () {
    Storage::fake(TaskSubmission::STORAGE_DISK);
    $fixture = makeSubmissionFixture();

    $tooMany = [];
    for ($i = 1; $i <= TaskSubmission::MAX_FILES_PER_UPLOAD + 1; $i++) {
        $tooMany[] = UploadedFile::fake()->create("file-{$i}.txt", 10, 'text/plain');
    }

    $this->actingAs($fixture['assignee'])
        ->post(route('groups.tasks.submissions.store', [$fixture['group'], $fixture['task']]), [
            'files' => $tooMany,
        ])
        ->assertSessionHasErrors('files');

    expect(TaskSubmission::count())->toBe(0);
    expect(Storage::disk(TaskSubmission::STORAGE_DISK)->allFiles())->toBe([]);
});

test('only task assignee can upload submissions and authorization runs before validation', function () {
    $this->withoutVite();
    Storage::fake(TaskSubmission::STORAGE_DISK);
    $fixture = makeSubmissionFixture(withRole: true);

    foreach ([$fixture['leader'], $fixture['roleLeader'], $fixture['reviewer'], $fixture['peer']] as $actor) {
        $this->actingAs($actor)
            ->post(route('groups.tasks.submissions.store', [$fixture['group'], $fixture['task']]), [
                'files' => [],
            ])
            ->assertForbidden();
    }

    $this->actingAs($fixture['outsider'])
        ->post(route('groups.tasks.submissions.store', [$fixture['group'], $fixture['task']]), [
            'files' => [UploadedFile::fake()->create('note.txt', 10, 'text/plain')],
        ])
        ->assertNotFound();

    expect(TaskSubmission::count())->toBe(0);
});

test('unauthenticated, non-member, broken UUID, and cross-group downloads are blocked', function () {
    $this->withoutVite();
    Storage::fake(TaskSubmission::STORAGE_DISK);
    $fixture = makeSubmissionFixture();

    $this->actingAs($fixture['assignee'])
        ->post(route('groups.tasks.submissions.store', [$fixture['group'], $fixture['task']]), [
            'files' => [UploadedFile::fake()->create('secret.pdf', 50, 'application/pdf')],
        ])
        ->assertRedirect();

    $submission = TaskSubmission::firstOrFail();

    $otherGroup = Group::create([
        'name' => 'Other Group',
        'creator_user_id' => $fixture['leader']->id,
        'leader_user_id' => $fixture['leader']->id,
    ]);
    $otherGroup->memberships()->create(['user_id' => $fixture['leader']->id]);

    $this->app['auth']->forgetGuards();

    $this->get(route('groups.submissions.download', [$fixture['group'], $submission]))
        ->assertRedirect(route('login'));

    $this->actingAs($fixture['outsider'])
        ->get(route('groups.submissions.download', [$fixture['group'], $submission]))
        ->assertNotFound();

    $this->actingAs($fixture['leader'])
        ->get("/groups/{$fixture['group']->public_id}/submissions/".Str::orderedUuid().'/download')
        ->assertNotFound();

    $this->actingAs($fixture['leader'])
        ->get(route('groups.submissions.download', [$otherGroup, $submission]))
        ->assertNotFound();
});

test('unauthorized active group member and unrelated role leader receive 403 on download', function () {
    config(['inertia.testing.ensure_pages_exist' => false]);
    $this->withoutVite();

    Storage::fake(TaskSubmission::STORAGE_DISK);
    $fixture = makeSubmissionFixture(withRole: true);

    $otherRoleLeader = User::factory()->create();
    $fixture['group']->memberships()->create(['user_id' => $otherRoleLeader->id]);
    $fixture['group']->roles()->create([
        'name' => 'Frontend',
        'leader_user_id' => $otherRoleLeader->id,
    ]);

    $this->actingAs($fixture['assignee'])
        ->post(route('groups.tasks.submissions.store', [$fixture['group'], $fixture['task']]), [
            'files' => [UploadedFile::fake()->create('private.pdf', 50, 'application/pdf')],
        ])
        ->assertRedirect();

    $submission = TaskSubmission::firstOrFail();

    foreach ([$fixture['peer'], $otherRoleLeader] as $unauthorized) {
        $this->actingAs($unauthorized)
            ->get(route('groups.submissions.download', [$fixture['group'], $submission]))
            ->assertForbidden()
            ->assertInertia(fn (Assert $page) => $page
                ->component('error')
                ->where('status', 403)
                ->missing('task')
                ->missing('submissions')
            );
    }
});

test('assignee, group leader, task role leader, and assigned reviewer receive 5-minute signed attachment download URLs', function () {
    $capturedCalls = [];
    Storage::fake(TaskSubmission::STORAGE_DISK);
    Storage::disk(TaskSubmission::STORAGE_DISK)->buildTemporaryUrlsUsing(
        function (string $path, DateTimeInterface $expiration, array $options) use (&$capturedCalls): string {
            $capturedCalls[] = compact('path', 'expiration', 'options');

            return 'https://private-storage.example/signed?path='.urlencode($path);
        }
    );

    $fixture = makeSubmissionFixture(withRole: true);

    $this->actingAs($fixture['assignee'])
        ->post(route('groups.tasks.submissions.store', [$fixture['group'], $fixture['task']]), [
            'files' => [UploadedFile::fake()->create('deliverable "final".pdf', 50, 'application/pdf')],
        ])
        ->assertRedirect();

    $submission = TaskSubmission::firstOrFail();

    $authorizedUsers = [
        $fixture['assignee'],
        $fixture['leader'],
        $fixture['roleLeader'],
        $fixture['reviewer'],
    ];

    foreach ($authorizedUsers as $user) {
        $response = $this->actingAs($user)
            ->get(route('groups.submissions.download', [$fixture['group'], $submission]));

        $response->assertRedirect('https://private-storage.example/signed?path='.urlencode($submission->storage_path));
    }

    expect($capturedCalls)->toHaveCount(4);

    foreach ($capturedCalls as $call) {
        expect($call['path'])->toBe($submission->storage_path);
        expect($call['options'])->toHaveKey('ResponseContentDisposition');
        expect($call['options']['ResponseContentDisposition'])->toStartWith('attachment; filename=');
        expect($call['options']['ResponseContentDisposition'])->not->toContain("\n");
        expect($call['expiration']->getTimestamp())->toBeGreaterThan(now()->addMinutes(4)->getTimestamp());
        expect($call['expiration']->getTimestamp())->toBeLessThanOrEqual(now()->addMinutes(5)->addSeconds(5)->getTimestamp());
    }
});

test('task detail query exposes allowlisted submissions ordered by version desc without storage_path', function () {
    config(['inertia.testing.ensure_pages_exist' => false]);
    $this->withoutVite();

    Storage::fake(TaskSubmission::STORAGE_DISK);
    $fixture = makeSubmissionFixture();

    $this->actingAs($fixture['assignee'])
        ->post(route('groups.tasks.submissions.store', [$fixture['group'], $fixture['task']]), [
            'files' => [UploadedFile::fake()->create('v1.txt', 10, 'text/plain')],
        ]);

    $this->actingAs($fixture['assignee'])
        ->post(route('groups.tasks.submissions.store', [$fixture['group'], $fixture['task']]), [
            'files' => [UploadedFile::fake()->create('v2.txt', 15, 'text/plain')],
        ]);

    $this->actingAs($fixture['leader'])
        ->get(route('groups.tasks.show', [$fixture['group'], $fixture['task']]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('tasks/show')
            ->has('group')
            ->has('project')
            ->has('task')
            ->has('allowed_status_transitions')
            ->has('can_review')
            ->has('is_read_only_viewer')
            ->has('can_ask_clarification')
            ->has('can_answer_clarification')
            ->has('submissions', 2)
            ->where('submissions.0.version', 2)
            ->where('submissions.0.original_name', 'v2.txt')
            ->missing('submissions.0.storage_path')
            ->where('submissions.1.version', 1)
            ->where('submissions.1.original_name', 'v1.txt')
            ->missing('submissions.1.storage_path')
            ->has('feedback')
            ->has('extension_requests')
            ->has('clarifications')
        );
});

test('storage failure cleans up uploaded files and does not persist partial database records', function () {
    $fixture = makeSubmissionFixture();
    $deletedPaths = [];

    $mockDisk = Mockery::mock(Filesystem::class);
    $mockDisk->shouldReceive('putFileAs')
        ->once()
        ->andReturn('submissions/fake/first.txt');
    $mockDisk->shouldReceive('putFileAs')
        ->once()
        ->andReturn(false);
    $mockDisk->shouldReceive('delete')
        ->once()
        ->with(['submissions/fake/first.txt'])
        ->andReturnUsing(function (array $paths) use (&$deletedPaths): bool {
            $deletedPaths = $paths;

            return true;
        });

    Storage::shouldReceive('disk')
        ->with(TaskSubmission::STORAGE_DISK)
        ->andReturn($mockDisk);

    $action = app(UploadTaskSubmissionAction::class);

    expect(fn () => $action->execute($fixture['task'], $fixture['assignee'], [
        UploadedFile::fake()->create('first.txt', 10, 'text/plain'),
        UploadedFile::fake()->create('second.txt', 10, 'text/plain'),
    ]))->toThrow(TaskActionException::class);

    expect($deletedPaths)->toBe(['submissions/fake/first.txt']);
    expect(TaskSubmission::count())->toBe(0);
});

test('deleting uploader preserves submission history with null user_id', function () {
    Storage::fake(TaskSubmission::STORAGE_DISK);
    $fixture = makeSubmissionFixture();

    $this->actingAs($fixture['assignee'])
        ->post(route('groups.tasks.submissions.store', [$fixture['group'], $fixture['task']]), [
            'files' => [UploadedFile::fake()->create('kept.pdf', 20, 'application/pdf')],
        ])
        ->assertRedirect();

    $submission = TaskSubmission::firstOrFail();
    $fixture['assignee']->delete();

    $submission->refresh();
    expect($submission->user_id)->toBeNull();
    expect($submission->original_name)->toBe('kept.pdf');
});

test('database check constraints reject invalid version and size_bytes values', function () {
    $fixture = makeSubmissionFixture();

    expect(fn () => TaskSubmission::create([
        'task_id' => $fixture['task']->id,
        'user_id' => $fixture['assignee']->id,
        'version' => 0,
        'original_name' => 'bad.txt',
        'mime_type' => 'text/plain',
        'size_bytes' => 100,
        'storage_path' => 'submissions/test/bad-version.txt',
    ]))->toThrow(QueryException::class);

    expect(fn () => TaskSubmission::create([
        'task_id' => $fixture['task']->id,
        'user_id' => $fixture['assignee']->id,
        'version' => 1,
        'original_name' => 'huge.txt',
        'mime_type' => 'text/plain',
        'size_bytes' => TaskSubmission::MAX_FILE_SIZE_BYTES + 1,
        'storage_path' => 'submissions/test/huge.txt',
    ]))->toThrow(QueryException::class);
});
