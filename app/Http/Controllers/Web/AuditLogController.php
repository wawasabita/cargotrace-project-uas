<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Support\Facades\Gate;

class AuditLogController extends Controller
{
    public function index()
    {
        Gate::authorize('view-audit-logs');

        return view('audit.index', [
            'logs' => AuditLog::with('user:id,name')->latest('created_at')->latest('id')->paginate(25),
        ]);
    }
}
