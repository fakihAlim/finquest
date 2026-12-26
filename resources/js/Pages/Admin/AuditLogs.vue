<script setup>
import { ref } from 'vue';
import { router } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';

const props = defineProps({
    logs: { type: Object, required: true },
    filters: { type: Object, default: () => ({ action: '', family_id: '' }) },
});

const actionFilter = ref(props.filters.action ?? '');
const familyFilter = ref(props.filters.family_id ?? '');

const filterLogs = () => {
    router.get(
        route('admin.audit-logs.index'),
        { action: actionFilter.value, family_id: familyFilter.value },
        { preserveState: true, replace: true },
    );
};
</script>

<template>
    <Head title="Admin: Audit Log" />
    <AdminLayout>
        <div class="border-b border-[var(--color-line)] pb-5">
            <h1 class="text-2xl font-extrabold tracking-tight">Audit Logs (Append-Only)</h1>
            <p class="mt-1 text-sm text-[var(--color-ink-muted)]">Catatan permanen seluruh aktivitas keuangan, autentikasi, dan administrasi sistem.</p>
        </div>

        <form class="mt-5 flex flex-wrap gap-2" @submit.prevent="filterLogs">
            <input
                v-model="actionFilter"
                type="text"
                placeholder="Filter aksi (mis. allowance)"
                aria-label="Filter aksi"
                class="min-h-[42px] rounded-xl border border-[var(--color-line)] bg-[var(--color-surface)] px-3.5 text-sm"
            />
            <input
                v-model="familyFilter"
                type="text"
                placeholder="Family ID"
                aria-label="Filter Family ID"
                class="min-h-[42px] w-32 rounded-xl border border-[var(--color-line)] bg-[var(--color-surface)] px-3.5 text-sm tabular-nums"
            />
            <button type="submit" class="inline-flex min-h-[42px] items-center rounded-xl bg-[var(--color-parent)] px-4 text-sm font-bold text-white">
                Terapkan Filter
            </button>
        </form>

        <section class="mt-5 rounded-2xl border border-[var(--color-line)] bg-[var(--color-surface)] p-6">
            <p v-if="logs.data.length === 0" class="text-sm text-[var(--color-ink-muted)]">Tidak ada catatan audit log sesuai filter.</p>
            <div v-else class="overflow-x-auto">
                <table class="min-w-full divide-y divide-[var(--color-line)] text-left text-xs">
                    <thead>
                        <tr class="font-semibold text-[var(--color-ink-muted)]">
                            <th class="py-2 pr-3">Waktu (WIB)</th>
                            <th class="py-2 pr-3">Aksi</th>
                            <th class="py-2 pr-3">Pelaku</th>
                            <th class="py-2 pr-3">Family</th>
                            <th class="py-2 pr-3">Objek</th>
                            <th class="py-2">Metadata</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[var(--color-line)]">
                        <tr v-for="log in logs.data" :key="log.id">
                            <td class="whitespace-nowrap py-2.5 pr-3 text-[var(--color-ink-muted)] tabular-nums">{{ log.created_at_label }}</td>
                            <td class="whitespace-nowrap py-2.5 pr-3 font-bold">{{ log.action }}</td>
                            <td class="py-2.5 pr-3">{{ log.actor_name }}</td>
                            <td class="py-2.5 pr-3 tabular-nums">{{ log.family_id ?? '-' }}</td>
                            <td class="whitespace-nowrap py-2.5 pr-3 text-[var(--color-ink-muted)]">{{ log.subject_type }}#{{ log.subject_id ?? '-' }}</td>
                            <td class="max-w-xs truncate py-2.5 font-mono text-[11px] text-[var(--color-ink-muted)]">{{ log.metadata }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <nav v-if="logs.links?.length > 3" aria-label="Paginasi audit log" class="mt-4 flex flex-wrap gap-1.5">
                <template v-for="(link, idx) in logs.links" :key="idx">
                    <Link
                        v-if="link.url"
                        :href="link.url"
                        class="inline-flex min-h-[36px] items-center rounded-lg border px-2.5 text-xs font-semibold"
                        :class="link.active ? 'border-[var(--color-parent)] bg-[var(--color-parent)] text-white' : 'border-[var(--color-line)] bg-[var(--color-surface)]'"
                        v-html="link.label"
                    />
                </template>
            </nav>
        </section>
    </AdminLayout>
</template>
