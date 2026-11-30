<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\User;
use InvalidArgumentException;




class UserService
{
    




    public function register(array $data): User
    {
        return $this->create($data, UserRole::Buyer);
    }

    




    public function createManager(array $data): User
    {
        return $this->create($data, UserRole::Manager);
    }

    




    public function changeRole(User $user, UserRole $role): User
    {
        if (! in_array($role, UserRole::assignable(), true)) {
            throw new InvalidArgumentException('Роль администратора нельзя назначить через панель.');
        }

        $user->update(['role' => $role]);

        return $user;
    }

    


    private function create(array $data, UserRole $role): User
    {
        return User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'],
            'role' => $role,
        ]);
    }
}
