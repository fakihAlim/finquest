<script setup>
import { ref } from 'vue';
import { router, useForm } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';

const props = defineProps({
    users: { type: Object, required: true },
    filters: { type: Object, default: () => ({ q: '' }) },
});

const query = ref(props.filters.q ?? '');
const statusForm = useForm({ status: 'active' });

const search = () => {
    router.get(route('admin.users.index'), { q: query.value }, { preserveState: true, replace: true });
};

const changeStatus = (userId, status) => {
    statusForm.status = status;
    statusForm.patch(route('admin.users.update', userId), { preserveScroll: true });
};
</script>

<template>
    <Head title="Admin: Pengguna" />
    <AdminLayout>
        <div class="flex flex-col gap-4 border-b border-[var(--color-line)] pb-5 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h1 class="text-2xl font-extrabold tracking-tight">Manajemen Pengguna</h1>
                <p class="mt-1 text-sm text-[var(--color-ink-muted)]">Kelola status akun orang tua, anak, dan admin. Seluruh perubahan dicatat di audit log.</p>
            </div>
            <form class="flex gap-2" @submit.prevent="search">
                <input
                    v-model="query"
                    type="search"
                    placeholder="Cari nama/email/username"
                    aria-label="Cari pengguna"
                    class="min-h-[42px] rounded-xl border border-[var(--color-line)] bg-[var(--color-surface)] px-3.5 text-sm"
                />
                <button type="submit" class="inline-flex min-h-[42px] items-center rounded-xl bg-[var(--color-parent)] px-4 text-sm font-bold text-white">
                    Cari
                </button>
            </form>
        </div>

        <section class="mt-6 rounded-2xl border border-[var(--color-line)] bg-[var(--color-surface)] p-6">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-[var(--color-line)] text-left text-sm">
                    <thead>
                        <tr class="text-xs font-semibold text-[var(--color-ink-muted)]">
                            <th class="py-2 pr-4">Nama</th>
                            <th class="py-2 pr-4">Email / Username</th>
                            <th class="py-2 pr-4">Role</th>
                            <th class="py-2 pr-4">Status</th>
                            <th class="py-2">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[var(--color-line)]">
                        <tr v-for="u in users.data" :key="u.id">
                            <td class="py-3 pr-4 font-semibold">{{ u.name }}</td>
                            <td class="py-3 pr-4 text-xs text-[var(--color-ink-muted)]">{{ u.email || `@${u.username || '-'}` }}</td>
                            <td class="py-3 pr-4 text-xs font-semibold">{{ u.platform_role }}</td>
                            <td class="py-3 pr-4">
                                <span
                                    class="rounded-md px-2 py-0.5 text-xs font-bold"
                                    :class="u.status === 'active' ? 'bg-[var(--color-brand-soft)] text-[var(--color-brand)]' : 'bg-[var(--color-danger-soft)] text-[var(--color-danger)]'"
                                >
                                    {{ u.status === 'active' ? 'Aktif' : u.status === 'inactive' ? 'Nonaktif' : 'Ditangguhkan' }}
                                </span>
                            </td>
                            <td class="py-3">
                                <select
                                    :value="u.status"
                                    :aria-label="`Ubah status ${u.name}`"
                                    class="min-h-[36px] rounded-lg border border-[var(--color-line)] px-2 text-xs font-semibold"
                                    @change="changeStatus(u.id, $event.target.value)"
                                >
                                    <option value="active">Aktif</option>
                                    <option value="inactive">Nonaktif</option>
                                    <option value="suspended">Ditangguhkan</option>
                                </select>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>
    </AdminLayout>
</template>
