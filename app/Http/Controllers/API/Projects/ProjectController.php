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
use Illuminate\Support\Str;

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

    public function detailsIndexGrouped(Request $request, Project $project): JsonResponse
    {
        if (! $this->canViewProject($request->user(), $project)) {
            return $this->forbidden();
        }

        // For grouping, return all rows (or a high cap)
        $rows = $project->details()->latest()->limit(1000)->get();
        $groups = [];

        foreach ($rows as $row) {
            /** @var ProjectDetail $row */
            $title = (string) $row->title;
            $parts = explode('::', $title, 2);
            $groupTitle = trim($parts[0] ?? '');
            $rowLabel = trim($parts[1] ?? $title);
            if ($groupTitle === '') {
                $groupTitle = $title; // fallback when not using delimiter
                $rowLabel = $title;
            }

            if (! isset($groups[$groupTitle])) {
                $groups[$groupTitle] = [
                    'title' => $groupTitle,
                    'notes' => null,
                    'repo' => [],
                    'server' => [],
                    'login_credentials' => [],
                    'files' => [],
                    'updated_at' => $row->updated_at,
                ];
            }

            $g =& $groups[$groupTitle];
            if ($g['notes'] === null && filled($row->getRawOriginal('notes'))) {
                $g['notes'] = (string) $row->notes;
            }
            if ($row->updated_at && $row->updated_at > $g['updated_at']) {
                $g['updated_at'] = $row->updated_at;
            }

            $type = $row->type instanceof \BackedEnum ? $row->type->value : (string) $row->type;
            switch ($type) {
                case 'repo':
                    $g['repo'][] = ['label' => $rowLabel, 'value' => $row->url];
                    break;
                case 'server':
                    $g['server'][] = ['label' => $rowLabel, 'value' => $row->url];
                    break;
                case 'login':
                    $g['login_credentials'][] = [
                        'label' => $rowLabel,
                        'value' => $row->username,
                        'password_set' => $row->getRawOriginal('password') !== null && $row->getRawOriginal('password') !== '',
                        'password' => $row->password,
                    ];
                    break;
                case 'api':
                    // We store file URL in 'url' for uploaded files
                    $g['files'][] = ['label' => $rowLabel, 'url' => $row->url];
                    break;
                default:
                    // ignore unknown types
                    break;
            }
        }

        // Normalize updated_at to string
        $items = array_map(function ($g) {
            $g['updated_at'] = $g['updated_at'] ? (string) $g['updated_at'] : null;
            return $g;
        }, array_values($groups));

        return response()->json([
            'success' => true,
            'data' => [
                'data' => $items,
                'current_page' => 1,
                'last_page' => 1,
                'per_page' => count($items),
                'total' => count($items),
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

    public function detailsBulkStore(Request $request, Project $project): JsonResponse
    {
        if (! $request->user()->hasRole(User::ROLE_SUPER_ADMIN, User::ROLE_ADMIN)) {
            return $this->forbidden();
        }

        // Two input formats are supported:
        // 1) JSON { items: [...] } as implemented earlier
        // 2) Multipart grouped inputs with optional files:
        //    title/group_title, repo[n][label|value], server[n][label|value],
        //    login_credentials[n][label|value|password], files[n][label] + files[n][file]
        $validator = Validator::make($request->all(), [
            'items' => ['sometimes', 'array', 'min:1'],
            'items.*.type' => ['required', Rule::enum(ProjectDetailType::class)],
            'items.*.title' => ['required', 'string', 'max:255'],
            'items.*.username' => ['nullable', 'string', 'max:255'],
            'items.*.password' => ['nullable', 'string'],
            'items.*.url' => ['nullable', 'string', 'max:2048'],
            'items.*.notes' => ['nullable', 'string'],
            'replace' => ['nullable', 'boolean'],
            'group_title' => ['nullable', 'string', 'max:255'],
            'previous_group_title' => ['nullable', 'string', 'max:255'],
            'title' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string'],
            'repo' => ['sometimes', 'array'],
            'repo.*.label' => ['nullable', 'string', 'max:255'],
            'repo.*.value' => ['nullable', 'string', 'max:2048'],
            'server' => ['sometimes', 'array'],
            'server.*.label' => ['nullable', 'string', 'max:255'],
            'server.*.value' => ['nullable', 'string', 'max:2048'],
            'login_credentials' => ['sometimes', 'array'],
            'login_credentials.*.label' => ['nullable', 'string', 'max:255'],
            'login_credentials.*.value' => ['nullable', 'string', 'max:255'],
            'login_credentials.*.password' => ['nullable', 'string'],
            'files' => ['sometimes', 'array'],
            'files.*.label' => ['nullable', 'string', 'max:255'],
            // files.*.file is validated below as it's a file
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 400,
                'errors' => $validator->errors()->toArray(),
            ], 400);
        }

        $data = $validator->validated();
        $replace = (bool) ($data['replace'] ?? false);
        $groupTitle = (string) ($data['group_title'] ?? $data['title'] ?? '');
        $previousGroupTitle = (string) ($data['previous_group_title'] ?? '');

        if ($replace && ($groupTitle !== '' || $previousGroupTitle !== '')) {
            $target = $groupTitle !== '' ? $groupTitle : $previousGroupTitle;
            $prefix = $target.' ::';
            ProjectDetail::query()
                ->where('project_id', $project->id)
                ->where(function ($q) use ($target, $prefix) {
                    $q->where('title', $target)
                        ->orWhere('title', 'like', $prefix.'%');
                })
                ->delete();
            // If title actually changed and both provided, also delete any leftovers under the previous
            if ($previousGroupTitle !== '' && $previousGroupTitle !== $groupTitle) {
                $prevPrefix = $previousGroupTitle.' ::';
                ProjectDetail::query()
                    ->where('project_id', $project->id)
                    ->where(function ($q) use ($previousGroupTitle, $prevPrefix) {
                        $q->where('title', $previousGroupTitle)
                            ->orWhere('title', 'like', $prevPrefix.'%');
                    })
                    ->delete();
            }
        }

        $created = [];
        $commonNotes = (string) ($data['notes'] ?? '');

        // If 'items' provided (JSON mode), use it
        $items = $data['items'] ?? null;
        if (is_array($items) && count($items) > 0) {
            foreach ($items as $item) {
                $payload = [
                    'project_id' => $project->id,
                    'type' => $item['type'],
                    'title' => $item['title'],
                    'username' => $item['username'] ?? null,
                    'password' => $item['password'] ?? null,
                    'url' => $item['url'] ?? null,
                    'notes' => $item['notes'] ?? $commonNotes ?: null,
                    'created_by' => $request->user()->id,
                ];
                $detail = ProjectDetail::query()->create($payload);
                $created[] = $this->detailToArray($detail);
            }
        } else {
            // Multipart grouped mode
            $compose = fn (string $label) => trim($groupTitle) !== '' ? trim($groupTitle).' :: '.trim($label) : trim($label);

            foreach ((array) ($data['repo'] ?? []) as $row) {
                $label = (string) ($row['label'] ?? '');
                $value = (string) ($row['value'] ?? '');
                if ($label === '' && $value === '') continue;
                $detail = ProjectDetail::query()->create([
                    'project_id' => $project->id,
                    'type' => ProjectDetailType::Repo,
                    'title' => $compose($label ?: 'Repository'),
                    'url' => $value ?: null,
                    'notes' => $commonNotes ?: null,
                    'created_by' => $request->user()->id,
                ]);
                $created[] = $this->detailToArray($detail);
            }

            foreach ((array) ($data['server'] ?? []) as $row) {
                $label = (string) ($row['label'] ?? '');
                $value = (string) ($row['value'] ?? '');
                if ($label === '' && $value === '') continue;
                $detail = ProjectDetail::query()->create([
                    'project_id' => $project->id,
                    'type' => ProjectDetailType::Server,
                    'title' => $compose($label ?: 'Server'),
                    'url' => $value ?: null,
                    'notes' => $commonNotes ?: null,
                    'created_by' => $request->user()->id,
                ]);
                $created[] = $this->detailToArray($detail);
            }

            foreach ((array) ($data['login_credentials'] ?? []) as $row) {
                $label = (string) ($row['label'] ?? '');
                $value = (string) ($row['value'] ?? ''); // username/email
                $password = (string) ($row['password'] ?? '');
                if ($label === '' && $value === '' && $password === '') continue;
                $detail = ProjectDetail::query()->create([
                    'project_id' => $project->id,
                    'type' => ProjectDetailType::Login,
                    'title' => $compose($label ?: 'Login'),
                    'username' => $value ?: null,
                    'password' => $password !== '' ? $password : null,
                    'notes' => $commonNotes ?: null,
                    'created_by' => $request->user()->id,
                ]);
                $created[] = $this->detailToArray($detail);
            }

            // Files: store and use URL in 'url' field, type=api
            $filesInput = $request->input('files', []);
            $filesCount = is_array($filesInput) ? count($filesInput) : 0;
            for ($i = 0; $i < $filesCount; $i++) {
                $row = $filesInput[$i] ?? [];
                $label = (string) ($row['label'] ?? '');
                $file = $request->file("files.$i.file");
                $existingUrl = (string) $request->input("files.$i.url", '');
                $url = null;
                if ($file) {
                    $path = $file->store('project-details', 'public');
                    $url = asset('storage/'.$path);
                } elseif ($existingUrl !== '') {
                    $url = $existingUrl;
                } else {
                    continue;
                }
                $detail = ProjectDetail::query()->create([
                    'project_id' => $project->id,
                    'type' => ProjectDetailType::Api,
                    'title' => $compose($label ?: 'File'),
                    'url' => $url,
                    'notes' => $commonNotes ?: null,
                    'created_by' => $request->user()->id,
                ]);
                $created[] = $this->detailToArray($detail);
            }
        }

        $this->activityLog->record($request->user(), 'credential', 'bulk_created', ProjectDetail::class, (string) $project->getKey(), [
            'project_id' => $project->id,
            'count' => count($created),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Credential records created.',
            'data' => $created,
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
            'password' => $detail->password, // decrypted by cast; included for view needs
            'url' => $detail->url,
            'notes_present' => filled($detail->getRawOriginal('notes')),
            'notes' => $detail->notes, // returned for edit prefill as requested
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
