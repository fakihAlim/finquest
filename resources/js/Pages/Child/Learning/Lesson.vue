<script setup>
import { useForm } from '@inertiajs/vue3';
import ChildLayout from '@/Layouts/ChildLayout.vue';

const props = defineProps({
    lesson: { type: Object, required: true },
    module: { type: Object, required: true },
    nextLessonId: { type: Number, default: null },
    nextLessonTitle: { type: String, default: null },
    firstQuizId: { type: Number, default: null },
    firstQuizTitle: { type: String, default: null },
});

const completeForm = useForm({});

const markComplete = () => {
    completeForm.post(route('play.learning.lessons.complete', props.lesson.id), {
        preserveScroll: true,
    });
};
</script>

<template>
    <Head :title="lesson.title" />
    <ChildLayout>
        <div class="mb-4">
            <Link :href="route('play.learning.modules.show', module.slug)" class="text-sm font-semibold text-[var(--color-brand)] hover:underline">
                Kembali ke {{ module.title }}
            </Link>
        </div>

        <article class="mx-auto max-w-3xl rounded-2xl border border-[var(--color-line)] bg-[var(--color-surface)] p-6 sm:p-10">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-[var(--color-line)] pb-4">
                <span class="text-xs font-semibold text-[var(--color-ink-muted)]">Estimasi baca {{ lesson.estimated_minutes }} menit</span>
                <span
                    class="rounded-md px-2.5 py-0.5 text-xs font-bold"
                    :class="
                        lesson.is_completed
                            ? 'bg-[var(--color-brand-soft)] text-[var(--color-brand)]'
                            : 'bg-[var(--color-accent-soft)] text-[var(--color-accent)]'
                    "
                >
                    {{ lesson.is_completed ? 'Sudah Selesai' : 'Sedang Dipelajari' }}
                </span>
            </div>

            <h1 class="mt-5 text-2xl font-extrabold tracking-tight text-[var(--color-ink)] sm:text-3xl">{{ lesson.title }}</h1>

            <div class="mt-6 space-y-4 text-base leading-relaxed text-[var(--color-ink)]">
                <p v-for="(paragraph, idx) in lesson.paragraphs" :key="idx">
                    {{ paragraph }}
                </p>
            </div>

            <div
                v-if="lesson.content_type === 'interactive' || lesson.content_type === 'illustrated'"
                class="mt-6 rounded-xl border border-[#b7d9d9] bg-[var(--color-brand-soft)] p-5"
            >
                <p class="text-xs font-bold text-[var(--color-brand)]">Tantangan Praktik Langsung</p>
                <p class="mt-1 text-sm text-[var(--color-ink)]">
                    Setelah membaca materi ini, coba praktikkan langsung di FinBank (cek saldo dompet, atur tabungan, atau lihat estimasi bunga).
                </p>
                <Link
                    :href="route('play.finbank.overview')"
                    class="mt-3 inline-flex min-h-[40px] items-center rounded-lg bg-[var(--color-brand)] px-4 text-xs font-bold text-white hover:bg-[var(--color-brand-hover)]"
                >
                    Coba di FinBank
                </Link>
            </div>

            <div class="mt-8 flex flex-col gap-3 border-t border-[var(--color-line)] pt-6 sm:flex-row sm:items-center sm:justify-between">
                <button
                    v-if="!lesson.is_completed"
                    type="button"
                    :disabled="completeForm.processing"
                    class="inline-flex min-h-[48px] items-center justify-center rounded-xl bg-[var(--color-brand)] px-6 text-sm font-bold text-white hover:bg-[var(--color-brand-hover)] disabled:opacity-60"
                    @click="markComplete"
                >
                    {{ completeForm.processing ? 'Menyimpan...' : 'Tandai Pelajaran Selesai' }}
                </button>
                <span v-else class="text-sm font-bold text-[var(--color-brand)]">Pelajaran ini sudah ditandai selesai.</span>

                <Link
                    v-if="nextLessonId"
                    :href="route('play.learning.lessons.show', nextLessonId)"
                    class="inline-flex min-h-[46px] items-center justify-center rounded-xl border border-[var(--color-line)] px-5 text-sm font-bold text-[var(--color-ink)] hover:bg-[var(--color-surface-muted)]"
                >
                    Lanjut: {{ nextLessonTitle }}
                </Link>
                <Link
                    v-else-if="firstQuizId"
                    :href="route('play.learning.quizzes.show', firstQuizId)"
                    class="inline-flex min-h-[46px] items-center justify-center rounded-xl bg-[var(--color-parent)] px-5 text-sm font-bold text-white hover:bg-[var(--color-parent-hover)]"
                >
                    Ambil Kuis: {{ firstQuizTitle }}
                </Link>
            </div>
        </article>
    </ChildLayout>
</template>
