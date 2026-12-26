<?php

namespace Database\Seeders;

use App\Domain\Learning\Models\LearningCategory;
use App\Domain\Learning\Models\LearningLesson;
use App\Domain\Learning\Models\LearningModule;
use App\Domain\Learning\Models\Quiz;
use App\Domain\Learning\Models\QuizQuestion;
use Illuminate\Database\Seeder;

class LearningContentSeeder extends Seeder
{
    public function run(): void
    {
        $catalog = [
            [
                'slug' => 'mengenal-uang',
                'title' => 'Mengenal Uang & Nilai',
                'description' => 'Memahami fungsi uang, asal nilai tukar, dan peran uang digital dalam kehidupan modern.',
                'icon_key' => 'coin',
                'sort_order' => 1,
                'module' => [
                    'slug' => 'dari-barter-ke-uang-digital',
                    'title' => 'Dari Barter ke Uang Digital',
                    'summary' => 'Pelajari kenapa manusia beralih dari tukar barang ke uang logam, kertas, hingga saldo digital.',
                    'difficulty' => 'pemula',
                    'lessons' => [
                        [
                            'slug' => 'kenapa-kita-butuh-uang',
                            'title' => 'Kenapa Kita Butuh Uang?',
                            'content_type' => 'article',
                            'estimated_minutes' => 4,
                            'body' => "Dulu, orang menukar barang langsung dengan barang lain (barter). Masalahnya, kalau kamu punya beras tetapi ingin buku, kamu harus mencari pemilik buku yang kebetulan sedang butuh beras.\n\nUang hadir sebagai alat tukar yang disepakati semua orang. Selain untuk membayar, uang punya dua fungsi penting lain: sebagai satuan hitung untuk membandingkan harga, dan sebagai penyimpan nilai agar hasil kerja hari ini bisa dipakai nanti.\n\nDi FinQuest Kids, kita memakai VRp (Virtual Rupiah) supaya kamu bisa berlatih ketiga fungsi itu dengan aman tanpa risiko uang sungguhan.",
                        ],
                        [
                            'slug' => 'uang-tunai-dan-uang-digital',
                            'title' => 'Uang Tunai vs Saldo Digital',
                            'content_type' => 'illustrated',
                            'estimated_minutes' => 4,
                            'body' => "Uang kertas yang dipegang langsung mudah dilihat jumlahnya. Sementara itu, saldo digital tersimpan sebagai catatan angka yang aman di sistem bank.\n\nMeski tidak terasa di tangan, saldo digital tetap sama nilainya. Karena itu, kamu perlu selalu memeriksa riwayat transaksi dan membedakan berapa uang yang benar-benar ada di dompet, tabungan, atau sedang terkunci di deposito.\n\nKebiasaan mengecek catatan transaksi membuatmu tidak mudah bingung saat uang saku berkurang atau bertambah.",
                        ],
                    ],
                    'quiz' => [
                        'title' => 'Kuis: Dasar Uang & Nilai',
                        'description' => 'Uji pemahamanmu tentang fungsi uang dan saldo digital.',
                        'pass_score' => 75,
                        'questions' => [
                            [
                                'text' => 'Apa kelemahan utama sistem barter?',
                                'options' => [
                                    ['key' => 'a', 'text' => 'Harus menemukan dua pihak yang saling membutuhkan barang satu sama lain'],
                                    ['key' => 'b', 'text' => 'Barang tidak pernah bisa dibawa pulang'],
                                    ['key' => 'c', 'text' => 'Harganya selalu tertulis di label pabrik'],
                                    ['key' => 'd', 'text' => 'Hanya boleh dilakukan di akhir pekan'],
                                ],
                                'correct' => 'a',
                                'explanation' => 'Barter memerlukan "double coincidence of wants": kedua pihak harus kebetulan menginginkan barang milik lawannya.',
                            ],
                            [
                                'text' => 'Saat kamu menyimpan uang hari ini agar bisa dipakai bulan depan, uang sedang berperan sebagai...',
                                'options' => [
                                    ['key' => 'a', 'text' => 'Hiasan rumah'],
                                    ['key' => 'b', 'text' => 'Penyimpan nilai'],
                                    ['key' => 'c', 'text' => 'Hadiah wajib'],
                                    ['key' => 'd', 'text' => 'Barang barter'],
                                ],
                                'correct' => 'b',
                                'explanation' => 'Salah satu fungsi utama uang adalah sebagai penyimpan nilai untuk digunakan di masa depan.',
                            ],
                            [
                                'text' => 'Apa yang harus kamu lakukan untuk memastikan saldo digitalmu akurat?',
                                'options' => [
                                    ['key' => 'a', 'text' => 'Menebak dari ingatan saja'],
                                    ['key' => 'b', 'text' => 'Membagikan PIN kepada teman'],
                                    ['key' => 'c', 'text' => 'Rutin memeriksa riwayat transaksi'],
                                    ['key' => 'd', 'text' => 'Menghapus catatan lama setiap hari'],
                                ],
                                'correct' => 'c',
                                'explanation' => 'Riwayat transaksi (ledger) menjadi bukti resmi dari setiap perubahan saldo.',
                            ],
                            [
                                'text' => 'Apa arti kode mata uang VRp di FinQuest Kids?',
                                'options' => [
                                    ['key' => 'a', 'text' => 'Uang tunai yang bisa ditarik di ATM'],
                                    ['key' => 'b', 'text' => 'Virtual Rupiah khusus simulasi edukasi'],
                                    ['key' => 'c', 'text' => 'Voucher belanja toko nyata'],
                                    ['key' => 'd', 'text' => 'Mata uang kripto internasional'],
                                ],
                                'correct' => 'b',
                                'explanation' => 'VRp adalah mata uang simulasi edukasi dan tidak memiliki nilai tukar uang sungguhan.',
                            ],
                        ],
                    ],
                ],
            ],
            [
                'slug' => 'mengatur-uang-saku',
                'title' => 'Mengatur Uang Saku',
                'description' => 'Membedakan kebutuhan vs keinginan serta merancang pembagian uang saku yang masuk akal.',
                'icon_key' => 'wallet',
                'sort_order' => 2,
                'module' => [
                    'slug' => 'kebutuhan-vs-keinginan',
                    'title' => 'Kebutuhan vs Keinginan',
                    'summary' => 'Strategi praktis menentukan prioritas pengeluaran agar uang saku tidak cepat habis.',
                    'difficulty' => 'pemula',
                    'lessons' => [
                        [
                            'slug' => 'membedakan-kebutuhan-dan-keinginan',
                            'title' => 'Membedakan Kebutuhan dan Keinginan',
                            'content_type' => 'article',
                            'estimated_minutes' => 4,
                            'body' => "Kebutuhan adalah hal yang penting untuk kesehatan, sekolah, atau kegiatan sehari-hari, seperti buku tulis, makan siang, dan ongkos berangkat.\n\nKeinginan adalah hal yang menyenangkan dimiliki, tetapi hidup dan belajar tetap berjalan baik jika ditunda, seperti stiker koleksi atau skin permainan tambahan.\n\nSebelum memutuskan memakai uang, coba tanyakan: \"Kalau tidak dibeli minggu ini, apakah aku tetap baik-baik saja?\" Jika ya, besar kemungkinan itu keinginan.",
                        ],
                        [
                            'slug' => 'membagi-uang-saku-sebelum-dipakai',
                            'title' => 'Sisihkan di Awal, Bukan Menunggu Sisa',
                            'content_type' => 'interactive',
                            'estimated_minutes' => 5,
                            'body' => "Banyak orang berniat menabung dari uang sisa di akhir minggu. Seringnya, uang saku sudah habis duluan sebelum minggu berakhir.\n\nCara yang lebih kuat adalah menyisihkan sebagian segera setelah uang saku masuk. Misalnya, saat menerima VRp50.000, langsung pindahkan VRp15.000 (30%) ke Tabungan Pintar, lalu sisanya baru diatur untuk kebutuhan mingguan.\n\nCoba praktikkan langsung di menu FinBank setelah menyelesaikan pelajaran ini.",
                        ],
                    ],
                    'quiz' => [
                        'title' => 'Kuis: Prioritas Uang Saku',
                        'description' => 'Latih kemampuan memilih prioritas dari situasi sehari-hari.',
                        'pass_score' => 75,
                        'questions' => [
                            [
                                'text' => 'Manakah contoh kebutuhan sekolah?',
                                'options' => [
                                    ['key' => 'a', 'text' => 'Stiker edisi terbatas'],
                                    ['key' => 'b', 'text' => 'Buku tulis untuk pelajaran matematika'],
                                    ['key' => 'c', 'text' => 'Minuman manis tambahan setiap jam istirahat'],
                                    ['key' => 'd', 'text' => 'Gantungan kunci koleksi'],
                                ],
                                'correct' => 'b',
                                'explanation' => 'Buku tulis langsung mendukung kegiatan belajar di sekolah.',
                            ],
                            [
                                'text' => 'Kapan waktu terbaik memindahkan uang ke tabungan?',
                                'options' => [
                                    ['key' => 'a', 'text' => 'Segera setelah uang saku diterima'],
                                    ['key' => 'b', 'text' => 'Jika masih ada sisa bulan depan'],
                                    ['key' => 'c', 'text' => 'Setelah membeli semua keinginan'],
                                    ['key' => 'd', 'text' => 'Tidak perlu dijadwalkan'],
                                ],
                                'correct' => 'a',
                                'explanation' => 'Menyisihkan di awal memastikan tujuan tabungan tercapai konsisten.',
                            ],
                            [
                                'text' => 'Jika kamu menerima uang saku VRp40.000 dan menyisihkan 25% ke tabungan, berapa VRp yang ditabung?',
                                'options' => [
                                    ['key' => 'a', 'text' => 'VRp5.000'],
                                    ['key' => 'b', 'text' => 'VRp10.000'],
                                    ['key' => 'c', 'text' => 'VRp15.000'],
                                    ['key' => 'd', 'text' => 'VRp20.000'],
                                ],
                                'correct' => 'b',
                                'explanation' => '25% dari VRp40.000 adalah 1/4 × 40.000 = VRp10.000.',
                            ],
                            [
                                'text' => 'Pertanyaan yang membantu membedakan keinginan dari kebutuhan adalah...',
                                'options' => [
                                    ['key' => 'a', 'text' => 'Apakah barang ini warnanya paling cerah?'],
                                    ['key' => 'b', 'text' => 'Apakah teman-temanku sudah punya semua?'],
                                    ['key' => 'c', 'text' => 'Jika ditunda minggu ini, apakah aku tetap baik-baik saja?'],
                                    ['key' => 'd', 'text' => 'Apakah iklannya sering muncul?'],
                                ],
                                'correct' => 'c',
                                'explanation' => 'Menguji dampak penundaan membantu menilai apakah suatu barang benar-benar kebutuhan.',
                            ],
                        ],
                    ],
                ],
            ],
            [
                'slug' => 'menabung-dan-bunga',
                'title' => 'Menabung & Bunga',
                'description' => 'Memahami bagaimana saldo tabungan menghasilkan bunga berdasarkan jumlah dana dan lama penyimpanan.',
                'icon_key' => 'bank',
                'sort_order' => 3,
                'module' => [
                    'slug' => 'cara-kerja-bunga-tabungan',
                    'title' => 'Cara Kerja Tabungan & Bunga ACT/365',
                    'summary' => 'Kenali rumus sederhana bunga tahunan, harian, dan kenapa konsistensi itu penting.',
                    'difficulty' => 'menengah',
                    'lessons' => [
                        [
                            'slug' => 'apa-itu-bunga-tabungan',
                            'title' => 'Apa Itu Bunga Tabungan?',
                            'content_type' => 'article',
                            'estimated_minutes' => 5,
                            'body' => "Bunga tabungan adalah imbalan kecil yang diberikan bank sebagai apresiasi karena kamu menyimpan uang di rekening tabungan.\n\nSuku bunga biasanya ditulis per tahun (p.a. / per annum). Misalnya 3% per tahun artinya jika VRp100.000 dibiarkan selama satu tahun penuh tanpa ditarik, bunganya sekitar VRp3.000.\n\nKarena dihitung berdasarkan waktu aktual (metode ACT/365), semakin lama dan semakin stabil saldo tabunganmu, semakin besar bunga yang terkumpul.",
                        ],
                        [
                            'slug' => 'kenapa-sisa-pecahan-penting',
                            'title' => 'Sisa Pecahan pada Bunga Harian',
                            'content_type' => 'article',
                            'estimated_minutes' => 4,
                            'body' => "Saat VRp100.000 mendapat bunga 3% per tahun, bunga 1 harinya adalah VRp8,219...\n\nKarena mata uang VRp berupa bilangan bulat, pada hari pertama VRp8 masuk ke saldo tabungan, sedangkan 0,219... VRp disimpan sebagai sisa pecahan. Beberapa hari kemudian, sisa pecahan itu terkumpul menjadi VRp1 utuh dan ikut masuk ke saldo tabunganmu.\n\nDengan cara ini, kamu tidak kehilangan bunga sedikit pun meski dihitung setiap hari.",
                        ],
                    ],
                    'quiz' => [
                        'title' => 'Kuis: Tabungan & Bunga',
                        'description' => 'Pastikan kamu paham arti suku bunga tahunan dan cara kerja tabungan.',
                        'pass_score' => 75,
                        'questions' => [
                            [
                                'text' => 'Apa arti tulisan "3% per tahun (p.a.)" pada Tabungan Pintar?',
                                'options' => [
                                    ['key' => 'a', 'text' => 'Mendapat bunga 3% setiap hari'],
                                    ['key' => 'b', 'text' => 'Suku bunga 3% dihitung untuk jangka satu tahun penuh (365 hari)'],
                                    ['key' => 'c', 'text' => 'Saldo dipotong 3% setiap bulan'],
                                    ['key' => 'd', 'text' => 'Bunga hanya cair jika saldo VRp1.000.000'],
                                ],
                                'correct' => 'b',
                                'explanation' => 'Per tahun (p.a.) berarti tarif 3% berlaku untuk 365 hari penyimpanan, lalu dibagi proporsional sesuai jumlah hari aktual.',
                            ],
                            [
                                'text' => 'Di metode ACT/365, angka 365 menunjukkan...',
                                'options' => [
                                    ['key' => 'a', 'text' => 'Jumlah maksimum transaksi'],
                                    ['key' => 'b', 'text' => 'Jumlah hari dalam satu tahun sebagai pembagi bunga'],
                                    ['key' => 'c', 'text' => 'Umur minimal pemilik rekening'],
                                    ['key' => 'd', 'text' => 'Nominal minimum menabung'],
                                ],
                                'correct' => 'b',
                                'explanation' => 'ACT/365 menggunakan jumlah hari aktual dibagi 365 hari setahun.',
                            ],
                            [
                                'text' => 'Kenapa sisa pecahan bunga harian tetap disimpan di FinQuest Kids?',
                                'options' => [
                                    ['key' => 'a', 'text' => 'Supaya tidak ada bunga yang hilang karena pembulatan harian'],
                                    ['key' => 'b', 'text' => 'Sebagai biaya administrasi'],
                                    ['key' => 'c', 'text' => 'Agar saldo menjadi desimal di dompet'],
                                    ['key' => 'd', 'text' => 'Supaya transaksi bisa dihapus'],
                                ],
                                'correct' => 'a',
                                'explanation' => 'Menyimpan pecahan memastikan ketika akumulasinya mencapai VRp1, nilai itu dikreditkan ke saldo tabungan.',
                            ],
                            [
                                'text' => 'Kapan bunga tabungan dihitung sebelum kamu menarik uang?',
                                'options' => [
                                    ['key' => 'a', 'text' => 'Tidak pernah dihitung'],
                                    ['key' => 'b', 'text' => 'Hanya setahun sekali'],
                                    ['key' => 'c', 'text' => 'Dihitung sampai waktu transaksi sebelum saldo berubah'],
                                    ['key' => 'd', 'text' => 'Setelah saldo menjadi 0'],
                                ],
                                'correct' => 'c',
                                'explanation' => 'Sistem menutup akrual bunga terlebih dahulu sampai detik transaksi agar perhitungan tetap adil.',
                            ],
                        ],
                    ],
                ],
            ],
            [
                'slug' => 'deposito-dan-tujuan',
                'title' => 'Deposito & Tujuan Keuangan',
                'description' => 'Mempelajari penguncian dana berjangka, tenor, jatuh tempo, dan disiplin rencana.',
                'icon_key' => 'lock',
                'sort_order' => 4,
                'module' => [
                    'slug' => 'mengunci-dana-untuk-tujuan',
                    'title' => 'Mengunci Dana untuk Tujuan Lebih Besar',
                    'summary' => 'Bandingkan tabungan biasa dengan deposito agar tidak salah memilih tempat menyimpan VRp.',
                    'difficulty' => 'menengah',
                    'lessons' => [
                        [
                            'slug' => 'mengenal-tenor-dan-jatuh-tempo',
                            'title' => 'Mengenal Tenor dan Jatuh Tempo',
                            'content_type' => 'article',
                            'estimated_minutes' => 5,
                            'body' => "Deposito adalah simpanan yang dikunci selama jangka waktu tertentu (tenor). Di FinQuest Kids tersedia pilihan tenor 7, 14, 30, dan 60 hari.\n\nSebagai imbalan karena kamu bersabar tidak mengambil uang sebelum jatuh tempo, suku bunga deposito lebih tinggi daripada tabungan biasa. Saat tanggal jatuh tempo tiba, pokok dan bunganya otomatis kembali ke Dompet Utama.\n\nSuku bunga saat deposito dibuka dicatat sebagai snapshot, sehingga perubahan suku bunga baru di masa depan tidak mengubah kontrak deposito yang sudah berjalan.",
                        ],
                        [
                            'slug' => 'kapan-memilih-tabungan-vs-deposito',
                            'title' => 'Kapan Memilih Tabungan vs Deposito?',
                            'content_type' => 'interactive',
                            'estimated_minutes' => 4,
                            'body' => "Gunakan Dompet untuk uang yang akan segera dipakai. Gunakan Tabungan Pintar untuk dana fleksibel yang sewaktu-waktu mungkin ditarik.\n\nGunakan Deposito hanya untuk dana yang kamu yakin tidak dibutuhkan selama masa tenor. Dengan membagi uang ke tiga kantong ini, rencana keuanganmu tetap aman sekaligus bertumbuh.",
                        ],
                    ],
                    'quiz' => [
                        'title' => 'Kuis: Deposito & Perencanaan',
                        'description' => 'Uji keputusanmu saat memilih tenor dan mengelola deposito.',
                        'pass_score' => 75,
                        'questions' => [
                            [
                                'text' => 'Apa ciri utama deposito dibandingkan tabungan biasa?',
                                'options' => [
                                    ['key' => 'a', 'text' => 'Dapat ditarik kapan saja tanpa aturan'],
                                    ['key' => 'b', 'text' => 'Dana terkunci hingga jatuh tempo dengan bunga umumnya lebih tinggi'],
                                    ['key' => 'c', 'text' => 'Tidak pernah menghasilkan bunga'],
                                    ['key' => 'd', 'text' => 'Hanya berlaku satu hari'],
                                ],
                                'correct' => 'b',
                                'explanation' => 'Deposito mengunci dana sesuai tenor dan memberikan imbal hasil lebih tinggi daripada tabungan biasa.',
                            ],
                            [
                                'text' => 'Jika deposito 30 hari dibuka saat bunga 5%, lalu keesokan harinya suku bunga produk turun ke 3%, bunga kontrakmu menjadi...',
                                'options' => [
                                    ['key' => 'a', 'text' => 'Turun mengikuti 3%'],
                                    ['key' => 'b', 'text' => 'Hilang seluruhnya'],
                                    ['key' => 'c', 'text' => 'Tetap 5% sesuai snapshot saat pembukaan'],
                                    ['key' => 'd', 'text' => 'Berubah menjadi 0%'],
                                ],
                                'correct' => 'c',
                                'explanation' => 'Snapshot menjaga perjanjian deposito yang sudah berjalan tidak terpengaruh perubahan tarif berikutnya.',
                            ],
                            [
                                'text' => 'Jika kamu butuh uang 5 hari lagi untuk membeli keperluan sekolah, sebaiknya dana ditaruh di...',
                                'options' => [
                                    ['key' => 'a', 'text' => 'Deposito 60 hari'],
                                    ['key' => 'b', 'text' => 'Deposito 30 hari'],
                                    ['key' => 'c', 'text' => 'Dompet atau Tabungan Pintar'],
                                    ['key' => 'd', 'text' => 'Deposito 14 hari'],
                                ],
                                'correct' => 'c',
                                'explanation' => 'Dana kebutuhan dekat tidak boleh dikunci di deposito yang tenornya lebih lama dari tanggal kebutuhan.',
                            ],
                            [
                                'text' => 'Estimasi bunga deposito VRp100.000 dengan bunga 5% per tahun dan tenor 30 hari adalah sekitar...',
                                'options' => [
                                    ['key' => 'a', 'text' => 'VRp411'],
                                    ['key' => 'b', 'text' => 'VRp5.000'],
                                    ['key' => 'c', 'text' => 'VRp15.000'],
                                    ['key' => 'd', 'text' => 'VRp50'],
                                ],
                                'correct' => 'a',
                                'explanation' => '100.000 × 0,05 × (30 / 365) = 410,9589... dibulatkan half-up menjadi VRp411.',
                            ],
                        ],
                    ],
                ],
            ],
        ];

        foreach ($catalog as $catData) {
            $category = LearningCategory::query()->firstOrCreate(
                ['slug' => $catData['slug']],
                [
                    'title' => $catData['title'],
                    'description' => $catData['description'],
                    'icon_key' => $catData['icon_key'],
                    'sort_order' => $catData['sort_order'],
                    'is_published' => true,
                ],
            );

            $modData = $catData['module'];
            $module = LearningModule::query()->firstOrCreate(
                ['slug' => $modData['slug']],
                [
                    'category_id' => $category->id,
                    'title' => $modData['title'],
                    'summary' => $modData['summary'],
                    'difficulty' => $modData['difficulty'],
                    'sort_order' => 1,
                    'is_published' => true,
                ],
            );

            foreach ($modData['lessons'] as $idx => $lessonData) {
                LearningLesson::query()->firstOrCreate(
                    ['module_id' => $module->id, 'slug' => $lessonData['slug']],
                    [
                        'title' => $lessonData['title'],
                        'content_type' => $lessonData['content_type'],
                        'body' => $lessonData['body'],
                        'estimated_minutes' => $lessonData['estimated_minutes'],
                        'sort_order' => $idx + 1,
                        'is_published' => true,
                    ],
                );
            }

            $quizData = $modData['quiz'];
            $quiz = Quiz::query()->firstOrCreate(
                ['module_id' => $module->id, 'title' => $quizData['title']],
                [
                    'description' => $quizData['description'],
                    'pass_score' => $quizData['pass_score'],
                    'max_attempts' => 5,
                    'is_published' => true,
                ],
            );

            foreach ($quizData['questions'] as $qIdx => $qData) {
                QuizQuestion::query()->firstOrCreate(
                    ['quiz_id' => $quiz->id, 'sort_order' => $qIdx + 1],
                    [
                        'question_text' => $qData['text'],
                        'options' => $qData['options'],
                        'correct_option' => $qData['correct'],
                        'explanation' => $qData['explanation'],
                    ],
                );
            }
        }
    }
}
