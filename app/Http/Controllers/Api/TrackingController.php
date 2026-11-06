<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreTrackingEventRequest;
use App\Http\Resources\TrackingEventResource;
use App\Models\Shipment;
use App\Services\TrackingService;
use Illuminate\Support\Facades\Gate;

class TrackingController extends Controller
{
    public function index(Shipment $shipment)
    {
        Gate::authorize('view', $shipment);

        $events = $shipment->timeline()->with(['location', 'creator:id,name'])->get();

        return TrackingEventResource::collection($events);
    }

    public function store(StoreTrackingEventRequest $request, Shipment $shipment, TrackingService $tracking)
    {
        $event = $tracking->addEvent($shipment, $request->validated(), $request->user());
        $event->load(['location', 'creator:id,name']);

        return (new TrackingEventResource($event))->response()->setStatusCode(201);
    }
}
