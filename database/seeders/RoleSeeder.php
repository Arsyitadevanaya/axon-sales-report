<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        $password = (string) env('SEED_USER_PASSWORD', 'password');

        foreach (Role::cases() as $role) {
            User::query()->updateOrCreate(
                ['email' => $role->value.'@axon.test'],
                [
                    'name' => ucfirst($role->value),
                    'password' => Hash::make($password),
                    'role' => $role,
                ],
            );
        }

        // Additional user requested
        User::query()->updateOrCreate(
            ['email' => 'user@axon.com'],
            [
                'name' => 'User',
                'password' => Hash::make($password),
                'role' => Role::Viewer,
            ],
        );

        $this->command?->warn('Password seed: '.($password === 'password' ? 'password (default, ganti di produksi)' : $password));
    }
}
