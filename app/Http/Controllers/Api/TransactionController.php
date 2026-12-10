<?php

namespace App\Http\Controllers\Api;

use App\Enums\OfferStatus;
use App\Enums\ProductStatus;
use App\Enums\TransactionStatus;
use App\Http\Requests\Transaction\CancelTransactionRequest;
use App\Http\Requests\Transaction\ShipTransactionRequest;
use App\Http\Requests\Transaction\StoreTransactionRequest;
use App\Models\Offer;
use App\Models\Transaction;
use App\Notifications\ActivityNotification;
use App\Services\MidtransService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class TransactionController extends BaseApiController
{
    /**
     * GET /api/transactions — daftar transaksi saya (buyer atau seller).
     */
    public function index(Request $request): JsonResponse
    {
        $query = Transaction::query()
            ->with(['product:id,name,slug,price,images,seller_id', 'offer:id,offered_price,counter_price'])
            ->where(fn ($q) => $q
                ->where('buyer_id', $request->user()->id)
                ->orWhere('seller_id', $request->user()->id));

        if ($request->has('status')) {
            $query->where('status', $request->string('status'));
        }

        $transactions = $query->orderByDesc('created_at')->paginate($request->integer('per_page', 15));

        $mapped = $transactions->getCollection()->map(fn (Transaction $t) => $this->summary($t));

        return $this->paginated($transactions->setCollection($mapped), 'Daftar transaksi');
    }

    /**
     * GET /api/transactions/{transaction} — detail transaksi + timeline escrow.
     */
    public function show(Request $request, Transaction $transaction): JsonResponse
    {
        $transaction->load([
            'product.seller', 'product.category', 'offer', 'buyer', 'seller', 'timeline.actor',
        ]);

        $this->authorize('view', $transaction);

        return $this->ok($this->payload($transaction), 'Detail transaksi');
    }

    /**
     * POST /api/transactions — buat transaksi dari tawaran yang sudah disepakati.
     */
    public function store(StoreTransactionRequest $request): JsonResponse
    {
        $data = $request->validated();

        $offer = Offer::with('product')->findOrFail($data['offer_id']);

        if ($offer->status !== OfferStatus::Accepted) {
            return $this->error('Tawaran harus disepakati terlebih dahulu', 422);
        }

        if ($offer->transaction()->exists()) {
            return $this->error('Transaksi untuk tawaran ini sudah ada', 422);
        }

        $transaction = \DB::transaction(function () use ($offer, $request) {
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
                'Transaksi dibuat. Menunggu pembayaran dari pembeli.',
                $request->user()->id,
            );

            return $transaction;
        });

        return $this->created($this->payload($transaction->fresh(['product', 'buyer', 'seller', 'offer', 'timeline'])), 'Transaksi dibuat');
    }

    /**
     * POST /api/transactions/{transaction}/payment-proof — buyer unggah bukti bayar,
     * status berubah: menunggu pembayaran -> dana ditahan (escrow).
     */
    public function uploadPaymentProof(Request $request, Transaction $transaction): JsonResponse
    {
        $this->authorize('pay', $transaction);

        if ($transaction->status !== TransactionStatus::AwaitingPayment) {
            return $this->error('Transaksi tidak dalam status menunggu pembayaran', 422);
        }

        $data = $request->validate([
            'proof' => ['required', 'array', 'min:1', 'max:3'],
            'proof.*' => ['image', 'mimes:jpeg,png,jpg,webp', 'max:4096'],
        ]);

        $paths = [];
        foreach ($request->file('proof') as $file) {
            $paths[] = $file->store('payments/'.$transaction->code, 'public');
        }

        \DB::transaction(function () use ($transaction, $paths, $request) {
            $transaction->update([
                'payment_proof' => $paths,
                'status' => TransactionStatus::EscrowHeld,
            ]);
            $transaction->addTimeline(
                TransactionStatus::EscrowHeld->value,
                'Bukti pembayaran diterima. Dana ditahan (escrow) sampai barang diterima pembeli.',
                $request->user()->id,
            );
        });

        if ($transaction->seller) {
            $transaction->seller->notify(new ActivityNotification(
                'Pembayaran diterima',
                'Pembayaran '.$transaction->code.' diterima. Dana ditahan escrow, barang bisa dikirim.',
                'transaction',
                $transaction->id,
            ));
        }

        return $this->ok($this->payload($transaction->fresh(['product', 'buyer', 'seller', 'offer', 'timeline'])), 'Pembayaran dikonfirmasi, dana ditahan');
    }

    /**
     * POST /api/transactions/{transaction}/ship — seller mengirim barang + nomor resi.
     */
    public function ship(ShipTransactionRequest $request, Transaction $transaction): JsonResponse
    {
        $this->authorize('ship', $transaction);

        if ($transaction->status !== TransactionStatus::EscrowHeld) {
            return $this->error('Barang hanya bisa dikirim setelah dana ditahan', 422);
        }

        $data = $request->validated();

        \DB::transaction(function () use ($transaction, $data, $request) {
            $tracking = $data['shipping_tracking'] ?? null;
            $transaction->update([
                'shipping_tracking' => $tracking,
                'status' => TransactionStatus::Shipped,
            ]);
            $transaction->addTimeline(
                TransactionStatus::Shipped->value,
                'Barang dikirim'.($tracking ? ' (resi: '.$tracking.')' : ''),
                $request->user()->id,
            );

            if ($transaction->buyer) {
                $transaction->buyer->notify(new ActivityNotification(
                    'Barang dikirim',
                    'Barang untuk '.$transaction->code.' sudah dikirim'.($tracking ? ' (resi: '.$tracking.')' : '').'. Jangan lupa konfirmasi kalau udah nyampe.',
                    'transaction',
                    $transaction->id,
                ));
            }
        });

        return $this->ok($this->payload($transaction->fresh(['product', 'buyer', 'seller', 'offer', 'timeline'])), 'Barang ditandai terkirim');
    }

    /**
     * POST /api/transactions/{transaction}/confirm-receipt — buyer konfirmasi terima,
     * escrow dirilis ke seller, status: selesai.
     */
    public function confirmReceipt(Request $request, Transaction $transaction): JsonResponse
    {
        $this->authorize('confirmReceipt', $transaction);

        if ($transaction->status !== TransactionStatus::Shipped) {
            return $this->error('Pesanan belum dikirim', 422);
        }

        \DB::transaction(function () use ($transaction, $request) {
            $transaction->update(['status' => TransactionStatus::Completed]);
            $transaction->addTimeline(
                TransactionStatus::Completed->value,
                'Pembeli mengonfirmasi barang diterima. Dana escrow dirilis ke penjual.',
                $request->user()->id,
            );

            if ($transaction->seller) {
                $transaction->seller->notify(new ActivityNotification(
                    'Transaksi selesai',
                    'Pembeli konfirmasi barang diterima. Dana '.$transaction->total_formatted.' dicairkan ke kamu.',
                    'transaction',
                    $transaction->id,
                ));
            }
        });

        return $this->ok($this->payload($transaction->fresh(['product', 'buyer', 'seller', 'offer', 'timeline'])), 'Transaksi selesai, dana dirilis ke penjual');
    }

    /**
     * POST /api/transactions/{transaction}/snap — buyer minta Snap token Midtrans.
     */
    public function snap(Request $request, Transaction $transaction, MidtransService $midtrans): JsonResponse
    {
        $this->authorize('pay', $transaction);

        if ($transaction->status !== TransactionStatus::AwaitingPayment) {
            return $this->error('Transaksi tidak menunggu pembayaran', 422);
        }

        if (! $transaction->snap_token) {
            try {
                $result = $midtrans->createSnapToken($transaction);
                $transaction->update([
                    'snap_token' => $result['token'] ?? null,
                    'snap_redirect_url' => $result['redirect_url'] ?? null,
                ]);
            } catch (\Throwable $e) {
                return $this->error($e->getMessage(), 500);
            }
        }

        return $this->ok([
            'snap_token' => $transaction->snap_token,
            'snap_redirect_url' => $transaction->snap_redirect_url,
            'client_key' => $midtrans->clientKey(),
            'is_production' => $midtrans->isProduction(),
            'order_id' => $transaction->code,
        ], 'Snap token siap');
    }

    /**
     * POST /api/transactions/{transaction}/cancel — batalkan transaksi (kembalikan produk ke aktif).
     */
    public function cancel(CancelTransactionRequest $request, Transaction $transaction): JsonResponse
    {
        $this->authorize('cancel', $transaction);

        if (in_array($transaction->status, [TransactionStatus::Completed, TransactionStatus::Cancelled], true)) {
            return $this->error('Transaksi tidak dapat dibatalkan', 422);
        }

        $data = $request->validated();

        \DB::transaction(function () use ($transaction, $data, $request) {
            $transaction->update([
                'status' => TransactionStatus::Cancelled,
                'cancelled_reason' => $data['reason'],
            ]);

            $transaction->product()->update(['status' => ProductStatus::Approved]);

            $transaction->addTimeline(
                TransactionStatus::Cancelled->value,
                'Transaksi dibatalkan: '.$data['reason'],
                $request->user()->id,
            );
        });

        $other = $transaction->buyer_id === $request->user()->id ? $transaction->seller : $transaction->buyer;
        if ($other) {
            $other->notify(new ActivityNotification(
                'Transaksi dibatalkan',
                'Transaksi '.$transaction->code.' dibatalkan: '.$data['reason'],
                'transaction',
                $transaction->id,
            ));
        }

        return $this->ok($this->payload($transaction->fresh(['product', 'buyer', 'seller', 'offer', 'timeline'])), 'Transaksi dibatalkan');
    }

    /**
     * GET /api/transactions/{transaction}/timeline — riwayat status escrow.
     */
    public function timeline(Transaction $transaction): JsonResponse
    {
        $timeline = $transaction->timeline()->with('actor:id,name')->get()->map(fn ($item) => [
            'id' => $item->id,
            'status' => $item->status,
            'status_label' => $item->status_label,
            'description' => $item->description,
            'actor' => $item->actor ? ['id' => $item->actor->id, 'name' => $item->actor->name] : null,
            'created_at' => $item->created_at?->toIso8601String(),
        ]);

        return $this->ok($timeline, 'Timeline transaksi');
    }

    /* ------------------------------------------------------------------ */

    public function payload(Transaction $transaction): array
    {
        return [
            'id' => $transaction->id,
            'code' => $transaction->code,
            'amount' => $transaction->amount,
            'amount_formatted' => $transaction->amount_formatted,
            'shipping_fee' => $transaction->shipping_fee,
            'total' => $transaction->total,
            'total_formatted' => $transaction->total_formatted,
            'status' => $transaction->status?->value,
            'status_label' => $transaction->status?->label(),
            'status_step' => $transaction->status?->step(),
            'shipping_tracking' => $transaction->shipping_tracking,
            'buyer_address' => $transaction->buyer_address,
            'notes' => $transaction->notes,
            'cancelled_reason' => $transaction->cancelled_reason,
            'payment_proof' => $transaction->payment_proof_urls,
            'payment_method' => $transaction->payment_method,
            'snap_redirect_url' => $transaction->snap_redirect_url,
            'dispute_reason_code' => $transaction->dispute_reason_code,
            'dispute_reason_label' => $transaction->dispute_reason_label,
            'dispute_reason' => $transaction->dispute_reason,
            'dispute_evidence' => $transaction->dispute_evidence_urls,
            'dispute_decision' => $transaction->dispute_decision,
            'dispute_decided_at' => $transaction->dispute_decided_at?->toIso8601String(),
            'product' => $transaction->product ? [
                'id' => $transaction->product->id,
                'name' => $transaction->product->name,
                'slug' => $transaction->product->slug,
                'price' => $transaction->product->price,
                'cover_image' => $transaction->product->cover_image,
                'condition' => $transaction->product->condition?->value,
                'size' => $transaction->product->size,
                'seller' => $transaction->product->seller ? [
                    'id' => $transaction->product->seller->id,
                    'name' => $transaction->product->seller->name,
                    'avatar' => $transaction->product->seller->avatar ? url('storage/'.$transaction->product->seller->avatar) : null,
                ] : null,
            ] : null,
            'buyer' => $transaction->buyer ? [
                'id' => $transaction->buyer->id,
                'name' => $transaction->buyer->name,
                'avatar' => $transaction->buyer->avatar ? url('storage/'.$transaction->buyer->avatar) : null,
                'location' => $transaction->buyer->location,
            ] : null,
            'seller' => $transaction->seller ? [
                'id' => $transaction->seller->id,
                'name' => $transaction->seller->name,
                'avatar' => $transaction->seller->avatar ? url('storage/'.$transaction->seller->avatar) : null,
                'location' => $transaction->seller->location,
            ] : null,
            'offer' => $transaction->offer ? [
                'id' => $transaction->offer->id,
                'offered_price' => $transaction->offer->offered_price,
                'counter_price' => $transaction->offer->counter_price,
                'effective_price' => $transaction->offer->effective_price,
            ] : null,
            'timeline' => $transaction->timeline->map(fn ($item) => [
                'status' => $item->status,
                'status_label' => $item->status_label,
                'description' => $item->description,
                'created_at' => $item->created_at?->toIso8601String(),
            ]),
            'created_at' => $transaction->created_at?->toIso8601String(),
            'updated_at' => $transaction->updated_at?->toIso8601String(),
        ];
    }

    public function summary(Transaction $transaction): array
    {
        return [
            'id' => $transaction->id,
            'code' => $transaction->code,
            'amount' => $transaction->amount,
            'amount_formatted' => $transaction->amount_formatted,
            'shipping_fee' => $transaction->shipping_fee,
            'total' => $transaction->total,
            'total_formatted' => $transaction->total_formatted,
            'status' => $transaction->status?->value,
            'status_label' => $transaction->status?->label(),
            'status_step' => $transaction->status?->step(),
            'product' => $transaction->product ? [
                'id' => $transaction->product->id,
                'name' => $transaction->product->name,
                'slug' => $transaction->product->slug,
                'price' => $transaction->product->price,
                'cover_image' => $transaction->product->cover_image,
            ] : null,
            'buyer_id' => $transaction->buyer_id,
            'seller_id' => $transaction->seller_id,
            'created_at' => $transaction->created_at?->toIso8601String(),
        ];
    }
}
