<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ShipmentFilterRequest;
use App\Http\Requests\StoreShipmentRequest;
use App\Http\Requests\UpdateShipmentRequest;
use App\Http\Resources\ShipmentResource;
use App\Models\Shipment;
use App\Services\EtaService;
use App\Services\RouteService;
use App\Services\ShipmentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ShipmentController extends Controller
{
    public function __construct(
        private ShipmentService $shipments,
        private EtaService $eta,
        private RouteService $routes,
    ) {
    }

    public function index(ShipmentFilterRequest $request)
    {
        $filters = $request->validated();

        $paginator = Shipment::query()
            ->with(['customer:id,name', 'carrier', 'corridor:id,code,name,status', 'origin', 'destination'])
            ->visibleTo($request->user())
            ->filter($filters)
            ->sorted($filters['sort'] ?? null, $filters['direction'] ?? null)
            ->paginate($filters['per_page'] ?? 15)
            ->withQueryString();

        return ShipmentResource::collection($paginator);
    }

    public function store(StoreShipmentRequest $request)
    {
        $shipment = $this->shipments->create($request->validated(), $request->user());
        $shipment->load(['customer', 'carrier', 'corridor.detourCorridor', 'origin', 'destination', 'items']);

        return (new ShipmentResource($shipment))->response()->setStatusCode(201);
    }

    public function show(Shipment $shipment)
    {
        Gate::authorize('view', $shipment);

        $shipment->load(['customer', 'carrier', 'corridor.detourCorridor', 'origin', 'destination', 'items']);

        return (new ShipmentResource($shipment))->additional([
            'meta' => [
                'current_location' => $shipment->currentLocation(),
                'eta' => $this->eta->calculate($shipment),
                'route' => $this->routes->resolveShipmentRoute($shipment),
            ],
        ]);
    }

    public function update(UpdateShipmentRequest $request, Shipment $shipment)
    {
        $shipment = $this->shipments->update($shipment, $request->validated(), $request->user());
        $shipment->load(['customer', 'carrier', 'corridor.detourCorridor', 'origin', 'destination', 'items']);

        return new ShipmentResource($shipment);
    }

    public function destroy(Request $request, Shipment $shipment)
    {
        Gate::authorize('delete', $shipment);

        $this->shipments->delete($shipment, $request->user());

        return response()->noContent();
    }
}
