# Panduan Deployment — FinQuest Kids (MVP v1.0)

Target lingkungan produksi: **Linux VPS (Ubuntu 22.04/24.04)**, **Nginx / CloudPanel**, **PHP 8.3+ (ekstensi `bcmath`, `pdo_mysql`, `mbstring`, `openssl`, `intl`, `curl`, `zip`, `gd`)**, **MySQL 8+**, **HTTPS (Let's Encrypt)**.

## 1. Persiapan Server & Aplikasi
```bash
git clone <repo-url> /var/www/finquest
cd /var/www/finquest
cp .env.example .env
composer install --no-dev --optimize-autoloader
npm ci && npm run build
php artisan key:generate
```

## 2. Konfigurasi `.env` Produksi
Pastikan nilai berikut terpasang:
```dotenv
APP_NAME="FinQuest Kids"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://domain-anda.id
APP_LOCALE=id
APP_FALLBACK_LOCALE=id

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=finquest
DB_USERNAME=finquest_user
DB_PASSWORD=<password-kuat>

SESSION_DRIVER=database
SESSION_SECURE_COOKIE=true
QUEUE_CONNECTION=database
CACHE_STORE=database

MAIL_MAILER=smtp
MAIL_HOST=<smtp-host>
MAIL_PORT=587
MAIL_USERNAME=<smtp-user>
MAIL_PASSWORD=<smtp-pass>
MAIL_FROM_ADDRESS="noreply@domain-anda.id"
```

## 3. Migrasi, Seeder & Cache Optimasi
```bash
php artisan migrate --force
php artisan db:seed --class=FinancialFoundationSeeder --force
php artisan db:seed --class=LearningContentSeeder --force
php artisan db:seed --class=GamificationSeeder --force
php artisan config:cache
php artisan route:cache
php artisan view:cache
```
> **Catatan akun admin produksi:** `DatabaseSeeder` sengaja tidak membuat akun admin default saat `APP_ENV=production`. Buat akun Platform Admin secara manual lewat `tinker` dengan kata sandi unik dan kuat.

## 4. Scheduler & Queue Worker
Tambahkan cron (`crontab -e`):
```cron
* * * * * cd /var/www/finquest && php artisan schedule:run >> /dev/null 2>&1
0 2 * * * cd /var/www/finquest && php artisan finance:reconcile >> /var/log/finquest-reconcile.log 2>&1
```

Konfigurasi Supervisor (`/etc/supervisor/conf.d/finquest-worker.conf`):
```ini
[program:finquest-worker]
process_name=%(program_name)s_%(process_num)02d
command=php /var/www/finquest/artisan queue:work database --sleep=3 --tries=3 --max-time=3600
autostart=true
autorestart=true
user=www-data
numprocs=1
redirect_stderr=true
stdout_logfile=/var/log/finquest-worker.log
```

## 5. Backup MySQL Harian
```cron
30 2 * * * mysqldump --single-transaction -u finquest_user -p'<password>' finquest | gzip > /var/backups/finquest-$(date +\%F).sql.gz
```
Uji pemulihan backup minimal sebulan sekali ke database terpisah.

## 6. Checklist Kepatuhan & Privasi Sebelum Peluncuran Publik
- [ ] Kebijakan privasi versi final ditinjau secara hukum (UU PDP Indonesia & perlindungan anak).
- [ ] Teks persetujuan orang tua pada form registrasi dan pembuatan akun anak sudah final.
- [ ] `APP_DEBUG=false`, HTTPS aktif, cookie `Secure`/`HttpOnly`/`SameSite=Lax` aktif.
- [ ] `php artisan finance:reconcile` berjalan harian dan dimonitor jika exit code != 0.
- [ ] `failed_jobs` dimonitor agar job uang saku, bunga tabungan, dan jatuh tempo deposito tidak terlewat.
- [ ] `MAIL_MAILER=smtp` aktif untuk fitur reset kata sandi orang tua.
