<?php

namespace Database\Seeders;

use App\Enums\OfferStatus;
use App\Enums\TransactionStatus;
use App\Models\ChatMessage;
use App\Models\Offer;
use App\Models\Product;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Database\Seeder;

class OfferSeeder extends Seeder
{
    public function run(): void
    {
        $sinta = User::where('email', 'buyer@lapak.id')->first();
        $fajar = User::where('email', 'fajar@example.com')->first();
        $raka = User::where('email', 'seller@lapak.id')->first();
        $dimas = User::where('email', 'dimas@example.com')->first();

        $dunk = Product::where('name', 'like', '%Dunk Low%')->first();
        $af1 = Product::where('name', 'like', '%Air Force 1%')->first();
        $samba = Product::where('name', 'like', '%Samba OG%')->first();
        $hoodie = Product::where('name', 'like', '%Carhartt WIP Loose Fit%')->first();

        // Buyer menawar Dunk Low (menunggu respons seller)
        Offer::firstOrCreate(
            ['product_id' => $dunk->id, 'buyer_id' => $sinta->id],
            [
                'seller_id' => $raka->id,
                'offered_price' => 1_500_000,
                'status' => OfferStatus::Pending,
                'message' => 'Kak, boleh 1.5jt? Sekalian ongkir ya.',
            ],
        );

        // Seller sudah meng-counter AF1 (menunggu buyer menerima)
        $af1Offer = Offer::firstOrCreate(
            ['product_id' => $af1->id, 'buyer_id' => $fajar->id],
            [
                'seller_id' => $raka->id,
                'offered_price' => 800_000,
                'counter_price' => 900_000,
                'status' => OfferStatus::Countered,
                'message' => 'Bang, bisa 850rb? Saya include ongkir.',
            ],
        );

        // Samba disepakati (buyer terima harga pas) -> dibuat transaksi di TransactionSeeder
        Offer::firstOrCreate(
            ['product_id' => $samba->id, 'buyer_id' => $sinta->id],
            [
                'seller_id' => $raka->id,
                'offered_price' => 1_300_000,
                'status' => OfferStatus::Accepted,
                'message' => 'Oke ambil harga pas.',
            ],
        );

        // Carhartt hoodie ditolak
        Offer::firstOrCreate(
            ['product_id' => $hoodie->id, 'buyer_id' => $fajar->id],
            [
                'seller_id' => $dimas->id,
                'offered_price' => 900_000,
                'status' => OfferStatus::Rejected,
                'message' => '900rb, boleh?',
            ],
        );

        $accepted = Offer::where('status', OfferStatus::Accepted)->first();

        if ($accepted) {
            Transaction::firstOrCreate(
                ['offer_id' => $accepted->id],
                [
                    'code' => 'CULTURE-SAMBA001',
                    'product_id' => $accepted->product_id,
                    'buyer_id' => $accepted->buyer_id,
                    'seller_id' => $accepted->seller_id,
                    'amount' => $accepted->effective_price,
                    'shipping_fee' => 25_000,
                    'status' => TransactionStatus::AwaitingPayment,
                ],
            );
        }

        // Contoh percakapan demo di listing Dunk Low (Sinta ↔ Raka)
        ChatMessage::firstOrCreate(
            ['sender_id' => $sinta->id, 'receiver_id' => $raka->id, 'product_id' => $dunk->id, 'message' => 'Halo kak, ini masih ready ya?'],
            ['is_read' => false],
        );
        ChatMessage::firstOrCreate(
            ['sender_id' => $raka->id, 'receiver_id' => $sinta->id, 'product_id' => $dunk->id, 'message' => 'Ready kak, bisa dikirim hari ini kalau deal.'],
            ['is_read' => false],
        );
    }
}
