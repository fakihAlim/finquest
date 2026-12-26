<script setup>
import ChildLayout from '@/Layouts/ChildLayout.vue';
import FinBankTabs from '@/Components/FinBankTabs.vue';

defineProps({
    player: { type: Object, required: true },
    summary: { type: Object, required: true },
});
</script>

<template>
    <Head title="FinBank" />
    <ChildLayout>
        <FinBankTabs />

        <div class="rounded-2xl border border-[var(--color-line)] bg-[var(--color-surface)] p-6 sm:p-8">
            <p class="text-xs font-bold uppercase tracking-wider text-[var(--color-brand)]">FinBank Virtual</p>
            <h1 class="mt-1 text-2xl font-extrabold tracking-tight text-[var(--color-ink)] sm:text-3xl">
                Total Aset Virtual: <span class="tabular-nums">{{ summary.total_assets_label }}</span>
            </h1>
            <p class="mt-2 text-xs text-[var(--color-ink-muted)]">
                Seluruh saldo VRp dan bunga adalah simulasi edukasi. Tidak memiliki nilai tukar dan tidak dapat ditarik menjadi uang nyata.
            </p>

            <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <Link :href="route('play.finbank.wallet')" class="rounded-xl border border-[var(--color-line)] bg-[var(--color-paper)] p-5 hover:border-[var(--color-brand)]">
                    <p class="text-xs font-semibold text-[var(--color-ink-muted)]">Dompet Utama</p>
                    <p class="mt-1 text-xl font-extrabold text-[var(--color-ink)] tabular-nums">{{ summary.wallet_balance_label }}</p>
                    <p class="mt-1 text-xs font-semibold text-[var(--color-brand)]">Siap digunakan</p>
                </Link>

                <Link :href="route('play.finbank.savings')" class="rounded-xl border border-[var(--color-line)] bg-[var(--color-brand-soft)] p-5 hover:border-[var(--color-brand)]">
                    <p class="text-xs font-semibold text-[var(--color-brand)]">Tabungan Pintar</p>
                    <p class="mt-1 text-xl font-extrabold text-[var(--color-ink)] tabular-nums">{{ summary.savings_balance_label }}</p>
                    <p class="mt-1 text-xs font-semibold text-[var(--color-brand)]">Bunga {{ summary.savings_rate_percent }}% / tahun</p>
                </Link>

                <Link :href="route('play.finbank.deposits')" class="rounded-xl border border-[var(--color-line)] bg-[var(--color-parent-soft)] p-5 hover:border-[var(--color-parent)]">
                    <p class="text-xs font-semibold text-[var(--color-parent)]">Deposito Aktif ({{ summary.active_deposits_count }})</p>
                    <p class="mt-1 text-xl font-extrabold text-[var(--color-ink)] tabular-nums">{{ summary.active_deposits_label }}</p>
                    <p class="mt-1 text-xs font-semibold text-[var(--color-parent)]">Terkunci sampai jatuh tempo</p>
                </Link>

                <Link :href="route('play.finbank.report')" class="rounded-xl border border-[var(--color-line)] bg-[var(--color-accent-soft)] p-5 hover:border-[var(--color-accent)]">
                    <p class="text-xs font-semibold text-[var(--color-accent)]">Total Bunga Diperoleh</p>
                    <p class="mt-1 text-xl font-extrabold text-[var(--color-ink)] tabular-nums">{{ summary.total_interest_label }}</p>
                    <p class="mt-1 text-xs font-semibold text-[var(--color-accent)]">Lihat grafik laporan</p>
                </Link>
            </div>
        </div>
    </ChildLayout>
</template>
