<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class CategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $categories = [
            'Architecture' => 'Buildings, interiors, and spatial design.',
            'Photography' => 'Portrait, landscape, street, and editorial photography.',
            'Graphic Design' => 'Typography, branding, posters, and visual identity.',
            'Illustration' => 'Digital and traditional illustration work.',
            'UI/UX' => 'Interfaces, user flows, apps, and product experiences.',
            'Fashion' => 'Style, textiles, apparel, and fashion campaigns.',
            'Travel' => 'Destinations, travel photography, and cultural inspiration.',
            'Nature' => 'Plants, landscapes, wildlife, and natural textures.',
        ];

        foreach ($categories as $name => $description) {
            Category::updateOrCreate(
                ['slug' => Str::slug($name)],
                ['name' => $name, 'description' => $description],
            );
        }
    }
}
