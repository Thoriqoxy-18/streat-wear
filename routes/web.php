<?php

use App\Models\User;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes — LAPAK Marketplace
|--------------------------------------------------------------------------
| Desain SPA (hash-router) dimuat dari resources/views/lapak-marketplace.blade.php
| dan berbicara dengan REST API di routes/api.php.
*/

Route::get('/', fn () => view('lapak-marketplace'));

/*
| Email verification link (signed) — diakses dari link yang dikirim di email.
| Setelah berhasil, redirect ke halaman depan SPA.
*/
Route::get('/email/verify/{id}/{hash}', function ($id, $hash) {
    $user = User::findOrFail($id);

    if (! hash_equals((string) $hash, sha1($user->getEmailForVerification()))) {
        abort(403);
    }

    if (! $user->hasVerifiedEmail()) {
        $user->markEmailAsVerified();
    }

    return redirect('/?verified=1');
})->middleware(['signed'])->name('verification.verify');
