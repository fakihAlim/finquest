<script setup>
import { useForm } from '@inertiajs/vue3';
import ChildLayout from '@/Layouts/ChildLayout.vue';
import AvatarBadge from '@/Components/AvatarBadge.vue';
import FinBankTabs from '@/Components/FinBankTabs.vue';
import LandmarkHeader from '@/Components/LandmarkHeader.vue';
import MoneyInput from '@/Components/MoneyInput.vue';

defineProps({
    player: { type: Object, required: true },
    wallet: { type: Object, required: true },
    expenseSummary: {
        type: Object,
        default: () => ({ need_amount: 0, need_label: 'VRp0', need_percent: 0, want_amount: 0, want_label: 'VRp0', want_percent: 0, total_label: 'VRp0' }),
    },
    recentExpenses: { type: Array, default: () => [] },
    entries: { type: Object, required: true },
    avatars: { type: Array, default: () => [] },
});

const makeKey = () => {
    if (typeof window !== 'undefined' && window.crypto?.randomUUID) {
        return window.crypto.randomUUID();
    }
    return `exp-${Date.now()}-${Math.random().toString(36).slice(2, 12)}`;
};

const expenseForm = useForm({
    category: 'need',
    title: '',
    amount: '',
    idempotency_key: makeKey(),
});

const submitExpense = () => {
    expenseForm.post(route('play.finbank.wallet.expenses.store'), {
        preserveScroll: true,
        onSuccess: () => {
            expenseForm.reset('title', 'amount');
            expenseForm.idempotency_key = makeKey();
        },
    });
};

const typeLabel = (type) => {
    const map = {
        allowance_manual: 'Uang saku dari orang tua',
        allowance_scheduled: 'Uang saku terjadwal',
        xp_voucher_redeem: 'Tukar voucher XP',
        deposit_early_withdrawal: 'Pencairan awal deposito',
        simulated_expense: 'Pengeluaran simulasi',
        shop_purchase: 'Belanja toko avatar & tema',
        reversal: 'Koreksi (reversal)',
    };
    return map[type] || type;
};
</script>

