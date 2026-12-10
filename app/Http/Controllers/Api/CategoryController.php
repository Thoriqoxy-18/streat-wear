<?php

namespace App\Http\Controllers\Api;

use App\Models\Category;
use Illuminate\Http\JsonResponse;

class CategoryController extends BaseApiController
{
    public function index(): JsonResponse
    {
        $categories = Category::query()
            ->withCount(['products as product_count' => fn ($q) => $q->where('status', 'approved')])
            ->orderBy('name')
            ->get()
            ->map(fn (Category $c) => [
                'id' => $c->id,
                'name' => $c->name,
                'slug' => $c->slug,
                'icon' => $c->icon,
                'product_count' => $c->product_count,
            ]);

        return $this->ok($categories, 'Daftar kategori');
    }
}