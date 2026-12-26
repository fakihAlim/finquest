<script setup>
import { useForm } from '@inertiajs/vue3';
import ChildLayout from '@/Layouts/ChildLayout.vue';

defineProps({
    daily: { type: Array, required: true },
    weekly: { type: Array, required: true },
    special: { type: Array, required: true },
    levelInfo: { type: Object, required: true },
    totalXp: { type: Number, required: true },
});

const claimForm = useForm({});

const claim = (playerQuestId) => {
    claimForm.post(route('play.quests.claim', playerQuestId), {
        preserveScroll: true,
    });
};

const sections = [
    { key: 'daily', title: 'Misi Harian', subtitle: 'Diperbarui setiap hari pukul 00:01 WIB.' },
    { key: 'weekly', title: 'Misi Mingguan', subtitle: 'Diperbarui setiap Senin pukul 00:02 WIB.' },
    { key: 'special', title: 'Misi Khusus', subtitle: 'Target pencapaian besar yang dapat diselesaikan satu kali.' },
];
</script>

<template>
    <Head title="Quest Center" />
    <ChildLayout>
        <section class="rounded-2xl border border-[var(--color-line)] bg-[var(--color-surface)] p-6 sm:p-8">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h1 class="text-2xl font-extrabold tracking-tight text-[var(--color-ink)] sm:text-3xl">Quest Center</h1>
                    <p class="mt-1 text-sm text-[var(--color-ink-muted)]">
                        Selesaikan misi belajar dan menabung untuk mengumpulkan XP dan hadiah VRp resmi.
                    </p>
                </div>
                <div class="rounded-xl bg-[var(--color-accent-soft)] px-4 py-3 text-right">
                    <p class="text-xs font-bold text-[var(--color-accent)]">Level {{ levelInfo.level }} · {{ levelInfo.title }}</p>
                    <p class="text-xl font-extrabold text-[var(--color-ink)] tabular-nums">{{ totalXp }} XP</p>
                </div>
            </div>

            <div class="mt-5">
                <div class="flex justify-between text-xs font-semibold text-[var(--color-ink-muted)]">
                    <span>Progres ke Level {{ levelInfo.next_level ?? levelInfo.level }}</span>
                    <span class="tabular-nums">
                        {{ levelInfo.next_min_xp !== null ? `${totalXp} / ${levelInfo.next_min_xp} XP (${levelInfo.progress_percent}%)` : 'Level Tertinggi Tercapai' }}
                    </span>
                </div>
                <div class="mt-1.5 h-2.5 w-full overflow-hidden rounded-full bg-[var(--color-surface-muted)]">
                    <div
                        class="h-full rounded-full bg-[var(--color-brand)] transition-all"
                        :style="{ width: `${levelInfo.progress_percent}%` }"
                    />
                </div>
            </div>
        </section>

        <div class="mt-8 space-y-8">
            <section v-for="section in sections" :key="section.key">
                <h2 class="text-xl font-bold text-[var(--color-ink)]">{{ section.title }}</h2>
                <p class="mt-0.5 text-sm text-[var(--color-ink-muted)]">{{ section.subtitle }}</p>

                <div
                    v-if="(section.key === 'daily' ? daily : section.key === 'weekly' ? weekly : special).length === 0"
                    class="mt-4 rounded-xl border border-dashed border-[var(--color-line)] bg-[var(--color-surface)] p-5 text-sm text-[var(--color-ink-muted)]"
                >
                    Belum ada misi aktif untuk kategori ini.
                </div>

                <div v-else class="mt-4 grid gap-4 md:grid-cols-2">
                    <article
                        v-for="quest in section.key === 'daily' ? daily : section.key === 'weekly' ? weekly : special"
                        :key="quest.id"
                        class="flex flex-col justify-between rounded-2xl border border-[var(--color-line)] bg-[var(--color-surface)] p-5"
                    >
                        <div>
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span
                                    class="rounded-md px-2 py-0.5 text-xs font-bold"
                                    :class="
                                        quest.status === 'rewarded'
                                            ? 'bg-[var(--color-surface-muted)] text-[var(--color-ink-muted)]'
                                            : quest.status === 'completed'
                                                ? 'bg-[var(--color-brand-soft)] text-[var(--color-brand)]'
                                                : 'bg-[var(--color-parent-soft)] text-[var(--color-parent)]'
                                    "
                                >
                                    {{ quest.status === 'rewarded' ? 'Hadiah Diklaim' : quest.status === 'completed' ? 'Siap Diklaim' : 'Berjalan' }}
                                </span>
                                <span class="text-xs font-bold text-[var(--color-accent)] tabular-nums">
                                    +{{ quest.xp_reward }} XP
                                    <span v-if="quest.vrp_reward_label"> · +{{ quest.vrp_reward_label }}</span>
                                </span>
                            </div>
                            <h3 class="mt-3 text-base font-extrabold text-[var(--color-ink)]">{{ quest.title }}</h3>
                            <p class="mt-1 text-sm text-[var(--color-ink-muted)]">{{ quest.description }}</p>
                        </div>

                        <div class="mt-4">
                            <div class="flex justify-between text-xs font-semibold text-[var(--color-ink-muted)]">
                                <span>Progres</span>
                                <span class="tabular-nums">{{ quest.progress_value }} / {{ quest.target_value }}</span>
                            </div>
                            <div class="mt-1.5 h-2 w-full overflow-hidden rounded-full bg-[var(--color-surface-muted)]">
                                <div
                                    class="h-full rounded-full transition-all"
                                    :class="quest.status === 'active' ? 'bg-[var(--color-parent)]' : 'bg-[var(--color-brand)]'"
                                    :style="{ width: `${quest.progress_percent}%` }"
                                />
                            </div>

                            <button
                                v-if="quest.status === 'completed'"
                                type="button"
                                :disabled="claimForm.processing"
                                class="mt-4 inline-flex min-h-[44px] w-full items-center justify-center rounded-xl bg-[var(--color-brand)] px-4 text-sm font-bold text-white hover:bg-[var(--color-brand-hover)] disabled:opacity-60"
                                @click="claim(quest.id)"
                            >
                                {{ claimForm.processing ? 'Mengklaim...' : 'Klaim Hadiah' }}
                            </button>
                        </div>
                    </article>
                </div>
            </section>
        </div>
    </ChildLayout>
</template>
