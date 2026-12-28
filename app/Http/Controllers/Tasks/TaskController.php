<?php

namespace App\Http\Controllers\Tasks;

use App\Actions\Tasks\CreateTaskAction;
use App\Actions\Tasks\UpdateTaskAction;
use App\Actions\Tasks\UpdateTaskStatusAction;
use App\Exceptions\Tasks\TaskActionException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Tasks\StoreTaskRequest;
use App\Http\Requests\Tasks\UpdateTaskRequest;
use App\Http\Requests\Tasks\UpdateTaskStatusRequest;
use App\Models\Group;
use App\Models\GroupRole;
use App\Models\Task;
use App\Queries\Tasks\GroupTasksQuery;
use App\Queries\Tasks\MyTasksQuery;
use App\Queries\Tasks\RoleTasksQuery;
use App\Queries\Tasks\TaskDetailQuery;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class TaskController extends Controller
{
    public function index(Request $request, Group $group, GroupTasksQuery $query): Response
    {
        Gate::authorize('viewBoard', [Task::class, $group]);

        return Inertia::render('tasks/index', $query->forGroup($group, $request->only([
            'project',
            'status',
            'priority',
            'assignee',
        ])));
    }

    public function myTasks(Request $request, Group $group, MyTasksQuery $query): Response
    {
        return Inertia::render('tasks/my-tasks', $query->forUserInGroup(
            $request->user(),
            $group,
            $request->only(['status', 'priority']),
        ));
    }

    public function roleBoard(Request $request, Group $group, GroupRole $role, RoleTasksQuery $query): Response
    {
        Gate::authorize('viewTasks', $role);

        return Inertia::render('tasks/role-tasks', $query->forRole(
            $group,
            $role,
            $request->only(['status', 'priority']),
        ));
    }

    public function show(Request $request, Group $group, Task $task, TaskDetailQuery $query): Response
    {
        Gate::authorize('view', $task);

        return Inertia::render('tasks/show', $query->forTask(
            $group,
            $task,
            $request->user(),
        ));
    }

    public function store(StoreTaskRequest $request, Group $group, CreateTaskAction $action): RedirectResponse
    {
        try {
            $action->execute($group, $request->user(), $request->validated());
        } catch (TaskActionException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('success', 'Task created.');
    }

    public function update(UpdateTaskRequest $request, Group $group, Task $task, UpdateTaskAction $action): RedirectResponse
    {
        try {
            $action->execute($task, $request->user(), $request->validated());
        } catch (TaskActionException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('success', 'Task updated.');
    }

    public function updateStatus(UpdateTaskStatusRequest $request, Group $group, Task $task, UpdateTaskStatusAction $action): RedirectResponse
    {
        try {
            $action->execute($task, $request->user(), $request->validated('status'));
        } catch (TaskActionException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('success', 'Task status updated.');
    }
}
