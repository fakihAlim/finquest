<script setup>
import { usePage } from '@inertiajs/vue3';
import BrandMark from '@/Components/BrandMark.vue';
import FlashBanner from '@/Components/FlashBanner.vue';
import { useMotion } from '@/composables/useMotion';
import { usePwaInstall } from '@/composables/usePwaInstall';
import { assetUrl } from '@/lib/asset';

defineProps({
    fullViewport: {
        type: Boolean,
        default: false,
    },
});

const page = usePage();
const { motionEnabled, toggleMotion } = useMotion();
const { canInstall, promptInstall } = usePwaInstall();
const worldMapBg = assetUrl('/images/world-map.jpg');
</script>

<template>
    <div
        class="relative bg-gradient-to-b from-[#bae4f6] via-[#e2f3e5] to-[#f7f5ef] text-[var(--color-ink)]"
        :class="fullViewport ? 'min-h-screen lg:flex lg:h-dvh lg:flex-col lg:overflow-hidden' : 'min-h-screen'"
    >
        <!-- Latar ilustrasi peta dunia lembut di seluruh halaman guest & auth -->
        <div aria-hidden="true" class="pointer-events-none fixed inset-0 overflow-hidden opacity-25">
            <img :src="worldMapBg" alt="" class="h-full w-full scale-105 object-cover object-center blur-[2px]" />
            <div class="absolute inset-0 bg-gradient-to-b from-[#eaf7fd]/80 via-[#f3f9f2]/85 to-[#f7f5ef]/95" />
        </div>
        <header class="sticky top-0 z-30 shrink-0 border-b border-[var(--color-line)] bg-[var(--color-surface)]/95 backdrop-blur-md">
            <div class="mx-auto flex max-w-6xl items-center justify-between gap-3 px-4 py-2.5 sm:px-6">
                <Link :href="route('home')" class="rounded-lg focus-visible:outline-2">
                    <BrandMark />
                </Link>
                <nav aria-label="Navigasi utama" class="flex items-center gap-2">
                    <button
                        v-if="canInstall"
                        type="button"
                        class="fq-btn inline-flex min-h-[40px] items-center rounded-xl bg-[var(--color-accent)] px-3 text-xs font-bold text-white"
                        @click="promptInstall"
                    >
                        Pasang App
                    </button>
                    <button
                        type="button"
                        :title="motionEnabled ? 'Matikan animasi (hemat gerak)' : 'Aktifkan animasi penuh'"
                        class="hidden min-h-[40px] items-center gap-1.5 rounded-xl border border-[var(--color-line)] px-2.5 text-xs font-semibold hover:bg-[var(--color-surface-muted)] sm:inline-flex"
                        :class="motionEnabled ? 'text-[var(--color-brand)]' : 'text-[var(--color-ink-muted)]'"
                        @click="toggleMotion"
                    >
                        <span
                            class="h-2 w-2 rounded-full"
                            :class="motionEnabled ? 'bg-[var(--color-brand)]' : 'bg-gray-400'"
                            aria-hidden="true"
                        />
                        <span>{{ motionEnabled ? 'Animasi' : 'Hemat' }}</span>
                    </button>
                    <Link
                        :href="route('child.login')"
                        class="fq-btn inline-flex min-h-[40px] items-center rounded-xl px-3 text-sm font-semibold text-[var(--color-brand)] hover:bg-[var(--color-brand-soft)]"
                    >
                        Masuk Anak
                    </Link>
                    <Link
                        :href="route('login')"
                        class="fq-btn inline-flex min-h-[40px] items-center rounded-xl border border-[var(--color-line)] bg-[var(--color-surface)] px-3.5 text-sm font-semibold text-[var(--color-ink)] hover:bg-[var(--color-surface-muted)]"
                    >
                        Masuk Orang Tua
                    </Link>
                </nav>
            </div>
        </header>

        <main
            v-if="fullViewport"
            class="relative z-10 mx-auto flex min-h-0 w-full max-w-6xl flex-1 flex-col justify-center px-4 py-6 sm:px-6 lg:overflow-hidden lg:py-4"
        >
            <FlashBanner />
            <slot />
        </main>

        <main v-else class="relative z-10 mx-auto max-w-6xl px-4 py-8 sm:px-6 sm:py-10">
            <FlashBanner />
            <Transition name="fq-page" mode="out-in" appear>
                <div :key="page.component">
                    <slot />
                </div>
            </Transition>
        </main>

        <footer
            v-if="!fullViewport"
            class="relative z-10 border-t border-white/80 bg-white/80 py-5 backdrop-blur-md"
        >
            <div class="mx-auto flex max-w-6xl flex-col gap-2 px-4 text-xs text-[var(--color-ink-muted)] sm:flex-row sm:items-center sm:justify-between sm:px-6">
                <p>FinQuest Kids menggunakan Virtual Rupiah (VRp) khusus untuk simulasi edukasi dan tidak memiliki nilai uang sungguhan.</p>
                <p>Zona waktu operasional: Asia/Jakarta</p>
            </div>
        </footer>
    </div>
</template>
