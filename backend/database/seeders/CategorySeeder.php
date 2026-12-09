<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            'Développement' => '#3B82F6',
            'Design' => '#EC4899',
            'Marketing' => '#F59E0B',
            'Support' => '#10B981',
        ];

        foreach ($categories as $name => $color) {
            Category::updateOrCreate(['name' => $name], ['color' => $color]);
        }
    }
}
