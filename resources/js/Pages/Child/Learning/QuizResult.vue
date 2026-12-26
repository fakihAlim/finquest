<script setup>
import ChildLayout from '@/Layouts/ChildLayout.vue';

defineProps({
    attempt: { type: Object, required: true },
    quiz: { type: Object, required: true },
    module: { type: Object, required: true },
    details: { type: Array, required: true },
});
</script>

<template>
    <Head :title="`Hasil: ${quiz.title}`" />
    <ChildLayout>
        <div class="mb-4">
            <Link :href="route('play.learning.modules.show', module.slug)" class="text-sm font-semibold text-[var(--color-brand)] hover:underline">
                Kembali ke {{ module.title }}
            </Link>
        </div>

        <section class="mx-auto max-w-3xl rounded-2xl border border-[var(--color-line)] bg-[var(--color-surface)] p-6 sm:p-8">
            <div class="rounded-xl p-6 text-center" :class="attempt.is_passed ? 'bg-[var(--color-brand-soft)]' : 'bg-[var(--color-accent-soft)]'">
                <p class="text-xs font-bold uppercase tracking-wider" :class="attempt.is_passed ? 'text-[var(--color-brand)]' : 'text-[var(--color-accent)]'">
                    {{ attempt.is_perfect ? 'Nilai Sempurna' : attempt.is_passed ? 'Lulus Kuis' : 'Perlu Dicoba Lagi' }}
                </p>
                <p class="mt-2 text-5xl font-extrabold text-[var(--color-ink)] tabular-nums">{{ attempt.score }}</p>
                <p class="mt-2 text-sm text-[var(--color-ink-muted)] tabular-nums">
                    Benar {{ attempt.correct_count }} dari {{ attempt.total_questions }} soal · Percobaan ke-{{ attempt.attempt_number }} · {{ attempt.submitted_at_label }}
                </p>
            </div>

            <div class="mt-6 space-y-4">
                <h2 class="text-lg font-bold text-[var(--color-ink)]">Pembahasan Jawaban</h2>
                <div
                    v-for="(item, idx) in details"
                    :key="item.id"
                    class="rounded-xl border p-4"
                    :class="item.is_correct ? 'border-[#b7d9d9] bg-[var(--color-brand-soft)]/40' : 'border-[#f2c6cc] bg-[var(--color-danger-soft)]/40'"
                >
                    <p class="text-sm font-bold text-[var(--color-ink)]">{{ idx + 1 }}. {{ item.question_text }}</p>
                    <p class="mt-1.5 text-xs">
                        Jawabanmu: <strong>{{ item.selected_text }}</strong>
                        <span
                            class="ml-2 rounded px-1.5 py-0.5 font-bold"
                            :class="item.is_correct ? 'bg-[var(--color-brand-soft)] text-[var(--color-brand)]' : 'bg-[var(--color-danger-soft)] text-[var(--color-danger)]'"
                        >
                            {{ item.is_correct ? 'Benar' : 'Kurang tepat' }}
                        </span>
                    </p>
                    <p v-if="!item.is_correct" class="mt-1 text-xs text-[var(--color-ink)]">
                        Jawaban tepat: <strong>{{ item.correct_text }}</strong>
                    </p>
                    <p v-if="item.explanation" class="mt-2 text-xs leading-relaxed text-[var(--color-ink-muted)]">
                        {{ item.explanation }}
                    </p>
                </div>
            </div>

            <div class="mt-6 flex flex-wrap justify-between gap-3 border-t border-[var(--color-line)] pt-5">
                <Link
                    :href="route('play.learning.index')"
                    class="inline-flex min-h-[44px] items-center rounded-xl border border-[var(--color-line)] px-4 text-sm font-semibold hover:bg-[var(--color-surface-muted)]"
                >
                    Lihat Modul Lain
                </Link>
                <Link
                    :href="route('play.learning.quizzes.show', quiz.id)"
                    class="inline-flex min-h-[44px] items-center rounded-xl bg-[var(--color-parent)] px-5 text-sm font-bold text-white hover:bg-[var(--color-parent-hover)]"
                >
                    Kerjakan Ulang
                </Link>
            </div>
        </section>
    </ChildLayout>
</template>
