# Panduan Penggunaan — FinQuest Kids (MVP v1.0)

FinQuest Kids adalah aplikasi web belajar literasi keuangan untuk anak usia 11–13 tahun. Seluruh transaksi memakai **mata uang simulasi `VRp`** (bukan uang sungguhan) dan setiap keluarga memiliki dunia sendiri (**Family World**) yang terisolasi dari keluarga lain.

- Zona waktu operasional: **WIB (`Asia/Jakarta`)** (waktu disimpan di server dalam UTC).
- Semua angka `VRp` berupa bilangan bulat (tanpa desimal/sen).
- Aplikasi berjalan dengan tiga peran: **Orang Tua**, **Anak (Pemain)**, dan **Platform Admin**.

---

## 1. Menjalankan Aplikasi di Komputer Lokal

Dari folder proyek `C:\laragon\www\finquest`, pastikan MySQL 8.4 berjalan, lalu buka **3 terminal terpisah**:

```powershell
# Terminal 1: Web server
php artisan serve

# Terminal 2: Penjadwal otomatis (uang saku terjadwal, bunga, deposito, misi, peringkat)
php artisan schedule:work

# Terminal 3: Pemroses antrean background (database queue)
php artisan queue:work
```

Buka alamat yang ditampilkan oleh `php artisan serve` (umumnya `http://127.0.0.1:8000`).

> **Catatan:** Tanpa `schedule:work` dan `queue:work`, jadwal uang saku otomatis, akrual bunga tabungan harian, pencairan deposito jatuh tempo, reset misi, dan pembaruan peringkat harian tidak akan berjalan otomatis.

---

## 2. Panduan Orang Tua

### 2.1 Mendaftar & Masuk
1. Buka `/register` dan isi nama, email, kata sandi (minimal 8 karakter), serta centang persetujuan orang tua.
2. **Tidak perlu verifikasi email**: setelah mendaftar, akun langsung aktif dan diarahkan ke halaman pembuatan **Family World**.
3. Untuk masuk kembali di kemudian hari, gunakan `/login` dengan email dan kata sandi. Bila lupa kata sandi, gunakan tautan **Lupa kata sandi?** (`/forgot-password`).

### 2.2 Membuat Family World
1. Pada halaman onboarding (`/parent/onboarding/family`), masukkan nama keluarga (contoh: `Keluarga Pratama`) dan zona waktu.
2. Sistem otomatis membuat **Kode Keluarga** unik berformat `FQ-XXXX` (contoh: `FQ-8K4M`).
3. Kode ini ditampilkan di menu **Ringkasan** (`/parent/dashboard`) dan **Keluarga** (`/parent/family`) lengkap dengan tombol **Salin Kode**.

### 2.3 Membuat & Mengelola Akun Anak (Tanpa Email)
1. Buka menu **Akun Anak** (`/parent/players`).
2. Tambahkan akun anak dengan mengisi:
   - **Nama tampilan** (nama panggilan yang muncul di game).
   - **Username** (3–50 karakter; hanya huruf, angka, titik `.`, strip `-`, atau garis bawah `_`; unik di dalam satu keluarga).
   - **PIN / kata sandi** (4–32 karakter).
   - **Avatar** awal dan centang persetujuan orang tua.
3. Di **Ringkasan**, gunakan tombol salin info login untuk membagikan **Kode Keluarga + Username** kepada anak.
4. Untuk mereset PIN anak, mengganti nama tampilan, atau menonaktifkan akun sementara, buka detail anak di **Akun Anak** → pilih anak (`/parent/players/{id}`).

### 2.4 Memberi Uang Saku Virtual (`VRp`)
Buka menu **Uang Saku** (`/parent/allowances`), atau klik tautan cepat **Beri Uang Saku** dari kartu anak di **Ringkasan**.

