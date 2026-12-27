<script setup>
import { useForm } from '@inertiajs/vue3';
import ParentLayout from '@/Layouts/ParentLayout.vue';
import MoneyInput from '@/Components/MoneyInput.vue';

const props = defineProps({
    players: { type: Array, required: true },
    rewards: { type: Array, required: true },
});

const form = useForm({
    player_id: props.players[0]?.id ?? '',
    title: '',
    description: '',
    target_type: 'savings_balance',
    target_value: 100000,
});

const fulfillForm = useForm({});

const submit = () => {
    form.post(route('parent.rewards.store'), {
        onSuccess: () => form.reset('title', 'description'),
    });
};

const fulfill = (id) => {
    fulfillForm.post(route('parent.rewards.fulfill', id), { preserveScroll: true });
};

const targetTypeLabel = (type) => {
    const map = {
        savings_balance: 'Saldo Tabungan (VRp)',
        total_xp: 'Total XP',
        lessons_completed: 'Pelajaran Selesai',
    };
    return map[type] || type;
};
</script>

<template>
    <Head title="Hadiah Kesepakatan Keluarga" />
    <ParentLayout>
        <div class="border-b border-[var(--color-line)] pb-5">
            <h1 class="text-2xl font-extrabold tracking-tight">Hadiah Kesepakatan Keluarga</h1>
        </div>

        <div v-if="players.length === 0" class="mt-6 rounded-2xl border border-dashed border-[var(--color-line)] bg-[var(--color-surface)] p-8 text-center text-sm text-[var(--color-ink-muted)]">
            Tambahkan akun anak terlebih dahulu sebelum membuat target hadiah.
        </div>

        <div v-else class="mt-6 grid gap-6 lg:grid-cols-12">
            <form class="space-y-4 rounded-2xl border border-[var(--color-line)] bg-[var(--color-surface)] p-6 lg:col-span-5" @submit.prevent="submit">
                <h2 class="text-lg font-bold">Buat Target Hadiah Baru</h2>
                <div>
                    <label for="rw_player" class="block text-sm font-semibold">Untuk Anak</label>
                    <select id="rw_player" v-model="form.player_id" class="mt-1 block min-h-[44px] w-full rounded-xl border border-[var(--color-line)] px-3 text-sm">
                        <option v-for="p in players" :key="p.id" :value="p.id">{{ p.display_name }}</option>
                    </select>
                </div>
                <div>
                    <label for="rw_title" class="block text-sm font-semibold">Nama Hadiah</label>
                    <input id="rw_title" v-model="form.title" type="text" placeholder="Contoh: Pilih menu makan malam akhir pekan" required class="mt-1 block min-h-[44px] w-full rounded-xl border border-[var(--color-line)] px-3 text-sm" />
                </div>
                <div>
                    <label for="rw_type" class="block text-sm font-semibold">Jenis Target</label>
                    <select id="rw_type" v-model="form.target_type" class="mt-1 block min-h-[44px] w-full rounded-xl border border-[var(--color-line)] px-3 text-sm">
                        <option value="savings_balance">Saldo Tabungan (VRp)</option>
                        <option value="total_xp">Total XP</option>
                        <option value="lessons_completed">Pelajaran Selesai</option>
                    </select>
                </div>
                <div>
                    <label for="rw_val" class="block text-sm font-semibold">Nilai Target</label>
                    <MoneyInput
                        v-if="form.target_type === 'savings_balance'"
                        id="rw_val"
                        v-model="form.target_value"
                        required
                        input-class="mt-1 block min-h-[44px] w-full rounded-xl border border-[var(--color-line)] bg-white px-3 text-sm tabular-nums"
                    />
                    <input v-else id="rw_val" v-model="form.target_value" type="number" min="1" required class="mt-1 block min-h-[44px] w-full rounded-xl border border-[var(--color-line)] px-3 text-sm tabular-nums" />
                </div>
                <div>
                    <label for="rw_desc" class="block text-sm font-semibold">Catatan (Opsional)</label>
                    <input id="rw_desc" v-model="form.description" type="text" class="mt-1 block min-h-[44px] w-full rounded-xl border border-[var(--color-line)] px-3 text-sm" />
                </div>
                <button type="submit" :disabled="form.processing" class="min-h-[46px] w-full rounded-xl bg-[var(--color-brand)] text-sm font-bold text-white hover:bg-[var(--color-brand-hover)] disabled:opacity-60">
                    Simpan Target Hadiah
                </button>
            </form>

            <section class="rounded-2xl border border-[var(--color-line)] bg-[var(--color-surface)] p-6 lg:col-span-7">
                <h2 class="text-lg font-bold">Daftar Target Hadiah ({{ rewards.length }})</h2>
                <p v-if="rewards.length === 0" class="mt-4 text-sm text-[var(--color-ink-muted)]">Belum ada target hadiah keluarga.</p>
                <ul v-else class="mt-4 space-y-4">
                    <li v-for="r in rewards" :key="r.id" class="rounded-xl border border-[var(--color-line)] bg-[var(--color-paper)] p-4">
                        <div class="flex flex-wrap items-start justify-between gap-2">
                            <div>
                                <p class="text-xs font-bold text-[var(--color-parent)]">{{ r.player_name }} · {{ targetTypeLabel(r.target_type) }}</p>
                                <h3 class="text-base font-extrabold text-[var(--color-ink)]">{{ r.title }}</h3>
                                <p v-if="r.description" class="text-xs text-[var(--color-ink-muted)]">{{ r.description }}</p>
                            </div>
                            <span
                                class="rounded-md px-2.5 py-0.5 text-xs font-bold"
                                :class="r.status === 'fulfilled' ? 'bg-[var(--color-brand-soft)] text-[var(--color-brand)]' : r.is_reached ? 'bg-[var(--color-accent-soft)] text-[var(--color-accent)]' : 'bg-[var(--color-surface-muted)] text-[var(--color-ink-muted)]'"
                            >
                                {{ r.status === 'fulfilled' ? `Diberikan (${r.fulfilled_at_label})` : r.is_reached ? 'Target Tercapai' : 'Berjalan' }}
                            </span>
                        </div>
                        <div class="mt-3">
                            <div class="flex justify-between text-xs font-semibold text-[var(--color-ink-muted)] tabular-nums">
                                <span>Progres: {{ r.current_label }} / {{ r.target_label }}</span>
                                <span>{{ r.progress_percent }}%</span>
                            </div>
                            <div class="mt-1 h-2 w-full overflow-hidden rounded-full bg-[var(--color-surface-muted)]">
                                <div class="h-full rounded-full bg-[var(--color-brand)]" :style="{ width: `${r.progress_percent}%` }" />
                            </div>
                        </div>
                        <button
                            v-if="r.status !== 'fulfilled' && r.is_reached"
                            type="button"
                            class="mt-3 inline-flex min-h-[38px] items-center rounded-lg bg-[var(--color-brand)] px-3.5 text-xs font-bold text-white"
                            @click="fulfill(r.id)"
                        >
                            Tandai Sudah Diberikan
                        </button>
                    </li>
                </ul>
            </section>
        </div>
    </ParentLayout>
</template>
