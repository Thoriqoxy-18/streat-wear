<?php

namespace App\Http\Controllers\Api;

use App\Enums\ProductStatus;
use App\Http\Requests\Product\StoreProductRequest;
use App\Http\Requests\Product\UpdateProductRequest;
use App\Http\Requests\Product\UploadProductImageRequest;
use App\Http\Requests\Product\VerifyProductRequest;
use App\Models\Product;
use App\Models\User;
use App\Notifications\ProductStatusNotification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ProductController extends BaseApiController
{
    /**
     * GET /api/products  — katalog publik dengan filter & paginasi.
     */
    public function index(Request $request): JsonResponse
    {
        $filters = $request->only([
            'category', 'brand', 'size', 'condition',
            'min_price', 'max_price', 'negotiable', 'sort', 'search',
        ]);

        $products = Product::query()
            ->with(['seller:id,name,avatar,location,verified_at,bio', 'category:id,name,slug'])
            ->withCount(['reviews as review_count'])
            ->approved()
            ->search($filters['search'] ?? null)
            ->filters($filters)
            ->paginate($request->integer('per_page', 12))
            ->withQueryString();

        $mapped = $products->getCollection()->map(fn (Product $p) => $this->productSummary($p));

        return $this->paginated($products->setCollection($mapped), 'Daftar produk');
    }

    /**
     * GET /api/products/{product} — detail produk.
     */
    public function show(Request $request, Product $product): JsonResponse
    {
        // Hanya tampilkan produk non-approved ke pemiliknya / admin.
        if ($product->status !== ProductStatus::Approved
            && (! $request->user() || ! $request->user()->can('update', $product))) {
            return $this->notFound('Produk tidak ditemukan');
        }

        $product->load('seller', 'category');
        $product->increment('view_count');

        $myOffer = null;

        if ($request->user()) {
            $myOffer = $product->offers()
                ->where('buyer_id', $request->user()->id)
                ->latest()
                ->first();
        }

        $payload = $this->productSummary($product->loadCount('reviews as review_count'));
        $payload['my_active_offer'] = $myOffer && $myOffer->isActive() ? [
            'id' => $myOffer->id,
            'offered_price' => $myOffer->offered_price,
            'counter_price' => $myOffer->counter_price,
            'status' => $myOffer->status?->value,
            'status_label' => $myOffer->status?->label(),
        ] : null;

        return $this->ok($payload, 'Detail produk');
    }

    /**
     * POST /api/products — buat produk (status awal: pending verifikasi).
     */
    public function store(StoreProductRequest $request): JsonResponse
    {
        $this->authorize('create', Product::class);

        $data = $request->validated();

        $paths = [];
        if ($request->hasFile('images')) {
            foreach ($request->file('images') as $file) {
                $paths[] = $file->store('products/'.$request->user()->id, 'public');
            }
        }

        $product = Product::create([
            'seller_id' => $request->user()->id,
            'category_id' => $data['category_id'],
            'name' => $data['name'],
            'slug' => Str::slug($data['name']).'-'.Str::lower(Str::random(6)),
            'description' => $data['description'] ?? null,
            'brand' => $data['brand'] ?? null,
            'size' => $data['size'] ?? null,
            'condition' => $data['condition'],
            'price' => $data['price'],
            'original_price' => $data['original_price'] ?? null,
            'is_negotiable' => $request->boolean('is_negotiable', true),
            'status' => ProductStatus::Pending,
            'images' => $paths,
        ]);

        return $this->created($this->productSummary($product->load('category', 'seller')), 'Produk dibuat, menunggu verifikasi admin');
    }

    /**
     * PUT /api/products/{product} — update produk milik seller.
     */
    public function update(UpdateProductRequest $request, Product $product): JsonResponse
    {
        $this->authorize('update', $product);

        $data = $request->validated();

        if (! empty($data['name']) && $data['name'] !== $product->name) {
            $data['slug'] = Str::slug($data['name']).'-'.Str::lower(Str::random(6));
        }

        if (array_key_exists('is_negotiable', $data)) {
            $data['is_negotiable'] = $request->boolean('is_negotiable');
        }

        if (! empty($data['remove_images'])) {
            $remaining = array_values(array_diff($product->images ?? [], $data['remove_images']));
            $data['images'] = $remaining;
        }

        $product->update($data);

        return $this->ok($this->productSummary($product->fresh(['category', 'seller'])), 'Produk diperbarui');
    }

    /**
     * POST /api/products/{product}/images — tambah gambar produk.
     */
    public function uploadImage(UploadProductImageRequest $request, Product $product): JsonResponse
    {
        $this->authorize('update', $product);

        $paths = $product->images ?? [];
        foreach ($request->file('images') as $file) {
            $paths[] = $file->store('products/'.$product->seller_id, 'public');
        }

        $product->update(['images' => $paths]);

        return $this->ok(['images' => $product->image_urls], 'Gambar ditambahkan');
    }

    /**
     * DELETE /api/products/{product} — hapus (soft delete) produk milik seller.
     */
    public function destroy(Request $request, Product $product): JsonResponse
    {
        $this->authorize('delete', $product);

        $product->status = ProductStatus::Archived;
        $product->save();
        $product->delete();

        return $this->ok(null, 'Produk dihapus');
    }

    /**
     * GET /api/my/products — produk milik seller yang login.
     */
    public function myProducts(Request $request): JsonResponse
    {
        $products = Product::query()
            ->where('seller_id', $request->user()->id)
            ->with('category')
            ->withCount(['reviews as review_count'])
            ->withCount(['offers as offer_count' => fn ($q) => $q->where('status', 'pending')])
            ->orderByDesc('created_at')
            ->paginate($request->integer('per_page', 12));

        $mapped = $products->getCollection()->map(fn (Product $p) => $this->productSummary($p));

        return $this->paginated($products->setCollection($mapped), 'Produk saya');
    }

    /**
     * GET /api/seller/{user}/products — produk publik dari satu seller.
     */
    public function sellerProducts(Request $request, User $user): JsonResponse
    {
        $products = Product::query()
            ->with('category')
            ->approved()
            ->where('seller_id', $user->id)
            ->orderByDesc('created_at')
            ->paginate($request->integer('per_page', 12));

        $mapped = $products->getCollection()->map(fn (Product $p) => $this->productSummary($p));

        return $this->paginated($products->setCollection($mapped), 'Produk seller');
    }

    /**
     * POST /api/products/{product}/verify — verifikasi admin (approve/reject).
     */
    public function verify(VerifyProductRequest $request, Product $product): JsonResponse
    {
        $this->authorize('verify', Product::class);

        $data = $request->validated();
        $action = $data['action'];
        $reason = $data['reason'] ?? null;

        $product->update([
            'status' => $action === 'approve' ? ProductStatus::Approved : ProductStatus::Rejected,
            'rejection_reason' => $action === 'reject' ? $reason : null,
            'verified_by' => $request->user()->id,
            'verified_at' => now(),
        ]);

        $product->seller->notify(
            new ProductStatusNotification(
                $product->fresh(['seller']),
                $action === 'approve' ? 'approved' : 'rejected',
                $reason,
            ),
        );

        $message = $action === 'approve'
            ? 'Produk disetujui dan tayang'
            : 'Produk ditolak'.($reason ? ': '.$reason : '');

        return $this->ok($this->productSummary($product->fresh(['category', 'seller'])), $message);
    }

    /**
     * GET /api/admin/products/pending — daftar produk menunggu verifikasi.
     */
    public function pending(Request $request): JsonResponse
    {
        $this->authorize('verify', Product::class);

        $products = Product::query()
            ->with(['seller:id,name,avatar,location,verified_at,bio', 'category:id,name,slug'])
            ->withCount(['reviews as review_count'])
            ->where('status', ProductStatus::Pending)
            ->orderByDesc('created_at')
            ->paginate($request->integer('per_page', 12));

        $mapped = $products->getCollection()->map(fn (Product $p) => $this->productSummary($p));

        return $this->paginated($products->setCollection($mapped), 'Produk menunggu verifikasi');
    }

    /* ------------------------------------------------------------------ */

    protected function productSummary(Product $product): array
    {
        $rating = $product->rating;

        return [
            'id' => $product->id,
            'name' => $product->name,
            'slug' => $product->slug,
            'description' => $product->description,
            'brand' => $product->brand,
            'size' => $product->size,
            'condition' => $product->condition?->value,
            'condition_label' => $product->condition?->label(),
            'price' => $product->price,
            'price_formatted' => $product->price_formatted,
            'original_price' => $product->original_price,
            'discount_percent' => $product->discount_percent,
            'is_negotiable' => $product->is_negotiable,
            'status' => $product->status?->value,
            'status_label' => $product->status?->label(),
            'rejection_reason' => $product->rejection_reason,
            'images' => $product->image_urls,
            'cover_image' => $product->cover_image,
            'view_count' => $product->view_count,
            'rating' => $rating,
            'review_count' => $product->review_count ?? 0,
            'offer_count' => $product->offer_count ?? 0,
            'seller' => $product->seller ? [
                'id' => $product->seller->id,
                'name' => $product->seller->name,
                'avatar' => $product->seller->avatar ? url('storage/'.$product->seller->avatar) : null,
                'location' => $product->seller->location,
                'bio' => $product->seller->bio,
                'is_verified_seller' => $product->seller->isVerifiedSeller(),
            ] : null,
            'category' => $product->category ? [
                'id' => $product->category->id,
                'name' => $product->category->name,
                'slug' => $product->category->slug,
            ] : null,
            'created_at' => $product->created_at?->toIso8601String(),
        ];
    }
}
