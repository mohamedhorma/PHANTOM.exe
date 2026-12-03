<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreUserRequest;
use App\Http\Requests\Admin\UpdateUserRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class UserController extends Controller
{
    private const SORTABLE = ['id', 'name', 'email', 'role', 'created_at'];

    private const PER_PAGE = [10, 25, 50];

    public function index(Request $request): Response
    {
        $query = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'sort' => ['nullable', Rule::in(self::SORTABLE)],
            'direction' => ['nullable', Rule::in(['asc', 'desc'])],
            'per_page' => ['nullable', 'integer', Rule::in(self::PER_PAGE)],
            'filter.role' => ['nullable', Rule::enum(Role::class)],
            'filter.verified' => ['nullable', 'boolean'],
        ]);

        $users = User::query()
            ->when($query['search'] ?? null, fn ($q, string $search) => $q->where(
                fn ($q) => $q->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%")
            ))
            ->when($query['filter']['role'] ?? null, fn ($q, string $role) => $q->where('role', $role))
            ->when(
                isset($query['filter']['verified']),
                fn ($q) => filter_var($query['filter']['verified'], FILTER_VALIDATE_BOOLEAN)
                    ? $q->whereNotNull('email_verified_at')
                    : $q->whereNull('email_verified_at')
            )
            ->orderBy($query['sort'] ?? 'id', $query['direction'] ?? 'desc')
            ->paginate($query['per_page'] ?? self::PER_PAGE[0])
            ->withQueryString()
            ->through(fn (User $user) => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role->value,
                'verified' => $user->email_verified_at !== null,
                'created_at' => $user->created_at?->toDateString(),
            ]);

        return Inertia::render('admin/users/index', [
            'users' => $users,
            'query' => [
                'search' => $query['search'] ?? '',
                'sort' => $query['sort'] ?? null,
                'direction' => $query['direction'] ?? null,
                'per_page' => (int) ($query['per_page'] ?? self::PER_PAGE[0]),
                'filter' => (object) ($query['filter'] ?? []),
            ],
            'perPageOptions' => self::PER_PAGE,
            'stats' => [
                'total' => User::count(),
                'admins' => User::where('role', Role::Admin)->count(),
                'verified' => User::whereNotNull('email_verified_at')->count(),
            ],
        ]);
    }

    public function store(StoreUserRequest $request): RedirectResponse
    {
        $user = new User($request->safe()->only(['name', 'email', 'password']));
        $user->role = Role::from($request->validated('role'));
        $user->save();

        return back()->with('success', __('ui.users.created', ['name' => $user->name]));
    }

    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        $user->fill($request->safe()->only(['name', 'email']));

        if ($request->filled('password')) {
            $user->password = $request->validated('password');
        }

        $user->role = Role::from($request->validated('role'));
        $user->save();

        return back()->with('success', __('ui.users.updated', ['name' => $user->name]));
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($request->user()->is($user)) {
            return back()->with('error', __('ui.users.cannotDeleteSelf'));
        }

        $user->delete();

        return back()->with('success', __('ui.users.deleted', ['name' => $user->name]));
    }
}
