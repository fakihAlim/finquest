# Architecture Design — FinQuest Kids (MVP v1.0)

Dokumen ini menjadi acuan arsitektur teknis untuk pengembangan **FinQuest Kids** berdasarkan [FinQuest_Kids_PRD_v1.0.md](../FinQuest_Kids_PRD_v1.0.md).

## 1. Pola Arsitektur: Modular Monolith

MVP dibangun sebagai satu aplikasi Laravel (Modular Monolith) dengan pemisahan domain yang tegas. Microservices dihindari pada tahap awal agar kompleksitas operasional tetap terkendali sambil menjaga kesiapan ekspansi fitur.

```text
app/
├── Domain/
│   ├── Identity/        # Auth orang tua, auth anak (kode keluarga + username + PIN/password), consent
│   ├── Family/          # Family World, membership, join code, pengaturan dasar keluarga
│   ├── Player/          # Profil anak, avatar, status
│   ├── Finance/         # Chart of Accounts, Double-Entry Ledger, Wallet, Savings, Deposits, Reversal
│   ├── Allowance/       # Uang saku manual & terjadwal
│   ├── Learning/        # Kategori, modul, pelajaran, kuis, progress
│   ├── Gamification/    # XP ledger, level, achievement
│   ├── Quest/           # Misi harian, mingguan, khusus
│   ├── Leaderboard/     # Snapshot leaderboard internal keluarga
│   ├── Notification/    # Notifikasi in-app dasar
│   └── Audit/           # Audit log aktivitas sensitif
├── Http/
│   ├── Controllers/     # Tipis: validasi, otorisasi, panggil Action/Service, kembalikan Inertia/JSON
│   ├── Middleware/      # HandleInertiaRequests, EnsureRole, EnsureFamilyContext
│   ├── Requests/        # Form Request per aksi
│   └── Resources/       # Serializer konsisten (jika ada JSON API)
├── Jobs/                # Background jobs idempotent
├── Policies/            # Laravel Policies berbasis role & family_id
└── Providers/
```

## 2. Stack & Keputusan Versi

| Lapisan | Teknologi | Catatan |
|---|---|---|
| Backend | Laravel (versi stabil kompatibel PHP 8.3) | Dicek kompatibilitas saat instalasi |
| Frontend | Vue 3 + Inertia.js | Tanpa SPA terpisah; SSR tidak wajib di MVP |
| Styling | Tailwind CSS | Responsif desktop, tablet, ponsel |
| Database | MySQL 8.4 | Mendukung row locking `FOR UPDATE`, check constraint, JSON |
| Queue | Laravel Queue (`database` driver) | Redis disiapkan opsional pasca-MVP |
| Scheduler | Laravel Scheduler | Eksplisit timezone `Asia/Jakarta` |
| Grafik | Chart.js | Laporan tabungan & keuangan sederhana |
| World Map | SVG + HTML + CSS | 6 bangunan aktif MVP |
| Testing | PHPUnit / Pest | Unit + Feature + Concurrency (MySQL 8) |

## 3. Autentikasi & Otorisasi

### Dua Jalur Login
1. **Orang Tua & Platform Admin:** `email` + `password` (tanpa kewajiban verifikasi email di MVP; dilengkapi rate limiting dan reset password).
2. **Anak (Player):** `family_code` (atau `slug` unik keluarga) + `username` + `PIN/password` (tanpa email).
   - `users.email` dibuat `nullable` dengan `unique` index (MySQL 8 memperbolehkan banyak `NULL` pada unique index).
   - `users.username` disimpan lowercase, unik per keluarga (divalidasi dalam scope `family_id`) atau unik global dengan format aman; MVP memilih unik per keluarga agar anak bebas memilih nama sederhana seperti `budi` di dalam keluarganya.

### Pemisahan Role
- **Global role (`users.platform_role`):** `user` (default) atau `admin` (Platform Administrator).
- **Family role (`family_members.role`):** `parent` atau `child`.
- Setiap anak dibatasi satu keluarga aktif (`player_profiles.user_id` bersifat `unique`).

### Family Isolation (Tenant Scoping)
- Konteks keluarga aktif diambil dari sesi terautentikasi (`family_members`), **tidak pernah** mempercayai `family_id` dari payload frontend.
- Semua route yang mengakses resource anak/keluarga memakai Policy + verifikasi `$resource->family_id === $activeFamilyId`.
- Manipulasi parameter ID di URL/request menghasilkan `403 Forbidden` atau `404 Not Found`.

## 4. Arsitektur Financial Core (Double-Entry Ledger)

### Prinsip Dasar
- Mata uang simulasi: `VRp`, disimpan sebagai **`BIGINT`** (integer penuh, tanpa sen/desimal).
- Suku bunga & perhitungan pecahan memakai **`DECIMAL`** + ekstensi PHP **`bcmath`** (dilarang menggunakan `FLOAT`/`DOUBLE`).
- Ledger bersifat **append-only**: `financial_transactions` dan `journal_entries` tidak boleh diubah atau dihapus. Koreksi hanya melalui `transaction_reversals`.

### Chart of Accounts (CoA)

