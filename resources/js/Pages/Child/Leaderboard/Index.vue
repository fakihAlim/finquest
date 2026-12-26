<script setup>
import ChildLayout from '@/Layouts/ChildLayout.vue';
import AvatarBadge from '@/Components/AvatarBadge.vue';
import LandmarkHeader from '@/Components/LandmarkHeader.vue';

defineProps({
    familyName: { type: String, required: true },
    periodKey: { type: String, required: true },
    boards: { type: Array, required: true },
    avatars: { type: Array, default: () => [] },
});

const rankStyle = (rank) => {
    if (rank === 1) return 'bg-[#f5c24b] text-[#5c3602]';
    if (rank === 2) return 'bg-[#e2e8f0] text-[#334155]';
    if (rank === 3) return 'bg-[#f0c7a4] text-[#6d3411]';
    return 'bg-[var(--color-surface-muted)] text-[var(--color-parent)]';
};
</script>

<template>
    <Head title="Leaderboard Keluarga" />
    <ChildLayout>
        <LandmarkHeader
            :title="`Leaderboard ${familyName}`"
            :subtitle="`Kompetisi sehat antar-saudara dalam keluargamu sendiri. Snapshot: ${periodKey}.`"
            eyebrow="Community Hall"
            image="/images/landmarks/community-hall.jpg"
            accent="#15803D"
            soft-bg="#dcf5e3"
        />

        <div class="mt-6 grid gap-6 lg:grid-cols-3">
            <section
                v-for="(board, bIdx) in boards"
                :key="board.id"
                class="fq-card fq-enter rounded-3xl border border-[var(--color-line)] bg-[var(--color-surface)] p-6"
                :style="{ '--d': `${80 + bIdx * 80}ms` }"
            >
                <h2 class="text-lg font-extrabold text-[var(--color-ink)]">{{ board.title }}</h2>
                <p class="mt-1 text-xs leading-relaxed text-[var(--color-ink-muted)]">{{ board.description }}</p>

                <p v-if="board.entries.length === 0" class="mt-5 text-sm text-[var(--color-ink-muted)]">
                    Belum ada data peringkat keluarga.
                </p>

                <ul v-else class="mt-5 space-y-2.5">
                    <li
                        v-for="(entry, eIdx) in board.entries"
                        :key="entry.player_id"
                        class="fq-enter flex items-center justify-between gap-3 rounded-2xl border p-3 transition-transform hover:scale-[1.02]"
                        :class="
                            entry.is_me
                                ? 'border-[var(--color-brand)] bg-[var(--color-brand-soft)] shadow-sm'
                                : 'border-[var(--color-line)] bg-[var(--color-paper)]'
                        "
                        :style="{ '--d': `${140 + bIdx * 80 + eIdx * 55}ms` }"
                    >
                        <div class="flex min-w-0 items-center gap-2.5">
                            <span
                                class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-full text-xs font-extrabold tabular-nums"
                                :class="[rankStyle(entry.rank), entry.rank === 1 ? 'fq-bob' : '']"
                            >
                                #{{ entry.rank }}
                            </span>
                            <AvatarBadge :name="entry.display_name" :avatar-key="entry.avatar_key" :avatars="avatars" size="sm" />
                            <div class="min-w-0">
                                <p class="truncate text-sm font-bold text-[var(--color-ink)]">
                                    {{ entry.display_name }}
                                    <span v-if="entry.is_me" class="text-xs font-semibold text-[var(--color-brand)]">(Kamu)</span>
                                </p>
                                <p class="text-[11px] text-[var(--color-ink-muted)] tabular-nums">Level {{ entry.level }}</p>
                            </div>
                        </div>
                        <span class="shrink-0 text-sm font-extrabold text-[var(--color-ink)] tabular-nums">
                            {{ entry.display_value }}
                        </span>
                    </li>
                </ul>
            </section>
        </div>
    </ChildLayout>
</template>
