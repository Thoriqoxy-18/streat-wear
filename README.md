# CULTURE. — Marketplace Preloved Streetwear Lokal

Marketplace preloved streetwear lokal dengan escrow di tiap transaksi, nego langsung di chat produk, verifikasi listing oleh admin, dan tema visual **"skena & kalcer"** (dark, rust accent, DIY zine / riso look).

> ⚠️ **Portfolio project** — project ini dibuat sebagai portofolio / studi kasus full-stack. Data, harga, foto produk, dan ulasan adalah contoh (dari sumber foto bebas lisensi). Bukan aplikasi produksi komersial.

## Tech Stack

| Lapisan | Teknologi |
|---|---|
| Backend & API | Laravel 13 (PHP 8.3), Laravel Sanctum |
| Database | MySQL (SQLite opsional untuk dev ringan) |
| Frontend | Blade SPA (vanilla JS, hash-router) — bukan React |
| Payment | Midtrans Snap (sandbox; VA & QRIS) |
| Auth | Register/Login, verifikasi email, multi-role (buyer/seller/admin) |
| Notifikasi | Database notifications + badge real-time (polling) |

## Fitur Utama

- **Autentikasi** — register, login (Sanctum Bearer token), verifikasi email (link), blokir aksi sensitif sebelum verifikasi, token invalid otomatis dianggap belum login.
- **Role-based** — 3 role (buyer/seller/admin), user bisa punya banyak role; policy per resource (produk/offer/transaksi) + Form Request + throttle di endpoint sensitif.
- **Katalog & produk** — filter/sort/search, detail dengan galeri, upload produk (pending verifikasi).
- **Panel admin** — verifikasi listing (approve/reject + alasan), kelola dispute.
- **Nego & chat** — tawar/counter/terima/tolak, chat per produk, optimistic UI + polling real-time.
- **Escrow** — transaksi bertahap (menunggu bayar → dana ditahan → dikirim → selesai), timeline, pembayaran Midtrans Snap, dispute (refund / lanjut).
- **Notifikasi** — event otomatis (tawar, transaksi, verifikasi, dispute) + badge unread + list + mark read.
- **Polish UX** — responsive mobile-first (drawer filter & info chat, sticky aksi, skeleton loader, empty state, konfirmasi aksi, validasi form).

## Cara Install & Jalankan Lokal

### Kebutuhan
- PHP **8.3+**, Composer 2
- MySQL (mis. via [Laragon](https://laragon.org)) — atau pakai SQLite biar nol konfigurasi
- Node.js (hanya untuk tooling Vite default; frontend sebenarnya inline di Blade, tidak wajib di-build)

### Langkah
```bash
# 1. Install dependensi
composer install

# 2. Env
cp .env.example .env
php artisan key:generate

# 3. Database — pilih salah satu:
#    a) MySQL: isi DB_* di .env (DB_CONNECTION=mysql, host/db/user/pass), buat database `culture`
#    b) SQLite: set DB_CONNECTION=sqlite (buat file database/database.sqlite)

# 4. Migrate + seed
php artisan migrate --seed

# 5. Storage symlink (buat gambar upload bisa tampil)
php artisan storage:link

# 6. Jalankan
php artisan serve
```

Buka `http://localhost:8000`.

### Akun demo (password: `password`)
| Email | Role |
|---|---|
| `admin@lapak.id` | admin / buyer / seller |
| `seller@lapak.id` | seller / buyer |
| `dimas@example.com` | seller / buyer |
| `buyer@lapak.id` | buyer |

> **Verifikasi email lokal**: `MAIL_MAILER=log` → link verifikasi ditulis ke `storage/logs/laravel.log`. Ambil URL `/email/verify/...` dari sana lalu buka di browser.

### Payment (opsional untuk tes)
Isi `.env` dengan Midtrans **sandbox** key, lalu pakai kartu uji `4811 1111 1111 1114` (CVV 123, exp 01/25) atau VA/QRIS simulasi.

## Struktur Folder Penting

```
app/
  Console/Commands/        # notify:unpaid-reminders
  Enums/                   # UserRole, ProductStatus, ProductCondition, OfferStatus, TransactionStatus
  Http/Controllers/Api/    # Auth, Product, Offer, Transaction, Dispute, Chat, Review, Notification, Payment, Category
  Http/Middleware/         # EnsureRole, EnsureEmailVerifiedForApi
  Http/Requests/           # Form Request (validasi semua endpoint)
  Models/                  # User, Role, Product, Offer, Transaction, TransactionTimeline, Review, ChatMessage, Category
  Notifications/           # Activity, ProductStatus, Dispute
  Policies/                # Product, Offer, Transaction, Review
  Services/                # MidtransService
config/                    # services.php (midtrans, whatsapp), dll
database/
  migrations/              # schema (users/roles, categories, products, offers, transactions, disputes, reviews, chat, notifications)
  seeders/                 # Role, Category, User, Product, Offer (+ aset foto demo di seeders/assets/)
docs/                      # TESTING-CHECKLIST.md, DEPLOY-RAILWAY.md
resources/views/
  lapak-marketplace.blade.php   # frontend SPA (CSS + vanilla JS inline, tema skena & kalcer)
routes/
  web.php                  # halaman SPA + verifikasi email
  api.php                  # REST API
```

## Testing & Deploy

- **Manual testing checklist**: `docs/TESTING-CHECKLIST.md`
- **Deploy Railway**: `docs/DEPLOY-RAILWAY.md`

## Catatan Portofolio

Project ini adalah portofolio yang menunjukkan: arsitektur API Laravel, keamanan (auth/role/policy/throttle/validasi), integrasi payment gateway, alur escrow + dispute, notifikasi, dan polish frontend responsive — tanpa framework JS tambahan (frontend murni Blade + vanilla JS). Semua nama produk/foto/ulasan bersifat contoh.