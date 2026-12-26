<script setup>
import { computed } from 'vue';
import { useForm, usePage, router } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';

const page = usePage();
const flashError = computed(() => page.props.flash?.error);

const props = defineProps({
    aiSetting: { type: Object, required: true },
    categories: { type: Array, required: true },
    defaultModel: { type: String, default: 'gemini-4-hydrogen' },
});

const settingsForm = useForm({
    model: props.aiSetting.model || props.defaultModel,
    thinking_level: props.aiSetting.thinking_level || 'low',
    is_enabled: Boolean(props.aiSetting.is_enabled),
    api_key: '',
    clear_api_key: false,
});

const allModules = computed(() =>
    props.categories.flatMap((cat) =>
        cat.modules.map((mod) => ({
            ...mod,
            categoryTitle: cat.title,
        })),
    ),
);

const genForm = useForm({
    mode: 'module_package',
    topic: '',
    category_id: props.categories[0]?.id ?? '',
    module_id: allModules.value[0]?.id ?? '',
    difficulty: 'pemula',
    lesson_count: 2,
    question_count: 4,
    content_type: 'article',
    publish_immediately: true,
});

const genErrorList = computed(() => [...new Set(Object.values(genForm.errors))]);

const testForm = useForm({});

const saveSettings = () => {
    settingsForm.patch(route('admin.ai.settings.update'), {
        preserveScroll: true,
        onSuccess: () => {
            settingsForm.api_key = '';
            settingsForm.clear_api_key = false;
        },
    });
};

const clearKey = () => {
    router.patch(
        route('admin.ai.settings.update'),
        {
            model: settingsForm.model,
            thinking_level: settingsForm.thinking_level,
            is_enabled: false,
            clear_api_key: true,
        },
        { preserveScroll: true },
    );
};

const testConnection = () => {
    testForm.post(route('admin.ai.test'), { preserveScroll: true });
};

const generateContent = () => {
    genForm.post(route('admin.ai.generate'), { preserveScroll: true });
};
</script>

