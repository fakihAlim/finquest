<script setup>
import { computed, ref, watch } from 'vue';
import { router, useForm } from '@inertiajs/vue3';
import ParentLayout from '@/Layouts/ParentLayout.vue';

const props = defineProps({
    family: { type: Object, required: true },
    categories: { type: Array, required: true },
    modules: { type: Array, required: true },
    csvTemplateUrl: { type: String, default: '' },
    csvImportUrl: { type: String, default: '' },
});

const resolvedTemplateUrl = () => props.csvTemplateUrl || `${window.__FQ_BASE_PATH__ || ''}/parent/learning/csv-template`;
const resolvedImportUrl = () => props.csvImportUrl || `${window.__FQ_BASE_PATH__ || ''}/parent/learning/import-csv`;

const fileInputRef = ref(null);

const csvForm = useForm({
    csv_file: null,
});

const modForm = useForm({
    category_id: props.categories[0]?.id ?? '',
    title: '',
    summary: '',
    difficulty: 'pemula',
});

const lessonForm = useForm({
    module_id: props.modules[0]?.id ?? '',
    title: '',
    body: '',
    content_type: 'article',
    estimated_minutes: 5,
});

const quizForm = useForm({
    module_id: props.modules[0]?.id ?? '',
    title: '',
    pass_score: 75,
    max_attempts: 5,
});

const allQuizzes = computed(() =>
    props.modules.flatMap((m) =>
        m.quizzes.map((q) => ({
            ...q,
            moduleTitle: m.title,
        })),
    ),
);

const qForm = useForm({
    quiz_id: allQuizzes.value[0]?.id ?? '',
    question_text: '',
    option_a: '',
    option_b: '',
    option_c: '',
    option_d: '',
    correct_option: 'a',
    explanation: '',
});

watch(
    () => props.modules,
    (list) => {
        if (!lessonForm.module_id && list.length > 0) {
            lessonForm.module_id = list[0].id;
            quizForm.module_id = list[0].id;
        }
        if (!qForm.quiz_id && allQuizzes.value.length > 0) {
            qForm.quiz_id = allQuizzes.value[0].id;
        }
    },
    { deep: true },
);

const onFileChange = (event) => {
    csvForm.csv_file = event.target.files?.[0] ?? null;
    csvForm.clearErrors();
};

const uploadCsv = () => {
    csvForm.post(resolvedImportUrl(), {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            csvForm.reset();
            if (fileInputRef.value) fileInputRef.value.value = '';
        },
    });
};

const addModule = () =>
    modForm.post(route('parent.learning.modules.store'), {
        preserveScroll: true,
        onSuccess: () => modForm.reset('title', 'summary'),
    });

const addLesson = () =>
    lessonForm.post(route('parent.learning.lessons.store'), {
        preserveScroll: true,
        onSuccess: () => lessonForm.reset('title', 'body'),
    });

const addQuiz = () =>
    quizForm.post(route('parent.learning.quizzes.store'), {
        preserveScroll: true,
        onSuccess: () => quizForm.reset('title'),
    });

const addQuestion = () =>
    qForm.post(route('parent.learning.questions.store'), {
        preserveScroll: true,
        onSuccess: () => qForm.reset('question_text', 'option_a', 'option_b', 'option_c', 'option_d', 'explanation'),
    });

const toggleLesson = (id) => {
    router.patch(route('parent.learning.lessons.toggle', id), {}, { preserveScroll: true });
};

const sharePublic = (mod) => {
    if (!window.confirm(`Ajukan modul "${mod.title}" agar ditinjau admin menjadi konten publik untuk semua pengguna?`)) return;
    router.post(route('parent.learning.modules.share-public', mod.id), {}, { preserveScroll: true });
};

const deleteModule = (mod) => {
    if (!window.confirm(`Hapus modul "${mod.title}" beserta seluruh pelajaran dan kuis di dalamnya?`)) return;
    router.delete(route('parent.learning.modules.destroy', mod.id), { preserveScroll: true });
};

const statusMeta = (status) => {
    const map = {
        private: { label: 'Privat Keluarga', cls: 'bg-[var(--color-surface-muted)] text-[var(--color-ink)]' },
        pending: { label: 'Menunggu Admin', cls: 'bg-[var(--color-accent-soft)] text-[var(--color-accent)]' },
        approved: { label: 'Publik (Disetujui)', cls: 'bg-[var(--color-brand-soft)] text-[var(--color-brand)]' },
        rejected: { label: 'Ditolak Admin', cls: 'bg-[var(--color-danger-soft)] text-[var(--color-danger)]' },
    };
    return map[status] || map.private;
};
</script>

