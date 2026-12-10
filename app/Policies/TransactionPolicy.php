<?php

namespace App\Policies;

use App\Enums\TransactionStatus;
use App\Models\Transaction;
use App\Models\User;

class TransactionPolicy
{
    public function view(User $user, Transaction $transaction): bool
    {
        return $transaction->isParticipant($user);
    }

    public function pay(User $user, Transaction $transaction): bool
    {
        return $transaction->buyer_id === $user->id
            && $transaction->status === TransactionStatus::AwaitingPayment;
    }

    public function ship(User $user, Transaction $transaction): bool
    {
        return $transaction->seller_id === $user->id
            && $transaction->status === TransactionStatus::EscrowHeld;
    }

    public function confirmReceipt(User $user, Transaction $transaction): bool
    {
        return $transaction->buyer_id === $user->id
            && $transaction->status === TransactionStatus::Shipped;
    }

    public function dispute(User $user, Transaction $transaction): bool
    {
        return $transaction->buyer_id === $user->id
            && $transaction->status === TransactionStatus::Shipped;
    }

    public function resolve(User $user, Transaction $transaction): bool
    {
        return $user->isAdmin();
    }

    public function cancel(User $user, Transaction $transaction): bool
    {
        if (! $transaction->isParticipant($user)) {
            return false;
        }

        return ! in_array($transaction->status, [TransactionStatus::Completed, TransactionStatus::Cancelled], true);
    }
}
