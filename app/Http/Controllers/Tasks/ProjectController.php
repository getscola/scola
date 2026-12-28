<?php

namespace App\Http\Controllers\Tasks;

use App\Actions\Tasks\CreateProjectAction;
use App\Actions\Tasks\UpdateProjectAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Tasks\StoreProjectRequest;
use App\Http\Requests\Tasks\UpdateProjectRequest;
use App\Models\Group;
use App\Models\Project;
use App\Queries\Tasks\ProjectDetailQuery;
use App\Queries\Tasks\ProjectListQuery;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class ProjectController extends Controller
{
    public function index(Group $group, ProjectListQuery $query): Response
    {
        Gate::authorize('viewAny', [Project::class, $group]);

        return Inertia::render('projects/index', $query->forGroup($group));
    }

    public function store(StoreProjectRequest $request, Group $group, CreateProjectAction $action): RedirectResponse
    {
        $project = $action->execute($group, $request->user(), $request->validated());

        return redirect()
            ->route('groups.projects.show', [$group, $project])
            ->with('success', 'Project created.');
    }

    public function show(Request $request, Group $group, Project $project, ProjectDetailQuery $query): Response
    {
        Gate::authorize('view', $project);

        return Inertia::render('projects/show', $query->forProject($project, $request->user()));
    }

    public function update(UpdateProjectRequest $request, Group $group, Project $project, UpdateProjectAction $action): RedirectResponse
    {
        $action->execute($project, $request->validated());

        return back()->with('success', 'Project updated.');
    }
}
