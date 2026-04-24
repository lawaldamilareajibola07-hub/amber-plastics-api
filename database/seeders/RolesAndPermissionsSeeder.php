<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;

class RolesAndPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        // Reset cached roles and permissions
        app()[\Spatie\Permission\PermissionRegistrar::class]
            ->forgetCachedPermissions();

        // Create all roles
        $roles = [
            'super_admin',
            'sales_manager',
            'inventory_manager',
            'accountant',
            'logistics_officer',
            'customer_support',
            'production_manager',
            'factory_floor_supervisor',
            'procurement_officer',
            'distributor',
        ];

        foreach ($roles as $role) {
            Role::firstOrCreate(['name' => $role]);
        }

        $this->command->info('✅ All 10 roles created successfully.');
    }
}