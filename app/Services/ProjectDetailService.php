<?php

namespace App\Services;

use App\Models\Project;
use App\Models\ProjectDetail;
use App\Models\User;
use Illuminate\Pagination\LengthAwarePaginator;

class ProjectDetailService
{
    public function __construct(private ActivityLogService $activityLog) {}

    public function paginateForProject(Project $project, int $perPage = 25): LengthAwarePaginator
    {
        return $project->details()->latest()->paginate($perPage);
    }

    public function create(Project $project, array $data, string $createdBy): ProjectDetail
    {
        $data['project_id'] = $project->id;
        $data['created_by'] = $createdBy;

        $detail = ProjectDetail::query()->create($data);
        $actor = User::query()->find($createdBy);
        $this->activityLog->record($actor, 'credential', 'created', ProjectDetail::class, (string) $detail->getKey(), [
            'project_id' => $project->id,
            'title' => $detail->title,
        ]);

        return $detail;
    }

    public function update(ProjectDetail $detail, array $data, User $actor): ProjectDetail
    {
        $detail->update($data);
        $detail->refresh();
        $this->activityLog->record($actor, 'credential', 'updated', ProjectDetail::class, (string) $detail->getKey(), [
            'project_id' => $detail->project_id,
            'title' => $detail->title,
        ]);

        return $detail;
    }

    public function delete(ProjectDetail $detail, User $actor): void
    {
        $id = (string) $detail->getKey();
        $meta = [
            'project_id' => $detail->project_id,
            'title' => $detail->title,
        ];
        $detail->delete();
        $this->activityLog->record($actor, 'credential', 'deleted', ProjectDetail::class, $id, $meta);
    }
}
