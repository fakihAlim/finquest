<script setup>
import { reactive, watch } from 'vue';
import { router, useForm } from '@inertiajs/vue3';
import ParentLayout from '@/Layouts/ParentLayout.vue';

const props = defineProps({
    family: { type: Object, required: true },
    settings: { type: Object, required: true },
    customProducts: { type: Array, default: () => [] },
});

const form = useForm({
    max_manual_allowance: props.settings.max_manual_allowance,
    max_scheduled_allowance: props.settings.max_scheduled_allowance,
    allow_child_deposits: props.settings.allow_child_deposits,
});

const submit = () => {
    form.patch(route('parent.economy.update'));
};

const customForm = useForm({
    name: '',
    tenor_days: 90,
    rate_percent: 6,
    min_amount: 25000,
    max_amount: '',
});

const createCustom = () => {
    customForm.post(route('parent.economy.products.store'), {
        preserveScroll: true,
        onSuccess: () => customForm.reset('name', 'max_amount'),
    });
};

const editState = reactive({});
const syncEditState = (list) => {
    list.forEach((p) => {
        editState[p.id] = {
            name: p.name,
            rate_percent: p.rate_percent,
            min_amount: p.min_amount,
            max_amount: p.max_amount ?? '',
            is_active: p.is_active,
        };
    });
};
syncEditState(props.customProducts);
watch(() => props.customProducts, syncEditState, { deep: true });

const saveCustom = (id) => {
    router.patch(route('parent.economy.products.update', id), editState[id], { preserveScroll: true });
};
</script>

