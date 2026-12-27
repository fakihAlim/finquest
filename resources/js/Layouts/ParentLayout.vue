<script setup>
import { ref, onMounted, onUnmounted } from 'vue';
import { usePage, router } from '@inertiajs/vue3';
import BrandMark from '@/Components/BrandMark.vue';
import FlashBanner from '@/Components/FlashBanner.vue';
import { useMotion } from '@/composables/useMotion';
import { usePwaInstall } from '@/composables/usePwaInstall';

const page = usePage();
const mobileMenuOpen = ref(false);
const { motionEnabled, toggleMotion } = useMotion();
const { canInstall, promptInstall } = usePwaInstall();

const navItems = [
    { label: 'Ringkasan', routeName: 'parent.dashboard' },
    { label: 'Anak', routeName: 'parent.players.index' },
    { label: 'Uang Saku', routeName: 'parent.allowances.index' },
    { label: 'Konten', routeName: 'parent.learning.index' },
    { label: 'Hadiah', routeName: 'parent.rewards.index' },
    { label: 'Laporan', routeName: 'parent.reports.index' },
    { label: 'Ekonomi', routeName: 'parent.economy.edit' },
    { label: 'Keluarga', routeName: 'parent.family.edit' },
];

const logout = () => {
    router.post(route('logout'));
};

const onKeydown = (e) => {
    if (e.key === 'Escape' && mobileMenuOpen.value) {
        mobileMenuOpen.value = false;
    }
};

onMounted(() => window.addEventListener('keydown', onKeydown));
onUnmounted(() => window.removeEventListener('keydown', onKeydown));
</script>

