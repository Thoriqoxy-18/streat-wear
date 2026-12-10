<?php

namespace App\Services;

use App\Models\Transaction;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class MidtransService
{
    public function isProduction(): bool
    {
        return (bool) config('services.midtrans.is_production', false);
    }

    public function snapBaseUrl(): string
    {
        return $this->isProduction()
            ? 'https://app.midtrans.com/snap/v1/transactions'
            : 'https://app.sandbox.midtrans.com/snap/v1/transactions';
    }

    public function serverKey(): ?string
    {
        return config('services.midtrans.server_key') ?: null;
    }

    public function clientKey(): ?string
    {
        return config('services.midtrans.client_key') ?: null;
    }

    /**
     * Buat Snap token untuk satu transaksi (VA & QRIS, plus kartu untuk sandbox).
     */
    public function createSnapToken(Transaction $transaction): array
    {
        $serverKey = $this->serverKey();

        if (! $serverKey) {
            throw new \RuntimeException('MIDTRANS_SERVER_KEY belum dikonfigurasi. Cek .env.');
        }

        $response = Http::withBasicAuth($serverKey, '')
            ->acceptJson()
            ->post($this->snapBaseUrl(), [
                'transaction_details' => [
                    'order_id' => $transaction->code,
                    'gross_amount' => (int) $transaction->total,
                ],
                'item_details' => [[
                    'id' => (string) $transaction->product_id,
                    'price' => (int) $transaction->total,
                    'quantity' => 1,
                    'name' => Str::limit($transaction->product?->name ?? 'Produk', 30),
                ]],
                'customer_details' => [
                    'first_name' => $transaction->buyer?->name,
                    'email' => $transaction->buyer?->email,
                ],
                'enabled_payments' => ['bank_transfer', 'qris', 'credit_card'],
                'credit_card' => ['secure' => true],
            ]);

        if (! $response->successful()) {
            throw new \RuntimeException('Midtrans Snap error: '.$response->body());
        }

        return $response->json();
    }

    /**
     * Validasi signature_key notifikasi Midtrans:
     * sha512(order_id + status_code + gross_amount + ServerKey).
     */
    public function verifySignature(array $data): bool
    {
        $signatureKey = $data['signature_key'] ?? '';
        $expected = hash(
            'sha512',
            ($data['order_id'] ?? '').($data['status_code'] ?? '').($data['gross_amount'] ?? '').$this->serverKey(),
        );

        return hash_equals($expected, $signatureKey);
    }
}
