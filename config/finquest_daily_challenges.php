<?php

return [
    'xp_reward' => 10,
    'scenarios' => [
        [
            'key' => 'diskon_mainan',
            'question' => 'Kamu sedang menabung VRp100.000 untuk membeli sepeda. Di toko ada diskon stiker lucu VRp20.000. Pilihan paling bijak?',
            'options' => [
                ['key' => 'a', 'text' => 'Beli langsung mumpung diskon'],
                ['key' => 'b', 'text' => 'Tunda dulu dan tetap fokus ke target sepeda'],
                ['key' => 'c', 'text' => 'Pakai seluruh uang tabungan'],
            ],
            'correct_option' => 'b',
            'explanation' => 'Diskon tetap membuatmu mengeluarkan uang. Jika barangnya bukan kebutuhan, fokus ke target utama membuat impian lebih cepat tercapai.',
        ],
        [
            'key' => 'uang_sisa_jajan',
            'question' => 'Hari ini uang saku VRp15.000 bersisa VRp5.000. Supaya makin berkembang, apa yang paling baik dilakukan?',
            'options' => [
                ['key' => 'a', 'text' => 'Langsung dihabiskan untuk permen'],
                ['key' => 'b', 'text' => 'Simpan ke Tabungan Pintar agar dapat bunga harian'],
                ['key' => 'c', 'text' => 'Biarkan hilang di tas'],
            ],
            'correct_option' => 'b',
            'explanation' => 'Sisa uang kecil jika rutin ditabung akan bertambah besar dan ikut menghasilkan bunga harian.',
        ],
        [
            'key' => 'kebutuhan_vs_keinginan',
            'question' => 'Manakah contoh Kebutuhan yang wajib didahulukan saat belanja sekolah?',
            'options' => [
                ['key' => 'a', 'text' => 'Buku tulis untuk pelajaran yang sudah habis'],
                ['key' => 'b', 'text' => 'Gantungan kunci karakter edisi terbatas'],
                ['key' => 'c', 'text' => 'Es krim kedua di hari yang sama'],
            ],
            'correct_option' => 'a',
            'explanation' => 'Kebutuhan mendukung aktivitas penting seperti belajar dan kesehatan, sedangkan keinginan bisa ditunda.',
        ],
        [
            'key' => 'deposito_vs_tabungan',
            'question' => 'Kamu punya VRp100.000 yang tidak akan dipakai selama 2 bulan. Mana pilihan bunga lebih optimal?',
            'options' => [
                ['key' => 'a', 'text' => 'Diamkan di dompet'],
                ['key' => 'b', 'text' => 'Pilih Deposito berjangka yang bunganya lebih tinggi'],
                ['key' => 'c', 'text' => 'Beli barang acak supaya uang habis'],
            ],
            'correct_option' => 'b',
            'explanation' => 'Deposito memberi bunga lebih tinggi untuk dana yang memang tidak dipakai dalam jangka waktu tertentu.',
        ],
        [
            'key' => 'catat_pengeluaran',
            'question' => 'Mengapa mencatat setiap pengeluaran jajan kecil sangat membantu?',
            'options' => [
                ['key' => 'a', 'text' => 'Supaya tahu ke mana uang saku pergi dan tidak bocor halus'],
                ['key' => 'b', 'text' => 'Supaya bisa pamer ke teman'],
                ['key' => 'c', 'text' => 'Tidak ada gunanya'],
            ],
            'correct_option' => 'a',
            'explanation' => 'Jajan kecil yang sering tidak terasa kalau dijumlahkan bisa besar. Catatan membantu mengatur prioritas.',
        ],
        [
            'key' => 'bunga_deposito_awal',
            'question' => 'Kalau deposito 9% p.a. dicairkan sebelum jatuh tempo, bagaimana bunganya di FinQuest?',
            'options' => [
                ['key' => 'a', 'text' => 'Tetap 9% p.a.'],
                ['key' => 'b', 'text' => 'Berubah menjadi 6% p.a. (turun 3%)'],
                ['key' => 'c', 'text' => 'Uang pokoknya hilang'],
            ],
            'correct_option' => 'b',
            'explanation' => 'Pencairan sebelum jatuh tempo terkena penurunan bunga 3% p.a., sehingga menunggu jatuh tempo memberi hasil paling maksimal.',
        ],
        [
            'key' => 'bandingkan_harga',
            'question' => 'Pensil merek sama dijual VRp3.000 di toko A dan VRp5.000 di toko B. Langkah cerdas?',
            'options' => [
                ['key' => 'a', 'text' => 'Beli di toko B karena lebih mahal'],
                ['key' => 'b', 'text' => 'Beli di toko A dan tabung selisih VRp2.000'],
                ['key' => 'c', 'text' => 'Beli di kedua toko'],
            ],
            'correct_option' => 'b',
            'explanation' => 'Membandingkan harga untuk kualitas sama membantumu menghemat tanpa mengorbankan kebutuhan.',
        ],
    ],
];