<template>
    <Head title="Admin: AI Konten (Gemini Hydrogen)" />
    <AdminLayout>
        <div class="border-b border-[var(--color-line)] pb-4">
            <h1 class="text-2xl font-extrabold tracking-tight">AI Konten Studio (Gemini Hydrogen)</h1>
        </div>

        <div class="mt-6 grid gap-6 lg:grid-cols-12">
            <!-- Panel Koneksi API -->
            <section class="rounded-2xl border border-[var(--color-line)] bg-[var(--color-surface)] p-6 lg:col-span-5">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 class="text-lg font-bold">Koneksi API Gemini</h2>
                    <span
                        class="rounded-full px-2.5 py-0.5 text-xs font-bold"
                        :class="aiSetting.is_enabled && aiSetting.has_api_key ? 'bg-[var(--color-brand-soft)] text-[var(--color-brand)]' : 'bg-[var(--color-surface-muted)] text-[var(--color-ink-muted)]'"
                    >
                        {{ aiSetting.is_enabled && aiSetting.has_api_key ? 'Aktif' : 'Nonaktif' }}
                    </span>
                </div>

                <form class="mt-5 space-y-4" @submit.prevent="saveSettings" novalidate>
                    <div>
                        <label for="ai_model" class="block text-sm font-semibold">Model ID Gemini</label>
                        <input
                            id="ai_model"
                            v-model="settingsForm.model"
                            type="text"
                            required
                            class="mt-1.5 block min-h-[42px] w-full rounded-xl border border-[var(--color-line)] px-3.5 text-sm font-mono"
                        />
                        <p class="mt-1 text-[11px] text-[var(--color-ink-muted)]">Default Gemini Hydrogen: <code>{{ defaultModel }}</code></p>
                        <p v-if="settingsForm.errors.model" role="alert" class="mt-1 text-xs text-[var(--color-danger)]">{{ settingsForm.errors.model }}</p>
                    </div>

                    <div>
                        <label for="ai_api_key" class="block text-sm font-semibold">API Key Gemini</label>
                        <input
                            id="ai_api_key"
                            v-model="settingsForm.api_key"
                            type="password"
                            autocomplete="off"
                            :placeholder="aiSetting.has_api_key ? `Tersimpan: ${aiSetting.masked_api_key}` : 'Tempel API Key (AIza...)'"
                            class="mt-1.5 block min-h-[42px] w-full rounded-xl border border-[var(--color-line)] px-3.5 text-sm"
                        />
                        <div class="mt-1.5 flex flex-wrap items-center justify-between gap-2 text-[11px] text-[var(--color-ink-muted)]">
                            <span>Disimpan terenkripsi di server. Biarkan kosong jika tidak diganti.</span>
                            <button
                                v-if="aiSetting.has_api_key"
                                type="button"
                                class="font-semibold text-[var(--color-danger)] hover:underline"
                                @click="clearKey"
                            >
                                Hapus Key
                            </button>
                        </div>
                        <p v-if="settingsForm.errors.api_key" role="alert" class="mt-1 text-xs text-[var(--color-danger)]">{{ settingsForm.errors.api_key }}</p>
                    </div>

                    <div>
                        <label for="ai_thinking" class="block text-sm font-semibold">Thinking Level</label>
                        <select id="ai_thinking" v-model="settingsForm.thinking_level" class="mt-1.5 block min-h-[42px] w-full rounded-xl border border-[var(--color-line)] px-3 text-sm">
                            <option value="low">Low (cepat & hemat kuota)</option>
                            <option value="medium">Medium (seimbang)</option>
                            <option value="high">High (lebih mendalam)</option>
                            <option value="xhigh">XHigh (maksimal)</option>
                        </select>
                    </div>

                    <label for="ai_enabled" class="flex items-center gap-2.5 rounded-xl bg-[var(--color-surface-muted)] p-3 text-sm font-semibold">
                        <input id="ai_enabled" v-model="settingsForm.is_enabled" type="checkbox" class="h-4 w-4 accent-[var(--color-brand)]" />
                        <span>Aktifkan Generator Konten AI</span>
                    </label>

                    <div class="flex flex-wrap gap-2">
                        <button
                            type="submit"
                            :disabled="settingsForm.processing"
                            class="fq-btn min-h-[44px] flex-1 rounded-xl bg-[var(--color-parent)] px-4 text-sm font-bold text-white disabled:opacity-60"
                        >
                            {{ settingsForm.processing ? 'Menyimpan...' : 'Simpan Koneksi' }}
                        </button>
                        <button
                            type="button"
                            :disabled="testForm.processing || !aiSetting.has_api_key"
                            class="fq-btn min-h-[44px] rounded-xl border border-[var(--color-line)] bg-[var(--color-paper)] px-4 text-sm font-bold text-[var(--color-ink)] disabled:opacity-50"
                            @click="testConnection"
                        >
                            {{ testForm.processing ? 'Menguji...' : 'Uji Koneksi' }}
                        </button>
                    </div>
                </form>

                <div v-if="aiSetting.last_tested_label" class="mt-4 rounded-xl border border-[var(--color-line)] bg-[var(--color-paper)] p-3 text-xs">
                    <p class="font-bold" :class="aiSetting.last_test_status === 'ok' ? 'text-[var(--color-brand)]' : 'text-[var(--color-danger)]'">
                        Tes terakhir ({{ aiSetting.last_tested_label }}): {{ aiSetting.last_test_status === 'ok' ? 'Berhasil' : 'Gagal' }}
                    </p>
                    <p class="mt-0.5 text-[var(--color-ink-muted)]">{{ aiSetting.last_test_message }}</p>
                </div>
            </section>

            <!-- Panel Generator Konten -->
            <section class="rounded-2xl border border-[var(--color-line)] bg-[var(--color-surface)] p-6 lg:col-span-7">
                <h2 class="text-lg font-bold">Buat Konten Edukasi dengan AI</h2>
                <p class="mt-1 text-xs text-[var(--color-ink-muted)]">
                    Seluruh hasil disesuaikan untuk anak usia 11–13 tahun memakai Virtual Rupiah (VRp). Anda tetap bisa mengedit/menonaktifkan hasilnya di menu Konten.
                </p>

                <div v-if="!aiSetting.is_enabled || !aiSetting.has_api_key" class="mt-4 rounded-xl bg-[var(--color-accent-soft)] p-4 text-xs font-semibold text-[var(--color-accent)]">
                    Simpan API Key Gemini dan centang "Aktifkan Generator Konten AI" di sebelah kiri terlebih dahulu.
                </div>

                <form class="mt-5 space-y-4" @submit.prevent="generateContent" novalidate>
                    <div class="grid grid-cols-2 gap-2 rounded-xl border border-[var(--color-line)] bg-[var(--color-paper)] p-1 text-xs font-bold">
                        <button
                            type="button"
                            class="min-h-[38px] rounded-lg transition-all"
                            :class="genForm.mode === 'module_package' ? 'bg-[var(--color-brand)] text-white shadow-xs' : 'text-[var(--color-ink-muted)]'"
                            @click="genForm.mode = 'module_package'"
                        >
                            Paket Modul + Kuis
                        </button>
                        <button
                            type="button"
                            class="min-h-[38px] rounded-lg transition-all"
                            :class="genForm.mode === 'lesson' ? 'bg-[var(--color-brand)] text-white shadow-xs' : 'text-[var(--color-ink-muted)]'"
                            @click="genForm.mode = 'lesson'"
                        >
                            1 Pelajaran Baru
                        </button>
                    </div>

                    <div>
                        <label for="ai_topic" class="block text-sm font-semibold">Topik Materi</label>
                        <input
                            id="ai_topic"
                            v-model="genForm.topic"
                            type="text"
                            placeholder="Contoh: Membedakan kebutuhan dan keinginan saat jajan sekolah"
                            required
                            class="mt-1.5 block min-h-[44px] w-full rounded-xl border border-[var(--color-line)] px-3.5 text-sm"
                        />
                        <p v-if="genForm.errors.topic" role="alert" class="mt-1 text-xs text-[var(--color-danger)]">{{ genForm.errors.topic }}</p>
                    </div>

                    <div v-if="genForm.mode === 'module_package'" class="grid gap-3 sm:grid-cols-2">
                        <div class="sm:col-span-2">
                            <label for="ai_cat" class="block text-xs font-semibold">Kategori Tujuan</label>
                            <select id="ai_cat" v-model="genForm.category_id" required class="mt-1 block min-h-[42px] w-full rounded-xl border border-[var(--color-line)] px-3 text-sm">
                                <option v-for="c in categories" :key="c.id" :value="c.id">{{ c.title }}</option>
                            </select>
                        </div>
                        <div>
                            <label for="ai_diff" class="block text-xs font-semibold">Tingkat Kesulitan</label>
                            <select id="ai_diff" v-model="genForm.difficulty" class="mt-1 block min-h-[42px] w-full rounded-xl border border-[var(--color-line)] px-3 text-sm">
                                <option value="pemula">Pemula</option>
                                <option value="menengah">Menengah</option>
                                <option value="lanjut">Lanjut</option>
                            </select>
                        </div>
                        <div class="grid grid-cols-2 gap-2">
                            <div>
                                <label for="ai_lessons" class="block text-xs font-semibold">Jml Pelajaran</label>
                                <input id="ai_lessons" v-model.number="genForm.lesson_count" type="number" min="1" max="4" class="mt-1 block min-h-[42px] w-full rounded-xl border border-[var(--color-line)] px-3 text-sm tabular-nums" />
                            </div>
                            <div>
                                <label for="ai_questions" class="block text-xs font-semibold">Jml Soal Kuis</label>
                                <input id="ai_questions" v-model.number="genForm.question_count" type="number" min="2" max="8" class="mt-1 block min-h-[42px] w-full rounded-xl border border-[var(--color-line)] px-3 text-sm tabular-nums" />
                            </div>
                        </div>
                    </div>

                    <div v-else class="grid gap-3 sm:grid-cols-2">
                        <div>
                            <label for="ai_mod" class="block text-xs font-semibold">Masukkan ke Modul</label>
                            <select id="ai_mod" v-model="genForm.module_id" required class="mt-1 block min-h-[42px] w-full rounded-xl border border-[var(--color-line)] px-3 text-sm">
                                <option v-for="m in allModules" :key="m.id" :value="m.id">{{ m.categoryTitle }} / {{ m.title }}</option>
                            </select>
                        </div>
                        <div>
                            <label for="ai_type" class="block text-xs font-semibold">Tipe Pelajaran</label>
                            <select id="ai_type" v-model="genForm.content_type" class="mt-1 block min-h-[42px] w-full rounded-xl border border-[var(--color-line)] px-3 text-sm">
                                <option value="article">Artikel</option>
                                <option value="illustrated">Ilustrasi (+ Tantangan Praktik)</option>
                                <option value="interactive">Interaktif (+ Tantangan Praktik)</option>
                            </select>
                        </div>
                    </div>

                    <label for="ai_publish" class="flex items-center gap-2.5 text-sm font-medium">
                        <input id="ai_publish" v-model="genForm.publish_immediately" type="checkbox" class="h-4 w-4 accent-[var(--color-brand)]" />
                        <span>Langsung publikasikan agar tampil ke akun anak (hapus centang untuk simpan sebagai draf).</span>
                    </label>

                    <div v-if="genErrorList.length" role="alert" class="rounded-xl border border-[#f2c6cc] bg-[var(--color-danger-soft)] p-3 text-xs font-semibold text-[var(--color-danger)]">
                        <p v-for="(err, idx) in genErrorList" :key="idx">{{ err }}</p>
                    </div>
                    <div v-else-if="flashError" role="alert" class="rounded-xl border border-[#f2c6cc] bg-[var(--color-danger-soft)] p-3 text-xs font-semibold text-[var(--color-danger)]">
                        {{ flashError }}
                    </div>

                    <button
                        type="submit"
                        :disabled="genForm.processing || !aiSetting.is_enabled || !aiSetting.has_api_key"
                        class="fq-btn inline-flex min-h-[48px] w-full items-center justify-center rounded-xl bg-[var(--color-brand)] px-5 text-sm font-bold text-white hover:bg-[var(--color-brand-hover)] disabled:opacity-50"
                    >
                        {{ genForm.processing ? 'Gemini Hydrogen sedang menyusun konten...' : 'Buat Konten dengan AI →' }}
                    </button>
                </form>
            </section>
        </div>
    </AdminLayout>
</template>
