<script setup>
import { ref, computed } from 'vue';
import { useForm, router } from '@inertiajs/vue3';
import ChildLayout from '@/Layouts/ChildLayout.vue';
import FinBankTabs from '@/Components/FinBankTabs.vue';
import AnimatedNumber from '@/Components/AnimatedNumber.vue';
import ConfettiBurst from '@/Components/ConfettiBurst.vue';
import LandmarkHeader from '@/Components/LandmarkHeader.vue';
import GrowthChart from '@/Components/GrowthChart.vue';
import MoneyInput from '@/Components/MoneyInput.vue';

const props = defineProps({
    wallet: { type: Object, required: true },
    savings: { type: Object, required: true },
    dailyForecast: { type: Array, default: () => [] },
    goals: { type: Array, default: () => [] },
    accruals: { type: Object, required: true },
});

const makeKey = () => {
    if (typeof window !== 'undefined' && window.crypto?.randomUUID) {
        return window.crypto.randomUUID();
    }
    return `idemp-${Date.now()}-${Math.random().toString(36).slice(2, 12)}`;
};

const depositForm = useForm({ amount: '', idempotency_key: makeKey() });
const withdrawForm = useForm({ amount: '', idempotency_key: makeKey() });
const goalForm = useForm({ title: '', target_amount: '' });

const quickAmounts = [10000, 25000, 50000];
const formatVrp = (val) => 'VRp' + Math.trunc(Math.max(0, Number(val) || 0)).toLocaleString('id-ID');

const simAmount = ref(Math.max(50000, Number(props.savings.balance) || 0));
const simDays = ref(30);
const goalBurst = ref(0);
const simEstimatedInterest = computed(() => {
    const rate = Number(props.savings.interest_rate_decimal || 0.03);
    return Math.floor((Number(simAmount.value || 0) * rate * Number(simDays.value || 0)) / 365);
});
const simAmountFill = computed(() => `${((Math.min(500000, Math.max(10000, simAmount.value)) - 10000) / (500000 - 10000)) * 100}%`);
const simDaysFill = computed(() => `${((simDays.value - 7) / (365 - 7)) * 100}%`);

const submitDeposit = () => {
    depositForm.post(route('play.finbank.savings.deposit'), {
        preserveScroll: true,
        onSuccess: () => {
            depositForm.amount = '';
            depositForm.idempotency_key = makeKey();
        },
    });
};

const submitWithdraw = () => {
    withdrawForm.post(route('play.finbank.savings.withdraw'), {
        preserveScroll: true,
        onSuccess: () => {
            withdrawForm.amount = '';
            withdrawForm.idempotency_key = makeKey();
        },
    });
};

const submitGoal = () => {
    goalForm.post(route('play.finbank.savings.goals.store'), {
        preserveScroll: true,
        onSuccess: () => goalForm.reset(),
    });
};

const completeGoal = (id) =>
    router.post(route('play.finbank.savings.goals.complete', id), {}, {
        preserveScroll: true,
        onSuccess: () => {
            goalBurst.value += 1;
        },
    });
const deleteGoal = (id) => router.delete(route('play.finbank.savings.goals.destroy', id), { preserveScroll: true });
</script>

