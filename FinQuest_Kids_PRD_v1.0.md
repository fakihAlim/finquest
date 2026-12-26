# Product Requirements Document (PRD)
# FinQuest Kids

**Versi:** 1.0  
**Tanggal:** 26 Desember 2026  
**Status:** Baseline untuk pengembangan MVP  
**Jenis Produk:** Aplikasi web edukasi literasi keuangan berbasis gamifikasi untuk anak usia 11–13 tahun

---

## 1. Ringkasan Produk

FinQuest Kids adalah aplikasi web edukasi literasi keuangan yang membantu anak memahami konsep uang, pendapatan, pengeluaran, tabungan, bunga, deposito, perencanaan keuangan, dan pengambilan keputusan melalui simulasi ekonomi virtual dan aktivitas pembelajaran berbasis permainan.

Anak berinteraksi dengan dunia virtual yang terdiri dari beberapa bangunan. Setiap bangunan menyediakan fungsi tertentu, seperti mengelola dompet, menabung, mengikuti pelajaran, menyelesaikan misi, dan melihat pencapaian.

Orang tua mengelola dunia keluarga, membuat akun anak, memberikan uang saku virtual, mengatur hadiah, serta memantau aktivitas belajar dan keuangan anak.

Setiap keluarga memiliki dunia dan data yang terpisah. Aplikasi menggunakan satu sistem terpusat, tetapi seluruh data keluarga wajib dibatasi berdasarkan identitas keluarga (`family_id`).

### 1.1 Tujuan Produk

1. Mengajarkan konsep literasi keuangan melalui praktik dan simulasi.
2. Membantu anak membangun kebiasaan menabung dan mengelola uang.
3. Menghubungkan aktivitas belajar dengan pengalaman mengelola keuangan virtual.
4. Memberikan alat bagi orang tua untuk mendampingi perkembangan literasi keuangan anak.
5. Menyediakan fondasi teknis yang dapat dikembangkan untuk penggunaan keluarga, komunitas, dan sekolah.

### 1.2 Prinsip Produk

- **Educational first:** permainan harus mendukung tujuan pembelajaran, bukan sekadar hiburan.
- **Safe by design:** pengalaman anak harus aman dan berada dalam pengawasan orang tua.
- **Family isolation:** setiap keluarga memiliki ruang data yang terpisah.
- **Financial integrity:** seluruh transaksi virtual tercatat dan dapat diaudit.
- **No real-money transaction in MVP:** uang virtual tidak dapat dicairkan, ditukar, atau digunakan untuk transaksi uang sungguhan.
- **Expandable:** arsitektur harus memungkinkan penambahan fitur tanpa membangun ulang sistem inti.

---

## 2. Ruang Lingkup Produk

### 2.1 Target Pengguna

| Pengguna | Deskripsi | Kebutuhan utama |
|---|---|---|
| Orang tua / Family Administrator | Pengelola dunia keluarga | Mengelola anak, uang saku, hadiah, pengaturan ekonomi, dan pemantauan |
| Anak / Player | Pengguna utama berusia 11–13 tahun | Belajar, mengelola uang virtual, menyelesaikan misi, dan memperoleh pencapaian |
| Platform Administrator | Pengelola aplikasi | Mengelola keluarga, pengguna, konten, konfigurasi, dan audit sistem |

### 2.2 Platform

- Aplikasi berbasis web.
- Responsif untuk desktop, tablet, dan ponsel.
- Bahasa utama: Bahasa Indonesia.
- Zona waktu operasional: `Asia/Jakarta`.
- Mata uang simulasi: Virtual Rupiah (`VRp`).
- Satu aplikasi dan satu basis data terpusat.
- Setiap keluarga memiliki satu Family World.

### 2.3 Batasan MVP

MVP mencakup:

- Registrasi dan autentikasi.
- Manajemen keluarga.
- Manajemen akun anak.
- Profil dan avatar anak.
- Peta dunia virtual 2D dengan bangunan yang dapat diklik.
- Dompet virtual.
- Pemberian uang saku manual dan terjadwal.
- Rekening tabungan virtual dengan bunga otomatis.
- Deposito virtual dengan tenor dan jatuh tempo.
- Riwayat transaksi dan laporan sederhana.
- Materi pembelajaran dan kuis.
- Misi/quest.
- XP, level, achievement, dan leaderboard keluarga.
- Dashboard orang tua.
- Panel administrator.
- Audit log dan notifikasi dasar.

Tidak termasuk dalam MVP:

- Pembayaran atau top-up uang sungguhan.
- Penarikan atau penukaran uang virtual menjadi uang sungguhan.
- Marketplace dengan pembelian uang sungguhan.
- Investasi saham, kripto, atau instrumen keuangan nyata.
- Pinjaman dan utang antar-anak.
- Chat terbuka atau komunikasi publik antar-anak.
- Dunia publik lintas keluarga.
- Aplikasi native Android/iOS.
- Pergerakan karakter real-time dalam peta.

---

## 3. Konsep Dunia Virtual

### 3.1 World Map

Anak masuk ke aplikasi melalui peta dunia 2D. Peta menampilkan bangunan yang menjadi pintu masuk ke fitur aplikasi.

Untuk MVP, peta dapat dibuat menggunakan SVG, HTML, dan CSS. Tidak diperlukan game engine atau mekanisme pergerakan karakter real-time.

### 3.2 Bangunan MVP

| Bangunan | Fungsi | Fitur |
|---|---|---|
| My Home | Ringkasan aktivitas anak | Saldo, XP, level, misi aktif, ringkasan tabungan |
| FinBank | Pengelolaan keuangan | Wallet, tabungan, deposito, transaksi, laporan |
| Knowledge Center | Pembelajaran | Kategori materi, modul, pelajaran, kuis |
| Quest Center | Misi pembelajaran | Misi harian, mingguan, dan misi khusus |
| Achievement Hall | Pencapaian | Badge, achievement, dan riwayat pencapaian |
| Community Hall | Kompetisi internal keluarga | Leaderboard antar-anak dalam satu keluarga |

Bangunan berikut disiapkan sebagai pengembangan lanjutan dan tidak perlu diaktifkan pada MVP:

- Marketplace.
- Investment Center.
- Business District.

### 3.3 Navigasi Anak

- World Map
- My Home
- FinBank
  - My Wallet
  - Savings Account
  - Time Deposit
  - Transaction History
  - Financial Report
- Knowledge Center
- Quest Center
- Achievement
- Leaderboard
- My Profile

Navigasi harus sederhana dan konsisten. Pengguna anak tidak boleh memperoleh akses ke menu administrasi orang tua atau administrator.

---

## 4. Kebutuhan Fungsional

### 4.1 Autentikasi dan Akun

**FR-AUTH-01:** Orang tua dapat membuat akun menggunakan alamat email dan kata sandi.

**FR-AUTH-02:** Sistem menyediakan verifikasi email atau mekanisme verifikasi akun yang sesuai.

**FR-AUTH-03:** Orang tua dapat login, logout, dan melakukan reset kata sandi.

**FR-AUTH-04:** Anak memiliki akun yang terhubung ke satu keluarga.

**FR-AUTH-05:** Akun anak dapat dibuat dan dikelola oleh orang tua.

**FR-AUTH-06:** Sistem menerapkan role-based access control untuk Parent, Child, dan Platform Admin.

