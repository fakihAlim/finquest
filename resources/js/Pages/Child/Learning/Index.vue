<script setup>
import { ref, computed } from 'vue';
import ChildLayout from '@/Layouts/ChildLayout.vue';
import LandmarkHeader from '@/Components/LandmarkHeader.vue';

const props = defineProps({
    categories: { type: Array, required: true },
});

const selectedCategory = ref('all');

const difficultyLabel = (d) => {
    const map = { pemula: 'Pemula', menengah: 'Menengah', lanjut: 'Lanjut' };
    return map[d] || d;
};

const allModules = computed(() =>
    props.categories.flatMap((cat) =>
        cat.modules.map((mod) => ({
            ...mod,
            category_id: cat.id,
            category_title: cat.title,
        })),
    ),
);

const filteredModules = computed(() => {
    if (selectedCategory.value === 'all') return allModules.value;
    return allModules.value.filter((mod) => mod.category_id === selectedCategory.value);
});
</script>

<template>
    <Head title="Knowledge Center" />
    <ChildLayout>
        <LandmarkHeader
            title="Knowledge Center"
            subtitle="Pilih modul untuk membaca pelajaran seru dan mengerjakan kuis berhadiah XP di dalamnya."
            eyebrow="Belajar & Kuis"
            image="/images/landmarks/knowledge-center.jpg"
            accent="#0369A1"
            soft-bg="#e0f2fe"
        >
            <div v-if="categories.length > 0" class="flex flex-wrap gap-2">
                <button
                    type="button"
                    class="fq-btn rounded-xl border px-3.5 py-2 text-xs font-bold transition-all"
                    :class="
                        selectedCategory === 'all'
                            ? 'border-[#0369A1] bg-[#0369A1] text-white shadow-sm'
                            : 'border-[var(--color-line)] bg-[var(--color-paper)] text-[var(--color-ink-muted)] hover:text-[var(--color-ink)]'
                    "
                    @click="selectedCategory = 'all'"
                >
                    Semua Modul ({{ allModules.length }})
                </button>
                <button
                    v-for="cat in categories"
                    :key="`cat-tab-${cat.id}`"
                    type="button"
                    class="fq-btn rounded-xl border px-3.5 py-2 text-xs font-bold transition-all"
                    :class="
                        selectedCategory === cat.id
                            ? 'border-[#0369A1] bg-[#0369A1] text-white shadow-sm'
                            : 'border-[var(--color-line)] bg-[var(--color-paper)] text-[var(--color-ink-muted)] hover:text-[var(--color-ink)]'
                    "
                    @click="selectedCategory = cat.id"
                >
                    {{ cat.title }} ({{ cat.modules.length }})
                </button>
            </div>
        </LandmarkHeader>

        <div
            v-if="allModules.length === 0"
            class="mt-6 rounded-2xl border border-dashed border-[var(--color-line)] bg-[var(--color-surface)] p-8 text-center text-sm text-[var(--color-ink-muted)]"
        >
            Belum ada materi pembelajaran yang dipublikasikan.
        </div>

        <TransitionGroup
            v-else
            name="fq-list"
            tag="section"
            aria-label="Daftar modul belajar"
            class="mt-6 grid gap-4 md:grid-cols-2"
        >
            <Link
                v-for="(mod, mIdx) in filteredModules"
                :key="mod.id"
                :href="route('play.learning.modules.show', mod.slug)"
                class="fq-card fq-enter group flex flex-col justify-between rounded-2xl border border-[var(--color-line)] bg-white/95 p-5 shadow-xs hover:border-[#0369A1]"
                :style="{ '--d': `${mIdx * 60}ms` }"
            >
                <div>
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="flex flex-wrap items-center gap-1.5">
                            <span class="rounded-md bg-[#e0f2fe] px-2 py-0.5 text-[11px] font-bold text-[#0369A1]">
                                {{ mod.category_title }}
                            </span>
                            <span class="rounded-md bg-[var(--color-parent-soft)] px-2 py-0.5 text-[11px] font-semibold text-[var(--color-parent)]">
                                {{ difficultyLabel(mod.difficulty) }}
                            </span>
                            <span
                                v-if="mod.is_family_private"
                                class="rounded-md bg-[#f3e8ff] px-2 py-0.5 text-[11px] font-bold text-[#6b21a8]"
                            >
                                Dari Orang Tua
                            </span>
                        </div>
                        <span
                            v-if="mod.quiz_passed"
                            class="rounded-md bg-[var(--color-brand-soft)] px-2.5 py-0.5 text-[11px] font-bold text-[var(--color-brand)]"
                        >
                            Kuis Lulus
                        </span>
                        <span
                            v-else-if="mod.has_quiz"
                            class="rounded-md bg-[var(--color-accent-soft)] px-2.5 py-0.5 text-[11px] font-bold text-[var(--color-accent)]"
                        >
                            Ada Kuis
                        </span>
                    </div>

                    <h2 class="mt-3 text-base font-extrabold text-[var(--color-ink)] transition-colors group-hover:text-[#0369A1]">
                        {{ mod.title }}
                    </h2>
                    <p class="mt-1 text-sm text-[var(--color-ink-muted)]">{{ mod.summary }}</p>
                </div>

                <div class="mt-4">
                    <div class="flex items-center justify-between text-xs font-semibold text-[var(--color-ink-muted)]">
                        <span>Progres Pelajaran</span>
                        <span class="tabular-nums">{{ mod.completed_lessons }} / {{ mod.total_lessons }} ({{ mod.progress_percent }}%)</span>
                    </div>
                    <div class="mt-1.5 h-2.5 w-full overflow-hidden rounded-full bg-[var(--color-surface-muted)]">
                        <div
                            class="fq-progress h-full rounded-full bg-[#0369A1]"
                            :style="{ width: `${mod.progress_percent}%` }"
                        />
                    </div>

                    <div class="mt-4 flex items-center justify-between text-xs font-bold text-[#0369A1]">
                        <span>{{ mod.completed_lessons > 0 ? 'Lanjutkan belajar' : 'Mulai belajar' }}</span>
                        <span class="transition-transform group-hover:translate-x-1">Buka Modul & Kuis →</span>
                    </div>
                </div>
            </Link>
        </TransitionGroup>
    </ChildLayout>
</template>
