<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\LocationRequest;
use App\Http\Resources\LocationResource;
use App\Models\Location;
use App\Services\AuditService;
use Illuminate\Support\Facades\Gate;

class LocationController extends Controller
{
    public function index()
    {
        Gate::authorize('view-master-data');

        return LocationResource::collection(Location::orderBy('name')->paginate(25));
    }

    public function store(LocationRequest $request, AuditService $audit)
    {
        $location = Location::create($request->validated());
        $audit->log($request->user(), 'location.created', $location, null, $location->only(['name', 'code']));

        return (new LocationResource($location))->response()->setStatusCode(201);
    }
}
