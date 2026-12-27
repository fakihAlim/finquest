<script setup>
import { ref, computed } from 'vue';
import ChildLayout from '@/Layouts/ChildLayout.vue';
import AnimatedNumber from '@/Components/AnimatedNumber.vue';
import LandmarkHeader from '@/Components/LandmarkHeader.vue';

const props = defineProps({
    levelInfo: { type: Object, required: true },
    totalXp: { type: Number, required: true },
    availableXp: { type: Number, default: 0 },
    spentXp: { type: Number, default: 0 },
    achievements: { type: Array, required: true },
    unlockedCount: { type: Number, required: true },
    totalCount: { type: Number, required: true },
    recentXp: { type: Array, required: true },
});

const filter = ref('all'); // all | unlocked | locked

const filteredBadges = computed(() => {
    if (filter.value === 'unlocked') return props.achievements.filter((b) => b.is_unlocked);
    if (filter.value === 'locked') return props.achievements.filter((b) => !b.is_unlocked);
    return props.achievements;
});
</script>

<template>
    <Head title="Achievement Hall" />
    <ChildLayout>
        <LandmarkHeader
            title="Achievement Hall"
            subtitle="Kumpulkan badge pencapaian dari kebiasaan belajar, menabung, dan menyelesaikan misi."
            eyebrow="Koleksi Badge & XP"
            image="/images/landmarks/achievement-hall.jpg"
            accent="#4338CA"
            soft-bg="#e8e7fc"
        >
            <div class="grid gap-4 sm:grid-cols-3">
                <div class="fq-card fq-pop rounded-2xl bg-[var(--color-brand-soft)] p-4" style="--d: 60ms">
                    <p class="text-xs font-semibold text-[var(--color-brand)]">Badge Diraih</p>
                    <p class="mt-1 text-2xl font-extrabold tabular-nums">
                        <AnimatedNumber :value="unlockedCount" /> / {{ totalCount }}
                    </p>
                </div>
                <div class="fq-card fq-pop rounded-2xl bg-[var(--color-accent-soft)] p-4" style="--d: 120ms">
                    <p class="text-xs font-semibold text-[var(--color-accent)]">Total XP (Level)</p>
                    <p class="mt-1 text-2xl font-extrabold">
                        <AnimatedNumber :value="totalXp" suffix=" XP" />
                    </p>
                    <p class="mt-0.5 text-xs font-semibold text-[var(--color-ink-muted)] tabular-nums">
                        XP Tersedia: <strong class="text-[var(--color-brand)]">{{ availableXp }} XP</strong>
                    </p>
                    <Link :href="route('play.vouchers.index')" class="mt-1 inline-block text-xs font-bold text-[var(--color-brand)] hover:underline">
                        Tukar ke Voucher VRp →
                    </Link>
                </div>
                <div class="fq-card fq-pop rounded-2xl bg-[var(--color-parent-soft)] p-4" style="--d: 180ms">
                    <p class="text-xs font-semibold text-[var(--color-parent)]">Pangkat Saat Ini</p>
                    <p class="mt-1 text-xl font-extrabold">Level {{ levelInfo.level }} · {{ levelInfo.title }}</p>
                </div>
            </div>

            <div class="mt-5 flex flex-wrap gap-2">
                <button
                    v-for="tab in [
                        { key: 'all', label: `Semua (${totalCount})` },
                        { key: 'unlocked', label: `Diraih (${unlockedCount})` },
                        { key: 'locked', label: `Belum Terbuka (${totalCount - unlockedCount})` },
                    ]"
                    :key="tab.key"
                    type="button"
                    class="fq-btn rounded-xl border px-3.5 py-2 text-xs font-bold transition-all"
                    :class="
                        filter === tab.key
                            ? 'border-[#4338CA] bg-[#4338CA] text-white shadow-sm'
                            : 'border-[var(--color-line)] bg-[var(--color-paper)] text-[var(--color-ink-muted)] hover:text-[var(--color-ink)]'
                    "
                    @click="filter = tab.key"
                >
                    {{ tab.label }}
                </button>
            </div>
        </LandmarkHeader>

        <TransitionGroup name="fq-list" tag="section" class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4" aria-label="Daftar badge">
            <article
                v-for="badge in filteredBadges"
                :key="badge.id"
                class="fq-card rounded-2xl border p-5"
                :class="
                    badge.is_unlocked
                        ? 'fq-shine-card border-[var(--color-line)] bg-[var(--color-surface)]'
                        : 'fq-wiggle-hover border-dashed border-[var(--color-line)] bg-[var(--color-paper)] opacity-80'
                "
            >
                <div
                    class="inline-flex h-12 w-12 items-center justify-center rounded-2xl text-white shadow-sm transition-transform"
                    :class="badge.is_unlocked ? 'fq-bob' : ''"
                    :style="{ backgroundColor: badge.is_unlocked ? badge.badge_color : '#9ca3af' }"
                    aria-hidden="true"
                >
                    <svg v-if="badge.is_unlocked" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M12 2l2.6 6.2L21 9l-4.8 4.4L17.6 20 12 16.6 6.4 20l1.4-6.6L3 9l6.4-.8z" />
                    </svg>
                    <svg v-else width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="5" y="11" width="14" height="10" rx="2" />
                        <path d="M8 11V7a4 4 0 0 1 8 0v4" />
                    </svg>
                </div>
                <h2 class="mt-3 text-base font-bold text-[var(--color-ink)]">{{ badge.title }}</h2>
                <p class="mt-1 text-xs leading-relaxed text-[var(--color-ink-muted)]">{{ badge.description }}</p>
                <div v-if="!badge.is_unlocked" class="mt-3">
                    <div class="flex justify-between text-[11px] font-semibold text-[var(--color-ink-muted)] tabular-nums">
                        <span>Progres</span>
                        <span>{{ badge.current_value }} / {{ badge.target_value }}</span>
                    </div>
                    <div class="mt-1 h-2 w-full overflow-hidden rounded-full bg-[var(--color-surface-muted)]">
                        <div class="fq-progress h-full rounded-full bg-[var(--color-parent)]" :style="{ width: `${badge.progress_percent}%` }" />
                    </div>
                </div>
                <p v-else class="mt-3 text-xs font-semibold text-[var(--color-brand)]">
                    Diraih {{ badge.awarded_at_label }}
                </p>
            </article>
        </TransitionGroup>

        <section class="fq-enter mt-8 rounded-3xl border border-[var(--color-line)] bg-[var(--color-surface)] p-6" style="--d: 180ms">
            <h2 class="text-lg font-bold text-[var(--color-ink)]">Riwayat XP Ledger</h2>
            <p class="mt-0.5 text-xs text-[var(--color-ink-muted)]">XP tidak dapat dibeli dengan VRp dan dicatat terpisah dari ledger keuangan.</p>

            <p v-if="recentXp.length === 0" class="mt-4 text-sm text-[var(--color-ink-muted)]">
                Belum ada riwayat XP. Mulailah dengan membaca satu pelajaran di Knowledge Center.
            </p>
            <ul v-else class="mt-4 divide-y divide-[var(--color-line)] text-sm">
                <li
                    v-for="(xp, idx) in recentXp"
                    :key="xp.id"
                    class="fq-enter flex flex-wrap items-center justify-between gap-3 py-3 transition-colors hover:bg-[var(--color-paper)]"
                    :style="{ '--d': `${idx * 40}ms` }"
                >
                    <div>
                        <p class="font-semibold text-[var(--color-ink)]">{{ xp.reason }}</p>
                        <p class="text-xs text-[var(--color-ink-muted)] tabular-nums">{{ xp.created_at_label }}</p>
                    </div>
                    <span class="rounded-lg px-2.5 py-1 text-xs font-extrabold tabular-nums" :class="xp.amount >= 0 ? 'bg-[var(--color-brand-soft)] text-[var(--color-brand)]' : 'bg-[var(--color-danger-soft)] text-[var(--color-danger)]'">
                        {{ xp.amount >= 0 ? `+${xp.amount}` : xp.amount }} XP
                    </span>
                </li>
            </ul>
        </section>
    </ChildLayout>
</template>
