<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::firstOrNew(['email' => 'admin@gmail.com']);
        $admin->name = 'Admin';
        $admin->role = User::ROLE_ADMIN;

        // Don't overwrite a password the admin has already changed
        if (! $admin->exists) {
            $admin->password = Hash::make('123123123');
        }

        $admin->save();
    }
}
