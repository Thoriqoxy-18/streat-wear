<?php

namespace App\Console\Commands;

use App\Enums\TransactionStatus;
use App\Models\Transaction;
use App\Notifications\ActivityNotification;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class NotifyUnpaidReminders extends Command
{
    protected $signature = 'notify:unpaid-reminders';

    protected $description = 'Kirim reminder pembayaran untuk transaksi belum dibayar lebih dari 24 jam';

    public function handle(): int
    {
        $cutoff = now()->subHours(24);

        $transactions = Transaction::query()
            ->where('status', TransactionStatus::AwaitingPayment)
            ->whereNull('reminder_sent_at')
            ->where('created_at', '<=', $cutoff)
            ->with('buyer')
            ->get();

        $count = 0;

        foreach ($transactions as $tx) {
            if ($tx->buyer) {
                $tx->buyer->notify(new ActivityNotification(
                    'Reminder pembayaran',
                    'Transaksi '.$tx->code.' belum dibayar. Buruan bayar biar nggak kedaluwarsa.',
                    'transaction',
                    $tx->id,
                ));
            }

            $this->whatsappReminder($tx);
            $tx->update(['reminder_sent_at' => now()]);
            $count++;
        }

        $this->info("Reminder terkirim untuk $count transaksi.");

        return self::SUCCESS;
    }

    protected function whatsappReminder(Transaction $tx): void
    {
        $url = config('services.whatsapp.reminder_url');

        if (! $url || ! $tx->buyer || ! $tx->buyer->phone) {
            return;
        }

        try {
            Http::timeout(5)->post($url, [
                'phone' => $tx->buyer->phone,
                'message' => 'Halo '.$tx->buyer->name.', transaksi '.$tx->code.' belum dibayar. Bayar sebelum 24 jam ya!',
            ]);
        } catch (\Throwable $e) {
            Log::warning('WhatsApp reminder gagal: '.$e->getMessage());
        }
    }
}
