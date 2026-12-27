<?php

namespace Database\Seeders;

use App\Domain\Gamification\Models\Achievement;
use App\Domain\Gamification\Models\LevelThreshold;
use App\Domain\Gamification\Models\XpRule;
use App\Domain\Leaderboard\Models\LeaderboardCategory;
use App\Domain\Quest\Models\Quest;
use Illuminate\Database\Seeder;

class GamificationSeeder extends Seeder
{
    public function run(): void
    {
        $xpRules = [
            ['code' => 'lesson_completed', 'label' => 'Menyelesaikan pelajaran', 'xp_amount' => 25],
            ['code' => 'quiz_completed', 'label' => 'Menyelesaikan dan lulus kuis', 'xp_amount' => 50],
            ['code' => 'quiz_perfect_bonus', 'label' => 'Bonus nilai sempurna kuis', 'xp_amount' => 40],
            ['code' => 'simulation_completed', 'label' => 'Menyelesaikan simulasi keuangan', 'xp_amount' => 40],
            ['code' => 'quest_daily_completed', 'label' => 'Menyelesaikan misi harian', 'xp_amount' => 30],
            ['code' => 'quest_weekly_completed', 'label' => 'Menyelesaikan misi mingguan', 'xp_amount' => 100],
            ['code' => 'module_completed', 'label' => 'Menyelesaikan satu modul', 'xp_amount' => 75],
        ];
        foreach ($xpRules as $rule) {
            XpRule::query()->firstOrCreate(['code' => $rule['code']], [...$rule, 'is_active' => true]);
        }

        $levels = [
            ['level' => 1, 'min_xp' => 0, 'title' => 'Pemula'],
            ['level' => 2, 'min_xp' => 100, 'title' => 'Penjelajah'],
            ['level' => 3, 'min_xp' => 300, 'title' => 'Penabung Cermat'],
            ['level' => 4, 'min_xp' => 600, 'title' => 'Perencana Muda'],
            ['level' => 5, 'min_xp' => 1000, 'title' => 'Ahli Anggaran'],
            ['level' => 6, 'min_xp' => 1500, 'title' => 'Kapten Tabung'],
            ['level' => 7, 'min_xp' => 2500, 'title' => 'Strategis Finansial'],
            ['level' => 8, 'min_xp' => 4000, 'title' => 'Master FinQuest'],
        ];
        foreach ($levels as $lvl) {
            LevelThreshold::query()->firstOrCreate(['level' => $lvl['level']], $lvl);
        }

        $quests = [
            [
                'code' => 'daily_lesson_1',
                'title' => 'Baca 1 Pelajaran Hari Ini',
                'description' => 'Selesaikan minimal 1 pelajaran baru di Knowledge Center.',
                'frequency' => 'daily',
                'rule_type' => 'complete_lesson',
                'target_value' => 1,
                'xp_reward' => 30,
                'vrp_reward' => 1500,
            ],
            [
                'code' => 'daily_save_1',
                'title' => 'Sisihkan Tabungan Hari Ini',
                'description' => 'Pindahkan VRp dari Dompet ke Tabungan Pintar minimal 1 kali hari ini.',
                'frequency' => 'daily',
                'rule_type' => 'savings_deposit',
                'target_value' => 1,
                'xp_reward' => 30,
                'vrp_reward' => 2000,
            ],
            [
                'code' => 'weekly_quiz_1',
                'title' => 'Lulus 1 Kuis Minggu Ini',
                'description' => 'Raih nilai lulus pada salah satu kuis modul di Knowledge Center.',
                'frequency' => 'weekly',
                'rule_type' => 'pass_quiz',
                'target_value' => 1,
                'xp_reward' => 80,
                'vrp_reward' => 5000,
            ],
            [
                'code' => 'weekly_save_2',
                'title' => 'Menabung 2 Kali Minggu Ini',
                'description' => 'Lakukan 2 kali setoran tabungan selama minggu berjalan.',
                'frequency' => 'weekly',
                'rule_type' => 'savings_deposit',
                'target_value' => 2,
                'xp_reward' => 80,
                'vrp_reward' => 5000,
            ],
            [
                'code' => 'special_first_deposit',
                'title' => 'Buka Deposito Pertamamu',
                'description' => 'Coba kunci dana dalam deposito berjangka untuk belajar komitmen tujuan.',
                'frequency' => 'special',
                'rule_type' => 'open_deposit',
                'target_value' => 1,
                'xp_reward' => 100,
                'vrp_reward' => 10000,
            ],
            [
                'code' => 'special_first_module',
                'title' => 'Tuntaskan 1 Modul Penuh',
                'description' => 'Selesaikan seluruh pelajaran dalam satu modul pembelajaran.',
                'frequency' => 'special',
                'rule_type' => 'complete_module',
                'target_value' => 1,
                'xp_reward' => 100,
                'vrp_reward' => 5000,
            ],
        ];
        foreach ($quests as $quest) {
            Quest::query()->firstOrCreate(['code' => $quest['code']], [...$quest, 'is_active' => true]);
        }

        $achievements = [
            ['code' => 'first_lesson', 'title' => 'Langkah Pertama', 'description' => 'Menyelesaikan pelajaran pertama di Knowledge Center.', 'criteria_type' => 'lessons_completed', 'criteria_value' => 1, 'badge_color' => '#0F5C5C'],
            ['code' => 'four_lessons', 'title' => 'Pembelajar Tekun', 'description' => 'Menyelesaikan 4 pelajaran literasi keuangan.', 'criteria_type' => 'lessons_completed', 'criteria_value' => 4, 'badge_color' => '#0369A1'],
            ['code' => 'first_quiz_pass', 'title' => 'Siap Diuji', 'description' => 'Lulus kuis pertama dengan nilai minimal.', 'criteria_type' => 'quizzes_passed', 'criteria_value' => 1, 'badge_color' => '#1E3A5F'],
            ['code' => 'perfect_quiz', 'title' => 'Skor Sempurna', 'description' => 'Berhasil meraih nilai 100 pada sebuah kuis.', 'criteria_type' => 'perfect_quiz', 'criteria_value' => 1, 'badge_color' => '#9A5B06'],
            ['code' => 'first_save', 'title' => 'Penabung Mula', 'description' => 'Melakukan setoran pertama ke Tabungan Pintar.', 'criteria_type' => 'savings_deposit_count', 'criteria_value' => 1, 'badge_color' => '#15803D'],
            ['code' => 'first_deposit', 'title' => 'Perencana Deposito', 'description' => 'Membuka kontrak deposito berjangka pertama.', 'criteria_type' => 'deposit_opened_count', 'criteria_value' => 1, 'badge_color' => '#4338CA'],
            ['code' => 'quest_hunter', 'title' => 'Pemburu Misi', 'description' => 'Menyelesaikan 3 misi di Quest Center.', 'criteria_type' => 'quests_completed', 'criteria_value' => 3, 'badge_color' => '#0F766E'],
            ['code' => 'xp_100', 'title' => 'Level 2 Tercapai', 'description' => 'Mengumpulkan minimal 100 XP dari aktivitas belajar dan misi.', 'criteria_type' => 'total_xp', 'criteria_value' => 100, 'badge_color' => '#B45309'],
        ];
        foreach ($achievements as $ach) {
            Achievement::query()->firstOrCreate(['code' => $ach['code']], [...$ach, 'is_active' => true]);
        }

        $categories = [
            ['code' => 'finance_genius', 'title' => 'Finance Genius', 'description' => 'Peringkat berdasarkan total XP belajar, kuis, dan misi.', 'sort_order' => 1],
            ['code' => 'smart_saver', 'title' => 'Smart Saver', 'description' => 'Persentase tabungan & bunga dibanding uang saku yang diterima (30 hari terakhir), adil untuk semua nominal uang saku.', 'sort_order' => 2],
            ['code' => 'wealth_champion', 'title' => 'Wealth Champion', 'description' => 'Total aset virtual: Dompet + Tabungan + Deposito Aktif.', 'sort_order' => 3],
        ];
        foreach ($categories as $cat) {
            LeaderboardCategory::query()->firstOrCreate(['code' => $cat['code']], [...$cat, 'is_active' => true]);
        }
    }
}
