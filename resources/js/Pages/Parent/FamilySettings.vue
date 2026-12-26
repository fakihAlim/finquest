<script setup>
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
});

const form = useForm({
    name: props.family.name,
    timezone: props.family.timezone,
});

const submit = () => {
    form.patch(route('parent.family.update'));
};
</script>

<template>
    <Head title="Pengaturan Keluarga" />
    <ParentLayout>
        <div class="mx-auto max-w-xl rounded-2xl border border-[var(--color-line)] bg-[var(--color-surface)] p-6 sm:p-8">
            <h1 class="text-2xl font-bold tracking-tight text-[var(--color-ink)]">Pengaturan Family World</h1>
            <p class="mt-2 text-sm text-[var(--color-ink-muted)]">
                Kode Keluarga untuk login anak bersifat tetap:
                <strong class="font-bold tracking-wider text-[var(--color-parent)] tabular-nums">{{ family.family_code }}</strong>
            </p>

            <form class="mt-6 space-y-4" @submit.prevent="submit" novalidate>
                <div>
                    <label for="name" class="block text-sm font-semibold text-[var(--color-ink)]">Nama Family World</label>
                    <input
                        id="name"
                        v-model="form.name"
                        type="text"
                        required
                        class="mt-1.5 block min-h-[44px] w-full rounded-xl border border-[var(--color-line)] bg-[var(--color-surface)] px-3.5 text-sm text-[var(--color-ink)]"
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
                        class="mt-1.5 block min-h-[44px] w-full rounded-xl border border-[var(--color-line)] bg-[var(--color-surface)] px-3.5 text-sm text-[var(--color-ink)]"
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
                    class="inline-flex min-h-[48px] w-full items-center justify-center rounded-xl bg-[var(--color-parent)] px-5 text-sm font-bold text-white hover:bg-[var(--color-parent-hover)] disabled:opacity-60"
                >
                    {{ form.processing ? 'Menyimpan...' : 'Simpan Pengaturan' }}
                </button>
            </form>
        </div>
    </ParentLayout>
</template>
