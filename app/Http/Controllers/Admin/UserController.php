<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

/**
 * Administrator-only user management (route group is protected by the `role:ADMIN` middleware).
 */
class UserController extends Controller
{
    public function __construct(protected AuditLogger $audit) {}

    public function index(Request $request): View
    {
        $users = User::query()
            ->when($request->filled('search'), function ($q) use ($request) {
                $like = '%'.addcslashes($request->string('search')->toString(), '%_\\').'%';
                $q->where(fn ($w) => $w->where('name', 'LIKE', $like)->orWhere('email', 'LIKE', $like));
            })
            ->when($request->filled('role') && UserRole::tryFrom((string) $request->input('role')), fn ($q) => $q->where('role', $request->input('role')))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('admin.users.index', ['users' => $users, 'roles' => UserRole::cases()]);
    }

    public function create(): View
    {
        return view('admin.users.form', ['user' => new User(['role' => UserRole::OPERATOR, 'is_active' => true]), 'roles' => UserRole::cases()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', Password::defaults()],
            'role' => ['required', Rule::enum(UserRole::class)],
            'phone' => ['nullable', 'string', 'max:30'],
            'company_name' => ['nullable', 'string', 'max:255'],
        ]);
        $data['is_active'] = $request->boolean('is_active', true);

        $user = User::create($data); // password is hashed by the model cast
        $this->audit->log('user.created', $user, "User {$user->email} created with role {$user->role->value}.", [], ['email' => $user->email, 'role' => $user->role->value]);

        return redirect()->route('admin.users.index')->with('status', "User {$user->name} created.");
    }

    public function edit(User $user): View
    {
        return view('admin.users.form', ['user' => $user, 'roles' => UserRole::cases()]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user)],
            'password' => ['nullable', 'string', Password::defaults()],
            'role' => ['required', Rule::enum(UserRole::class)],
            'phone' => ['nullable', 'string', 'max:30'],
            'company_name' => ['nullable', 'string', 'max:255'],
        ]);
        $data['is_active'] = $request->boolean('is_active');

        // An administrator must not lock themselves out.
        if ($user->is($request->user()) && ($data['role'] !== UserRole::ADMIN->value || ! $data['is_active'])) {
            return back()->withInput()->with('error', 'You cannot demote or deactivate your own account.');
        }

        if (blank($data['password'] ?? null)) {
            unset($data['password']);
        }

        $user->update($data);
        $this->audit->logChanges('user.updated', $user, "User {$user->email} updated.");

        // Deactivated users lose their API tokens immediately.
        if (! $user->is_active) {
            $user->tokens()->delete();
        }

        return redirect()->route('admin.users.index')->with('status', "User {$user->name} updated.");
    }
}
