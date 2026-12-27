<script setup>
import { reactive, ref } from 'vue';
import { router, useForm } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';

const props = defineProps({
    categories: { type: Array, required: true },
    pendingPublicModules: { type: Array, default: () => [] },
    approvedPublicModules: { type: Array, default: () => [] },
    csvTemplateUrl: { type: String, default: '' },
    csvImportUrl: { type: String, default: '' },
});

const resolvedTemplateUrl = () => props.csvTemplateUrl || `${window.__FQ_BASE_PATH__ || ''}/admin/learning/csv-template`;
const resolvedImportUrl = () => props.csvImportUrl || `${window.__FQ_BASE_PATH__ || ''}/admin/learning/import-csv`;

const fileInputRef = ref(null);
const previewId = ref(null);
const reviewNotes = reactive({});

const csvForm = useForm({ csv_file: null });
const catForm = useForm({ title: '', description: '' });
const modForm = useForm({
    category_id: props.categories[0]?.id ?? '',
    title: '',
    summary: '',
    difficulty: 'pemula',
});
const lessonForm = useForm({
    module_id: props.categories[0]?.modules?.[0]?.id ?? '',
    title: '',
    body: '',
    content_type: 'article',
    estimated_minutes: 5,
});
const quizForm = useForm({
    module_id: props.categories[0]?.modules?.[0]?.id ?? '',
    title: '',
    pass_score: 75,
    max_attempts: 5,
});
const qForm = useForm({
    quiz_id: props.categories[0]?.modules?.[0]?.quizzes?.[0]?.id ?? '',
    question_text: '',
    option_a: '',
    option_b: '',
    option_c: '',
    option_d: '',
    correct_option: 'a',
    explanation: '',
});
const toggleForm = useForm({});

const allModules = () => props.categories.flatMap((c) => c.modules.map((m) => ({ ...m, categoryTitle: c.title })));
const allQuizzes = () => allModules().flatMap((m) => m.quizzes.map((q) => ({ ...q, moduleTitle: m.title })));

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

const approvePublic = (mod) => {
    router.post(
        route('admin.learning.modules.approve-public', mod.id),
        { review_note: reviewNotes[mod.id] || '' },
        { preserveScroll: true },
    );
};

const rejectPublic = (mod) => {
    router.post(
        route('admin.learning.modules.reject-public', mod.id),
        { review_note: reviewNotes[mod.id] || '' },
        { preserveScroll: true },
    );
};

const addCategory = () => catForm.post(route('admin.learning.categories.store'), { onSuccess: () => catForm.reset() });
const addModule = () => modForm.post(route('admin.learning.modules.store'), { onSuccess: () => modForm.reset('title', 'summary') });
const addLesson = () => lessonForm.post(route('admin.learning.lessons.store'), { onSuccess: () => lessonForm.reset('title', 'body') });
const addQuiz = () => quizForm.post(route('admin.learning.quizzes.store'), { onSuccess: () => quizForm.reset('title') });
const addQuestion = () =>
    qForm.post(route('admin.learning.questions.store'), {
        onSuccess: () => qForm.reset('question_text', 'option_a', 'option_b', 'option_c', 'option_d', 'explanation'),
    });
const toggleLesson = (id) => toggleForm.patch(route('admin.learning.lessons.toggle', id), { preserveScroll: true });
</script>

