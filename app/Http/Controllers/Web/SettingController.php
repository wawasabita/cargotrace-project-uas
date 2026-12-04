<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Services\AuditService;
use App\Services\EtaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class SettingController extends Controller
{
    public function edit(EtaService $eta)
    {
        Gate::authorize('manage-settings');

        return view('settings.edit', [
            'thresholds' => $eta->activeThresholds(),
            'defaults' => [
                'low_max_hours' => (float) config('cargotrace.delay.low_max_hours'),
                'threshold_hours' => (float) config('cargotrace.delay.threshold_hours'),
            ],
        ]);
    }

    public function update(Request $request, EtaService $eta, AuditService $audit): RedirectResponse
    {
        Gate::authorize('manage-settings');

        $data = $request->validate([
            'delay_low_max_hours' => ['required', 'numeric', 'min:0.5', 'max:240'],
            'delay_threshold_hours' => ['required', 'numeric', 'gte:delay_low_max_hours', 'max:720'],
        ]);

        $old = $eta->activeThresholds();

        Setting::putValue('delay_low_max_hours', (string) $data['delay_low_max_hours'], $request->user());
        $primary = Setting::putValue('delay_threshold_hours', (string) $data['delay_threshold_hours'], $request->user());

        $audit->log($request->user(), 'settings.delay_updated', $primary, $old, [
            'low_max_hours' => (float) $data['delay_low_max_hours'],
            'threshold_hours' => (float) $data['delay_threshold_hours'],
        ]);

        return redirect()->route('settings.edit')->with('status', 'Delay threshold rules updated.');
    }
}
