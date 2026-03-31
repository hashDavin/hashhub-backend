<?php

namespace App\Http\Controllers\API\ProjectAssignments;

use App\Http\Controllers\Controller;
use App\Http\Requests\ProjectAssignments\AssignProjectUsersRequest;
use App\Http\Resources\UserResource;
use App\Http\Responses\ApiResponse;
use App\Models\Project;
use App\Models\User;
use App\Services\ProjectAssignmentService;
use Illuminate\Http\JsonResponse;

class ProjectAssignmentController extends Controller
{
    public function __construct(private readonly ProjectAssignmentService $assignmentService)
    {
    }

    public function users(Project $project): JsonResponse
    {
        $this->authorize('view', $project);

        return ApiResponse::success(
            UserResource::collection($project->users()->paginate(15))
        );
    }

    public function assignUsers(AssignProjectUsersRequest $request, Project $project): JsonResponse
    {
        $this->authorize('update', $project);

        $this->assignmentService->assignUsers(
            $project,
            $request->validated('user_ids'),
            $request->user()->id
        );

        return ApiResponse::message('Users assigned successfully.', 201);
    }

    public function destroy(Project $project, User $user): JsonResponse
    {
        $this->authorize('update', $project);
        $this->assignmentService->unassign($project, $user, request()->user());

        return ApiResponse::message('User removed from project.');
    }
}
