<script setup>
import ChildLayout from '@/Layouts/ChildLayout.vue';

defineProps({
    categories: { type: Array, required: true },
});

const difficultyLabel = (d) => {
    const map = { pemula: 'Pemula', menengah: 'Menengah', lanjut: 'Lanjut' };
    return map[d] || d;
};
</script>

<template>
    <Head title="Knowledge Center" />
    <ChildLayout>
        <div class="border-b border-[var(--color-line)] pb-5">
            <h1 class="text-2xl font-extrabold tracking-tight text-[var(--color-ink)] sm:text-3xl">Knowledge Center</h1>
            <p class="mt-1 text-sm text-[var(--color-ink-muted)]">
                Pilih kategori materi untuk mempelajari cara kerja uang, pengelolaan uang saku, tabungan berbunga, dan deposito.
            </p>
        </div>

        <div v-if="categories.length === 0" class="mt-6 rounded-2xl border border-dashed border-[var(--color-line)] bg-[var(--color-surface)] p-8 text-center text-sm text-[var(--color-ink-muted)]">
            Belum ada materi pembelajaran yang dipublikasikan.
        </div>

        <div v-else class="mt-6 space-y-8">
            <section v-for="category in categories" :key="category.id">
                <h2 class="text-xl font-bold text-[var(--color-ink)]">{{ category.title }}</h2>
                <p class="mt-1 text-sm text-[var(--color-ink-muted)]">{{ category.description }}</p>

                <div class="mt-4 grid gap-4 md:grid-cols-2">
                    <Link
                        v-for="mod in category.modules"
                        :key="mod.id"
                        :href="route('play.learning.modules.show', mod.slug)"
                        class="flex flex-col justify-between rounded-2xl border border-[var(--color-line)] bg-[var(--color-surface)] p-6 transition-colors hover:border-[var(--color-brand)]"
                    >
                        <div>
                            <div class="flex items-center justify-between gap-2">
                                <span class="rounded-md bg-[var(--color-parent-soft)] px-2 py-0.5 text-xs font-semibold text-[var(--color-parent)]">
                                    {{ difficultyLabel(mod.difficulty) }}
                                </span>
                                <span
                                    v-if="mod.quiz_passed"
                                    class="rounded-md bg-[var(--color-brand-soft)] px-2 py-0.5 text-xs font-bold text-[var(--color-brand)]"
                                >
                                    Kuis Lulus
                                </span>
                            </div>
                            <h3 class="mt-3 text-lg font-extrabold text-[var(--color-ink)]">{{ mod.title }}</h3>
                            <p class="mt-1 text-sm text-[var(--color-ink-muted)]">{{ mod.summary }}</p>
                        </div>

                        <div class="mt-5">
                            <div class="flex items-center justify-between text-xs font-semibold text-[var(--color-ink-muted)]">
                                <span>Progres Pelajaran</span>
                                <span class="tabular-nums">{{ mod.completed_lessons }} / {{ mod.total_lessons }} ({{ mod.progress_percent }}%)</span>
                            </div>
                            <div class="mt-1.5 h-2 w-full overflow-hidden rounded-full bg-[var(--color-surface-muted)]">
                                <div
                                    class="h-full rounded-full bg-[var(--color-brand)] transition-all"
                                    :style="{ width: `${mod.progress_percent}%` }"
                                />
                            </div>
                        </div>
                    </Link>
                </div>
            </section>
        </div>
    </ChildLayout>
</template>
