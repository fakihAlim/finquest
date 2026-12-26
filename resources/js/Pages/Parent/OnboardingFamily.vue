<script setup>
import { useForm } from '@inertiajs/vue3';
import ParentLayout from '@/Layouts/ParentLayout.vue';

const props = defineProps({
    defaultTimezone: {
        type: String,
        default: 'Asia/Jakarta',
    },
});

const form = useForm({
    name: '',
    timezone: props.defaultTimezone,
});

const submit = () => {
    form.post(route('parent.families.store'));
};
</script>

<template>
    <Head title="Buat Family World" />
    <ParentLayout>
        <div class="mx-auto max-w-xl rounded-2xl border border-[var(--color-line)] bg-[var(--color-surface)] p-6 sm:p-8">
            <h1 class="text-2xl font-bold tracking-tight text-[var(--color-ink)]">Buat Family World</h1>
            <p class="mt-2 text-sm leading-relaxed text-[var(--color-ink-muted)]">
                Setiap keluarga memiliki ruang data terpisah. Setelah dibuat, sistem akan menerbitkan Kode Keluarga unik untuk login anak.
            </p>

            <form class="mt-6 space-y-4" @submit.prevent="submit" novalidate>
                <div>
                    <label for="family_name" class="block text-sm font-semibold text-[var(--color-ink)]">Nama Family World</label>
                    <input
                        id="family_name"
                        v-model="form.name"
                        type="text"
                        placeholder="Contoh: Keluarga Harmoni"
                        required
                        class="mt-1.5 block min-h-[44px] w-full rounded-xl border border-[var(--color-line)] bg-[var(--color-surface)] px-3.5 text-sm text-[var(--color-ink)]"
                    />
                    <p v-if="form.errors.name" role="alert" class="mt-1.5 text-xs font-medium text-[var(--color-danger)]">
                        {{ form.errors.name }}
                    </p>
                </div>

                <div>
                    <label for="timezone" class="block text-sm font-semibold text-[var(--color-ink)]">Zona Waktu Keluarga</label>
                    <select
                        id="timezone"
                        v-model="form.timezone"
                        class="mt-1.5 block min-h-[44px] w-full rounded-xl border border-[var(--color-line)] bg-[var(--color-surface)] px-3.5 text-sm text-[var(--color-ink)]"
                    >
                        <option value="Asia/Jakarta">WIB (Asia/Jakarta)</option>
                        <option value="Asia/Makassar">WITA (Asia/Makassar)</option>
                        <option value="Asia/Jayapura">WIT (Asia/Jayapura)</option>
                    </select>
                    <p v-if="form.errors.timezone" role="alert" class="mt-1.5 text-xs font-medium text-[var(--color-danger)]">
                        {{ form.errors.timezone }}
                    </p>
                </div>

                <button
                    type="submit"
                    :disabled="form.processing"
                    class="inline-flex min-h-[48px] w-full items-center justify-center rounded-xl bg-[var(--color-brand)] px-5 text-sm font-bold text-white hover:bg-[var(--color-brand-hover)] disabled:opacity-60"
                >
                    {{ form.processing ? 'Membuat Family World...' : 'Buat Family World' }}
                </button>
            </form>
        </div>
    </ParentLayout>
</template>
