<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $tree = [
            'Elektronik' => ['Handphone & Tablet', 'Laptop & Komputer'],
            'Fashion' => ['Pakaian Pria', 'Pakaian Wanita'],
            'Rumah Tangga' => ['Dapur', 'Perabot'],
            'Hobi' => ['Olahraga', 'Mainan & Koleksi'],
        ];

        foreach ($tree as $parentName => $children) {
            $parent = Category::updateOrCreate(
                ['slug' => Str::slug($parentName)],
                ['name' => $parentName, 'is_active' => true, 'sort_order' => 0],
            );

            foreach ($children as $index => $childName) {
                Category::updateOrCreate(
                    ['slug' => Str::slug($childName)],
                    [
                        'name' => $childName,
                        'parent_id' => $parent->id,
                        'is_active' => true,
                        'sort_order' => $index + 1,
                    ],
                );
            }
        }
    }
}
