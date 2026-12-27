<script setup>
import { ref } from 'vue';
import { useForm } from '@inertiajs/vue3';
import ChildLayout from '@/Layouts/ChildLayout.vue';
import AnimatedNumber from '@/Components/AnimatedNumber.vue';
import ConfettiBurst from '@/Components/ConfettiBurst.vue';
import LandmarkHeader from '@/Components/LandmarkHeader.vue';

defineProps({
    daily: { type: Array, required: true },
    weekly: { type: Array, required: true },
    special: { type: Array, required: true },
    levelInfo: { type: Object, required: true },
    totalXp: { type: Number, required: true },
    availableXp: { type: Number, default: 0 },
    spentXp: { type: Number, default: 0 },
});

const claimForm = useForm({});
const confettiTick = ref(0);

const claim = (playerQuestId) => {
    claimForm.post(route('play.quests.claim', playerQuestId), {
        preserveScroll: true,
        onSuccess: () => {
            confettiTick.value += 1;
        },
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
        <ConfettiBurst :trigger="confettiTick" :count="36" />

        <LandmarkHeader
            title="Quest Center"
            subtitle="Selesaikan misi belajar dan menabung untuk mengumpulkan XP dan hadiah VRp resmi."
            eyebrow="Misi Harian & Mingguan"
            image="/images/landmarks/quest-center.jpg"
            accent="#B45309"
            soft-bg="#fcf0d8"
        >
            <template #aside>
                <div class="fq-pop rounded-2xl bg-[var(--color-accent-soft)] px-4 py-3 text-right">
                    <p class="text-xs font-bold text-[var(--color-accent)]">Level {{ levelInfo.level }} · {{ levelInfo.title }}</p>
                    <p class="text-xl font-extrabold text-[var(--color-ink)]">
                        <AnimatedNumber :value="totalXp" suffix=" XP" />
                    </p>
                    <p class="text-[11px] font-semibold text-[var(--color-ink-muted)] tabular-nums">
                        Siap ditukar: <strong class="text-[var(--color-brand)]">{{ availableXp }} XP</strong>
                    </p>
                    <Link :href="route('play.vouchers.index')" class="mt-0.5 inline-block text-[11px] font-bold text-[var(--color-brand)] hover:underline">
                        Tukar XP →
                    </Link>
                </div>
            </template>

            <div>
                <div class="flex justify-between text-xs font-semibold text-[var(--color-ink-muted)]">
                    <span>Progres ke Level {{ levelInfo.next_level ?? levelInfo.level }}</span>
                    <span class="tabular-nums">
                        {{ levelInfo.next_min_xp !== null ? `${totalXp} / ${levelInfo.next_min_xp} XP (${levelInfo.progress_percent}%)` : 'Level Tertinggi Tercapai' }}
                    </span>
                </div>
                <div class="mt-1.5 h-3 w-full overflow-hidden rounded-full bg-[var(--color-surface-muted)]">
                    <div
                        class="fq-progress h-full rounded-full bg-[var(--color-brand)]"
                        :style="{ width: `${levelInfo.progress_percent}%` }"
                    />
                </div>
            </div>
        </LandmarkHeader>

        <div class="mt-8 space-y-8">
            <section v-for="(section, sIdx) in sections" :key="section.key" class="fq-enter" :style="{ '--d': `${100 + sIdx * 90}ms` }">
                <h2 class="text-xl font-bold text-[var(--color-ink)]">{{ section.title }}</h2>
                <p class="mt-0.5 text-sm text-[var(--color-ink-muted)]">{{ section.subtitle }}</p>

                <div
                    v-if="(section.key === 'daily' ? daily : section.key === 'weekly' ? weekly : special).length === 0"
                    class="mt-4 rounded-2xl border border-dashed border-[var(--color-line)] bg-[var(--color-surface)] p-5 text-sm text-[var(--color-ink-muted)]"
                >
                    Belum ada misi aktif untuk kategori ini.
                </div>

                <div v-else class="mt-4 grid gap-4 md:grid-cols-2">
                    <article
                        v-for="(quest, qIdx) in section.key === 'daily' ? daily : section.key === 'weekly' ? weekly : special"
                        :key="quest.id"
                        class="fq-card fq-enter flex flex-col justify-between rounded-2xl border bg-[var(--color-surface)] p-5"
                        :class="quest.status === 'completed' ? 'border-[#f5c24b] ring-2 ring-[#fcf0d8]' : 'border-[var(--color-line)]'"
                        :style="{ '--d': `${140 + qIdx * 65}ms` }"
                    >
                        <div>
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span
                                    class="rounded-md px-2.5 py-0.5 text-xs font-bold"
                                    :class="
                                        quest.status === 'rewarded'
                                            ? 'bg-[var(--color-surface-muted)] text-[var(--color-ink-muted)]'
                                            : quest.status === 'completed'
                                                ? 'fq-pulse-amber bg-[var(--color-accent)] text-white'
                                                : 'bg-[var(--color-parent-soft)] text-[var(--color-parent)]'
                                    "
                                >
                                    {{ quest.status === 'rewarded' ? 'Hadiah Diklaim' : quest.status === 'completed' ? 'Siap Diklaim!' : 'Berjalan' }}
                                </span>
                                <span class="text-xs font-extrabold text-[var(--color-accent)] tabular-nums">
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
                            <div class="mt-1.5 h-2.5 w-full overflow-hidden rounded-full bg-[var(--color-surface-muted)]">
                                <div
                                    class="fq-progress h-full rounded-full"
                                    :class="quest.status === 'active' ? 'bg-[var(--color-parent)]' : 'bg-[var(--color-brand)]'"
                                    :style="{ width: `${quest.progress_percent}%` }"
                                />
                            </div>

                            <button
                                v-if="quest.status === 'completed'"
                                type="button"
                                :disabled="claimForm.processing"
                                class="fq-btn fq-pulse-teal mt-4 inline-flex min-h-[44px] w-full items-center justify-center rounded-xl bg-[var(--color-brand)] px-4 text-sm font-bold text-white hover:bg-[var(--color-brand-hover)] disabled:opacity-60"
                                @click="claim(quest.id)"
                            >
                                {{ claimForm.processing ? 'Mengklaim...' : 'Klaim Hadiah Sekarang!' }}
                            </button>
                            <Link
                                v-else-if="quest.status === 'active' && quest.action_url"
                                :href="quest.action_url"
                                class="fq-btn mt-4 inline-flex min-h-[44px] w-full items-center justify-center rounded-xl bg-[var(--color-parent)] px-4 text-sm font-bold text-white hover:bg-[var(--color-parent-hover)]"
                            >
                                {{ quest.action_label || 'Kerjakan Misi' }} →
                            </Link>
                            <p
                                v-else-if="quest.status === 'rewarded'"
                                class="mt-4 inline-flex min-h-[40px] w-full items-center justify-center rounded-xl bg-[var(--color-surface-muted)] px-4 text-xs font-bold text-[var(--color-ink-muted)]"
                            >
                                Misi tuntas & hadiah diterima
                            </p>
                        </div>
                    </article>
                </div>
            </section>
        </div>
    </ChildLayout>
</template>
