<script setup>
import ChildLayout from '@/Layouts/ChildLayout.vue';
import AvatarBadge from '@/Components/AvatarBadge.vue';
import AnimatedNumber from '@/Components/AnimatedNumber.vue';
import LandmarkHeader from '@/Components/LandmarkHeader.vue';

defineProps({
    player: {
        type: Object,
        required: true,
    },
    wallet: {
        type: Object,
        required: true,
    },
    banking: {
        type: Object,
        required: true,
    },
    learning: {
        type: Object,
        required: true,
    },
    levelInfo: {
        type: Object,
        required: true,
    },
    gamification: {
        type: Object,
        required: true,
    },
    savingsGoals: {
        type: Array,
        default: () => [],
    },
    familyRewards: {
        type: Array,
        default: () => [],
    },
    familyName: {
        type: String,
        default: 'Keluarga',
    },
    avatars: {
        type: Array,
        default: () => [],
    },
});
</script>

<template>
    <Head title="Beranda Saya" />
    <ChildLayout>
        <LandmarkHeader
            :title="`Halo, ${player.display_name}`"
            :subtitle="`${familyName} · Username @${player.login_username}`"
            eyebrow="My Home"
            image="/images/landmarks/my-home.jpg"
            accent="#0F766E"
            soft-bg="#e2efef"
        >
            <template #aside>
                <div class="flex flex-wrap items-center gap-2">
                    <div class="fq-bob">
                        <AvatarBadge :name="player.display_name" :avatar-key="player.avatar_key" :avatars="avatars" size="md" />
                    </div>
                    <Link
                        :href="route('play.profile.edit')"
                        class="fq-btn inline-flex min-h-[42px] items-center justify-center rounded-xl border border-[var(--color-line)] bg-[var(--color-paper)] px-4 text-xs font-bold text-[var(--color-ink)] hover:bg-[var(--color-surface-muted)]"
                    >
                        Ubah Profil & Avatar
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
                <div class="fq-card fq-pop rounded-2xl bg-[var(--color-accent-soft)] p-5" style="--d: 240ms">
                    <p class="text-xs font-semibold text-[var(--color-accent)]">Level {{ player.current_level }} · {{ levelInfo.title }}</p>
                    <p class="mt-1 text-xl font-extrabold text-[var(--color-ink)]">
                        <AnimatedNumber :value="player.total_xp" suffix=" XP" />
                    </p>
                </div>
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
                <p class="mt-1 text-xs text-[var(--color-ink-muted)]">{{ levelInfo.title }} ({{ levelInfo.progress_percent }}% ke level berikut)</p>
            </Link>

            <Link
                :href="route('play.leaderboard.index')"
                class="fq-card fq-enter rounded-2xl border border-[var(--color-line)] bg-[var(--color-surface)] p-5 hover:border-[var(--color-brand)]"
                style="--d: 320ms"
            >
                <p class="text-xs font-bold text-[var(--color-brand)]">Community Hall</p>
                <h2 class="mt-1 text-lg font-extrabold text-[var(--color-ink)]">Leaderboard Keluarga</h2>
                <p class="mt-1 text-xs text-[var(--color-ink-muted)]">Finance Genius, Smart Saver, Wealth Champion</p>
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
                            <span class="tabular-nums">{{ goal.target_label }} ({{ goal.progress_percent }}%)</span>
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
                    <li v-for="rw in familyRewards" :key="rw.id">
                        <div class="flex justify-between text-xs font-semibold">
                            <span>{{ rw.title }}</span>
                            <span class="tabular-nums" :class="rw.is_reached ? 'font-bold text-[var(--color-accent)]' : ''">
                                {{ rw.is_reached ? 'Tercapai!' : `${rw.progress_percent}%` }}
                            </span>
                        </div>
                        <div class="mt-1 h-2.5 w-full overflow-hidden rounded-full bg-[var(--color-surface-muted)]">
                            <div
                                class="fq-progress h-full rounded-full"
                                :class="rw.is_reached ? 'bg-[var(--color-brand)]' : 'bg-[var(--color-accent)]'"
                                :style="{ width: `${rw.progress_percent}%` }"
                            />
                        </div>
                    </li>
                </ul>
            </div>
        </section>
    </ChildLayout>
</template>
