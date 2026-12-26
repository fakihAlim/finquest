# API & Route Design — FinQuest Kids (MVP v1.0)

Aplikasi menggunakan **Inertia.js** sebagai penghubung utama Laravel ↔ Vue 3, sehingga sebagian besar route mengembalikan Inertia response (bukan SPA REST terpisah). Validasi seluruh input memakai Form Request, dan semua operasi mutasi keuangan wajib menyertakan `idempotency_key`.

## 1. Konvensi Keamanan & Error
- CSRF token otomatis aktif pada seluruh route `web`.
- Rate limiting: `throttle:login` untuk endpoint login orang tua dan login anak.
- `family_id` **tidak diterima dari frontend** sebagai bukti kewenangan; selalu diturunkan dari `family_members` aktif pengguna di backend.
- Pesan error validasi dan flash notification menggunakan Bahasa Indonesia yang jelas dan aman.

## 2. Authentication (Fase 1)
| Method | URI | Akses | Keterangan |
|---|---|---|---|
| `GET` | `/` | Guest / Auth | Landing page / redirect sesuai role |
| `GET` / `POST` | `/register` | Guest | Registrasi akun orang tua (`email`, `password`) + consent awal |
| `GET` / `POST` | `/login` | Guest | Login orang tua / Platform Admin |
| `GET` / `POST` | `/child/login` | Guest | Login anak (`family_code`, `username`, `password`) |
| `GET` / `POST` | `/forgot-password`, `/reset-password` | Guest | Reset kata sandi orang tua |
| `POST` | `/logout` | Auth | Logout dan invalidate session |

## 3. Parent Routes — Prefix `/parent` (Fase 1, 2, 7, 8)
Middleware: `auth`, `role:parent` (tanpa verifikasi email).

| Method | URI | Keterangan |
|---|---|---|
| `GET` | `/parent/onboarding/family` | Form buat Family World (bila belum punya keluarga) |
| `POST` | `/parent/families` | Buat Family World + membership `parent` + generate `family_code` |
| `GET` | `/parent/dashboard` | Ringkasan keluarga, kartu anak, aktivitas terbaru |
| `GET` / `PATCH` | `/parent/family` | Lihat & ubah nama/pengaturan dasar Family World |
| `GET` | `/parent/players` | Daftar akun anak dalam keluarga |
| `POST` | `/parent/players` | Buat akun anak (`display_name`, `login_username`, `pin/password`, `avatar_key`, `consent_accepted`) |
| `GET` | `/parent/players/{player}` | Detail anak (Policy wajib cek `family_id`) |
| `PATCH` | `/parent/players/{player}` | Edit nama tampilan / reset PIN anak / aktif-nonaktif |
| `POST` | `/parent/players/{player}/allowance` | Beri uang saku manual (`amount`, `description`, `idempotency_key`) — Fase 2 |
| `GET` / `POST` / `PATCH` | `/parent/allowance-schedules` | Kelola jadwal uang saku mingguan/bulanan — Fase 2 |
| `GET` / `PATCH` | `/parent/settings/economy` | `family_economic_settings` lokal — Fase 7 |
| `GET` | `/parent/reports` | Ringkasan laporan keluarga — Fase 7 |
| `GET` / `PATCH` | `/parent/notifications` | Notifikasi perkembangan anak & tandai dibaca — Fase 8 |
| `GET` / `POST` / `PATCH` / `DELETE` | `/parent/rewards` | Hadiah kesepakatan orang tua (target XP / badge / manual) — Fase 8 |

## 4. Child Routes — Prefix `/play` (Fase 1–6)
Middleware: `auth`, `role:child`.

| Method | URI | Keterangan |
|---|---|---|
| `GET` | `/play/world` | World Map 2D (6 bangunan MVP) — Fase 6 (stub navigasi di Fase 1) |
| `GET` | `/play/home` | My Home (ringkasan profil, saldo, XP, misi) |
| `GET` / `PATCH` | `/play/profile` | Lihat & ubah `display_name` + `avatar_key` |
| `GET` | `/play/finbank` | FinBank overview — Fase 2–3 |
| `GET` | `/play/finbank/wallet` | Saldo & riwayat dompet — Fase 2 |
| `GET` / `POST` | `/play/finbank/savings` | Tabungan, setor & tarik (`idempotency_key`) — Fase 3 |
| `POST` / `PATCH` / `DELETE` | `/play/finbank/savings/goals` | Target tabungan pribadi (`savings_goals`) — Fase 8 |
| `GET` / `POST` | `/play/finbank/deposits` | Daftar, preview & buka deposito (`idempotency_key`) — Fase 3 |
| `GET` | `/play/finbank/transactions` | Riwayat transaksi terpaginasi — Fase 2 |
| `GET` | `/play/finbank/report` | Laporan keuangan sederhana (Chart.js) — Fase 3 |
| `GET` | `/play/learning` | Knowledge Center (kategori, modul) — Fase 4 |
| `GET` / `POST` | `/play/learning/lessons/{lesson}` | Baca & selesaikan pelajaran — Fase 4 |
| `GET` / `POST` | `/play/learning/quizzes/{quiz}` | Kerjakan & kirim jawaban kuis — Fase 4 |
| `GET` / `POST` | `/play/quests` | Quest Center & klaim hadiah — Fase 5 |
| `GET` | `/play/achievements` | Achievement Hall — Fase 5 |
| `GET` | `/play/leaderboard` | Leaderboard internal keluarga — Fase 5 |
| `GET` / `PATCH` | `/play/notifications` | Daftar & tandai notifikasi dibaca — Fase 6 |

## 5. Platform Admin Routes — Prefix `/admin` (Fase 1 & 7)
Middleware: `auth`, `role:admin`.

| Method | URI | Keterangan |
|---|---|---|
| `GET` | `/admin/dashboard` | Ringkasan platform |
| `GET` / `PATCH` | `/admin/users` | Manajemen pengguna (aktifkan/nonaktifkan) |
| `GET` / `PATCH` | `/admin/families` | Manajemen keluarga |
| `RESOURCE` | `/admin/learning/*` | Kategori, modul, pelajaran, kuis |
| `RESOURCE` | `/admin/quests` | Template quest global |
| `RESOURCE` | `/admin/achievements` | Master achievement |
| `GET` / `PATCH` | `/admin/economy` | Produk keuangan, suku bunga default, aturan XP & level |
| `GET` | `/admin/audit-logs` | Audit logs terpaginasi |

## 6. Format Idempotency Key
- Frontend membuat UUID per form submit (atau server menyematkan token idempotency di props form).
- Format internal ledger: `{scope}:{uuid_or_business_key}` (mis. `allowance:manual:{uuid}`, `allowance:schedule:{schedule_id}:{YYYY-MM-DD}`, `savings:accrual:{savings_id}:{period_end_date}`, `deposit:maturity:{deposit_id}`).
