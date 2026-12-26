<script setup>
import ChildLayout from '@/Layouts/ChildLayout.vue';
import AvatarBadge from '@/Components/AvatarBadge.vue';

defineProps({
    familyName: { type: String, required: true },
    periodKey: { type: String, required: true },
    boards: { type: Array, required: true },
    avatars: { type: Array, default: () => [] },
});
</script>

<template>
    <Head title="Leaderboard Keluarga" />
    <ChildLayout>
        <section class="border-b border-[var(--color-line)] pb-5">
            <h1 class="text-2xl font-extrabold tracking-tight text-[var(--color-ink)] sm:text-3xl">Leaderboard {{ familyName }}</h1>
            <p class="mt-1 text-sm text-[var(--color-ink-muted)]">
                Kompetisi sehat hanya antar-saudara dalam keluargamu sendiri. Tanggal snapshot: <strong class="tabular-nums">{{ periodKey }}</strong>.
            </p>
        </section>

        <div class="mt-6 grid gap-6 lg:grid-cols-3">
            <section
                v-for="board in boards"
                :key="board.id"
                class="rounded-2xl border border-[var(--color-line)] bg-[var(--color-surface)] p-6"
            >
                <h2 class="text-lg font-extrabold text-[var(--color-ink)]">{{ board.title }}</h2>
                <p class="mt-1 text-xs leading-relaxed text-[var(--color-ink-muted)]">{{ board.description }}</p>

                <p v-if="board.entries.length === 0" class="mt-5 text-sm text-[var(--color-ink-muted)]">
                    Belum ada data peringkat keluarga.
                </p>

                <ul v-else class="mt-5 space-y-2.5">
                    <li
                        v-for="entry in board.entries"
                        :key="entry.player_id"
                        class="flex items-center justify-between gap-3 rounded-xl border p-3"
                        :class="
                            entry.is_me
                                ? 'border-[var(--color-brand)] bg-[var(--color-brand-soft)]'
                                : 'border-[var(--color-line)] bg-[var(--color-paper)]'
                        "
                    >
                        <div class="flex min-w-0 items-center gap-2.5">
                            <span class="w-6 shrink-0 text-center text-sm font-extrabold text-[var(--color-parent)] tabular-nums">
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
