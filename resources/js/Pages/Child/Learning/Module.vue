<script setup>
import ChildLayout from '@/Layouts/ChildLayout.vue';
import LandmarkHeader from '@/Components/LandmarkHeader.vue';

defineProps({
    module: { type: Object, required: true },
    lessons: { type: Array, required: true },
    quizzes: { type: Array, required: true },
});
</script>

<template>
    <Head :title="module.title" />
    <ChildLayout>
        <LandmarkHeader
            :title="module.title"
            :subtitle="module.summary"
            :eyebrow="module.category_title"
            image="/images/landmarks/knowledge-center.jpg"
            accent="#0369A1"
            soft-bg="#e0f2fe"
            back-label="Knowledge Center"
            back-route="play.learning.index"
        />

        <section class="fq-enter mt-6 rounded-3xl border border-[var(--color-line)] bg-[var(--color-surface)] p-6" style="--d: 80ms">
            <h2 class="text-lg font-bold text-[var(--color-ink)]">Daftar Pelajaran</h2>
            <ul class="mt-4 divide-y divide-[var(--color-line)]">
                <li
                    v-for="(lesson, index) in lessons"
                    :key="lesson.id"
                    class="fq-enter flex flex-wrap items-center justify-between gap-3 py-4 transition-colors hover:bg-[var(--color-paper)]"
                    :style="{ '--d': `${100 + index * 50}ms` }"
                >
                    <div>
                        <p class="text-sm font-bold text-[var(--color-ink)]">
                            {{ index + 1 }}. {{ lesson.title }}
                        </p>
                        <p class="mt-0.5 text-xs text-[var(--color-ink-muted)]">Estimasi {{ lesson.estimated_minutes }} menit</p>
                    </div>
                    <div class="flex items-center gap-2.5">
                        <span
                            class="rounded-md px-2.5 py-0.5 text-xs font-semibold"
                            :class="
                                lesson.is_completed
                                    ? 'bg-[var(--color-brand-soft)] text-[var(--color-brand)]'
                                    : 'bg-[var(--color-surface-muted)] text-[var(--color-ink-muted)]'
                            "
                        >
                            {{ lesson.is_completed ? 'Selesai' : 'Belum dibaca' }}
                        </span>
                        <Link
                            :href="route('play.learning.lessons.show', lesson.id)"
                            class="fq-btn inline-flex min-h-[40px] items-center rounded-xl bg-[var(--color-brand)] px-4 text-xs font-bold text-white hover:bg-[var(--color-brand-hover)]"
                        >
                            {{ lesson.is_completed ? 'Baca Ulang' : 'Mulai Baca →' }}
                        </Link>
                    </div>
                </li>
            </ul>
        </section>

        <section v-if="quizzes.length > 0" class="fq-enter mt-6 rounded-3xl border border-[#e6cb97] bg-[var(--color-surface)] p-6 shadow-sm" style="--d: 160ms">
            <h2 class="text-lg font-bold text-[var(--color-ink)]">Kuis Modul</h2>
            <div class="mt-4 space-y-4">
                <div
                    v-for="quiz in quizzes"
                    :key="quiz.id"
                    class="fq-card flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-[var(--color-line)] bg-[var(--color-paper)] p-5"
                >
                    <div>
                        <h3 class="text-base font-bold text-[var(--color-ink)]">{{ quiz.title }}</h3>
                        <p class="mt-0.5 text-sm text-[var(--color-ink-muted)]">{{ quiz.description }}</p>
                        <p class="mt-1.5 text-xs text-[var(--color-ink-muted)] tabular-nums">
                            {{ quiz.questions_count }} soal · Nilai lulus {{ quiz.pass_score }} ·
                            Percobaan {{ quiz.attempts_count }}{{ quiz.max_attempts ? `/${quiz.max_attempts}` : '' }}
                            <span v-if="quiz.best_score !== null"> · Skor terbaik: <strong>{{ quiz.best_score }}</strong></span>
                        </p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <Link
                            v-if="quiz.latest_attempt"
                            :href="route('play.learning.attempts.show', quiz.latest_attempt.id)"
                            class="inline-flex min-h-[42px] items-center rounded-lg border border-[var(--color-line)] bg-[var(--color-surface)] px-4 text-xs font-semibold hover:bg-[var(--color-surface-muted)]"
                        >
                            Lihat Hasil Terakhir
                        </Link>
                        <Link
                            :href="route('play.learning.quizzes.show', quiz.id)"
                            class="fq-btn inline-flex min-h-[42px] items-center rounded-xl bg-[var(--color-parent)] px-4 text-xs font-bold text-white hover:bg-[var(--color-parent-hover)]"
                            :class="quiz.attempts_count === 0 ? 'fq-pulse-teal' : ''"
                        >
                            {{ quiz.attempts_count > 0 ? 'Kerjakan Ulang' : 'Mulai Kuis →' }}
                        </Link>
                    </div>
                </div>
            </div>
        </section>
    </ChildLayout>
</template>
