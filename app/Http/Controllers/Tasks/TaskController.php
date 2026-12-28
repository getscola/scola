<?php

namespace App\Http\Controllers\Tasks;

use App\Actions\Tasks\CreateTaskAction;
use App\Exceptions\Tasks\TaskActionException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Tasks\StoreTaskRequest;
use App\Models\Group;
use App\Models\Task;
use App\Queries\Tasks\GroupTasksQuery;
use App\Queries\Tasks\MyTasksQuery;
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

    public function store(StoreTaskRequest $request, Group $group, CreateTaskAction $action): RedirectResponse
    {
        try {
            $action->execute($group, $request->user(), $request->validated());
        } catch (TaskActionException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('success', 'Task created.');
    }
}
