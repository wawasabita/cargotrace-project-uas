<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreExceptionRequest;
use App\Http\Requests\UpdateExceptionRequest;
use App\Http\Resources\ExceptionResource;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Services\ExceptionService;
use Illuminate\Support\Facades\Gate;

class ExceptionController extends Controller
{
    public function index(Shipment $shipment)
    {
        Gate::authorize('view', $shipment);

        return ExceptionResource::collection(
            $shipment->exceptions()->latest('detected_at')->get()
        );
    }

    public function store(StoreExceptionRequest $request, Shipment $shipment, ExceptionService $exceptions)
    {
        $exception = $exceptions->open($shipment, $request->validated(), $request->user());

        return (new ExceptionResource($exception))->response()->setStatusCode(201);
    }

    public function update(UpdateExceptionRequest $request, ShipmentException $exception, ExceptionService $exceptions)
    {
        return new ExceptionResource(
            $exceptions->update($exception, $request->validated(), $request->user())
        );
    }
}
