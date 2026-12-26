<script setup>
import { reactive, watch } from 'vue';
import { router, useForm } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';

const props = defineProps({
    products: { type: Array, required: true },
    xpRules: { type: Array, required: true },
    levels: { type: Array, required: true },
});

const productState = reactive({});
const syncProductState = (list) => {
    list.forEach((p) => {
        productState[p.id] = {
            rate_percent: p.annual_interest_rate_percent,
            min_amount: p.min_amount,
            max_amount: p.max_amount ?? '',
            is_active: p.is_active,
        };
    });
};
syncProductState(props.products);
watch(() => props.products, syncProductState, { deep: true });

const createForm = useForm({
    name: '',
    tenor_days: 90,
    rate_percent: 7,
    min_amount: 50000,
    max_amount: '',
});

const createProduct = () => {
    createForm.post(route('admin.economy.products.store'), {
        preserveScroll: true,
        onSuccess: () => createForm.reset('name', 'max_amount'),
    });
};

const ruleState = reactive(
    Object.fromEntries(props.xpRules.map((r) => [r.id, { xp_amount: r.xp_amount, is_active: r.is_active }])),
);

const levelState = reactive(
    Object.fromEntries(props.levels.map((l) => [l.id, { min_xp: l.min_xp, title: l.title }])),
);

const saveProduct = (id) => router.patch(route('admin.economy.products.update', id), productState[id], { preserveScroll: true });
const saveRule = (id) => router.patch(route('admin.economy.xp-rules.update', id), ruleState[id], { preserveScroll: true });
const saveLevel = (id) => router.patch(route('admin.economy.levels.update', id), levelState[id], { preserveScroll: true });
</script>

