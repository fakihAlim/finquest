<script setup>
import ChildLayout from '@/Layouts/ChildLayout.vue';
import FinBankTabs from '@/Components/FinBankTabs.vue';

defineProps({
    transactions: { type: Object, required: true },
});

const typeLabel = (type) => {
    const map = {
        allowance_manual: 'Uang saku manual',
        allowance_scheduled: 'Uang saku terjadwal',
        savings_deposit: 'Setor tabungan',
        savings_withdrawal: 'Tarik tabungan',
        savings_interest: 'Bunga tabungan',
        deposit_open: 'Pembukaan deposito',
        deposit_maturity: 'Pencairan deposito',
        reversal: 'Koreksi (reversal)',
    };
    return map[type] || type;
};
</script>

<template>
    <Head title="Riwayat Transaksi FinBank" />
    <ChildLayout>
        <FinBankTabs />

        <section class="rounded-2xl border border-[var(--color-line)] bg-[var(--color-surface)] p-6">
            <h1 class="text-2xl font-extrabold tracking-tight text-[var(--color-ink)]">Seluruh Transaksi FinBank</h1>
            <p class="mt-1 text-xs text-[var(--color-ink-muted)]">
                Semua transaksi tercatat permanen pada ledger dan tidak dapat dihapus.
            </p>

            <div v-if="transactions.data.length === 0" class="mt-5 rounded-xl border border-dashed border-[var(--color-line)] bg-[var(--color-paper)] p-6 text-center text-sm text-[var(--color-ink-muted)]">
                Belum ada transaksi FinBank tercatat.
            </div>

            <template v-else>
                <div class="mt-4 overflow-x-auto">
                    <table class="min-w-full divide-y divide-[var(--color-line)] text-left text-sm">
                        <thead>
                            <tr class="text-xs font-semibold text-[var(--color-ink-muted)]">
                                <th class="py-2 pr-4">Waktu</th>
                                <th class="py-2 pr-4">Jenis</th>
                                <th class="py-2 pr-4">Keterangan</th>
                                <th class="py-2 pr-4">Nominal</th>
                                <th class="py-2">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[var(--color-line)]">
                            <tr v-for="tx in transactions.data" :key="tx.id">
                                <td class="whitespace-nowrap py-3 pr-4 text-xs text-[var(--color-ink-muted)] tabular-nums">{{ tx.occurred_at_label }}</td>
                                <td class="whitespace-nowrap py-3 pr-4 text-xs font-semibold text-[var(--color-ink)]">{{ typeLabel(tx.transaction_type) }}</td>
                                <td class="py-3 pr-4">
                                    <p>{{ tx.description }}</p>
                                    <p class="text-[11px] text-[var(--color-ink-muted)] tabular-nums">{{ tx.transaction_number }}</p>
                                </td>
                                <td class="whitespace-nowrap py-3 pr-4 font-bold tabular-nums">{{ tx.amount_label }}</td>
                                <td class="py-3">
                                    <span
                                        class="rounded-md px-2 py-0.5 text-xs font-semibold"
                                        :class="
                                            tx.status === 'posted'
                                                ? 'bg-[var(--color-brand-soft)] text-[var(--color-brand)]'
                                                : 'bg-[var(--color-danger-soft)] text-[var(--color-danger)]'
                                        "
                                    >
                                        {{ tx.status === 'posted' ? 'Tercatat' : 'Dibalik' }}
                                    </span>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <nav v-if="transactions.links?.length > 3" aria-label="Paginasi transaksi" class="mt-5 flex flex-wrap gap-1.5">
                    <template v-for="(link, idx) in transactions.links" :key="idx">
                        <Link
                            v-if="link.url"
                            :href="link.url"
                            class="inline-flex min-h-[38px] items-center rounded-lg border px-3 text-xs font-semibold"
                            :class="
                                link.active
                                    ? 'border-[var(--color-brand)] bg-[var(--color-brand)] text-white'
                                    : 'border-[var(--color-line)] bg-[var(--color-surface)] text-[var(--color-ink)] hover:bg-[var(--color-surface-muted)]'
                            "
                            v-html="link.label"
                        />
                    </template>
                </nav>
            </template>
        </section>
    </ChildLayout>
</template>
