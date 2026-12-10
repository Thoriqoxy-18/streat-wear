<?php

namespace App\Http\Controllers\Api;

use App\Enums\TransactionStatus;
use App\Http\Requests\Review\StoreReviewRequest;
use App\Models\Product;
use App\Models\Review;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReviewController extends BaseApiController
{
    /**
     * POST /api/transactions/{transaction}/review — beri ulasan & rating untuk transaksi selesai.
     */
    public function store(StoreReviewRequest $request, Transaction $transaction): JsonResponse
    {
        $this->authorize('create', [Review::class, $transaction]);

        if ($transaction->status !== TransactionStatus::Completed) {
            return $this->error('Ulasan hanya bisa diberikan untuk transaksi yang selesai', 422);
        }

        if ($transaction->reviews()->where('reviewer_id', $request->user()->id)->exists()) {
            return $this->error('Kamu sudah memberikan ulasan untuk transaksi ini', 422);
        }

        $data = $request->validated();

        $revieweeId = $transaction->buyer_id === $request->user()->id
            ? $transaction->seller_id
            : $transaction->buyer_id;

        $review = Review::create([
            'transaction_id' => $transaction->id,
            'product_id' => $transaction->product_id,
            'reviewer_id' => $request->user()->id,
            'reviewee_id' => $revieweeId,
            'rating' => $data['rating'],
            'comment' => $data['comment'] ?? null,
        ]);

        return $this->created($this->payload($review->load('reviewer', 'reviewee', 'product', 'transaction')), 'Ulasan terkirim');
    }

    /**
     * GET /api/products/{product}/reviews — ulasan produk.
     */
    public function productReviews(Request $request, Product $product): JsonResponse
    {
        $reviews = Review::query()
            ->with(['reviewer:id,name,avatar', 'transaction:id,code'])
            ->where('product_id', $product->id)
            ->orderByDesc('created_at')
            ->paginate($request->integer('per_page', 10));

        $mapped = $reviews->getCollection()->map(fn (Review $r) => $this->payload($r));

        return $this->paginated($reviews->setCollection($mapped), 'Ulasan produk');
    }

    /**
     * GET /api/users/{user}/reviews — ulasan yang diterima seorang user.
     */
    public function userReviews(Request $request, User $user): JsonResponse
    {
        $reviews = Review::query()
            ->with(['reviewer:id,name,avatar', 'product:id,name,slug,images'])
            ->where('reviewee_id', $user->id)
            ->orderByDesc('created_at')
            ->paginate($request->integer('per_page', 10));

        $mapped = $reviews->getCollection()->map(fn (Review $r) => $this->payload($r));

        return $this->paginated($reviews->setCollection($mapped), 'Ulasan user');
    }

    /**
     * GET /api/reviews/mine — ulasan yang pernah saya berikan.
     */
    public function mine(Request $request): JsonResponse
    {
        $reviews = Review::query()
            ->with(['reviewee:id,name,avatar', 'product:id,name,slug,images'])
            ->where('reviewer_id', $request->user()->id)
            ->orderByDesc('created_at')
            ->paginate($request->integer('per_page', 10));

        $mapped = $reviews->getCollection()->map(fn (Review $r) => $this->payload($r));

        return $this->paginated($reviews->setCollection($mapped), 'Ulasan saya');
    }

    /* ------------------------------------------------------------------ */

    public function payload(Review $review): array
    {
        return [
            'id' => $review->id,
            'rating' => $review->rating,
            'comment' => $review->comment,
            'reviewer' => $review->reviewer ? [
                'id' => $review->reviewer->id,
                'name' => $review->reviewer->name,
                'avatar' => $review->reviewer->avatar ? url('storage/'.$review->reviewer->avatar) : null,
            ] : null,
            'reviewee' => $review->reviewee ? [
                'id' => $review->reviewee->id,
                'name' => $review->reviewee->name,
                'avatar' => $review->reviewee->avatar ? url('storage/'.$review->reviewee->avatar) : null,
            ] : null,
            'product' => $review->product ? [
                'id' => $review->product->id,
                'name' => $review->product->name,
                'slug' => $review->product->slug,
                'cover_image' => $review->product->cover_image,
            ] : null,
            'transaction' => $review->transaction ? [
                'id' => $review->transaction->id,
                'code' => $review->transaction->code,
            ] : null,
            'created_at' => $review->created_at?->toIso8601String(),
        ];
    }
}
