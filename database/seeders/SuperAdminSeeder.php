<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class SuperAdminSeeder extends Seeder
{
    public function run(): void
    {
        // Check if super admin already exists
        $existing = User::where('email', 'admin@amberplastics.ng')->first();

        if ($existing) {
            $this->command->info('Super Admin already exists. Skipping.');
            return;
        }

        // Create super admin user
        $admin = User::create([
            'first_name'   => 'Amber',
            'last_name'    => 'Admin',
            'email'        => 'admin@amberplastics.ng',
            'phone'        => '08000000001',
            'password'     => bcrypt('Admin@12345'),
            'account_type' => 'staff',
            'status'       => 'active',
        ]);

        // Assign super admin role
        $admin->assignRole('super_admin');

        $this->command->info('✅ Super Admin created successfully.');
        $this->command->info('📧 Email: admin@amberplastics.ng');
        $this->command->info('🔑 Password: Admin@12345');
    }
}