<template>
    <Head title="Pengaturan Ekonomi Keluarga" />
    <ParentLayout>
        <div class="grid gap-6 lg:grid-cols-12">
            <section class="rounded-3xl border border-[var(--color-line)] bg-white/95 p-6 shadow-sm sm:p-7 lg:col-span-5">
                <h1 class="text-2xl font-extrabold tracking-tight text-[var(--color-ink)]">Pengaturan Ekonomi</h1>
                <p class="mt-1 text-sm text-[var(--color-ink-muted)]">
                    Batas uang saku dan izin deposito khusus untuk <strong>{{ family.name }}</strong>.
                </p>

                <form class="mt-6 space-y-5" @submit.prevent="submit" novalidate>
                    <div>
                        <label for="max_manual_allowance" class="block text-sm font-semibold">Batas Uang Saku Manual (VRp)</label>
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
                        <label for="max_scheduled_allowance" class="block text-sm font-semibold">Batas Uang Saku Terjadwal (VRp)</label>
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

                    <div class="rounded-2xl bg-[var(--color-surface-muted)] p-4">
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
                        class="fq-btn inline-flex min-h-[48px] w-full items-center justify-center rounded-xl bg-[var(--color-parent)] px-5 text-sm font-bold text-white hover:bg-[var(--color-parent-hover)] disabled:opacity-60"
                    >
                        {{ form.processing ? 'Menyimpan...' : 'Simpan Pengaturan Ekonomi' }}
                    </button>
                </form>
            </section>

            <section class="rounded-3xl border border-[var(--color-line)] bg-white/95 p-6 shadow-sm sm:p-7 lg:col-span-7">
                <h2 class="text-xl font-extrabold tracking-tight text-[var(--color-ink)]">Skema Deposito Custom Keluarga</h2>
                <p class="mt-1 text-sm text-[var(--color-ink-muted)]">
                    Buat paket simpanan khusus yang hanya tampil di FinBank keluarga Anda (mis. <em>Tabungan Kurban 90 Hari</em>). Bila durasi hari sama dengan skema global, skema keluarga Anda akan diprioritaskan.
                </p>

                <form class="mt-5 grid gap-3 rounded-2xl border border-[var(--color-line)] bg-[var(--color-paper)] p-4 sm:grid-cols-2" @submit.prevent="createCustom" novalidate>
                    <div class="sm:col-span-2">
                        <label for="fam_dep_name" class="block text-xs font-semibold">Nama Skema</label>
                        <input id="fam_dep_name" v-model="customForm.name" type="text" placeholder="Contoh: Tabungan Sepeda 45 Hari" required class="mt-1 min-h-[40px] w-full rounded-xl border border-[var(--color-line)] bg-white px-3 text-sm" />
                        <p v-if="customForm.errors.name" role="alert" class="mt-1 text-xs text-[var(--color-danger)]">{{ customForm.errors.name }}</p>
                    </div>
                    <div>
                        <label for="fam_dep_tenor" class="block text-xs font-semibold">Durasi (1–365 hari)</label>
                        <input id="fam_dep_tenor" v-model="customForm.tenor_days" type="number" min="1" max="365" required class="mt-1 min-h-[40px] w-full rounded-xl border border-[var(--color-line)] bg-white px-3 text-sm tabular-nums" />
                        <p v-if="customForm.errors.tenor_days" role="alert" class="mt-1 text-xs text-[var(--color-danger)]">{{ customForm.errors.tenor_days }}</p>
                    </div>
                    <div>
                        <label for="fam_dep_rate" class="block text-xs font-semibold">Bunga (% / tahun)</label>
                        <input id="fam_dep_rate" v-model="customForm.rate_percent" type="number" step="0.1" min="0" max="50" required class="mt-1 min-h-[40px] w-full rounded-xl border border-[var(--color-line)] bg-white px-3 text-sm tabular-nums" />
                        <p v-if="customForm.errors.rate_percent" role="alert" class="mt-1 text-xs text-[var(--color-danger)]">{{ customForm.errors.rate_percent }}</p>
                    </div>
                    <div>
                        <label for="fam_dep_min" class="block text-xs font-semibold">Minimal Setor (VRp)</label>
                        <input id="fam_dep_min" v-model="customForm.min_amount" type="number" min="1" required class="mt-1 min-h-[40px] w-full rounded-xl border border-[var(--color-line)] bg-white px-3 text-sm tabular-nums" />
                        <p v-if="customForm.errors.min_amount" role="alert" class="mt-1 text-xs text-[var(--color-danger)]">{{ customForm.errors.min_amount }}</p>
                    </div>
                    <div>
                        <label for="fam_dep_max" class="block text-xs font-semibold">Maksimal (opsional)</label>
                        <input id="fam_dep_max" v-model="customForm.max_amount" type="number" min="1" placeholder="Tanpa batas" class="mt-1 min-h-[40px] w-full rounded-xl border border-[var(--color-line)] bg-white px-3 text-sm tabular-nums" />
                        <p v-if="customForm.errors.max_amount" role="alert" class="mt-1 text-xs text-[var(--color-danger)]">{{ customForm.errors.max_amount }}</p>
                    </div>
                    <div class="sm:col-span-2">
                        <button type="submit" :disabled="customForm.processing" class="fq-btn inline-flex min-h-[42px] items-center rounded-xl bg-[var(--color-brand)] px-5 text-xs font-bold text-white disabled:opacity-60">
                            {{ customForm.processing ? 'Membuat...' : '+ Tambah Skema Deposito Keluarga' }}
                        </button>
                    </div>
                </form>

                <div class="mt-5">
                    <p v-if="customProducts.length === 0" class="rounded-xl border border-dashed border-[var(--color-line)] p-4 text-center text-sm text-[var(--color-ink-muted)]">
                        Belum ada skema deposito khusus keluarga. Anak tetap dapat memakai produk bawaan platform.
                    </p>
                    <ul v-else class="space-y-3">
                        <li v-for="p in customProducts" :key="p.id" class="rounded-2xl border border-[var(--color-line)] bg-[var(--color-paper)] p-4">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span class="text-xs font-bold text-[var(--color-brand)] tabular-nums">Durasi {{ p.tenor_days }} hari</span>
                                <label class="flex items-center gap-1.5 text-xs font-semibold">
                                    <input v-model="editState[p.id].is_active" type="checkbox" class="h-4 w-4 accent-[var(--color-brand)]" />
                                    Aktif
                                </label>
                            </div>
                            <div class="mt-2 grid gap-2 sm:grid-cols-4">
                                <input v-model="editState[p.id].name" type="text" class="min-h-[38px] rounded-lg border border-[var(--color-line)] bg-white px-2.5 text-xs sm:col-span-2" />
                                <input v-model="editState[p.id].rate_percent" type="number" step="0.1" min="0" max="50" class="min-h-[38px] rounded-lg border border-[var(--color-line)] bg-white px-2.5 text-xs tabular-nums" />
                                <input v-model="editState[p.id].min_amount" type="number" min="1" class="min-h-[38px] rounded-lg border border-[var(--color-line)] bg-white px-2.5 text-xs tabular-nums" />
                            </div>
                            <div class="mt-2 flex flex-wrap items-center justify-between gap-2">
                                <span class="text-[11px] text-[var(--color-ink-muted)]">Ubah nama / bunga (% p.a.) / minimal setor</span>
                                <button type="button" class="fq-btn min-h-[34px] rounded-lg bg-[var(--color-parent)] px-3 text-xs font-bold text-white" @click="saveCustom(p.id)">
                                    Simpan Perubahan
                                </button>
                            </div>
                        </li>
                    </ul>
                </div>
            </section>
        </div>
    </ParentLayout>
</template>
