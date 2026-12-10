<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureEmailVerifiedForApi
{
    /**
     * Memastikan user sudah verifikasi email sebelum aksi sensitif
     * (upload produk, checkout/nego, kirim chat).
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user instanceof MustVerifyEmail && ! $user->hasVerifiedEmail()) {
            return response()->json([
                'success' => false,
                'message' => 'Email belum diverifikasi. Cek inbox/spam atau kirim ulang link verifikasi.',
                'errors' => ['email' => ['Email belum diverifikasi.']],
            ], 403);
        }

        return $next($request);
    }
}
