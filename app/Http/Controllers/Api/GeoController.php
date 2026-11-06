<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Shipment;
use App\Services\GeoService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class GeoController extends Controller
{
    public function geocode(Request $request, GeoService $geo): JsonResponse
    {
        Gate::authorize('view-master-data');

        $data = $request->validate([
            'q' => ['required', 'string', 'min:3', 'max:150'],
        ]);

        $result = $geo->geocode($data['q']);

        return response()->json([
            'message' => $result['message'],
            'data' => $result['data'],
        ], $result['ok'] ? 200 : $result['status']);
    }

    public function weather(Shipment $shipment, GeoService $geo): JsonResponse
    {
        Gate::authorize('view', $shipment);

        $event = $shipment->currentLocationEvent();

        if ($event === null) {
            return response()->json([
                'message' => 'No known location for this shipment yet.',
                'data' => null,
            ]);
        }

        $result = $geo->weather($event->latitude, $event->longitude);

        return response()->json([
            'message' => $result['message'],
            'data' => $result['data'],
        ], $result['ok'] ? 200 : $result['status']);
    }
}
