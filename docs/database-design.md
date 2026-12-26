# Database Design — FinQuest Kids (MVP v1.0)

Engine: **MySQL 8.4** (`utf8mb4` / `utf8mb4_unicode_ci`).  
Konvensi umum:
- Primary key: `BIGINT UNSIGNED AUTO_INCREMENT`.
- Timestamp operasional: disimpan dalam **UTC** (`TIMESTAMP` atau `DATETIME`).
- Uang (`VRp`): **`BIGINT`** (bukan `FLOAT`/`DOUBLE`).
- Suku bunga desimal: **`DECIMAL(8,6)`** (misal `0.030000` untuk 3%).
- Sisa pecahan bunga tabungan: **`DECIMAL(20,10)`**.
- Penghapusan: **tidak ada `ON DELETE CASCADE`** pada tabel ledger keuangan maupun `xp_transactions`.

---

## 1. Identity & Family (Fase 1)

### `users`
| Kolom | Tipe | Constraint | Keterangan |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | PK | |
| `name` | VARCHAR(120) | NOT NULL | Nama lengkap / nama tampilan awal |
| `email` | VARCHAR(191) | UNIQUE, NULLABLE | Wajib untuk Parent/Admin; `NULL` untuk anak |
| `username` | VARCHAR(50) | NULLABLE, INDEX | Username login anak (unik per keluarga via `family_members`/validasi & composite di `player_profiles`) |
| `password` | VARCHAR(255) | NOT NULL | Hash password atau PIN anak |
| `platform_role` | ENUM('user','admin') | DEFAULT 'user', INDEX | Otorisasi Platform Administrator |
| `email_verified_at` | TIMESTAMP | NULLABLE | Diisi otomatis saat registrasi orang tua (verifikasi email dinonaktifkan di MVP) |
| `status` | ENUM('active','inactive','suspended') | DEFAULT 'active', INDEX | |
| `last_login_at` | TIMESTAMP | NULLABLE | |
| `remember_token` | VARCHAR(100) | NULLABLE | |
| `created_at`, `updated_at` | TIMESTAMP | | |

### `families`
| Kolom | Tipe | Constraint | Keterangan |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | PK | |
| `name` | VARCHAR(120) | NOT NULL | Nama Family World |
| `slug` | VARCHAR(140) | UNIQUE, NOT NULL | Identitas URL aman |
| `family_code` | VARCHAR(12) | UNIQUE, NOT NULL | Kode pendek untuk login anak (mis. `FQ-8K4M`) |
| `created_by` | BIGINT UNSIGNED | FK → `users.id` (RESTRICT) | Pembuat keluarga |
| `timezone` | VARCHAR(64) | DEFAULT 'Asia/Jakarta' | Zona waktu operasional keluarga |
| `status` | ENUM('active','inactive') | DEFAULT 'active', INDEX | |
| `created_at`, `updated_at` | TIMESTAMP | | |

### `family_members`
| Kolom | Tipe | Constraint | Keterangan |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | PK | |
| `family_id` | BIGINT UNSIGNED | FK → `families.id` (RESTRICT) | |
| `user_id` | BIGINT UNSIGNED | FK → `users.id` (RESTRICT) | |
| `role` | ENUM('parent','child') | NOT NULL | |
| `status` | ENUM('active','inactive') | DEFAULT 'active', INDEX | |
| `joined_at` | TIMESTAMP | NOT NULL | |
| `created_at`, `updated_at` | TIMESTAMP | | |

Constraint: `UNIQUE (family_id, user_id)`, `INDEX (user_id, status)`.

### `player_profiles`
| Kolom | Tipe | Constraint | Keterangan |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | PK | |
| `family_id` | BIGINT UNSIGNED | FK → `families.id` (RESTRICT), INDEX | |
| `user_id` | BIGINT UNSIGNED | UNIQUE, FK → `users.id` (RESTRICT) | 1 anak = 1 keluarga di MVP |
| `login_username` | VARCHAR(50) | NOT NULL | Lowercase, `UNIQUE (family_id, login_username)` |
| `display_name` | VARCHAR(80) | NOT NULL | Nama tampilan yang boleh diubah anak |
| `avatar_key` | VARCHAR(60) | DEFAULT 'explorer_1' | Referensi daftar avatar aman |
| `date_of_birth` | DATE | NULLABLE | Opsional (hindari jika tidak perlu) |
| `total_xp` | BIGINT UNSIGNED | DEFAULT 0 | Cache sinkron dengan `xp_transactions` |
| `current_level` | INT UNSIGNED | DEFAULT 1 | Cache level dari ambang XP |
| `status` | ENUM('active','inactive') | DEFAULT 'active', INDEX | |
| `created_at`, `updated_at` | TIMESTAMP | | |

