<?php

namespace App\Http\Controllers\Web;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function index()
    {
        Gate::authorize('manage-users');

        return view('users.index', [
            'users' => User::orderBy('name')->paginate(20),
            'roles' => Role::cases(),
        ]);
    }

    public function update(Request $request, User $user, AuditService $audit): RedirectResponse
    {
        Gate::authorize('manage-users');

        $data = $request->validate([
            'role' => ['required', Rule::enum(Role::class)],
        ]);

        if ($user->id === $request->user()->id) {
            return back()->withErrors(['role' => 'You cannot change your own role.']);
        }

        $old = ['role' => $user->role->value];
        $user->role = Role::from($data['role']);
        $user->save();

        $audit->log($request->user(), 'user.role_changed', $user, $old, ['role' => $user->role->value]);

        return back()->with('status', 'Role updated.');
    }
}