<template>
    <Head title="Konten & Kuis Keluarga" />
    <ParentLayout>
        <div class="flex flex-col gap-3 border-b border-[var(--color-line)] pb-4 sm:flex-row sm:items-center sm:justify-between">
            <h1 class="text-2xl font-extrabold tracking-tight text-[var(--color-ink)]">Konten Keluarga</h1>
            <a
                :href="resolvedTemplateUrl()"
                class="fq-btn inline-flex min-h-[42px] items-center justify-center rounded-xl border border-[var(--color-line)] bg-[var(--color-surface)] px-4 text-xs font-bold text-[var(--color-ink)] hover:bg-[var(--color-surface-muted)]"
            >
                Unduh Template CSV
            </a>
        </div>

        <!-- Import CSV -->
        <section class="mt-5 rounded-2xl border border-[var(--color-line)] bg-[var(--color-surface)] p-5">
            <h2 class="text-base font-bold text-[var(--color-ink)]">Import Konten & Kuis dari CSV</h2>
            <form class="mt-3 flex flex-col gap-3 sm:flex-row sm:items-center" @submit.prevent="uploadCsv">
                <input
                    ref="fileInputRef"
                    type="file"
                    accept=".csv,text/csv"
                    required
                    class="block w-full flex-1 rounded-xl border border-[var(--color-line)] bg-[var(--color-paper)] px-3 py-2 text-xs"
                    @change="onFileChange"
                />
                <button
                    type="submit"
                    :disabled="csvForm.processing || !csvForm.csv_file"
                    class="fq-btn inline-flex min-h-[42px] shrink-0 items-center justify-center rounded-xl bg-[var(--color-brand)] px-5 text-xs font-bold text-white disabled:opacity-50"
                >
                    {{ csvForm.processing ? 'Mengimpor...' : 'Import CSV Privat' }}
                </button>
            </form>
            <p v-if="csvForm.errors.csv_file" role="alert" class="mt-2 text-xs font-semibold text-[var(--color-danger)]">
                {{ csvForm.errors.csv_file }}
            </p>
            <details class="mt-4 rounded-xl border border-[var(--color-line)] bg-[var(--color-paper)] p-3 text-xs">
                <summary class="cursor-pointer font-bold text-[var(--color-ink)]">Lihat Contoh Pengisian CSV</summary>
                <p class="mt-2 text-[var(--color-ink-muted)]">
                    Mendukung pemisah koma (<code>,</code>) atau titik koma (<code>;</code>) dari Excel. Gunakan <code>\n\n</code> untuk paragraf baru pada <code>lesson_body</code>, dan huruf kecil <code>a</code>/<code>b</code>/<code>c</code>/<code>d</code> pada <code>correct_option</code>.
                </p>
            </details>
        </section>

        <!-- Form Manual -->
        <div class="mt-6 grid gap-6 lg:grid-cols-2">
            <form class="space-y-3 rounded-2xl border border-[var(--color-line)] bg-[var(--color-surface)] p-5" @submit.prevent="addModule">
                <h2 class="text-base font-bold">Buat Modul Privat</h2>
                <select v-model="modForm.category_id" required class="block min-h-[42px] w-full rounded-xl border border-[var(--color-line)] px-3 text-sm">
                    <option v-for="c in categories" :key="c.id" :value="c.id">
                        {{ c.title }}{{ c.is_family_custom ? ' (Keluarga)' : '' }}
                    </option>
                </select>
                <div class="grid gap-2 sm:grid-cols-2">
                    <input v-model="modForm.title" type="text" placeholder="Judul modul" required class="min-h-[42px] rounded-xl border border-[var(--color-line)] px-3 text-sm" />
                    <select v-model="modForm.difficulty" class="min-h-[42px] rounded-xl border border-[var(--color-line)] px-3 text-sm">
                        <option value="pemula">Pemula</option>
                        <option value="menengah">Menengah</option>
                        <option value="lanjut">Lanjut</option>
                    </select>
                </div>
                <input v-model="modForm.summary" type="text" placeholder="Ringkasan singkat" class="block min-h-[42px] w-full rounded-xl border border-[var(--color-line)] px-3 text-sm" />
                <button type="submit" :disabled="modForm.processing" class="min-h-[42px] rounded-xl bg-[var(--color-parent)] px-4 text-sm font-bold text-white disabled:opacity-60">
                    Simpan Modul
                </button>
            </form>

            <form class="space-y-3 rounded-2xl border border-[var(--color-line)] bg-[var(--color-surface)] p-5" @submit.prevent="addLesson">
                <h2 class="text-base font-bold">Tambah Pelajaran</h2>
                <select v-model="lessonForm.module_id" required :disabled="modules.length === 0" class="block min-h-[42px] w-full rounded-xl border border-[var(--color-line)] px-3 text-sm disabled:opacity-50">
                    <option v-if="modules.length === 0" value="">Buat modul dulu</option>
                    <option v-for="m in modules" :key="m.id" :value="m.id">{{ m.title }}</option>
                </select>
                <input v-model="lessonForm.title" type="text" placeholder="Judul pelajaran" required class="block min-h-[42px] w-full rounded-xl border border-[var(--color-line)] px-3 text-sm" />
                <textarea v-model="lessonForm.body" rows="3" placeholder="Isi materi (pisahkan paragraf dengan baris kosong)" required class="block w-full rounded-xl border border-[var(--color-line)] p-3 text-sm"></textarea>
                <div class="flex flex-wrap gap-2">
                    <select v-model="lessonForm.content_type" class="min-h-[42px] rounded-xl border border-[var(--color-line)] px-3 text-sm">
                        <option value="article">Artikel</option>
                        <option value="illustrated">Ilustrasi</option>
                        <option value="interactive">Interaktif</option>
                    </select>
                    <input v-model="lessonForm.estimated_minutes" type="number" min="1" max="60" class="w-24 min-h-[42px] rounded-xl border border-[var(--color-line)] px-3 text-sm tabular-nums" />
                    <button type="submit" :disabled="lessonForm.processing || modules.length === 0" class="min-h-[42px] rounded-xl bg-[var(--color-brand)] px-4 text-sm font-bold text-white disabled:opacity-50">
                        Simpan
                    </button>
                </div>
            </form>

            <form class="flex flex-col justify-between space-y-3 rounded-2xl border border-[var(--color-line)] bg-[var(--color-surface)] p-5" @submit.prevent="addQuiz">
                <div class="space-y-3">
                    <h2 class="text-base font-bold">Buat Kuis di Modul Keluarga</h2>
                    <select v-model="quizForm.module_id" required :disabled="modules.length === 0" class="block min-h-[42px] w-full rounded-xl border border-[var(--color-line)] px-3 text-sm disabled:opacity-50">
                        <option v-if="modules.length === 0" value="">Buat modul dulu</option>
                        <option v-for="m in modules" :key="m.id" :value="m.id">{{ m.title }}</option>
                    </select>
                    <input v-model="quizForm.title" type="text" placeholder="Judul kuis" required class="block min-h-[42px] w-full rounded-xl border border-[var(--color-line)] px-3 text-sm" />
                    <div class="grid grid-cols-2 gap-2">
                        <input v-model="quizForm.pass_score" type="number" min="1" max="100" placeholder="Nilai lulus" class="min-h-[42px] rounded-xl border border-[var(--color-line)] px-3 text-sm tabular-nums" />
                        <input v-model="quizForm.max_attempts" type="number" min="1" max="20" placeholder="Maks coba" class="min-h-[42px] rounded-xl border border-[var(--color-line)] px-3 text-sm tabular-nums" />
                    </div>
                </div>
                <button type="submit" :disabled="quizForm.processing || modules.length === 0" class="min-h-[42px] w-fit rounded-xl bg-[var(--color-parent)] px-4 text-sm font-bold text-white disabled:opacity-50">
                    Buat Kuis
                </button>
            </form>

            <form class="space-y-3 rounded-2xl border border-[var(--color-line)] bg-[var(--color-surface)] p-5" @submit.prevent="addQuestion">
                <h2 class="text-base font-bold">Tambah Soal Kuis</h2>
                <select v-model="qForm.quiz_id" required :disabled="allQuizzes.length === 0" class="block min-h-[42px] w-full rounded-xl border border-[var(--color-line)] px-3 text-sm disabled:opacity-50">
                    <option v-if="allQuizzes.length === 0" value="">Buat kuis dulu</option>
                    <option v-for="q in allQuizzes" :key="q.id" :value="q.id">{{ q.moduleTitle }}: {{ q.title }}</option>
                </select>
                <input v-model="qForm.question_text" type="text" placeholder="Pertanyaan" required class="block min-h-[42px] w-full rounded-xl border border-[var(--color-line)] px-3 text-sm" />
                <div class="grid gap-2 sm:grid-cols-2">
                    <input v-model="qForm.option_a" type="text" placeholder="Opsi A" required class="min-h-[38px] rounded-lg border border-[var(--color-line)] px-3 text-xs" />
                    <input v-model="qForm.option_b" type="text" placeholder="Opsi B" required class="min-h-[38px] rounded-lg border border-[var(--color-line)] px-3 text-xs" />
                    <input v-model="qForm.option_c" type="text" placeholder="Opsi C" required class="min-h-[38px] rounded-lg border border-[var(--color-line)] px-3 text-xs" />
                    <input v-model="qForm.option_d" type="text" placeholder="Opsi D" required class="min-h-[38px] rounded-lg border border-[var(--color-line)] px-3 text-xs" />
                </div>
                <div class="flex flex-wrap gap-2">
                    <select v-model="qForm.correct_option" class="min-h-[42px] rounded-xl border border-[var(--color-line)] px-3 text-sm">
                        <option value="a">Benar: A</option>
                        <option value="b">Benar: B</option>
                        <option value="c">Benar: C</option>
                        <option value="d">Benar: D</option>
                    </select>
                    <input v-model="qForm.explanation" type="text" placeholder="Pembahasan (opsional)" class="min-h-[42px] flex-1 rounded-xl border border-[var(--color-line)] px-3 text-sm" />
                    <button type="submit" :disabled="qForm.processing || allQuizzes.length === 0" class="min-h-[42px] rounded-xl bg-[var(--color-brand)] px-4 text-sm font-bold text-white disabled:opacity-50">
                        Tambah Soal
                    </button>
                </div>
            </form>
        </div>

        <!-- Daftar Konten Keluarga -->
        <section class="mt-8 rounded-2xl border border-[var(--color-line)] bg-[var(--color-surface)] p-6">
            <h2 class="text-lg font-bold text-[var(--color-ink)]">Daftar Modul {{ family.name }} ({{ modules.length }})</h2>
            <p v-if="modules.length === 0" class="mt-3 text-sm text-[var(--color-ink-muted)]">
                Belum ada konten khusus keluarga. Buat manual atau import dari file CSV di atas.
            </p>

            <div v-else class="mt-4 space-y-4">
                <article v-for="mod in modules" :key="mod.id" class="rounded-2xl border border-[var(--color-line)] bg-[var(--color-paper)] p-4">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <h3 class="text-base font-extrabold text-[var(--color-ink)]">{{ mod.title }}</h3>
                                <span class="rounded-full px-2.5 py-0.5 text-[11px] font-bold" :class="statusMeta(mod.public_status).cls">
                                    {{ statusMeta(mod.public_status).label }}
                                </span>
                            </div>
                            <p class="mt-0.5 text-xs text-[var(--color-ink-muted)]">{{ mod.category_title }} · {{ mod.difficulty }}</p>
                            <p v-if="mod.public_status === 'rejected' && mod.review_note" class="mt-2 rounded-lg bg-[var(--color-danger-soft)] px-3 py-1.5 text-xs font-semibold text-[var(--color-danger)]">
                                Catatan Admin: {{ mod.review_note }}
                            </p>
                        </div>

                        <div class="flex shrink-0 flex-wrap items-center gap-2">
                            <button
                                v-if="mod.public_status === 'private' || mod.public_status === 'rejected'"
                                type="button"
                                class="rounded-lg bg-[var(--color-parent)] px-3 py-1.5 text-xs font-bold text-white hover:bg-[var(--color-parent-hover)]"
                                @click="sharePublic(mod)"
                            >
                                {{ mod.public_status === 'rejected' ? 'Ajukan Ulang ke Publik' : 'Bagikan ke Publik' }}
                            </button>
                            <button
                                v-if="mod.can_delete"
                                type="button"
                                class="rounded-lg bg-[var(--color-danger-soft)] px-3 py-1.5 text-xs font-bold text-[var(--color-danger)]"
                                @click="deleteModule(mod)"
                            >
                                Hapus
                            </button>
                        </div>
                    </div>

                    <ul v-if="mod.lessons.length > 0" class="mt-3 space-y-1.5 text-sm">
                        <li v-for="l in mod.lessons" :key="l.id" class="flex items-center justify-between gap-2 rounded-lg bg-white px-3 py-2">
                            <span>{{ l.title }} <span class="text-xs text-[var(--color-ink-muted)]">({{ l.estimated_minutes }} mnt)</span></span>
                            <button
                                type="button"
                                class="rounded-md px-2 py-0.5 text-[11px] font-bold"
                                :class="l.is_published ? 'bg-[var(--color-brand-soft)] text-[var(--color-brand)]' : 'bg-[var(--color-danger-soft)] text-[var(--color-danger)]'"
                                @click="toggleLesson(l.id)"
                            >
                                {{ l.is_published ? 'Terbit' : 'Draf' }}
                            </button>
                        </li>
                    </ul>
                    <p v-for="q in mod.quizzes" :key="q.id" class="mt-2 text-xs font-semibold text-[var(--color-parent)]">
                        Kuis: {{ q.title }} ({{ q.questions_count }} soal · lulus {{ q.pass_score }})
                    </p>
                </article>
            </div>
        </section>
    </ParentLayout>
</template>
