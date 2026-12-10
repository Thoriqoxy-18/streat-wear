<?php

namespace App\Http\Controllers\Api;

use App\Enums\ProductStatus;
use App\Enums\TransactionStatus;
use App\Models\Transaction;
use App\Services\MidtransService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PaymentController extends BaseApiController
{
    public function __construct(private MidtransService $midtrans) {}

    /**
     * POST /api/payments/midtrans/notification — webhook dari Midtrans.
     * Dilindungi validasi signature key (sha512).
     */
    public function notification(Request $request): JsonResponse
    {
        $data = $request->all();

        if (! $this->midtrans->verifySignature($data)) {
            return response()->json(['success' => false, 'message' => 'Invalid signature'], 403);
        }

        $transaction = Transaction::where('code', $data['order_id'] ?? '')->first();

        if (! $transaction) {
            // Balas 200 supaya Midtrans tidak terus mengirim ulang.
            return response()->json(['success' => false, 'message' => 'Transaksi tidak ditemukan']);
        }

        $status = $data['transaction_status'] ?? '';
        $paymentType = $data['payment_type'] ?? null;

        if (in_array($status, ['capture', 'settlement'], true)
            && $transaction->status === TransactionStatus::AwaitingPayment) {
            $transaction->update([
                'status' => TransactionStatus::EscrowHeld,
                'payment_method' => $paymentType,
            ]);
            $transaction->addTimeline(
                TransactionStatus::EscrowHeld->value,
                'Pembayaran '.($paymentType ?: 'Midtrans').' diterima. Dana ditahan (escrow) sampai barang diterima pembeli.',
                null,
            );
        } elseif (in_array($status, ['deny', 'cancel', 'failure', 'expire'], true)
            && $transaction->status === TransactionStatus::AwaitingPayment) {
            $reason = match ($status) {
                'expire' => 'Pembayaran kedaluwarsa.',
                'cancel' => 'Pembayaran dibatalkan.',
                'deny' => 'Pembayaran ditolak.',
                default => 'Pembayaran gagal.',
            };
            $transaction->update([
                'status' => TransactionStatus::Cancelled,
                'cancelled_reason' => $reason.' (Midtrans: '.$status.')',
            ]);
            $transaction->product()->update(['status' => ProductStatus::Approved]);
            $transaction->addTimeline(
                TransactionStatus::Cancelled->value,
                'Transaksi dibatalkan: '.$reason,
                null,
            );
        }

        return response()->json(['success' => true, 'message' => 'OK']);
    }
}
