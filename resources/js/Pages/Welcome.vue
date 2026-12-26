<script setup>
import { ref, computed } from 'vue';
import GuestLayout from '@/Layouts/GuestLayout.vue';
import AnimatedNumber from '@/Components/AnimatedNumber.vue';

const savedAmount = ref(100000);
const days = ref(30);
const mode = ref('savings'); // 'savings' (3%) | 'deposit' (5%)
const droppingCoin = ref(0);
const coinBadge = ref('');

const rate = computed(() => (mode.value === 'deposit' ? 0.05 : 0.03));
const rateLabel = computed(() => (mode.value === 'deposit' ? '5%' : '3%'));
const maxJar = 500000;
const fillPercent = computed(() => Math.min(94, Math.max(12, Math.round((savedAmount.value / maxJar) * 100))));

const interestEarned = computed(() => Math.round((savedAmount.value * rate.value * days.value) / 365));
const projectedTotal = computed(() => savedAmount.value + interestEarned.value);
const daysFill = computed(() => `${((days.value - 7) / (90 - 7)) * 100}%`);

const addCoin = (amount) => {
    savedAmount.value = Math.min(maxJar, savedAmount.value + amount);
    coinBadge.value = `+${(amount / 1000).toFixed(0)}rb`;
    droppingCoin.value += 1;
};

const resetJar = () => {
    savedAmount.value = 50000;
    days.value = 30;
    coinBadge.value = '';
};

const roles = [
    {
        title: 'Orang Tua (Family Admin)',
        desc: 'Daftar tanpa verifikasi email, buat kode keluarga, atur uang saku otomatis, dan buat target hadiah nyata bersama anak.',
        color: 'var(--color-parent)',
        soft: 'var(--color-parent-soft)',
        cta: 'Mulai sebagai Orang Tua',
        href: 'register',
    },
    {
        title: 'Anak (Pemain)',
        desc: 'Masuk dengan Kode Keluarga, username, dan PIN untuk menjelajahi kota, menabung berbunga, belajar, kuis, dan kumpulkan badge.',
        color: 'var(--color-brand)',
        soft: 'var(--color-brand-soft)',
        cta: 'Masuk sebagai Anak',
        href: 'child.login',
    },
];
</script>

