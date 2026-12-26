<script setup>
import { ref, onMounted, onUnmounted, computed } from 'vue';
import {
    Chart,
    DoughnutController,
    ArcElement,
    BarController,
    BarElement,
    CategoryScale,
    LinearScale,
    Tooltip,
    Legend,
} from 'chart.js';
import ChildLayout from '@/Layouts/ChildLayout.vue';
import FinBankTabs from '@/Components/FinBankTabs.vue';

Chart.register(
    DoughnutController,
    ArcElement,
    BarController,
    BarElement,
    CategoryScale,
    LinearScale,
    Tooltip,
    Legend,
);

const props = defineProps({
    allocation: { type: Object, required: true },
    income: { type: Object, required: true },
    monthlySeries: { type: Array, required: true },
});

const allocationCanvas = ref(null);
const monthlyCanvas = ref(null);
let allocationChart = null;
let monthlyChart = null;

const hasAssets = computed(
    () => props.allocation.wallet + props.allocation.savings + props.allocation.deposits > 0,
);

onMounted(() => {
    if (allocationCanvas.value && hasAssets.value) {
        allocationChart = new Chart(allocationCanvas.value, {
            type: 'doughnut',
            data: {
                labels: ['Dompet', 'Tabungan Pintar', 'Deposito Aktif'],
                datasets: [
                    {
                        data: [
                            props.allocation.wallet,
                            props.allocation.savings,
                            props.allocation.deposits,
                        ],
                        backgroundColor: ['#0f5c5c', '#1e3a5f', '#9a5b06'],
                        borderWidth: 2,
                        borderColor: '#ffffff',
                    },
                ],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'bottom' },
                },
            },
        });
    }

    if (monthlyCanvas.value) {
        monthlyChart = new Chart(monthlyCanvas.value, {
            type: 'bar',
            data: {
                labels: props.monthlySeries.map((m) => m.label),
                datasets: [
                    {
                        label: 'Uang Saku (VRp)',
                        data: props.monthlySeries.map((m) => m.allowance),
                        backgroundColor: '#0f5c5c',
                        borderRadius: 6,
                    },
                    {
                        label: 'Bunga Tabungan & Deposito (VRp)',
                        data: props.monthlySeries.map((m) => m.interest),
                        backgroundColor: '#9a5b06',
                        borderRadius: 6,
                    },
                ],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: { beginAtZero: true },
                },
                plugins: {
                    legend: { position: 'bottom' },
                },
            },
        });
    }
});

onUnmounted(() => {
    allocationChart?.destroy();
    monthlyChart?.destroy();
});
</script>

<template>
    <Head title="Laporan Keuangan Virtual" />
    <ChildLayout>
        <FinBankTabs />

        <section class="rounded-2xl border border-[var(--color-line)] bg-[var(--color-surface)] p-6 sm:p-8">
            <h1 class="text-2xl font-extrabold tracking-tight text-[var(--color-ink)]">Laporan Keuangan Virtual</h1>
            <p class="mt-1 text-sm text-[var(--color-ink-muted)]">
                Ringkasan pembagian aset dan bunga yang kamu peroleh selama simulasi (VRp).
            </p>

            <div class="mt-6 grid gap-4 sm:grid-cols-3">
                <div class="rounded-xl bg-[var(--color-brand-soft)] p-4">
                    <p class="text-xs font-semibold text-[var(--color-brand)]">Total Aset Virtual</p>
                    <p class="mt-1 text-xl font-extrabold tabular-nums">{{ allocation.total_label }}</p>
                </div>
                <div class="rounded-xl bg-[var(--color-parent-soft)] p-4">
                    <p class="text-xs font-semibold text-[var(--color-parent)]">Total Uang Saku Diterima</p>
                    <p class="mt-1 text-xl font-extrabold tabular-nums">{{ income.total_allowance_label }}</p>
                </div>
                <div class="rounded-xl bg-[var(--color-accent-soft)] p-4">
                    <p class="text-xs font-semibold text-[var(--color-accent)]">Total Bunga Diperoleh</p>
                    <p class="mt-1 text-xl font-extrabold tabular-nums">{{ income.total_interest_label }}</p>
                    <p class="mt-0.5 text-[11px] text-[var(--color-ink-muted)] tabular-nums">
                        Tabungan: {{ income.savings_interest_label }} · Deposito: {{ income.deposit_interest_label }}
                    </p>
                </div>
            </div>
        </section>

        <div class="mt-6 grid gap-6 lg:grid-cols-12">
            <section class="rounded-2xl border border-[var(--color-line)] bg-[var(--color-surface)] p-6 lg:col-span-5">
                <h2 class="text-base font-bold text-[var(--color-ink)]">Komposisi Aset VRp</h2>
                <div v-if="!hasAssets" class="mt-6 rounded-xl border border-dashed border-[var(--color-line)] bg-[var(--color-paper)] p-6 text-center text-sm text-[var(--color-ink-muted)]">
                    Belum ada saldo untuk digambarkan.
                </div>
                <div v-else class="relative mt-4 h-64">
                    <canvas ref="allocationCanvas" aria-label="Grafik komposisi aset VRp"></canvas>
                </div>
            </section>

            <section class="rounded-2xl border border-[var(--color-line)] bg-[var(--color-surface)] p-6 lg:col-span-7">
                <h2 class="text-base font-bold text-[var(--color-ink)]">Pemasukan 6 Bulan Terakhir</h2>
                <div class="relative mt-4 h-64">
                    <canvas ref="monthlyCanvas" aria-label="Grafik pemasukan uang saku dan bunga"></canvas>
                </div>
            </section>
        </div>
    </ChildLayout>
</template>
