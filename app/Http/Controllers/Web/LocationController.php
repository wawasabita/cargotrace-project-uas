<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\LocationRequest;
use App\Models\Location;
use App\Models\Shipment;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class LocationController extends Controller
{
    public function index()
    {
        Gate::authorize('view-master-data');

        return view('locations.index', [
            'locations' => Location::orderBy('name')->paginate(15),
        ]);
    }

    public function store(LocationRequest $request, AuditService $audit): RedirectResponse
    {
        $location = Location::create($request->validated());
        $audit->log($request->user(), 'location.created', $location, null, $location->only(['name', 'code']));

        return back()->with('status', 'Location added.');
    }

    public function edit(Location $location)
    {
        Gate::authorize('manage-master-data');

        return view('locations.edit', ['location' => $location]);
    }

    public function update(LocationRequest $request, Location $location, AuditService $audit): RedirectResponse
    {
        $old = $location->only(['name', 'code', 'latitude', 'longitude']);
        $location->update($request->validated());
        $audit->log($request->user(), 'location.updated', $location, $old, $location->only(['name', 'code', 'latitude', 'longitude']));

        return redirect()->route('locations.index')->with('status', 'Location updated.');
    }

    public function destroy(Request $request, Location $location, AuditService $audit): RedirectResponse
    {
        Gate::authorize('manage-master-data');

        $used = Shipment::withTrashed()
            ->where(fn ($q) => $q->where('origin_id', $location->id)->orWhere('destination_id', $location->id))
            ->exists();

        if ($used) {
            return back()->withErrors(['location' => 'This location is used by shipments and cannot be deleted.']);
        }

        $audit->log($request->user(), 'location.deleted', $location, $location->only(['name', 'code']));
        $location->delete();

        return back()->with('status', 'Location deleted.');
    }
}
