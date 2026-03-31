<?php

namespace App\Services;

use App\Models\Project;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ProjectService
{
    public function __construct(private ActivityLogService $activityLog) {}

    public function paginateForUser(User $user, int $perPage = 15, ?string $search = null): LengthAwarePaginator
    {
        $query = Project::query()->withCount('users')->latest();

        if ($user->hasRole(User::ROLE_TEAM_MEMBER)
            && !$user->hasRole(User::ROLE_SUPER_ADMIN, User::ROLE_ADMIN)) {
            $query->whereHas('users', function ($q) use ($user) {
                $q->where('users.id', $user->id);
            });
        }

        if ($search !== null && $search !== '') {
            $query->where('name', 'like', '%'.$search.'%');
        }

        return $query->paginate($perPage);
    }

    public function create(array $data, User $actor): Project
    {
        $data['created_by'] = $actor->id;

        $project = Project::query()->create($data);
        $this->activityLog->record($actor, 'project', 'created', Project::class, (string) $project->getKey(), [
            'name' => $project->name,
        ]);

        return $project;
    }

    public function update(Project $project, array $data, User $actor): Project
    {
        $project->update($data);
        $project->refresh();
        $this->activityLog->record($actor, 'project', 'updated', Project::class, (string) $project->getKey(), [
            'name' => $project->name,
        ]);

        return $project;
    }

    public function delete(Project $project, User $actor): void
    {
        $id = (string) $project->getKey();
        $name = $project->name;
        $project->delete();
        $this->activityLog->record($actor, 'project', 'deleted', Project::class, $id, ['name' => $name]);
    }
}
