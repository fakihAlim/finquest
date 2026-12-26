<script setup>
import { useForm } from '@inertiajs/vue3';
import ParentLayout from '@/Layouts/ParentLayout.vue';

const props = defineProps({
    defaultTimezone: {
        type: String,
        default: 'Asia/Jakarta',
    },
});

const createForm = useForm({
    name: '',
    timezone: props.defaultTimezone,
});

const joinForm = useForm({
    family_code: '',
});

const submitCreate = () => {
    createForm.post(route('parent.families.store'));
};

const submitJoin = () => {
    joinForm.post(route('parent.families.join'));
};
</script>

<template>
    <Head title="Mulai Family World" />
    <ParentLayout>
        <div class="mx-auto grid max-w-4xl gap-6 md:grid-cols-2">
            <!-- Pilihan 1: Buat Keluarga Baru -->
            <section class="fq-enter rounded-3xl border border-[var(--color-line)] bg-white/95 p-6 shadow-sm sm:p-7">
                <h1 class="text-xl font-extrabold tracking-tight text-[var(--color-ink)]">Buat Family World</h1>

                <form class="mt-5 space-y-4" @submit.prevent="submitCreate" novalidate>
                    <div>
                        <label for="family_name" class="block text-sm font-semibold text-[var(--color-ink)]">Nama Family World</label>
                        <input
                            id="family_name"
                            v-model="createForm.name"
                            type="text"
                            placeholder="Contoh: Keluarga Harmoni"
                            required
                            class="mt-1.5 block min-h-[44px] w-full rounded-xl border border-[var(--color-line)] bg-white px-3.5 text-sm text-[var(--color-ink)]"
                        />
                        <p v-if="createForm.errors.name" role="alert" class="mt-1.5 text-xs font-medium text-[var(--color-danger)]">
                            {{ createForm.errors.name }}
                        </p>
                    </div>

                    <div>
                        <label for="timezone" class="block text-sm font-semibold text-[var(--color-ink)]">Zona Waktu Keluarga</label>
                        <select
                            id="timezone"
                            v-model="createForm.timezone"
                            class="mt-1.5 block min-h-[44px] w-full rounded-xl border border-[var(--color-line)] bg-white px-3.5 text-sm text-[var(--color-ink)]"
                        >
                            <option value="Asia/Jakarta">WIB (Asia/Jakarta)</option>
                            <option value="Asia/Makassar">WITA (Asia/Makassar)</option>
                            <option value="Asia/Jayapura">WIT (Asia/Jayapura)</option>
                        </select>
                        <p v-if="createForm.errors.timezone" role="alert" class="mt-1.5 text-xs font-medium text-[var(--color-danger)]">
                            {{ createForm.errors.timezone }}
                        </p>
                    </div>

                    <button
                        type="submit"
                        :disabled="createForm.processing"
                        class="fq-btn inline-flex min-h-[48px] w-full items-center justify-center rounded-xl bg-[var(--color-brand)] px-5 text-sm font-bold text-white hover:bg-[var(--color-brand-hover)] disabled:opacity-60"
                    >
                        {{ createForm.processing ? 'Membuat Family World...' : 'Buat Family World' }}
                    </button>
                </form>
            </section>

            <!-- Pilihan 2: Gabung dengan Kode Keluarga (Ibu / Wali) -->
            <section class="fq-enter rounded-3xl border border-[#c3d5ea] bg-white/95 p-6 shadow-sm sm:p-7" style="--d: 90ms">
                <h2 class="text-xl font-extrabold tracking-tight text-[var(--color-ink)]">Gabung dengan Kode Keluarga</h2>

                <form class="mt-5 space-y-4" @submit.prevent="submitJoin" novalidate>
                    <div>
                        <label for="join_family_code" class="block text-sm font-semibold text-[var(--color-ink)]">Kode Keluarga</label>
                        <input
                            id="join_family_code"
                            v-model="joinForm.family_code"
                            type="text"
                            placeholder="Contoh: FQ-8K4M"
                            autocomplete="off"
                            required
                            class="mt-1.5 block min-h-[44px] w-full rounded-xl border border-[var(--color-line)] bg-white px-3.5 text-sm font-bold uppercase tracking-wider text-[var(--color-ink)] tabular-nums"
                        />
                        <p v-if="joinForm.errors.family_code" role="alert" class="mt-1.5 text-xs font-medium text-[var(--color-danger)]">
                            {{ joinForm.errors.family_code }}
                        </p>
                    </div>

                    <button
                        type="submit"
                        :disabled="joinForm.processing"
                        class="fq-btn inline-flex min-h-[48px] w-full items-center justify-center rounded-xl bg-[var(--color-parent)] px-5 text-sm font-bold text-white hover:bg-[var(--color-parent-hover)] disabled:opacity-60"
                    >
                        {{ joinForm.processing ? 'Bergabung...' : 'Gabung Keluarga →' }}
                    </button>
                </form>

                <p class="mt-4 rounded-xl bg-[var(--color-paper)] p-3 text-xs leading-relaxed text-[var(--color-ink-muted)]">
                    Setelah bergabung, Anda akan melihat saldo, progres belajar, misi, badge, serta menerima notifikasi perkembangan anak yang sama.
                </p>
            </section>
        </div>
    </ParentLayout>
</template>
