<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            [
                'name'        => 'Furniture',
                'description' => 'Plastic chairs, tables, and other furniture items',
                'sort_order'  => 1,
            ],
            [
                'name'        => 'Kitchen',
                'description' => 'Plastic plates, spoons, bowls, cups and kitchen items',
                'sort_order'  => 2,
            ],
            [
                'name'        => 'Storage',
                'description' => 'Buckets, basins, crates, containers and storage items',
                'sort_order'  => 3,
            ],
            [
                'name'        => 'Outdoor',
                'description' => 'Garden furniture, jerry cans and outdoor plastic items',
                'sort_order'  => 4,
            ],
            [
                'name'        => 'Industrial',
                'description' => 'Heavy duty plastic items for industrial use',
                'sort_order'  => 5,
            ],
        ];

        foreach ($categories as $category) {
            Category::firstOrCreate(
                ['name' => $category['name']],
                $category
            );
        }

        $this->command->info('✅ Categories seeded successfully.');
    }
}