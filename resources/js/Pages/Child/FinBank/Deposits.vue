<script setup>
import { ref, computed, onMounted, onUnmounted } from 'vue';
import { useForm } from '@inertiajs/vue3';
import ChildLayout from '@/Layouts/ChildLayout.vue';
import FinBankTabs from '@/Components/FinBankTabs.vue';
import LandmarkHeader from '@/Components/LandmarkHeader.vue';
import GrowthChart from '@/Components/GrowthChart.vue';
import MoneyInput from '@/Components/MoneyInput.vue';

const props = defineProps({
    wallet: { type: Object, required: true },
    allowChildDeposits: { type: Boolean, default: true },
    products: { type: Array, required: true },
    deposits: { type: Array, required: true },
    penaltyPercent: { type: Number, default: 3 },
    todayIso: { type: String, required: true },
    timezone: { type: String, default: 'Asia/Jakarta' },
});

const makeKey = () => {
    if (typeof window !== 'undefined' && window.crypto?.randomUUID) {
        return window.crypto.randomUUID();
    }
    return `idemp-${Date.now()}-${Math.random().toString(36).slice(2, 12)}`;
};

const form = useForm({
    tenor_days: props.products[2]?.tenor_days ?? props.products[0]?.tenor_days ?? 30,
    amount: '',
    idempotency_key: makeKey(),
});

const withdrawForm = useForm({});
const confirmOpen = ref(false);
const withdrawTarget = ref(null);
const expandedDepositId = ref(props.deposits[0]?.id ?? null);

const selectedProduct = computed(() =>
    props.products.find((p) => Number(p.tenor_days) === Number(form.tenor_days)) || null,
);

const formatVrp = (val) => {
    const n = Number(val);
    if (!Number.isFinite(n) || n <= 0) return 'VRp0';
    return 'VRp' + Math.trunc(n).toLocaleString('id-ID');
};

const estimatedInterest = computed(() => {
    if (!selectedProduct.value) return 0;
    const principal = Number(form.amount);
    if (!Number.isFinite(principal) || principal <= 0) return 0;
    const rate = Number(selectedProduct.value.annual_interest_rate);
    const days = Number(selectedProduct.value.tenor_days);
    return Math.floor((principal * rate * days) / 365 + 0.5);
});

const estimatedMaturityLabel = computed(() => {
    if (!selectedProduct.value) return '-';
    const dt = new Date(props.todayIso);
    dt.setDate(dt.getDate() + Number(selectedProduct.value.tenor_days));
    return dt.toLocaleDateString('id-ID', {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
        timeZone: props.timezone,
    });
});

const submit = () => {
    form.post(route('play.finbank.deposits.store'), {
        preserveScroll: true,
        onSuccess: () => {
            confirmOpen.value = false;
            form.amount = '';
            form.idempotency_key = makeKey();
        },
        onError: () => {
            confirmOpen.value = false;
        },
    });
};

const confirmEarlyWithdraw = () => {
    if (!withdrawTarget.value) return;
    withdrawForm.post(route('play.finbank.deposits.withdraw', withdrawTarget.value.id), {
        preserveScroll: true,
        onFinish: () => {
            withdrawTarget.value = null;
        },
    });
};

const toggleDaily = (id) => {
    expandedDepositId.value = expandedDepositId.value === id ? null : id;
};

const onKeydown = (e) => {
    if (e.key === 'Escape') {
        confirmOpen.value = false;
        withdrawTarget.value = null;
    }
};

onMounted(() => window.addEventListener('keydown', onKeydown));
onUnmounted(() => window.removeEventListener('keydown', onKeydown));
</script>

