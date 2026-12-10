# CULTURE. — Manual Testing Checklist (End-to-End)

Marketplace preloved streetwear lokal. Dokumen ini berisi langkah uji manual untuk semua flow utama.
Centang setiap item setelah hasil sesuai kolom **Ekspektasi**.

---

## 0. Persiapan

1. Setup lokal selesai (lihat `README.md`), server jalan: `php artisan serve` (atau Laragon).
2. Buka `http://localhost:8000` di browser.
3. Pastikan MySQL aktif (atau SQLite sesuai `.env`), dan `php artisan migrate --seed` sudah jalan.

### Akun demo (password: `password`)
| Email | Role | Keterangan |
|---|---|---|
| `admin@lapak.id` | admin, buyer, seller | Verifikasi produk, kelola dispute |
| `seller@lapak.id` | seller, buyer | Punya produk & percakapan |
| `dimas@example.com` | seller, buyer | Punya produk |
| `buyer@lapak.id` | buyer | Punya percakapan |

> Email verifikasi: di lokal `MAIL_MAILER=log`, link verifikasi ada di `storage/logs/laravel.log`.

---

## A. Autentikasi

- [ ] **A1. Register**: buka halaman, klik "Masuk" → tab **Daftar** → isi nama/email/password → submit → toast sukses + muncul modal "Cek email".
- [ ] **A2. Verifikasi email**: ambil link dari `storage/logs/laravel.log` → buka → redirect ke `/?verified=1`; profil (login ulang) menunjukkan email terverifikasi.
- [ ] **A3. Blokir sebelum verifikasi**: user baru (belum verifikasi) coba upload produk / nego / bayar → **403** "Email belum diverifikasi".
- [ ] **A4. Login**: `buyer@lapak.id` / `password` → navbar jadi "Keluar", lonceng notif muncul.
- [ ] **A5. Logout**: klik Keluar → kembali ke state belum login, diarahkan ke beranda.
- [ ] **A6. Token invalid**: isi `lapak_token` di localStorage dengan token salah → reload → otomatis jadi "belum login" (bukan error 500).

## B. Profil & role

- [ ] **B1. Profil tanpa login**: buka `#/profil` → empty state "Login buat liat profil kamu"; tidak ada request `/user` dsb. (cek Network).
- [ ] **B2. Profil login**: data lengkap (avatar, nama, lokasi, rating, listing, riwayat, ulasan, notifikasi).
- [ ] **B3. Multi-role**: `seller@lapak.id` bisa jadi seller (upload) DAN buyer (tawar) — tab/peran berpindah dengan benar.
- [ ] **B4. Hapus listing**: di Profil → Listing → tombol **Hapus** → konfirmasi → listing hilang.

## C. Katalog & produk

- [ ] **C1. Katalog**: beranda menampilkan skeleton → produk (10 dari seed) dengan gambar.
- [ ] **C2. Filter**: brand/kategori/ukuran/kondisi/harga → hasil berubah; **Reset** mengembalikan.
- [ ] **C3. Sort & search**: sort harga/terbaru & search keyword bekerja.
- [ ] **C4. Detail produk**: galeri + thumbnail berpindah; harga, kondisi, spesifikasi, penjual tampil.
- [ ] **C5. Produk pending tidak tampil**: produk `pending` tidak muncul di katalog publik; pemilik/admin bisa lihat.

## D. Nego & chat

- [ ] **D1. Kirim tawaran (optimistic)**: buyer klik quick-chip / modal tawar → tawaran **langsung** tampil di thread + system note; Network hanya 1 request `/offers`.
- [ ] **D2. Kirim pesan (optimistic)**: ketik + Enter/kirim → bubble langsung muncul (sebelum response); kalau gagal → toast + bubble di-rollback.
- [ ] **D3. Chat tanpa percakapan**: user baru → empty state + dropdown disabled.
- [ ] **D4. Seller terima/counter/tolak**: dari tab seller, tawaran bisa diterima (→ transaksi), di-counter (→ buyer lihat counter), ditolak (→ notif).
- [ ] **D5. Real-time**: buka 2 tab (buyer & seller) → pesan muncul di tab lain ≤4 dtk (polling).
- [ ] **D6. Info transaksi (HP)**: tombol **Info** membuka drawer kanan.

## E. Checkout & pembayaran (Midtrans sandbox)

