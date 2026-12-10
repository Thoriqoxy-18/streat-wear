# Deploy Backend Laravel ke Railway

Panduan deploy step-by-step untuk backend Laravel (CULTURE.) ke [Railway](https://railway.app).
Frontend aplikasi ini adalah Blade SPA (vanilla JS) yang disajikan langsung oleh Laravel, jadi **satu deploy** sudah mencakup frontend & API.

> Stack aktual: **Laravel 13 / PHP 8.3 / MySQL / Blade SPA + REST API (Sanctum) / Midtrans Snap**.

---

## 1. Prasyarat

- Repository project sudah di-push ke GitHub/GitLab/Bitbucket.
- Akun [Railway](https://railway.app) (bisa login pakai GitHub).
- Sudah punya **Midtrans sandbox key** (Server Key + Client Key).

## 2. Siapkan project untuk production

Jalankan di lokal (sekali saja):

```bash
# Optimasi autoload & hapus dependensi dev
composer install --no-dev --optimize-autoloader

# Siapkan env production
cp .env.example .env
php artisan key:generate
```

Commit perubahan (pastikan `.env` TIDAK ikut di-commit — sudah di `.gitignore`).

## 3. Deploy di Railway

1. **New Project → Deploy from GitHub** → pilih repo ini.
2. Railway akan auto-detect (Nixpacks) sebagai PHP/Laravel. Build otomatis menjalankan `composer install`.
3. Tambahkan **MySQL**:
   - **New → Database → MySQL**.
   - Salin **connection URL** dari tab Variables MySQL (berformat `mysql://user:pass@host:port/dbname`).

## 4. Environment variables

Buka tab **Variables** service Laravel, set:

| Variable | Nilai |
|---|---|
| `APP_KEY` | hasil `php artisan key:generate --show` (tetap, jangan ganti) |
| `APP_ENV` | `production` |
| `APP_DEBUG` | `false` |
| `APP_URL` | URL public Railway kamu (mis. `https://<app>.up.railway.app`) |
| `DB_HOST` | host dari URL MySQL (tanpa port) |
| `DB_PORT` | `3306` |
| `DB_DATABASE` | nama db dari URL MySQL |
| `DB_USERNAME` | user dari URL MySQL |
| `DB_PASSWORD` | password dari URL MySQL |
| `FILESYSTEM_DISK` | `local` (untuk pakai volume, langkah 5) |
| `MIDTRANS_SERVER_KEY` | `SB-Mid-server-...` |
| `MIDTRANS_CLIENT_KEY` | `SB-Mid-client-...` |
| `MIDTRANS_IS_PRODUCTION` | `false` (sandbox) |
| `MAIL_MAILER` | `smtp` |
| `MAIL_HOST` / `MAIL_PORT` / `MAIL_USERNAME` / `MAIL_PASSWORD` | SMTP kamu (verifikasi email) |
| `MAIL_FROM_ADDRESS` | `no-reply@culture.id` |

> Kalau pakai S3/R2, tambahkan `AWS_ACCESS_KEY_ID`, `AWS_SECRET_ACCESS_KEY`, `AWS_DEFAULT_REGION`, `AWS_BUCKET`, `AWS_ENDPOINT` dan set `FILESYSTEM_DISK=s3` (lihat catatan 5b).

## 5. Storage untuk upload gambar

Filesystem Railway bersifat **ephemeral** (hilang saat deploy ulang/restart). Dua opsi:

### 5a. Railway Volume (paling sederhana, tanpa ubah kode)
1. **Settings service → Volumes → New Volume** → mount ke path: `storage/app/public`.
2. **Start Command** di service:
   ```bash
   php artisan storage:link && php artisan migrate --force && php artisan serve --host=0.0.0.0 --port=$PORT
   ```
   > `storage:link` membuat symlink `public/storage → storage/app/public` (volume), jadi URL `http://host/storage/...` bekerja. Untuk satu instance ini cukup; pakai instance tunggal (replicas=1).

### 5b. S3 / Cloudflare R2 (skalabel)
- Set `FILESYSTEM_DISK=s3` + `AWS_*`.
- Catatan: kode saat ini membangun URL gambar lewat `url('storage/...')`. Untuk S3, URL yang benar `Storage::url($path)`. Sesuaikan helper di accessor (`Product`, `Transaction`, `User`) sebelum memakai opsi ini.

## 6. Migrasi & seeder di production

- Migrasi otomatis di **Start Command** (`php artisan migrate --force`).
- **Seeder dijalankan SEKALI saja** (jangan di start command, karena `ProductSeeder` memakai `Product::create` dan akan duplikat jika dijalankan ulang). Setelah deploy pertama:
  ```bash
  php artisan db:seed --force
  ```
  (Jalankan via Railway **Shell** atau lewat command service.)

## 7. Verifikasi

- Buka `APP_URL` → beranda tampil.
- `GET /api/health` → `CULTURE API is running`.
- Login akun seed (mis. `buyer@lapak.id` / `password`) → profil & katalog muncul.
- Upload produk → cek di panel admin → approve → tayang.
- Bayar dengan Midtrans sandbox → status escrow berubah.

## 8. Catatan production

- `php artisan serve` di Railway hanya untuk demo/portfolio. Untuk produksi sungguhan gunakan PHP-FPM + Nginx (atau Laravel Octane) dengan `Procfile`/Dockerfile.
- Set `QUEUE_CONNECTION=database` + jalankan worker jika memakai antrean (notifikasi email dsb.) — untuk skala kecil bisa tetap `sync`/`log`.
- `APP_DEBUG=false` dan pastikan `APP_KEY` sama di semua deploy.
- Verifikasi email butuh SMTP sungguhan (Mailtrap untuk tes, lalu pindah ke provider email production).