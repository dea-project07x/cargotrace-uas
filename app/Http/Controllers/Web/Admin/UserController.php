<?php

namespace App\Http\Controllers\Web\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\TrackingEvent;
use App\Models\User;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('manage-users');

        $search = trim((string) $request->query('search', ''));
        $role = trim((string) $request->query('role', ''));

        $users = User::query()
            ->withCount('shipments')
            ->when($search !== '', function ($q) use ($search) {
                $like = '%'.addcslashes($search, '%_\\').'%';
                $q->where(fn ($sub) => $sub->where('name', 'like', $like)->orWhere('email', 'like', $like));
            })
            ->when($role !== '', fn ($q) => $q->where('role', $role))
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return view('admin.users.index', [
            'users' => $users,
            'search' => $search,
            'roleFilter' => $role,
            'roles' => UserRole::cases(),
        ]);
    }

    public function store(Request $request, AuditService $audit): RedirectResponse
    {
        Gate::authorize('manage-users');

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'role' => ['required', Rule::enum(UserRole::class)],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user = new User([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'],
        ]);
        // role is intentionally not fillable; assign it explicitly after authorization.
        $user->role = UserRole::from($data['role']);
        $user->save();

        $audit->log($request->user(), 'user.created', $user, null, [
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role->value,
        ]);

        return redirect()
            ->route('admin.users.index')
            ->with('status', "User {$user->name} was created.");
    }

    public function edit(User $user): View
    {
        Gate::authorize('manage-users');

        return view('admin.users.edit', [
            'user' => $user,
            'roles' => UserRole::cases(),
        ]);
    }

    public function update(Request $request, User $user, AuditService $audit): RedirectResponse
    {
        Gate::authorize('manage-users');

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user)],
            'role' => ['required', Rule::enum(UserRole::class)],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
        ]);

        $newRole = UserRole::from($data['role']);
        if ($user->id === $request->user()->id && $newRole !== UserRole::Admin) {
            return back()->withInput()->withErrors([
                'role' => 'You cannot remove your own Admin role.',
            ]);
        }

        $old = [
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role->value,
        ];

        $user->name = $data['name'];
        $user->email = $data['email'];
        $user->role = $newRole;
        $passwordChanged = filled($data['password'] ?? null);
        if ($passwordChanged) {
            $user->password = $data['password'];
        }
        $user->save();

        $new = [
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role->value,
        ];
        if ($passwordChanged) {
            $new['password_changed'] = true;
        }

        $audit->log($request->user(), 'user.updated', $user, $old, $new);

        return redirect()
            ->route('admin.users.index')
            ->with('status', "User {$user->name} was updated.");
    }

    public function destroy(Request $request, User $user, AuditService $audit): RedirectResponse
    {
        Gate::authorize('manage-users');

        if ($user->id === $request->user()->id) {
            return back()->withErrors(['user' => 'You cannot delete your own account.']);
        }

        $hasRecords = $user->shipments()->exists()
            || Shipment::query()->where('created_by', $user->id)->exists()
            || TrackingEvent::query()->where('created_by', $user->id)->exists()
            || ShipmentException::query()->where('reported_by', $user->id)->exists();

        if ($hasRecords) {
            return back()->withErrors([
                'user' => "Cannot delete {$user->name} because they have existing shipments or activity records.",
            ]);
        }

        $name = $user->name;
        $audit->log($request->user(), 'user.deleted', $user, [
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role->value,
        ]);
        $user->delete();

        return redirect()
            ->route('admin.users.index')
            ->with('status', "User {$name} was deleted.");
    }
}
