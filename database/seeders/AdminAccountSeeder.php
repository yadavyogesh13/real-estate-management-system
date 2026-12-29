<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminAccountSeeder extends Seeder
{
    public function run(): void
    {
        $email = config('admin.email');
        $password = config('admin.password');

        if (
            !is_string($email) ||
            filter_var($email, FILTER_VALIDATE_EMAIL) === false ||
            !is_string($password) ||
            strlen($password) < 12
        ) {
            $this->command?->warn(
                'Admin account was not created. Set a valid ADMIN_EMAIL and an ADMIN_PASSWORD of at least 12 characters.'
            );

            return;
        }

        if (User::where('email', $email)->exists()) {
            $this->command?->warn(
                "Admin account was not changed because {$email} already exists."
            );

            return;
        }

        $adminRole = Role::where('slug', 'admin')->firstOrFail();

        User::create([
            'name' => config('admin.name', 'Administrator'),
            'email' => $email,
            'password' => Hash::make($password),
            'role_id' => $adminRole->id,
            'status' => 'active',
        ]);

        $this->command?->info('Initial administrator account created.');
    }
}
