<script setup>
import { ref, computed, onMounted, onUnmounted } from 'vue';
import { useForm } from '@inertiajs/vue3';
import ParentLayout from '@/Layouts/ParentLayout.vue';
import AvatarBadge from '@/Components/AvatarBadge.vue';

const props = defineProps({
    family: { type: Object, required: true },
    limits: { type: Object, required: true },
    selectedPlayerId: { type: Number, default: null },
    players: { type: Array, required: true },
    schedules: { type: Array, required: true },
    transactions: { type: Object, required: true },
    avatars: { type: Array, default: () => [] },
    todayLocal: { type: String, required: true },
});

const makeIdempotencyKey = () => {
    if (typeof window !== 'undefined' && window.crypto?.randomUUID) {
        return window.crypto.randomUUID();
    }
    return `idemp-${Date.now()}-${Math.random().toString(36).slice(2, 12)}`;
};

const manualForm = useForm({
    player_id: props.selectedPlayerId ?? props.players[0]?.id ?? '',
    amount: '',
    description: '',
    idempotency_key: makeIdempotencyKey(),
});

const confirmManualOpen = ref(false);

const selectedManualPlayer = computed(() =>
    props.players.find((p) => Number(p.id) === Number(manualForm.player_id)) || null,
);

const formatVrp = (val) => {
    const num = Number(val);
    if (!Number.isFinite(num) || num <= 0) return 'VRp0';
    return 'VRp' + Math.trunc(num).toLocaleString('id-ID');
};

const requestManualConfirm = () => {
    if (!selectedManualPlayer.value) return;
    confirmManualOpen.value = true;
};

const submitManual = () => {
    if (!selectedManualPlayer.value) return;
    manualForm.post(route('parent.players.allowance.store', selectedManualPlayer.value.id), {
        preserveScroll: true,
        onSuccess: () => {
            confirmManualOpen.value = false;
            manualForm.amount = '';
            manualForm.description = '';
            manualForm.idempotency_key = makeIdempotencyKey();
        },
        onError: () => {
            confirmManualOpen.value = false;
        },
    });
};

const scheduleForm = useForm({
    player_id: props.players[0]?.id ?? '',
    amount: '',
    frequency: 'weekly',
    weekday: 1,
    day_of_month: 1,
    description: '',
    starts_at: props.todayLocal,
    ends_at: '',
});

const submitSchedule = () => {
    scheduleForm.post(route('parent.allowance-schedules.store'), {
        preserveScroll: true,
        onSuccess: () => {
            scheduleForm.amount = '';
            scheduleForm.description = '';
            scheduleForm.ends_at = '';
        },
    });
};

const weekdays = [
    { value: 1, label: 'Senin' },
    { value: 2, label: 'Selasa' },
    { value: 3, label: 'Rabu' },
    { value: 4, label: 'Kamis' },
    { value: 5, label: 'Jumat' },
    { value: 6, label: 'Sabtu' },
    { value: 7, label: 'Minggu' },
];

const weekdayLabel = (day) => weekdays.find((w) => w.value === Number(day))?.label ?? '-';

const editingSchedule = ref(null);
const editScheduleForm = useForm({
    amount: '',
    description: '',
    ends_at: '',
    status: 'active',
});

const openEditSchedule = (schedule) => {
    editingSchedule.value = schedule;
    editScheduleForm.amount = schedule.amount;
    editScheduleForm.description = schedule.description ?? '';
    editScheduleForm.ends_at = schedule.ends_at ?? '';
    editScheduleForm.status = schedule.status === 'paused' ? 'paused' : 'active';
    editScheduleForm.clearErrors();
};

const submitEditSchedule = () => {
    if (!editingSchedule.value) return;
    editScheduleForm.patch(route('parent.allowance-schedules.update', editingSchedule.value.id), {
        preserveScroll: true,
        onSuccess: () => {
            editingSchedule.value = null;
        },
    });
};

const reversingTx = ref(null);
const reverseForm = useForm({
    reason: '',
});

const openReverseModal = (tx) => {
    reversingTx.value = tx;
    reverseForm.reason = '';
    reverseForm.clearErrors();
};

