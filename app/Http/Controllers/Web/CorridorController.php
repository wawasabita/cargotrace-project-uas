<?php

namespace App\Http\Controllers\Web;

use App\Enums\CorridorStatus;
use App\Enums\TransportMode;
use App\Http\Controllers\Controller;
use App\Http\Requests\CorridorRequest;
use App\Models\RouteCorridor;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class CorridorController extends Controller
{
    public function index()
    {
        Gate::authorize('view-master-data');

        $corridors = RouteCorridor::query()
            ->with('detourCorridor:id,code,name')
            ->withCount('shipments')
            ->orderBy('transport_mode')
            ->orderBy('name')
            ->get();

        return view('corridors.index', [
            'corridors' => $corridors,
            'detourOptions' => $corridors->pluck('name', 'id'),
            'modes' => TransportMode::cases(),
            'modeOptions' => TransportMode::options(),
            'statuses' => CorridorStatus::cases(),
            'statusOptions' => CorridorStatus::options(),
        ]);
    }

    public function store(CorridorRequest $request, AuditService $audit): RedirectResponse
    {
        $data = $request->validated();
        $data['extra_hours'] = $data['extra_hours'] ?? 0;

        $corridor = RouteCorridor::create($data);
        $audit->log($request->user(), 'corridor.created', $corridor, null, $corridor->only(['code', 'name', 'status']));

        return back()->with('status', 'Route corridor added.');
    }

    public function update(CorridorRequest $request, RouteCorridor $corridor, AuditService $audit): RedirectResponse
    {
        $data = $request->validated();
        $data['extra_hours'] = $data['extra_hours'] ?? 0;

        $old = $corridor->only(['status', 'advisory', 'detour_corridor_id', 'extra_hours']);
        $corridor->update($data);

        $audit->log(
            $request->user(),
            'corridor.updated',
            $corridor,
            $old,
            $corridor->only(['status', 'advisory', 'detour_corridor_id', 'extra_hours'])
        );

        return redirect()->route('corridors.index')->with('status', "Corridor {$corridor->code} updated.");
    }

    public function destroy(Request $request, RouteCorridor $corridor, AuditService $audit): RedirectResponse
    {
        Gate::authorize('manage-master-data');

        if ($corridor->shipments()->withTrashed()->exists()) {
            return back()->withErrors(['corridor' => 'This corridor is linked to shipments and cannot be deleted.']);
        }

        $audit->log($request->user(), 'corridor.deleted', $corridor, $corridor->only(['code', 'name']));
        $corridor->delete();

        return back()->with('status', 'Route corridor deleted.');
    }
}
