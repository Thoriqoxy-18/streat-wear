<?php

namespace App\Policies;

use App\Enums\OfferStatus;
use App\Models\Offer;
use App\Models\Product;
use App\Models\User;

class OfferPolicy
{
    public function create(User $user, Product $product): bool
    {
        // Buyer (atau admin) boleh menawar produk yang bukan miliknya
        return $product->seller_id !== $user->id && ($user->isSeller() || $user->role === \App\Enums\UserRole::Buyer || $user->isAdmin());
    }

    public function view(User $user, Offer $offer): bool
    {
        return $offer->buyer_id === $user->id || $offer->seller_id === $user->id || $user->isAdmin();
    }

    public function counter(User $user, Offer $offer): bool
    {
        return $offer->seller_id === $user->id && $offer->status === OfferStatus::Pending;
    }

    public function accept(User $user, Offer $offer): bool
    {
        if ($offer->status === OfferStatus::Pending && $offer->seller_id === $user->id) {
            return true; // seller menyetujui tawaran buyer
        }

        if ($offer->status === OfferStatus::Countered && $offer->buyer_id === $user->id) {
            return true; // buyer menyetujui counter seller
        }

        return $user->isAdmin();
    }

    public function reject(User $user, Offer $offer): bool
    {
        if ($offer->status === OfferStatus::Pending && $offer->seller_id === $user->id) {
            return true;
        }

        if ($offer->status === OfferStatus::Countered && $offer->buyer_id === $user->id) {
            return true;
        }

        return $user->isAdmin();
    }

    public function cancel(User $user, Offer $offer): bool
    {
        return $offer->buyer_id === $user->id && in_array($offer->status, [OfferStatus::Pending, OfferStatus::Countered], true);
    }
}