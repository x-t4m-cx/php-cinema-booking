<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRoleRequest;
use App\Models\User;
use App\Services\UserService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class UserController extends Controller
{
    public function __construct(private readonly UserService $users) {}

    


    public function index(): View
    {
        $this->authorize('viewAny', User::class);

        return view('users.index', [
            'users' => User::query()
                ->orderBy('name')
                ->paginate(10),
            'roles' => UserRole::assignable(),
        ]);
    }

    


    public function create(): View
    {
        $this->authorize('create', User::class);

        return view('users.create');
    }

    


    public function store(StoreUserRequest $request): RedirectResponse
    {
        $this->authorize('create', User::class);

        $user = $this->users->createManager($request->validated());

        return redirect()
            ->route('users.index')
            ->with('status', "Менеджер «{$user->name}» создан.");
    }

    


    public function update(UpdateUserRoleRequest $request, User $user): RedirectResponse
    {
        $this->authorize('update', $user);

        $this->users->changeRole($user, UserRole::from((string) $request->validated('role')));

        return redirect()
            ->route('users.index')
            ->with('status', "Роль пользователя «{$user->name}» изменена на «{$user->role->label()}».");
    }
}
