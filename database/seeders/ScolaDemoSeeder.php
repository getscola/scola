<?php

namespace Database\Seeders;

use App\Models\AccessRequest;
use App\Models\DeadlineExtensionRequest;
use App\Models\Group;
use App\Models\GroupInvitation;
use App\Models\GroupMember;
use App\Models\GroupRole;
use App\Models\GroupRoleMember;
use App\Models\Project;
use App\Models\Task;
use App\Models\TaskAssignment;
use App\Models\TaskClarificationRequest;
use App\Models\TaskFeedback;
use App\Models\TaskSubmission;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class ScolaDemoSeeder extends Seeder
{
    private const DEMO_PASSWORD = 'Password123!';

    /**
     * Seed a realistic, idempotent demo workspace for local development and testing.
     */
    public function run(): void
    {
        $leader = $this->seedUser('leader@scola.test', 'Demo Leader');
        $roleLeader = $this->seedUser('roleleader@scola.test', 'Demo Role Leader');
        $member = $this->seedUser('member@scola.test', 'Demo Member');
        $reviewer = $this->seedUser('reviewer@scola.test', 'Demo Reviewer');
        $this->seedUser('outsider@scola.test', 'Demo Outsider');

        $group = Group::firstOrCreate(
            ['name' => 'Scola Demo Group'],
            [
                'creator_user_id' => $leader->id,
                'leader_user_id' => $leader->id,
            ],
        );

        foreach ([$leader, $roleLeader, $member, $reviewer] as $groupMember) {
            GroupMember::firstOrCreate([
                'group_id' => $group->id,
                'user_id' => $groupMember->id,
            ]);
        }

        GroupInvitation::firstOrCreate(
            ['code' => 'SCOLADEMO1'],
            [
                'group_id' => $group->id,
                'expires_at' => now()->addDays(30),
                'revoked_at' => null,
            ],
        );

        $backendRole = GroupRole::firstOrCreate(
            [
                'group_id' => $group->id,
                'name' => 'Backend',
            ],
            [
                'leader_user_id' => $roleLeader->id,
            ],
        );

        GroupRoleMember::firstOrCreate([
            'role_id' => $backendRole->id,
            'user_id' => $roleLeader->id,
        ]);

        $project = Project::firstOrCreate(
            [
                'group_id' => $group->id,
                'title' => 'Capstone Portal',
            ],
            [
                'created_by' => $leader->id,
                'description' => 'Core portal milestones for the capstone demo workspace.',
                'target_deadline' => now()->addWeeks(4)->toDateString(),
                'status' => Project::STATUS_ACTIVE,
            ],
        );

        $todoTask = $this->seedTask(
            project: $project,
            title: 'Draft onboarding checklist',
            attributes: [
                'created_by' => $leader->id,
                'reviewer_user_id' => $reviewer->id,
                'description' => 'Prepare the onboarding checklist for incoming capstone members.',
                'priority' => Task::PRIORITY_LOW,
                'status' => Task::STATUS_TODO,
                'due_at' => now()->addDays(10),
            ],
            assignee: $member,
        );

        $inProgressTask = $this->seedTask(
            project: $project,
            title: 'Build member profile form',
            attributes: [
                'created_by' => $leader->id,
                'reviewer_user_id' => $reviewer->id,
                'description' => 'Implement profile editing with validation and avatar preview.',
                'priority' => Task::PRIORITY_MEDIUM,
                'status' => Task::STATUS_IN_PROGRESS,
                'due_at' => now()->addDays(7),
            ],
            assignee: $member,
        );

        $restrictedTask = $this->seedTask(
            project: $project,
            title: 'Submit API auth architecture',
            attributes: [
                'role_id' => $backendRole->id,
                'created_by' => $leader->id,
                'reviewer_user_id' => $reviewer->id,
                'description' => 'Document token rotation and authorization guard boundaries.',
                'priority' => Task::PRIORITY_HIGH,
                'status' => Task::STATUS_FOR_REVIEW,
                'due_at' => now()->addDays(3),
            ],
            assignee: $roleLeader,
        );

        $this->seedTask(
            project: $project,
            title: 'Finalize database schema notes',
            attributes: [
                'created_by' => $leader->id,
                'reviewer_user_id' => $leader->id,
                'description' => 'Capture final migration constraints and indexing rationale.',
                'priority' => Task::PRIORITY_MEDIUM,
                'status' => Task::STATUS_COMPLETED,
                'due_at' => now()->subDays(2),
            ],
            assignee: $reviewer,
        );

        $reopenedTask = $this->seedTask(
            project: $project,
            title: 'Address review feedback on exports',
            attributes: [
                'created_by' => $leader->id,
                'reviewer_user_id' => $reviewer->id,
                'description' => 'Reopened after review to fix column ordering in exported reports.',
                'priority' => Task::PRIORITY_URGENT,
                'status' => Task::STATUS_IN_PROGRESS,
                'due_at' => now()->addDays(4),
            ],
            assignee: $member,
        );

        TaskSubmission::firstOrCreate(
            [
                'task_id' => $restrictedTask->id,
                'version' => 1,
            ],
            [
                'user_id' => $roleLeader->id,
                'original_name' => 'api-auth-architecture-v1.pdf',
                'mime_type' => 'application/pdf',
                'size_bytes' => 24576,
                'storage_path' => 'demo/submissions/api-auth-architecture-v1.pdf',
            ],
        );

        TaskFeedback::firstOrCreate(
            [
                'task_id' => $restrictedTask->id,
                'user_id' => $reviewer->id,
                'action_type' => TaskFeedback::ACTION_NOTE,
            ],
            [
                'body' => 'Please clarify how revoked invitations interact with active sessions.',
            ],
        );

        TaskFeedback::firstOrCreate(
            [
                'task_id' => $reopenedTask->id,
                'user_id' => $reviewer->id,
                'action_type' => TaskFeedback::ACTION_REOPEN,
            ],
            [
                'body' => 'Reopened so the exported columns match the project summary order.',
            ],
        );

        DeadlineExtensionRequest::firstOrCreate(
            [
                'task_id' => $inProgressTask->id,
                'user_id' => $member->id,
                'status' => DeadlineExtensionRequest::STATUS_PENDING,
            ],
            [
                'proposed_due_at' => now()->addDays(14),
                'reason' => 'Waiting for final copy review before polishing the form states.',
            ],
        );

        TaskClarificationRequest::firstOrCreate(
            [
                'task_id' => $todoTask->id,
                'user_id' => $member->id,
                'question' => 'Should the checklist include the environment setup guide link?',
            ],
        );

        AccessRequest::firstOrCreate(
            [
                'group_id' => $group->id,
                'requester_id' => $member->id,
                'task_id' => $restrictedTask->id,
                'status' => AccessRequest::STATUS_PENDING,
            ],
            [
                'group_role_id' => null,
                'reason' => 'Need read-only context on the auth architecture for the profile form.',
            ],
        );
    }

    private function seedUser(string $email, string $name): User
    {
        return User::firstOrCreate(
            ['email' => $email],
            [
                'name' => $name,
                'password' => Hash::make(self::DEMO_PASSWORD),
                'email_verified_at' => now(),
            ],
        );
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function seedTask(Project $project, string $title, array $attributes, User $assignee): Task
    {
        $task = Task::firstOrCreate(
            [
                'project_id' => $project->id,
                'title' => $title,
            ],
            $attributes,
        );

        TaskAssignment::firstOrCreate(
            ['task_id' => $task->id],
            ['user_id' => $assignee->id],
        );

        return $task;
    }
}