Constraint: `UNIQUE (family_id, login_username)`.

### `user_consents`
| Kolom | Tipe | Constraint | Keterangan |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | PK | |
| `family_id` | BIGINT UNSIGNED | FK → `families.id` (RESTRICT), INDEX | |
| `parent_user_id` | BIGINT UNSIGNED | FK → `users.id` (RESTRICT) | Pemberi persetujuan |
| `child_user_id` | BIGINT UNSIGNED | NULLABLE, FK → `users.id` (RESTRICT) | Subjek anak (nullable untuk consent registrasi awal) |
| `consent_type` | VARCHAR(50) | NOT NULL | mis. `child_account_creation`, `privacy_policy` |
| `policy_version` | VARCHAR(20) | NOT NULL | mis. `1.0` |
| `accepted_at` | TIMESTAMP | NOT NULL | |
| `ip_address` | VARCHAR(45) | NULLABLE | |
| `user_agent` | VARCHAR(255) | NULLABLE | |
| `created_at` | TIMESTAMP | | |

### `audit_logs`
| Kolom | Tipe | Constraint | Keterangan |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | PK | |
| `family_id` | BIGINT UNSIGNED | NULLABLE, INDEX | Null untuk aksi global admin |
| `actor_user_id` | BIGINT UNSIGNED | NULLABLE, FK → `users.id` (SET NULL), INDEX | |
| `action` | VARCHAR(100) | NOT NULL, INDEX | mis. `child.created`, `allowance.granted` |
| `subject_type` | VARCHAR(100) | NULLABLE | |
| `subject_id` | BIGINT UNSIGNED | NULLABLE | |
| `metadata` | JSON | NULLABLE | Detail aman (tanpa password/token) |
| `ip_address` | VARCHAR(45) | NULLABLE | |
| `created_at` | TIMESTAMP | INDEX | Append-only |

### `notifications`
| Kolom | Tipe | Constraint | Keterangan |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | PK | |
| `family_id` | BIGINT UNSIGNED | NULLABLE, FK → `families.id` (RESTRICT), INDEX | |
| `user_id` | BIGINT UNSIGNED | FK → `users.id` (RESTRICT), INDEX | Penerima |
| `type` | VARCHAR(80) | NOT NULL | |
| `title` | VARCHAR(150) | NOT NULL | |
| `body` | TEXT | NOT NULL | |
| `data` | JSON | NULLABLE | |
| `read_at` | TIMESTAMP | NULLABLE, INDEX | |
| `created_at`, `updated_at` | TIMESTAMP | | |

---

## 2. Finance & Allowance (Fase 2–3)

### `financial_accounts`
- `id`, `family_id` (nullable untuk akun sistem), `owner_type`, `owner_id` (nullable), `account_code` (UNIQUE), `account_name`, `account_type` (`asset`/`liability`/`equity`/`income`/`expense`), `normal_balance` (`debit`/`credit`), `status`, timestamps.

### `wallets`
- `id`, `family_id` (FK RESTRICT), `player_id` (UNIQUE, FK RESTRICT), `financial_account_id` (UNIQUE, FK RESTRICT), `cached_balance` (`BIGINT DEFAULT 0`, CHECK `>= 0`), `status`, timestamps.

### `savings_accounts`
- `id`, `family_id`, `player_id` (UNIQUE), `financial_account_id` (UNIQUE), `interest_rate` (`DECIMAL(8,6)`), `last_accrued_at` (`TIMESTAMP`), `fractional_interest_remainder` (`DECIMAL(20,10) DEFAULT 0`), `cached_balance` (`BIGINT DEFAULT 0`, CHECK `>= 0`), `status`, timestamps.

### `deposits`
- `id`, `family_id`, `player_id`, `financial_account_id` (UNIQUE), `principal_amount` (`BIGINT`, CHECK `> 0`), `annual_interest_rate` (`DECIMAL(8,6)`), `tenor_days` (`INT UNSIGNED`, CHECK IN 7/14/30/60 atau > 0), `opened_at`, `maturity_at` (INDEX), `projected_interest` (`BIGINT`), `actual_interest` (`BIGINT NULLABLE`), `status` (`active`/`matured`/`reversed`), `matured_at` (nullable), timestamps.

### `financial_transactions`
- `id`, `family_id` (FK RESTRICT, INDEX), `transaction_number` (UNIQUE), `transaction_type` (INDEX), `source_type`, `source_id`, `description`, `status` (`posted`/`reversed`), `idempotency_key` (`UNIQUE`), `created_by` (FK → `users.id` RESTRICT), `occurred_at` (INDEX), timestamps.