- **Uang saku manual:** pilih anak, isi nominal bilangan bulat (`VRp1`–`VRp100.000.000`) dan catatan, lalu kirim. Saldo dompet anak langsung bertambah.
- **Jadwal otomatis:** pilih frekuensi **Mingguan** (hari 1–7, Senin–Minggu) atau **Bulanan** (tanggal 1–31; tanggal 31 otomatis menyesuaikan akhir bulan seperti 28/29 Februari). Perubahan jadwal berlaku untuk periode berikutnya tanpa mengubah riwayat pembayaran sebelumnya.
- **Koreksi transaksi (Reversal):** transaksi keuangan bersifat *append-only* (tidak bisa dihapus/diedit). Jika salah nominal, gunakan aksi **Reversal** untuk membuat jurnal pembalik yang menyeimbangkan ledger secara utuh.

### 2.5 Membuat Hadiah Kesepakatan Orang Tua
Fitur ini menghubungkan target di aplikasi dengan hadiah nyata di rumah yang disepakati bersama anak (contoh: buku cerita, waktu main tambahan, atau jajanan favorit).

1. Buka menu **Hadiah** (`/parent/rewards`).
2. Pilih anak, isi judul & deskripsi hadiah, lalu pilih jenis target:
   - **Saldo tabungan** (`VRp`),
   - **Total XP**, atau
   - **Jumlah pelajaran selesai**.
3. Anak langsung menerima notifikasi dan dapat memantau progresnya di halaman **Beranda**.
4. Setelah target tercapai dan hadiah sudah diberikan di dunia nyata, klik tandai sudah diberikan.

### 2.6 Memantau Perkembangan, Ekonomi & Notifikasi
- **Ringkasan (`/parent/dashboard`):** kartu progres setiap anak dan daftar aktivitas terbaru berbahasa Indonesia.
- **Detail Anak (`/parent/players/{id}`):** saldo dompet/tabungan/deposito, progres belajar, misi aktif, dan badge.
- **Laporan (`/parent/reports`):** ringkasan keluarga beserta grafik komposisi aset.
- **Ekonomi (`/parent/settings/economy`):** pengaturan ekonomi lokal khusus keluarga Anda (tidak memengaruhi keluarga lain).
- **Notif (`/parent/notifications`):** pemberitahuan otomatis saat anak menyelesaikan modul, lulus kuis, atau ketika deposito anak jatuh tempo.

---

## 3. Panduan Anak (Pemain)

### 3.1 Cara Masuk
1. Buka `/child/login`.
2. Masukkan **Kode Keluarga** (`FQ-XXXX`), **Username**, dan **PIN/kata sandi** dari orang tua.
3. Setelah masuk, kamu langsung diarahkan ke **Peta Dunia** (`/play/world`).

### 3.2 Navigasi & Peta Dunia
Navbar atas diringkas menjadi 5 menu utama: **Peta**, **Beranda**, **FinBank**, **Belajar**, dan **Misi**, ditambah tombol **Notif** dan dropdown **Akun** (berisi **Pencapaian (Badge)**, **Peringkat Keluarga**, **Profil & Avatar**, dan **Keluar**).

Pada **Peta Dunia**, terdapat **6 bangunan aktif**:

| Bangunan | Fungsi |
|---|---|
| **My Home** (`/play/home`) | Ringkasan saldo, bar progres XP ke level berikutnya, target tabungan, dan hadiah kesepakatan orang tua. |
| **FinBank** (`/play/finbank`) | Dompet utama, Tabungan Pintar berbunga, Deposito berjangka, riwayat transaksi, dan laporan grafik. |
| **Knowledge Center** (`/play/learning`) | Kategori, modul, pelajaran, tantangan praktik, dan kuis literasi keuangan. |
| **Quest Center** (`/play/quests`) | Misi harian, mingguan, dan spesial beserta tombol klaim hadiah `XP`/`VRp`. |
| **Achievement Hall** (`/play/achievements`) | Koleksi badge yang sudah terbuka dan riwayat perolehan XP. |
| **Community Hall** (`/play/leaderboard`) | Peringkat internal khusus anggota keluarga sendiri. |

