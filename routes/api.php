<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\ChatController;
use App\Http\Controllers\Api\DisputeController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\OfferController;
use App\Http\Controllers\Api\PaymentController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\ReviewController;
use App\Http\Controllers\Api\TransactionController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes — LAPAK Marketplace
|--------------------------------------------------------------------------
| Semua response menggunakan format konsisten:
| { success: bool, message: string, data: mixed, meta?: pagination }
|
| Autentikasi: Bearer token dari Sanctum.
| Header auth: Authorization: Bearer {token}
|
| Middleware khusus:
|  - verified.api : blokir aksi sensitif sebelum email diverifikasi
|  - role:admin   : khusus admin
|  - throttle:N,M : rate limiting di endpoint sensitif
*/

Route::get('/health', fn () => response()->json(['success' => true, 'message' => 'CULTURE API is running']));

/* ------------------------------------------------------------------ */
/* Public */
/* ------------------------------------------------------------------ */

Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

Route::get('/categories', [CategoryController::class, 'index']);

Route::get('/products', [ProductController::class, 'index']);
Route::get('/products/{product}', [ProductController::class, 'show']);
Route::get('/products/{product}/reviews', [ReviewController::class, 'productReviews']);
Route::get('/seller/{seller}/products', [ProductController::class, 'sellerProducts']);
Route::get('/users/{user}/reviews', [ReviewController::class, 'userReviews']);

// Webhook Midtrans (tanpa auth — dilindungi validasi signature)
Route::post('/payments/midtrans/notification', [PaymentController::class, 'notification']);

/* ------------------------------------------------------------------ */
/* Authenticated */
/* ------------------------------------------------------------------ */

Route::middleware('auth:sanctum')->group(function () {

    // Profil & auth
    Route::get('/user', [AuthController::class, 'me']);
    Route::put('/user', [AuthController::class, 'updateProfile']);
    Route::post('/logout', [AuthController::class, 'logout']);

    // Kirim ulang link verifikasi email
    Route::post('/email/verification-notification', [AuthController::class, 'resendVerification'])
        ->middleware('throttle:3,1');

    // Produk (seller) — wajib email terverifikasi, dibatasi rate upload
    Route::post('/products', [ProductController::class, 'store'])
        ->middleware(['verified.api', 'throttle:5,10']);
    Route::put('/products/{product}', [ProductController::class, 'update'])
        ->middleware('verified.api');
    Route::post('/products/{product}/images', [ProductController::class, 'uploadImage'])
        ->middleware(['verified.api', 'throttle:5,10']);
    Route::delete('/products/{product}', [ProductController::class, 'destroy'])
        ->middleware('verified.api');
    Route::get('/my/products', [ProductController::class, 'myProducts']);

    // Nego harga — wajib email terverifikasi, dibatasi rate (anti spam tawar)
    Route::post('/products/{product}/offers', [OfferController::class, 'store'])
        ->middleware(['verified.api', 'throttle:5,1']);
    Route::post('/products/{product}/buy', [OfferController::class, 'buy'])
        ->middleware(['verified.api', 'throttle:5,1']);
    Route::get('/offers', [OfferController::class, 'index']);
    Route::get('/offers/{offer}', [OfferController::class, 'show']);
    Route::post('/offers/{offer}/counter', [OfferController::class, 'counter']);
    Route::post('/offers/{offer}/accept', [OfferController::class, 'accept']);
    Route::post('/offers/{offer}/reject', [OfferController::class, 'reject']);
    Route::post('/offers/{offer}/cancel', [OfferController::class, 'cancel']);

    // Transaksi escrow — checkout wajib email terverifikasi
    Route::post('/transactions', [TransactionController::class, 'store'])
        ->middleware(['verified.api', 'throttle:10,1']);
    Route::post('/transactions/{transaction}/snap', [TransactionController::class, 'snap']);
    Route::get('/transactions', [TransactionController::class, 'index']);
    Route::get('/transactions/{transaction}', [TransactionController::class, 'show']);
    Route::post('/transactions/{transaction}/payment-proof', [TransactionController::class, 'uploadPaymentProof']);
    Route::post('/transactions/{transaction}/ship', [TransactionController::class, 'ship']);
    Route::post('/transactions/{transaction}/confirm-receipt', [TransactionController::class, 'confirmReceipt']);
    Route::post('/transactions/{transaction}/cancel', [TransactionController::class, 'cancel']);
    Route::get('/transactions/{transaction}/timeline', [TransactionController::class, 'timeline']);

    // Dispute — buyer mengajukan sengketa (barang dikirim)
    Route::post('/transactions/{transaction}/dispute', [DisputeController::class, 'store'])
        ->middleware(['verified.api', 'throttle:3,10']);

    // Review & rating
    Route::post('/transactions/{transaction}/review', [ReviewController::class, 'store']);
    Route::get('/reviews/mine', [ReviewController::class, 'mine']);

    // Notifikasi (mis. status verifikasi listing)
    Route::get('/notifications', [NotificationController::class, 'index']);
    Route::get('/notifications/unread-count', [NotificationController::class, 'unreadCount']);
    Route::post('/notifications/read-all', [NotificationController::class, 'readAll']);
    Route::post('/notifications/{notification}/read', [NotificationController::class, 'read']);

    // Chat — kirim pesan dibatasi rate
    Route::get('/chat/conversations', [ChatController::class, 'conversations']);
    Route::get('/chat/messages', [ChatController::class, 'messages']);
    Route::post('/chat/messages', [ChatController::class, 'send'])
        ->middleware(['verified.api', 'throttle:30,1']);

    // Admin: verifikasi produk
    Route::get('/admin/products/pending', [ProductController::class, 'pending'])
        ->middleware('role:admin');
    Route::post('/products/{product}/verify', [ProductController::class, 'verify'])
        ->middleware('role:admin');

    // Admin: dispute
    Route::get('/admin/disputes', [DisputeController::class, 'index'])
        ->middleware('role:admin');
    Route::get('/admin/disputes/{transaction}', [DisputeController::class, 'show'])
        ->middleware('role:admin');
    Route::post('/admin/disputes/{transaction}/decide', [DisputeController::class, 'decide'])
        ->middleware('role:admin');
});

// Fallback 404 JSON untuk route API yang tidak dikenal
Route::fallback(function () {
    return response()->json(['success' => false, 'message' => 'Endpoint tidak ditemukan.'], 404);
});
