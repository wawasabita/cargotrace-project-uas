<?php

namespace App\Http\Controllers\Web;

use App\Enums\ExceptionStatus;
use App\Enums\ExceptionType;
use App\Enums\Severity;
use App\Enums\ShipmentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\ShipmentFilterRequest;
use App\Http\Requests\StoreShipmentRequest;
use App\Http\Requests\UpdateShipmentRequest;
use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\User;
use App\Services\EtaService;
use App\Services\ShipmentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ShipmentController extends Controller
{
    public function __construct(private ShipmentService $shipments)
    {
    }

    public function index(ShipmentFilterRequest $request)
    {
        $filters = $request->validated();

        $shipments = Shipment::query()
            ->with(['customer:id,name', 'carrier', 'origin', 'destination'])
            ->visibleTo($request->user())
            ->filter($filters)
            ->sorted($filters['sort'] ?? null, $filters['direction'] ?? null)
            ->paginate(10)
            ->withQueryString();

        return view('shipments.index', [
            'shipments' => $shipments,
            'filters' => $filters,
            'carriers' => Carrier::orderBy('name')->pluck('name', 'id'),
            'locations' => Location::orderBy('name')->pluck('name', 'id'),
            'statuses' => ShipmentStatus::cases(),
        ]);
    }

    public function create()
    {
        Gate::authorize('create', Shipment::class);

        return view('shipments.form', $this->formData(new Shipment));
    }

    public function store(StoreShipmentRequest $request): RedirectResponse
    {
        $shipment = $this->shipments->create($request->validated(), $request->user());

        return redirect()->route('shipments.show', $shipment)->with('status', 'Shipment created.');
    }

    public function show(Request $request, Shipment $shipment, EtaService $eta)
    {
        Gate::authorize('view', $shipment);

        $user = $request->user();
        $shipment->load(['customer', 'carrier', 'origin', 'destination', 'items']);
        $timeline = $shipment->timeline()->with(['location', 'creator:id,name'])->get();

        return view('shipments.show', [
            'shipment' => $shipment,
            'timeline' => $timeline,
            'exceptions' => $shipment->exceptions()->latest('detected_at')->get(),
            'eta' => $eta->calculate($shipment),
            'locations' => $user->isStaff() ? Location::orderBy('name')->pluck('name', 'id') : collect(),
            'mapData' => $this->mapData($shipment, $timeline),
            'canManage' => $user->can('update', $shipment),
            'canManageExceptions' => $user->can('manageExceptions', $shipment),
            'exceptionTypes' => ExceptionType::cases(),
            'severities' => Severity::cases(),
            'exceptionStatuses' => ExceptionStatus::cases(),
        ]);
    }

    public function edit(Shipment $shipment)
    {
        Gate::authorize('update', $shipment);

        return view('shipments.form', $this->formData($shipment));
    }

    public function update(UpdateShipmentRequest $request, Shipment $shipment): RedirectResponse
    {
        $this->shipments->update($shipment, $request->validated(), $request->user());

        return redirect()->route('shipments.show', $shipment)->with('status', 'Shipment updated.');
    }

    public function destroy(Request $request, Shipment $shipment): RedirectResponse
    {
        Gate::authorize('delete', $shipment);

        $this->shipments->delete($shipment, $request->user());

        return redirect()->route('shipments.index')->with('status', 'Shipment deleted.');
    }

    private function formData(Shipment $shipment): array
    {
        return [
            'shipment' => $shipment,
            'customers' => User::where('role', 'customer')->orderBy('name')->pluck('name', 'id'),
            'carriers' => Carrier::where('is_active', true)->orderBy('name')->pluck('name', 'id'),
            'locations' => Location::orderBy('name')->pluck('name', 'id'),
        ];
    }

    private function mapData(Shipment $shipment, $timeline): array
    {
        return [
            'origin' => [
                'name' => $shipment->origin->name,
                'lat' => $shipment->origin->latitude,
                'lng' => $shipment->origin->longitude,
            ],
            'destination' => [
                'name' => $shipment->destination->name,
                'lat' => $shipment->destination->latitude,
                'lng' => $shipment->destination->longitude,
            ],
            'points' => $timeline
                ->filter(fn ($e) => $e->latitude !== null && $e->longitude !== null && ! $e->is_exception)
                ->map(fn ($e) => [
                    'lat' => $e->latitude,
                    'lng' => $e->longitude,
                    'status' => $e->status?->label(),
                    'time' => $e->occurred_at->format('Y-m-d H:i').' UTC',
                    'location' => $e->location?->name,
                    'description' => $e->description,
                ])
                ->values()
                ->all(),
        ];
    }
}