### 3.3 Menggunakan FinBank
- **Dompet (`/play/finbank/wallet`):** tempat menerima uang saku dari orang tua dan melihat saldo siap pakai.
- **Tabungan Pintar (`/play/finbank/savings`):**
  - Pindahkan `VRp` dari Dompet ke Tabungan (atau sebaliknya) memakai tombol preset nominal cepat atau **Semua Saldo**.
  - Suku bunga bawaan **3% per tahun**, dihitung harian (metode ACT/365) dengan sisa pecahan disimpan agar tidak hilang dan ditambahkan begitu mencapai minimal `VRp1`.
  - Buat **Target Tabungan Pribadi** (minimal `VRp1.000`) untuk memantau progres impianmu.
  - Coba **Simulator Bunga "Bagaimana Jika?"** untuk melihat perkiraan bunga sesuai nominal dan durasi tabungan.
- **Deposito (`/play/finbank/deposits`):**
  - Kunci dana selama tenor pilihan untuk melatih komitmen tujuan (dana tidak bisa ditarik sebelum jatuh tempo).
  - Suku bunga dikunci saat deposito dibuka (*snapshot*). Saat jatuh tempo, pokok + bunga otomatis cair ke Dompet.

| Produk | Tenor | Minimal Setor | Suku Bunga Bawaan / Tahun |
|---|---|---|---|
| Tabungan Pintar | Fleksibel | `VRp1.000` | 3% |
| Deposito 7 Hari | 7 hari | `VRp10.000` | 2% |
| Deposito 14 Hari | 14 hari | `VRp10.000` | 3% |
| Deposito 30 Hari | 30 hari | `VRp25.000` | 5% |
| Deposito 60 Hari | 60 hari | `VRp50.000` | 6% |

*(Contoh hitungan bunga deposito: `VRp100.000 × 5% × 30/365 = VRp411`, dibulatkan *half-up*. Nilai suku bunga di atas adalah default seeder dan bisa disesuaikan Platform Admin untuk deposito baru.)*

- **Riwayat Transaksi (`/play/finbank/transactions`) & Laporan (`/play/finbank/report`):** daftar mutasi terpaginasi dan grafik perkembangan keuangan.

### 3.4 Belajar & Misi
- **Pelajaran:** buka **Belajar**, pilih modul, baca materi, lalu tandai selesai untuk mendapat XP (XP per pelajaran hanya diberikan sekali). Materi bertipe ilustrasi/interaktif menyertakan kartu **Tantangan Praktik Langsung**.
- **Kuis:** dikoreksi otomatis di server dengan batas percobaan. Bila lulus, kamu langsung melihat pesan **+XP**, kenaikan level, atau badge baru. Bila batas percobaan habis, gunakan tombol **Lihat Pembahasan Percobaan Terakhir** untuk mempelajari jawaban yang benar.
- **Misi:** setelah syarat misi terpenuhi, buka **Misi** dan klik **Klaim** untuk menerima hadiah XP (dan bonus `VRp` untuk misi tertentu seperti deposito pertama: `+40 XP` + `VRp5.000`).
- **Notifikasi:** saat uang saku masuk (`allowance_received`), kamu bisa langsung klik tombol **Tabung Sebagian** agar segera menuju Tabungan Pintar.

### 3.5 Level, Badge & Peringkat Keluarga
Rentang level bawaan:

| Level | Minimal XP | Gelar |
|---|---|---|
| 1 | 0 | Pemula |
| 2 | 100 | Penjelajah |
| 3 | 300 | Penabung Cermat |
| 4 | 600 | Perencana Muda |
| 5 | 1.000 | Ahli Anggaran |
| 6 | 1.500 | Kapten Tabung |
| 7 | 2.500 | Strategis Finansial |
| 8 | 4.000 | Master FinQuest |

Kategori **Peringkat Keluarga** (`/play/leaderboard`, hanya dibandingkan dengan saudara satu keluarga):
- **Finance Genius:** berdasarkan total XP dari belajar, kuis, dan misi.
- **Smart Saver:** proporsi setoran bersih tabungan + bunga dibanding total uang saku 30 hari terakhir (adil untuk nominal uang saku berbeda).
- **Wealth Champion:** total aset simulasi (`Dompet + Tabungan + Deposito Aktif`).

