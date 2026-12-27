<script setup>
import { computed, ref } from 'vue';
import { router, useForm, usePage } from '@inertiajs/vue3';
import ChildLayout from '@/Layouts/ChildLayout.vue';
import AvatarBadge from '@/Components/AvatarBadge.vue';
import AnimatedNumber from '@/Components/AnimatedNumber.vue';
import LandmarkHeader from '@/Components/LandmarkHeader.vue';

defineProps({
    player: { type: Object, required: true },
    streak: { type: Object, default: () => ({ current_streak: 0, active_today: false }) },
    dailyChallenge: { type: Object, default: null },
    wallet: { type: Object, required: true },
    banking: { type: Object, required: true },
    learning: { type: Object, required: true },
    levelInfo: { type: Object, required: true },
    gamification: { type: Object, required: true },
    savingsGoals: { type: Array, default: () => [] },
    familyRewards: { type: Array, default: () => [] },
    familyName: { type: String, default: 'Keluarga' },
    avatars: { type: Array, default: () => [] },
});

const page = usePage();
const flashError = computed(() => page.props.flash?.error);
const challengeLocalError = ref('');

const challengeForm = useForm({
    selected_option: '',
});

const submitChallenge = (dailyChallenge) => {
    challengeLocalError.value = '';
    if (!challengeForm.selected_option) {
        challengeLocalError.value = 'Pilih salah satu jawaban terlebih dahulu.';
        return;
    }

    let url = dailyChallenge?.submit_url;
    if (!url) {
        try {
            url = route('play.daily-challenge.answer');
        } catch {
            url = `${window.__FQ_BASE_PATH__ || ''}/play/daily-challenge`;
        }
    }

    challengeForm.post(url, {
        preserveScroll: true,
        onError: (errors) => {
            challengeLocalError.value = Object.values(errors)[0] || 'Gagal mengirim jawaban. Silakan coba lagi.';
        },
    });
};

const requestReward = (reward) => {
    router.post(route('play.rewards.request', reward.id), {}, { preserveScroll: true });
};
</script>

