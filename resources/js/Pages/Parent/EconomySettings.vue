<script setup>
import { useForm } from '@inertiajs/vue3';
import ParentLayout from '@/Layouts/ParentLayout.vue';

const props = defineProps({
    family: { type: Object, required: true },
    settings: { type: Object, required: true },
});

const form = useForm({
    max_manual_allowance: props.settings.max_manual_allowance,
    max_scheduled_allowance: props.settings.max_scheduled_allowance,
    allow_child_deposits: props.settings.allow_child_deposits,
});

const submit = () => {
    form.patch(route('parent.economy.update'));
};
</script>

<template>
    <Head title="Pengaturan Ekonomi Keluarga" />
    <ParentLayout>
        <div class="mx-auto max-w-xl rounded-2xl border border-[var(--color-line)] bg-[var(--color-surface)] p-6 sm:p-8">
            <h1 class="text-2xl font-extrabold tracking-tight text-[var(--color-ink)]">Pengaturan Ekonomi ({{ family.name }})</h1>
            <p class="mt-1 text-sm text-[var(--color-ink-muted)]">
                Atur batas lokal uang saku virtual dan izin fitur deposito untuk anak dalam keluarga Anda. Suku bunga default & aturan XP global dikelola oleh Administrator Platform.
            </p>

            <form class="mt-6 space-y-5" @submit.prevent="submit" novalidate>
                <div>
                    <label for="max_manual_allowance" class="block text-sm font-semibold">Batas Uang Saku Manual per Transaksi (VRp)</label>
                    <input
                        id="max_manual_allowance"
                        v-model="form.max_manual_allowance"
                        type="number"
                        min="1000"
                        step="1000"
                        required
                        class="mt-1.5 block min-h-[44px] w-full rounded-xl border border-[var(--color-line)] px-3.5 text-sm tabular-nums"
                    />
                    <p v-if="form.errors.max_manual_allowance" role="alert" class="mt-1 text-xs font-medium text-[var(--color-danger)]">
                        {{ form.errors.max_manual_allowance }}
                    </p>
                </div>

                <div>
                    <label for="max_scheduled_allowance" class="block text-sm font-semibold">Batas Uang Saku Terjadwal per Periode (VRp)</label>
                    <input
                        id="max_scheduled_allowance"
                        v-model="form.max_scheduled_allowance"
                        type="number"
                        min="1000"
                        step="1000"
                        required
                        class="mt-1.5 block min-h-[44px] w-full rounded-xl border border-[var(--color-line)] px-3.5 text-sm tabular-nums"
                    />
                    <p v-if="form.errors.max_scheduled_allowance" role="alert" class="mt-1 text-xs font-medium text-[var(--color-danger)]">
                        {{ form.errors.max_scheduled_allowance }}
                    </p>
                </div>

                <div class="rounded-xl bg-[var(--color-surface-muted)] p-4">
                    <label for="allow_child_deposits" class="flex items-start gap-3 text-sm font-medium text-[var(--color-ink)]">
                        <input
                            id="allow_child_deposits"
                            v-model="form.allow_child_deposits"
                            type="checkbox"
                            class="mt-1 h-4 w-4 rounded accent-[var(--color-brand)]"
                        />
                        <span>Izinkan anak membuka kontrak deposito berjangka baru di FinBank.</span>
                    </label>
                </div>

                <button
                    type="submit"
                    :disabled="form.processing"
                    class="inline-flex min-h-[48px] w-full items-center justify-center rounded-xl bg-[var(--color-parent)] px-5 text-sm font-bold text-white hover:bg-[var(--color-parent-hover)] disabled:opacity-60"
                >
                    {{ form.processing ? 'Menyimpan...' : 'Simpan Pengaturan Ekonomi' }}
                </button>
            </form>
        </div>
    </ParentLayout>
</template>