- [ ] **E1. Beli langsung**: "Gas beli" → transaksi `awaiting_payment`.
- [ ] **E2. Snap token**: transaksi → **Bayar Sekarang** → popup/redirect Snap sandbox (butuh `MIDTRANS_*` di `.env`).
- [ ] **E3. Pembayaran sukses**: pilih VA/QRIS simulasi (kartu uji `4811 1111 1111 1114`, CVV 123, exp 01/25) → status jadi **escrow_held**, timeline tercatat.
- [ ] **E4. Webhook**: status berubah setelah notifikasi Midtrans (signature valid → escrow; invalid → 403).
- [ ] **E5. Pembayaran kedaluwarsa**: status `awaiting_payment` > batas → `cancelled` + produk aktif lagi.
- [ ] **E6. Snap tanpa key**: kalau `MIDTRANS_SERVER_KEY` kosong → error toast jelas, bukan blank.

## F. Escrow & dispute

- [ ] **F1. Ship**: seller tandai dikirim (resi opsional) → buyer dapat notif "Barang dikirim".
- [ ] **F2. Konfirmasi terima**: buyer klik "Konfirmasi Barang Diterima" → **confirm dialog** → status `completed`, dana dicairkan (timeline + notif seller).
- [ ] **F3. Ajukan dispute**: saat `shipped`, buyer klik **Ajukan Dispute** → pilih alasan (wajib) + foto (maks 3) → status `disputed`, dana tetap ditahan, timeline + notif.
- [ ] **F4. Validasi dispute**: alasan kosong → toast; file non-gambar → toast/422.
- [ ] **F5. Admin decide**: admin → tab **Dispute** → detail (bukti + riwayat chat) → **Refund** → `cancelled`; **Lanjutkan** → `shipped` normal. Notif ke kedua pihak.

## G. Notifikasi

- [ ] **G1. Badge navbar**: jumlah unread real dari `/notifications/unread-count`; bertambah saat ada event baru (poll 30 dtk / reload).
- [ ] **G2. List notif**: Profil → tab **Notifikasi** → title + pesan + related (offer/transaksi/produk).
- [ ] **G3. Mark read**: baca single (badge berkurang) & "Tandai semua dibaca".
- [ ] **G4. Event terpicu**: tawaran baru ke seller, tawaran diterima/ditolak/counter, dibayar, dikirim, selesai, listing approve/reject, dispute buka/putus → notif muncul di pihak terkait.

## H. Panel admin

- [ ] **H1. Akses**: non-admin akses `/admin` → toast + kembali; admin lihat tab Listing & Dispute.
- [ ] **H2. Verifikasi listing**: approve → produk tayang + notif seller; reject (alasan wajib) → seller lihat alasan di listing.
- [ ] **H3. Dispute**: list, detail (bukti + chat), refund/continue.

## I. Keamanan (API langsung)

- [ ] **I1. 401**: request `/chat/*`, `/offers`, `/transactions` tanpa token → 401.
- [ ] **I2. 403 cross-resource**: token buyer A akses transaksi milik B → 403; seller edit produk seller lain → 403.
- [ ] **I3. 422**: data tidak valid (harga offer > harga produk, reason dispute kosong, dll) → 422 dengan pesan ramah.
- [ ] **I4. Throttle**: spam tawar/kirim chat → 429 "Kebanyakan request".

## J. Responsif & polish

- [ ] **J1. 375/390/412px**: tidak ada scroll horizontal; grid produk 2 kolom; navbar kompak; search expandable.
- [ ] **J2. Filter drawer**: tombol Filter membuka drawer kiri; produk tidak terdorong.
- [ ] **J3. Detail HP**: thumbnail horizontal; tombol Tawar/Beli sticky bawah.
- [ ] **J4. Chat HP**: thread full-width; tombol Info → drawer; input sticky bawah.
- [ ] **J5. Stepper escrow HP**: tampilan 1 kolom vertikal.
- [ ] **J6. Skeleton & empty state**: semua halaman menampilkan skeleton saat load dan empty state bertema saat kosong.
- [ ] **J7. Refresh**: F5 di beranda/rute mana pun → render langsung (skeleton), bisa scroll; tidak lompat ke footer.

---

## Flow End-to-End Utama (sekali jalan)

1. **Register** akun baru → **verifikasi email** (link dari log) → login.
2. **Upload produk** (foto + data) → status `pending`.
3. **Admin approve** → produk tayang + seller dapat notif.
4. **Buyer lain nego** → seller dapat "Tawaran baru".
5. **Seller terima tawaran** → transaksi `awaiting_payment` + buyer dapat notif.
6. **Buyer bayar** via Midtrans sandbox → `escrow_held`.
7. **Seller kirim** → buyer "Barang dikirim".
8. **Buyer konfirmasi terima** → `completed`, dana dicairkan + notif seller.
9. **Buyer beri review** (rating + komentar) → tampil di profil seller.
10. **Cek notifikasi** di tiap tahap (badge + list).

> Semua langkah di atas harus lolos di skenario: (a) refresh langsung, (b) navigasi antar halaman, (c) tab baru.