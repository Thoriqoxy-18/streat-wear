<?php

namespace App\Http\Controllers\Api;

use App\Enums\ProductStatus;
use App\Enums\TransactionStatus;
use App\Http\Requests\Transaction\DecideDisputeRequest;
use App\Http\Requests\Transaction\SubmitDisputeRequest;
use App\Models\ChatMessage;
use App\Models\Transaction;
use App\Notifications\DisputeNotification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DisputeController extends BaseApiController
{
    public const REASON_LABELS = [
        'not_as_described' => 'Barang tidak sesuai deskripsi',
        'damaged' => 'Barang rusak',
        'not_received' => 'Barang tidak sampai',
        'other' => 'Lainnya',
    ];

    /**
     * POST /api/transactions/{transaction}/dispute — buyer mengajukan dispute.
     */
    public function store(SubmitDisputeRequest $request, Transaction $transaction): JsonResponse
    {
        $this->authorize('dispute', $transaction);

        if ($transaction->status !== TransactionStatus::Shipped) {
            return $this->error('Dispute hanya bisa diajukan saat barang dalam perjalanan/dikirim', 422);
        }

        $data = $request->validated();
        $reasonDetail = $data['reason'] ?? null;

        $paths = [];
        if ($request->hasFile('evidence')) {
            foreach ($request->file('evidence') as $file) {
                $paths[] = $file->store('disputes/'.$transaction->code, 'public');
            }
        }

        $transaction->update([
            'status' => TransactionStatus::Disputed,
            'dispute_reason_code' => $data['reason_code'],
            'dispute_reason' => $reasonDetail,
            'dispute_evidence' => $paths,
            'dispute_decision' => null,
            'dispute_decided_at' => null,
        ]);

        $transaction->addTimeline(
            TransactionStatus::Disputed->value,
            'Dispute diajukan pembeli: '.self::REASON_LABELS[$data['reason_code']].($reasonDetail ? ' — '.$reasonDetail : '').'. Dana tetap ditahan escrow.',
            $request->user()->id,
        );

        if ($transaction->buyer) {
            $transaction->buyer->notify(new DisputeNotification($transaction, 'dispute_opened', 'Dispute untuk '.$transaction->code.' sudah diajukan. Dana ditahan sampai ada keputusan admin.'));
        }
        if ($transaction->seller) {
            $transaction->seller->notify(new DisputeNotification($transaction, 'dispute_opened', 'Ada dispute untuk transaksi '.$transaction->code.'. Pembeli mengajukan sengketa.'));
        }

        return $this->ok(
            (new TransactionController)->payload($transaction->fresh(['product', 'buyer', 'seller', 'offer', 'timeline'])),
            'Dispute diajukan — dana tetap ditahan escrow'
        );
    }

    /**
     * GET /api/admin/disputes — daftar dispute aktif (admin).
     */
    public function index(Request $request): JsonResponse
    {
        $transactions = Transaction::query()
            ->where('status', TransactionStatus::Disputed)
            ->with(['product:id,name,slug,images', 'buyer:id,name,avatar', 'seller:id,name,avatar'])
            ->orderByDesc('updated_at')
            ->paginate($request->integer('per_page', 15));

        $mapped = $transactions->getCollection()->map(fn (Transaction $t) => [
            'id' => $t->id,
            'code' => $t->code,
            'amount' => $t->amount,
            'amount_formatted' => $t->amount_formatted,
            'total' => $t->total,
            'total_formatted' => $t->total_formatted,
            'status' => $t->status?->value,
            'status_label' => $t->status?->label(),
            'product' => $t->product ? [
                'id' => $t->product->id,
                'name' => $t->product->name,
                'cover_image' => $t->product->cover_image,
            ] : null,
            'buyer' => $t->buyer ? [
                'id' => $t->buyer->id,
                'name' => $t->buyer->name,
                'avatar' => $t->buyer->avatar ? url('storage/'.$t->buyer->avatar) : null,
            ] : null,
            'seller' => $t->seller ? [
                'id' => $t->seller->id,
                'name' => $t->seller->name,
                'avatar' => $t->seller->avatar ? url('storage/'.$t->seller->avatar) : null,
            ] : null,
            'dispute_reason_code' => $t->dispute_reason_code,
            'dispute_reason_label' => $t->dispute_reason_label,
            'dispute_reason' => $t->dispute_reason,
            'dispute_evidence' => $t->dispute_evidence_urls,
            'dispute_decision' => $t->dispute_decision,
            'updated_at' => $t->updated_at?->toIso8601String(),
        ]);

        return $this->paginated($transactions->setCollection($mapped), 'Daftar dispute aktif');
    }

    /**
     * GET /api/admin/disputes/{transaction} — detail dispute + riwayat chat (admin).
     */
    public function show(Transaction $transaction): JsonResponse
    {
        $transaction->load(['product', 'buyer', 'seller', 'offer', 'timeline.actor']);

        if ($transaction->status !== TransactionStatus::Disputed) {
            return $this->error('Transaksi tidak dalam sengketa', 422);
        }

        $payload = (new TransactionController)->payload($transaction);
        $payload['chat_history'] = $this->chatHistory($transaction);

        return $this->ok($payload, 'Detail dispute');
    }

    /**
     * POST /api/admin/disputes/{transaction}/decide — keputusan admin.
     * refund  → batal + dana dikembalikan ke pembeli.
     * continue→ kembali ke status normal (dikirim), dana ikut alur pencairan biasa.
     */
    public function decide(DecideDisputeRequest $request, Transaction $transaction): JsonResponse
    {
        $this->authorize('resolve', $transaction);

        if ($transaction->status !== TransactionStatus::Disputed) {
            return $this->error('Transaksi tidak dalam sengketa', 422);
        }

        $data = $request->validated();
        $notes = $data['notes'] ?? null;

        if ($data['decision'] === 'refund') {
            $transaction->update([
                'status' => TransactionStatus::Cancelled,
                'cancelled_reason' => 'Refund atas dispute ('.(self::REASON_LABELS[$transaction->dispute_reason_code] ?? 'dispute').').'.($notes ? ' '.$notes : ''),
                'dispute_decision' => 'refund',
                'dispute_decided_by' => $request->user()->id,
                'dispute_decided_at' => now(),
            ]);
            $transaction->product()->update(['status' => ProductStatus::Approved]);
            $transaction->addTimeline(
                TransactionStatus::Cancelled->value,
                'Keputusan admin: refund ke pembeli. Dana escrow dikembalikan.',
                $request->user()->id,
            );
            $message = 'Transaksi dibatalkan — dana di-refund ke pembeli';
        } else {
            $transaction->update([
                'status' => TransactionStatus::Shipped,
                'dispute_decision' => 'continue',
                'dispute_decided_by' => $request->user()->id,
                'dispute_decided_at' => now(),
            ]);
            $transaction->addTimeline(
                TransactionStatus::Shipped->value,
                'Keputusan admin: lanjut ke penjual. Dana mengikuti alur pencairan normal.',
                $request->user()->id,
            );
            $message = 'Dispute ditolak — transaksi lanjut normal';
        }

        $buyerMsg = $data['decision'] === 'refund'
            ? 'Keputusan dispute '.$transaction->code.': dana dikembalikan ke kamu.'
            : 'Keputusan dispute '.$transaction->code.': sengketa ditolak, transaksi lanjut normal.';
        $sellerMsg = $data['decision'] === 'refund'
            ? 'Keputusan dispute '.$transaction->code.': dana di-refund ke pembeli.'
            : 'Keputusan dispute '.$transaction->code.': sengketa ditolak, dana mengikuti alur normal.';

        if ($transaction->buyer) {
            $transaction->buyer->notify(new DisputeNotification($transaction, 'dispute_'.$data['decision'], $buyerMsg));
        }
        if ($transaction->seller) {
            $transaction->seller->notify(new DisputeNotification($transaction, 'dispute_'.$data['decision'], $sellerMsg));
        }

        return $this->ok(
            (new TransactionController)->payload($transaction->fresh(['product', 'buyer', 'seller', 'offer', 'timeline'])),
            $message
        );
    }

    protected function chatHistory(Transaction $transaction): array
    {
        $messages = ChatMessage::query()
            ->with(['sender:id,name,avatar'])
            ->where(function ($q) use ($transaction) {
                $q->where(fn ($i) => $i->where('sender_id', $transaction->buyer_id)->where('receiver_id', $transaction->seller_id))
                    ->orWhere(fn ($i) => $i->where('sender_id', $transaction->seller_id)->where('receiver_id', $transaction->buyer_id));
            })
            ->orderByDesc('created_at')
            ->limit(30)
            ->get()
            ->reverse()
            ->values();

        return $messages->map(fn ($m) => [
            'id' => $m->id,
            'sender' => $m->sender ? ['id' => $m->sender->id, 'name' => $m->sender->name] : null,
            'message' => $m->message,
            'created_at' => $m->created_at?->toIso8601String(),
        ])->all();
    }
}