**FR-AUTH-07:** Sistem harus mencegah akses lintas keluarga, termasuk melalui manipulasi URL, request API, atau parameter ID.

**FR-AUTH-08:** Mekanisme login anak harus sesuai usia dan tidak mengharuskan anak membagikan informasi pribadi yang tidak diperlukan.

### 4.2 Manajemen Keluarga

**FR-FAM-01:** Orang tua dapat membuat satu Family World.

**FR-FAM-02:** Satu keluarga dapat memiliki beberapa akun anak.

**FR-FAM-03:** Setiap akun anak hanya terhubung ke satu keluarga pada MVP.

**FR-FAM-04:** Orang tua dapat mengubah nama dan pengaturan dasar Family World.

**FR-FAM-05:** Orang tua dapat melihat daftar anak dan ringkasan aktivitas setiap anak.

**FR-FAM-06:** Semua data yang dimiliki keluarga harus memiliki keterkaitan yang dapat diverifikasi dengan `family_id`.

### 4.3 Profil dan Avatar Anak

**FR-PLAYER-01:** Anak dapat melihat dan mengubah nama tampilan yang diizinkan.

**FR-PLAYER-02:** Anak dapat memilih avatar dari daftar avatar yang disediakan.

**FR-PLAYER-03:** Sistem menyimpan XP, level, dan achievement setiap anak.

**FR-PLAYER-04:** Data profil tidak boleh menampilkan informasi pribadi anak kepada keluarga lain.

### 4.4 Dompet Virtual

**FR-WALLET-01:** Setiap anak memiliki satu dompet virtual utama.

**FR-WALLET-02:** Saldo dompet ditampilkan dalam VRp.

**FR-WALLET-03:** Anak dapat melihat riwayat transaksi dompet.

**FR-WALLET-04:** Anak tidak dapat membuat uang, mengubah saldo secara langsung, atau menghapus transaksi.

**FR-WALLET-05:** Semua perubahan saldo harus berasal dari transaksi yang tercatat pada ledger.

**FR-WALLET-06:** Sistem menampilkan sumber, tanggal, jumlah, dan keterangan transaksi.

**FR-WALLET-07:** Koreksi transaksi dilakukan melalui transaksi pembalik (reversal), bukan menghapus transaksi lama.

### 4.5 Uang Saku

**FR-ALLOW-01:** Orang tua dapat memberikan uang saku secara manual.

**FR-ALLOW-02:** Orang tua dapat membuat jadwal uang saku mingguan atau bulanan.

**FR-ALLOW-03:** Jadwal dapat memiliki nominal, penerima, frekuensi, tanggal mulai, dan tanggal berakhir opsional.

**FR-ALLOW-04:** Sistem memproses pembayaran uang saku secara otomatis sesuai jadwal.

**FR-ALLOW-05:** Setiap pembayaran uang saku hanya boleh diproses satu kali untuk satu periode jadwal.

**FR-ALLOW-06:** Orang tua dapat menonaktifkan atau mengubah jadwal untuk pembayaran berikutnya.

**FR-ALLOW-07:** Perubahan jadwal tidak boleh mengubah transaksi uang saku yang sudah berhasil diproses.

**FR-ALLOW-08:** Sistem mencatat pemberi, penerima, nominal, waktu, dan sumber pembayaran.

### 4.6 Rekening Tabungan

**FR-SAVE-01:** Anak dapat memindahkan saldo dari Wallet ke Savings Account.

**FR-SAVE-02:** Anak dapat menarik dana dari Savings Account ke Wallet.

**FR-SAVE-03:** Sistem menghitung bunga tabungan berdasarkan saldo dan waktu aktual.

**FR-SAVE-04:** Bunga tabungan diproses otomatis oleh scheduler.

**FR-SAVE-05:** Sistem menampilkan saldo pokok, bunga yang diperoleh, dan riwayat bunga.

**FR-SAVE-06:** Sistem harus menghitung bunga sampai waktu transaksi sebelum saldo tabungan berubah.

**FR-SAVE-07:** Proses bunga harus idempotent, sehingga pengulangan job tidak menggandakan bunga.

### 4.7 Deposito

**FR-DEP-01:** Anak dapat membuka deposito menggunakan dana dari Wallet atau sumber dana yang diizinkan.

**FR-DEP-02:** Sistem menyediakan pilihan tenor 7, 14, 30, dan 60 hari pada MVP.

**FR-DEP-03:** Sistem menampilkan nominal, tenor, suku bunga, tanggal jatuh tempo, dan estimasi bunga sebelum konfirmasi.

**FR-DEP-04:** Dana deposito terkunci sampai jatuh tempo.

**FR-DEP-05:** Sistem menghitung bunga menggunakan metode simple interest berdasarkan jumlah hari aktual.

**FR-DEP-06:** Pada saat jatuh tempo, sistem mengembalikan pokok dan bunga ke Wallet secara otomatis.

**FR-DEP-07:** Suku bunga dan ketentuan produk harus disimpan sebagai snapshot pada saat deposito dibuka.

**FR-DEP-08:** Perubahan suku bunga produk tidak boleh mengubah kontrak deposito yang sudah berjalan.

**FR-DEP-09:** Proses jatuh tempo harus idempotent.

### 4.8 Pembelajaran

**FR-LEARN-01:** Anak dapat melihat daftar kategori dan modul pembelajaran.

**FR-LEARN-02:** Setiap modul dapat berisi satu atau beberapa pelajaran.

**FR-LEARN-03:** Materi dapat berupa teks, gambar, ilustrasi, atau konten interaktif sederhana.

**FR-LEARN-04:** Anak dapat menandai pelajaran sebagai selesai sesuai aturan penyelesaian.

**FR-LEARN-05:** Anak dapat mengikuti kuis setelah atau selama mempelajari materi.

**FR-LEARN-06:** Sistem menyimpan jawaban, skor, waktu pengerjaan, dan jumlah percobaan.

**FR-LEARN-07:** Sistem mencegah pemberian XP berulang yang tidak sah dari aktivitas yang sama.

**FR-LEARN-08:** Orang tua dapat melihat kemajuan pembelajaran anak.

### 4.9 Quest atau Misi

**FR-QUEST-01:** Sistem menyediakan misi harian, mingguan, dan misi khusus.

**FR-QUEST-02:** Misi dapat terkait dengan aktivitas belajar, kuis, simulasi, atau kebiasaan menabung.

**FR-QUEST-03:** Setiap misi memiliki judul, deskripsi, aturan penyelesaian, periode aktif, dan hadiah.

**FR-QUEST-04:** Sistem mencatat status misi setiap anak.

**FR-QUEST-05:** Hadiah misi hanya diberikan satu kali untuk setiap penyelesaian yang valid.

**FR-QUEST-06:** Orang tua dapat melihat aktivitas misi anak.

### 4.10 XP, Level, dan Achievement

**FR-GAME-01:** XP diberikan berdasarkan aktivitas edukatif yang valid.

Contoh aturan awal:

| Aktivitas | XP |
|---|---:|
| Menyelesaikan pelajaran | 10 |
| Menyelesaikan kuis | 20 |
| Mendapat nilai sempurna | Tambahan 10 |
| Menyelesaikan simulasi keuangan | 25 |
| Menyelesaikan misi harian | 15 |
| Menyelesaikan misi mingguan | 50 |
| Menyelesaikan satu modul | 100 |

