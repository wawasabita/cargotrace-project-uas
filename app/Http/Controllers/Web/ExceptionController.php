<?php

namespace App\Http\Controllers\Web;

use App\Enums\ExceptionStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreExceptionRequest;
use App\Http\Requests\UpdateExceptionRequest;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Services\ExceptionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ExceptionController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->query('status');

        $exceptions = ShipmentException::query()
            ->with('shipment.customer:id,name')
            ->whereHas('shipment')
            ->when(
                in_array($status, ['OPEN', 'INVESTIGATING', 'RESOLVED'], true),
                fn ($q) => $q->where('status', $status)
            )
            ->latest('detected_at')
            ->paginate(15)
            ->withQueryString();

        return view('exceptions.index', [
            'exceptions' => $exceptions,
            'statusFilter' => $status,
            'statuses' => ExceptionStatus::cases(),
        ]);
    }

    public function store(StoreExceptionRequest $request, Shipment $shipment, ExceptionService $exceptions): RedirectResponse
    {
        $exceptions->open($shipment, $request->validated(), $request->user());

        return redirect()->route('shipments.show', $shipment)->with('status', 'Exception reported.');
    }

    public function update(UpdateExceptionRequest $request, ShipmentException $exception, ExceptionService $exceptions): RedirectResponse
    {
        $exceptions->update($exception, $request->validated(), $request->user());

        return back()->with('status', 'Exception updated.');
    }
}
