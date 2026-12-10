<?php

namespace App\Http\Controllers\Api;

use App\Enums\OfferStatus;
use App\Enums\ProductStatus;
use App\Enums\TransactionStatus;
use App\Http\Requests\Offer\CounterOfferRequest;
use App\Http\Requests\Offer\StoreOfferRequest;
use App\Models\Offer;
use App\Models\Product;
use App\Models\Transaction;
use App\Notifications\ActivityNotification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class OfferController extends BaseApiController
{
    /**
     * POST /api/products/{product}/offers — buyer menawar harga.
     */
    public function store(StoreOfferRequest $request, Product $product): JsonResponse
    {
        if ($product->status !== ProductStatus::Approved) {
            return $this->error('Produk tidak aktif untuk ditawar', 422);
        }

        $this->authorize('create', [Offer::class, $product]);

        $data = $request->validated();

        $offer = Offer::create([
            'product_id' => $product->id,
            'buyer_id' => $request->user()->id,
            'seller_id' => $product->seller_id,
            'offered_price' => $data['offered_price'],
            'status' => OfferStatus::Pending,
            'message' => $data['message'] ?? null,
        ]);

        if ($product->seller) {
            $product->seller->notify(new ActivityNotification(
                'Tawaran baru',
                $request->user()->name.' nawar '.$product->name.' sebesar '.$offer->offered_price_formatted.'.',
                'offer',
                $offer->id,
            ));
        }

        return $this->created($this->offerPayload($offer->load('product', 'buyer', 'seller')), 'Tawaran dikirim');
    }

    /**
     * POST /api/products/{product}/buy — buyer beli langsung di harga listing.
     * Membuat offer accepted + transaksi escrow (status: menunggu pembayaran).
     */
    public function buy(Request $request, Product $product): JsonResponse
    {
        if ($product->status !== ProductStatus::Approved) {
            return $this->error('Produk tidak aktif untuk dibeli', 422);
        }

        $this->authorize('create', [Offer::class, $product]);

        $transaction = \DB::transaction(function () use ($product, $request) {
            $offer = Offer::create([
                'product_id' => $product->id,
                'buyer_id' => $request->user()->id,
                'seller_id' => $product->seller_id,
                'offered_price' => $product->price,
                'status' => OfferStatus::Accepted,
                'message' => 'Beli langsung di harga listing.',
            ]);

            $product->update(['status' => ProductStatus::Sold]);

            $transaction = Transaction::create([
                'code' => 'CULTURE-'.strtoupper(Str::random(8)),
                'product_id' => $product->id,
                'offer_id' => $offer->id,
                'buyer_id' => $request->user()->id,
                'seller_id' => $product->seller_id,
                'amount' => $product->price,
                'status' => TransactionStatus::AwaitingPayment,
            ]);

            $transaction->addTimeline(
                TransactionStatus::AwaitingPayment->value,
                'Pesanan langsung dibuat. Menunggu pembayaran via Midtrans.',
                $request->user()->id,
            );

            return $transaction;
        });

        return $this->created(
            (new TransactionController)->payload($transaction->fresh(['product', 'buyer', 'seller', 'offer', 'timeline'])),
            'Pesanan dibuat — silakan bayar'
        );
    }

    /**
     * GET /api/offers — daftar tawaran saya (sebagai buyer atau seller).
     */
    public function index(Request $request): JsonResponse
    {
        $query = Offer::query()
            ->with(['product:id,name,slug,price,images,seller_id', 'buyer:id,name,avatar', 'seller:id,name,avatar'])
            ->where(fn ($q) => $q
                ->where('buyer_id', $request->user()->id)
                ->orWhere('seller_id', $request->user()->id));

        if ($request->has('status')) {
            $query->where('status', $request->string('status'));
        }
        if ($request->has('product_id')) {
            $query->where('product_id', $request->integer('product_id'));
        }

        $offers = $query->orderByDesc('created_at')->paginate($request->integer('per_page', 15));

        $mapped = $offers->getCollection()->map(fn (Offer $o) => $this->offerPayload($o));

        return $this->paginated($offers->setCollection($mapped), 'Daftar tawaran');
    }

    /**
     * GET /api/offers/{offer} — detail tawaran.
     */
    public function show(Request $request, Offer $offer): JsonResponse
    {
        $offer->load('product.seller', 'product.category', 'buyer', 'seller', 'transaction');

        $this->authorize('view', $offer);

        return $this->ok($this->offerPayload($offer), 'Detail tawaran');
    }

    /**
     * POST /api/offers/{offer}/counter — seller membalas dengan harga counter.
     */
    public function counter(CounterOfferRequest $request, Offer $offer): JsonResponse
    {
        $this->authorize('counter', $offer);

        $data = $request->validated();

        $offer->update([
            'counter_price' => $data['counter_price'],
            'status' => OfferStatus::Countered,
            'message' => $data['message'] ?? $offer->message,
        ]);

        if ($offer->buyer) {
            $offer->buyer->notify(new ActivityNotification(
                'Tawaran di-counter',
                'Penjual membalas tawaranmu untuk '.$offer->product->name.' dengan '.$offer->counter_price_formatted.'.',
                'offer',
                $offer->id,
            ));
        }

        return $this->ok($this->offerPayload($offer->fresh(['product', 'buyer', 'seller'])), 'Counter tawaran dikirim');
    }

    /**
     * POST /api/offers/{offer}/accept — menyepakati harga.
     * Seller menanggapi tawaran pending, atau buyer menanggapi tawaran countered.
     * Otomatis membuat transaksi escrow.
     */
    public function accept(Request $request, Offer $offer): JsonResponse
    {
        $offer->load('product');

        $this->authorize('accept', $offer);

        if (! $offer->isActive()) {
            return $this->error('Tawaran sudah tidak aktif', 422);
        }

        $transaction = \DB::transaction(function () use ($offer, $request) {
            $offer->update(['status' => OfferStatus::Accepted]);

            $product = $offer->product;
            $product->update(['status' => ProductStatus::Sold]);

            $transaction = Transaction::create([
                'code' => 'CULTURE-'.strtoupper(Str::random(8)),
                'product_id' => $product->id,
                'offer_id' => $offer->id,
                'buyer_id' => $offer->buyer_id,
                'seller_id' => $offer->seller_id,
                'amount' => $offer->effective_price,
                'status' => TransactionStatus::AwaitingPayment,
            ]);

            $transaction->addTimeline(
                TransactionStatus::AwaitingPayment->value,
                'Harga disepakati '.$offer->effective_price_formatted.'. Menunggu pembayaran dari pembeli.',
                $request->user()->id,
            );

            return $transaction;
        });

        $offer->load('buyer');
        if ($offer->buyer) {
            $offer->buyer->notify(new ActivityNotification(
                'Tawaran diterima',
                'Tawaranmu untuk '.$offer->product->name.' diterima. Transaksi escrow '.$transaction->code.' dibuat, silakan bayar.',
                'transaction',
                $transaction->id,
            ));
        }

        return $this->created(
            (new TransactionController)->payload($transaction->fresh(['product', 'buyer', 'seller', 'offer', 'timeline'])),
            'Harga disepakati, transaksi escrow dibuat'
        );
    }

    /**
     * POST /api/offers/{offer}/reject — menolak tawaran (buyer atau seller).
     */
    public function reject(Request $request, Offer $offer): JsonResponse
    {
        $this->authorize('reject', $offer);

        if (! $offer->isActive()) {
            return $this->error('Tawaran sudah tidak aktif', 422);
        }

        $offer->update(['status' => OfferStatus::Rejected]);

        $other = $offer->seller_id === $request->user()->id ? $offer->buyer : $offer->seller;
        if ($other) {
            $other->notify(new ActivityNotification(
                'Tawaran ditolak',
                'Tawaran untuk '.$offer->product->name.' ditolak.',
                'offer',
                $offer->id,
            ));
        }

        return $this->ok($this->offerPayload($offer->fresh(['product', 'buyer', 'seller'])), 'Tawaran ditolak');
    }

    /**
     * POST /api/offers/{offer}/cancel — buyer membatalkan tawaran pending/countered.
     */
    public function cancel(Request $request, Offer $offer): JsonResponse
    {
        $this->authorize('cancel', $offer);

        $offer->update(['status' => OfferStatus::Cancelled]);

        if ($offer->seller) {
            $offer->seller->notify(new ActivityNotification(
                'Tawaran dibatalkan',
                ($offer->buyer?->name ?? 'Pembeli').' membatalkan tawaran untuk '.$offer->product->name.'.',
                'offer',
                $offer->id,
            ));
        }

        return $this->ok($this->offerPayload($offer->fresh(['product', 'buyer', 'seller'])), 'Tawaran dibatalkan');
    }

    /* ------------------------------------------------------------------ */

    public function offerPayload(Offer $offer): array
    {
        $product = $offer->product;

        return [
            'id' => $offer->id,
            'product' => $product ? [
                'id' => $product->id,
                'name' => $product->name,
                'slug' => $product->slug,
                'price' => $product->price,
                'price_formatted' => $product->price_formatted,
                'cover_image' => $product->cover_image,
                'is_negotiable' => $product->is_negotiable,
            ] : null,
            'buyer' => $offer->buyer ? [
                'id' => $offer->buyer->id,
                'name' => $offer->buyer->name,
                'avatar' => $offer->buyer->avatar ? url('storage/'.$offer->buyer->avatar) : null,
            ] : null,
            'seller' => $offer->seller ? [
                'id' => $offer->seller->id,
                'name' => $offer->seller->name,
                'avatar' => $offer->seller->avatar ? url('storage/'.$offer->seller->avatar) : null,
            ] : null,
            'offered_price' => $offer->offered_price,
            'offered_price_formatted' => $offer->offered_price_formatted,
            'counter_price' => $offer->counter_price,
            'counter_price_formatted' => $offer->counter_price_formatted,
            'effective_price' => $offer->effective_price,
            'status' => $offer->status?->value,
            'status_label' => $offer->status?->label(),
            'is_active' => $offer->isActive(),
            'message' => $offer->message,
            'transaction' => $offer->transaction ? ['id' => $offer->transaction->id, 'code' => $offer->transaction->code] : null,
            'created_at' => $offer->created_at?->toIso8601String(),
            'updated_at' => $offer->updated_at?->toIso8601String(),
        ];
    }
}