| Kode Akun | Scope | `account_type` | `normal_balance` | Fungsi |
|---|---|---|---|---|
| `SYSTEM_TREASURY` | Global (`family_id = NULL`) | `equity` / `source` | `debit` | Sumber penerbitan uang saku virtual & hadiah resmi |
| `SYSTEM_INTEREST_EXPENSE` | Global (`family_id = NULL`) | `expense` | `debit` | Beban bunga tabungan & deposito virtual |
| `WALLET_LIABILITY:{player_id}` | Keluarga | `liability` | `credit` | Saldo dompet virtual anak |
| `SAVINGS_LIABILITY:{player_id}` | Keluarga | `liability` | `credit` | Saldo rekening tabungan anak |
| `DEPOSIT_LIABILITY:{player_id}:{deposit_id}` | Keluarga | `liability` | `credit` | Pokok deposito terkunci per kontrak |

Contoh jurnal uang saku `VRp50.000`:
- Debit `SYSTEM_TREASURY` = `50000`
- Kredit `WALLET_LIABILITY:{player_id}` = `50000`

Contoh jurnal pemindahan Wallet → Savings `VRp20.000`:
- Debit `WALLET_LIABILITY:{player_id}` = `20000`
- Kredit `SAVINGS_LIABILITY:{player_id}` = `20000`

### Kontrol Konsistensi & Concurrency
1. Semua mutasi dibungkus `DB::transaction()`.
2. Row locking `lockForUpdate()` diambil dalam **urutan `financial_account_id` ascending** untuk mencegah deadlock.
3. Validasi invariant: `SUM(debit) === SUM(credit)` dan seluruh `amount > 0`.
4. `idempotency_key` unik wajib disertakan untuk mencegah eksekusi ganda dari retry HTTP maupun scheduler.
5. `cached_balance` diperbarui atomic di dalam transaksi yang sama dan dapat diverifikasi via `php artisan finance:reconcile`.

## 5. Formula Keuangan & Pembulatan

### Bunga Tabungan (ACT/365, Kapitalisasi Harian)
- Rumus internal (`bcmath`, skala 10 desimal):
  `accrued = principal * annual_rate * (elapsed_seconds / (365 * 86400))`
- Tambahkan `fractional_interest_remainder` yang tersimpan di `savings_accounts`.
- Bagian bulat (`floor`) dikapitalisasi ke saldo tabungan via double-entry ledger; sisa desimal disimpan kembali ke `fractional_interest_remainder` agar tidak terjadi kehilangan bunga sistematis.
- Sebelum saldo tabungan berubah (setor/tarik), akrual wajib diproses sampai waktu transaksi.
- Job harian (`00:05 Asia/Jakarta`) mendukung catch-up multi-hari jika scheduler sempat berhenti.

### Bunga Deposito (ACT/365, Simple Interest)
- Suku bunga & tenor disimpan sebagai snapshot saat kontrak dibuka (`annual_interest_rate`, `tenor_days`, `opened_at`, `maturity_at`).
- Rumus saat jatuh tempo:
  `raw_interest = principal * annual_rate * (tenor_days / 365)`
- Pembulatan: **`half_up`** ke integer `VRp` terdekat (contoh: `100000 * 0.05 * 30 / 365 = 410.9589...` → `VRp411`).
- Dana terkunci penuh hingga `maturity_at`; pencairan jatuh tempo idempotent ke Wallet anak.

## 6. Gamifikasi & Leaderboard

- **XP Ledger (`xp_transactions`)** terpisah dari Financial Ledger.
- XP tidak dapat dibeli dengan `VRp` dan tidak pernah dipercaya dari frontend.
- Anti-farming melalui unique `idempotency_key` per `(player_id, activity_type, source_ref)`.
- **Kategori Leaderboard (hanya internal keluarga):**
  1. `Finance Genius`: total XP.
  2. `Smart Saver`: `((net_setoran_savings + bunga_tabungan_periode) / total_uang_saku_periode) * 100` (bernilai `0` jika belum ada uang saku periode berjalan), tie-breaker jumlah hari aktif menabung.
  3. `Wealth Champion`: `wallet_balance + savings_balance + total_active_deposits` (kewajiban virtual = 0 di MVP).

## 7. Batas Kewenangan Parent vs Platform Admin

- **Platform Administrator:** mengelola user & keluarga (aktifkan/nonaktifkan), master konten belajar & kuis, template quest global, achievement, aturan XP/level, produk keuangan & suku bunga default, pengaturan sistem, serta audit log.
- **Orang Tua (Family Admin):** mengelola akun anak dalam keluarganya, memberi uang saku manual/terjadwal, mengatur `family_economic_settings` yang diizinkan (aktivasi quest lokal, reward non-XP keluarga, batas fitur), serta memantau keuangan & belajar anak. Orang tua **tidak dapat** mengubah saldo secara langsung tanpa ledger atau memanipulasi XP global.

## 8. Zona Waktu & Scheduler

- Penyimpanan DB & runtime Laravel: **`UTC`**.
- Tampilan UI, kalender harian/mingguan, dan jadwal scheduler: **`Asia/Jakarta`**.
- Semua job memakai `ShouldBeUnique` / lock + unique constraint DB agar tetap idempotent bila dijalankan berulang.

## 9. Keamanan & Privasi Anak

- Password & PIN di-hash dengan bcrypt/argon2 bawaan Laravel.
- Data anak seminimal mungkin (tanpa kewajiban email, telepon, atau alamat).
- Consent orang tua dicatat pada `user_consents` saat akun anak dibuat.
- Tidak ada chat publik, tidak ada transaksi uang nyata, tidak ada leaderboard lintas keluarga.
- Error ke pengguna memakai pesan aman dalam Bahasa Indonesia; stack trace dimatikan di production (`APP_DEBUG=false`).