<template>
    <Head title="Tabungan Pintar" />
    <ChildLayout>
        <FinBankTabs />
        <ConfettiBurst :trigger="goalBurst" :count="34" />

        <LandmarkHeader
            title="Tabungan Pintar"
            :subtitle="`Bunga simulasi ${savings.interest_rate_percent}% per tahun (metode ACT/365). Sisa pecahan disimpan agar tidak ada bunga hilang.`"
            eyebrow="FinBank · Tabungan"
            image="/images/landmarks/finbank.jpg"
            accent="#1E3A5F"
            soft-bg="#e6eef7"
        >
            <div class="grid gap-4 sm:grid-cols-3">
                <div class="fq-card fq-pop rounded-2xl bg-[var(--color-brand-soft)] p-5" style="--d: 60ms">
                    <p class="text-xs font-semibold text-[var(--color-brand)]">Saldo Tabungan</p>
                    <p class="mt-1 text-2xl font-extrabold text-[var(--color-ink)]">
                        <AnimatedNumber :value="Number(savings.balance)" prefix="VRp" />
                    </p>
                </div>
                <div class="fq-card fq-pop rounded-2xl bg-[var(--color-paper)] p-5" style="--d: 120ms">
                    <p class="text-xs font-semibold text-[var(--color-ink-muted)]">Saldo Dompet Tersedia</p>
                    <p class="mt-1 text-2xl font-extrabold text-[var(--color-ink)]">
                        <AnimatedNumber :value="Number(wallet.balance)" prefix="VRp" />
                    </p>
                </div>
                <div class="fq-card fq-pop rounded-2xl bg-[var(--color-accent-soft)] p-5" style="--d: 180ms">
                    <p class="text-xs font-semibold text-[var(--color-accent)]">Total Bunga ({{ savings.interest_rate_percent }}% p.a.)</p>
                    <p class="mt-1 text-2xl font-extrabold text-[var(--color-ink)] tabular-nums">{{ savings.total_interest_label }}</p>
                    <p class="mt-1 text-[11px] text-[var(--color-ink-muted)] tabular-nums">Akrual terakhir: {{ savings.last_accrued_label }}</p>
                </div>
            </div>
        </LandmarkHeader>

        <div class="mt-6 grid gap-6 md:grid-cols-2">
            <section class="fq-enter rounded-3xl border border-[var(--color-line)] bg-[var(--color-surface)] p-6" style="--d: 90ms">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 class="text-lg font-bold text-[var(--color-ink)]">Setor ke Tabungan</h2>
                    <span class="rounded-full bg-[var(--color-accent-soft)] px-2.5 py-0.5 text-[11px] font-extrabold text-[var(--color-accent)]">
                        +20 XP / hari
                    </span>
                </div>
                <p class="mt-1 text-xs text-[var(--color-ink-muted)]">Pilih cepat atau ketik nominal VRp dari Dompet.</p>
                <div class="mt-3 flex flex-wrap gap-2">
                    <button
                        v-for="preset in quickAmounts"
                        :key="`dep-${preset}`"
                        type="button"
                        class="fq-btn min-h-[34px] rounded-xl border border-[var(--color-line)] bg-[var(--color-paper)] px-2.5 text-xs font-bold tabular-nums hover:border-[var(--color-brand)]"
                        @click="depositForm.amount = preset"
                    >
                        {{ formatVrp(preset) }}
                    </button>
                    <button
                        v-if="wallet.balance > 0"
                        type="button"
                        class="fq-btn min-h-[34px] rounded-xl border border-[var(--color-brand)] bg-[var(--color-brand-soft)] px-2.5 text-xs font-bold text-[var(--color-brand)]"
                        @click="depositForm.amount = wallet.balance"
                    >
                        Semua Saldo
                    </button>
                </div>
                <form class="mt-4 space-y-4" @submit.prevent="submitDeposit" novalidate>
                    <div>
                        <label for="save_deposit_amount" class="block text-sm font-semibold">Nominal (VRp)</label>
                        <MoneyInput id="save_deposit_amount" v-model="depositForm.amount" placeholder="Contoh: 30.000" required input-class="mt-1.5 block min-h-[44px] w-full rounded-xl border border-[var(--color-line)] bg-white px-3.5 text-sm tabular-nums" />
                        <p v-if="depositForm.errors.amount" role="alert" class="mt-1 text-xs font-medium text-[var(--color-danger)]">{{ depositForm.errors.amount }}</p>
                    </div>
                    <button type="submit" :disabled="depositForm.processing" class="fq-btn inline-flex min-h-[46px] w-full items-center justify-center rounded-xl bg-[var(--color-brand)] px-5 text-sm font-bold text-white hover:bg-[var(--color-brand-hover)] disabled:opacity-60">
                        {{ depositForm.processing ? 'Memproses...' : 'Setor ke Tabungan' }}
                    </button>
                </form>
            </section>

            <section class="fq-enter rounded-3xl border border-[var(--color-line)] bg-[var(--color-surface)] p-6" style="--d: 140ms">
                <h2 class="text-lg font-bold text-[var(--color-ink)]">Tarik ke Dompet</h2>
                <p class="mt-1 text-xs text-[var(--color-ink-muted)]">Bunga dihitung sampai detik ini sebelum penarikan.</p>
                <div class="mt-3 flex flex-wrap gap-2">
                    <button
                        v-for="preset in quickAmounts"
                        :key="`wd-${preset}`"
                        type="button"
                        class="fq-btn min-h-[34px] rounded-xl border border-[var(--color-line)] bg-[var(--color-paper)] px-2.5 text-xs font-bold tabular-nums hover:border-[var(--color-parent)]"
                        @click="withdrawForm.amount = preset"
                    >
                        {{ formatVrp(preset) }}
                    </button>
                    <button
                        v-if="savings.balance > 0"
                        type="button"
                        class="fq-btn min-h-[34px] rounded-xl border border-[var(--color-line)] bg-[var(--color-surface-muted)] px-2.5 text-xs font-bold"
                        @click="withdrawForm.amount = savings.balance"
                    >
                        Semua Saldo
                    </button>
                </div>
                <form class="mt-4 space-y-4" @submit.prevent="submitWithdraw" novalidate>
                    <div>
                        <label for="save_withdraw_amount" class="block text-sm font-semibold">Nominal (VRp)</label>
                        <MoneyInput id="save_withdraw_amount" v-model="withdrawForm.amount" placeholder="Contoh: 10.000" required input-class="mt-1.5 block min-h-[44px] w-full rounded-xl border border-[var(--color-line)] bg-white px-3.5 text-sm tabular-nums" />
                        <p v-if="withdrawForm.errors.amount" role="alert" class="mt-1 text-xs font-medium text-[var(--color-danger)]">{{ withdrawForm.errors.amount }}</p>
                    </div>
                    <button type="submit" :disabled="withdrawForm.processing" class="fq-btn inline-flex min-h-[46px] w-full items-center justify-center rounded-xl border border-[var(--color-line)] bg-[var(--color-surface)] px-5 text-sm font-bold text-[var(--color-ink)] hover:bg-[var(--color-surface-muted)] disabled:opacity-60">
                        {{ withdrawForm.processing ? 'Memproses...' : 'Tarik ke Dompet' }}
                    </button>
                </form>
            </section>
        </div>

        <div class="mt-6 grid gap-6 lg:grid-cols-12">
            <section class="fq-enter rounded-3xl border border-[var(--color-line)] bg-[var(--color-surface)] p-6 lg:col-span-7" style="--d: 180ms">
                <h2 class="text-lg font-bold text-[var(--color-ink)]">Target Tabungan Pribadi</h2>
                <form class="mt-4 flex flex-wrap gap-2" @submit.prevent="submitGoal">
                    <input v-model="goalForm.title" type="text" placeholder="Contoh: Sepeda impian" required class="min-h-[42px] min-w-[160px] flex-1 rounded-xl border border-[var(--color-line)] px-3 text-sm" />
                    <MoneyInput v-model="goalForm.target_amount" placeholder="Target VRp" required input-class="min-h-[42px] w-36 rounded-xl border border-[var(--color-line)] bg-white px-3 text-sm tabular-nums" />
                    <button type="submit" :disabled="goalForm.processing" class="fq-btn min-h-[42px] rounded-xl bg-[var(--color-parent)] px-4 text-xs font-bold text-white">Tambah Target</button>
                </form>

                <p v-if="goals.length === 0" class="mt-4 text-sm text-[var(--color-ink-muted)]">Belum ada target tabungan. Buat satu target supaya menabung lebih semangat.</p>
                <ul v-else class="mt-4 space-y-3">
                    <li v-for="goal in goals" :key="goal.id" class="fq-card rounded-2xl border border-[var(--color-line)] bg-[var(--color-paper)] p-4">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <p class="text-sm font-bold text-[var(--color-ink)]">{{ goal.title }} <span class="text-xs font-semibold text-[var(--color-ink-muted)] tabular-nums">(Target {{ goal.target_label }})</span></p>
                                <p v-if="!goal.is_reached" class="mt-0.5 text-xs font-semibold text-[var(--color-accent)] tabular-nums">
                                    Kurang {{ goal.shortfall_label }} lagi
                                </p>
                            </div>
                            <div class="flex flex-wrap items-center gap-2">
                                <button
                                    v-if="goal.status === 'active' && !goal.is_reached && wallet.balance > 0"
                                    type="button"
                                    class="rounded-lg bg-[var(--color-brand-soft)] px-2.5 py-1 text-xs font-bold text-[var(--color-brand)] hover:bg-[#cde5e5]"
                                    @click="depositForm.amount = Math.min(goal.shortfall_amount, wallet.balance)"
                                >
                                    Setor {{ goal.shortfall_amount <= wallet.balance ? 'Kekurangannya' : 'Maksimal' }}
                                </button>
                                <button v-if="goal.status === 'active' && goal.is_reached" type="button" class="fq-btn fq-pulse-amber rounded-lg bg-[var(--color-brand)] px-2.5 py-1 text-xs font-bold text-white" @click="completeGoal(goal.id)">Tandai Tercapai</button>
                                <button type="button" class="rounded-lg border border-[var(--color-line)] px-2.5 py-1 text-xs font-semibold text-[var(--color-danger)] hover:bg-[var(--color-danger-soft)]" @click="deleteGoal(goal.id)">Hapus</button>
                            </div>
                        </div>
                        <div class="mt-2 flex items-center gap-3">
                            <div class="h-2.5 flex-1 overflow-hidden rounded-full bg-[var(--color-surface-muted)]">
                                <div class="fq-progress h-full rounded-full bg-[var(--color-brand)]" :style="{ width: `${goal.progress_percent}%` }" />
                            </div>
                            <span class="text-xs font-bold tabular-nums">{{ goal.status === 'completed' ? 'Selesai!' : `${goal.progress_percent}%` }}</span>
                        </div>
                    </li>
                </ul>
            </section>

            <section class="fq-enter rounded-3xl border border-[var(--color-line)] bg-[var(--color-surface)] p-6 lg:col-span-5" style="--d: 220ms">
                <h2 class="text-lg font-bold text-[var(--color-ink)]">Simulator Bunga "Bagaimana Jika?"</h2>
                <p class="mt-1 text-xs text-[var(--color-ink-muted)]">Coba geser nilai untuk melihat perkiraan bunga dengan tarif {{ savings.interest_rate_percent }}% per tahun.</p>
                <div class="mt-4 space-y-4">
                    <div>
                        <label for="sim_amount" class="flex justify-between text-xs font-semibold">
                            <span>Nominal Disimpan</span>
                            <span class="tabular-nums">{{ formatVrp(simAmount) }}</span>
                        </label>
                        <input id="sim_amount" v-model.number="simAmount" type="range" min="10000" max="500000" step="10000" class="fq-range mt-2 w-full" :style="{ '--fill': simAmountFill }" />
                    </div>
                    <div>
                        <label for="sim_days" class="flex justify-between text-xs font-semibold">
                            <span>Lama Menyimpan</span>
                            <span class="tabular-nums">{{ simDays }} hari</span>
                        </label>
                        <input id="sim_days" v-model.number="simDays" type="range" min="7" max="365" step="1" class="fq-range mt-2 w-full" :style="{ '--fill': simDaysFill }" />
                    </div>
                    <div class="rounded-2xl bg-[var(--color-accent-soft)] p-4 text-sm">
                        <p class="text-xs font-semibold text-[var(--color-accent)]">Perkiraan Bunga</p>
                        <p class="mt-1 text-2xl font-extrabold text-[var(--color-ink)]">
                            +<AnimatedNumber :value="simEstimatedInterest" prefix="VRp" :duration="350" />
                        </p>
                        <p class="mt-0.5 text-xs text-[var(--color-ink-muted)] tabular-nums">Total akhir perkiraan: {{ formatVrp(Number(simAmount) + simEstimatedInterest) }}</p>
                    </div>
                </div>
            </section>
        </div>

        <section v-if="dailyForecast.length > 0" class="mt-6 rounded-2xl border border-[var(--color-line)] bg-[var(--color-surface)] p-6">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 class="text-lg font-bold text-[var(--color-ink)]">Perkembangan Bunga per Hari (7 Hari)</h2>
                <span class="rounded-lg bg-[var(--color-brand-soft)] px-3 py-1 text-xs font-extrabold text-[var(--color-brand)] tabular-nums">
                    +{{ savings.daily_interest_label }} / hari
                </span>
            </div>
            <div class="mt-4">
                <GrowthChart
                    :labels="dailyForecast.map((d) => `H${d.day}`)"
                    :values="dailyForecast.map((d) => d.balance_amount)"
                    color="#0f5c5c"
                />
            </div>
            <div class="mt-4 overflow-x-auto">
                <table class="min-w-full divide-y divide-[var(--color-line)] text-left text-xs sm:text-sm">
                    <thead>
                        <tr class="text-xs font-semibold text-[var(--color-ink-muted)]">
                            <th class="py-2 pr-4">Hari</th>
                            <th class="py-2 pr-4">Tanggal</th>
                            <th class="py-2 pr-4">Bunga Mentah</th>
                            <th class="py-2 pr-4">Masuk Saldo</th>
                            <th class="py-2 pr-4">Akumulasi</th>
                            <th class="py-2">Saldo Akhir</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[var(--color-line)]">
                        <tr v-for="day in dailyForecast" :key="day.day">
                            <td class="whitespace-nowrap py-2.5 pr-4 font-bold tabular-nums">Hari {{ day.day }}</td>
                            <td class="whitespace-nowrap py-2.5 pr-4 text-[var(--color-ink-muted)] tabular-nums">{{ day.date_label }}</td>
                            <td class="whitespace-nowrap py-2.5 pr-4 text-[var(--color-ink-muted)] tabular-nums">+{{ day.raw_interest }}</td>
                            <td class="whitespace-nowrap py-2.5 pr-4 font-bold text-[var(--color-brand)] tabular-nums">+{{ day.interest_added_label }}</td>
                            <td class="whitespace-nowrap py-2.5 pr-4 tabular-nums">+{{ day.cumulative_interest_label }}</td>
                            <td class="whitespace-nowrap py-2.5 font-extrabold tabular-nums">{{ day.balance_label }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>

        <section class="mt-6 rounded-2xl border border-[var(--color-line)] bg-[var(--color-surface)] p-6">
            <h2 class="text-lg font-bold text-[var(--color-ink)]">Riwayat Bunga Tabungan</h2>
            <p class="mt-1 text-xs text-[var(--color-ink-muted)]">
                Sisa pecahan menunggu kapitalisasi: <strong class="tabular-nums">{{ savings.fractional_remainder }} VRp</strong>
            </p>
            <p v-if="accruals.data.length === 0" class="mt-4 text-sm text-[var(--color-ink-muted)]">
                Belum ada riwayat akrual bunga. Bunga dihitung setiap hari pukul 00:05 WIB atau saat kamu setor/tarik.
            </p>
            <div v-else class="mt-4 overflow-x-auto">
                <table class="min-w-full divide-y divide-[var(--color-line)] text-left text-sm">
                    <thead>
                        <tr class="text-xs font-semibold text-[var(--color-ink-muted)]">
                            <th class="py-2 pr-4">Periode</th>
                            <th class="py-2 pr-4">Saldo Pokok</th>
                            <th class="py-2 pr-4">Bunga Mentah</th>
                            <th class="py-2 pr-4">Bunga Masuk</th>
                            <th class="py-2">Sisa Pecahan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[var(--color-line)]">
                        <tr v-for="row in accruals.data" :key="row.id">
                            <td class="whitespace-nowrap py-3 pr-4 text-xs text-[var(--color-ink-muted)] tabular-nums">{{ row.period_label }}</td>
                            <td class="whitespace-nowrap py-3 pr-4 tabular-nums">{{ row.principal_label }}</td>
                            <td class="whitespace-nowrap py-3 pr-4 text-xs tabular-nums">{{ row.raw_interest }}</td>
                            <td class="whitespace-nowrap py-3 pr-4 font-bold text-[var(--color-brand)] tabular-nums">{{ row.interest_label }}</td>
                            <td class="whitespace-nowrap py-3 text-xs text-[var(--color-ink-muted)] tabular-nums">{{ row.remainder_after }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>
    </ChildLayout>
</template>
