# Panduan Deploy CloudPanel (`https://yodi.my.id/money`) & Build APK Bubblewrap

Seluruh kode FinQuest Kids sudah disiapkan agar **berfungsi mulus di subfolder `/money`** (maupun di root `http://127.0.0.1:8000` saat pengembangan lokal):
- Gambar, logo, dan ikon memakai helper `assetUrl()` (`window.__FQ_BASE_PATH__`).
- `public/manifest.webmanifest` memakai URL relatif (`./`, `./icons/...`, `./play/...`).
- `public/sw.js` (`finquest-static-v3`) otomatis mendeteksi scope `/money/` dari `self.registration.scope`.
- `app.blade.php` memakai `asset()` untuk manifest, favicon, Apple Touch Icon, dan registrasi Service Worker.

---

## Bagian A — Deploy di CloudPanel (`https://yodi.my.id/money`)

### 1. Clone Project & Build di Server
Masuk SSH sebagai **site user** pemilik `yodi.my.id` di CloudPanel (mis. `yodi`):
```bash
cd /home/yodi/htdocs
git clone https://github.com/fakihAlim/finquest.git finquest
cd /home/yodi/htdocs/finquest
cp .env.example .env
composer install --no-dev --optimize-autoloader
npm ci && npm run build
php artisan key:generate
```

### 2. Buat Database MySQL 8 di CloudPanel
Di panel CloudPanel → **Sites → `yodi.my.id` → Databases → Add Database**:
- Buat database `finquest` dan user khusus (mis. `finquest_user`) dengan kata sandi kuat.

### 3. Konfigurasi `.env` Produksi
Sesuaikan baris penting berikut pada `/home/yodi/htdocs/finquest/.env`:
```dotenv
APP_NAME="FinQuest Kids"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://yodi.my.id/money
ASSET_URL=https://yodi.my.id/money
APP_LOCALE=id
APP_FALLBACK_LOCALE=id

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=finquest
DB_USERNAME=finquest_user
DB_PASSWORD=<password-kuat>

SESSION_DRIVER=database
SESSION_PATH=/money
SESSION_SECURE_COOKIE=true
QUEUE_CONNECTION=database
CACHE_STORE=database

MAIL_MAILER=smtp
MAIL_HOST=<smtp-host>
MAIL_PORT=587
MAIL_USERNAME=<smtp-user>
MAIL_PASSWORD=<smtp-pass>
MAIL_FROM_ADDRESS="noreply@yodi.my.id"
```
> Jika `yodi.my.id` berada di belakang **Cloudflare Proxy (oranye)**, aktifkan juga trust proxy di `bootstrap/app.php` (`$middleware->trustProxies(at: '*');`) agar deteksi HTTPS selalu akurat.

### 4. Migrasi, Seeder & Akun Admin Produksi
```bash
cd /home/yodi/htdocs/finquest
php artisan migrate --force
php artisan db:seed --class=FinancialFoundationSeeder --force
php artisan db:seed --class=LearningContentSeeder --force
php artisan db:seed --class=GamificationSeeder --force
php artisan config:cache && php artisan route:cache && php artisan view:cache
```
Buat akun Platform Admin produksi lewat `tinker` (`DatabaseSeeder` sengaja tidak membuat admin default saat `APP_ENV=production`):
```bash
php artisan tinker
```
```php
App\Models\User::create([
    'name' => 'Admin FinQuest',
    'email' => 'admin@yodi.my.id',
    'password' => 'GANTI_PASSWORD_KUAT_DISINI',
    'platform_role' => App\Domain\Identity\Enums\PlatformRole::Admin,
    'status' => App\Domain\Identity\Enums\AccountStatus::Active,
    'email_verified_at' => now(),
]);
```

### 5. Konfigurasi Nginx Vhost di CloudPanel
Buka CloudPanel → **Sites → `yodi.my.id` → Vhost**, lalu tambahkan blok berikut **di dalam `server { ... }` HTTPS** (sesuaikan user `yodi` dan versi socket PHP-FPM CloudPanel Anda, biasanya `127.0.0.1:17083` atau yang sudah dipakai di blok `php` Vhost tersebut):

```nginx
# 1) Digital Asset Links untuk Bubblewrap Android TWA (WAJIB di root origin yodi.my.id!)
location = /.well-known/assetlinks.json {
    alias /home/yodi/htdocs/finquest/public/.well-known/assetlinks.json;
    default_type application/json;
    add_header Cache-Control "public, max-age=3600";
}

# 2) Redirect /money ke /money/ agar URL relatif manifest.webmanifest selalu presisi
location = /money {
    return 301 https://$host/money/;
}

# 3) Aset statis FinQuest Kids di /money
location /money/ {
    alias /home/yodi/htdocs/finquest/public/;
    index index.php;
    try_files $uri $uri/ @finquest;

    location ~* \.webmanifest$ {
        default_type application/manifest+json;
        add_header Cache-Control "no-cache";
    }

    location = /money/sw.js {
        add_header Cache-Control "no-cache, no-store, must-revalidate";
        add_header Service-Worker-Allowed "/money/";
    }

    location ~ \.php$ {
        include fastcgi_params;
        fastcgi_pass 127.0.0.1:17083; # sesuaikan port PHP-FPM 8.3 di Vhost CloudPanel Anda
        fastcgi_param SCRIPT_FILENAME $request_filename;
        fastcgi_param SCRIPT_NAME /money/index.php;
        fastcgi_param REQUEST_URI $request_uri;
    }
}

location @finquest {
    rewrite ^/money/(.*)$ /money/index.php?/$1 last;
}
```
> Pastikan juga `ssl` Let's Encrypt aktif di CloudPanel → **SSL/TLS**.

