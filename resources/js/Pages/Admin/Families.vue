<script setup>
import { useForm } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';

defineProps({
    families: { type: Object, required: true },
});

const statusForm = useForm({ status: 'active' });

const toggleStatus = (family) => {
    statusForm.status = family.status === 'active' ? 'inactive' : 'active';
    statusForm.patch(route('admin.families.update', family.id), { preserveScroll: true });
};
</script>

<template>
    <Head title="Admin: Keluarga" />
    <AdminLayout>
        <div class="border-b border-[var(--color-line)] pb-5">
            <h1 class="text-2xl font-extrabold tracking-tight">Manajemen Keluarga</h1>
            <p class="mt-1 text-sm text-[var(--color-ink-muted)]">Pantau seluruh Family World dan aktif/nonaktifkan akses keluarga bila diperlukan.</p>
        </div>

        <section class="mt-6 rounded-2xl border border-[var(--color-line)] bg-[var(--color-surface)] p-6">
            <p v-if="families.data.length === 0" class="text-sm text-[var(--color-ink-muted)]">Belum ada keluarga terdaftar.</p>
            <div v-else class="overflow-x-auto">
                <table class="min-w-full divide-y divide-[var(--color-line)] text-left text-sm">
                    <thead>
                        <tr class="text-xs font-semibold text-[var(--color-ink-muted)]">
                            <th class="py-2 pr-4">Family World</th>
                            <th class="py-2 pr-4">Kode</th>
                            <th class="py-2 pr-4">Pembuat</th>
                            <th class="py-2 pr-4">Anak / Anggota</th>
                            <th class="py-2 pr-4">Status</th>
                            <th class="py-2">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[var(--color-line)]">
                        <tr v-for="f in families.data" :key="f.id">
                            <td class="py-3 pr-4 font-bold">{{ f.name }}</td>
                            <td class="py-3 pr-4 text-xs font-bold tabular-nums">{{ f.family_code }}</td>
                            <td class="py-3 pr-4 text-xs text-[var(--color-ink-muted)]">{{ f.creator_name }}</td>
                            <td class="py-3 pr-4 tabular-nums">{{ f.players_count }} / {{ f.members_count }}</td>
                            <td class="py-3 pr-4">
                                <span
                                    class="rounded-md px-2 py-0.5 text-xs font-bold"
                                    :class="f.status === 'active' ? 'bg-[var(--color-brand-soft)] text-[var(--color-brand)]' : 'bg-[var(--color-danger-soft)] text-[var(--color-danger)]'"
                                >
                                    {{ f.status === 'active' ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>
                            <td class="py-3">
                                <button
                                    type="button"
                                    class="inline-flex min-h-[36px] items-center rounded-lg border border-[var(--color-line)] px-3 text-xs font-semibold hover:bg-[var(--color-surface-muted)]"
                                    @click="toggleStatus(f)"
                                >
                                    {{ f.status === 'active' ? 'Nonaktifkan' : 'Aktifkan' }}
                                </button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>
    </AdminLayout>
</template>