Nilai tersebut harus dapat dikonfigurasi oleh administrator.

**FR-GAME-02:** XP tidak dapat dibeli menggunakan saldo uang virtual.

**FR-GAME-03:** Setiap pemberian atau pengurangan XP harus tercatat dalam XP ledger.

**FR-GAME-04:** Sistem mencegah farming XP melalui pengulangan aktivitas yang sama.

**FR-GAME-05:** Level dihitung berdasarkan total XP yang diperoleh.

Contoh ambang level awal:

| Level | Total XP minimum |
|---|---:|
| 1 | 0 |
| 2 | 100 |
| 3 | 300 |
| 4 | 600 |
| 5 | 1.000 |
| 6 | 1.500 |
| 7 | 2.500 |
| 8 | 4.000 |

**FR-GAME-06:** Pengeluaran item kosmetik tidak mengurangi level.

**FR-GAME-07:** Achievement diberikan berdasarkan kriteria yang ditentukan dan hanya satu kali per anak untuk setiap achievement.

### 4.11 Leaderboard

**FR-LEADER-01:** Leaderboard MVP hanya menampilkan anak-anak dalam keluarga yang sama.

**FR-LEADER-02:** Sistem menyediakan kategori leaderboard yang tidak hanya didasarkan pada jumlah uang.

Kategori awal:

- Finance Genius: total XP.
- Smart Saver: konsistensi menabung dan pertumbuhan tabungan relatif terhadap uang saku.
- Wealth Champion: total aset virtual dikurangi kewajiban virtual.

**FR-LEADER-03:** Perhitungan Smart Saver harus mempertimbangkan proporsi terhadap uang saku agar tidak otomatis menguntungkan anak yang menerima uang saku lebih besar.

**FR-LEADER-04:** Snapshot leaderboard dibuat pada waktu yang konsisten.

**FR-LEADER-05:** Leaderboard tidak boleh memperlihatkan data anak dari keluarga lain.

### 4.12 Dashboard Orang Tua

Dashboard orang tua menampilkan:

- Jumlah anak dalam keluarga.
- Saldo Wallet dan Savings setiap anak.
- Total deposito aktif.
- Riwayat uang saku.
- Kemajuan pembelajaran.
- Misi yang telah dan belum diselesaikan.
- XP dan level.
- Ringkasan aktivitas terbaru.
- Notifikasi penting.

Orang tua dapat membuka detail setiap anak.

### 4.13 Panel Administrator

Administrator platform dapat:

- Mengelola akun pengguna.
- Melihat dan mengelola keluarga sesuai kewenangan.
- Mengelola kategori, modul, pelajaran, dan kuis.
- Mengelola template quest.
- Mengelola achievement dan aturan XP.
- Mengelola produk keuangan virtual dan suku bunga default.
- Mengelola konfigurasi sistem.
- Melihat audit log.
- Menonaktifkan akun atau keluarga sesuai prosedur.

Akses administrator harus dibatasi berdasarkan role dan dicatat dalam audit log.

---

## 5. Aturan Bisnis Keuangan

### 5.1 Karakter Uang Virtual

1. Mata uang simulasi menggunakan kode `VRp`.
2. Nilai disimpan sebagai bilangan bulat dalam satuan rupiah virtual.
3. Uang virtual tidak memiliki nilai tukar.
4. Uang virtual tidak dapat ditarik, ditransfer ke rekening bank, atau ditukar menjadi uang sungguhan.
5. Tidak ada transaksi pembayaran nyata pada MVP.
6. Antarmuka harus menyatakan bahwa saldo merupakan simulasi edukasi.

### 5.2 Penyimpanan Nilai

- Nominal uang disimpan menggunakan integer/BIGINT.
- Suku bunga dan nilai pecahan perhitungan disimpan menggunakan DECIMAL dengan presisi yang memadai.
- Jangan menggunakan tipe `FLOAT` atau `DOUBLE` untuk saldo uang.
- Semua perhitungan harus menggunakan aturan pembulatan yang konsisten.

### 5.3 Ledger dan Konsistensi Transaksi

Gunakan **double-entry ledger** sebagai sumber kebenaran transaksi keuangan.

Contoh pemberian uang saku sebesar VRp50.000:

| Akun | Debit | Kredit |
|---|---:|---:|
| Virtual Treasury | 50.000 | 0 |
| Child Wallet Liability | 0 | 50.000 |

Contoh pemindahan VRp20.000 dari Wallet ke Savings:

| Akun | Debit | Kredit |
|---|---:|---:|
| Child Wallet Liability | 20.000 | 0 |
| Child Savings Liability | 0 | 20.000 |

Ketentuan:

- Total debit harus sama dengan total kredit pada setiap transaksi.
- Setiap transaksi keuangan harus dibuat dalam database transaction.
- Gunakan row locking (`lockForUpdate`) saat saldo diperiksa dan diubah.
- Terapkan idempotency key untuk mencegah transaksi ganda.
- Transaksi yang sudah berhasil tidak boleh dihapus atau diedit langsung.
- Koreksi dilakukan menggunakan reversal transaction.
- Saldo cache boleh digunakan untuk performa, tetapi harus dapat direkonsiliasi dengan ledger.

### 5.4 Perhitungan Bunga Tabungan

Parameter awal yang dapat dikonfigurasi:

- Suku bunga contoh: 3% per tahun.
- Metode: ACT/365.
- Perhitungan berdasarkan waktu aktual.
- Bunga dikapitalisasi harian.
- Penarikan dan penambahan dana harus menutup periode akrual sebelumnya terlebih dahulu.

Rumus:

\[
I = P \times r \times \frac{t}{365}
\]

Keterangan:

- `I` = bunga.
- `P` = saldo pokok.
- `r` = suku bunga tahunan dalam bentuk desimal.
- `t` = jumlah hari aktual.

Ketentuan implementasi:

1. Simpan waktu akrual terakhir.
2. Hitung bunga dari waktu akrual terakhir sampai waktu proses.
3. Gunakan presisi desimal internal.
4. Terapkan pembulatan pada saat kapitalisasi sesuai kebijakan sistem.
5. Simpan sisa pecahan agar pembulatan harian tidak menghilangkan bunga secara sistematis.
6. Sebelum saldo berubah karena deposit atau penarikan, proses akrual sampai waktu transaksi.
7. Job harus dapat melakukan catch-up jika scheduler sempat tidak berjalan.

### 5.5 Perhitungan Bunga Deposito

Parameter awal:

| Tenor | Suku bunga contoh per tahun |
|---|---:|
| 7 hari | 2% |
| 14 hari | 3% |
| 30 hari | 5% |
| 60 hari | 6% |

Suku bunga tersebut hanya nilai awal untuk simulasi dan harus dapat dikonfigurasi.

Rumus:

\[
I = P \times r \times \frac{t}{365}
\]

Contoh:

- Pokok: VRp100.000.
- Bunga: 5% per tahun.
- Tenor: 30 hari.
- Bunga perkiraan: VRp411.
- Total saat jatuh tempo: VRp100.411.

Ketentuan:

- Gunakan tanggal/waktu pembukaan dan jatuh tempo yang tersimpan.
- Simpan suku bunga sebagai snapshot pada saat pembukaan.
- Dana tidak dapat ditarik sebelum jatuh tempo pada MVP.
- Pada jatuh tempo, pokok dan bunga dikreditkan ke Wallet.
- Job jatuh tempo harus idempotent dan aman dijalankan ulang.

