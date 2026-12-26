# Implementation Plan — FinQuest Kids (MVP v1.0)

Salinan repo dari rencana implementasi yang telah disetujui pada 26 Desember 2026.

## Keputusan Produk Terkonfirmasi
1. **Lokasi pengembangan:** Dipindahkan ke `C:\laragon\www\finquest` (per 26 Desember 2026) untuk menghindari error & lambatnya Google Drive FS pada `vendor/` dan `node_modules/`. Salinan asli PRD & arsip awal tetap ada di `G:\My Drive\A_Project\APPS\finquest`.
2. **Registrasi orang tua:** Tanpa kewajiban verifikasi email (diubah per permintaan produk 26 Desember 2026); akun langsung aktif dan diarahkan ke onboarding Family World.
3. **Login anak:** Kode Keluarga (`family_code`) + Username (`login_username`) + PIN/Password (`users.email` nullable, tanpa email anak).
3. **Pembulatan bunga:**
   - Tabungan (ACT/365, harian): `floor` + simpan sisa pecahan di `fractional_interest_remainder DECIMAL(20,10)`.
   - Deposito (ACT/365, simple interest saat jatuh tempo): `half_up` ke integer `VRp`.
4. **Formula Leaderboard `Smart Saver`:** `(Net Setoran ke Savings + Bunga Tabungan periode berjalan) / Total Uang Saku diterima × 100` (fallback `0`), tie-breaker hari aktif menabung.
5. **Batas kewenangan Parent vs Admin:** Admin mengelola master konten, kuis, template quest, achievement, aturan XP/level, dan suku bunga default global; Orang Tua mengelola akun anak, uang saku, dan `family_economic_settings` lokal.
6. **Eksekusi bertahap:** Fase 0 → Fase 1 → laporan & evaluasi → lanjut fase berikutnya.

## Tahapan & Pemetaan Test Case

| Fase | Ruang Lingkup | Test Case Wajib | Target DoD |
|---|---|---|---|
| **Fase 0** | 5 dokumen `docs/`, inisialisasi Git, scaffold Laravel + Inertia + Vue 3 + Tailwind, MySQL 8 `finquest` & `finquest_test`, timezone UTC / `Asia/Jakarta` | Smoke test DB & Vite | Boot bersih, migrate & test runner hijau |
| **Fase 1** | Foundation: Identity (`users`, parent/admin login, child login tanpa email), Family World, Player Profiles, `user_consents`, `audit_logs`, `notifications`, Middleware/Policies isolasi keluarga, UI responsif | `TC-001`, `TC-002`, `TC-003`, `TC-004`, `TC-024` | 0 kebocoran lintas keluarga, role terpisah ketat |
| **Fase 2** | Financial Core: CoA, double-entry ledger (`DB::transaction`, `lockForUpdate` urut ascending, `bcmath`), Wallet, Uang Saku manual & terjadwal, reversal, `finance:reconcile` | `TC-005`, `TC-006`, `TC-007`, `TC-008`, `TC-020`, `TC-022`, `TC-023` | Debit=kredit, idempotent, aman concurrent MySQL 8 |
| **Fase 3** | Banking: Savings Account, akrual ACT/365 + catch-up, Time Deposit (7/14/30/60 hari), scheduler jatuh tempo, FinBank UI + Chart.js | `TC-009`–`TC-015`, `TC-021` | Rumus presisi, terkunci hingga jatuh tempo |
| **Fase 4** | Learning: kategori, modul, pelajaran, kuis backend scoring, seeder edukasi Bahasa Indonesia | `TC-016` (progress) | Skor & progress 100% di backend |
| **Fase 5** | Gamification: XP ledger append-only, level 1–8, quest harian/mingguan/khusus, achievement, leaderboard keluarga | `TC-016` (XP), `TC-017`–`TC-019` | Anti-farming XP, leaderboard terisolasi keluarga |
| **Fase 6** | Virtual World Map 2D (SVG+HTML+CSS, 6 bangunan aktif), My Home, notifikasi in-app | E2E navigasi | Responsif desktop & ponsel |
| **Fase 7** | Parent Dashboard lengkap & Platform Admin Panel (konten, ekonomi, audit log viewer) | Otorisasi role & audit | AC 16.5 terpenuhi |
| **Fase 8** | Hardening, audit keamanan/performa, regresi penuh MySQL 8, UAT, persiapan deployment VPS | `TC-001`–`TC-024` | Semua AC Bagian 16 lulus |

## Progress
- [x] Persetujuan rencana & keputusan produk
- [x] Fase 0 — Dokumen teknis (`docs/`)
- [x] Fase 0 — Scaffold Laravel 13, Inertia v2, Vue 3, Tailwind v4, MySQL 8.4 (`C:\laragon\www\finquest`)
- [x] Fase 1 — Foundation (Identity, Family Isolation, Player, UI responsif, `TC-001`–`TC-004` & `TC-024` lulus)
- [x] Fase 2 — Financial Core (Double-Entry Ledger, Wallet, Allowance manual & terjadwal, Reversal, `finance:reconcile`, `TC-005`–`TC-008`, `TC-020`, `TC-022`, `TC-023` lulus)
- [x] Fase 3 — Banking (Savings Account, bunga ACT/365 + catch-up, Deposito 7/14/30/60 hari, scheduler jatuh tempo, FinBank UI + Chart.js, `TC-009`–`TC-015` & `TC-021` lulus)
- [x] Fase 4 — Learning (kategori, modul, pelajaran, kuis backend scoring, seeder Bahasa Indonesia, domain events, progress orang tua)
- [x] Fase 5 — Gamification (XP ledger append-only, level 1–8, quest harian/mingguan/khusus, achievement, leaderboard keluarga, `TC-016`–`TC-019` lulus)
- [x] Fase 6 — Virtual World Map 2D (SVG+HTML+CSS, 6 bangunan aktif), My Home, notifikasi in-app
- [x] Fase 7 — Parent Dashboard lengkap & Platform Admin Panel (konten, ekonomi, user/keluarga, audit log viewer)
- [x] Fase 8 — Hardening, error pages Bahasa Indonesia, security headers, uji konkurensi paralel MySQL 8, panduan deployment VPS (`docs/deployment.md`)
