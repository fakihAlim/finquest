# Persiapan Aplikasi Android (PWA & TWA) — FinQuest Kids

FinQuest Kids sekarang sudah **siap dipasang sebagai PWA (Progressive Web App)** di Android Chrome dan siap dilanjutkan ke tahap pembungkusan APK/AAB Play Store memakai **Trusted Web Activity (TWA / Bubblewrap)**.

## 1. File PWA yang Sudah Tersedia
- `public/manifest.webmanifest` — konfigurasi nama, tema `#0f5c5c`, mode `standalone`, shortcut ke **Peta Dunia**, **FinBank**, **Belajar & Kuis**, dan **Misi Harian**.
- `public/icons/` — ikon `icon-192.png`, `icon-512.png`, `icon-maskable-512.png` (adaptive icon Android), dan `apple-touch-icon.png` (`180x180`).
- `public/sw.js` — Service Worker aman:
  - Hanya melakukan cache aset statis (`/build/*`, `/images/*`, `/icons/*`, `/manifest.webmanifest`, `/offline.html`).
  - **Tidak pernah** menyimpan respons halaman terautentikasi (`/parent/*`, `/play/*`, `/admin/*`), request Inertia (`X-Inertia`), maupun mutasi keuangan (`POST`/`PATCH`/`DELETE`).
  - Menampilkan `public/offline.html` saat koneksi internet benar-benar terputus.
- `resources/js/composables/usePwaInstall.js` — menangkap event `beforeinstallprompt` di Android Chrome/Edge untuk tombol **"Pasang Aplikasi"** di dalam UI.
- `resources/js/composables/useMotion.js` — pengatur animasi `data-motion="on" | "reduced"` yang tersimpan di `localStorage` sehingga animasi tetap bisa dikendalikan pengguna.

## 2. Syarat Uji Coba di HP Android
- Di komputer lokal (`http://127.0.0.1:8000` atau `localhost`), Chrome mengizinkan Service Worker secara langsung.
- Untuk menguji di HP Android, sajikan aplikasi melalui **HTTPS** (mis. domain produksi dengan SSL Let's Encrypt atau tunnel HTTPS seperti Cloudflare Tunnel/ngrok saat pengujian internal).
- Setelah dibuka di Chrome Android: ketuk tombol **Pasang Aplikasi** (atau menu Chrome → **Tambahkan ke layar utama / Instal aplikasi**).

## 3. Tahap Berikutnya: Membuat APK / AAB Android (Google Play)
Setelah aplikasi berjalan di domain HTTPS produksi:

1. Instal Bubblewrap CLI (Node.js):
   ```bash
   npm install -g @bubblewrap/cli
   ```
2. Inisialisasi proyek TWA dari manifest produksi:
   ```bash
   bubblewrap init --manifest=https://domain-anda.com/manifest.webmanifest
   ```
3. Bangun paket Android (`.aab` untuk Play Store / `.apk` untuk uji lokal):
   ```bash
   bubblewrap build
   ```
4. Buat Digital Asset Links (`public/.well-known/assetlinks.json`) memakai SHA-256 fingerprint signing key agar bilah alamat Chrome menghilang sepenuhnya (layar penuh native).
5. Opsional pasca-MVP: tambahkan Web Push Notifications (VAPID) untuk pengingat uang saku, misi harian, dan deposito jatuh tempo di Android.
