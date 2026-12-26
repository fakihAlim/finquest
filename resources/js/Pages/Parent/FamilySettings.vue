<script setup>
import { ref } from 'vue';
import { useForm } from '@inertiajs/vue3';
import ParentLayout from '@/Layouts/ParentLayout.vue';

const props = defineProps({
    family: {
        type: Object,
        required: true,
    },
    timezones: {
        type: Array,
        required: true,
    },
    guardians: {
        type: Array,
        default: () => [],
    },
    canSwitchFamily: {
        type: Boolean,
        default: false,
    },
});

const form = useForm({
    name: props.family.name,
    timezone: props.family.timezone,
});

const joinForm = useForm({
    family_code: '',
});

const copied = ref(false);

const copyCode = async () => {
    try {
        await navigator.clipboard.writeText(props.family.family_code);
        copied.value = true;
        setTimeout(() => {
            copied.value = false;
        }, 2000);
    } catch {
        copied.value = false;
    }
};

const submit = () => {
    form.patch(route('parent.family.update'));
};

const submitJoin = () => {
    joinForm.post(route('parent.families.join'));
};
</script>

<template>
    <Head title="Pengaturan Keluarga" />
    <ParentLayout>
        <div class="mx-auto grid max-w-4xl gap-6 lg:grid-cols-12">
            <section class="rounded-3xl border border-[var(--color-line)] bg-white/95 p-6 shadow-sm sm:p-7 lg:col-span-6">
                <h1 class="text-2xl font-extrabold tracking-tight text-[var(--color-ink)]">Pengaturan Family World</h1>

                <div class="mt-4 flex flex-wrap items-center justify-between gap-2 rounded-2xl bg-[var(--color-accent-soft)] p-4">
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-wider text-[var(--color-accent)]">Kode Keluarga (Undang Ibu / Wali)</p>
                        <p class="mt-0.5 text-xl font-extrabold tracking-wider text-[var(--color-ink)] tabular-nums">{{ family.family_code }}</p>
                    </div>
                    <button
                        type="button"
                        class="fq-btn min-h-[38px] rounded-xl bg-white px-3.5 text-xs font-bold text-[var(--color-ink)] shadow-xs"
                        @click="copyCode"
                    >
                        {{ copied ? 'Tersalin!' : 'Salin Kode' }}
                    </button>
                </div>

                <form class="mt-5 space-y-4" @submit.prevent="submit" novalidate>
                    <div>
                        <label for="name" class="block text-sm font-semibold text-[var(--color-ink)]">Nama Family World</label>
                        <input
                            id="name"
                            v-model="form.name"
                            type="text"
                            required
                            class="mt-1.5 block min-h-[44px] w-full rounded-xl border border-[var(--color-line)] bg-white px-3.5 text-sm text-[var(--color-ink)]"
                        />
                        <p v-if="form.errors.name" role="alert" class="mt-1.5 text-xs font-medium text-[var(--color-danger)]">
                            {{ form.errors.name }}
                        </p>
                    </div>

                    <div>
                        <label for="timezone" class="block text-sm font-semibold text-[var(--color-ink)]">Zona Waktu Operasional</label>
                        <select
                            id="timezone"
                            v-model="form.timezone"
                            class="mt-1.5 block min-h-[44px] w-full rounded-xl border border-[var(--color-line)] bg-white px-3.5 text-sm text-[var(--color-ink)]"
                        >
                            <option v-for="tz in timezones" :key="tz" :value="tz">{{ tz }}</option>
                        </select>
                        <p v-if="form.errors.timezone" role="alert" class="mt-1.5 text-xs font-medium text-[var(--color-danger)]">
                            {{ form.errors.timezone }}
                        </p>
                    </div>

                    <button
                        type="submit"
                        :disabled="form.processing"
                        class="fq-btn inline-flex min-h-[48px] w-full items-center justify-center rounded-xl bg-[var(--color-parent)] px-5 text-sm font-bold text-white hover:bg-[var(--color-parent-hover)] disabled:opacity-60"
                    >
                        {{ form.processing ? 'Menyimpan...' : 'Simpan Pengaturan' }}
                    </button>
                </form>
            </section>

            <div class="space-y-6 lg:col-span-6">
                <section class="rounded-3xl border border-[var(--color-line)] bg-white/95 p-6 shadow-sm sm:p-7">
                    <h2 class="text-lg font-extrabold text-[var(--color-ink)]">Orang Tua / Wali Terhubung ({{ guardians.length }})</h2>
                    <p class="mt-1 text-xs text-[var(--color-ink-muted)]">
                        Bagikan Kode Keluarga <strong>{{ family.family_code }}</strong> agar Ibu atau Wali dapat mendaftar dan bergabung untuk ikut memantau anak.
                    </p>

                    <ul class="mt-4 divide-y divide-[var(--color-line)] text-sm">
                        <li v-for="g in guardians" :key="g.id" class="flex flex-wrap items-center justify-between gap-2 py-3">
                            <div class="min-w-0">
                                <p class="truncate font-bold text-[var(--color-ink)]">
                                    {{ g.name }}
                                    <span v-if="g.is_me" class="text-xs font-semibold text-[var(--color-brand)]">(Anda)</span>
                                </p>
                                <p class="truncate text-xs text-[var(--color-ink-muted)]">{{ g.email }}</p>
                            </div>
                            <span class="shrink-0 text-xs text-[var(--color-ink-muted)] tabular-nums">Sejak {{ g.joined_at_label }}</span>
                        </li>
                    </ul>
                </section>

                <section v-if="canSwitchFamily" class="rounded-3xl border border-[#c3d5ea] bg-white/95 p-6 shadow-sm sm:p-7">
                    <h2 class="text-lg font-extrabold text-[var(--color-ink)]">Gabung ke Keluarga Lain</h2>
                    <p class="mt-1 text-xs text-[var(--color-ink-muted)]">
                        Family World Anda saat ini belum memiliki akun anak. Masukkan Kode Keluarga pasangan/wali jika ingin bergabung ke keluarga tersebut.
                    </p>

                    <form class="mt-4 flex flex-col gap-2.5 sm:flex-row" @submit.prevent="submitJoin" novalidate>
                        <input
                            v-model="joinForm.family_code"
                            type="text"
                            placeholder="Contoh: FQ-8K4M"
                            autocomplete="off"
                            required
                            class="min-h-[44px] flex-1 rounded-xl border border-[var(--color-line)] bg-white px-3.5 text-sm font-bold uppercase tracking-wider tabular-nums"
                        />
                        <button
                            type="submit"
                            :disabled="joinForm.processing"
                            class="fq-btn min-h-[44px] rounded-xl bg-[var(--color-brand)] px-5 text-sm font-bold text-white disabled:opacity-60"
                        >
                            {{ joinForm.processing ? 'Memproses...' : 'Gabung' }}
                        </button>
                    </form>
                    <p v-if="joinForm.errors.family_code" role="alert" class="mt-1.5 text-xs font-medium text-[var(--color-danger)]">
                        {{ joinForm.errors.family_code }}
                    </p>
                </section>
            </div>
        </div>
    </ParentLayout>
</template>
