<?php

namespace App\Http\Controllers\Api;

use App\Enums\UserRole;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Requests\Auth\UpdateProfileRequest;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends BaseApiController
{
    public function register(RegisterRequest $request): JsonResponse
    {
        $data = $request->validated();

        $roles = $data['roles'] ?? ['buyer'];
        $data['role'] = UserRole::from($roles[0] ?? 'buyer');
        $data['password'] = Hash::make($data['password']);
        unset($data['roles']);

        $user = User::create($data);
        $user->roles()->sync(Role::whereIn('slug', $roles)->pluck('id')->all());
        $user->sendEmailVerificationNotification();

        $token = $user->createToken('auth-token')->plainTextToken;

        return $this->created([
            'user' => $this->profilePayload($user->fresh('roles')),
            'token' => $token,
            'token_type' => 'Bearer',
        ], 'Registrasi berhasil. Verifikasi email kamu dulu untuk bisa upload produk / checkout.');
    }

    public function login(LoginRequest $request): JsonResponse
    {
        $data = $request->validated();

        $user = User::where('email', $data['email'])->first();

        if (! $user || ! Hash::check($data['password'], $user->password)) {
            return $this->error('Email atau password salah', 401);
        }

        $token = $user->createToken('auth-token')->plainTextToken;

        return $this->ok([
            'user' => $this->profilePayload($user->load('roles')),
            'token' => $token,
            'token_type' => 'Bearer',
        ], 'Login berhasil');
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return $this->ok(null, 'Logout berhasil');
    }

    public function me(Request $request): JsonResponse
    {
        return $this->ok($this->profilePayload($request->user()->load('roles')));
    }

    public function resendVerification(Request $request): JsonResponse
    {
        $user = $request->user();

        if ($user->hasVerifiedEmail()) {
            return $this->ok(null, 'Email sudah terverifikasi');
        }

        $user->sendEmailVerificationNotification();

        return $this->ok(null, 'Link verifikasi dikirim ulang. Cek inbox/spam.');
    }

    public function updateProfile(UpdateProfileRequest $request): JsonResponse
    {
        $user = $request->user();
        $data = $request->validated();

        if ($request->hasFile('avatar')) {
            $data['avatar'] = $request->file('avatar')->store('avatars', 'public');
        }

        $user->update($data);

        return $this->ok($this->profilePayload($user->fresh('roles')), 'Profil diperbarui');
    }

    protected function profilePayload(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'roles' => $user->rolesList(),
            'role' => $user->role?->value,
            'role_label' => $user->role?->label(),
            'email_verified_at' => $user->email_verified_at?->toIso8601String(),
            'is_email_verified' => $user->hasVerifiedEmail(),
            'avatar' => $user->avatar ? url('storage/'.$user->avatar) : null,
            'phone' => $user->phone,
            'bio' => $user->bio,
            'location' => $user->location,
            'verified_at' => $user->verified_at?->toIso8601String(),
            'is_verified_seller' => $user->isVerifiedSeller(),
            'rating' => $user->reviewsReceived()->avg('rating'),
            'review_count' => $user->reviewsReceived()->count(),
            'created_at' => $user->created_at?->toIso8601String(),
        ];
    }
}
