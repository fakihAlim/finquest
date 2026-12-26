<script setup>
import ChildLayout from '@/Layouts/ChildLayout.vue';

defineProps({
    levelInfo: { type: Object, required: true },
    totalXp: { type: Number, required: true },
    achievements: { type: Array, required: true },
    unlockedCount: { type: Number, required: true },
    totalCount: { type: Number, required: true },
    recentXp: { type: Array, required: true },
});
</script>

<template>
    <Head title="Achievement Hall" />
    <ChildLayout>
        <section class="rounded-2xl border border-[var(--color-line)] bg-[var(--color-surface)] p-6 sm:p-8">
            <h1 class="text-2xl font-extrabold tracking-tight text-[var(--color-ink)] sm:text-3xl">Achievement Hall</h1>
            <p class="mt-1 text-sm text-[var(--color-ink-muted)]">
                Kumpulkan badge pencapaian dari kebiasaan belajar, menabung, dan menyelesaikan misi.
            </p>

            <div class="mt-6 grid gap-4 sm:grid-cols-3">
                <div class="rounded-xl bg-[var(--color-brand-soft)] p-4">
                    <p class="text-xs font-semibold text-[var(--color-brand)]">Badge Diraih</p>
                    <p class="mt-1 text-2xl font-extrabold tabular-nums">{{ unlockedCount }} / {{ totalCount }}</p>
                </div>
                <div class="rounded-xl bg-[var(--color-accent-soft)] p-4">
                    <p class="text-xs font-semibold text-[var(--color-accent)]">Total XP</p>
                    <p class="mt-1 text-2xl font-extrabold tabular-nums">{{ totalXp }} XP</p>
                </div>
                <div class="rounded-xl bg-[var(--color-parent-soft)] p-4">
                    <p class="text-xs font-semibold text-[var(--color-parent)]">Pangkat Saat Ini</p>
                    <p class="mt-1 text-xl font-extrabold">Level {{ levelInfo.level }} · {{ levelInfo.title }}</p>
                </div>
            </div>
        </section>

        <section class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4" aria-label="Daftar badge">
            <article
                v-for="badge in achievements"
                :key="badge.id"
                class="rounded-2xl border p-5"
                :class="
                    badge.is_unlocked
                        ? 'border-[var(--color-line)] bg-[var(--color-surface)]'
                        : 'border-dashed border-[var(--color-line)] bg-[var(--color-paper)] opacity-75'
                "
            >
                <div
                    class="inline-flex h-11 w-11 items-center justify-center rounded-xl text-sm font-extrabold text-white"
                    :style="{ backgroundColor: badge.is_unlocked ? badge.badge_color : '#9ca3af' }"
                    aria-hidden="true"
                >
                    {{ badge.is_unlocked ? 'OK' : '--' }}
                </div>
                <h2 class="mt-3 text-base font-bold text-[var(--color-ink)]">{{ badge.title }}</h2>
                <p class="mt-1 text-xs leading-relaxed text-[var(--color-ink-muted)]">{{ badge.description }}</p>
                <p class="mt-3 text-xs font-semibold" :class="badge.is_unlocked ? 'text-[var(--color-brand)]' : 'text-[var(--color-ink-muted)]'">
                    {{ badge.is_unlocked ? `Diraih ${badge.awarded_at_label}` : 'Belum terbuka' }}
                </p>
            </article>
        </section>

        <section class="mt-8 rounded-2xl border border-[var(--color-line)] bg-[var(--color-surface)] p-6">
            <h2 class="text-lg font-bold text-[var(--color-ink)]">Riwayat XP Ledger</h2>
            <p class="mt-0.5 text-xs text-[var(--color-ink-muted)]">XP tidak dapat dibeli dengan VRp dan dicatat terpisah dari ledger keuangan.</p>

            <p v-if="recentXp.length === 0" class="mt-4 text-sm text-[var(--color-ink-muted)]">
                Belum ada riwayat XP. Mulailah dengan membaca satu pelajaran di Knowledge Center.
            </p>
            <ul v-else class="mt-4 divide-y divide-[var(--color-line)] text-sm">
                <li v-for="xp in recentXp" :key="xp.id" class="flex flex-wrap items-center justify-between gap-3 py-3">
                    <div>
                        <p class="font-semibold text-[var(--color-ink)]">{{ xp.reason }}</p>
                        <p class="text-xs text-[var(--color-ink-muted)] tabular-nums">{{ xp.created_at_label }}</p>
                    </div>
                    <span class="font-extrabold tabular-nums" :class="xp.amount >= 0 ? 'text-[var(--color-brand)]' : 'text-[var(--color-danger)]'">
                        {{ xp.amount >= 0 ? `+${xp.amount}` : xp.amount }} XP
                    </span>
                </li>
            </ul>
        </section>
    </ChildLayout>
</template>