<template>
    <div class="min-h-screen bg-gradient-to-b from-[#e3f0f8] via-[#f1f6f3] to-[#f7f5ef] text-[var(--color-ink)]">
        <header class="sticky top-0 z-30 border-b border-[var(--color-line)] bg-[var(--color-surface)]/92 backdrop-blur-md">
            <div class="mx-auto flex max-w-6xl items-center justify-between gap-4 px-4 py-3 sm:px-6">
                <div class="flex items-center gap-6">
                    <Link :href="route('parent.dashboard')" class="rounded-lg">
                        <BrandMark />
                    </Link>

                    <nav aria-label="Menu orang tua" class="hidden items-center gap-1 md:flex">
                        <Link
                            v-for="item in navItems"
                            :key="item.routeName"
                            :href="route(item.routeName)"
                            class="inline-flex min-h-[44px] items-center rounded-lg px-3.5 text-sm font-semibold transition-colors"
                            :class="
                                route().current(item.routeName) || (item.routeName === 'parent.players.index' && route().current('parent.players.*'))
                                    ? 'bg-[var(--color-parent-soft)] text-[var(--color-parent)]'
                                    : 'text-[var(--color-ink-muted)] hover:bg-[var(--color-surface-muted)] hover:text-[var(--color-ink)]'
                            "
                        >
                            {{ item.label }}
                        </Link>
                    </nav>
                </div>

                <div class="hidden items-center gap-2 md:flex">
                    <button
                        v-if="canInstall"
                        type="button"
                        class="fq-btn inline-flex min-h-[40px] items-center rounded-lg bg-[var(--color-brand)] px-3 text-xs font-bold text-white"
                        @click="promptInstall"
                    >
                        Pasang App
                    </button>
                    <button
                        type="button"
                        :title="motionEnabled ? 'Matikan animasi' : 'Aktifkan animasi'"
                        class="inline-flex min-h-[40px] items-center gap-1.5 rounded-lg border border-[var(--color-line)] px-2.5 text-xs font-semibold hover:bg-[var(--color-surface-muted)]"
                        :class="motionEnabled ? 'text-[var(--color-brand)]' : 'text-[var(--color-ink-muted)]'"
                        @click="toggleMotion"
                    >
                        <span class="h-2 w-2 rounded-full" :class="motionEnabled ? 'bg-[var(--color-brand)]' : 'bg-gray-400'" aria-hidden="true" />
                        <span>{{ motionEnabled ? 'Animasi' : 'Hemat' }}</span>
                    </button>
                    <Link
                        :href="route('parent.notifications.index')"
                        class="inline-flex min-h-[42px] items-center gap-1.5 rounded-lg border border-[var(--color-line)] px-3 text-xs font-bold text-[var(--color-ink)] hover:bg-[var(--color-surface-muted)]"
                    >
                        Notif
                        <span
                            v-if="page.props.unreadNotificationsCount > 0"
                            class="fq-pulse-amber rounded-full bg-[var(--color-accent)] px-1.5 py-0.5 text-[10px] font-extrabold text-white tabular-nums"
                        >
                            {{ page.props.unreadNotificationsCount }}
                        </span>
                    </Link>
                    <span class="hidden text-sm text-[var(--color-ink-muted)] xl:inline">
                        {{ page.props.auth?.user?.name }}
                    </span>
                    <button
                        type="button"
                        class="inline-flex min-h-[42px] items-center rounded-lg border border-[var(--color-line)] px-3.5 text-sm font-semibold text-[var(--color-ink)] hover:bg-[var(--color-surface-muted)]"
                        @click="logout"
                    >
                        Keluar
                    </button>
                </div>

                <button
                    type="button"
                    class="inline-flex min-h-[44px] min-w-[44px] items-center justify-center rounded-lg border border-[var(--color-line)] md:hidden"
                    :aria-expanded="mobileMenuOpen"
                    aria-label="Buka menu navigasi"
                    @click="mobileMenuOpen = !mobileMenuOpen"
                >
                    <svg v-if="!mobileMenuOpen" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path d="M4 6h16M4 12h16M4 18h16" />
                    </svg>
                    <svg v-else width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path d="M6 6l12 12M18 6l-12 12" />
                    </svg>
                </button>
            </div>

            <Transition name="fq-slide">
                <nav v-if="mobileMenuOpen" aria-label="Menu orang tua mobile" class="border-t border-[var(--color-line)] px-4 py-3 md:hidden">
                <div class="flex flex-col gap-1">
                    <Link
                        v-for="item in navItems"
                        :key="item.routeName"
                        :href="route(item.routeName)"
                        class="inline-flex min-h-[44px] items-center rounded-lg px-3 text-sm font-semibold"
                        :class="
                            route().current(item.routeName)
                                ? 'bg-[var(--color-parent-soft)] text-[var(--color-parent)]'
                                : 'text-[var(--color-ink)] hover:bg-[var(--color-surface-muted)]'
                        "
                        @click="mobileMenuOpen = false"
                    >
                        {{ item.label }}
                    </Link>
                    <Link
                        :href="route('parent.notifications.index')"
                        class="inline-flex min-h-[44px] items-center justify-between rounded-lg px-3 text-sm font-semibold text-[var(--color-ink)] hover:bg-[var(--color-surface-muted)]"
                        @click="mobileMenuOpen = false"
                    >
                        <span>Notifikasi</span>
                        <span
                            v-if="page.props.unreadNotificationsCount > 0"
                            class="rounded-full bg-[var(--color-accent)] px-2 py-0.5 text-xs font-bold text-white tabular-nums"
                        >
                            {{ page.props.unreadNotificationsCount }}
                        </span>
                    </Link>
                    <button
                        type="button"
                        class="mt-2 inline-flex min-h-[44px] items-center rounded-lg border border-[var(--color-line)] px-3 text-left text-sm font-semibold text-[var(--color-danger)] hover:bg-[var(--color-danger-soft)]"
                        @click="logout"
                    >
                        Keluar ({{ page.props.auth?.user?.name }})
                    </button>
                </div>
                </nav>
            </Transition>
        </header>

        <main class="mx-auto max-w-6xl px-4 py-8 sm:px-6">
            <FlashBanner />
            <Transition name="fq-page" mode="out-in" appear>
                <div :key="page.component">
                    <slot />
                </div>
            </Transition>
        </main>
    </div>
</template>