### 5.6 Zona Waktu

- Simpan timestamp secara konsisten dalam UTC.
- Gunakan `Asia/Jakarta` untuk tampilan tanggal, jadwal, dan kalender operasional.
- Scheduler harus menggunakan zona waktu yang eksplisit.
- Aturan periode harian dan mingguan harus konsisten dengan zona waktu keluarga atau zona waktu aplikasi yang ditetapkan.

---

## 6. Aturan Gamifikasi

### 6.1 Pemberian XP

- XP hanya diberikan setelah aktivitas tervalidasi oleh backend.
- Jangan mempercayai nilai XP yang dikirim dari frontend.
- Aturan XP dikelola melalui konfigurasi atau tabel aturan.
- Setiap pemberian XP memiliki referensi aktivitas dan idempotency key.
- XP adjustment oleh administrator harus memiliki alasan dan audit log.

### 6.2 Level

- Level dihitung dari total XP yang diperoleh.
- Level tidak turun karena penggunaan item kosmetik.
- Perubahan konfigurasi ambang level harus mempertimbangkan konsistensi level pengguna yang sudah ada.

### 6.3 Pencegahan Penyalahgunaan

- Batasi XP dari aktivitas yang dapat diulang.
- Simpan jumlah percobaan kuis.
- Terapkan batas frekuensi untuk aktivitas tertentu jika diperlukan.
- Validasi penyelesaian quest di backend.
- Catat perubahan XP dan achievement dalam ledger terpisah.

---

## 7. Alur Pengguna Utama

### 7.1 Registrasi dan Membuat Family World

1. Orang tua membuka halaman registrasi.
2. Orang tua mengisi data akun yang diperlukan.
3. Sistem memverifikasi akun sesuai mekanisme yang ditetapkan.
4. Orang tua login.
5. Orang tua membuat Family World.
6. Sistem membuat identitas keluarga dan menghubungkan orang tua sebagai administrator keluarga.
7. Orang tua menambahkan akun anak.
8. Sistem membuat profil Player dan Wallet anak.
9. Orang tua memberikan saldo awal atau uang saku pertama.
10. Anak login dan masuk ke World Map.

### 7.2 Pemberian Uang Saku Manual

1. Orang tua membuka Dashboard.
2. Orang tua memilih anak.
3. Orang tua memilih menu Allowance.
4. Orang tua memasukkan nominal dan keterangan.
5. Sistem menampilkan ringkasan transaksi.
6. Orang tua mengonfirmasi.
7. Backend memvalidasi hak akses, nominal, dan idempotency key.
8. Sistem mencatat transaksi pada ledger.
9. Sistem memperbarui saldo.
10. Anak menerima notifikasi dan dapat melihat transaksi.

### 7.3 Pemberian Uang Saku Terjadwal

1. Orang tua memilih anak.
2. Orang tua menentukan nominal.
3. Orang tua memilih frekuensi mingguan atau bulanan.
4. Orang tua menentukan tanggal mulai dan tanggal berakhir opsional.
5. Sistem menyimpan jadwal.
6. Scheduler memeriksa jadwal yang jatuh tempo.
7. Sistem memproses pembayaran secara idempotent.
8. Sistem mencatat transaksi dan mengirim notifikasi.

### 7.4 Menabung

1. Anak membuka FinBank.
2. Anak memilih Savings Account.
3. Anak memasukkan nominal.
4. Sistem memeriksa saldo Wallet.
5. Sistem menghitung bunga tabungan sampai waktu transaksi.
6. Sistem memindahkan dana melalui ledger.
7. Sistem memperbarui saldo.
8. Anak melihat saldo dan riwayat tabungan.

### 7.5 Membuka Deposito

1. Anak membuka Time Deposit.
2. Anak memilih tenor.
3. Anak memasukkan nominal.
4. Sistem menampilkan bunga, tenor, dan estimasi hasil.
5. Anak mengonfirmasi.
6. Sistem memvalidasi saldo.
7. Sistem menyimpan kontrak deposito dan snapshot suku bunga.
8. Sistem memindahkan dana melalui ledger.
9. Pada jatuh tempo, scheduler memproses pokok dan bunga.
10. Dana dikembalikan ke Wallet dan riwayat diperbarui.

### 7.6 Mengikuti Pembelajaran

1. Anak membuka Knowledge Center.
2. Anak memilih kategori.
3. Anak memilih modul.
4. Anak membaca atau menyelesaikan materi.
5. Anak menyelesaikan kuis jika tersedia.
6. Backend mengevaluasi jawaban.
7. Sistem menyimpan progress dan skor.
8. Sistem memberikan XP sesuai aturan.
9. Sistem memeriksa pencapaian dan quest terkait.

### 7.7 Menyelesaikan Quest

1. Anak membuka Quest Center.
2. Anak melihat misi aktif.
3. Anak melakukan aktivitas yang diminta.
4. Backend memvalidasi penyelesaian.
5. Sistem mengubah status quest menjadi selesai.
6. Sistem memberikan XP atau hadiah satu kali.
7. Sistem memperbarui achievement jika kriterianya terpenuhi.

---

## 8. Struktur Menu

### 8.1 Menu Anak

```text
World Map
├── My Home
├── FinBank
│   ├── My Wallet
│   ├── Savings Account
│   ├── Time Deposit
│   ├── Transaction History
│   └── Financial Report
├── Knowledge Center
├── Quest Center
├── Achievement
├── Leaderboard
└── My Profile
```

### 8.2 Menu Orang Tua

```text
Dashboard
├── Family Management
├── Player Management
├── Allowance Management
├── Reward Management
├── Financial Monitoring
├── Learning Monitoring
├── Quest Management
├── Economy Settings
└── Reports
```

### 8.3 Menu Platform Administrator

```text
Dashboard
├── User Management
├── Family Management
├── Learning Content
├── Quiz Management
├── Quest Templates
├── Achievement Management
├── Economy Configuration
├── System Settings
└── Audit Logs
```

---

## 9. Persyaratan Nonfungsional

### 9.1 Keamanan

- Gunakan autentikasi yang aman dan penyimpanan password dengan hashing bawaan Laravel.
- Terapkan authorization pada setiap endpoint dan aksi sensitif.
- Gunakan Laravel Policies/Gates dan middleware sesuai kebutuhan.
- Semua query yang menyangkut data keluarga harus dibatasi dengan konteks keluarga dari sesi pengguna yang terautentikasi.
- Jangan mengandalkan `family_id` dari request frontend sebagai bukti kewenangan.
- Validasi input di backend.
- Lindungi aplikasi dari SQL injection, XSS, CSRF, IDOR, mass assignment, dan penyalahgunaan endpoint.
- Gunakan rate limiting pada login dan endpoint sensitif.
- Simpan audit log untuk aktivitas keuangan dan administrasi.
- Jangan menyimpan data pribadi anak yang tidak diperlukan.
- Jangan menyediakan chat publik pada MVP.

### 9.2 Privasi dan Perlindungan Anak

