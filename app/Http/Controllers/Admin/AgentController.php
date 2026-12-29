<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreAgentRequest;
use App\Http\Requests\Admin\UpdateAgentRequest;
use App\Http\Resources\AgentResource;
use App\Models\Permission;
use App\Models\User;
use App\Repositories\AgentRepository;
use App\Services\AgentService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AgentController extends Controller
{
    public function __construct(
        protected AgentRepository $repository,
        protected AgentService $service
    ) {}

    public function index()
    {
        return view('admin.agents.index', [
            'permissions' => Permission::active()
                ->where('slug', '!=', 'user.manage')
                ->orderBy('module')
                ->orderBy('name')
                ->get(['id', 'name', 'slug', 'module', 'description']),
        ]);
    }

    public function data(Request $request)
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
            'status' => ['nullable', Rule::in(['active', 'inactive'])],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $agents = $this->repository->paginate($filters);

        return response()->json([
            'success' => true,
            'data' => $agents->getCollection()
                ->map(fn (User $agent) => (new AgentResource($agent))->resolve($request))
                ->values(),
            'meta' => [
                'current_page' => $agents->currentPage(),
                'last_page' => $agents->lastPage(),
                'per_page' => $agents->perPage(),
                'total' => $agents->total(),
            ],
        ]);
    }

    public function show(User $agent)
    {
        $agent = $this->repository->find($agent->id);

        return response()->json([
            'success' => true,
            'data' => (new AgentResource($agent))->resolve(request()),
        ]);
    }

    public function store(StoreAgentRequest $request)
    {
        $agent = $this->service->create($request->validated());

        return response()->json([
            'success' => true,
            'message' => 'Agent created successfully.',
            'data' => (new AgentResource($agent))->resolve($request),
        ], 201);
    }

    public function update(UpdateAgentRequest $request, User $agent)
    {
        $this->ensureNotAdministrator($agent);
        $agent = $this->service->update($agent, $request->validated());

        return response()->json([
            'success' => true,
            'message' => 'Agent details and permissions updated successfully.',
            'data' => (new AgentResource($agent))->resolve($request),
        ]);
    }

    public function status(Request $request, User $agent)
    {
        $this->ensureNotAdministrator($agent);

        $validated = $request->validate([
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ]);

        $agent = $this->service->setStatus($agent, $validated['status']);

        return response()->json([
            'success' => true,
            'message' => "Agent account {$validated['status']}.",
            'data' => (new AgentResource($agent))->resolve($request),
        ]);
    }

    private function ensureNotAdministrator(User $agent): void
    {
        abort_if($agent->role?->slug === 'admin', 403);
    }
}
