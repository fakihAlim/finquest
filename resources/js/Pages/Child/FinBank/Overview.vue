<script setup>
import ChildLayout from '@/Layouts/ChildLayout.vue';
import FinBankTabs from '@/Components/FinBankTabs.vue';
import LandmarkHeader from '@/Components/LandmarkHeader.vue';

defineProps({
    player: { type: Object, required: true },
    summary: { type: Object, required: true },
});
</script>

<template>
    <Head title="FinBank" />
    <ChildLayout>
        <FinBankTabs />

        <LandmarkHeader
            :title="`Total Aset: ${summary.total_assets_label}`"
            subtitle="Seluruh saldo VRp dan bunga adalah simulasi edukasi dan tidak memiliki nilai tukar uang nyata."
            eyebrow="FinBank Virtual"
            image="/images/landmarks/finbank.jpg"
            accent="#1E3A5F"
            soft-bg="#e6eef7"
        >
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <Link :href="route('play.finbank.wallet')" class="fq-card fq-pop rounded-2xl border border-[var(--color-line)] bg-[var(--color-paper)] p-5 hover:border-[var(--color-brand)]" style="--d: 50ms">
                    <p class="text-xs font-semibold text-[var(--color-ink-muted)]">Dompet Utama</p>
                    <p class="mt-1 text-xl font-extrabold text-[var(--color-ink)] tabular-nums">{{ summary.wallet_balance_label }}</p>
                    <p class="mt-1 text-xs font-semibold text-[var(--color-brand)]">Siap digunakan →</p>
                </Link>

                <Link :href="route('play.finbank.savings')" class="fq-card fq-pop rounded-2xl border border-[#b7d9d9] bg-[var(--color-brand-soft)] p-5 hover:border-[var(--color-brand)]" style="--d: 100ms">
                    <p class="text-xs font-semibold text-[var(--color-brand)]">Tabungan Pintar</p>
                    <p class="mt-1 text-xl font-extrabold text-[var(--color-ink)] tabular-nums">{{ summary.savings_balance_label }}</p>
                    <p class="mt-1 text-xs font-semibold text-[var(--color-brand)]">Bunga {{ summary.savings_rate_percent }}% / tahun →</p>
                </Link>

                <Link :href="route('play.finbank.deposits')" class="fq-card fq-pop rounded-2xl border border-[#c3d5ea] bg-[var(--color-parent-soft)] p-5 hover:border-[var(--color-parent)]" style="--d: 150ms">
                    <p class="text-xs font-semibold text-[var(--color-parent)]">Deposito Aktif ({{ summary.active_deposits_count }})</p>
                    <p class="mt-1 text-xl font-extrabold text-[var(--color-ink)] tabular-nums">{{ summary.active_deposits_label }}</p>
                    <p class="mt-1 text-xs font-semibold text-[var(--color-parent)]">Terkunci sampai jatuh tempo →</p>
                </Link>

                <Link :href="route('play.finbank.report')" class="fq-card fq-pop rounded-2xl border border-[#e6cb97] bg-[var(--color-accent-soft)] p-5 hover:border-[var(--color-accent)]" style="--d: 200ms">
                    <p class="text-xs font-semibold text-[var(--color-accent)]">Total Bunga Diperoleh</p>
                    <p class="mt-1 text-xl font-extrabold text-[var(--color-ink)] tabular-nums">{{ summary.total_interest_label }}</p>
                    <p class="mt-1 text-xs font-semibold text-[var(--color-accent)]">Lihat grafik laporan →</p>
                </Link>
            </div>
        </LandmarkHeader>
    </ChildLayout>
</template>
