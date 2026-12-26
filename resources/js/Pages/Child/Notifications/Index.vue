<script setup>
import { useForm } from '@inertiajs/vue3';
import ChildLayout from '@/Layouts/ChildLayout.vue';

defineProps({
    notifications: { type: Object, required: true },
});

const readForm = useForm({});

const markRead = (id) => {
    readForm.post(route('play.notifications.read', id), { preserveScroll: true });
};

const markAllRead = () => {
    readForm.post(route('play.notifications.read-all'), { preserveScroll: true });
};
</script>

<template>
    <Head title="Notifikasi" />
    <ChildLayout>
        <section class="mx-auto max-w-3xl">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[var(--color-line)] pb-4">
                <div>
                    <h1 class="text-2xl font-extrabold tracking-tight text-[var(--color-ink)]">Notifikasi</h1>
                    <p class="mt-0.5 text-sm text-[var(--color-ink-muted)]">Info uang saku masuk, deposito jatuh tempo, misi selesai, dan badge baru.</p>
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
                Belum ada notifikasi baru untukmu.
            </div>

            <ul v-else class="mt-5 space-y-3">
                <li
                    v-for="item in notifications.data"
                    :key="item.id"
                    class="flex flex-col gap-3 rounded-2xl border p-5 sm:flex-row sm:items-center sm:justify-between"
                    :class="
                        item.is_read
                            ? 'border-[var(--color-line)] bg-[var(--color-surface)]'
                            : 'border-[#b7d9d9] bg-[var(--color-brand-soft)]'
                    "
                >
                    <div class="min-w-0">
                        <div class="flex items-center gap-2">
                            <span v-if="!item.is_read" class="inline-block h-2 w-2 rounded-full bg-[var(--color-brand)]" aria-hidden="true" />
                            <h2 class="text-sm font-extrabold text-[var(--color-ink)]">{{ item.title }}</h2>
                        </div>
                        <p class="mt-1 text-sm text-[var(--color-ink-muted)]">{{ item.body }}</p>
                        <p class="mt-1 text-xs text-[var(--color-ink-muted)] tabular-nums">{{ item.created_at_label }}</p>
                    </div>
                    <div class="flex shrink-0 flex-wrap items-center gap-2">
                        <Link
                            v-if="item.type === 'allowance_received'"
                            :href="route('play.finbank.savings')"
                            class="inline-flex min-h-[38px] items-center rounded-lg bg-[var(--color-brand)] px-3.5 text-xs font-bold text-white hover:bg-[var(--color-brand-hover)]"
                        >
                            Tabung Sebagian
                        </Link>
                        <button
                            v-if="!item.is_read"
                            type="button"
                            :disabled="readForm.processing"
                            class="inline-flex min-h-[38px] items-center rounded-lg border border-[var(--color-brand)] bg-[var(--color-surface)] px-3.5 text-xs font-bold text-[var(--color-brand)] hover:bg-[var(--color-brand)] hover:text-white disabled:opacity-60"
                            @click="markRead(item.id)"
                        >
                            Tandai Dibaca
                        </button>
                    </div>
                </li>
            </ul>

            <nav v-if="notifications.links?.length > 3" aria-label="Paginasi notifikasi" class="mt-5 flex flex-wrap gap-1.5">
                <template v-for="(link, idx) in notifications.links" :key="idx">
                    <Link
                        v-if="link.url"
                        :href="link.url"
                        class="inline-flex min-h-[38px] items-center rounded-lg border px-3 text-xs font-semibold"
                        :class="
                            link.active
                                ? 'border-[var(--color-brand)] bg-[var(--color-brand)] text-white'
                                : 'border-[var(--color-line)] bg-[var(--color-surface)] text-[var(--color-ink)]'
                        "
                        v-html="link.label"
                    />
                </template>
            </nav>
        </section>
    </ChildLayout>
</template>
