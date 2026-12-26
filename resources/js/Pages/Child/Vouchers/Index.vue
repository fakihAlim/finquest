<script setup>
import { ref, computed } from 'vue';
import { useForm } from '@inertiajs/vue3';
import ChildLayout from '@/Layouts/ChildLayout.vue';
import LandmarkHeader from '@/Components/LandmarkHeader.vue';
import AnimatedNumber from '@/Components/AnimatedNumber.vue';
import ConfettiBurst from '@/Components/ConfettiBurst.vue';

const props = defineProps({
    xp: { type: Object, required: true },
    rate: { type: Object, required: true },
    wallet: { type: Object, required: true },
    history: { type: Object, required: true },
});

const makeKey = () => {
    if (typeof window !== 'undefined' && window.crypto?.randomUUID) {
        return window.crypto.randomUUID();
    }
    return `idemp-${Date.now()}-${Math.random().toString(36).slice(2, 12)}`;
};

const form = useForm({
    xp_amount: props.xp.max_redeemable_xp >= 100 ? 100 : '',
    idempotency_key: makeKey(),
});

const burstTick = ref(0);
const presets = [100, 200, 500, 1000];

const parsedXp = computed(() => Math.trunc(Number(form.xp_amount) || 0));
const isValidMultiple = computed(
    () => parsedXp.value >= props.rate.xp_step && parsedXp.value % props.rate.xp_step === 0 && parsedXp.value <= props.xp.available_xp,
);
const estimatedVrp = computed(() =>
    parsedXp.value >= props.rate.xp_step
        ? Math.floor(parsedXp.value / props.rate.xp_step) * props.rate.vrp_per_step
        : 0,
);

const submit = () => {
    form.post(route('play.vouchers.redeem'), {
        preserveScroll: true,
        onSuccess: () => {
            burstTick.value += 1;
            form.idempotency_key = makeKey();
            form.xp_amount = props.xp.max_redeemable_xp >= 100 ? 100 : '';
        },
    });
};
</script>

