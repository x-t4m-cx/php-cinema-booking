<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\Service;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    


    public function run(): void
    {
        



        $accounts = [
            ['name' => 'Администратор', 'email' => 'admin@cinema.test', 'role' => UserRole::Admin],
            ['name' => 'Менеджер', 'email' => 'manager@cinema.test', 'role' => UserRole::Manager],
            ['name' => 'Покупатель', 'email' => 'buyer@cinema.test', 'role' => UserRole::Buyer],
        ];

        foreach ($accounts as $account) {
            User::query()->updateOrCreate(
                ['email' => $account['email']],
                [
                    'name' => $account['name'],
                    'role' => $account['role'],
                    'password' => 'password',
                ],
            );
        }

        


        $services = [
            ['name' => 'Попкорн', 'description' => 'Большое ведро солёного попкорна', 'price' => '350.00'],
            ['name' => 'Напиток', 'description' => 'Кола 0,5 л', 'price' => '200.00'],
            ['name' => 'Начос', 'description' => 'С сырным соусом на выбор', 'price' => '300.00'],
        ];

        foreach ($services as $service) {
            Service::query()->updateOrCreate(
                ['name' => $service['name']],
                [
                    'description' => $service['description'],
                    'price' => $service['price'],
                ],
            );
        }
    }
}