<template>
    <Head title="Simulasi Literasi Keuangan Keluarga" />
    <GuestLayout full-viewport>
        <section class="grid gap-6 lg:grid-cols-12 lg:items-center lg:gap-8">
            <div class="lg:col-span-6">
                <span class="fq-pop inline-flex items-center gap-2 rounded-full border border-[#b7d9d9] bg-[var(--color-brand-soft)] px-3.5 py-1 text-xs font-bold text-[var(--color-brand)]">
                    <span class="fq-sparkle inline-block h-2 w-2 rounded-full bg-[var(--color-brand)]" aria-hidden="true" />
                    Dunia Belajar Keuangan Keluarga · VRp Simulasi
                </span>

                <h1
                    class="fq-enter mt-4 text-3xl font-extrabold leading-tight tracking-tight text-[var(--color-ink)] sm:text-4xl"
                    style="--d: 80ms"
                >
                    Belajar mengelola uang saku, tabungan, dan deposito dalam ruang keluarga yang aman.
                </h1>
                <p
                    class="fq-enter mt-3 max-w-xl text-sm leading-relaxed text-[var(--color-ink-muted)] sm:text-base"
                    style="--d: 160ms"
                >
                    FinQuest Kids membantu anak usia 11 sampai 13 tahun mempraktikkan keputusan keuangan menggunakan Virtual Rupiah (VRp), didampingi penuh oleh orang tua.
                </p>

                <div class="fq-enter mt-6 flex flex-col gap-3 sm:flex-row" style="--d: 240ms">
                    <Link
                        :href="route('register')"
                        class="fq-btn fq-pulse-teal inline-flex min-h-[48px] items-center justify-center gap-2 rounded-2xl bg-[var(--color-brand)] px-6 text-sm font-bold text-white hover:bg-[var(--color-brand-hover)]"
                    >
                        <span>Buat Dunia Keluarga</span>
                        <span aria-hidden="true">→</span>
                    </Link>
                    <Link
                        :href="route('child.login')"
                        class="fq-btn inline-flex min-h-[48px] items-center justify-center rounded-2xl border border-[var(--color-line)] bg-[var(--color-surface)] px-6 text-sm font-bold text-[var(--color-ink)] hover:bg-[var(--color-surface-muted)]"
                    >
                        Masuk dengan Kode Keluarga
                    </Link>
                </div>

                <div class="fq-enter mt-6 hidden gap-3 sm:grid sm:grid-cols-2" style="--d: 320ms">
                    <Link
                        v-for="role in roles"
                        :key="role.title"
                        :href="route(role.href)"
                        class="fq-card group rounded-2xl border border-[var(--color-line)] bg-[var(--color-surface)] p-4 hover:border-[var(--color-brand)]"
                    >
                        <span
                            class="inline-flex rounded-lg px-2.5 py-0.5 text-[11px] font-bold"
                            :style="{ backgroundColor: role.soft, color: role.color }"
                        >
                            {{ role.title }}
                        </span>
                        <p class="mt-2 line-clamp-2 text-xs leading-relaxed text-[var(--color-ink-muted)]">{{ role.desc }}</p>
                    </Link>
                </div>
            </div>

            <!-- Interactive Live Savings Jar Playground -->
            <div class="fq-enter relative lg:col-span-6" style="--d: 180ms">
                <div class="relative overflow-hidden rounded-3xl border border-[var(--color-line)] bg-[var(--color-surface)] p-6 shadow-md sm:p-7">
                    <div class="pointer-events-none absolute -right-10 -top-10 h-32 w-32 rounded-full bg-[var(--color-brand-soft)] opacity-70" aria-hidden="true" />
                    <div class="pointer-events-none absolute -bottom-10 -left-10 h-28 w-28 rounded-full bg-[var(--color-accent-soft)] opacity-70" aria-hidden="true" />

                    <div class="relative flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <p class="text-xs font-bold uppercase tracking-wider text-[var(--color-brand)]">Coba Simulasi Langsung</p>
                            <h2 class="text-lg font-extrabold text-[var(--color-ink)]">Celengan Pintar VRp</h2>
                        </div>
                        <div class="inline-flex rounded-xl border border-[var(--color-line)] bg-[var(--color-paper)] p-1 text-xs font-bold">
                            <button
                                type="button"
                                class="rounded-lg px-3 py-1.5 transition-all"
                                :class="mode === 'savings' ? 'bg-[var(--color-brand)] text-white shadow-sm' : 'text-[var(--color-ink-muted)] hover:text-[var(--color-ink)]'"
                                @click="mode = 'savings'"
                            >
                                Tabungan 3%
                            </button>
                            <button
                                type="button"
                                class="rounded-lg px-3 py-1.5 transition-all"
                                :class="mode === 'deposit' ? 'bg-[var(--color-parent)] text-white shadow-sm' : 'text-[var(--color-ink-muted)] hover:text-[var(--color-ink)]'"
                                @click="mode = 'deposit'"
                            >
                                Deposito 5%
                            </button>
                        </div>
                    </div>

                    <div class="relative mt-5 grid items-center gap-5 sm:grid-cols-12">
                        <!-- Animated SVG Jar -->
                        <div class="relative flex flex-col items-center sm:col-span-5">
                            <span
                                v-if="droppingCoin > 0"
                                :key="droppingCoin"
                                class="fq-pop absolute -top-2 z-10 rounded-full bg-[var(--color-accent)] px-2.5 py-0.5 text-xs font-extrabold text-white shadow"
                            >
                                {{ coinBadge }}
                            </span>
                            <svg viewBox="0 0 140 165" class="fq-float h-40 w-36" role="img" aria-label="Ilustrasi celengan kaca terisi VRp">
                                <defs>
                                    <clipPath id="jarClip">
                                        <rect x="24" y="42" width="92" height="106" rx="22" />
                                    </clipPath>
                                </defs>
                                <!-- Tutup -->
                                <rect x="40" y="18" width="60" height="18" rx="6" :fill="mode === 'deposit' ? '#1e3a5f' : '#0f5c5c'" />
                                <rect x="48" y="34" width="44" height="10" rx="3" fill="#d9d3c5" />
                                <!-- Badan toples -->
                                <rect x="24" y="42" width="92" height="106" rx="22" fill="#f7f5ef" stroke="#c9c2b2" stroke-width="4" />
                                <!-- Cairan koin naik halus -->
                                <g clip-path="url(#jarClip)">
                                    <rect
                                        x="20"
                                        :y="148 - fillPercent"
                                        width="100"
                                        :height="fillPercent + 10"
                                        :fill="mode === 'deposit' ? '#dce8f6' : '#cbe5e5'"
                                        style="transition: y 0.65s cubic-bezier(0.22, 1, 0.36, 1), height 0.65s cubic-bezier(0.22, 1, 0.36, 1);"
                                    />
                                    <rect
                                        x="20"
                                        :y="148 - fillPercent"
                                        width="100"
                                        height="8"
                                        :fill="mode === 'deposit' ? '#1e3a5f' : '#0f5c5c'"
                                        opacity="0.22"
                                        class="fq-wave"
                                        style="transition: y 0.65s cubic-bezier(0.22, 1, 0.36, 1);"
                                    />
                                    <!-- Koin mengambang di dalam toples -->
                                    <circle cx="52" :cy="Math.min(132, 160 - fillPercent * 0.45)" r="10" fill="#d9921c" stroke="#9a5b06" stroke-width="2" style="transition: cy 0.55s ease;" />
                                    <circle cx="76" :cy="Math.min(135, 164 - fillPercent * 0.55)" r="11" fill="#f5c24b" stroke="#9a5b06" stroke-width="2" style="transition: cy 0.55s ease;" />
                                    <circle cx="95" :cy="Math.min(130, 156 - fillPercent * 0.35)" r="9" fill="#d9921c" stroke="#9a5b06" stroke-width="2" style="transition: cy 0.55s ease;" />
                                </g>
                                <!-- Kilau kaca -->
                                <rect x="36" y="56" width="8" height="58" rx="4" fill="#ffffff" opacity="0.72" />
                            </svg>
                        </div>

                        <!-- Kontrol interaktif -->
                        <div class="relative space-y-4 sm:col-span-7">
                            <div class="rounded-2xl bg-[var(--color-paper)] p-4">
                                <p class="text-xs font-semibold text-[var(--color-ink-muted)]">Estimasi Total Setelah {{ days }} Hari ({{ rateLabel }}/thn)</p>
                                <p class="mt-1 text-2xl font-extrabold text-[var(--color-ink)]">
                                    <AnimatedNumber :value="projectedTotal" prefix="VRp" :duration="450" />
                                </p>
                                <p class="mt-0.5 text-xs font-bold text-[var(--color-brand)]">
                                    Modal <AnimatedNumber :value="savedAmount" prefix="VRp" :duration="350" />
                                    · Bunga +<AnimatedNumber :value="interestEarned" prefix="VRp" :duration="350" />
                                </p>
                            </div>

                            <div>
                                <div class="flex justify-between text-xs font-semibold text-[var(--color-ink-muted)]">
                                    <label for="welcome-days">Durasi Simpan</label>
                                    <span class="font-bold text-[var(--color-ink)] tabular-nums">{{ days }} hari</span>
                                </div>
                                <input
                                    id="welcome-days"
                                    v-model.number="days"
                                    type="range"
                                    min="7"
                                    max="90"
                                    class="fq-range mt-2 w-full"
                                    :style="{ '--fill': daysFill }"
                                />
                            </div>

                            <div class="flex flex-wrap gap-2">
                                <button
                                    type="button"
                                    class="fq-btn rounded-xl border border-[#b7d9d9] bg-[var(--color-brand-soft)] px-3 py-2 text-xs font-bold text-[var(--color-brand)]"
                                    @click="addCoin(10000)"
                                >
                                    +VRp10rb
                                </button>
                                <button
                                    type="button"
                                    class="fq-btn rounded-xl border border-[#b7d9d9] bg-[var(--color-brand-soft)] px-3 py-2 text-xs font-bold text-[var(--color-brand)]"
                                    @click="addCoin(25000)"
                                >
                                    +VRp25rb
                                </button>
                                <button
                                    type="button"
                                    class="fq-btn rounded-xl border border-[#e6cb97] bg-[var(--color-accent-soft)] px-3 py-2 text-xs font-bold text-[var(--color-accent)]"
                                    @click="addCoin(50000)"
                                >
                                    +VRp50rb
                                </button>
                                <button
                                    type="button"
                                    class="rounded-xl border border-[var(--color-line)] px-3 py-2 text-xs font-semibold text-[var(--color-ink-muted)] hover:bg-[var(--color-surface-muted)]"
                                    @click="resetJar"
                                >
                                    Reset
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </GuestLayout>
</template>
