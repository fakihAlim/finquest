<script setup>
import { reactive } from 'vue';
import { router } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';

const props = defineProps({
    products: { type: Array, required: true },
    xpRules: { type: Array, required: true },
    levels: { type: Array, required: true },
});

const productState = reactive(
    Object.fromEntries(
        props.products.map((p) => [
            p.id,
            { rate_percent: p.annual_interest_rate_percent, min_amount: p.min_amount, is_active: p.is_active },
        ]),
    ),
);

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
            <p class="mt-1 text-sm text-[var(--color-ink-muted)]">Perubahan suku bunga produk tercatat di `interest_rate_rules` dan tidak mengubah kontrak deposito yang sudah berjalan.</p>
        </div>

        <section class="mt-6 rounded-2xl border border-[var(--color-line)] bg-[var(--color-surface)] p-6">
            <h2 class="text-lg font-bold">Produk Keuangan Virtual</h2>
            <div class="mt-4 overflow-x-auto">
                <table class="min-w-full divide-y divide-[var(--color-line)] text-left text-sm">
                    <thead>
                        <tr class="text-xs font-semibold text-[var(--color-ink-muted)]">
                            <th class="py-2 pr-4">Produk</th>
                            <th class="py-2 pr-4">Bunga (% p.a.)</th>
                            <th class="py-2 pr-4">Minimal (VRp)</th>
                            <th class="py-2 pr-4">Aktif</th>
                            <th class="py-2">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[var(--color-line)]">
                        <tr v-for="p in products" :key="p.id">
                            <td class="py-3 pr-4 font-bold">{{ p.name }} <span class="text-xs font-normal text-[var(--color-ink-muted)]">({{ p.code }})</span></td>
                            <td class="py-3 pr-4">
                                <input v-model="productState[p.id].rate_percent" type="number" step="0.1" min="0" max="50" class="w-24 min-h-[38px] rounded-lg border border-[var(--color-line)] px-2 text-sm tabular-nums" />
                            </td>
                            <td class="py-3 pr-4">
                                <input v-model="productState[p.id].min_amount" type="number" min="1" class="w-28 min-h-[38px] rounded-lg border border-[var(--color-line)] px-2 text-sm tabular-nums" />
                            </td>
                            <td class="py-3 pr-4">
                                <input v-model="productState[p.id].is_active" type="checkbox" class="h-4 w-4 accent-[var(--color-brand)]" />
                            </td>
                            <td class="py-3">
                                <button type="button" class="min-h-[38px] rounded-lg bg-[var(--color-parent)] px-3 text-xs font-bold text-white" @click="saveProduct(p.id)">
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