- Penggunaan akun anak harus berada dalam pengelolaan/persetujuan orang tua.
- Kumpulkan data seminimal mungkin.
- Jangan menampilkan email, nomor telepon, alamat, atau informasi pribadi anak kepada pengguna lain.
- Leaderboard hanya dalam keluarga pada MVP.
- Sediakan mekanisme penonaktifan akun anak.
- Evaluasi kepatuhan terhadap peraturan perlindungan data pribadi dan perlindungan anak di Indonesia sebelum peluncuran publik.
- Persetujuan orang tua dan kebijakan privasi harus disiapkan sebelum penggunaan di luar keluarga pengembang.

### 9.3 Kinerja

- Halaman utama dan peta harus dapat digunakan dengan lancar pada perangkat kelas menengah.
- Gunakan pagination untuk daftar transaksi dan data historis.
- Hindari query N+1 pada relasi Eloquent.
- Gunakan queue untuk pekerjaan yang tidak perlu diproses dalam request pengguna.
- Gunakan cache untuk data ringkasan yang aman di-cache.
- Proses scheduler harus efisien dan idempotent.

### 9.4 Keandalan

- Semua transaksi keuangan harus atomic.
- Kegagalan proses tidak boleh menyebabkan saldo tidak seimbang.
- Scheduler harus dapat melakukan catch-up setelah downtime.
- Sediakan logging dan mekanisme monitoring untuk job gagal.
- Sediakan proses rekonsiliasi saldo cache terhadap ledger.

### 9.5 Kemudahan Penggunaan

- Antarmuka sesuai usia 11–13 tahun, tidak terlalu kekanak-kanakan.
- Gunakan bahasa yang sederhana dan instruksi yang jelas.
- Informasi saldo, bunga, dan tanggal jatuh tempo harus mudah dipahami.
- Gunakan desain responsif.
- Peta virtual menggunakan ilustrasi 2D yang konsisten.
- Hindari animasi yang mengganggu keterbacaan.

---

## 10. Rekomendasi Arsitektur dan Teknologi

### 10.1 Arsitektur

Gunakan **Modular Monolith** untuk MVP. Satu aplikasi Laravel dengan pemisahan domain/modul yang jelas. Hindari microservices pada tahap awal karena kompleksitas operasionalnya tidak sebanding dengan kebutuhan MVP.

### 10.2 Stack yang Direkomendasikan

| Lapisan | Teknologi |
|---|---|
| Backend | Laravel |
| Frontend | Vue 3 + Inertia.js |
| Styling | Tailwind CSS |
| Database | MySQL 8 |
| Authentication | Laravel authentication stack |
| Authorization | Laravel Policies/Gates |
| Queue | Laravel Queue; Redis dapat ditambahkan |
| Scheduler | Laravel Scheduler |
| Grafik | Chart.js |
| World Map | SVG + HTML + CSS |
| Testing | Pest atau PHPUnit |
| Deployment | Linux VPS, Nginx/CloudPanel, HTTPS |

Versi framework dan dependensi harus menggunakan versi stabil yang masih mendapat dukungan keamanan pada saat implementasi. AI coding agent wajib memeriksa kompatibilitas versi sebelum memasang dependensi.

### 10.3 Modul Domain

- Identity & Access
- Family
- Player
- Finance
- Allowance
- Learning
- Gamification
- Quest
- Leaderboard
- Notification
- Administration
- Audit

### 10.4 Struktur Folder Konseptual

```text
app/
├── Domain/
│   ├── Family/
│   ├── Player/
│   ├── Finance/
│   │   ├── Actions/
│   │   ├── Services/
│   │   ├── Models/
│   │   └── Exceptions/
│   ├── Allowance/
│   ├── Learning/
│   ├── Gamification/
│   ├── Quest/
│   ├── Leaderboard/
│   └── Notification/
├── Http/
│   ├── Controllers/
│   ├── Middleware/
│   ├── Requests/
│   └── Resources/
├── Jobs/
├── Policies/
└── Providers/

database/
├── migrations/
├── seeders/
└── factories/

resources/
├── js/
│   ├── components/
│   ├── layouts/
│   ├── pages/
│   │   ├── parent/
│   │   ├── child/
│   │   ├── admin/
│   │   ├── finance/
│   │   ├── learning/
│   │   └── world-map/
│   └── ...
└── css/

routes/
├── web.php
└── api.php

tests/
├── Feature/
├── Unit/
└── Integration/
```

Struktur akhir boleh disesuaikan dengan konvensi Laravel, tetapi pemisahan domain dan tanggung jawab harus dipertahankan.

---

## 11. Desain Basis Data

Desain berikut merupakan kebutuhan entitas minimum. AI coding agent harus menghasilkan ERD dan migration berdasarkan relasi serta constraint yang dijelaskan. Kolom tambahan teknis seperti timestamps, soft deletes (jika sesuai), dan indeks dapat ditambahkan dengan alasan yang jelas.

### 11.1 Identity dan Family

#### `users`

Menyimpan akun autentikasi.

Kolom minimum:

- `id`
- `name`
- `email` (unique)
- `password`
- `email_verified_at`
- `status`
- `last_login_at`
- `created_at`
- `updated_at`

#### `families`

Menyimpan Family World.

Kolom minimum:

- `id`
- `name`
- `slug` (unique jika digunakan untuk URL)
- `created_by`
- `timezone`
- `status`
- `created_at`
- `updated_at`

#### `family_members`

Menghubungkan user dengan keluarga dan role keluarga.

Kolom minimum:

- `id`
- `family_id`
- `user_id`
- `role` (parent/child)
- `status`
- `joined_at`
- `created_at`
- `updated_at`

Constraint: kombinasi `family_id` dan `user_id` harus unik.

#### `player_profiles`

Profil khusus anak.

Kolom minimum:

- `id`
- `family_id`
- `user_id`
- `display_name`
- `avatar_key`
- `date_of_birth` (opsional; hindari jika tidak dibutuhkan)
- `total_xp`
- `current_level`
- `status`
- `created_at`
- `updated_at`

### 11.2 Finance

#### `financial_accounts`

Mewakili akun dalam ledger.

Kolom minimum:

- `id`
- `family_id` (nullable untuk akun sistem)
- `owner_type`
- `owner_id`
- `account_code`
- `account_name`
- `account_type`
- `normal_balance`
- `status`
- `created_at`
- `updated_at`

#### `wallets`

Kolom minimum:

- `id`
- `family_id`
- `player_id`
- `financial_account_id`
- `cached_balance`
- `status`
- `created_at`
- `updated_at`

#### `savings_accounts`

Kolom minimum:

- `id`
- `family_id`
- `player_id`
- `financial_account_id`
- `interest_rate`
- `last_accrued_at`
- `fractional_interest_remainder`
- `cached_balance`
- `status`
- `created_at`
- `updated_at`

#### `deposits`

Kolom minimum:

- `id`
- `family_id`
- `player_id`
- `financial_account_id`
- `principal_amount`
- `annual_interest_rate`
- `tenor_days`
- `opened_at`
- `maturity_at`
- `projected_interest`
- `actual_interest`
- `status`
- `matured_at`
- `created_at`
- `updated_at`

#### `financial_transactions`

Header transaksi keuangan.

Kolom minimum:

- `id`
- `family_id`
- `transaction_number` (unique sesuai strategi penomoran)
- `transaction_type`
- `source_type`
- `source_id`
- `description`
- `status`
- `idempotency_key`
- `created_by`
- `occurred_at`
- `created_at`
- `updated_at`