Alternatif termudah jika suatu saat ingin memisahkan FinQuest Kids tanpa konfigurasi subfolder: buat **Subdomain Site PHP** baru di CloudPanel (mis. `money.yodi.my.id`) dan arahkan root ke `/home/yodi/htdocs/money.yodi.my.id/public`.

### 6. Cron & Queue Worker di CloudPanel
Di CloudPanel → **Sites → `yodi.my.id` → Cron Jobs**:
- `* * * * * cd /home/yodi/htdocs/finquest && php8.3 artisan schedule:run >> /dev/null 2>&1`
- `0 2 * * * cd /home/yodi/htdocs/finquest && php8.3 artisan finance:reconcile >> /home/yodi/logs/finquest-reconcile.log 2>&1`
- `30 2 * * * mysqldump --single-transaction -u finquest_user -p'<password>' finquest | gzip > /home/yodi/backups/finquest-$(date +\%F).sql.gz`

Pasang Supervisor untuk worker queue (`/etc/supervisor/conf.d/finquest-worker.conf`):
```ini
[program:finquest-worker]
command=php8.3 /home/yodi/htdocs/finquest/artisan queue:work database --sleep=3 --tries=3 --max-time=3600
autostart=true
autorestart=true
user=yodi
numprocs=1
redirect_stderr=true
stdout_logfile=/home/yodi/logs/finquest-worker.log
```

---

## Bagian B — Build APK Android via Bubblewrap (dari PC Windows Ini)

Prasyarat di PC lokal Anda yang **sudah terdeteksi terpasang**:
- Node.js `v22.14.0` & npm `11.4.2`
- **JDK 17** (`C:\Program Files\Microsoft\jdk-17.0.17.10-hotspot\`)
- **Android SDK** (`C:\Android` dengan `cmdline-tools` & `build-tools`)

File konfigurasi TWA sudah disiapkan di [`android-twa/twa-manifest.json`](../android-twa/twa-manifest.json) dengan:
- `packageId`: `id.my.yodi.finquest`
- `host`: `yodi.my.id`
- `startUrl`: `/money/`
- `webManifestUrl`: `https://yodi.my.id/money/manifest.webmanifest`

### Langkah Build APK (Setelah `https://yodi.my.id/money` Live!)
1. Instal Bubblewrap CLI (sekali saja):
   ```powershell
   npm install -g @bubblewrap/cli
   ```
2. Masuk ke folder `android-twa`:
   ```powershell
   Set-Location "C:\laragon\www\finquest\android-twa"
   bubblewrap doctor
   ```
3. Sinkronkan project Android & buat keystore (simpan password keystore dengan aman — **jangan commit `.keystore` ke Git**):
   ```powershell
   bubblewrap update
   bubblewrap build
   ```
   Output:
   - `app-release-signed.apk` (untuk uji langsung di HP Android)
   - `app-release-bundle.aab` (untuk upload ke Google Play Console bila rilis publik)

### 4. Hapus Bilah Alamat Browser (`assetlinks.json`)
Ambil SHA-256 fingerprint dari keystore:
```powershell
keytool -list -v -keystore "C:\laragon\www\finquest\android-twa\finquest-upload.keystore" -alias finquest
```
Buat file di server `/home/yodi/htdocs/finquest/public/.well-known/assetlinks.json` (otomatis terlayani di **`https://yodi.my.id/.well-known/assetlinks.json`** melalui blok Nginx di atas):
```json
[
  {
    "relation": ["delegate_permission/common.handle_all_urls"],
    "target": {
      "namespace": "android_app",
      "package_name": "id.my.yodi.finquest",
      "sha256_cert_fingerprints": [
        "AA:BB:CC:...:ZZ"
      ]
    }
  }
]
```
> **Penting:** Android selalu memverifikasi `assetlinks.json` di **root domain** (`https://yodi.my.id/.well-known/assetlinks.json`), bukan di `/money/.well-known/assetlinks.json`.

### 5. Verifikasi Akhir di HP Android
1. Pastikan `https://yodi.my.id/money/manifest.webmanifest`, `https://yodi.my.id/money/sw.js`, dan `https://yodi.my.id/.well-known/assetlinks.json` mengembalikan HTTP `200`.
2. Instal `app-release-signed.apk` ke HP Android.
3. Buka **FinQuest Kids** → pastikan tampil layar penuh **tanpa bilah URL Chrome**, ikon adaptif rapi, shortcut layar utama aktif, dan mode pesawat menampilkan halaman offline `offline.html`.
