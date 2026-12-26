<script setup>
import { ref, onMounted, onUnmounted } from 'vue';
import { Chart, BarController, BarElement, CategoryScale, LinearScale, Tooltip, Legend } from 'chart.js';
import ParentLayout from '@/Layouts/ParentLayout.vue';

Chart.register(BarController, BarElement, CategoryScale, LinearScale, Tooltip, Legend);

const props = defineProps({
    family: { type: Object, required: true },
    totals: { type: Object, required: true },
    players: { type: Array, required: true },
});

const chartCanvas = ref(null);
let chartInstance = null;

onMounted(() => {
    if (!chartCanvas.value || props.players.length === 0) return;

    chartInstance = new Chart(chartCanvas.value, {
        type: 'bar',
        data: {
            labels: props.players.map((p) => p.display_name),
            datasets: [
                { label: 'Dompet (VRp)', data: props.players.map((p) => p.wallet), backgroundColor: '#0f5c5c', borderRadius: 4 },
                { label: 'Tabungan (VRp)', data: props.players.map((p) => p.savings), backgroundColor: '#1e3a5f', borderRadius: 4 },
                { label: 'Deposito Aktif (VRp)', data: props.players.map((p) => p.deposits), backgroundColor: '#9a5b06', borderRadius: 4 },
            ],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: { x: { stacked: true }, y: { stacked: true, beginAtZero: true } },
            plugins: { legend: { position: 'bottom' } },
        },
    });
});

onUnmounted(() => chartInstance?.destroy());
</script>

<template>
    <Head title="Laporan Keluarga" />
    <ParentLayout>
        <div class="border-b border-[var(--color-line)] pb-5">
            <h1 class="text-2xl font-extrabold tracking-tight text-[var(--color-ink)]">Laporan Perkembangan {{ family.name }}</h1>
            <p class="mt-1 text-sm text-[var(--color-ink-muted)]">Ringkasan aset virtual (VRp), pembelajaran, misi, dan pencapaian seluruh anak.</p>
        </div>

        <section class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <div class="rounded-2xl border border-[var(--color-line)] bg-[var(--color-surface)] p-5">
                <p class="text-xs font-semibold text-[var(--color-ink-muted)]">Total Aset Keluarga</p>
                <p class="mt-1 text-2xl font-extrabold text-[var(--color-ink)] tabular-nums">{{ totals.assets }}</p>
            </div>
            <div class="rounded-2xl border border-[var(--color-line)] bg-[var(--color-surface)] p-5">
                <p class="text-xs font-semibold text-[var(--color-brand)]">Total Dompet</p>
                <p class="mt-1 text-2xl font-extrabold tabular-nums">{{ totals.wallet }}</p>
            </div>
            <div class="rounded-2xl border border-[var(--color-line)] bg-[var(--color-surface)] p-5">
                <p class="text-xs font-semibold text-[var(--color-parent)]">Total Tabungan</p>
                <p class="mt-1 text-2xl font-extrabold tabular-nums">{{ totals.savings }}</p>
            </div>
            <div class="rounded-2xl border border-[var(--color-line)] bg-[var(--color-surface)] p-5">
                <p class="text-xs font-semibold text-[var(--color-accent)]">Total Deposito Aktif</p>
                <p class="mt-1 text-2xl font-extrabold tabular-nums">{{ totals.deposits }}</p>
            </div>
        </section>

        <section v-if="players.length > 0" class="mt-8 rounded-2xl border border-[var(--color-line)] bg-[var(--color-surface)] p-6">
            <h2 class="text-base font-bold text-[var(--color-ink)]">Perbandingan Komposisi Aset Anak</h2>
            <div class="relative mt-4 h-72">
                <canvas ref="chartCanvas" aria-label="Grafik komposisi aset anak"></canvas>
            </div>
        </section>

        <section class="mt-8 rounded-2xl border border-[var(--color-line)] bg-[var(--color-surface)] p-6">
            <h2 class="text-base font-bold text-[var(--color-ink)]">Rincian per Anak</h2>
            <p v-if="players.length === 0" class="mt-3 text-sm text-[var(--color-ink-muted)]">Belum ada akun anak terdaftar.</p>
            <div v-else class="mt-4 overflow-x-auto">
                <table class="min-w-full divide-y divide-[var(--color-line)] text-left text-sm">
                    <thead>
                        <tr class="text-xs font-semibold text-[var(--color-ink-muted)]">
                            <th class="py-2 pr-4">Anak</th>
                            <th class="py-2 pr-4">Total Aset</th>
                            <th class="py-2 pr-4">Uang Saku</th>
                            <th class="py-2 pr-4">Bunga</th>
                            <th class="py-2 pr-4">Materi</th>
                            <th class="py-2 pr-4">Misi</th>
                            <th class="py-2 pr-4">Badge</th>
                            <th class="py-2">Level / XP</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[var(--color-line)]">
                        <tr v-for="p in players" :key="p.id">
                            <td class="py-3 pr-4 font-bold">
                                <Link :href="route('parent.players.show', p.id)" class="text-[var(--color-brand)] hover:underline">
                                    {{ p.display_name }}
                                </Link>
                            </td>
                            <td class="whitespace-nowrap py-3 pr-4 font-bold tabular-nums">{{ p.total_assets_label }}</td>
                            <td class="whitespace-nowrap py-3 pr-4 tabular-nums">{{ p.allowance_label }}</td>
                            <td class="whitespace-nowrap py-3 pr-4 text-[var(--color-brand)] tabular-nums">{{ p.interest_label }}</td>
                            <td class="whitespace-nowrap py-3 pr-4 tabular-nums">{{ p.lessons_label }}</td>
                            <td class="py-3 pr-4 tabular-nums">{{ p.quests_done }}</td>
                            <td class="py-3 pr-4 tabular-nums">{{ p.badges_count }}</td>
                            <td class="whitespace-nowrap py-3 tabular-nums">Lv {{ p.current_level }} ({{ p.total_xp }} XP)</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>
    </ParentLayout>
</template>