<template>
    <Head title="Beranda Saya" />
    <ChildLayout>
        <div
            class="rounded-3xl p-0.5"
            :class="player.equipped_theme_bg ? `bg-gradient-to-br ${player.equipped_theme_bg}` : ''"
        >
            <LandmarkHeader
                :title="`Halo, ${player.display_name}`"
                image="/images/landmarks/my-home.jpg"
                accent="#0F766E"
                soft-bg="#e2efef"
            >
                <template #aside>
                    <div class="flex flex-wrap items-center gap-2">
                        <div
                            class="inline-flex min-h-[42px] items-center gap-1.5 rounded-xl border border-[var(--color-line)] bg-[var(--color-paper)] px-3 text-xs font-extrabold tabular-nums"
                            :class="streak.current_streak > 0 ? 'text-[#c2410c]' : 'text-[var(--color-ink-muted)]'"
                        >
                            <span aria-hidden="true">{{ streak.current_streak > 0 ? '🔥' : '✨' }}</span>
                            <span>{{ streak.current_streak > 0 ? `${streak.current_streak} hari berturut` : 'Mulai Streak' }}</span>
                        </div>
                        <div class="fq-bob">
                            <AvatarBadge
                                :name="player.display_name"
                                :avatar-key="player.avatar_key"
                                :frame-key="player.equipped_frame_key"
                                :avatars="avatars"
                                size="md"
                            />
                        </div>
                        <Link
                            :href="route('play.shop.index')"
                            class="fq-btn inline-flex min-h-[42px] items-center justify-center rounded-xl bg-[var(--color-parent)] px-4 text-xs font-bold text-white"
                        >
                            Toko Avatar
                        </Link>
                        <Link
                            :href="route('play.profile.edit')"
                            class="fq-btn inline-flex min-h-[42px] items-center justify-center rounded-xl border border-[var(--color-line)] bg-[var(--color-paper)] px-4 text-xs font-bold text-[var(--color-ink)] hover:bg-[var(--color-surface-muted)]"
                        >
                            Profil
                        </Link>
                    </div>
                </template>

                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <Link
                        :href="route('play.finbank.wallet')"
                        class="fq-card fq-pop rounded-2xl border border-[#b7d9d9] bg-[var(--color-brand-soft)] p-5 hover:border-[var(--color-brand)]"
                        style="--d: 60ms"
                    >
                        <p class="text-xs font-semibold text-[var(--color-brand)]">Dompet VRp</p>
                        <p class="mt-1 text-xl font-extrabold text-[var(--color-ink)] tabular-nums">{{ wallet.balance_label }}</p>
                    </Link>
                    <Link
                        :href="route('play.finbank.savings')"
                        class="fq-card fq-pop rounded-2xl border border-[var(--color-line)] bg-[var(--color-paper)] p-5 hover:border-[var(--color-brand)]"
                        style="--d: 120ms"
                    >
                        <p class="text-xs font-semibold text-[var(--color-ink-muted)]">Tabungan Pintar</p>
                        <p class="mt-1 text-xl font-extrabold text-[var(--color-ink)] tabular-nums">{{ banking.savings_label }}</p>
                    </Link>
                    <Link
                        :href="route('play.finbank.deposits')"
                        class="fq-card fq-pop rounded-2xl border border-[var(--color-line)] bg-[var(--color-parent-soft)] p-5 hover:border-[var(--color-parent)]"
                        style="--d: 180ms"
                    >
                        <p class="text-xs font-semibold text-[var(--color-parent)]">Deposito Aktif</p>
                        <p class="mt-1 text-xl font-extrabold text-[var(--color-ink)] tabular-nums">{{ banking.deposits_label }}</p>
                    </Link>
                    <Link
                        :href="route('play.vouchers.index')"
                        class="fq-card fq-pop block rounded-2xl border border-transparent bg-[var(--color-accent-soft)] p-5 hover:border-[var(--color-accent)]"
                        style="--d: 240ms"
                    >
                        <p class="text-xs font-semibold text-[var(--color-accent)]">Lv {{ player.current_level }} · Total {{ player.total_xp }} XP</p>
                        <p class="mt-1 text-xl font-extrabold text-[var(--color-ink)]">
                            <AnimatedNumber :value="player.available_xp" suffix=" XP" />
                        </p>
                        <p class="mt-0.5 text-[11px] font-bold text-[var(--color-accent)]">XP Tersedia · Tukar → VRp</p>
                    </Link>
                </div>

                <div class="mt-5">
                    <div class="flex justify-between text-xs font-semibold text-[var(--color-ink-muted)]">
                        <span>Progres ke Level {{ levelInfo.next_level ?? levelInfo.level }}</span>
                        <span class="tabular-nums">
                            {{ levelInfo.next_min_xp !== null ? `${player.total_xp} / ${levelInfo.next_min_xp} XP (${levelInfo.progress_percent}%)` : 'Level Tertinggi Tercapai' }}
                        </span>
                    </div>
                    <div class="mt-1.5 h-3 w-full overflow-hidden rounded-full bg-[var(--color-surface-muted)]">
                        <div class="fq-progress h-full rounded-full bg-[var(--color-accent)]" :style="{ width: `${levelInfo.progress_percent}%` }" />
                    </div>
                </div>
            </LandmarkHeader>
        </div>

        <!-- Tebak Pilihan Hari Ini -->
        <section v-if="dailyChallenge" class="fq-enter mt-6 rounded-2xl border border-[#ebd3a5] bg-white/95 p-5 shadow-sm" style="--d: 100ms">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 class="text-base font-extrabold text-[var(--color-ink)]">Tebak Pilihan Hari Ini</h2>
                <span class="rounded-full bg-[var(--color-accent-soft)] px-2.5 py-0.5 text-xs font-bold text-[var(--color-accent)] tabular-nums">
                    +{{ dailyChallenge.xp_reward }} XP
                </span>
            </div>
            <p class="mt-2 text-sm font-medium text-[var(--color-ink)]">{{ dailyChallenge.question }}</p>

            <form v-if="!dailyChallenge.answered" class="mt-3 space-y-2.5" @submit.prevent="submitChallenge(dailyChallenge)">
                <div class="grid gap-2 sm:grid-cols-3">
                    <button
                        v-for="opt in dailyChallenge.options"
                        :key="opt.key"
                        type="button"
                        class="min-h-[44px] rounded-xl border px-3 py-2 text-left text-xs font-semibold transition-all"
                        :class="
                            challengeForm.selected_option === opt.key
                                ? 'border-[var(--color-brand)] bg-[var(--color-brand-soft)] text-[var(--color-brand)]'
                                : 'border-[var(--color-line)] bg-[var(--color-paper)] text-[var(--color-ink)] hover:border-[var(--color-brand)]'
                        "
                        @click="challengeForm.selected_option = opt.key; challengeLocalError = ''"
                    >
                        {{ opt.text }}
                    </button>
                </div>
                <p v-if="challengeLocalError || flashError" role="alert" class="rounded-lg bg-[var(--color-danger-soft)] px-3 py-2 text-xs font-semibold text-[var(--color-danger)]">
                    {{ challengeLocalError || flashError }}
                </p>
                <button
                    type="submit"
                    :disabled="!challengeForm.selected_option || challengeForm.processing"
                    class="fq-btn min-h-[42px] rounded-xl bg-[var(--color-brand)] px-5 text-xs font-bold text-white disabled:opacity-50"
                >
                    {{ challengeForm.processing ? 'Memeriksa...' : 'Kirim Jawaban' }}
                </button>
            </form>

            <div
                v-else
                class="mt-3 rounded-xl p-3.5 text-xs font-medium"
                :class="dailyChallenge.is_correct ? 'bg-[var(--color-brand-soft)] text-[#0c4a4a]' : 'bg-[var(--color-accent-soft)] text-[#78350f]'"
            >
                <p class="font-extrabold">
                    {{ dailyChallenge.is_correct ? `Benar! +${dailyChallenge.xp_awarded} XP diperoleh hari ini.` : 'Belum tepat hari ini — coba lagi besok!' }}
                </p>
                <p class="mt-1 leading-relaxed">{{ dailyChallenge.explanation }}</p>
            </div>
        </section>

        <section class="mt-6 grid gap-4 md:grid-cols-2 lg:grid-cols-4">
            <Link
                :href="route('play.learning.index')"
                class="fq-card fq-enter rounded-2xl border border-[var(--color-line)] bg-[var(--color-surface)] p-5 hover:border-[var(--color-brand)]"
                style="--d: 140ms"
            >
                <p class="text-xs font-bold text-[var(--color-brand)]">Knowledge Center</p>
                <h2 class="mt-1 text-lg font-extrabold text-[var(--color-ink)] tabular-nums">
                    {{ learning.completed_lessons }} / {{ learning.total_lessons }} Pelajaran
                </h2>
                <p class="mt-1 text-xs text-[var(--color-ink-muted)]">Lanjutkan materi & kuis →</p>
            </Link>

            <Link
                :href="route('play.quests.index')"
                class="fq-card fq-enter rounded-2xl border border-[var(--color-line)] bg-[var(--color-surface)] p-5 hover:border-[var(--color-parent)]"
                :class="gamification.claimable_quests > 0 ? 'fq-pulse-amber border-[#f5c24b]' : ''"
                style="--d: 200ms"
            >
                <p class="text-xs font-bold text-[var(--color-parent)]">Quest Center</p>
                <h2 class="mt-1 text-lg font-extrabold text-[var(--color-ink)] tabular-nums">
                    {{ gamification.active_quests }} Misi Aktif
                </h2>
                <p class="mt-1 text-xs" :class="gamification.claimable_quests > 0 ? 'font-bold text-[var(--color-accent)]' : 'text-[var(--color-ink-muted)]'">
                    {{ gamification.claimable_quests > 0 ? `${gamification.claimable_quests} siap diklaim! →` : 'Kerjakan misi harian & mingguan' }}
                </p>
            </Link>

            <Link
                :href="route('play.achievements.index')"
                class="fq-card fq-enter rounded-2xl border border-[var(--color-line)] bg-[var(--color-surface)] p-5 hover:border-[var(--color-accent)]"
                style="--d: 260ms"
            >
                <p class="text-xs font-bold text-[var(--color-accent)]">Achievement Hall</p>
                <h2 class="mt-1 text-lg font-extrabold text-[var(--color-ink)] tabular-nums">
                    {{ gamification.achievements_count }} Badge Diraih
                </h2>
                <p class="mt-1 text-xs text-[var(--color-ink-muted)]">{{ levelInfo.title }} ({{ levelInfo.progress_percent }}%)</p>
            </Link>

            <Link
                :href="route('play.leaderboard.index')"
                class="fq-card fq-enter rounded-2xl border border-[var(--color-line)] bg-[var(--color-surface)] p-5 hover:border-[var(--color-brand)]"
                style="--d: 320ms"
            >
                <p class="text-xs font-bold text-[var(--color-brand)]">Community Hall</p>
                <h2 class="mt-1 text-lg font-extrabold text-[var(--color-ink)]">Leaderboard Keluarga</h2>
                <p class="mt-1 text-xs text-[var(--color-ink-muted)]">Peringkat sehat satu keluarga</p>
            </Link>
        </section>

        <section v-if="savingsGoals.length > 0 || familyRewards.length > 0" class="mt-6 grid gap-4 md:grid-cols-2">
            <div v-if="savingsGoals.length > 0" class="fq-enter rounded-2xl border border-[var(--color-line)] bg-[var(--color-surface)] p-5" style="--d: 360ms">
                <div class="flex items-center justify-between gap-2">
                    <h2 class="text-base font-bold text-[var(--color-ink)]">Target Tabunganku</h2>
                    <Link :href="route('play.finbank.savings')" class="text-xs font-semibold text-[var(--color-brand)] hover:underline">Kelola</Link>
                </div>
                <ul class="mt-3 space-y-3">
                    <li v-for="goal in savingsGoals" :key="goal.id">
                        <div class="flex justify-between text-xs font-semibold">
                            <span>{{ goal.title }}</span>
                            <span class="tabular-nums">{{ goal.progress_percent }}% · Kurang {{ goal.shortfall_label }}</span>
                        </div>
                        <div class="mt-1 h-2.5 w-full overflow-hidden rounded-full bg-[var(--color-surface-muted)]">
                            <div class="fq-progress h-full rounded-full bg-[var(--color-brand)]" :style="{ width: `${goal.progress_percent}%` }" />
                        </div>
                    </li>
                </ul>
            </div>

            <div v-if="familyRewards.length > 0" class="fq-enter rounded-2xl border border-[var(--color-line)] bg-[var(--color-surface)] p-5" style="--d: 420ms">
                <h2 class="text-base font-bold text-[var(--color-ink)]">Hadiah Kesepakatan Orang Tua</h2>
                <ul class="mt-3 space-y-3">
                    <li v-for="rw in familyRewards" :key="rw.id" class="space-y-1.5">
                        <div class="flex items-center justify-between gap-2 text-xs font-semibold">
                            <span>{{ rw.title }}</span>
                            <span class="tabular-nums" :class="rw.is_reached ? 'font-bold text-[var(--color-accent)]' : ''">
                                {{ rw.is_reached ? 'Tercapai!' : `${rw.progress_percent}%` }}
                            </span>
                        </div>
                        <div class="h-2.5 w-full overflow-hidden rounded-full bg-[var(--color-surface-muted)]">
                            <div
                                class="fq-progress h-full rounded-full"
                                :class="rw.is_reached ? 'bg-[var(--color-brand)]' : 'bg-[var(--color-accent)]'"
                                :style="{ width: `${rw.progress_percent}%` }"
                            />
                        </div>
                        <div v-if="rw.is_reached" class="pt-0.5">
                            <span v-if="rw.is_requested" class="inline-block rounded-md bg-[var(--color-brand-soft)] px-2.5 py-1 text-[11px] font-bold text-[var(--color-brand)]">
                                Sudah Diminta ke Orang Tua
                            </span>
                            <button
                                v-else
                                type="button"
                                class="fq-btn rounded-lg bg-[var(--color-accent)] px-3 py-1.5 text-xs font-bold text-white"
                                @click="requestReward(rw)"
                            >
                                Minta Hadiah Sekarang!
                            </button>
                        </div>
                    </li>
                </ul>
            </div>
        </section>
    </ChildLayout>
</template>
