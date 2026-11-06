<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\CarrierRequest;
use App\Models\Carrier;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class CarrierController extends Controller
{
    public function index()
    {
        Gate::authorize('view-master-data');

        return view('carriers.index', [
            'carriers' => Carrier::withCount('shipments')->orderBy('name')->paginate(15),
        ]);
    }

    public function store(CarrierRequest $request, AuditService $audit): RedirectResponse
    {
        $carrier = Carrier::create($request->validated());
        $audit->log($request->user(), 'carrier.created', $carrier, null, $carrier->only(['name', 'code']));

        return back()->with('status', 'Carrier added.');
    }

    public function edit(Carrier $carrier)
    {
        Gate::authorize('manage-master-data');

        return view('carriers.edit', ['carrier' => $carrier]);
    }

    public function update(CarrierRequest $request, Carrier $carrier, AuditService $audit): RedirectResponse
    {
        $old = $carrier->only(['name', 'code', 'is_active']);
        $carrier->update($request->validated());
        $audit->log($request->user(), 'carrier.updated', $carrier, $old, $carrier->only(['name', 'code', 'is_active']));

        return redirect()->route('carriers.index')->with('status', 'Carrier updated.');
    }

    public function destroy(Request $request, Carrier $carrier, AuditService $audit): RedirectResponse
    {
        Gate::authorize('manage-master-data');

        if ($carrier->shipments()->withTrashed()->exists()) {
            return back()->withErrors(['carrier' => 'This carrier is used by shipments. Deactivate it instead.']);
        }

        $audit->log($request->user(), 'carrier.deleted', $carrier, $carrier->only(['name', 'code']));
        $carrier->delete();

        return back()->with('status', 'Carrier deleted.');
    }
}
