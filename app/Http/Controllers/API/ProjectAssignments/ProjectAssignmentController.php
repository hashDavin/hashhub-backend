<?php

namespace App\Http\Controllers\API\ProjectAssignments;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Http\Responses\ApiResponse;
use App\Models\Project;
use App\Models\User;
use App\Services\ProjectAssignmentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class ProjectAssignmentController extends Controller
{
    public function __construct(private readonly ProjectAssignmentService $assignmentService)
    {
    }

    public function users(Request $request, Project $project): JsonResponse
    {
        if (! $this->canViewProject($request->user(), $project)) {
            return $this->forbidden();
        }

        $perPage = min(100, max(1, (int) $request->input('per_page', 15)));
        $paginator = $project->users()->latest('users.created_at')->paginate($perPage);

        return ApiResponse::success([
            'data' => UserResource::collection($paginator)->resolve(),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
        ]);
    }

    public function assignUsers(Request $request, Project $project): JsonResponse
    {
        if (! $request->user()->hasRole(User::ROLE_SUPER_ADMIN, User::ROLE_ADMIN)) {
            return $this->forbidden();
        }

        $validator = Validator::make($request->all(), [
            'user_ids' => ['required', 'array', 'min:1'],
            'user_ids.*' => ['string', 'exists:users,id'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()->toArray(),
            ], 422);
        }

        $userIds = User::query()
            ->whereIn('id', $validator->validated()['user_ids'])
            ->where('role', User::ROLE_USER)
            ->pluck('id')
            ->all();

        if ($userIds === []) {
            return response()->json([
                'success' => false,
                'message' => 'No valid team members found to assign.',
            ], 422);
        }

        $this->assignmentService->assignUsers($project, $userIds, (string) $request->user()->id);

        return ApiResponse::message('Members assigned successfully.');
    }

    public function destroy(Request $request, Project $project, User $user): JsonResponse
    {
        if (! $request->user()->hasRole(User::ROLE_SUPER_ADMIN, User::ROLE_ADMIN)) {
            return $this->forbidden();
        }

        $this->assignmentService->unassign($project, $user, $request->user());

        return ApiResponse::message('Member removed successfully.');
    }

    private function canViewProject(User $auth, Project $project): bool
    {
        if ($auth->hasRole(User::ROLE_SUPER_ADMIN, User::ROLE_ADMIN)) {
            return true;
        }

        return $project->users()->whereKey($auth->id)->exists();
    }

    private function forbidden(): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => 'Forbidden.',
        ], 403);
    }
}