Constraint: idempotency key harus unik dalam ruang lingkup yang ditetapkan.

#### `journal_entries`

Baris debit/kredit untuk setiap transaksi.

Kolom minimum:

- `id`
- `financial_transaction_id`
- `financial_account_id`
- `entry_type` (debit/credit)
- `amount`
- `created_at`

Validasi bahwa total debit sama dengan total kredit harus dilakukan dalam service transaksi dan diuji secara menyeluruh.

#### `interest_accruals`

Kolom minimum:

- `id`
- `family_id`
- `savings_account_id`
- `period_start`
- `period_end`
- `principal_amount`
- `annual_interest_rate`
- `interest_amount`
- `status`
- `idempotency_key`
- `created_at`

#### `transaction_reversals`

Kolom minimum:

- `id`
- `family_id`
- `original_transaction_id`
- `reversal_transaction_id`
- `reason`
- `created_by`
- `created_at`

### 11.3 Allowance

#### `allowance_schedules`

Kolom minimum:

- `id`
- `family_id`
- `player_id`
- `amount`
- `frequency` (weekly/monthly)
- `weekday` (nullable)
- `day_of_month` (nullable)
- `starts_at`
- `ends_at` (nullable)
- `next_run_at`
- `status`
- `created_by`
- `created_at`
- `updated_at`

#### `allowance_payments`

Kolom minimum:

- `id`
- `family_id`
- `allowance_schedule_id` (nullable untuk pembayaran manual)
- `player_id`
- `financial_transaction_id`
- `scheduled_for` (nullable untuk pembayaran manual)
- `amount`
- `status`
- `created_at`

Pembayaran terjadwal harus memiliki constraint unik yang mencegah pembayaran ganda untuk jadwal dan periode yang sama.

### 11.4 Learning

Entitas minimum:

- `learning_categories`
- `learning_modules`
- `learning_lessons`
- `learning_progress`
- `quizzes`
- `quiz_questions`
- `quiz_attempts`
- `quiz_answers`

Setiap konten harus memiliki status publikasi, urutan tampilan, dan metadata yang diperlukan.

Progress dan attempt harus terhubung ke player dan konten terkait. Pastikan query akses selalu dibatasi oleh keluarga pemilik player.

### 11.5 Gamification dan Quest

Entitas minimum:

- `quests`
- `player_quests`
- `xp_transactions`
- `achievements`
- `player_achievements`
- `avatar_items`
- `player_items`

`xp_transactions` harus menyimpan sumber aktivitas, jumlah XP, alasan, waktu, dan idempotency key.

### 11.6 Leaderboard

Entitas minimum:

- `leaderboard_categories`
- `leaderboard_snapshots`
- `leaderboard_entries`

Snapshot harus mencatat waktu perhitungan, kategori, keluarga, player, dan nilai hasil perhitungan.

### 11.7 Economy dan System

Entitas minimum:

- `financial_products`
- `interest_rate_rules`
- `family_economic_settings`
- `economic_events`
- `notifications`
- `audit_logs`
- `user_consents`
- `login_sessions` jika tidak menggunakan session driver bawaan yang memadai.

### 11.8 Constraint dan Indeks

Minimal:

- Foreign key pada seluruh relasi penting.
- Unique email pada users.
- Unique membership keluarga-user.
- Unique player untuk wallet utama.
- Unique idempotency key pada transaksi dan proses terjadwal sesuai scope.
- Index pada `family_id`, `player_id`, `status`, `occurred_at`, dan kolom pencarian yang sering digunakan.
- Check constraint untuk nominal positif jika didukung versi database.
- Status transaksi menggunakan nilai yang tervalidasi.
- Hindari cascade delete pada ledger dan transaksi keuangan.
- Penghapusan akun tidak boleh menghapus catatan transaksi keuangan.

---

## 12. Scheduler dan Background Jobs

Job minimum:

| Job | Frekuensi | Tujuan |
|---|---|---|
| ProcessAllowance | Setiap menit atau sesuai kebutuhan | Memproses uang saku terjadwal |
| AccrueSavingsInterest | Harian | Mengakru bunga tabungan |
| ProcessDepositMaturity | Setiap jam | Memproses deposito jatuh tempo |
| GenerateLeaderboard | Harian | Membuat snapshot leaderboard |
| ResetDailyQuests | Harian | Memulai periode misi harian |
| ResetWeeklyQuests | Mingguan | Memulai periode misi mingguan |

Ketentuan:

- Semua job harus idempotent.
- Job harus menggunakan lock atau mekanisme pencegah eksekusi bersamaan.
- Job gagal harus tercatat dan dapat dicoba ulang.
- Job bunga harus mendukung catch-up.
- Zona waktu harus ditetapkan secara eksplisit.
- Jangan mengandalkan scheduler untuk menjamin satu kali eksekusi; gunakan constraint database dan idempotency.

---

## 13. API dan Backend Design

Gunakan pola request validation, authorization, service/action, dan resource response.

Kelompok endpoint yang diperlukan:

### Authentication
- Registrasi orang tua.
- Login/logout.
- Reset password.
- Verifikasi akun.

### Family
- Membuat dan memperbarui Family World.
- Melihat detail keluarga.
- Mengelola anggota keluarga.

### Player
- Membuat akun anak.
- Melihat dan memperbarui profil anak.
- Memilih avatar.

### Finance
- Melihat saldo dan akun.
- Melihat riwayat transaksi.
- Memberikan uang saku.
- Memindahkan dana Wallet ke Savings.
- Menarik dana Savings ke Wallet.
- Membuka deposito.
- Melihat detail deposito dan jatuh tempo.

### Learning
- Melihat kategori, modul, dan pelajaran.
- Menyelesaikan pelajaran.
- Memulai kuis.
- Mengirim jawaban kuis.
- Melihat hasil dan progress.

### Gamification
- Melihat XP dan level.
- Melihat achievement.
- Melihat quest.
- Mengklaim atau menyelesaikan quest jika aturan mengharuskannya.
- Melihat leaderboard keluarga.

### Administration
- Mengelola konten.
- Mengelola aturan ekonomi.
- Mengelola quest dan achievement.
- Melihat audit log.

Jangan menempatkan logika keuangan pada controller. Controller hanya menangani HTTP request/response dan memanggil action/service domain.

---

## 14. Aturan Implementasi Backend

1. Semua operasi keuangan menggunakan `DB::transaction()`.
2. Gunakan `lockForUpdate()` pada akun yang saldonya akan berubah.
3. Validasi kepemilikan akun dan keluarga di backend.
4. Gunakan idempotency key untuk operasi yang dapat terkirim ulang.
5. Jangan mempercayai nominal, saldo, bunga, XP, level, atau status penyelesaian yang dikirim frontend.
6. Hitung seluruh nilai kritis di backend.
7. Jangan menghapus transaksi atau journal entry.
8. Pisahkan financial ledger dari XP ledger.
9. Gunakan service/action untuk proses bisnis.
10. Gunakan Form Request untuk validasi input.
11. Gunakan Policy/Gate untuk authorization.
12. Gunakan API Resource atau mekanisme serializer yang konsisten.
13. Catat aktivitas sensitif dalam audit log.
14. Pastikan proses scheduler aman terhadap retry dan concurrent execution.
15. Buat pengujian untuk setiap aturan bisnis sebelum menyatakan modul selesai.