<template>
    <Head title="Admin: Konfigurasi Ekonomi & XP" />
    <AdminLayout>
        <div class="border-b border-[var(--color-line)] pb-5">
            <h1 class="text-2xl font-extrabold tracking-tight">Konfigurasi Ekonomi, Suku Bunga & XP</h1>
            <p class="mt-1 text-sm text-[var(--color-ink-muted)]">
                Perubahan bunga <strong>Tabungan Pintar</strong> otomatis menutup bunga periode lama dan berlaku ke semua rekening tabungan aktif. Kontrak <strong>Deposito</strong> yang sudah berjalan tetap terkunci pada tarif saat dibuka.
            </p>
        </div>

        <section class="mt-6 rounded-2xl border border-[var(--color-line)] bg-[var(--color-surface)] p-6">
            <h2 class="text-lg font-bold">Tambah Skema Deposito Baru (Global)</h2>
            <p class="mt-1 text-xs text-[var(--color-ink-muted)]">Skema baru akan muncul di FinBank seluruh keluarga (kecuali keluarga menimpa tenor tersebut dengan skema khusus keluarganya).</p>

            <form class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-6" @submit.prevent="createProduct" novalidate>
                <div class="lg:col-span-2">
                    <label for="adm_name" class="block text-xs font-semibold">Nama Skema</label>
                    <input id="adm_name" v-model="createForm.name" type="text" placeholder="Deposito 90 Hari" required class="mt-1 min-h-[40px] w-full rounded-xl border border-[var(--color-line)] px-3 text-sm" />
                    <p v-if="createForm.errors.name" role="alert" class="mt-1 text-xs text-[var(--color-danger)]">{{ createForm.errors.name }}</p>
                </div>
                <div>
                    <label for="adm_tenor" class="block text-xs font-semibold">Durasi (hari)</label>
                    <input id="adm_tenor" v-model="createForm.tenor_days" type="number" min="1" max="365" required class="mt-1 min-h-[40px] w-full rounded-xl border border-[var(--color-line)] px-3 text-sm tabular-nums" />
                    <p v-if="createForm.errors.tenor_days" role="alert" class="mt-1 text-xs text-[var(--color-danger)]">{{ createForm.errors.tenor_days }}</p>
                </div>
                <div>
                    <label for="adm_rate" class="block text-xs font-semibold">Bunga (% p.a.)</label>
                    <input id="adm_rate" v-model="createForm.rate_percent" type="number" step="0.1" min="0" max="50" required class="mt-1 min-h-[40px] w-full rounded-xl border border-[var(--color-line)] px-3 text-sm tabular-nums" />
                    <p v-if="createForm.errors.rate_percent" role="alert" class="mt-1 text-xs text-[var(--color-danger)]">{{ createForm.errors.rate_percent }}</p>
                </div>
                <div>
                    <label for="adm_min" class="block text-xs font-semibold">Min. VRp</label>
                    <input id="adm_min" v-model="createForm.min_amount" type="number" min="1" required class="mt-1 min-h-[40px] w-full rounded-xl border border-[var(--color-line)] px-3 text-sm tabular-nums" />
                    <p v-if="createForm.errors.min_amount" role="alert" class="mt-1 text-xs text-[var(--color-danger)]">{{ createForm.errors.min_amount }}</p>
                </div>
                <div>
                    <label for="adm_max" class="block text-xs font-semibold">Maks. (opsional)</label>
                    <input id="adm_max" v-model="createForm.max_amount" type="number" min="1" placeholder="Tanpa batas" class="mt-1 min-h-[40px] w-full rounded-xl border border-[var(--color-line)] px-3 text-sm tabular-nums" />
                    <p v-if="createForm.errors.max_amount" role="alert" class="mt-1 text-xs text-[var(--color-danger)]">{{ createForm.errors.max_amount }}</p>
                </div>
                <div class="sm:col-span-2 lg:col-span-6">
                    <button type="submit" :disabled="createForm.processing" class="fq-btn inline-flex min-h-[42px] items-center rounded-xl bg-[var(--color-brand)] px-5 text-xs font-bold text-white disabled:opacity-60">
                        {{ createForm.processing ? 'Menyimpan...' : '+ Tambah Skema Deposito Global' }}
                    </button>
                </div>
            </form>
        </section>

        <section class="mt-6 rounded-2xl border border-[var(--color-line)] bg-[var(--color-surface)] p-6">
            <h2 class="text-lg font-bold">Produk Keuangan Virtual Global</h2>
            <div class="mt-4 overflow-x-auto">
                <table class="min-w-full divide-y divide-[var(--color-line)] text-left text-sm">
                    <thead>
                        <tr class="text-xs font-semibold text-[var(--color-ink-muted)]">
                            <th class="py-2 pr-4">Produk</th>
                            <th class="py-2 pr-4">Durasi</th>
                            <th class="py-2 pr-4">Bunga (% p.a.)</th>
                            <th class="py-2 pr-4">Min (VRp)</th>
                            <th class="py-2 pr-4">Maks (VRp)</th>
                            <th class="py-2 pr-4">Aktif</th>
                            <th class="py-2">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[var(--color-line)]">
                        <tr v-for="p in products" :key="p.id">
                            <td class="py-3 pr-4 font-bold">
                                {{ p.name }}
                                <span class="block text-xs font-normal text-[var(--color-ink-muted)]">{{ p.code }}</span>
                            </td>
                            <td class="py-3 pr-4 text-xs font-semibold tabular-nums">
                                {{ p.tenor_days ? `${p.tenor_days} hari` : 'Fleksibel' }}
                            </td>
                            <td class="py-3 pr-4">
                                <input v-model="productState[p.id].rate_percent" type="number" step="0.1" min="0" max="50" class="w-24 min-h-[38px] rounded-lg border border-[var(--color-line)] px-2 text-sm tabular-nums" />
                            </td>
                            <td class="py-3 pr-4">
                                <input v-model="productState[p.id].min_amount" type="number" min="1" class="w-28 min-h-[38px] rounded-lg border border-[var(--color-line)] px-2 text-sm tabular-nums" />
                            </td>
                            <td class="py-3 pr-4">
                                <input v-model="productState[p.id].max_amount" type="number" min="1" placeholder="-" class="w-28 min-h-[38px] rounded-lg border border-[var(--color-line)] px-2 text-sm tabular-nums" />
                            </td>
                            <td class="py-3 pr-4">
                                <input v-model="productState[p.id].is_active" type="checkbox" class="h-4 w-4 accent-[var(--color-brand)]" />
                            </td>
                            <td class="py-3">
                                <button type="button" class="fq-btn min-h-[38px] rounded-lg bg-[var(--color-parent)] px-3 text-xs font-bold text-white" @click="saveProduct(p.id)">
                                    Simpan
                                </button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>

        <div class="mt-8 grid gap-6 lg:grid-cols-2">
            <section class="rounded-2xl border border-[var(--color-line)] bg-[var(--color-surface)] p-6">
                <h2 class="text-lg font-bold">Aturan XP</h2>
                <ul class="mt-3 divide-y divide-[var(--color-line)] text-sm">
                    <li v-for="r in xpRules" :key="r.id" class="flex flex-wrap items-center justify-between gap-2 py-2.5">
                        <span class="font-medium">{{ r.label }}</span>
                        <div class="flex items-center gap-2">
                            <input v-model="ruleState[r.id].xp_amount" type="number" min="0" class="w-20 min-h-[36px] rounded-lg border border-[var(--color-line)] px-2 text-xs tabular-nums" />
                            <input v-model="ruleState[r.id].is_active" type="checkbox" class="h-4 w-4 accent-[var(--color-brand)]" />
                            <button type="button" class="min-h-[36px] rounded-lg bg-[var(--color-brand)] px-3 text-xs font-bold text-white" @click="saveRule(r.id)">Simpan</button>
                        </div>
                    </li>
                </ul>
            </section>

            <section class="rounded-2xl border border-[var(--color-line)] bg-[var(--color-surface)] p-6">
                <h2 class="text-lg font-bold">Ambang Level</h2>
                <ul class="mt-3 divide-y divide-[var(--color-line)] text-sm">
                    <li v-for="l in levels" :key="l.id" class="flex flex-wrap items-center justify-between gap-2 py-2.5">
                        <span class="font-bold">Lv {{ l.level }}</span>
                        <div class="flex items-center gap-2">
                            <input v-model="levelState[l.id].title" type="text" class="w-36 min-h-[36px] rounded-lg border border-[var(--color-line)] px-2 text-xs" />
                            <input v-model="levelState[l.id].min_xp" type="number" min="0" class="w-24 min-h-[36px] rounded-lg border border-[var(--color-line)] px-2 text-xs tabular-nums" />
                            <button type="button" class="min-h-[36px] rounded-lg bg-[var(--color-parent)] px-3 text-xs font-bold text-white" @click="saveLevel(l.id)">Simpan</button>
                        </div>
                    </li>
                </ul>
            </section>
        </div>
    </AdminLayout>
</template>
