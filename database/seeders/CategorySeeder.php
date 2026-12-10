<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['name' => 'Sneakers', 'icon' => '👟', 'description' => 'Sepatu sneakers preloved dari Nike, Adidas, New Balance, dan lainnya.'],
            ['name' => 'Apparel', 'icon' => '👕', 'description' => 'Kaos, hoodie, crewneck, dan pakaian streetwear.'],
            ['name' => 'Jackets', 'icon' => '🧥', 'description' => 'Jaket denim, varsity, windbreaker, dan outer.'],
            ['name' => 'Accessories', 'icon' => '🧢', 'description' => 'Topi, tas, straps, dan aksesori lainnya.'],
            ['name' => 'Bags', 'icon' => '🎒', 'description' => 'Ransel, tote bag, dan tas preloved.'],
        ];

        foreach ($categories as $category) {
            Category::updateOrCreate(
                ['slug' => Str::slug($category['name'])],
                $category,
            );
        }
    }
}