<script setup>
import { ref, computed, onMounted, onUnmounted } from 'vue';
import { useForm } from '@inertiajs/vue3';
import ChildLayout from '@/Layouts/ChildLayout.vue';
import FinBankTabs from '@/Components/FinBankTabs.vue';
import LandmarkHeader from '@/Components/LandmarkHeader.vue';

const props = defineProps({
    wallet: { type: Object, required: true },
    allowChildDeposits: { type: Boolean, default: true },
    products: { type: Array, required: true },
    deposits: { type: Array, required: true },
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

const confirmOpen = ref(false);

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

const onKeydown = (e) => {
    if (e.key === 'Escape') confirmOpen.value = false;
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
            <h2 class="text-lg font-bold text-[var(--color-ink)]">Buka Deposito Baru</h2>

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
                        <input
                            id="deposit_amount"
                            v-model="form.amount"
                            type="number"
                            min="1"
                            step="1"
                            placeholder="Contoh: 100000"
                            required
                            class="mt-2 block min-h-[44px] w-full rounded-xl border border-[var(--color-line)] px-3.5 text-sm tabular-nums"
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
            <ul v-else class="mt-4 divide-y divide-[var(--color-line)]">
                <li v-for="dep in deposits" :key="dep.id" class="flex flex-wrap items-center justify-between gap-4 py-4">
                    <div>
                        <p class="text-sm font-extrabold text-[var(--color-ink)] tabular-nums">
                            {{ dep.principal_label }} · Tenor {{ dep.tenor_days }} hari ({{ dep.rate_percent }}% p.a.)
                        </p>
                        <p class="mt-0.5 text-xs text-[var(--color-ink-muted)] tabular-nums">
                            Dibuka: {{ dep.opened_at_label }} · Jatuh tempo: {{ dep.maturity_at_label }}
                        </p>
                        <p class="mt-1 text-xs font-semibold text-[var(--color-brand)] tabular-nums">
                            {{ dep.status === 'matured' ? `Bunga cair: ${dep.actual_interest_label}` : `Estimasi bunga: ${dep.projected_interest_label}` }}
                            · Total: {{ dep.total_payout_label }}
                        </p>
                    </div>
                    <span
                        class="rounded-md px-2.5 py-1 text-xs font-bold"
                        :class="
                            dep.status === 'active'
                                ? 'bg-[var(--color-parent-soft)] text-[var(--color-parent)]'
                                : 'bg-[var(--color-brand-soft)] text-[var(--color-brand)]'
                        "
                    >
                        {{ dep.status === 'active' ? 'Terkunci (Aktif)' : 'Sudah Jatuh Tempo' }}
                    </span>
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
                    Dana sebesar <strong class="text-[var(--color-ink)] tabular-nums">{{ formatVrp(form.amount) }}</strong> akan dikunci selama
                    <strong>{{ form.tenor_days }} hari</strong> dengan bunga <strong>{{ selectedProduct?.rate_percent }}% / tahun</strong>
                    (estimasi hasil total <strong class="text-[var(--color-brand)] tabular-nums">{{ formatVrp((Number(form.amount) || 0) + estimatedInterest) }}</strong>).
                    Dana tidak bisa ditarik sebelum jatuh tempo.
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
                        {{ form.processing ? 'Membuka...' : 'Ya, Kunci Dana Deposito' }}
                    </button>
                </div>
            </div>
        </div>
    </ChildLayout>
</template>
