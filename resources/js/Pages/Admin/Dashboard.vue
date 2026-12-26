<script setup>
import AdminLayout from '@/Layouts/AdminLayout.vue';

defineProps({
    stats: {
        type: Object,
        required: true,
    },
    recentLogs: {
        type: Array,
        required: true,
    },
});
</script>

<template>
    <Head title="Panel Platform Admin" />
    <AdminLayout>
        <div class="border-b border-[var(--color-line)] pb-5">
            <h1 class="text-2xl font-extrabold tracking-tight text-[var(--color-ink)]">Ringkasan Platform</h1>
            <p class="mt-1 text-sm text-[var(--color-ink-muted)]">
                Fondasi audit dan pemantauan sistem FinQuest Kids. Modul manajemen konten dan ekonomi diaktifkan pada Fase 7.
            </p>
        </div>

        <section class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4" aria-label="Statistik platform">
            <div class="rounded-2xl border border-[var(--color-line)] bg-[var(--color-surface)] p-5">
                <p class="text-xs font-semibold text-[var(--color-ink-muted)]">Total Pengguna</p>
                <p class="mt-2 text-3xl font-extrabold tabular-nums">{{ stats.total_users }}</p>
            </div>
            <div class="rounded-2xl border border-[var(--color-line)] bg-[var(--color-surface)] p-5">
                <p class="text-xs font-semibold text-[var(--color-ink-muted)]">Total Keluarga</p>
                <p class="mt-2 text-3xl font-extrabold tabular-nums">{{ stats.total_families }}</p>
            </div>
            <div class="rounded-2xl border border-[var(--color-line)] bg-[var(--color-surface)] p-5">
                <p class="text-xs font-semibold text-[var(--color-ink-muted)]">Total Pemain</p>
                <p class="mt-2 text-3xl font-extrabold tabular-nums">{{ stats.total_players }}</p>
            </div>
            <div class="rounded-2xl border border-[var(--color-line)] bg-[var(--color-surface)] p-5">
                <p class="text-xs font-semibold text-[var(--color-ink-muted)]">Catatan Audit Log</p>
                <p class="mt-2 text-3xl font-extrabold tabular-nums">{{ stats.total_audit_logs }}</p>
            </div>
        </section>

        <section class="mt-8 rounded-2xl border border-[var(--color-line)] bg-[var(--color-surface)] p-6">
            <h2 class="text-lg font-bold text-[var(--color-ink)]">Audit Log Terbaru</h2>
            <p v-if="recentLogs.length === 0" class="mt-4 text-sm text-[var(--color-ink-muted)]">
                Belum ada catatan audit log.
            </p>
            <div v-else class="mt-4 overflow-x-auto">
                <table class="min-w-full divide-y divide-[var(--color-line)] text-left text-sm">
                    <thead>
                        <tr class="text-xs font-semibold text-[var(--color-ink-muted)]">
                            <th class="py-2 pr-4">Waktu (WIB)</th>
                            <th class="py-2 pr-4">Aksi</th>
                            <th class="py-2 pr-4">Pelaku</th>
                            <th class="py-2">Family ID</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[var(--color-line)]">
                        <tr v-for="log in recentLogs" :key="log.id">
                            <td class="whitespace-nowrap py-3 pr-4 text-xs text-[var(--color-ink-muted)] tabular-nums">
                                {{ log.created_at_label }}
                            </td>
                            <td class="py-3 pr-4 font-semibold text-[var(--color-ink)]">{{ log.action }}</td>
                            <td class="py-3 pr-4 text-[var(--color-ink-muted)]">{{ log.actor_name }}</td>
                            <td class="py-3 text-[var(--color-ink-muted)] tabular-nums">{{ log.family_id ?? '-' }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>
    </AdminLayout>
</template>