const submitReverse = () => {
    if (!reversingTx.value) return;
    reverseForm.post(route('parent.transactions.reverse', reversingTx.value.id), {
        preserveScroll: true,
        onSuccess: () => {
            reversingTx.value = null;
            reverseForm.reset();
        },
    });
};

const txTypeLabel = (type) => {
    const map = {
        allowance_manual: 'Uang saku manual',
        allowance_scheduled: 'Uang saku terjadwal',
        reversal: 'Transaksi pembalik',
    };
    return map[type] || type;
};

const closeModals = () => {
    confirmManualOpen.value = false;
    editingSchedule.value = null;
    reversingTx.value = null;
};

const onKeydown = (e) => {
    if (e.key === 'Escape') closeModals();
};

onMounted(() => window.addEventListener('keydown', onKeydown));
onUnmounted(() => window.removeEventListener('keydown', onKeydown));
</script>

<template>
    <Head title="Manajemen Uang Saku" />
    <ParentLayout>
        <div class="border-b border-[var(--color-line)] pb-5">
            <h1 class="text-2xl font-extrabold tracking-tight text-[var(--color-ink)]">Uang Saku Virtual (VRp)</h1>
            <p class="mt-1 text-sm text-[var(--color-ink-muted)]">
                Seluruh pemberian uang saku dicatat lewat double-entry ledger sebagai simulasi edukasi (tanpa uang nyata). Zona waktu: {{ family.timezone }}.
            </p>
        </div>

        <div v-if="players.length === 0" class="mt-6 rounded-2xl border border-dashed border-[var(--color-line)] bg-[var(--color-surface)] p-8 text-center">
            <p class="text-base font-bold text-[var(--color-ink)]">Belum ada akun anak</p>
            <p class="mt-1 text-sm text-[var(--color-ink-muted)]">Buat akun anak terlebih dahulu sebelum memberikan uang saku manual atau terjadwal.</p>
            <Link
                :href="route('parent.players.index')"
                class="mt-4 inline-flex min-h-[44px] items-center justify-center rounded-xl bg-[var(--color-brand)] px-5 text-sm font-bold text-white hover:bg-[var(--color-brand-hover)]"
            >
                Buka Akun Anak
            </Link>
        </div>

        <template v-else>
            <section class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-3" aria-label="Saldo dompet anak">
                <div
                    v-for="player in players"
                    :key="player.id"
                    class="flex items-center gap-3.5 rounded-2xl border border-[var(--color-line)] bg-[var(--color-surface)] p-4"
                >
                    <AvatarBadge :name="player.display_name" :avatar-key="player.avatar_key" :avatars="avatars" />
                    <div class="min-w-0">
                        <p class="truncate text-sm font-bold text-[var(--color-ink)]">{{ player.display_name }}</p>
                        <p class="text-lg font-extrabold text-[var(--color-brand)] tabular-nums">{{ player.wallet_balance_label }}</p>
                    </div>
                </div>
            </section>

            <div class="mt-8 grid gap-6 lg:grid-cols-2">
                <section class="rounded-2xl border border-[var(--color-line)] bg-[var(--color-surface)] p-6">
                    <h2 class="text-lg font-bold text-[var(--color-ink)]">Beri Uang Saku Manual</h2>
                    <p class="mt-1 text-xs text-[var(--color-ink-muted)]">
                        Batas sekali kirim: {{ formatVrp(limits.max_manual_allowance) }}.
                    </p>

                    <form class="mt-5 space-y-4" @submit.prevent="requestManualConfirm" novalidate>
                        <div>
                            <label for="manual_player" class="block text-sm font-semibold text-[var(--color-ink)]">Penerima</label>
                            <select
                                id="manual_player"
                                v-model="manualForm.player_id"
                                class="mt-1.5 block min-h-[44px] w-full rounded-xl border border-[var(--color-line)] bg-[var(--color-surface)] px-3.5 text-sm"
                            >
                                <option v-for="player in players" :key="player.id" :value="player.id">
                                    {{ player.display_name }} ({{ player.wallet_balance_label }})
                                </option>
                            </select>
                        </div>

                        <div>
                            <label for="manual_amount" class="block text-sm font-semibold text-[var(--color-ink)]">Nominal (VRp)</label>
                            <input
                                id="manual_amount"
                                v-model="manualForm.amount"
                                type="number"
                                min="1"
                                step="1"
                                placeholder="Contoh: 50000"
                                required
                                class="mt-1.5 block min-h-[44px] w-full rounded-xl border border-[var(--color-line)] bg-[var(--color-surface)] px-3.5 text-sm tabular-nums"
                            />
                            <p v-if="manualForm.errors.amount" role="alert" class="mt-1.5 text-xs font-medium text-[var(--color-danger)]">
                                {{ manualForm.errors.amount }}
                            </p>
                        </div>

                        <div>
                            <label for="manual_description" class="block text-sm font-semibold text-[var(--color-ink)]">Keterangan (Opsional)</label>
                            <input
                                id="manual_description"
                                v-model="manualForm.description"
                                type="text"
                                placeholder="Contoh: Uang saku minggu ini"
                                class="mt-1.5 block min-h-[44px] w-full rounded-xl border border-[var(--color-line)] bg-[var(--color-surface)] px-3.5 text-sm"
                            />
                            <p v-if="manualForm.errors.description" role="alert" class="mt-1.5 text-xs font-medium text-[var(--color-danger)]">
                                {{ manualForm.errors.description }}
                            </p>
                        </div>

                        <button
                            type="submit"
                            :disabled="manualForm.processing || !manualForm.amount"
                            class="inline-flex min-h-[48px] w-full items-center justify-center rounded-xl bg-[var(--color-brand)] px-5 text-sm font-bold text-white hover:bg-[var(--color-brand-hover)] disabled:opacity-60"
                        >
                            Tinjau & Kirim Uang Saku
                        </button>
                    </form>
                </section>

                <section class="rounded-2xl border border-[var(--color-line)] bg-[var(--color-surface)] p-6">
                    <h2 class="text-lg font-bold text-[var(--color-ink)]">Buat Jadwal Uang Saku</h2>
                    <p class="mt-1 text-xs text-[var(--color-ink-muted)]">
                        Diproses otomatis pukul 07:00 {{ family.timezone }}. Tidak pernah membayar ganda pada periode yang sama.
                    </p>

                    <form class="mt-5 space-y-4" @submit.prevent="submitSchedule" novalidate>
                        <div class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <label for="sched_player" class="block text-sm font-semibold text-[var(--color-ink)]">Penerima</label>
                                <select
                                    id="sched_player"
                                    v-model="scheduleForm.player_id"
                                    class="mt-1.5 block min-h-[44px] w-full rounded-xl border border-[var(--color-line)] bg-[var(--color-surface)] px-3.5 text-sm"
                                >
                                    <option v-for="player in players" :key="player.id" :value="player.id">
                                        {{ player.display_name }}
                                    </option>
                                </select>
                            </div>
                            <div>
                                <label for="sched_amount" class="block text-sm font-semibold text-[var(--color-ink)]">Nominal (VRp)</label>
                                <input
                                    id="sched_amount"
                                    v-model="scheduleForm.amount"
                                    type="number"
                                    min="1"
                                    step="1"
                                    placeholder="25000"
                                    required
                                    class="mt-1.5 block min-h-[44px] w-full rounded-xl border border-[var(--color-line)] bg-[var(--color-surface)] px-3.5 text-sm tabular-nums"
                                />
                                <p v-if="scheduleForm.errors.amount" role="alert" class="mt-1.5 text-xs font-medium text-[var(--color-danger)]">
                                    {{ scheduleForm.errors.amount }}
                                </p>
                            </div>
                        </div>

                        <div class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <label for="sched_frequency" class="block text-sm font-semibold text-[var(--color-ink)]">Frekuensi</label>
                                <select
                                    id="sched_frequency"
                                    v-model="scheduleForm.frequency"
                                    class="mt-1.5 block min-h-[44px] w-full rounded-xl border border-[var(--color-line)] bg-[var(--color-surface)] px-3.5 text-sm"
                                >
                                    <option value="weekly">Mingguan</option>
                                    <option value="monthly">Bulanan</option>
                                </select>
                            </div>
                            <div v-if="scheduleForm.frequency === 'weekly'">
                                <label for="sched_weekday" class="block text-sm font-semibold text-[var(--color-ink)]">Hari</label>
                                <select
                                    id="sched_weekday"
                                    v-model="scheduleForm.weekday"
                                    class="mt-1.5 block min-h-[44px] w-full rounded-xl border border-[var(--color-line)] bg-[var(--color-surface)] px-3.5 text-sm"
                                >
                                    <option v-for="w in weekdays" :key="w.value" :value="w.value">{{ w.label }}</option>
                                </select>
                            </div>
                            <div v-else>
                                <label for="sched_dom" class="block text-sm font-semibold text-[var(--color-ink)]">Tanggal Tiap Bulan</label>
                                <input
                                    id="sched_dom"
                                    v-model="scheduleForm.day_of_month"
                                    type="number"
                                    min="1"
                                    max="31"
                                    class="mt-1.5 block min-h-[44px] w-full rounded-xl border border-[var(--color-line)] bg-[var(--color-surface)] px-3.5 text-sm tabular-nums"
                                />
                            </div>
                        </div>

                        <div class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <label for="sched_starts_at" class="block text-sm font-semibold text-[var(--color-ink)]">Tanggal Mulai</label>
                                <input
                                    id="sched_starts_at"
                                    v-model="scheduleForm.starts_at"
                                    type="date"
                                    required
                                    class="mt-1.5 block min-h-[44px] w-full rounded-xl border border-[var(--color-line)] bg-[var(--color-surface)] px-3.5 text-sm"
                                />
                                <p v-if="scheduleForm.errors.starts_at" role="alert" class="mt-1.5 text-xs font-medium text-[var(--color-danger)]">
                                    {{ scheduleForm.errors.starts_at }}
                                </p>
                            </div>
                            <div>
                                <label for="sched_ends_at" class="block text-sm font-semibold text-[var(--color-ink)]">Tanggal Berakhir (Opsional)</label>
                                <input
                                    id="sched_ends_at"
                                    v-model="scheduleForm.ends_at"
                                    type="date"
                                    class="mt-1.5 block min-h-[44px] w-full rounded-xl border border-[var(--color-line)] bg-[var(--color-surface)] px-3.5 text-sm"
                                />
                                <p v-if="scheduleForm.errors.ends_at" role="alert" class="mt-1.5 text-xs font-medium text-[var(--color-danger)]">
                                    {{ scheduleForm.errors.ends_at }}
                                </p>
                            </div>
                        </div>

                        <div>
                            <label for="sched_description" class="block text-sm font-semibold text-[var(--color-ink)]">Catatan (Opsional)</label>
                            <input
                                id="sched_description"
                                v-model="scheduleForm.description"
                                type="text"
                                placeholder="Contoh: Uang saku rutin mingguan"
                                class="mt-1.5 block min-h-[44px] w-full rounded-xl border border-[var(--color-line)] bg-[var(--color-surface)] px-3.5 text-sm"
                            />
                        </div>

                        <button
                            type="submit"
                            :disabled="scheduleForm.processing"
                            class="inline-flex min-h-[48px] w-full items-center justify-center rounded-xl bg-[var(--color-parent)] px-5 text-sm font-bold text-white hover:bg-[var(--color-parent-hover)] disabled:opacity-60"
                        >
                            {{ scheduleForm.processing ? 'Menyimpan jadwal...' : 'Simpan Jadwal Uang Saku' }}
                        </button>
                    </form>
                </section>
            </div>

            <section class="mt-8 rounded-2xl border border-[var(--color-line)] bg-[var(--color-surface)] p-6">
                <h2 class="text-lg font-bold text-[var(--color-ink)]">Jadwal Uang Saku ({{ schedules.length }})</h2>
                <p v-if="schedules.length === 0" class="mt-3 text-sm text-[var(--color-ink-muted)]">
                    Belum ada jadwal uang saku otomatis.
                </p>
                <div v-else class="mt-4 overflow-x-auto">
                    <table class="min-w-full divide-y divide-[var(--color-line)] text-left text-sm">
                        <thead>
                            <tr class="text-xs font-semibold text-[var(--color-ink-muted)]">
                                <th class="py-2 pr-4">Penerima</th>
                                <th class="py-2 pr-4">Nominal</th>
                                <th class="py-2 pr-4">Frekuensi</th>
                                <th class="py-2 pr-4">Berikutnya</th>
                                <th class="py-2 pr-4">Status</th>
                                <th class="py-2">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[var(--color-line)]">
                            <tr v-for="schedule in schedules" :key="schedule.id">
                                <td class="py-3 pr-4 font-semibold text-[var(--color-ink)]">{{ schedule.player_name }}</td>
                                <td class="whitespace-nowrap py-3 pr-4 font-bold tabular-nums">{{ schedule.amount_label }}</td>
                                <td class="py-3 pr-4 text-[var(--color-ink-muted)]">
                                    {{ schedule.frequency === 'weekly' ? `Mingguan (${weekdayLabel(schedule.weekday)})` : `Bulanan (Tgl ${schedule.day_of_month})` }}
                                </td>
                                <td class="whitespace-nowrap py-3 pr-4 text-xs text-[var(--color-ink-muted)] tabular-nums">
                                    {{ schedule.next_run_label || '-' }}
                                </td>
                                <td class="py-3 pr-4">
                                    <span
                                        class="rounded-md px-2 py-0.5 text-xs font-semibold"
                                        :class="
                                            schedule.status === 'active'
                                                ? 'bg-[var(--color-brand-soft)] text-[var(--color-brand)]'
                                                : schedule.status === 'paused'
                                                    ? 'bg-[var(--color-accent-soft)] text-[var(--color-accent)]'
                                                    : 'bg-[var(--color-surface-muted)] text-[var(--color-ink-muted)]'
                                        "
                                    >
                                        {{ schedule.status === 'active' ? 'Aktif' : schedule.status === 'paused' ? 'Dijeda' : 'Selesai' }}
                                    </span>
                                </td>
                                <td class="py-3">
                                    <button
                                        v-if="schedule.status !== 'completed'"
                                        type="button"
                                        class="inline-flex min-h-[36px] items-center rounded-lg border border-[var(--color-line)] px-3 text-xs font-semibold hover:bg-[var(--color-surface-muted)]"
                                        @click="openEditSchedule(schedule)"
                                    >
                                        Ubah
                                    </button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="mt-8 rounded-2xl border border-[var(--color-line)] bg-[var(--color-surface)] p-6">
                <h2 class="text-lg font-bold text-[var(--color-ink)]">Riwayat Transaksi Keluarga</h2>
                <p class="mt-1 text-xs text-[var(--color-ink-muted)]">
                    Transaksi yang sudah tercatat tidak dapat dihapus. Koreksi dilakukan lewat transaksi pembalik (reversal).
                </p>

                <p v-if="transactions.data.length === 0" class="mt-4 text-sm text-[var(--color-ink-muted)]">
                    Belum ada transaksi keuangan tercatat.
                </p>

                <template v-else>
                    <div class="mt-4 overflow-x-auto">
                        <table class="min-w-full divide-y divide-[var(--color-line)] text-left text-sm">
                            <thead>
                                <tr class="text-xs font-semibold text-[var(--color-ink-muted)]">
                                    <th class="py-2 pr-4">Waktu</th>
                                    <th class="py-2 pr-4">Nomor / Jenis</th>
                                    <th class="py-2 pr-4">Keterangan</th>
                                    <th class="py-2 pr-4">Nominal</th>
                                    <th class="py-2 pr-4">Status</th>
                                    <th class="py-2">Koreksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-[var(--color-line)]">
                                <tr v-for="tx in transactions.data" :key="tx.id">
                                    <td class="whitespace-nowrap py-3 pr-4 text-xs text-[var(--color-ink-muted)] tabular-nums">
                                        {{ tx.occurred_at_label }}
                                    </td>
                                    <td class="py-3 pr-4">
                                        <p class="text-xs font-bold text-[var(--color-ink)] tabular-nums">{{ tx.transaction_number }}</p>
                                        <p class="text-xs text-[var(--color-ink-muted)]">{{ txTypeLabel(tx.transaction_type) }}</p>
                                    </td>
                                    <td class="py-3 pr-4 text-[var(--color-ink)]">
                                        <p>{{ tx.description }}</p>
                                        <p class="text-xs text-[var(--color-ink-muted)]">{{ tx.account_name }}</p>
                                    </td>
                                    <td class="whitespace-nowrap py-3 pr-4 font-bold tabular-nums">{{ tx.amount_label }}</td>
                                    <td class="py-3 pr-4">
                                        <span
                                            class="rounded-md px-2 py-0.5 text-xs font-semibold"
                                            :class="
                                                tx.status === 'posted'
                                                    ? 'bg-[var(--color-brand-soft)] text-[var(--color-brand)]'
                                                    : 'bg-[var(--color-danger-soft)] text-[var(--color-danger)]'
                                            "
                                        >
                                            {{ tx.status === 'posted' ? 'Tercatat' : 'Dibalik' }}
                                        </span>
                                    </td>
                                    <td class="py-3">
                                        <button
                                            v-if="tx.can_reverse"
                                            type="button"
                                            class="inline-flex min-h-[36px] items-center rounded-lg border border-[#f2c6cc] px-3 text-xs font-semibold text-[var(--color-danger)] hover:bg-[var(--color-danger-soft)]"
                                            @click="openReverseModal(tx)"
                                        >
                                            Reversal
                                        </button>
                                        <span v-else class="text-xs text-[var(--color-ink-muted)]">-</span>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <nav v-if="transactions.links?.length > 3" aria-label="Paginasi transaksi" class="mt-4 flex flex-wrap gap-1.5">
                        <template v-for="(link, idx) in transactions.links" :key="idx">
                            <Link
                                v-if="link.url"
                                :href="link.url"
                                class="inline-flex min-h-[38px] items-center rounded-lg border px-3 text-xs font-semibold"
                                :class="
                                    link.active
                                        ? 'border-[var(--color-parent)] bg-[var(--color-parent)] text-white'
                                        : 'border-[var(--color-line)] bg-[var(--color-surface)] text-[var(--color-ink)] hover:bg-[var(--color-surface-muted)]'
                                "
                                v-html="link.label"
                            />
                        </template>
                    </nav>
                </template>
            </section>
        </template>

        <div
            v-if="confirmManualOpen"
            role="dialog"
            aria-modal="true"
            aria-labelledby="confirm-manual-title"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4"
        >
            <div class="w-full max-w-md rounded-2xl border border-[var(--color-line)] bg-[var(--color-surface)] p-6">
                <h3 id="confirm-manual-title" class="text-lg font-bold text-[var(--color-ink)]">Konfirmasi Uang Saku</h3>
                <p class="mt-2 text-sm text-[var(--color-ink-muted)]">
                    Kirim uang saku simulasi sebesar
                    <strong class="text-[var(--color-ink)] tabular-nums">{{ formatVrp(manualForm.amount) }}</strong>
                    kepada
                    <strong class="text-[var(--color-ink)]">{{ selectedManualPlayer?.display_name }}</strong>?
                </p>
                <div class="mt-6 flex justify-end gap-2.5">
                    <button
                        type="button"
                        class="inline-flex min-h-[44px] items-center rounded-xl border border-[var(--color-line)] px-4 text-sm font-semibold hover:bg-[var(--color-surface-muted)]"
                        @click="confirmManualOpen = false"
                    >
                        Batal
                    </button>
                    <button
                        type="button"
                        :disabled="manualForm.processing"
                        class="inline-flex min-h-[44px] items-center rounded-xl bg-[var(--color-brand)] px-5 text-sm font-bold text-white hover:bg-[var(--color-brand-hover)] disabled:opacity-60"
                        @click="submitManual"
                    >
                        {{ manualForm.processing ? 'Mengirim...' : 'Ya, Kirim Sekarang' }}
                    </button>
                </div>
            </div>
        </div>

        <div
            v-if="editingSchedule"
            role="dialog"
            aria-modal="true"
            aria-labelledby="edit-schedule-title"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4"
        >
            <div class="w-full max-w-md rounded-2xl border border-[var(--color-line)] bg-[var(--color-surface)] p-6">
                <h3 id="edit-schedule-title" class="text-lg font-bold text-[var(--color-ink)]">
                    Ubah Jadwal ({{ editingSchedule.player_name }})
                </h3>
                <p class="mt-1 text-xs text-[var(--color-ink-muted)]">Perubahan hanya berlaku untuk periode pembayaran berikutnya.</p>
                <form class="mt-4 space-y-4" @submit.prevent="submitEditSchedule">
                    <div>
                        <label for="edit_sched_amount" class="block text-sm font-semibold">Nominal (VRp)</label>
                        <input
                            id="edit_sched_amount"
                            v-model="editScheduleForm.amount"
                            type="number"
                            min="1"
                            step="1"
                            required
                            class="mt-1 block min-h-[44px] w-full rounded-xl border border-[var(--color-line)] px-3 text-sm tabular-nums"
                        />
                    </div>
                    <div>
                        <label for="edit_sched_status" class="block text-sm font-semibold">Status</label>
                        <select
                            id="edit_sched_status"
                            v-model="editScheduleForm.status"
                            class="mt-1 block min-h-[44px] w-full rounded-xl border border-[var(--color-line)] px-3 text-sm"
                        >
                            <option value="active">Aktif</option>
                            <option value="paused">Dijeda</option>
                        </select>
                    </div>
                    <div>
                        <label for="edit_sched_ends" class="block text-sm font-semibold">Tanggal Berakhir (Opsional)</label>
                        <input
                            id="edit_sched_ends"
                            v-model="editScheduleForm.ends_at"
                            type="date"
                            class="mt-1 block min-h-[44px] w-full rounded-xl border border-[var(--color-line)] px-3 text-sm"
                        />
                    </div>
                    <div class="flex justify-end gap-2.5">
                        <button
                            type="button"
                            class="inline-flex min-h-[44px] items-center rounded-xl border border-[var(--color-line)] px-4 text-sm font-semibold"
                            @click="editingSchedule = null"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            :disabled="editScheduleForm.processing"
                            class="inline-flex min-h-[44px] items-center rounded-xl bg-[var(--color-parent)] px-5 text-sm font-bold text-white disabled:opacity-60"
                        >
                            Simpan
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <div
            v-if="reversingTx"
            role="dialog"
            aria-modal="true"
            aria-labelledby="reverse-tx-title"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4"
        >
            <div class="w-full max-w-md rounded-2xl border border-[var(--color-line)] bg-[var(--color-surface)] p-6">
                <h3 id="reverse-tx-title" class="text-lg font-bold text-[var(--color-ink)]">Catat Transaksi Pembalik</h3>
                <p class="mt-1 text-sm text-[var(--color-ink-muted)]">
                    Membatalkan <strong class="tabular-nums">{{ reversingTx.transaction_number }}</strong> ({{ reversingTx.amount_label }}) lewat entri reversal baru. Transaksi lama tetap tersimpan.
                </p>
                <form class="mt-4 space-y-4" @submit.prevent="submitReverse">
                    <div>
                        <label for="reverse_reason" class="block text-sm font-semibold">Alasan Reversal</label>
                        <input
                            id="reverse_reason"
                            v-model="reverseForm.reason"
                            type="text"
                            placeholder="Contoh: Salah nominal input"
                            required
                            class="mt-1 block min-h-[44px] w-full rounded-xl border border-[var(--color-line)] px-3 text-sm"
                        />
                        <p v-if="reverseForm.errors.reason" role="alert" class="mt-1 text-xs font-medium text-[var(--color-danger)]">
                            {{ reverseForm.errors.reason }}
                        </p>
                    </div>
                    <div class="flex justify-end gap-2.5">
                        <button
                            type="button"
                            class="inline-flex min-h-[44px] items-center rounded-xl border border-[var(--color-line)] px-4 text-sm font-semibold"
                            @click="reversingTx = null"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            :disabled="reverseForm.processing"
                            class="inline-flex min-h-[44px] items-center rounded-xl bg-[var(--color-danger)] px-5 text-sm font-bold text-white disabled:opacity-60"
                        >
                            {{ reverseForm.processing ? 'Memproses...' : 'Buat Reversal' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </ParentLayout>
</template>
