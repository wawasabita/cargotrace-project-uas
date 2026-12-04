<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Services\DashboardService;
use App\Services\EtaService;
use App\Services\RouteService;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $request, DashboardService $dashboard, EtaService $eta, RouteService $routes)
    {
        return view('dashboard', [
            'metrics' => $dashboard->metrics($request->user()),
            'group' => config('cargotrace.group'),
            'delay' => $eta->activeThresholds(),
            'mapData' => $routes->globalMapData($request->user()),
        ]);
    }
}