### `journal_entries`
- `id`, `financial_transaction_id` (FK RESTRICT, INDEX), `financial_account_id` (FK RESTRICT, INDEX), `entry_type` (`debit`/`credit`), `amount` (`BIGINT`, CHECK `> 0`), `created_at`.

### `interest_accruals`
- `id`, `family_id`, `savings_account_id` (FK RESTRICT, INDEX), `financial_transaction_id` (nullable FK RESTRICT), `period_start`, `period_end`, `principal_amount` (`BIGINT`), `annual_interest_rate` (`DECIMAL(8,6)`), `raw_interest` (`DECIMAL(20,10)`), `interest_amount` (`BIGINT`), `remainder_after` (`DECIMAL(20,10)`), `status`, `idempotency_key` (`UNIQUE`), `created_at`.

### `transaction_reversals`
- `id`, `family_id`, `original_transaction_id` (UNIQUE, FK RESTRICT), `reversal_transaction_id` (UNIQUE, FK RESTRICT), `reason`, `created_by`, `created_at`.

### `allowance_schedules`
- `id`, `family_id`, `player_id`, `amount` (`BIGINT`, CHECK `> 0`), `frequency` (`weekly`/`monthly`), `weekday` (1–7 nullable), `day_of_month` (1–28/31 nullable), `starts_at`, `ends_at` (nullable), `next_run_at` (INDEX), `status` (`active`/`paused`/`completed`), `created_by`, timestamps.

### `allowance_payments`
- `id`, `family_id`, `allowance_schedule_id` (nullable FK RESTRICT), `player_id`, `financial_transaction_id` (UNIQUE, FK RESTRICT), `scheduled_for` (nullable `DATE`), `amount` (`BIGINT`, CHECK `> 0`), `status`, `created_at`.
- Constraint: `UNIQUE (allowance_schedule_id, scheduled_for)` (MySQL mengizinkan multiple `NULL` untuk pembayaran manual).

### `financial_products`, `interest_rate_rules`, `family_economic_settings`, `economic_events`
- Menyimpan konfigurasi suku bunga default (savings 3%, deposit 7/14/30/60 hari: 2%/3%/5%/6%), aturan ekonomi lokal per keluarga, dan catatan event ekonomi.

---

## 3. Learning (Fase 4)
- `learning_categories`: `id`, `title`, `slug` (UNIQUE), `description`, `icon`, `sort_order`, `is_published`, timestamps.
- `learning_modules`: `id`, `category_id`, `title`, `slug` (UNIQUE), `summary`, `difficulty`, `sort_order`, `is_published`, timestamps.
- `learning_lessons`: `id`, `module_id`, `title`, `content_type` (`article`/`illustrated`/`interactive`), `body`, `media_path`, `estimated_minutes`, `sort_order`, `is_published`, timestamps.
- `learning_progress`: `id`, `family_id`, `player_id`, `lesson_id`, `status` (`in_progress`/`completed`), `completed_at`, `UNIQUE (player_id, lesson_id)`.
- `quizzes`, `quiz_questions`, `quiz_attempts`, `quiz_answers`: mendukung pilihan ganda, validasi jawaban server-side, skor, durasi, dan nomor percobaan.

---

## 4. Gamification, Quest & Leaderboard (Fase 5)
- `xp_transactions`: `id`, `family_id`, `player_id`, `source_type`, `source_id`, `amount` (`INT`), `reason`, `idempotency_key` (UNIQUE), `created_by` (nullable), `created_at` (append-only).
- `level_thresholds` / config: ambang level 1–8 dapat diatur admin.
- `quests`: template misi harian/mingguan/khusus (`code`, `frequency`, `rule_type`, `rule_config` JSON, `xp_reward`, `vrp_reward`, `is_active`).
- `player_quests`: `id`, `family_id`, `player_id`, `quest_id`, `period_key` (mis. `2026-12-26` atau `2026-W52`), `progress_value`, `target_value`, `status`, `completed_at`, `rewarded_at`, `UNIQUE (player_id, quest_id, period_key)`.
- `achievements`, `player_achievements`: `UNIQUE (player_id, achievement_id)`.
- `leaderboard_categories`, `leaderboard_snapshots`, `leaderboard_entries`: terikat `family_id` dan `snapshot_date`.

---

## 5. Kebijakan Indeks & Integritas
- Setiap tabel data keluarga memiliki kolom `family_id` terindeks.
- Semua nominal uang memiliki check constraint `>= 0` (saldo) atau `> 0` (jumlah transaksi/pokok).
- Tidak ada cascade delete pada riwayat transaksi, jurnal, pembayaran uang saku, maupun XP ledger.
- Nonaktif akun memakai kolom `status = 'inactive'`, bukan penghapusan baris.