Untuk mengganti nama tampilan atau avatar, buka dropdown **Akun → Profil & Avatar** (`/play/profile`).

---

## 4. Panduan Platform Admin

Platform Admin masuk melalui `/login`. Pada lingkungan **non-produksi** (lokal/dev), `DatabaseSeeder` membuat akun default:
- **Email:** `admin@finquest.local`
- **Password:** `AdminFinQuest!2026`

*(Akun default ini tidak dibuat otomatis saat `APP_ENV=production`; di produksi gunakan akun admin khusus dengan kata sandi kuat.)*

Menu yang tersedia di panel Admin:

| Menu | Route | Fungsi |
|---|---|---|
| **Ringkasan** | `/admin/dashboard` | Statistik singkat platform. |
| **Pengguna** | `/admin/users` | Melihat dan mengubah status pengguna (`Aktif`, `Nonaktif`, `Ditangguhkan`). |
| **Keluarga** | `/admin/families` | Melihat daftar keluarga dan mengubah statusnya (`Aktif`, `Nonaktif`). |
| **Konten** | `/admin/learning` | Menambah kategori, modul, pelajaran, kuis, dan pertanyaan, serta aktif/nonaktif pelajaran. |
| **Misi & Badge** | `/admin/gamification` | Membuat & mengaktifkan/nonaktifkan misi dan badge, serta penyesuaian XP pemain. |
| **Ekonomi & XP** | `/admin/economy` | Mengatur produk keuangan, suku bunga default, aturan XP, dan batas level. |
| **Audit Log** | `/admin/audit-logs` | Riwayat aktivitas penting sistem secara terpaginasi (append-only). |

> Perubahan suku bunga default oleh Admin hanya berlaku untuk **deposito baru**; deposito yang sudah berjalan tetap memakai suku bunga saat dibuka.

---

## 5. Jadwal Otomatis & Pemeriksaan Ledger

Jadwal di [`routes/console.php`](../routes/console.php) (zona waktu `Asia/Jakarta`):

| Tugas | Waktu Jalan |
|---|---|
| Pembayaran uang saku terjadwal | Setiap menit |
| Reset misi harian | Setiap hari pukul `00:01 WIB` |
| Reset misi mingguan | Setiap Senin pukul `00:02 WIB` |
| Akrual bunga tabungan | Setiap hari pukul `00:05 WIB` |
| Pembaruan peringkat keluarga | Setiap hari pukul `00:15 WIB` |
| Pencairan deposito jatuh tempo | Setiap jam |

Untuk memverifikasi seluruh transaksi seimbang dan saldo dompet/tabungan/deposito cocok dengan ledger:

```powershell
php artisan finance:reconcile
```

---

## 6. Tanya Jawab & Pemecahan Masalah

- **Anak tidak bisa login:** Pastikan **Kode Keluarga** sesuai (`FQ-XXXX`), username tanpa spasi (huruf kecil/angka), PIN benar (min. 4 karakter), dan status akun anak **Aktif**.
- **Anak lupa PIN:** Orang tua dapat mereset PIN langsung melalui **Akun Anak → detail anak**.
- **Uang saku terjadwal belum masuk:** Pastikan `php artisan schedule:work` dan `php artisan queue:work` sedang berjalan, lalu cek jam server serta jadwal di menu **Uang Saku**.
- **Bunga tabungan masih `VRp0`:** Pada saldo kecil, bunga harian bisa kurang dari `VRp1`. Nilai pecahannya tidak hilang dan tersimpan sampai terkumpul `>= VRp1`.
- **Kuota percobaan kuis habis:** Gunakan tombol **Lihat Pembahasan Percobaan Terakhir** untuk mempelajari soal yang belum tepat.
- **Perbedaan data antar keluarga:** Setiap keluarga terisolasi penuh; membuka URL milik keluarga lain akan ditolak dengan halaman error Bahasa Indonesia (`403` atau `404`).
- **Ingin melihat panduan deployment server produksi?** Baca [`docs/deployment.md`](deployment.md).
