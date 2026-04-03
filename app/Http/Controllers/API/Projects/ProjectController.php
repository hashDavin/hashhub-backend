<?php

namespace App\Http\Controllers\API\Projects;

use App\Enums\ProjectDetailType;
use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\ProjectDetail;
use App\Models\User;
use App\Services\ActivityLogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class ProjectController extends Controller
{
    public function __construct(private readonly ActivityLogService $activityLog)
    {
    }

    public function index(Request $request): JsonResponse
    {
        if (! $request->user()->hasRole(User::ROLE_SUPER_ADMIN, User::ROLE_ADMIN, User::ROLE_USER)) {
            return $this->forbidden();
        }

        $perPage = min(100, max(1, (int) $request->input('per_page', 15)));
        $search = $request->query('search');
        $search = is_string($search) ? $search : null;

        $query = Project::query()->withCount('users')->latest();

        if ($request->user()->hasRole(User::ROLE_USER)
            && ! $request->user()->hasRole(User::ROLE_SUPER_ADMIN, User::ROLE_ADMIN)) {
            $query->whereHas('users', function ($q) use ($request) {
                $q->where('users.id', $request->user()->id);
            });
        }

        if ($search !== null && $search !== '') {
            $query->where('name', 'like', '%'.$search.'%');
        }

        $paginator = $query->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => [
                'data' => array_map(fn (Project $p) => $this->projectToArray($p), $paginator->items()),
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        if (! $request->user()->hasRole(User::ROLE_SUPER_ADMIN, User::ROLE_ADMIN)) {
            return $this->forbidden();
        }

        $validator = Validator::make($request->all(), [
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 400,
                'errors' => $validator->errors()->toArray(),
            ], 400);
        }

        $data = $validator->validated();
        $data['created_by'] = $request->user()->id;
        $data['status'] = 'active';

        $project = Project::query()->create($data);
        $project->loadCount('users');

        $this->activityLog->record($request->user(), 'project', 'created', Project::class, (string) $project->getKey(), [
            'name' => $project->name,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Project created successfully.',
            'data' => $this->projectToArray($project),
        ], 201);
    }

    public function show(Project $project): JsonResponse
    {
        $auth = request()->user();
        if (! $this->canViewProject($auth, $project)) {
            return $this->forbidden();
        }

        $project->loadCount('users');

        return response()->json([
            'success' => true,
            'data' => $this->projectToArray($project),
        ]);
    }

    public function update(Request $request, Project $project): JsonResponse
    {
        if (! $request->user()->hasRole(User::ROLE_SUPER_ADMIN, User::ROLE_ADMIN)) {
            return $this->forbidden();
        }

        $validator = Validator::make($request->all(), [
            'name' => ['sometimes', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 400,
                'errors' => $validator->errors()->toArray(),
            ], 400);
        }

        $data = $validator->validated();
        $project->update($data);
        $project->refresh();
        $project->loadCount('users');

        $this->activityLog->record($request->user(), 'project', 'updated', Project::class, (string) $project->getKey(), [
            'name' => $project->name,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Project updated successfully.',
            'data' => $this->projectToArray($project),
        ]);
    }

    public function toggleStatus(Request $request, Project $project): JsonResponse
    {
        if (! $request->user()->hasRole(User::ROLE_SUPER_ADMIN, User::ROLE_ADMIN)) {
            return $this->forbidden();
        }

        $currentStatus = $project->status instanceof \BackedEnum ? $project->status->value : $project->status;
        $project->status = $currentStatus === 'active' ? 'inactive' : 'active';
        $project->save();
        $project->refresh();
        $project->loadCount('users');

        $this->activityLog->record($request->user(), 'project', 'status_toggled', Project::class, (string) $project->getKey(), [
            'name' => $project->name,
            'status' => $project->status,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Project status updated.',
            'data' => $this->projectToArray($project),
        ]);
    }

    public function destroy(Project $project): JsonResponse
    {
        if (! request()->user()->hasRole(User::ROLE_SUPER_ADMIN, User::ROLE_ADMIN)) {
            return $this->forbidden();
        }

        $id = (string) $project->getKey();
        $name = $project->name;
        $project->delete();

        $this->activityLog->record(request()->user(), 'project', 'deleted', Project::class, $id, ['name' => $name]);

        return response()->json([
            'success' => true,
            'message' => 'Project deleted successfully.',
        ]);
    }

    public function detailsIndex(Request $request, Project $project): JsonResponse
    {
        if (! $this->canViewProject($request->user(), $project)) {
            return $this->forbidden();
        }

        $perPage = min(100, max(1, (int) $request->input('per_page', 25)));
        $paginator = $project->details()->latest()->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => [
                'data' => array_map(fn (ProjectDetail $d) => $this->detailToArray($d), $paginator->items()),
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
        ]);
    }

    public function detailsStore(Request $request, Project $project): JsonResponse
    {
        if (! $request->user()->hasRole(User::ROLE_SUPER_ADMIN, User::ROLE_ADMIN)) {
            return $this->forbidden();
        }

        $validator = Validator::make($request->all(), [
            'type' => ['required', Rule::enum(ProjectDetailType::class)],
            'title' => ['required', 'string', 'max:255'],
            'username' => ['nullable', 'string', 'max:255'],
            'password' => ['nullable', 'string'],
            'url' => ['nullable', 'string', 'max:2048'],
            'notes' => ['nullable', 'string'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 400,
                'errors' => $validator->errors()->toArray(),
            ], 400);
        }

        $data = $validator->validated();
        $data['project_id'] = $project->id;
        $data['created_by'] = $request->user()->id;

        $detail = ProjectDetail::query()->create($data);

        $this->activityLog->record($request->user(), 'credential', 'created', ProjectDetail::class, (string) $detail->getKey(), [
            'project_id' => $project->id,
            'title' => $detail->title,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Credential record created.',
            'data' => $this->detailToArray($detail),
        ], 201);
    }

    public function detailsUpdate(Request $request, Project $project, ProjectDetail $detail): JsonResponse
    {
        if (! $request->user()->hasRole(User::ROLE_SUPER_ADMIN, User::ROLE_ADMIN)) {
            return $this->forbidden();
        }

        if ($detail->project_id !== $project->id) {
            return $this->forbidden();
        }

        $validator = Validator::make($request->all(), [
            'type' => ['sometimes', Rule::enum(ProjectDetailType::class)],
            'title' => ['sometimes', 'string', 'max:255'],
            'username' => ['nullable', 'string', 'max:255'],
            'password' => ['nullable', 'string'],
            'url' => ['nullable', 'string', 'max:2048'],
            'notes' => ['nullable', 'string'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 400,
                'errors' => $validator->errors()->toArray(),
            ], 400);
        }

        $detail->update($validator->validated());
        $detail->refresh();

        $this->activityLog->record($request->user(), 'credential', 'updated', ProjectDetail::class, (string) $detail->getKey(), [
            'project_id' => $detail->project_id,
            'title' => $detail->title,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Credential record updated.',
            'data' => $this->detailToArray($detail),
        ]);
    }

    public function detailsDestroy(Project $project, ProjectDetail $detail): JsonResponse
    {
        if (! request()->user()->hasRole(User::ROLE_SUPER_ADMIN, User::ROLE_ADMIN)) {
            return $this->forbidden();
        }

        if ($detail->project_id !== $project->id) {
            return $this->forbidden();
        }

        $id = (string) $detail->getKey();
        $meta = [
            'project_id' => $detail->project_id,
            'title' => $detail->title,
        ];
        $detail->delete();

        $this->activityLog->record(request()->user(), 'credential', 'deleted', ProjectDetail::class, $id, $meta);

        return response()->json([
            'success' => true,
            'message' => 'Credential record deleted.',
        ]);
    }

    private function canViewProject(User $auth, Project $project): bool
    {
        if ($auth->hasRole(User::ROLE_SUPER_ADMIN, User::ROLE_ADMIN)) {
            return true;
        }

        return $project->users()->whereKey($auth->id)->exists();
    }

    private function projectToArray(Project $project): array
    {
        return [
            'id' => $project->id,
            'name' => $project->name,
            'description' => $project->description,
            'status' => $project->status instanceof \BackedEnum ? $project->status->value : $project->status,
            'created_by' => $project->created_by,
            'assigned_users_count' => (int) ($project->users_count ?? 0),
            'created_at' => $project->created_at,
            'updated_at' => $project->updated_at,
        ];
    }

    private function detailToArray(ProjectDetail $detail): array
    {
        $rawPassword = $detail->getRawOriginal('password');
        $hasPassword = $rawPassword !== null && $rawPassword !== '';

        return [
            'id' => $detail->id,
            'project_id' => $detail->project_id,
            'type' => $detail->type?->value ?? $detail->type,
            'title' => $detail->title,
            'username' => $detail->username,
            'password_set' => $hasPassword,
            'url' => $detail->url,
            'notes_present' => filled($detail->getRawOriginal('notes')),
            'created_by' => $detail->created_by,
            'created_at' => $detail->created_at,
            'updated_at' => $detail->updated_at,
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
