<script setup>
import { useForm } from '@inertiajs/vue3';
import ParentLayout from '@/Layouts/ParentLayout.vue';

defineProps({
    notifications: { type: Object, required: true },
});

const readForm = useForm({});

const markRead = (id) => readForm.post(route('parent.notifications.read', id), { preserveScroll: true });
const markAllRead = () => readForm.post(route('parent.notifications.read-all'), { preserveScroll: true });
</script>

<template>
    <Head title="Notifikasi Orang Tua" />
    <ParentLayout>
        <section class="mx-auto max-w-3xl">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[var(--color-line)] pb-4">
                <div>
                    <h1 class="text-2xl font-extrabold tracking-tight text-[var(--color-ink)]">Notifikasi Keluarga</h1>
                    <p class="mt-0.5 text-sm text-[var(--color-ink-muted)]">Kabar saat anak lulus kuis, menuntaskan modul, atau deposito jatuh tempo.</p>
                </div>
                <button
                    v-if="notifications.data.some((n) => !n.is_read)"
                    type="button"
                    :disabled="readForm.processing"
                    class="inline-flex min-h-[42px] items-center rounded-xl border border-[var(--color-line)] bg-[var(--color-surface)] px-4 text-xs font-bold hover:bg-[var(--color-surface-muted)] disabled:opacity-60"
                    @click="markAllRead"
                >
                    Tandai Semua Dibaca
                </button>
            </div>

            <div
                v-if="notifications.data.length === 0"
                class="mt-6 rounded-2xl border border-dashed border-[var(--color-line)] bg-[var(--color-surface)] p-8 text-center text-sm text-[var(--color-ink-muted)]"
            >
                Belum ada notifikasi aktivitas anak saat ini.
            </div>

            <ul v-else class="mt-5 space-y-3">
                <li
                    v-for="item in notifications.data"
                    :key="item.id"
                    class="flex flex-col gap-3 rounded-2xl border p-5 sm:flex-row sm:items-center sm:justify-between"
                    :class="item.is_read ? 'border-[var(--color-line)] bg-[var(--color-surface)]' : 'border-[#c3d5ea] bg-[var(--color-parent-soft)]'"
                >
                    <div class="min-w-0">
                        <h2 class="text-sm font-extrabold text-[var(--color-ink)]">{{ item.title }}</h2>
                        <p class="mt-1 text-sm text-[var(--color-ink-muted)]">{{ item.body }}</p>
                        <p class="mt-1 text-xs text-[var(--color-ink-muted)] tabular-nums">{{ item.created_at_label }}</p>
                    </div>
                    <button
                        v-if="!item.is_read"
                        type="button"
                        :disabled="readForm.processing"
                        class="inline-flex min-h-[38px] shrink-0 items-center rounded-lg border border-[var(--color-parent)] bg-[var(--color-surface)] px-3.5 text-xs font-bold text-[var(--color-parent)] hover:bg-[var(--color-parent)] hover:text-white"
                        @click="markRead(item.id)"
                    >
                        Tandai Dibaca
                    </button>
                </li>
            </ul>
        </section>
    </ParentLayout>
</template>
