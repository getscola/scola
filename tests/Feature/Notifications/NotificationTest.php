<?php

use App\Jobs\SendScolaAlertEmailJob;
use App\Mail\ScolaAlertMail;
use App\Models\AccessRequest;
use App\Models\DeadlineExtensionRequest;
use App\Models\Group;
use App\Models\GroupRole;
use App\Models\Task;
use App\Models\TaskClarificationRequest;
use App\Models\TaskFeedback;
use App\Models\TaskSubmission;
use App\Models\User;
use App\Notifications\ScolaAlertNotification;
use App\Services\Notifications\NotificationDispatcher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->withoutVite();
});

function setupNotificationGroup(): array
{
    $leader = User::factory()->create();
    $roleLeader = User::factory()->create();
    $assignee = User::factory()->create();
    $reviewer = User::factory()->create();
    $peer = User::factory()->create();

    $group = Group::create([
        'name' => 'Notif Group',
        'creator_user_id' => $leader->id,
        'leader_user_id' => $leader->id,
    ]);

    foreach ([$leader, $roleLeader, $assignee, $reviewer, $peer] as $member) {
        $group->memberships()->create(['user_id' => $member->id]);
    }

    $role = GroupRole::create([
        'group_id' => $group->id,
        'name' => 'Backend',
        'leader_user_id' => $roleLeader->id,
    ]);
    $role->memberships()->create(['user_id' => $roleLeader->id]);
    $role->memberships()->create(['user_id' => $assignee->id]);

    $project = $group->projects()->create([
        'created_by' => $leader->id,
        'title' => 'Alpha',
    ]);

    return [$group, $project, $role, $leader, $roleLeader, $assignee, $reviewer, $peer];
}

