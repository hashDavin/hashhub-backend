<?php

namespace App\Http\Controllers\API\ProjectDetails;

use App\Http\Controllers\Controller;
use App\Http\Requests\ProjectDetails\StoreProjectDetailRequest;
use App\Http\Requests\ProjectDetails\UpdateProjectDetailRequest;
use App\Http\Resources\ProjectDetailResource;
use App\Http\Responses\ApiResponse;
use App\Models\Project;
use App\Models\ProjectDetail;
use App\Services\ProjectDetailService;
use Illuminate\Http\JsonResponse;

class ProjectDetailController extends Controller
{
    public function __construct(private readonly ProjectDetailService $projectDetailService)
    {
    }

    public function index(Project $project): JsonResponse
    {
        $this->authorize('view', $project);

        return ApiResponse::success(
            ProjectDetailResource::collection(
                $this->projectDetailService->paginateForProject($project)
            )
        );
    }

    public function store(StoreProjectDetailRequest $request, Project $project): JsonResponse
    {
        $this->authorize('create', ProjectDetail::class);

        $detail = $this->projectDetailService->create(
            $project,
            $request->validated(),
            $request->user()->id
        );

        return ApiResponse::created(
            new ProjectDetailResource($detail),
            'Credential record created.'
        );
    }

    public function update(UpdateProjectDetailRequest $request, ProjectDetail $detail): JsonResponse
    {
        $this->authorize('update', $detail);

        $detail = $this->projectDetailService->update($detail, $request->validated(), $request->user());

        return ApiResponse::success(new ProjectDetailResource($detail), 'Credential record updated.');
    }

    public function destroy(ProjectDetail $detail): JsonResponse
    {
        $this->authorize('delete', $detail);

        $this->projectDetailService->delete($detail, request()->user());

        return ApiResponse::message('Credential record deleted.');
    }
}
