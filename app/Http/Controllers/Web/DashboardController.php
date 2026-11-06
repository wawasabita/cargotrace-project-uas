<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Services\DashboardService;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $request, DashboardService $dashboard)
    {
        return view('dashboard', [
            'metrics' => $dashboard->metrics($request->user()),
            'group' => config('cargotrace.group'),
            'delay' => config('cargotrace.delay'),
        ]);
    }
}
