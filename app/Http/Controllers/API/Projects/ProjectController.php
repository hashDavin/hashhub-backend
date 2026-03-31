<?php

namespace App\Http\Controllers\API\Projects;

use App\Http\Controllers\Controller;
use App\Http\Requests\Projects\StoreProjectRequest;
use App\Http\Requests\Projects\UpdateProjectRequest;
use App\Http\Resources\ProjectResource;
use App\Http\Responses\ApiResponse;
use App\Models\Project;
use App\Services\ProjectService;
use Illuminate\Http\JsonResponse;

class ProjectController extends Controller
{
    public function __construct(private readonly ProjectService $projectService)
    {
    }

    public function index(): JsonResponse
    {
        $this->authorize('viewAny', Project::class);

        $search = request()->query('search');

        return ApiResponse::success(
            ProjectResource::collection(
                $this->projectService->paginateForUser(
                    request()->user(),
                    15,
                    is_string($search) ? $search : null
                )
            )
        );
    }

    public function store(StoreProjectRequest $request): JsonResponse
    {
        $this->authorize('create', Project::class);
        $project = $this->projectService->create($request->validated(), $request->user());

        return ApiResponse::created(
            new ProjectResource($project),
            'Project created successfully.'
        );
    }

    public function show(Project $project): JsonResponse
    {
        $this->authorize('view', $project);
        $project->loadCount('users');

        return ApiResponse::success(new ProjectResource($project));
    }

    public function update(UpdateProjectRequest $request, Project $project): JsonResponse
    {
        $this->authorize('update', $project);
        $project = $this->projectService->update($project, $request->validated(), $request->user());

        return ApiResponse::success(new ProjectResource($project), 'Project updated successfully.');
    }

    public function destroy(Project $project): JsonResponse
    {
        $this->authorize('delete', $project);
        $this->projectService->delete($project, request()->user());

        return ApiResponse::message('Project deleted successfully.');
    }
}
