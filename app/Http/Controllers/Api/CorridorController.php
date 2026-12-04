<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CorridorRequest;
use App\Http\Resources\CorridorResource;
use App\Models\RouteCorridor;
use App\Services\AuditService;
use Illuminate\Support\Facades\Gate;

class CorridorController extends Controller
{
    public function index()
    {
        Gate::authorize('view-master-data');

        return CorridorResource::collection(
            RouteCorridor::with('detourCorridor')->orderBy('transport_mode')->orderBy('name')->get()
        );
    }

    public function store(CorridorRequest $request, AuditService $audit)
    {
        $data = $request->validated();
        $data['extra_hours'] = $data['extra_hours'] ?? 0;

        $corridor = RouteCorridor::create($data);
        $corridor->load('detourCorridor');
        $audit->log($request->user(), 'corridor.created', $corridor, null, $corridor->only(['code', 'name', 'status']));

        return (new CorridorResource($corridor))->response()->setStatusCode(201);
    }

    public function update(CorridorRequest $request, RouteCorridor $corridor, AuditService $audit)
    {
        $data = $request->validated();
        $old = $corridor->only(['status', 'advisory', 'detour_corridor_id', 'extra_hours']);
        $corridor->update($data);
        $corridor->load('detourCorridor');

        $audit->log(
            $request->user(),
            'corridor.updated',
            $corridor,
            $old,
            $corridor->only(['status', 'advisory', 'detour_corridor_id', 'extra_hours'])
        );

        return new CorridorResource($corridor);
    }
}
