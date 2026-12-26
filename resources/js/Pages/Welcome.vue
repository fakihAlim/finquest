<script setup>
import { ref, computed, onMounted, onUnmounted } from 'vue';
import GuestLayout from '@/Layouts/GuestLayout.vue';
import AnimatedNumber from '@/Components/AnimatedNumber.vue';
import { assetUrl } from '@/lib/asset';

const worldMapSrc = assetUrl('/images/world-map.jpg');

const showSimulator = ref(false);
const savedAmount = ref(100000);
const days = ref(30);
const mode = ref('savings');

const rate = computed(() => (mode.value === 'deposit' ? 0.05 : 0.03));
const interestEarned = computed(() => Math.round((savedAmount.value * rate.value * days.value) / 365));
const projectedTotal = computed(() => savedAmount.value + interestEarned.value);
const daysFill = computed(() => `${((days.value - 7) / (90 - 7)) * 100}%`);

const onKeydown = (e) => {
    if (e.key === 'Escape') showSimulator.value = false;
};

onMounted(() => window.addEventListener('keydown', onKeydown));
onUnmounted(() => window.removeEventListener('keydown', onKeydown));
</script>

<template>
    <Head title="Simulasi Literasi Keuangan Keluarga" />
    <GuestLayout full-viewport>
        <!-- Satu kartu fokus yang lega, bersih, & mobile-friendly (pas 1 layar) -->
        <section class="fq-enter w-full max-w-md overflow-hidden rounded-3xl border-2 border-white/90 bg-white/95 shadow-xl backdrop-blur-md sm:grid sm:max-w-4xl sm:grid-cols-12 sm:items-stretch">
            <!-- Ilustrasi Peta Dunia -->
            <div class="relative aspect-[16/10] w-full overflow-hidden bg-[#bae4f6] sm:col-span-6 sm:aspect-auto">
                <img
                    :src="worldMapSrc"
                    alt="Kota FinQuest"
                    class="h-full w-full object-cover object-center transition-transform duration-700 hover:scale-105"
                />
                <div aria-hidden="true" class="pointer-events-none absolute inset-0 overflow-hidden">
                    <div class="fq-drift absolute left-[6%] top-[6%] h-5 w-16 rounded-full bg-white/45 blur-[2px]" />
                    <span class="fq-sparkle absolute left-[50%] top-[16%] h-3 w-3 -translate-x-1/2 rounded-full bg-[#fde68a] shadow-[0_0_12px_4px_rgba(252,211,77,0.85)]" />
                </div>
                <span class="absolute left-3 top-3 rounded-full border border-white/80 bg-white/90 px-3 py-1 text-[11px] font-bold text-[var(--color-brand)] shadow-xs backdrop-blur-sm">
                    Simulasi VRp · Usia 11–13
                </span>
            </div>

            <!-- Konten ringkas & tombol besar ramah sentuh -->
            <div class="flex flex-col justify-center p-5 text-center sm:col-span-6 sm:p-8 sm:text-left">
                <h1 class="text-2xl font-extrabold leading-snug tracking-tight text-[var(--color-ink)] sm:text-3xl">
                    Belajar Atur Uang Saku Virtual
                </h1>
                <p class="mt-2 text-sm leading-relaxed text-[var(--color-ink-muted)]">
                    Ruang aman keluarga untuk latihan menabung berbunga, deposito, dan kuis literasi keuangan.
                </p>

                <div class="mt-6 flex flex-col gap-3">
                    <Link
                        :href="route('child.login')"
                        class="fq-btn fq-pulse-teal inline-flex min-h-[48px] w-full items-center justify-center rounded-2xl bg-[var(--color-brand)] px-5 text-sm font-bold text-white hover:bg-[var(--color-brand-hover)]"
                    >
                        Masuk Anak →
                    </Link>

                    <Link
                        :href="route('login')"
                        class="fq-btn inline-flex min-h-[48px] w-full items-center justify-center rounded-2xl bg-[var(--color-parent)] px-5 text-sm font-bold text-white hover:bg-[var(--color-parent-hover)]"
                    >
                        Masuk Orang Tua
                    </Link>
                </div>

                <div class="mt-4 flex flex-col items-center gap-2 text-xs text-[var(--color-ink-muted)] sm:flex-row sm:justify-between">
                    <p>
                        Belum punya akun?
                        <Link :href="route('register')" class="font-bold text-[var(--color-brand)] hover:underline">
                            Daftar Orang Tua
                        </Link>
                    </p>
                    <button
                        type="button"
                        class="font-semibold text-[var(--color-parent)] hover:underline"
                        @click="showSimulator = true"
                    >
                        Coba hitung bunga →
                    </button>
                </div>
            </div>
        </section>

        <!-- Modal ringkas Simulator Bunga (hanya terbuka jika diklik) -->
        <Transition name="fq-slide">
            <div
                v-if="showSimulator"
                role="dialog"
                aria-modal="true"
                aria-label="Simulator Bunga VRp"
                class="fixed inset-0 z-50 flex items-center justify-center bg-black/45 p-4 backdrop-blur-xs"
                @click.self="showSimulator = false"
            >
                <div class="fq-pop w-full max-w-sm rounded-3xl border border-white/80 bg-white p-6 shadow-2xl">
                    <div class="flex items-center justify-between gap-2">
                        <h2 class="text-base font-extrabold text-[var(--color-ink)]">Simulator Bunga VRp</h2>
                        <button
                            type="button"
                            aria-label="Tutup simulator"
                            class="inline-flex h-8 w-8 items-center justify-center rounded-lg text-lg text-[var(--color-ink-muted)] hover:bg-[var(--color-surface-muted)]"
                            @click="showSimulator = false"
                        >
                            ×
                        </button>
                    </div>

                    <div class="mt-4 grid grid-cols-2 gap-1 rounded-xl border border-[var(--color-line)] bg-[var(--color-paper)] p-1 text-xs font-bold">
                        <button
                            type="button"
                            class="rounded-lg py-2 transition-all"
                            :class="mode === 'savings' ? 'bg-[var(--color-brand)] text-white shadow-xs' : 'text-[var(--color-ink-muted)]'"
                            @click="mode = 'savings'"
                        >
                            Tabungan 3%
                        </button>
                        <button
                            type="button"
                            class="rounded-lg py-2 transition-all"
                            :class="mode === 'deposit' ? 'bg-[var(--color-parent)] text-white shadow-xs' : 'text-[var(--color-ink-muted)]'"
                            @click="mode = 'deposit'"
                        >
                            Deposito 5%
                        </button>
                    </div>

                    <div class="mt-4 rounded-2xl bg-[var(--color-paper)] p-4 text-center">
                        <p class="text-xs text-[var(--color-ink-muted)]">Estimasi Total ({{ days }} hari)</p>
                        <p class="mt-1 text-2xl font-extrabold text-[var(--color-ink)]">
                            <AnimatedNumber :value="projectedTotal" prefix="VRp" :duration="350" />
                        </p>
                        <p class="mt-0.5 text-xs font-bold text-[var(--color-brand)]">
                            Bunga +<AnimatedNumber :value="interestEarned" prefix="VRp" :duration="300" />
                        </p>
                    </div>

                    <div class="mt-4">
                        <div class="flex justify-between text-xs font-semibold text-[var(--color-ink-muted)]">
                            <label for="sim-days-modal">Durasi Simpan</label>
                            <span class="tabular-nums text-[var(--color-ink)]">{{ days }} hari</span>
                        </div>
                        <input
                            id="sim-days-modal"
                            v-model.number="days"
                            type="range"
                            min="7"
                            max="90"
                            class="fq-range mt-2 w-full"
                            :style="{ '--fill': daysFill }"
                        />
                    </div>

                    <div class="mt-4 flex flex-wrap justify-center gap-2">
                        <button
                            v-for="amt in [50000, 100000, 250000]"
                            :key="amt"
                            type="button"
                            class="rounded-xl border px-3 py-1.5 text-xs font-bold tabular-nums"
                            :class="savedAmount === amt ? 'border-[var(--color-brand)] bg-[var(--color-brand-soft)] text-[var(--color-brand)]' : 'border-[var(--color-line)] bg-white text-[var(--color-ink-muted)]'"
                            @click="savedAmount = amt"
                        >
                            VRp{{ (amt / 1000) }}rb
                        </button>
                    </div>
                </div>
            </div>
        </Transition>
    </GuestLayout>
</template>
