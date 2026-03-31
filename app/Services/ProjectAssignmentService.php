<?php

namespace App\Services;

use App\Models\Project;
use App\Models\User;
use Illuminate\Support\Str;

class ProjectAssignmentService
{
    public function __construct(private ActivityLogService $activityLog) {}

    /**
     * @param  list<string>  $userIds
     */
    public function assignUsers(Project $project, array $userIds, string $assignedBy): void
    {
        $sync = [];
        foreach ($userIds as $userId) {
            $sync[$userId] = [
                'id' => (string) Str::uuid(),
                'assigned_by' => $assignedBy,
            ];
        }

        $project->users()->syncWithoutDetaching($sync);

        $actor = User::query()->find($assignedBy);
        $this->activityLog->record($actor, 'project_assignment', 'assigned', Project::class, (string) $project->getKey(), [
            'user_ids' => $userIds,
        ]);
    }

    public function unassign(Project $project, User $user, User $actor): void
    {
        $project->users()->detach($user->id);
        $this->activityLog->record($actor, 'project_assignment', 'unassigned', Project::class, (string) $project->getKey(), [
            'user_id' => $user->id,
        ]);
    }
}