---

## 15. Desain Antarmuka

### 15.1 Gaya Visual

- Modern, ramah anak usia 11–13 tahun, tetapi tidak terlalu kekanak-kanakan.
- Dunia virtual 2D dengan bangunan bergaya ilustrasi kartun modern.
- Warna konsisten dan kontras teks memadai.
- Informasi keuangan ditampilkan dengan jelas.
- Gunakan ikon dan ilustrasi yang konsisten.
- Animasi ringan dan tidak menghambat interaksi.
- Layout responsif untuk desktop dan ponsel.

### 15.2 Halaman Utama Anak

Harus menampilkan:

- Avatar dan nama tampilan.
- Level dan XP.
- Saldo Wallet.
- Saldo Savings.
- Ringkasan deposito aktif.
- Misi aktif.
- Progress pembelajaran.
- Akses ke World Map.

### 15.3 Halaman FinBank

Harus menampilkan:

- Saldo akun.
- Aksi yang tersedia.
- Riwayat transaksi.
- Penjelasan bunga dengan bahasa sederhana.
- Informasi tenor dan jatuh tempo deposito.
- Peringatan bahwa uang merupakan uang virtual untuk simulasi.

### 15.4 Halaman Orang Tua

Harus menampilkan ringkasan keluarga, kartu setiap anak, aktivitas terakhir, dan akses cepat ke pengelolaan uang saku serta pemantauan.

---

## 16. Acceptance Criteria MVP

MVP dinyatakan memenuhi kebutuhan minimum apabila seluruh kriteria berikut lulus.

### 16.1 Akun dan Keluarga

- [ ] Orang tua dapat registrasi dan login.
- [ ] Orang tua dapat membuat Family World.
- [ ] Orang tua dapat membuat minimal satu akun anak.
- [ ] Anak dapat login dan melihat profil.
- [ ] Satu keluarga tidak dapat mengakses data keluarga lain.
- [ ] Role Parent, Child, dan Admin diterapkan pada backend.

### 16.2 Keuangan

- [ ] Setiap anak memiliki Wallet.
- [ ] Orang tua dapat memberikan uang saku manual.
- [ ] Orang tua dapat membuat jadwal uang saku mingguan/bulanan.
- [ ] Pembayaran terjadwal tidak pernah diproses ganda.
- [ ] Anak dapat memindahkan dana ke Savings.
- [ ] Anak dapat menarik dana dari Savings.
- [ ] Bunga tabungan dihitung berdasarkan waktu aktual.
- [ ] Anak dapat membuka deposito.
- [ ] Deposito terkunci sampai jatuh tempo.
- [ ] Pokok dan bunga dibayarkan saat jatuh tempo.
- [ ] Semua transaksi memiliki ledger debit dan kredit seimbang.
- [ ] Riwayat transaksi dapat ditampilkan.
- [ ] Transaksi tidak dapat dihapus atau diedit langsung.

### 16.3 Pembelajaran dan Gamifikasi

- [ ] Administrator dapat mengelola materi dan kuis.
- [ ] Anak dapat mempelajari materi.
- [ ] Anak dapat menyelesaikan kuis.
- [ ] Progress dan hasil kuis tersimpan.
- [ ] XP diberikan sesuai aturan backend.
- [ ] XP tidak dapat diperoleh berulang secara tidak sah.
- [ ] Level dihitung dari total XP.
- [ ] Quest dapat diselesaikan dan hadiah diberikan satu kali.
- [ ] Achievement dapat diberikan berdasarkan kriteria.

### 16.4 Dunia Virtual

- [ ] Anak dapat membuka World Map.
- [ ] Bangunan MVP dapat diklik.
- [ ] Setiap bangunan mengarah ke halaman yang benar.
- [ ] Peta dapat digunakan pada desktop dan ponsel.
- [ ] Navigasi tidak menampilkan fitur yang belum tersedia seolah-olah sudah aktif.

### 16.5 Orang Tua dan Administrator

- [ ] Orang tua dapat melihat ringkasan keuangan anak.
- [ ] Orang tua dapat melihat progress belajar anak.
- [ ] Orang tua dapat mengelola uang saku.
- [ ] Administrator dapat mengelola konten dan konfigurasi.
- [ ] Aktivitas sensitif tercatat pada audit log.

---

## 17. Test Plan Minimum

AI coding agent wajib membuat automated tests setidaknya untuk skenario berikut.

| ID | Skenario | Hasil yang diharapkan |
|---|---|---|
| TC-001 | Registrasi orang tua | Akun berhasil dibuat |
| TC-002 | Membuat Family World | Keluarga dan membership terbentuk |
| TC-003 | Membuat akun anak | Player terhubung ke keluarga yang benar |
| TC-004 | Akses lintas keluarga | Request ditolak |
| TC-005 | Uang saku manual | Saldo dan ledger bertambah secara benar |
| TC-006 | Request uang saku dikirim ulang | Tidak terjadi transaksi ganda |
| TC-007 | Uang saku terjadwal | Pembayaran diproses sesuai jadwal |
| TC-008 | Jadwal diproses dua kali | Pembayaran tetap satu kali |
| TC-009 | Transfer Wallet ke Savings | Kedua saldo berubah secara seimbang |
| TC-010 | Penarikan melebihi saldo | Ditolak |
| TC-011 | Akrual bunga tabungan | Bunga sesuai formula dan periode |
| TC-012 | Akrual bunga dijalankan ulang | Tidak ada bunga ganda |
| TC-013 | Membuka deposito | Dana terkunci dan kontrak tersimpan |
| TC-014 | Deposito sebelum jatuh tempo | Penarikan ditolak |
| TC-015 | Deposito jatuh tempo | Pokok dan bunga dibayarkan satu kali |
| TC-016 | Penyelesaian pelajaran | Progress dan XP tercatat |
| TC-017 | Mengulang aktivitas yang sama | XP tidak diberikan secara tidak sah |
| TC-018 | Penyelesaian quest | Hadiah diberikan satu kali |
| TC-019 | Leaderboard keluarga | Hanya anak dalam keluarga yang sama ditampilkan |
| TC-020 | Transaksi bersamaan | Tidak terjadi saldo negatif atau ledger tidak seimbang |
| TC-021 | Scheduler terlambat | Proses catch-up menghasilkan perhitungan benar |
| TC-022 | Reversal transaksi | Transaksi pembalik tercatat tanpa menghapus transaksi asli |
| TC-023 | Manipulasi nominal frontend | Backend tetap menggunakan hasil validasi/perhitungan server |
| TC-024 | Akses menu berdasarkan role | Pengguna hanya dapat mengakses fungsi sesuai role |

Tambahkan unit test untuk formula bunga, perhitungan level, validasi XP, dan perhitungan leaderboard.

---

## 18. Tahapan Pengembangan

Urutan pengembangan harus memprioritaskan integritas sistem dan fungsi inti.

| Tahap | Modul | Hasil |
|---|---|---|
| 1 | Foundation | Laravel, database, autentikasi, role, keluarga, akun anak, isolasi data |
| 2 | Financial Core | Wallet, financial accounts, ledger, transaksi, uang saku, riwayat |
| 3 | Banking | Savings, bunga, deposito, jatuh tempo, scheduler |
| 4 | Learning | Kategori, modul, materi, kuis, progress |
| 5 | Gamification | XP, level, quest, achievement |
| 6 | Virtual World | World Map, bangunan, avatar, dashboard anak |
| 7 | Parent & Admin | Dashboard orang tua, monitoring, panel administrator |
| 8 | Hardening & Deployment | Testing, keamanan, audit, backup, deployment, UAT |

