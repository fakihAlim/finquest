<script setup>
const tabs = [
    { label: 'Ringkasan', routeName: 'play.finbank.overview' },
    { label: 'Dompet', routeName: 'play.finbank.wallet' },
    { label: 'Tabungan', routeName: 'play.finbank.savings' },
    { label: 'Deposito', routeName: 'play.finbank.deposits' },
    { label: 'Transaksi', routeName: 'play.finbank.transactions' },
    { label: 'Laporan', routeName: 'play.finbank.report' },
];
</script>

<template>
    <nav aria-label="Menu FinBank" class="mb-6 flex flex-wrap gap-2 border-b border-[var(--color-line)] pb-4">
        <Link
            v-for="tab in tabs"
            :key="tab.routeName"
            :href="route(tab.routeName)"
            class="inline-flex min-h-[40px] items-center rounded-lg px-3.5 text-sm font-semibold transition-colors"
            :class="
                route().current(tab.routeName)
                    ? 'bg-[var(--color-brand)] text-white'
                    : 'border border-[var(--color-line)] bg-[var(--color-surface)] text-[var(--color-ink)] hover:bg-[var(--color-surface-muted)]'
            "
        >
            {{ tab.label }}
        </Link>
    </nav>
</template>
