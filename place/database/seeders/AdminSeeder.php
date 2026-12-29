<?php

namespace Database\Seeders;

use App\Enums\AdminRole;
use App\Models\Admin;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $admins = [
            ['role' => AdminRole::SuperAdmin, 'username' => 'superadmin', 'email' => 'superadmin@marketplace.test', 'full_name' => 'Super Admin'],
            ['role' => AdminRole::Moderator, 'username' => 'moderator', 'email' => 'moderator@marketplace.test', 'full_name' => 'Moderator Admin'],
            ['role' => AdminRole::Finance, 'username' => 'finance', 'email' => 'finance@marketplace.test', 'full_name' => 'Finance Admin'],
            ['role' => AdminRole::Cs, 'username' => 'cs', 'email' => 'cs@marketplace.test', 'full_name' => 'Customer Service'],
        ];

        foreach ($admins as $admin) {
            Admin::updateOrCreate(
                ['email' => $admin['email']],
                [
                    'username' => $admin['username'],
                    'password' => Hash::make('password'),
                    'full_name' => $admin['full_name'],
                    'role' => $admin['role'],
                    'is_active' => true,
                ],
            );
        }
    }
}