<template>
    <Head title="Admin: Konten Pembelajaran" />
    <AdminLayout>
        <div class="flex flex-col gap-3 border-b border-[var(--color-line)] pb-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-2xl font-extrabold tracking-tight">Konten Pembelajaran & Kuis</h1>
            </div>
            <div class="flex flex-wrap gap-2">
                <a
                    :href="resolvedTemplateUrl()"
                    class="fq-btn inline-flex min-h-[42px] items-center justify-center rounded-xl border border-[var(--color-line)] bg-[var(--color-surface)] px-4 text-xs font-bold text-[var(--color-ink)] hover:bg-[var(--color-surface-muted)]"
                >
                    Unduh Template CSV
                </a>
                <Link
                    :href="route('admin.ai.index')"
                    class="fq-btn inline-flex min-h-[42px] items-center justify-center rounded-xl bg-[var(--color-brand)] px-4 text-xs font-bold text-white"
                >
                    Buat Konten dengan AI →
                </Link>
            </div>
        </div>

        <!-- Import CSV Global -->
        <section class="mt-5 rounded-2xl border border-[var(--color-line)] bg-[var(--color-surface)] p-5">
            <h2 class="text-base font-bold">Import Konten & Kuis Global dari CSV</h2>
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
                    class="fq-btn inline-flex min-h-[42px] shrink-0 items-center justify-center rounded-xl bg-[var(--color-parent)] px-5 text-xs font-bold text-white disabled:opacity-50"
                >
                    {{ csvForm.processing ? 'Mengimpor...' : 'Import CSV Global' }}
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
                <div class="mt-2 overflow-x-auto">
                    <table class="min-w-full divide-y divide-[var(--color-line)] text-left text-[11px]">
                        <thead>
                            <tr class="font-bold text-[var(--color-ink)]">
                                <th class="py-1.5 pr-3">row_type</th>
                                <th class="py-1.5 pr-3">category_title</th>
                                <th class="py-1.5 pr-3">module_title</th>
                                <th class="py-1.5 pr-3">lesson_title / quiz_title</th>
                                <th class="py-1.5 pr-3">Isi / Soal</th>
                                <th class="py-1.5">Kunci</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[var(--color-line)] text-[var(--color-ink-muted)]">
                            <tr>
                                <td class="py-1.5 pr-3 font-mono font-bold text-[var(--color-brand)]">lesson</td>
                                <td class="py-1.5 pr-3">Kebiasaan Hemat</td>
                                <td class="py-1.5 pr-3">Belanja Cerdas</td>
                                <td class="py-1.5 pr-3">Catat Uang Jajan</td>
                                <td class="py-1.5 pr-3">Paragraf 1.\n\nParagraf 2 VRp5.000.</td>
                                <td class="py-1.5">-</td>
                            </tr>
                            <tr>
                                <td class="py-1.5 pr-3 font-mono font-bold text-[var(--color-parent)]">question</td>
                                <td class="py-1.5 pr-3">Kebiasaan Hemat</td>
                                <td class="py-1.5 pr-3">Belanja Cerdas</td>
                                <td class="py-1.5 pr-3">Kuis Belanja Cerdas</td>
                                <td class="py-1.5 pr-3">Manfaat mencatat jajan? (option_a..d)</td>
                                <td class="py-1.5 font-mono font-bold">a</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </details>
        </section>

        <!-- Antrean Konten Publik Orang Tua -->
        <section v-if="pendingPublicModules.length > 0" class="mt-6 rounded-2xl border border-[#ebd3a5] bg-[var(--color-accent-soft)] p-5">
            <h2 class="text-base font-extrabold text-[var(--color-accent)]">
                Antrean Persetujuan Konten Publik ({{ pendingPublicModules.length }})
            </h2>
            <div class="mt-4 space-y-3">
                <article v-for="mod in pendingPublicModules" :key="mod.id" class="rounded-xl border border-[var(--color-line)] bg-white p-4">
                    <div class="flex flex-wrap items-start justify-between gap-2">
                        <div>
                            <h3 class="text-sm font-extrabold text-[var(--color-ink)]">{{ mod.title }}</h3>
                            <p class="text-xs text-[var(--color-ink-muted)]">
                                {{ mod.family_name }} ({{ mod.creator_name }}) · {{ mod.category_title }} · {{ mod.lessons.length }} pelajaran · Diajukan {{ mod.submitted_at_label }}
                            </p>
                        </div>
                        <button
                            type="button"
                            class="rounded-lg border border-[var(--color-line)] px-2.5 py-1 text-xs font-bold"
                            @click="previewId = previewId === mod.id ? null : mod.id"
                        >
                            {{ previewId === mod.id ? 'Tutup Isi' : 'Lihat Isi' }}
                        </button>
                    </div>

                    <div v-if="previewId === mod.id" class="mt-3 space-y-2 rounded-lg bg-[var(--color-paper)] p-3 text-xs">
                        <div v-for="l in mod.lessons" :key="l.id">
                            <p class="font-bold">{{ l.title }} ({{ l.estimated_minutes }} mnt)</p>
                            <p class="text-[var(--color-ink-muted)]">{{ l.body_preview }}</p>
                        </div>
                        <div v-for="q in mod.quizzes" :key="q.id" class="border-t border-[var(--color-line)] pt-2">
                            <p class="font-bold text-[var(--color-parent)]">Kuis: {{ q.title }} ({{ q.questions_count }} soal)</p>
                            <ul class="mt-1 list-disc pl-4 text-[var(--color-ink-muted)]">
                                <li v-for="(qt, idx) in q.questions_preview" :key="idx">{{ qt }}</li>
                            </ul>
                        </div>
                    </div>

                    <div class="mt-3 flex flex-col gap-2 sm:flex-row sm:items-center">
                        <input
                            v-model="reviewNotes[mod.id]"
                            type="text"
                            placeholder="Catatan untuk orang tua (opsional saat setuju/tolak)"
                            class="min-h-[38px] flex-1 rounded-lg border border-[var(--color-line)] px-3 text-xs"
                        />
                        <div class="flex gap-2">
                            <button
                                type="button"
                                class="rounded-lg bg-[var(--color-brand)] px-3.5 py-2 text-xs font-bold text-white"
                                @click="approvePublic(mod)"
                            >
                                Setujui ke Publik
                            </button>
                            <button
                                type="button"
                                class="rounded-lg bg-[var(--color-danger)] px-3.5 py-2 text-xs font-bold text-white"
                                @click="rejectPublic(mod)"
                            >
                                Tolak
                            </button>
                        </div>
                    </div>
                </article>
            </div>
        </section>

        <div class="mt-6 grid gap-6 lg:grid-cols-2">
            <form class="space-y-3 rounded-2xl border border-[var(--color-line)] bg-[var(--color-surface)] p-5" @submit.prevent="addCategory">
                <h2 class="text-base font-bold">Tambah Kategori</h2>
                <input v-model="catForm.title" type="text" placeholder="Judul kategori" required class="block min-h-[42px] w-full rounded-xl border border-[var(--color-line)] px-3 text-sm" />
                <input v-model="catForm.description" type="text" placeholder="Deskripsi singkat" class="block min-h-[42px] w-full rounded-xl border border-[var(--color-line)] px-3 text-sm" />
                <button type="submit" :disabled="catForm.processing" class="min-h-[42px] rounded-xl bg-[var(--color-parent)] px-4 text-sm font-bold text-white">Simpan Kategori</button>
            </form>

            <form class="space-y-3 rounded-2xl border border-[var(--color-line)] bg-[var(--color-surface)] p-5" @submit.prevent="addModule">
                <h2 class="text-base font-bold">Tambah Modul</h2>
                <select v-model="modForm.category_id" required class="block min-h-[42px] w-full rounded-xl border border-[var(--color-line)] px-3 text-sm">
                    <option v-for="c in categories" :key="c.id" :value="c.id">{{ c.title }}</option>
                </select>
                <div class="grid gap-2 sm:grid-cols-2">
                    <input v-model="modForm.title" type="text" placeholder="Judul modul" required class="min-h-[42px] rounded-xl border border-[var(--color-line)] px-3 text-sm" />
                    <select v-model="modForm.difficulty" class="min-h-[42px] rounded-xl border border-[var(--color-line)] px-3 text-sm">
                        <option value="pemula">Pemula</option>
                        <option value="menengah">Menengah</option>
                        <option value="lanjut">Lanjut</option>
                    </select>
                </div>
                <input v-model="modForm.summary" type="text" placeholder="Ringkasan modul" class="block min-h-[42px] w-full rounded-xl border border-[var(--color-line)] px-3 text-sm" />
                <button type="submit" :disabled="modForm.processing" class="min-h-[42px] rounded-xl bg-[var(--color-parent)] px-4 text-sm font-bold text-white">Simpan Modul</button>
            </form>

            <form class="space-y-3 rounded-2xl border border-[var(--color-line)] bg-[var(--color-surface)] p-5" @submit.prevent="addLesson">
                <h2 class="text-base font-bold">Tambah Pelajaran</h2>
                <select v-model="lessonForm.module_id" required class="block min-h-[42px] w-full rounded-xl border border-[var(--color-line)] px-3 text-sm">
                    <option v-for="m in allModules()" :key="m.id" :value="m.id">{{ m.categoryTitle }} / {{ m.title }}</option>
                </select>
                <input v-model="lessonForm.title" type="text" placeholder="Judul pelajaran" required class="block min-h-[42px] w-full rounded-xl border border-[var(--color-line)] px-3 text-sm" />
                <textarea v-model="lessonForm.body" rows="3" placeholder="Isi materi (pisahkan paragraf dengan baris kosong)" required class="block w-full rounded-xl border border-[var(--color-line)] p-3 text-sm"></textarea>
                <div class="flex gap-2">
                    <select v-model="lessonForm.content_type" class="min-h-[42px] rounded-xl border border-[var(--color-line)] px-3 text-sm">
                        <option value="article">Artikel</option>
                        <option value="illustrated">Ilustrasi</option>
                        <option value="interactive">Interaktif</option>
                    </select>
                    <input v-model="lessonForm.estimated_minutes" type="number" min="1" max="60" class="w-24 min-h-[42px] rounded-xl border border-[var(--color-line)] px-3 text-sm tabular-nums" />
                    <button type="submit" :disabled="lessonForm.processing" class="min-h-[42px] rounded-xl bg-[var(--color-brand)] px-4 text-sm font-bold text-white">Simpan</button>
                </div>
            </form>

            <form class="space-y-3 rounded-2xl border border-[var(--color-line)] bg-[var(--color-surface)] p-5" @submit.prevent="addQuestion">
                <h2 class="text-base font-bold">Tambah Pertanyaan Kuis</h2>
                <select v-model="qForm.quiz_id" required class="block min-h-[42px] w-full rounded-xl border border-[var(--color-line)] px-3 text-sm">
                    <option v-for="q in allQuizzes()" :key="q.id" :value="q.id">{{ q.moduleTitle }}: {{ q.title }}</option>
                </select>
                <input v-model="qForm.question_text" type="text" placeholder="Teks pertanyaan" required class="block min-h-[42px] w-full rounded-xl border border-[var(--color-line)] px-3 text-sm" />
                <div class="grid gap-2 sm:grid-cols-2">
                    <input v-model="qForm.option_a" type="text" placeholder="Opsi A" required class="min-h-[40px] rounded-lg border border-[var(--color-line)] px-3 text-xs" />
                    <input v-model="qForm.option_b" type="text" placeholder="Opsi B" required class="min-h-[40px] rounded-lg border border-[var(--color-line)] px-3 text-xs" />
                    <input v-model="qForm.option_c" type="text" placeholder="Opsi C" required class="min-h-[40px] rounded-lg border border-[var(--color-line)] px-3 text-xs" />
                    <input v-model="qForm.option_d" type="text" placeholder="Opsi D" required class="min-h-[40px] rounded-lg border border-[var(--color-line)] px-3 text-xs" />
                </div>
                <div class="flex flex-wrap gap-2">
                    <select v-model="qForm.correct_option" class="min-h-[42px] rounded-xl border border-[var(--color-line)] px-3 text-sm">
                        <option value="a">Benar: A</option>
                        <option value="b">Benar: B</option>
                        <option value="c">Benar: C</option>
                        <option value="d">Benar: D</option>
                    </select>
                    <input v-model="qForm.explanation" type="text" placeholder="Pembahasan (opsional)" class="min-h-[42px] flex-1 rounded-xl border border-[var(--color-line)] px-3 text-sm" />
                    <button type="submit" :disabled="qForm.processing" class="min-h-[42px] rounded-xl bg-[var(--color-brand)] px-4 text-sm font-bold text-white">Tambah Soal</button>
                </div>
            </form>
        </div>

        <form class="mt-6 flex flex-wrap items-end gap-3 rounded-2xl border border-[var(--color-line)] bg-[var(--color-surface)] p-5" @submit.prevent="addQuiz">
            <div class="min-w-[200px] flex-1">
                <label class="block text-xs font-semibold">Modul untuk Kuis Baru</label>
                <select v-model="quizForm.module_id" class="mt-1 block min-h-[42px] w-full rounded-xl border border-[var(--color-line)] px-3 text-sm">
                    <option v-for="m in allModules()" :key="m.id" :value="m.id">{{ m.title }}</option>
                </select>
            </div>
            <div class="min-w-[200px] flex-1">
                <label class="block text-xs font-semibold">Judul Kuis</label>
                <input v-model="quizForm.title" type="text" required class="mt-1 block min-h-[42px] w-full rounded-xl border border-[var(--color-line)] px-3 text-sm" />
            </div>
            <div>
                <label class="block text-xs font-semibold">Nilai Lulus</label>
                <input v-model="quizForm.pass_score" type="number" min="1" max="100" class="mt-1 w-24 min-h-[42px] rounded-xl border border-[var(--color-line)] px-3 text-sm tabular-nums" />
            </div>
            <button type="submit" :disabled="quizForm.processing" class="min-h-[42px] rounded-xl bg-[var(--color-parent)] px-4 text-sm font-bold text-white">Buat Kuis</button>
        </form>

        <section class="mt-8 space-y-4">
            <h2 class="text-lg font-bold">Struktur Konten Saat Ini</h2>
            <div v-for="cat in categories" :key="cat.id" class="rounded-2xl border border-[var(--color-line)] bg-[var(--color-surface)] p-5">
                <h3 class="text-base font-extrabold text-[var(--color-parent)]">{{ cat.title }}</h3>
                <div v-for="mod in cat.modules" :key="mod.id" class="mt-3 rounded-xl border border-[var(--color-line)] bg-[var(--color-paper)] p-4">
                    <p class="font-bold">{{ mod.title }} <span class="text-xs font-normal text-[var(--color-ink-muted)]">({{ mod.difficulty }})</span></p>
                    <ul class="mt-2 space-y-1.5 text-sm">
                        <li v-for="l in mod.lessons" :key="l.id" class="flex items-center justify-between gap-2">
                            <span>{{ l.title }} <span class="text-xs text-[var(--color-ink-muted)]">({{ l.estimated_minutes }} mnt)</span></span>
                            <button
                                type="button"
                                class="rounded-md px-2.5 py-1 text-xs font-bold"
                                :class="l.is_published ? 'bg-[var(--color-brand-soft)] text-[var(--color-brand)]' : 'bg-[var(--color-danger-soft)] text-[var(--color-danger)]'"
                                @click="toggleLesson(l.id)"
                            >
                                {{ l.is_published ? 'Terbit (Sembunyikan)' : 'Draf (Terbitkan)' }}
                            </button>
                        </li>
                    </ul>
                    <p v-for="q in mod.quizzes" :key="q.id" class="mt-2 text-xs font-semibold text-[var(--color-parent)]">
                        Kuis: {{ q.title }} ({{ q.questions_count }} soal · lulus {{ q.pass_score }})
                    </p>
                </div>
            </div>
        </section>

        <section v-if="approvedPublicModules.length > 0" class="mt-8 rounded-2xl border border-[var(--color-line)] bg-[var(--color-surface)] p-5">
            <h2 class="text-base font-bold text-[var(--color-brand)]">Konten Publik dari Orang Tua ({{ approvedPublicModules.length }})</h2>
            <ul class="mt-3 divide-y divide-[var(--color-line)] text-sm">
                <li v-for="mod in approvedPublicModules" :key="mod.id" class="flex flex-wrap items-center justify-between gap-2 py-2.5">
                    <div>
                        <p class="font-bold">{{ mod.title }}</p>
                        <p class="text-xs text-[var(--color-ink-muted)]">{{ mod.family_name }} · {{ mod.category_title }} · {{ mod.lessons.length }} pelajaran</p>
                    </div>
                    <span class="rounded-full bg-[var(--color-brand-soft)] px-2.5 py-0.5 text-[11px] font-bold text-[var(--color-brand)]">
                        Disetujui {{ mod.reviewed_at_label }}
                    </span>
                </li>
            </ul>
        </section>
    </AdminLayout>
</template>