<template>
    <Head title="Tukar XP ke Voucher" />
    <ChildLayout>
        <ConfettiBurst :trigger="burstTick" :count="38" />

        <LandmarkHeader
            title="Tukar XP ke Voucher VRp"
            :subtitle="`Kurs tetap ${rate.xp_step} XP = ${rate.vrp_per_step_label} (kelipatan ${rate.xp_step} XP). Level & peringkatmu tidak pernah turun!`"
            eyebrow="Voucher Saldo"
            image="/images/landmarks/achievement-hall.jpg"
            accent="#9A5B06"
            soft-bg="#fcf0d8"
        >
            <div class="grid gap-4 sm:grid-cols-3">
                <div class="fq-card fq-pop rounded-2xl bg-[var(--color-accent-soft)] p-4" style="--d: 50ms">
                    <p class="text-xs font-semibold text-[var(--color-accent)]">XP Bisa Ditukar</p>
                    <p class="mt-1 text-2xl font-extrabold text-[var(--color-ink)]">
                        <AnimatedNumber :value="xp.available_xp" suffix=" XP" />
                    </p>
                </div>
                <div class="fq-card fq-pop rounded-2xl bg-[var(--color-brand-soft)] p-4" style="--d: 100ms">
                    <p class="text-xs font-semibold text-[var(--color-brand)]">Saldo Dompet Saat Ini</p>
                    <p class="mt-1 text-2xl font-extrabold text-[var(--color-ink)] tabular-nums">{{ wallet.balance_label }}</p>
                </div>
                <div class="fq-card fq-pop rounded-2xl bg-[var(--color-parent-soft)] p-4" style="--d: 150ms">
                    <p class="text-xs font-semibold text-[var(--color-parent)]">XP Total (Tetap Aman)</p>
                    <p class="mt-1 text-xl font-extrabold text-[var(--color-ink)] tabular-nums">
                        Lv {{ xp.current_level }} · {{ xp.total_xp }} XP
                    </p>
                    <p class="text-[11px] text-[var(--color-ink-muted)] tabular-nums">Sudah ditukar: {{ xp.spent_xp }} XP</p>
                </div>
            </div>
        </LandmarkHeader>

        <section class="fq-enter mt-6 rounded-3xl border border-[var(--color-line)] bg-white/95 p-6 shadow-sm sm:p-7" style="--d: 80ms">
            <h2 class="text-lg font-extrabold text-[var(--color-ink)]">Formulir Penukaran</h2>
            <p class="mt-1 text-xs text-[var(--color-ink-muted)] tabular-nums">
                {{ rate.xp_step }} XP = {{ rate.vrp_per_step_label }} (kelipatan {{ rate.xp_step }} XP).
            </p>

            <div class="mt-4 flex flex-wrap gap-2">
                <button
                    v-for="preset in presets"
                    :key="preset"
                    type="button"
                    :disabled="xp.available_xp < preset"
                    class="fq-btn min-h-[38px] rounded-xl border px-3 text-xs font-bold tabular-nums transition-all disabled:opacity-45"
                    :class="
                        Number(form.xp_amount) === preset
                            ? 'border-[var(--color-accent)] bg-[var(--color-accent)] text-white'
                            : 'border-[var(--color-line)] bg-[var(--color-paper)] text-[var(--color-ink)] hover:border-[var(--color-accent)]'
                    "
                    @click="form.xp_amount = preset"
                >
                    {{ preset }} XP
                </button>
                <button
                    v-if="xp.max_redeemable_xp >= rate.xp_step"
                    type="button"
                    class="fq-btn min-h-[38px] rounded-xl border border-[var(--color-brand)] bg-[var(--color-brand-soft)] px-3 text-xs font-bold text-[var(--color-brand)] tabular-nums"
                    @click="form.xp_amount = xp.max_redeemable_xp"
                >
                    Maksimal ({{ xp.max_redeemable_xp }} XP)
                </button>
            </div>

            <form class="mt-5 grid gap-5 md:grid-cols-12 md:items-end" @submit.prevent="submit" novalidate>
                <div class="md:col-span-5">
                    <label for="xp_amount" class="block text-sm font-semibold">Jumlah XP Ditukar</label>
                    <input
                        id="xp_amount"
                        v-model="form.xp_amount"
                        type="number"
                        :min="rate.xp_step"
                        :step="rate.xp_step"
                        :max="xp.max_redeemable_xp || rate.xp_step"
                        required
                        class="mt-1.5 block min-h-[46px] w-full rounded-xl border border-[var(--color-line)] px-3.5 text-sm font-bold tabular-nums"
                    />
                    <p v-if="form.errors.xp_amount" role="alert" class="mt-1 text-xs font-medium text-[var(--color-danger)]">
                        {{ form.errors.xp_amount }}
                    </p>
                </div>

                <div class="rounded-2xl bg-[var(--color-accent-soft)] px-4 py-3 text-center md:col-span-4">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-[var(--color-accent)]">Saldo VRp Diterima</p>
                    <p class="mt-0.5 text-2xl font-extrabold text-[var(--color-ink)]">
                        <AnimatedNumber :value="estimatedVrp" prefix="VRp" :duration="300" />
                    </p>
                </div>

                <div class="md:col-span-3">
                    <button
                        type="submit"
                        :disabled="form.processing || !isValidMultiple"
                        class="fq-btn inline-flex min-h-[48px] w-full items-center justify-center rounded-xl bg-[var(--color-brand)] px-5 text-sm font-bold text-white hover:bg-[var(--color-brand-hover)] disabled:opacity-50"
                        :class="isValidMultiple && !form.processing ? 'fq-pulse-teal' : ''"
                    >
                        {{ form.processing ? 'Menukar...' : 'Tukar Sekarang →' }}
                    </button>
                </div>
            </form>

            <p v-if="xp.available_xp < rate.xp_step" class="mt-4 rounded-xl bg-[var(--color-paper)] p-3 text-xs font-medium text-[var(--color-ink-muted)]">
                XP kamu belum cukup 100 XP untuk ditukar. Yuk selesaikan misi harian atau pelajaran baru di menu
                <Link :href="route('play.quests.index')" class="font-bold text-[var(--color-brand)] hover:underline">Misi</Link>!
            </p>
        </section>

        <section class="fq-enter mt-6 rounded-3xl border border-[var(--color-line)] bg-white/95 p-6 shadow-sm" style="--d: 140ms">
            <h2 class="text-lg font-bold text-[var(--color-ink)]">Riwayat Voucher Ditukar</h2>

            <p v-if="history.data.length === 0" class="mt-4 text-sm text-[var(--color-ink-muted)]">
                Belum ada voucher yang ditukar. Kumpulkan minimal 100 XP untuk menukar voucher pertamamu.
            </p>

            <ul v-else class="mt-4 divide-y divide-[var(--color-line)] text-sm">
                <li v-for="item in history.data" :key="item.id" class="flex flex-wrap items-center justify-between gap-3 py-3">
                    <div>
                        <p class="font-extrabold text-[var(--color-ink)] tabular-nums">{{ item.voucher_code }}</p>
                        <p class="text-xs text-[var(--color-ink-muted)] tabular-nums">{{ item.xp_spent }} XP · {{ item.created_at_label }}</p>
                    </div>
                    <span class="rounded-lg bg-[var(--color-brand-soft)] px-3 py-1 text-xs font-extrabold text-[var(--color-brand)] tabular-nums">
                        +{{ item.vrp_label }}
                    </span>
                </li>
            </ul>
        </section>
    </ChildLayout>
</template>