### 18.1 Prioritas

**Prioritas tertinggi:** Foundation dan Financial Core.

Jangan memulai dengan pengembangan visual World Map secara mendalam sebelum autentikasi, isolasi keluarga, dan Financial Core berjalan benar.

### 18.2 Estimasi

Estimasi awal untuk satu pengembang penuh waktu dengan aset visual sederhana adalah sekitar 6–10 minggu. Estimasi harus ditinjau ulang setelah tahap Foundation dan Financial Core selesai.

---

## 19. Risiko dan Mitigasi

| Risiko | Dampak | Mitigasi |
|---|---|---|
| Kebocoran data antar-keluarga | Tinggi | Tenant scoping backend, Policies, dan automated tests |
| Saldo tidak konsisten | Sangat tinggi | Double-entry ledger, database transaction, locking, reconciliation |
| Job scheduler berjalan ganda | Tinggi | Idempotency key, unique constraint, locking |
| Perhitungan bunga salah | Tinggi | Formula terpusat, decimal precision, unit tests |
| Anak memperoleh XP secara tidak sah | Sedang | Validasi backend dan XP ledger |
| Pengalaman terlalu kompleks | Sedang | Navigasi sederhana dan uji kegunaan |
| Data anak dikumpulkan berlebihan | Tinggi | Data minimization dan persetujuan orang tua |
| Fitur terlalu luas untuk MVP | Tinggi | Tunda marketplace, investasi, chat, dan fitur publik |

---

## 20. Ketentuan untuk AI Coding Agent

Dokumen ini menjadi baseline kebutuhan produk. AI coding agent harus mengikuti ketentuan berikut.

### 20.1 Sebelum Menulis Kode

1. Periksa repository dan struktur proyek yang sudah ada.
2. Jangan menghapus atau menimpa kode yang sudah ada tanpa analisis.
3. Periksa versi PHP, Laravel, Node.js, database, dan dependensi.
4. Jika proyek belum tersedia, usulkan dan buat fondasi Laravel sesuai stack yang ditetapkan.
5. Buat dokumen teknis:
   - `docs/architecture.md`
   - `docs/database-design.md`
   - `docs/erd.md`
   - `docs/api-design.md`
   - `docs/implementation-plan.md`
6. Identifikasi keputusan yang belum ditentukan dan dokumentasikan asumsi.
7. Jangan mengarang kebutuhan bisnis yang bertentangan dengan PRD.

### 20.2 Cara Implementasi

1. Implementasikan secara bertahap sesuai urutan pengembangan pada Bagian 18.
2. Selesaikan satu modul secara end-to-end sebelum beralih ke modul berikutnya.
3. Buat migration, model, relasi, policy, request validation, service/action, controller, halaman, dan test yang diperlukan.
4. Gunakan transaksi database untuk operasi yang membutuhkan konsistensi.
5. Jangan menempatkan logika bisnis penting pada frontend.
6. Jangan membuat endpoint yang melewati authorization.
7. Jangan menggunakan floating point untuk nominal uang.
8. Jangan menghapus transaksi keuangan atau XP ledger.
9. Jangan menggunakan data dummy sebagai pengganti proses backend yang seharusnya berfungsi.
10. Gunakan seeders untuk data awal seperti kategori pembelajaran, produk deposito, aturan XP, level, dan achievement contoh.

### 20.3 Aturan Kualitas

- Kode harus mengikuti standar dan konvensi Laravel.
- Gunakan penamaan yang konsisten.
- Hindari duplikasi logika.
- Gunakan service/action untuk proses domain yang kompleks.
- Gunakan database constraints selain validasi aplikasi.
- Tangani error dengan pesan yang aman dan jelas.
- Jangan menampilkan stack trace kepada pengguna.
- Tambahkan logging untuk proses scheduler dan transaksi penting.
- Buat automated tests untuk acceptance criteria.
- Jalankan formatter, static analysis, dan test suite yang tersedia sebelum menyatakan tahap selesai.

### 20.4 Definition of Done

Sebuah modul dianggap selesai hanya jika:

- Migration dapat dijalankan dari database kosong.
- Relasi Eloquent tersedia dan benar.
- Authorization telah diterapkan.
- Validasi backend tersedia.
- Alur utama berfungsi dari UI sampai database.
- Automated tests relevan lulus.
- Tidak ada data lintas keluarga yang dapat diakses.
- Dokumentasi modul diperbarui.
- Tidak ada TODO kritis yang disembunyikan atau dianggap selesai.

### 20.5 Laporan Setiap Tahap

Setelah menyelesaikan setiap tahap, AI coding agent harus melaporkan:

1. Fitur yang selesai.
2. File penting yang dibuat atau diubah.
3. Migration yang ditambahkan.
4. Test yang dijalankan dan hasilnya.
5. Masalah yang ditemukan.
6. Asumsi atau keputusan teknis.
7. Pekerjaan yang belum selesai.
8. Instruksi menjalankan atau menguji fitur.

Jangan melanjutkan ke tahap berikutnya jika test kritis pada tahap berjalan masih gagal.

---

## 21. Keputusan yang Masih Perlu Dikonfirmasi

Nilai berikut merupakan asumsi awal yang dapat diubah sebelum atau selama implementasi melalui keputusan produk yang terdokumentasi.

| Topik | Asumsi MVP |
|---|---|
| Bahasa | Bahasa Indonesia |
| Zona waktu | Asia/Jakarta |
| Mata uang | VRp |
| Sumber uang | Uang saku yang diberikan orang tua |
| Jumlah keluarga | Banyak keluarga dalam satu aplikasi |
| Jumlah anak | Banyak anak dalam satu keluarga |
| Dunia virtual | Peta 2D interaktif |
| Bunga tabungan | Contoh awal 3% per tahun |
| Deposito | Tenor 7, 14, 30, 60 hari |
| Bunga deposito | Contoh awal 2%, 3%, 5%, 6% per tahun |
| Leaderboard | Hanya dalam keluarga |
| Interaksi anak | Tanpa chat terbuka |
| Uang virtual | Tidak dapat ditukar menjadi uang nyata |
| Pengelolaan anak | Oleh orang tua |

Perubahan terhadap asumsi tersebut harus dicatat agar implementasi backend, database, dan UI tetap konsisten.

---

## 22. Prioritas Produk Akhir

Urutan prioritas yang harus dipertahankan:

1. **Keamanan akun dan isolasi keluarga.**
2. **Integritas Financial Core dan ledger.**
3. **Uang saku, tabungan, dan deposito.**
4. **Pembelajaran dan kuis.**
5. **XP, quest, level, dan achievement.**
6. **World Map dan pengalaman visual.**
7. **Leaderboard dan laporan.**
8. **Fitur lanjutan setelah MVP tervalidasi.**

FinQuest Kids harus terlebih dahulu menjadi aplikasi simulasi literasi keuangan yang aman, konsisten, dan dapat dipercaya. Unsur permainan berfungsi meningkatkan keterlibatan anak dalam proses belajar, bukan menggantikan ketepatan konsep dan pencatatan keuangan.
