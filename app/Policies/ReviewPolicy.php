<?php

namespace App\Policies;

use App\Models\Transaction;
use App\Models\User;

class ReviewPolicy
{
    public function create(User $user, Transaction $transaction): bool
    {
        return $transaction->isParticipant($user);
    }
}