<template>
    <Head title="Deposito Berjangka" />
    <ChildLayout>
        <FinBankTabs />

        <LandmarkHeader
            title="Deposito Virtual"
            subtitle="Kunci VRp pada tenor pilihan untuk mendapat bunga simulasi lebih tinggi sampai jatuh tempo."
            eyebrow="FinBank · Deposito"
            image="/images/landmarks/finbank.jpg"
            accent="#1E3A5F"
            soft-bg="#e6eef7"
        >
            <template #aside>
                <div class="rounded-2xl border border-[#b7d9d9] bg-[var(--color-brand-soft)] px-4 py-2.5 text-right">
                    <p class="text-[11px] font-bold text-[var(--color-brand)]">Saldo Dompet</p>
                    <p class="text-base font-extrabold text-[var(--color-ink)] tabular-nums">{{ wallet.balance_label }}</p>
                </div>
            </template>
        </LandmarkHeader>

        <section class="mt-6 rounded-2xl border border-[var(--color-line)] bg-[var(--color-surface)] p-6">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 class="text-lg font-bold text-[var(--color-ink)]">Buka Deposito Baru</h2>
                <span class="rounded-full bg-[var(--color-accent-soft)] px-3 py-1 text-xs font-extrabold text-[var(--color-accent)]">
                    Bonus +40 XP setiap deposito baru
                </span>
            </div>

            <div v-if="!allowChildDeposits" class="mt-4 rounded-xl bg-[var(--color-danger-soft)] p-4 text-sm text-[var(--color-danger)]">
                Pembukaan deposito baru sedang dinonaktifkan oleh orang tuamu.
            </div>

            <form v-else class="mt-5 space-y-5" @submit.prevent="confirmOpen = true" novalidate>
                <fieldset>
                    <legend class="text-sm font-semibold text-[var(--color-ink)]">Pilih Tenor & Suku Bunga</legend>
                    <div class="mt-2 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                        <label
                            v-for="product in products"
                            :key="product.id"
                            :for="`tenor-${product.tenor_days}`"
                            class="flex flex-col rounded-xl border p-4 transition-colors focus-within:outline-2 focus-within:outline-[var(--color-brand)]"
                            :class="
                                Number(form.tenor_days) === product.tenor_days
                                    ? 'border-[var(--color-parent)] bg-[var(--color-parent-soft)]'
                                    : 'border-[var(--color-line)] bg-[var(--color-paper)] hover:bg-[var(--color-surface-muted)]'
                            "
                        >
                            <input
                                :id="`tenor-${product.tenor_days}`"
                                v-model="form.tenor_days"
                                type="radio"
                                :value="product.tenor_days"
                                class="sr-only"
                            />
                            <div class="flex flex-wrap items-center justify-between gap-1">
                                <span class="text-base font-extrabold text-[var(--color-ink)] tabular-nums">{{ product.tenor_days }} Hari</span>
                                <span
                                    v-if="product.is_family_custom"
                                    class="rounded-md bg-[var(--color-accent-soft)] px-2 py-0.5 text-[10px] font-bold text-[var(--color-accent)]"
                                >
                                    Keluarga
                                </span>
                            </div>
                            <span class="mt-0.5 text-xs font-semibold text-[var(--color-ink-muted)]">{{ product.name }}</span>
                            <span class="mt-1 text-sm font-bold text-[var(--color-parent)] tabular-nums">{{ product.rate_percent }}% / tahun</span>
                            <span class="mt-1 text-xs text-[var(--color-ink-muted)]">Min. {{ product.min_amount_label }}</span>
                        </label>
                    </div>
                </fieldset>

                <div class="grid gap-5 md:grid-cols-2">
                    <div>
                        <label for="deposit_amount" class="block text-sm font-semibold">Nominal Deposito (VRp)</label>
                        <div class="mt-1.5 flex flex-wrap gap-1.5">
                            <button v-for="preset in [25000, 50000, 100000]" :key="preset" type="button" class="min-h-[32px] rounded-lg border border-[var(--color-line)] bg-[var(--color-paper)] px-2.5 text-xs font-bold tabular-nums hover:border-[var(--color-parent)]" @click="form.amount = preset">
                                {{ formatVrp(preset) }}
                            </button>
                            <button v-if="wallet.balance > 0" type="button" class="min-h-[32px] rounded-lg border border-[var(--color-parent)] bg-[var(--color-parent-soft)] px-2.5 text-xs font-bold text-[var(--color-parent)]" @click="form.amount = wallet.balance">
                                Semua Saldo
                            </button>
                        </div>
                        <MoneyInput
                            id="deposit_amount"
                            v-model="form.amount"
                            placeholder="Contoh: 100.000"
                            required
                            input-class="mt-2 block min-h-[44px] w-full rounded-xl border border-[var(--color-line)] bg-white px-3.5 text-sm tabular-nums"
                        />
                        <p v-if="form.errors.amount" role="alert" class="mt-1 text-xs font-medium text-[var(--color-danger)]">
                            {{ form.errors.amount }}
                        </p>
                        <p v-if="form.errors.tenor_days" role="alert" class="mt-1 text-xs font-medium text-[var(--color-danger)]">
                            {{ form.errors.tenor_days }}
                        </p>
                    </div>

                    <div class="rounded-xl bg-[var(--color-accent-soft)] p-4 text-sm">
                        <p class="font-bold text-[var(--color-accent)]">Perkiraan Hasil (Simple Interest ACT/365)</p>
                        <dl class="mt-2 space-y-1 text-xs">
                            <div class="flex justify-between">
                                <dt class="text-[var(--color-ink-muted)]">Suku bunga snapshot:</dt>
                                <dd class="font-bold tabular-nums">{{ selectedProduct?.rate_percent ?? 0 }}% / tahun</dd>
                            </div>
                            <div class="flex justify-between">
                                <dt class="text-[var(--color-ink-muted)]">Perkiraan jatuh tempo:</dt>
                                <dd class="font-bold tabular-nums">{{ estimatedMaturityLabel }}</dd>
                            </div>
                            <div class="flex justify-between">
                                <dt class="text-[var(--color-ink-muted)]">Estimasi bunga:</dt>
                                <dd class="font-bold text-[var(--color-brand)] tabular-nums">{{ formatVrp(estimatedInterest) }}</dd>
                            </div>
                            <div class="flex justify-between border-t border-[#ebd3a5] pt-1.5 text-sm">
                                <dt class="font-semibold">Total diterima nanti:</dt>
                                <dd class="font-extrabold tabular-nums">{{ formatVrp((Number(form.amount) || 0) + estimatedInterest) }}</dd>
                            </div>
                        </dl>
                    </div>
                </div>

                <button
                    type="submit"
                    :disabled="form.processing || !form.amount"
                    class="inline-flex min-h-[48px] items-center justify-center rounded-xl bg-[var(--color-parent)] px-6 text-sm font-bold text-white hover:bg-[var(--color-parent-hover)] disabled:opacity-60"
                >
                    Lanjut ke Konfirmasi Deposito
                </button>
            </form>
        </section>

        <section class="mt-6 rounded-2xl border border-[var(--color-line)] bg-[var(--color-surface)] p-6">
            <h2 class="text-lg font-bold text-[var(--color-ink)]">Daftar Deposito Saya ({{ deposits.length }})</h2>
            <p v-if="deposits.length === 0" class="mt-3 text-sm text-[var(--color-ink-muted)]">
                Kamu belum memiliki deposito aktif maupun riwayat jatuh tempo.
            </p>
            <ul v-else class="mt-4 space-y-4">
                <li v-for="dep in deposits" :key="dep.id" class="rounded-2xl border border-[var(--color-line)] bg-[var(--color-paper)] p-4">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="text-sm font-extrabold text-[var(--color-ink)] tabular-nums">
                                {{ dep.principal_label }} · Tenor {{ dep.tenor_days }} hari
                                <span v-if="dep.status === 'withdrawn_early'" class="text-[var(--color-danger)]">
                                    ({{ dep.rate_percent }}% → {{ dep.early_rate_applied_percent }}% p.a.)
                                </span>
                                <span v-else>({{ dep.rate_percent }}% p.a.)</span>
                            </p>
                            <p class="mt-0.5 text-xs text-[var(--color-ink-muted)] tabular-nums">
                                Dibuka: {{ dep.opened_at_label }} · Jatuh tempo: {{ dep.maturity_at_label }}
                            </p>
                        </div>
                        <span
                            class="shrink-0 rounded-md px-2.5 py-1 text-xs font-bold"
                            :class="
                                dep.status === 'active'
                                    ? 'bg-[var(--color-parent-soft)] text-[var(--color-parent)]'
                                    : dep.status === 'withdrawn_early'
                                      ? 'bg-[var(--color-danger-soft)] text-[var(--color-danger)]'
                                      : 'bg-[var(--color-brand-soft)] text-[var(--color-brand)]'
                            "
                        >
                            {{
                                dep.status === 'active'
                                    ? `Aktif · Hari ${dep.elapsed_days}/${dep.tenor_days}`
                                    : dep.status === 'withdrawn_early'
                                      ? 'Cair Lebih Awal'
                                      : 'Sudah Jatuh Tempo'
                            }}
                        </span>
                    </div>

                    <div class="mt-3 flex items-center gap-3">
                        <div class="h-2.5 flex-1 overflow-hidden rounded-full bg-[var(--color-surface-muted)]">
                            <div
                                class="fq-progress h-full rounded-full"
                                :class="dep.status === 'withdrawn_early' ? 'bg-[var(--color-danger)]' : 'bg-[var(--color-brand)]'"
                                :style="{ width: `${dep.progress_percent}%` }"
                            />
                        </div>
                        <span class="text-xs font-bold text-[var(--color-ink-muted)] tabular-nums">{{ dep.progress_percent }}%</span>
                    </div>

                    <div class="mt-3 grid gap-2.5 sm:grid-cols-3">
                        <div class="rounded-xl bg-white p-3">
                            <p class="text-[11px] font-semibold text-[var(--color-ink-muted)]">Bunga per Hari</p>
                            <p class="mt-0.5 text-sm font-extrabold text-[var(--color-brand)] tabular-nums">+{{ dep.daily_interest_label }}</p>
                        </div>
                        <div class="rounded-xl bg-white p-3">
                            <p class="text-[11px] font-semibold text-[var(--color-ink-muted)]">
                                {{ dep.status === 'active' ? `Akumulasi (${dep.elapsed_days} hari)` : 'Bunga Diterima' }}
                            </p>
                            <p class="mt-0.5 text-sm font-extrabold text-[var(--color-ink)] tabular-nums">
                                {{ dep.status === 'active' ? dep.accrued_so_far_label : dep.actual_interest_label }}
                            </p>
                        </div>
                        <div class="rounded-xl bg-white p-3">
                            <p class="text-[11px] font-semibold text-[var(--color-ink-muted)]">
                                {{ dep.status === 'active' ? 'Estimasi Jatuh Tempo' : 'Total Cair' }}
                            </p>
                            <p class="mt-0.5 text-sm font-extrabold text-[var(--color-parent)] tabular-nums">{{ dep.total_payout_label }}</p>
                        </div>
                    </div>

                    <div class="mt-3 flex flex-wrap items-center justify-between gap-2">
                        <button
                            type="button"
                            class="inline-flex min-h-[36px] items-center rounded-lg border border-[var(--color-line)] bg-white px-3 text-xs font-bold text-[var(--color-ink)] hover:bg-[var(--color-surface-muted)]"
                            @click="toggleDaily(dep.id)"
                        >
                            {{ expandedDepositId === dep.id ? 'Tutup Perkembangan Harian' : 'Lihat Perkembangan Harian' }}
                        </button>

                        <button
                            v-if="dep.can_withdraw_early"
                            type="button"
                            class="inline-flex min-h-[36px] items-center rounded-lg bg-[var(--color-danger-soft)] px-3.5 text-xs font-bold text-[var(--color-danger)] hover:bg-[#f9dbe0]"
                            @click="withdrawTarget = dep"
                        >
                            Cairkan Lebih Awal ({{ dep.early_rate_percent }}% p.a.)
                        </button>
                    </div>

                    <div v-if="expandedDepositId === dep.id" class="mt-3 space-y-3 overflow-x-auto rounded-xl border border-[var(--color-line)] bg-white p-3">
                        <GrowthChart
                            :labels="dep.daily_rows.map((r) => `H${r.day}`)"
                            :values="dep.daily_rows.map((r) => r.total_balance_amount)"
                            color="#1e3a5f"
                        />
                        <table class="min-w-full divide-y divide-[var(--color-line)] text-left text-xs">
                            <thead>
                                <tr class="font-semibold text-[var(--color-ink-muted)]">
                                    <th class="py-1.5 pr-3">Hari</th>
                                    <th class="py-1.5 pr-3">Tanggal</th>
                                    <th class="py-1.5 pr-3">Bunga/Hari</th>
                                    <th class="py-1.5 pr-3">Akumulasi Bunga</th>
                                    <th class="py-1.5">Total Saldo</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-[var(--color-line)]">
                                <tr
                                    v-for="row in dep.daily_rows"
                                    :key="`${dep.id}-${row.day}`"
                                    :class="row.is_elapsed ? 'bg-[var(--color-brand-soft)]/45 font-semibold' : ''"
                                >
                                    <td class="whitespace-nowrap py-1.5 pr-3 tabular-nums">Hari {{ row.day }}</td>
                                    <td class="whitespace-nowrap py-1.5 pr-3 text-[var(--color-ink-muted)] tabular-nums">{{ row.date_label }}</td>
                                    <td class="whitespace-nowrap py-1.5 pr-3 text-[var(--color-brand)] tabular-nums">+{{ row.daily_interest_label }}</td>
                                    <td class="whitespace-nowrap py-1.5 pr-3 tabular-nums">{{ row.cumulative_interest_label }}</td>
                                    <td class="whitespace-nowrap py-1.5 font-bold tabular-nums">{{ row.total_balance_label }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </li>
            </ul>
        </section>

        <div
            v-if="confirmOpen"
            role="dialog"
            aria-modal="true"
            aria-labelledby="confirm-deposit-title"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4"
        >
            <div class="w-full max-w-md rounded-2xl border border-[var(--color-line)] bg-[var(--color-surface)] p-6">
                <h3 id="confirm-deposit-title" class="text-lg font-bold text-[var(--color-ink)]">Konfirmasi Buka Deposito</h3>
                <p class="mt-2 text-sm text-[var(--color-ink-muted)]">
                    Dana sebesar <strong class="text-[var(--color-ink)] tabular-nums">{{ formatVrp(form.amount) }}</strong> akan disimpan selama
                    <strong>{{ form.tenor_days }} hari</strong> dengan bunga <strong>{{ selectedProduct?.rate_percent }}% / tahun</strong>
                    (estimasi hasil total <strong class="text-[var(--color-brand)] tabular-nums">{{ formatVrp((Number(form.amount) || 0) + estimatedInterest) }}</strong>).
                    Jika dicairkan sebelum jatuh tempo, suku bunga turun <strong>{{ penaltyPercent }}% p.a.</strong> ({{ selectedProduct?.rate_percent }}% → {{ selectedProduct?.early_rate_percent }}% p.a.).
                </p>
                <div class="mt-6 flex justify-end gap-2.5">
                    <button
                        type="button"
                        class="inline-flex min-h-[44px] items-center rounded-xl border border-[var(--color-line)] px-4 text-sm font-semibold"
                        @click="confirmOpen = false"
                    >
                        Batal
                    </button>
                    <button
                        type="button"
                        :disabled="form.processing"
                        class="inline-flex min-h-[44px] items-center rounded-xl bg-[var(--color-parent)] px-5 text-sm font-bold text-white disabled:opacity-60"
                        @click="submit"
                    >
                        {{ form.processing ? 'Membuka...' : 'Ya, Buka Deposito' }}
                    </button>
                </div>
            </div>
        </div>

        <div
            v-if="withdrawTarget"
            role="dialog"
            aria-modal="true"
            aria-labelledby="confirm-early-withdraw-title"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4"
        >
            <div class="w-full max-w-md rounded-2xl border border-[var(--color-line)] bg-[var(--color-surface)] p-6">
                <h3 id="confirm-early-withdraw-title" class="text-lg font-bold text-[var(--color-ink)]">Konfirmasi Cairkan Lebih Awal</h3>
                <p class="mt-2 text-sm text-[var(--color-ink-muted)]">
                    Karena belum jatuh tempo, bunga deposito turun <strong>{{ penaltyPercent }}% p.a.</strong>
                </p>
                <dl class="mt-4 space-y-1.5 rounded-xl bg-[var(--color-paper)] p-4 text-xs">
                    <div class="flex justify-between">
                        <dt class="text-[var(--color-ink-muted)]">Pokok deposito:</dt>
                        <dd class="font-bold tabular-nums">{{ withdrawTarget.principal_label }}</dd>
                    </div>
                    <div class="flex justify-between">
                        <dt class="text-[var(--color-ink-muted)]">Lama berjalan:</dt>
                        <dd class="font-bold tabular-nums">{{ withdrawTarget.elapsed_days }} / {{ withdrawTarget.tenor_days }} hari</dd>
                    </div>
                    <div class="flex justify-between">
                        <dt class="text-[var(--color-ink-muted)]">Perubahan bunga:</dt>
                        <dd class="font-bold text-[var(--color-danger)] tabular-nums">
                            {{ withdrawTarget.rate_percent }}% → {{ withdrawTarget.early_rate_percent }}% p.a.
                        </dd>
                    </div>
                    <div class="flex justify-between">
                        <dt class="text-[var(--color-ink-muted)]">Bunga diterima:</dt>
                        <dd class="font-bold text-[var(--color-brand)] tabular-nums">{{ withdrawTarget.early_interest_label }}</dd>
                    </div>
                    <div class="flex justify-between border-t border-[var(--color-line)] pt-2 text-sm">
                        <dt class="font-bold">Total masuk Dompet:</dt>
                        <dd class="font-extrabold text-[var(--color-ink)] tabular-nums">{{ withdrawTarget.early_total_payout_label }}</dd>
                    </div>
                </dl>
                <div class="mt-6 flex justify-end gap-2.5">
                    <button
                        type="button"
                        class="inline-flex min-h-[44px] items-center rounded-xl border border-[var(--color-line)] px-4 text-sm font-semibold"
                        @click="withdrawTarget = null"
                    >
                        Batal
                    </button>
                    <button
                        type="button"
                        :disabled="withdrawForm.processing"
                        class="inline-flex min-h-[44px] items-center rounded-xl bg-[var(--color-danger)] px-5 text-sm font-bold text-white disabled:opacity-60"
                        @click="confirmEarlyWithdraw"
                    >
                        {{ withdrawForm.processing ? 'Mencairkan...' : 'Ya, Cairkan Sekarang' }}
                    </button>
                </div>
            </div>
        </div>
    </ChildLayout>
</template>