test('notifications index returns only caller notifications, supports unread filter, and paginates', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();

    for ($i = 1; $i <= 22; $i++) {
        $user->notify(new ScolaAlertNotification('task_assigned', "Alert {$i}", '/groups/test'));
    }

    $user->notifications()->latest()->first()?->markAsRead();
    $other->notify(new ScolaAlertNotification('task_assigned', 'Other user secret alert', '/groups/other'));

    $this->actingAs($user)
        ->get(route('notifications.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('notifications/index', false)
            ->where('unread_notifications_count', 21)
            ->has('notifications.data', 20)
            ->where('notifications.total', 22)
            ->where('filters.unread', false)
            ->where('notifications.data.0.type', 'task_assigned')
            ->has('notifications.data.0.id')
            ->has('notifications.data.0.message')
            ->has('notifications.data.0.target_url')
            ->has('notifications.data.0.read_at')
            ->has('notifications.data.0.created_at')
        );

    $this->actingAs($user)
        ->get(route('notifications.index', ['unread' => 1]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('notifications/index', false)
            ->where('notifications.total', 21)
            ->where('filters.unread', true)
        );

    $this->actingAs($user)
        ->get(route('notifications.index', ['page' => 2]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('notifications/index', false)
            ->has('notifications.data', 2)
            ->has('filters')
        );
});

test('mark read marks single notification read and returns 404 for another user notification', function () {
    $owner = User::factory()->create();
    $other = User::factory()->create();

    $owner->notify(new ScolaAlertNotification('task_assigned', 'Owner alert', '/groups/a'));
    $other->notify(new ScolaAlertNotification('task_assigned', 'Other alert', '/groups/b'));

    $ownerNotification = $owner->notifications()->firstOrFail();
    $otherNotification = $other->notifications()->firstOrFail();

    $this->actingAs($owner)
        ->post(route('notifications.read', $otherNotification->id))
        ->assertNotFound();

    expect($otherNotification->fresh()?->read_at)->toBeNull();

    $this->actingAs($owner)
        ->post(route('notifications.read', '00000000-0000-0000-0000-000000000000'))
        ->assertNotFound();

    $this->actingAs($owner)
        ->post(route('notifications.read', $ownerNotification->id))
        ->assertRedirect();

    expect($ownerNotification->fresh()?->read_at)->not->toBeNull();

    $this->actingAs($owner)
        ->get(route('notifications.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('notifications/index', false)
            ->has('notifications')
            ->has('filters')
            ->where('unread_notifications_count', 0)
        );
});

test('mark all read marks only caller unread notifications read', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();

    $user->notify(new ScolaAlertNotification('task_assigned', 'One', '/groups/a'));
    $user->notify(new ScolaAlertNotification('task_approved', 'Two', '/groups/a'));
    $other->notify(new ScolaAlertNotification('task_assigned', 'Other', '/groups/b'));

    $this->actingAs($user)
        ->post(route('notifications.read-all'))
        ->assertRedirect();

    expect($user->unreadNotifications()->count())->toBe(0)
        ->and($other->unreadNotifications()->count())->toBe(1);
});

test('in-app notification persists and logs warning when email job enqueue fails', function () {
    Log::spy();

    $recipient = User::factory()->create();

    Queue::shouldReceive('connection')
        ->once()
        ->andThrow(new RuntimeException('Queue connection timed out'));

    app(NotificationDispatcher::class)->dispatch(
        recipients: $recipient,
        eventType: 'task_assigned',
        message: 'You were assigned a task.',
        targetUrl: 'http://localhost/groups/test/tasks/123',
    );

    expect($recipient->notifications()->count())->toBe(1)
        ->and($recipient->notifications()->firstOrFail()->type)->toBe('task_assigned');

    Log::shouldHaveReceived('warning')
        ->once()
        ->withArgs(function (string $message, array $context) use ($recipient): bool {
            return $context['event_type'] === 'task_assigned'
                && $context['recipient_user_id'] === $recipient->id
                && $context['exception'] === RuntimeException::class;
        });
});

test('send alert email job delivers mail and logs warning on final failure', function () {
    Mail::fake();
    Log::spy();

    $recipient = User::factory()->create();

    $job = new SendScolaAlertEmailJob(
        recipientUserId: $recipient->id,
        eventType: 'task_assigned',
        subject: 'Scola: Task Assigned',
        message: 'You were assigned a task.',
        targetUrl: 'http://localhost/groups/test/tasks/123',
    );

    $job->handle();

    Mail::assertSent(ScolaAlertMail::class, function (ScolaAlertMail $mail) use ($recipient): bool {
        return $mail->hasTo($recipient->email)
            && $mail->alertSubject === 'Scola: Task Assigned';
    });

    $job->failed(new RuntimeException('Resend API unreachable'));

    Log::shouldHaveReceived('warning')
        ->once()
        ->withArgs(function (string $message, array $context) use ($recipient): bool {
            return $context['event_type'] === 'task_assigned'
                && $context['recipient_user_id'] === $recipient->id
                && $context['exception'] === RuntimeException::class;
        });
});

test('notification dispatcher queues alert email job after commit', function () {
    Queue::fake();

    $recipient = User::factory()->create();

    app(NotificationDispatcher::class)->dispatch(
        recipients: $recipient,
        eventType: 'task_assigned',
        message: 'You were assigned a task.',
        targetUrl: 'http://localhost/groups/test/tasks/123',
    );

    Queue::assertPushed(SendScolaAlertEmailJob::class, function (SendScolaAlertEmailJob $job) use ($recipient): bool {
        return $job->recipientUserId === $recipient->id
            && $job->eventType === 'task_assigned';
    });
});

test('task creation and update trigger assignment and due date change notifications', function () {
    Mail::fake();
    [$group, $project, $role, $leader, $roleLeader, $assignee, $reviewer, $peer] = setupNotificationGroup();

    $this->actingAs($leader)
        ->post(route('groups.tasks.store', $group), [
            'project_id' => $project->public_id,
            'role_id' => $role->id,
            'title' => 'Build API',
            'assignee_user_id' => $assignee->id,
            'reviewer_user_id' => $reviewer->id,
            'priority' => Task::PRIORITY_HIGH,
            'due_at' => '2027-01-20 12:00:00',
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    $task = Task::firstOrFail();

    expect($assignee->notifications()->where('type', 'task_assigned')->count())->toBe(1)
        ->and($reviewer->notifications()->where('type', 'task_assigned')->count())->toBe(1)
        ->and($leader->notifications()->count())->toBe(0);

    Mail::assertSent(ScolaAlertMail::class, 2);

    $this->actingAs($leader)
        ->patch(route('groups.tasks.update', [$group, $task]), [
            'due_at' => '2027-01-25 12:00:00',
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    expect($assignee->notifications()->where('type', 'task_due_date_changed')->count())->toBe(1);

    $role->memberships()->create(['user_id' => $peer->id]);

    $this->actingAs($leader)
        ->patch(route('groups.tasks.update', [$group, $task]), [
            'assignee_user_id' => $peer->id,
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    expect($peer->notifications()->where('type', 'task_assigned')->count())->toBe(1);
});

test('submission upload notifies group leader, role leader, and reviewer without duplicates', function () {
    Mail::fake();
    Storage::fake(TaskSubmission::STORAGE_DISK);
    [$group, $project, $role, $leader, $roleLeader, $assignee, $reviewer] = setupNotificationGroup();

    $task = $project->tasks()->create([
        'role_id' => $role->id,
        'created_by' => $leader->id,
        'reviewer_user_id' => $reviewer->id,
        'title' => 'Upload Spec',
        'priority' => Task::PRIORITY_MEDIUM,
        'status' => Task::STATUS_IN_PROGRESS,
    ]);
    $task->assignment()->create(['user_id' => $assignee->id]);

    $this->actingAs($assignee)
        ->post(route('groups.tasks.submissions.store', [$group, $task]), [
            'files' => [UploadedFile::fake()->create('spec.pdf', 100, 'application/pdf')],
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    expect($leader->notifications()->where('type', 'submission_uploaded')->count())->toBe(1)
        ->and($roleLeader->notifications()->where('type', 'submission_uploaded')->count())->toBe(1)
        ->and($reviewer->notifications()->where('type', 'submission_uploaded')->count())->toBe(1)
        ->and($assignee->notifications()->count())->toBe(0);
});

test('feedback note, request changes, approve, and reopen notify assignee', function () {
    Mail::fake();
    [$group, $project, $role, $leader, $roleLeader, $assignee, $reviewer] = setupNotificationGroup();

    $task = $project->tasks()->create([
        'role_id' => $role->id,
        'created_by' => $leader->id,
        'reviewer_user_id' => $reviewer->id,
        'title' => 'Review Task',
        'priority' => Task::PRIORITY_MEDIUM,
        'status' => Task::STATUS_FOR_REVIEW,
    ]);
    $task->assignment()->create(['user_id' => $assignee->id]);

    $this->actingAs($reviewer)
        ->post(route('groups.tasks.feedback.store', [$group, $task]), [
            'action_type' => TaskFeedback::ACTION_NOTE,
            'body' => 'Looking good so far.',
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    $this->actingAs($reviewer)
        ->post(route('groups.tasks.feedback.store', [$group, $task]), [
            'action_type' => TaskFeedback::ACTION_REQUEST_CHANGES,
            'body' => 'Please add tests.',
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    $task->refresh()->update(['status' => Task::STATUS_FOR_REVIEW]);

    $this->actingAs($reviewer)
        ->post(route('groups.tasks.feedback.store', [$group, $task]), [
            'action_type' => TaskFeedback::ACTION_APPROVE,
            'body' => 'Approved.',
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    $this->actingAs($leader)
        ->post(route('groups.tasks.feedback.store', [$group, $task]), [
            'action_type' => TaskFeedback::ACTION_REOPEN,
            'body' => 'Missed an edge case.',
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    expect($assignee->notifications()->where('type', 'task_feedback_added')->count())->toBe(1)
        ->and($assignee->notifications()->where('type', 'task_changes_requested')->count())->toBe(1)
        ->and($assignee->notifications()->where('type', 'task_approved')->count())->toBe(1)
        ->and($assignee->notifications()->where('type', 'task_reopened')->count())->toBe(1);
});

test('clarification ask and answer notify expected recipients', function () {
    Mail::fake();
    [$group, $project, $role, $leader, $roleLeader, $assignee] = setupNotificationGroup();

    $task = $project->tasks()->create([
        'role_id' => $role->id,
        'created_by' => $leader->id,
        'title' => 'Clarify Task',
        'priority' => Task::PRIORITY_MEDIUM,
        'status' => Task::STATUS_TODO,
    ]);
    $task->assignment()->create(['user_id' => $assignee->id]);

    $this->actingAs($assignee)
        ->post(route('groups.tasks.clarifications.store', [$group, $task]), [
            'question' => 'Should we support CSV export?',
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    expect($leader->notifications()->where('type', 'clarification_requested')->count())->toBe(1)
        ->and($roleLeader->notifications()->where('type', 'clarification_requested')->count())->toBe(1)
        ->and($assignee->notifications()->count())->toBe(0);

    $clarification = TaskClarificationRequest::firstOrFail();

    $this->actingAs($roleLeader)
        ->post(route('groups.clarifications.answer', [$group, $clarification]), [
            'answer' => 'Yes, CSV only.',
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    expect($assignee->notifications()->where('type', 'clarification_answered')->count())->toBe(1);
});

test('deadline extension request and decision notify expected recipients', function () {
    Mail::fake();
    [$group, $project, $role, $leader, $roleLeader, $assignee] = setupNotificationGroup();

    $task = $project->tasks()->create([
        'role_id' => $role->id,
        'created_by' => $leader->id,
        'title' => 'Extend Task',
        'priority' => Task::PRIORITY_MEDIUM,
        'status' => Task::STATUS_IN_PROGRESS,
        'due_at' => '2027-01-10 12:00:00',
    ]);
    $task->assignment()->create(['user_id' => $assignee->id]);

    $this->actingAs($assignee)
        ->post(route('groups.tasks.extensions.store', [$group, $task]), [
            'proposed_due_at' => '2027-01-15 12:00:00',
            'reason' => 'Blocked by API schema.',
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    expect($leader->notifications()->where('type', 'extension_requested')->count())->toBe(1)
        ->and($roleLeader->notifications()->where('type', 'extension_requested')->count())->toBe(1);

    $extension = DeadlineExtensionRequest::firstOrFail();

    $this->actingAs($leader)
        ->post(route('groups.extensions.decide', [$group, $extension]), [
            'status' => DeadlineExtensionRequest::STATUS_APPROVED,
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    expect($assignee->notifications()->where('type', 'extension_decided')->count())->toBe(1);
});

test('access request create, decide, and revoke trigger privacy-safe notifications', function () {
    Mail::fake();
    [$group, $project, $role, $leader, $roleLeader, $assignee, $reviewer, $peer] = setupNotificationGroup();

    $task = $project->tasks()->create([
        'role_id' => $role->id,
        'created_by' => $leader->id,
        'title' => 'Secret Peer Task Title',
        'priority' => Task::PRIORITY_HIGH,
        'status' => Task::STATUS_IN_PROGRESS,
    ]);
    $task->assignment()->create(['user_id' => $assignee->id]);

    $this->actingAs($peer)
        ->post(route('groups.tasks.access-requests.store', [$group, $task]), [
            'reason' => 'Need to review contract.',
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    expect($leader->notifications()->where('type', 'access_requested')->count())->toBe(1)
        ->and($roleLeader->notifications()->where('type', 'access_requested')->count())->toBe(1);

    $accessRequest = AccessRequest::firstOrFail();

    $this->actingAs($leader)
        ->post(route('groups.access-requests.decide', [$group, $accessRequest]), [
            'status' => AccessRequest::STATUS_DENIED,
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    $deniedNotif = $peer->notifications()->where('type', 'access_request_decided')->firstOrFail();
    expect($deniedNotif->data['message'])->not->toContain('Secret Peer Task Title')
        ->and($deniedNotif->data['target_url'])->toBe(route('groups.show', $group));

    // Create a second request, approve it, then revoke it.
    $this->actingAs($peer)
        ->post(route('groups.tasks.access-requests.store', [$group, $task]), [
            'reason' => 'Re-requesting with context.',
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    $secondRequest = AccessRequest::query()->latest('id')->firstOrFail();

    $this->actingAs($roleLeader)
        ->post(route('groups.access-requests.decide', [$group, $secondRequest]), [
            'status' => AccessRequest::STATUS_APPROVED,
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    $approvedNotif = $peer->notifications()
        ->where('type', 'access_request_decided')
        ->where('id', '!=', $deniedNotif->id)
        ->firstOrFail();
    expect($approvedNotif->data['target_url'])->toBe(route('groups.tasks.show', [$group, $task]));

    $this->actingAs($leader)
        ->post(route('groups.access-requests.revoke', [$group, $secondRequest]))
        ->assertRedirect()
        ->assertSessionHas('success');

    $revokedNotif = $peer->notifications()->where('type', 'access_request_revoked')->firstOrFail();
    expect($revokedNotif->data['message'])->not->toContain('Secret Peer Task Title')
        ->and($revokedNotif->data['target_url'])->toBe(route('groups.show', $group));
});
