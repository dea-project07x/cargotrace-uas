<?php

namespace App\Http\Controllers\Web\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class UserController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return ['can:manage-users'];
    }

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'role' => ['nullable', Rule::enum(UserRole::class)],
        ]);

        $users = User::query()
            ->withCount('shipments')
            ->when($filters['search'] ?? null, function ($q, $search) {
                $like = '%'.addcslashes($search, '%_\\').'%';
                $q->where(fn ($w) => $w->where('name', 'like', $like)->orWhere('email', 'like', $like));
            })
            ->when($filters['role'] ?? null, fn ($q, $role) => $q->where('role', $role))
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return view('admin.users.index', ['users' => $users, 'filters' => $filters, 'roles' => UserRole::cases()]);
    }

    public function create(): View
    {
        return view('admin.users.form', ['user' => null, 'roles' => UserRole::cases()]);
    }

    public function store(Request $request, AuditService $audit): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'role' => ['required', Rule::enum(UserRole::class)],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        // "role" is not mass-assignable on purpose: it is set explicitly here.
        $user = new User(['name' => $data['name'], 'email' => $data['email'], 'password' => $data['password']]);
        $user->role = UserRole::from($data['role']);
        $user->email_verified_at = now();
        $user->save();

        $audit->log($request->user(), 'user.created', $user, null, [
            'name' => $user->name, 'email' => $user->email, 'role' => $user->role->value,
        ]);

        return redirect()->route('admin.users.index')->with('status', "User {$user->name} was created.");
    }

    public function edit(User $user): View
    {
        return view('admin.users.form', ['user' => $user, 'roles' => UserRole::cases()]);
    }

    public function update(Request $request, User $user, AuditService $audit): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'role' => ['required', Rule::enum(UserRole::class)],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
        ]);

        $newRole = UserRole::from($data['role']);

        if ($newRole !== $user->role) {
            if ($user->is($request->user())) {
                throw ValidationException::withMessages(['role' => ['You cannot change your own role.']]);
            }

            if ($user->isCustomer() && $user->shipments()->exists()) {
                throw ValidationException::withMessages(['role' => ['This customer owns shipments, so the role cannot be changed.']]);
            }
        }

        $old = ['name' => $user->name, 'email' => $user->email, 'role' => $user->role->value];

        $user->name = $data['name'];
        $user->email = $data['email'];
        $user->role = $newRole;

        $passwordChanged = ! empty($data['password']);
        if ($passwordChanged) {
            $user->password = $data['password']; // hashed by the model cast
        }

        $user->save();

        // The password itself is never written to the audit log.
        $audit->log($request->user(), 'user.updated', $user, $old, [
            'name' => $user->name, 'email' => $user->email, 'role' => $user->role->value,
            'password_changed' => $passwordChanged,
        ]);

        return redirect()->route('admin.users.index')->with('status', "User {$user->name} was updated.");
    }

    public function destroy(Request $request, User $user, AuditService $audit): RedirectResponse
    {
        if ($user->is($request->user())) {
            throw ValidationException::withMessages([
                'user' => ['You cannot delete your own account.'],
            ]);
        }

        if ($user->shipments()->exists()) {
            throw ValidationException::withMessages([
                'user' => ['This user owns shipments and cannot be deleted.'],
            ]);
        }

        $old = ['name' => $user->name, 'email' => $user->email, 'role' => $user->role->value];
        $name = $user->name;

        $audit->log($request->user(), 'user.deleted', $user, $old);
        $user->delete();

        return redirect()->route('admin.users.index')->with('status', "User {$name} was deleted.");
    }
}
