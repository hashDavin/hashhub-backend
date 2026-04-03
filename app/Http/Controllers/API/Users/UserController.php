<?php

namespace App\Http\Controllers\API\Users;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\ActivityLogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function __construct(private readonly ActivityLogService $activityLog)
    {
    }

    public function index(Request $request): JsonResponse
    {
        if (! $request->user()->hasRole(User::ROLE_SUPER_ADMIN)) {
            return $this->forbidden();
        }

        $perPage = min(100, max(1, (int) $request->input('per_page', 15)));

        $query = User::query()
            ->where('role', User::ROLE_USER)
            ->withCount('projects');

        $search = trim((string) $request->input('search', ''));
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', '%'.$search.'%')
                    ->orWhere('email', 'like', '%'.$search.'%');
            });
        }

        $hasAvatar = $request->input('has_avatar');
        if ($hasAvatar === 'with') {
            $query->whereNotNull('avatar_path');
        } elseif ($hasAvatar === 'without') {
            $query->whereNull('avatar_path');
        }

        $sort = $request->input('sort', 'newest');
        if ($sort === 'oldest') {
            $query->oldest('created_at');
        } else {
            $query->latest('created_at');
        }

        $paginator = $query->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => [
                'data' => array_map(fn (User $u) => $this->userToArray($u), $paginator->items()),
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
        ]);
    }

    public function toggleStatus(Request $request, User $user): JsonResponse
    {
        if (! $request->user()->hasRole(User::ROLE_SUPER_ADMIN)) {
            return $this->forbidden();
        }

        if ($request->user()->is($user)) {
            return response()->json([
                'success' => false,
                'message' => 'You cannot change your own status.',
            ], 422);
        }

        $user->is_active = ! $user->is_active;
        $user->save();
        $user->refresh();

        $this->activityLog->record($request->user(), 'user', 'status_toggled', User::class, (string) $user->getKey(), [
            'is_active' => $user->is_active,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Team member status updated.',
            'data' => $this->userToArray($user),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        if (! $request->user()->hasRole(User::ROLE_SUPER_ADMIN)) {
            return $this->forbidden();
        }

        $validator = Validator::make($request->all(), [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
            'role' => ['sometimes', 'nullable', Rule::in(['super_admin', 'admin', 'user'])],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 400,
                'errors' => $validator->errors()->toArray(),
            ], 400);
        }

        $data = $validator->validated();
        $data['role'] = $data['role'] ?? User::ROLE_USER;

        $user = User::query()->create($data);

        $user->loadCount('projects');

        $this->activityLog->record($request->user(), 'user', 'created', User::class, (string) $user->getKey(), [
            'email' => $user->email,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'User created successfully.',
            'data' => $this->userToArray($user),
        ], 201);
    }

    public function show(User $user): JsonResponse
    {
        $auth = request()->user();
        if (! $auth->hasRole(User::ROLE_SUPER_ADMIN) && ! $auth->is($user)) {
            return $this->forbidden();
        }

        $user->loadCount('projects');

        return response()->json([
            'success' => true,
            'data' => $this->userToArray($user),
        ]);
    }

    public function update(Request $request, User $user): JsonResponse
    {
        $auth = $request->user();
        if (! $auth->hasRole(User::ROLE_SUPER_ADMIN) && ! $auth->is($user)) {
            return $this->forbidden();
        }

        $validator = Validator::make($request->all(), [
            'name' => ['sometimes', 'string', 'max:255'],
            'email' => ['sometimes', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => ['sometimes', 'string', 'min:8'],
            'role' => ['sometimes', Rule::in(['super_admin', 'admin', 'user'])],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 400,
                'errors' => $validator->errors()->toArray(),
            ], 400);
        }

        $data = $validator->validated();

        $user->update($data);
        $user->refresh();
        $user->loadCount('projects');

        $this->activityLog->record($request->user(), 'user', 'updated', User::class, (string) $user->getKey(), [
            'email' => $user->email,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'User updated successfully.',
            'data' => $this->userToArray($user),
        ]);
    }

    public function destroy(User $user): JsonResponse
    {
        $auth = request()->user();
        if (! $auth->hasRole(User::ROLE_SUPER_ADMIN) || $auth->is($user)) {
            return $this->forbidden();
        }

        if ($user->avatar_path) {
            Storage::disk('public')->delete($user->avatar_path);
        }

        $id = (string) $user->getKey();
        $email = $user->email;
        $user->delete();

        $this->activityLog->record(request()->user(), 'user', 'deleted', User::class, $id, ['email' => $email]);

        return response()->json([
            'success' => true,
            'message' => 'User deleted successfully.',
        ]);
    }

    private function userToArray(User $user): array
    {
        $avatarUrl = null;
        if ($user->avatar_path) {
            $avatarUrl = url(Storage::disk('public')->url($user->avatar_path));
        }

        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role?->value ?? $user->role,
            'is_active' => (bool) $user->is_active,
            'projects_count' => (int) ($user->projects_count ?? 0),
            'avatar_url' => $avatarUrl,
            'created_at' => $user->created_at,
            'updated_at' => $user->updated_at,
        ];
    }

    private function forbidden(): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => 'Forbidden.',
        ], 403);
    }
}
