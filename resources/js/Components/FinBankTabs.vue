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
    <nav aria-label="Menu FinBank" class="mb-5 flex flex-wrap gap-2 rounded-2xl border border-white/85 bg-white/80 p-2 shadow-sm backdrop-blur-md">
        <Link
            v-for="tab in tabs"
            :key="tab.routeName"
            :href="route(tab.routeName)"
            class="fq-btn inline-flex min-h-[38px] items-center rounded-xl px-3.5 text-sm font-bold transition-all"
            :class="
                route().current(tab.routeName)
                    ? 'bg-[#1E3A5F] text-white shadow-sm'
                    : 'text-[var(--color-ink-muted)] hover:bg-white hover:text-[var(--color-ink)]'
            "
        >
            {{ tab.label }}
        </Link>
    </nav>
</template>
