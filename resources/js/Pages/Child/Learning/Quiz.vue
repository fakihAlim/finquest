<script setup>
import { computed } from 'vue';
import { useForm } from '@inertiajs/vue3';
import ChildLayout from '@/Layouts/ChildLayout.vue';

const props = defineProps({
    quiz: { type: Object, required: true },
    module: { type: Object, required: true },
    questions: { type: Array, required: true },
});

const initialAnswers = {};
props.questions.forEach((q) => {
    initialAnswers[q.id] = '';
});

const form = useForm({
    answers: initialAnswers,
});

const answeredCount = computed(() =>
    props.questions.filter((q) => Boolean(form.answers[q.id])).length,
);

const progressPercent = computed(() =>
    props.questions.length > 0 ? Math.round((answeredCount.value / props.questions.length) * 100) : 0,
);

const allAnswered = computed(() => answeredCount.value === props.questions.length);

const submit = () => {
    form.post(route('play.learning.quizzes.submit', props.quiz.id));
};
</script>

<template>
    <Head :title="quiz.title" />
    <ChildLayout>
        <div class="mb-4">
            <Link :href="route('play.learning.modules.show', module.slug)" class="text-sm font-semibold text-[var(--color-brand)] hover:underline">
                ← Kembali ke {{ module.title }}
            </Link>
        </div>

        <section class="fq-enter mx-auto max-w-3xl rounded-3xl border border-[var(--color-line)] bg-[var(--color-surface)] p-6 shadow-sm sm:p-8">
            <h1 class="text-2xl font-extrabold tracking-tight text-[var(--color-ink)]">{{ quiz.title }}</h1>
            <p class="mt-1 text-sm text-[var(--color-ink-muted)]">{{ quiz.description }}</p>
            <p class="mt-2 text-xs font-semibold text-[var(--color-parent)] tabular-nums">
                Syarat lulus: {{ quiz.pass_score }} · Percobaan {{ quiz.attempts_count }}{{ quiz.max_attempts ? `/${quiz.max_attempts}` : '' }}
            </p>

            <!-- Bar progres kuis interaktif -->
            <div v-if="quiz.can_attempt" class="sticky top-[74px] z-20 mt-4 rounded-2xl border border-[var(--color-line)] bg-[var(--color-surface)]/95 p-3 shadow-sm backdrop-blur">
                <div class="flex items-center justify-between text-xs font-bold text-[var(--color-ink)]">
                    <span>Progres Jawaban</span>
                    <span class="tabular-nums text-[var(--color-brand)]">{{ answeredCount }} / {{ questions.length }} soal ({{ progressPercent }}%)</span>
                </div>
                <div class="mt-1.5 h-2.5 w-full overflow-hidden rounded-full bg-[var(--color-surface-muted)]">
                    <div
                        class="fq-progress h-full rounded-full"
                        :class="allAnswered ? 'bg-[var(--color-brand)]' : 'bg-[var(--color-parent)]'"
                        :style="{ width: `${progressPercent}%` }"
                    />
                </div>
            </div>

            <div v-if="!quiz.can_attempt" class="mt-6 space-y-3 rounded-2xl bg-[var(--color-danger-soft)] p-5 text-sm font-medium text-[var(--color-danger)]">
                <p>Batas maksimum percobaan ({{ quiz.max_attempts }} kali) untuk kuis ini sudah tercapai. Pelajari ulang materi modul atau tinjau pembahasan percobaan terakhirmu.</p>
                <div class="flex flex-wrap gap-2">
                    <Link
                        v-if="quiz.latest_attempt_id"
                        :href="route('play.learning.attempts.show', quiz.latest_attempt_id)"
                        class="fq-btn inline-flex min-h-[40px] items-center rounded-xl bg-[var(--color-parent)] px-4 text-xs font-bold text-white"
                    >
                        Lihat Pembahasan Percobaan Terakhir
                    </Link>
                    <Link
                        :href="route('play.learning.modules.show', module.slug)"
                        class="inline-flex min-h-[40px] items-center rounded-xl border border-[var(--color-line)] bg-[var(--color-surface)] px-4 text-xs font-semibold text-[var(--color-ink)]"
                    >
                        Kembali ke Modul
                    </Link>
                </div>
            </div>

            <form v-else class="mt-6 space-y-6" @submit.prevent="submit" novalidate>
                <p v-if="form.errors.answers" role="alert" class="rounded-xl bg-[var(--color-danger-soft)] p-3 text-sm font-medium text-[var(--color-danger)]">
                    {{ form.errors.answers }}
                </p>

                <fieldset
                    v-for="(question, idx) in questions"
                    :key="question.id"
                    class="fq-enter rounded-2xl border p-5 transition-all duration-200"
                    :class="form.answers[question.id] ? 'border-[#9fd0d0] bg-[var(--color-brand-soft)]/25' : 'border-[var(--color-line)] bg-[var(--color-paper)]'"
                    :style="{ '--d': `${idx * 70}ms` }"
                >
                    <legend class="flex items-center gap-2 px-1 text-sm font-bold text-[var(--color-ink)]">
                        <span
                            class="inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-full text-xs font-extrabold transition-colors"
                            :class="form.answers[question.id] ? 'fq-pop bg-[var(--color-brand)] text-white' : 'bg-[var(--color-surface-muted)] text-[var(--color-ink-muted)]'"
                        >
                            {{ form.answers[question.id] ? '✓' : idx + 1 }}
                        </span>
                        <span>{{ question.question_text }}</span>
                    </legend>
                    <div class="mt-3 space-y-2">
                        <label
                            v-for="option in question.options"
                            :key="option.key"
                            :for="`q-${question.id}-${option.key}`"
                            class="flex min-h-[46px] items-center gap-3 rounded-xl border px-3.5 py-2.5 text-sm transition-all duration-150 active:scale-[0.985] focus-within:outline-2 focus-within:outline-[var(--color-brand)]"
                            :class="
                                form.answers[question.id] === option.key
                                    ? 'border-[var(--color-brand)] bg-[var(--color-brand-soft)] font-semibold text-[var(--color-ink)] shadow-sm'
                                    : 'border-[var(--color-line)] bg-[var(--color-surface)] text-[var(--color-ink)] hover:-translate-y-0.5 hover:border-[var(--color-brand)]/50 hover:bg-[var(--color-surface-muted)]'
                            "
                        >
                            <input
                                :id="`q-${question.id}-${option.key}`"
                                v-model="form.answers[question.id]"
                                type="radio"
                                :name="`q-${question.id}`"
                                :value="option.key"
                                class="h-4 w-4 accent-[var(--color-brand)]"
                            />
                            <span>{{ option.text }}</span>
                        </label>
                    </div>
                </fieldset>

                <button
                    type="submit"
                    :disabled="form.processing || !allAnswered"
                    class="fq-btn inline-flex min-h-[50px] w-full items-center justify-center rounded-2xl bg-[var(--color-parent)] px-6 text-sm font-bold text-white hover:bg-[var(--color-parent-hover)] disabled:opacity-60"
                    :class="allAnswered && !form.processing ? 'fq-pulse-teal bg-[var(--color-brand)] hover:bg-[var(--color-brand-hover)]' : ''"
                >
                    {{ form.processing ? 'Menilai jawaban...' : allAnswered ? 'Kirim Jawaban Kuis Sekarang →' : `Jawab semua soal (${answeredCount}/${questions.length})` }}
                </button>
            </form>
        </section>
    </ChildLayout>
</template>