<template>
    <Head title="Dompet VRp" />
    <ChildLayout>
        <FinBankTabs />
        <LandmarkHeader
            :title="`Dompet ${player.display_name}`"
            image="/images/landmarks/finbank.jpg"
            accent="#1E3A5F"
            soft-bg="#e6eef7"
        >
            <template #aside>
                <div class="fq-bob">
                    <AvatarBadge :name="player.display_name" :avatar-key="player.avatar_key" :frame-key="player.equipped_frame_key" :avatars="avatars" size="md" />
                </div>
            </template>

            <div class="fq-pop flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-[#b7d9d9] bg-[var(--color-brand-soft)] p-5">
                <div>
                    <p class="text-xs font-bold text-[var(--color-brand)]">Saldo Tersedia</p>
                    <p class="mt-1 text-4xl font-extrabold tracking-tight text-[var(--color-ink)] tabular-nums">
                        {{ wallet.balance_label }}
                    </p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <Link
                        :href="route('play.vouchers.index')"
                        class="fq-btn inline-flex min-h-[42px] items-center rounded-xl bg-[var(--color-accent)] px-4 text-xs font-bold text-white shadow-xs"
                    >
                        Tukar XP → VRp
                    </Link>
                    <Link
                        :href="route('play.shop.index')"
                        class="fq-btn inline-flex min-h-[42px] items-center rounded-xl bg-[var(--color-parent)] px-4 text-xs font-bold text-white shadow-xs"
                    >
                        Toko Avatar
                    </Link>
                </div>
            </div>
        </LandmarkHeader>

        <!-- Catat Pengeluaran Simulasi (Kebutuhan vs Keinginan) -->
        <section class="mt-6 grid gap-6 lg:grid-cols-12">
            <form class="space-y-4 rounded-2xl border border-[var(--color-line)] bg-[var(--color-surface)] p-6 lg:col-span-7" @submit.prevent="submitExpense" novalidate>
                <h2 class="text-lg font-bold text-[var(--color-ink)]">Catat Pengeluaran Simulasi</h2>
                <div class="grid grid-cols-2 gap-2">
                    <button
                        type="button"
                        class="min-h-[42px] rounded-xl border text-xs font-bold transition-all"
                        :class="expenseForm.category === 'need' ? 'border-[var(--color-brand)] bg-[var(--color-brand)] text-white' : 'border-[var(--color-line)] bg-[var(--color-paper)] text-[var(--color-ink)]'"
                        @click="expenseForm.category = 'need'"
                    >
                        Kebutuhan
                    </button>
                    <button
                        type="button"
                        class="min-h-[42px] rounded-xl border text-xs font-bold transition-all"
                        :class="expenseForm.category === 'want' ? 'border-[var(--color-accent)] bg-[var(--color-accent)] text-white' : 'border-[var(--color-line)] bg-[var(--color-paper)] text-[var(--color-ink)]'"
                        @click="expenseForm.category = 'want'"
                    >
                        Keinginan
                    </button>
                </div>
                <div class="grid gap-3 sm:grid-cols-2">
                    <div>
                        <label for="exp_title" class="block text-xs font-semibold">Untuk apa?</label>
                        <input id="exp_title" v-model="expenseForm.title" type="text" placeholder="Contoh: Buku tulis / Es krim" required class="mt-1 block min-h-[42px] w-full rounded-xl border border-[var(--color-line)] px-3 text-sm" />
                        <p v-if="expenseForm.errors.title" role="alert" class="mt-1 text-xs text-[var(--color-danger)]">{{ expenseForm.errors.title }}</p>
                    </div>
                    <div>
                        <label for="exp_amount" class="block text-xs font-semibold">Nominal (VRp)</label>
                        <MoneyInput
                            id="exp_amount"
                            v-model="expenseForm.amount"
                            placeholder="Contoh: 5.000"
                            required
                            input-class="mt-1 block min-h-[42px] w-full rounded-xl border border-[var(--color-line)] bg-white px-3 text-sm tabular-nums"
                        />
                        <p v-if="expenseForm.errors.amount" role="alert" class="mt-1 text-xs text-[var(--color-danger)]">{{ expenseForm.errors.amount }}</p>
                    </div>
                </div>
                <button type="submit" :disabled="expenseForm.processing" class="fq-btn min-h-[44px] w-full rounded-xl bg-[var(--color-parent)] text-sm font-bold text-white disabled:opacity-60">
                    {{ expenseForm.processing ? 'Mencatat...' : 'Catat Pengeluaran' }}
                </button>
            </form>

            <div class="rounded-2xl border border-[var(--color-line)] bg-[var(--color-surface)] p-6 lg:col-span-5">
                <div class="flex items-center justify-between gap-2">
                    <h2 class="text-base font-bold text-[var(--color-ink)]">Pengeluaran Bulan Ini</h2>
                    <span class="text-xs font-extrabold text-[var(--color-ink-muted)] tabular-nums">{{ expenseSummary.total_label }}</span>
                </div>
                <div class="mt-4 space-y-3 text-xs font-semibold">
                    <div>
                        <div class="flex justify-between">
                            <span class="text-[var(--color-brand)]">Kebutuhan ({{ expenseSummary.need_percent }}%)</span>
                            <span class="tabular-nums">{{ expenseSummary.need_label }}</span>
                        </div>
                        <div class="mt-1 h-2.5 overflow-hidden rounded-full bg-[var(--color-surface-muted)]">
                            <div class="fq-progress h-full rounded-full bg-[var(--color-brand)]" :style="{ width: `${expenseSummary.need_percent}%` }" />
                        </div>
                    </div>
                    <div>
                        <div class="flex justify-between">
                            <span class="text-[var(--color-accent)]">Keinginan ({{ expenseSummary.want_percent }}%)</span>
                            <span class="tabular-nums">{{ expenseSummary.want_label }}</span>
                        </div>
                        <div class="mt-1 h-2.5 overflow-hidden rounded-full bg-[var(--color-surface-muted)]">
                            <div class="fq-progress h-full rounded-full bg-[var(--color-accent)]" :style="{ width: `${expenseSummary.want_percent}%` }" />
                        </div>
                    </div>
                </div>

                <ul v-if="recentExpenses.length > 0" class="mt-4 divide-y divide-[var(--color-line)] text-xs">
                    <li v-for="exp in recentExpenses.slice(0, 4)" :key="exp.id" class="flex items-center justify-between gap-2 py-2">
                        <span class="truncate">
                            <strong :class="exp.category === 'need' ? 'text-[var(--color-brand)]' : 'text-[var(--color-accent)]'">
                                [{{ exp.category === 'need' ? 'Butuh' : 'Ingin' }}]
                            </strong>
                            {{ exp.title }}
                        </span>
                        <span class="shrink-0 font-bold tabular-nums">-{{ exp.amount_label }}</span>
                    </li>
                </ul>
            </div>
        </section>

        <section class="mt-6 rounded-2xl border border-[var(--color-line)] bg-[var(--color-surface)] p-6">
            <h2 class="text-lg font-bold text-[var(--color-ink)]">Riwayat Transaksi Dompet</h2>

            <div v-if="entries.data.length === 0" class="mt-5 rounded-xl border border-dashed border-[var(--color-line)] bg-[var(--color-paper)] p-6 text-center">
                <p class="text-sm font-semibold text-[var(--color-ink)]">Belum ada transaksi di dompetmu.</p>
                <p class="mt-1 text-sm text-[var(--color-ink-muted)]">Saat orang tuamu mengirim uang saku VRp, riwayatnya akan muncul di sini.</p>
            </div>

            <template v-else>
                <ul class="mt-4 divide-y divide-[var(--color-line)]">
                    <li v-for="item in entries.data" :key="item.id" class="flex flex-wrap items-center justify-between gap-3 py-4">
                        <div class="min-w-0">
                            <p class="text-sm font-bold text-[var(--color-ink)]">{{ item.description }}</p>
                            <p class="mt-0.5 text-xs text-[var(--color-ink-muted)]">
                                {{ typeLabel(item.transaction_type) }} · {{ item.occurred_at_label }} ·
                                <span class="tabular-nums">{{ item.transaction_number }}</span>
                            </p>
                        </div>
                        <div class="flex shrink-0 flex-col items-end gap-1">
                            <span
                                class="text-sm font-extrabold tabular-nums"
                                :class="item.direction === 'in' ? 'text-[var(--color-brand)]' : 'text-[var(--color-danger)]'"
                            >
                                {{ item.signed_amount_label }}
                            </span>
                            <span
                                v-if="item.status === 'reversed'"
                                class="rounded bg-[var(--color-danger-soft)] px-2 py-0.5 text-[11px] font-semibold text-[var(--color-danger)]"
                            >
                                Dibalik
                            </span>
                        </div>
                    </li>
                </ul>

                <nav v-if="entries.links?.length > 3" aria-label="Paginasi dompet" class="mt-5 flex flex-wrap gap-1.5">
                    <template v-for="(link, idx) in entries.links" :key="idx">
                        <Link
                            v-if="link.url"
                            :href="link.url"
                            class="inline-flex min-h-[38px] items-center rounded-lg border px-3 text-xs font-semibold"
                            :class="
                                link.active
                                    ? 'border-[var(--color-brand)] bg-[var(--color-brand)] text-white'
                                    : 'border-[var(--color-line)] bg-[var(--color-surface)] text-[var(--color-ink)] hover:bg-[var(--color-surface-muted)]'
                            "
                            v-html="link.label"
                        />
                    </template>
                </nav>
            </template>
        </section>
    </ChildLayout>
</template>
