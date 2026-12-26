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

const allAnswered = computed(() =>
    props.questions.every((q) => Boolean(form.answers[q.id])),
);

const submit = () => {
    form.post(route('play.learning.quizzes.submit', props.quiz.id));
};
</script>

<template>
    <Head :title="quiz.title" />
    <ChildLayout>
        <div class="mb-4">
            <Link :href="route('play.learning.modules.show', module.slug)" class="text-sm font-semibold text-[var(--color-brand)] hover:underline">
                Kembali ke {{ module.title }}
            </Link>
        </div>

        <section class="mx-auto max-w-3xl rounded-2xl border border-[var(--color-line)] bg-[var(--color-surface)] p-6 sm:p-8">
            <h1 class="text-2xl font-extrabold tracking-tight text-[var(--color-ink)]">{{ quiz.title }}</h1>
            <p class="mt-1 text-sm text-[var(--color-ink-muted)]">{{ quiz.description }}</p>
            <p class="mt-2 text-xs font-semibold text-[var(--color-parent)] tabular-nums">
                Syarat lulus: {{ quiz.pass_score }} · Percobaan {{ quiz.attempts_count }}{{ quiz.max_attempts ? `/${quiz.max_attempts}` : '' }}
            </p>

            <div v-if="!quiz.can_attempt" class="mt-6 space-y-3 rounded-xl bg-[var(--color-danger-soft)] p-5 text-sm font-medium text-[var(--color-danger)]">
                <p>Batas maksimum percobaan ({{ quiz.max_attempts }} kali) untuk kuis ini sudah tercapai. Pelajari ulang materi modul atau tinjau pembahasan percobaan terakhirmu.</p>
                <div class="flex flex-wrap gap-2">
                    <Link
                        v-if="quiz.latest_attempt_id"
                        :href="route('play.learning.attempts.show', quiz.latest_attempt_id)"
                        class="inline-flex min-h-[40px] items-center rounded-lg bg-[var(--color-parent)] px-4 text-xs font-bold text-white"
                    >
                        Lihat Pembahasan Percobaan Terakhir
                    </Link>
                    <Link
                        :href="route('play.learning.modules.show', module.slug)"
                        class="inline-flex min-h-[40px] items-center rounded-lg border border-[var(--color-line)] bg-[var(--color-surface)] px-4 text-xs font-semibold text-[var(--color-ink)]"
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
                    class="rounded-xl border border-[var(--color-line)] bg-[var(--color-paper)] p-5"
                >
                    <legend class="px-1 text-sm font-bold text-[var(--color-ink)]">
                        {{ idx + 1 }}. {{ question.question_text }}
                    </legend>
                    <div class="mt-3 space-y-2">
                        <label
                            v-for="option in question.options"
                            :key="option.key"
                            :for="`q-${question.id}-${option.key}`"
                            class="flex min-h-[44px] items-center gap-3 rounded-xl border px-3.5 py-2.5 text-sm transition-colors focus-within:outline-2 focus-within:outline-[var(--color-brand)]"
                            :class="
                                form.answers[question.id] === option.key
                                    ? 'border-[var(--color-brand)] bg-[var(--color-brand-soft)] font-semibold text-[var(--color-ink)]'
                                    : 'border-[var(--color-line)] bg-[var(--color-surface)] text-[var(--color-ink)] hover:bg-[var(--color-surface-muted)]'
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
                    class="inline-flex min-h-[48px] w-full items-center justify-center rounded-xl bg-[var(--color-parent)] px-6 text-sm font-bold text-white hover:bg-[var(--color-parent-hover)] disabled:opacity-60"
                >
                    {{ form.processing ? 'Menilai jawaban...' : 'Kirim Jawaban Kuis' }}
                </button>
            </form>
        </section>
    </ChildLayout>
</template>
