<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class UserService
{
    public function __construct(private ActivityLogService $activityLog) {}

    public function paginateIndex(int $perPage = 15): LengthAwarePaginator
    {
        return User::query()->latest()->paginate($perPage);
    }

    public function create(array $data, User $actor): User
    {
        $user = User::query()->create($data);
        $this->activityLog->record($actor, 'user', 'created', User::class, (string) $user->getKey(), [
            'email' => $user->email,
        ]);

        return $user;
    }

    public function update(User $user, array $data, User $actor): User
    {
        $user->update($data);
        $user->refresh();
        $this->activityLog->record($actor, 'user', 'updated', User::class, (string) $user->getKey(), [
            'email' => $user->email,
        ]);

        return $user;
    }

    public function delete(User $user, User $actor): void
    {
        $id = (string) $user->getKey();
        $email = $user->email;
        $user->delete();
        $this->activityLog->record($actor, 'user', 'deleted', User::class, $id, ['email' => $email]);
    }
}
