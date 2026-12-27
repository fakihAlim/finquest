<script setup>
import { ref, onMounted, onUnmounted } from 'vue';
import { usePage, router } from '@inertiajs/vue3';
import BrandMark from '@/Components/BrandMark.vue';
import FlashBanner from '@/Components/FlashBanner.vue';
import { useMotion } from '@/composables/useMotion';
import { usePwaInstall } from '@/composables/usePwaInstall';

defineProps({
    fullViewport: {
        type: Boolean,
        default: false,
    },
});

const page = usePage();
const mobileMenuOpen = ref(false);
const profileMenuOpen = ref(false);

const { motionEnabled, toggleMotion } = useMotion();
const { canInstall, promptInstall } = usePwaInstall();

const navItems = [
    { label: 'Peta', routeName: 'play.world' },
    { label: 'Beranda', routeName: 'play.home' },
    { label: 'FinBank', routeName: 'play.finbank.overview' },
    { label: 'Belajar', routeName: 'play.learning.index' },
    { label: 'Misi', routeName: 'play.quests.index' },
];

const accountItems = [
    { label: 'Tukar XP ke Voucher', routeName: 'play.vouchers.index' },
    { label: 'Toko Avatar & Tema', routeName: 'play.shop.index' },
    { label: 'Pencapaian (Badge)', routeName: 'play.achievements.index' },
    { label: 'Peringkat Keluarga', routeName: 'play.leaderboard.index' },
    { label: 'Profil & Avatar', routeName: 'play.profile.edit' },
];

const bottomTabs = [
    { label: 'Peta', routeName: 'play.world', match: 'play.world', icon: 'map' },
    { label: 'Bank', routeName: 'play.finbank.overview', match: 'play.finbank.*', icon: 'bank' },
    { label: 'Belajar', routeName: 'play.learning.index', match: 'play.learning.*', icon: 'book' },
    { label: 'Misi', routeName: 'play.quests.index', match: 'play.quests.*', icon: 'quest' },
    { label: 'Saya', routeName: 'play.home', match: 'play.home', icon: 'home' },
];

const logout = () => {
    router.post(route('logout'));
};

const onKeydown = (e) => {
    if (e.key === 'Escape') {
        mobileMenuOpen.value = false;
        profileMenuOpen.value = false;
    }
};

onMounted(() => window.addEventListener('keydown', onKeydown));
onUnmounted(() => window.removeEventListener('keydown', onKeydown));
</script>

<template>
    <div
        class="bg-gradient-to-b from-[#d8eef8] via-[#eef7ef] to-[#f4f2e8] text-[var(--color-ink)]"
        :class="fullViewport ? 'flex h-dvh flex-col overflow-hidden' : 'min-h-screen'"
    >
        <header class="sticky top-0 z-30 shrink-0 border-b border-[var(--color-line)] bg-[var(--color-surface)]/95 backdrop-blur-md">
            <div class="mx-auto flex max-w-7xl items-center justify-between gap-3 px-4 py-2 sm:px-6">
                <div class="flex items-center gap-5">
                    <Link :href="route('play.world')" class="rounded-lg">
                        <BrandMark :compact="fullViewport" />
                    </Link>

                    <nav aria-label="Menu pemain" class="hidden items-center gap-1 md:flex">
                        <Link
                            v-for="item in navItems"
                            :key="item.routeName"
                            :href="route(item.routeName)"
                            class="inline-flex min-h-[38px] items-center rounded-xl px-3 text-sm font-semibold transition-all"
                            :class="
                                route().current(item.routeName)
                                    || (item.routeName === 'play.finbank.overview' && route().current('play.finbank.*'))
                                    || (item.routeName === 'play.learning.index' && route().current('play.learning.*'))
                                    ? 'bg-[var(--color-brand-soft)] text-[var(--color-brand)] shadow-xs'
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
                        class="fq-btn inline-flex min-h-[38px] items-center gap-1.5 rounded-xl bg-[var(--color-brand)] px-3 text-xs font-bold text-white"
                        @click="promptInstall"
                    >
                        Pasang App
                    </button>

                    <button
                        type="button"
                        :title="motionEnabled ? 'Matikan animasi (hemat gerak)' : 'Aktifkan animasi penuh'"
                        class="inline-flex min-h-[38px] items-center gap-1.5 rounded-xl border border-[var(--color-line)] px-2.5 text-xs font-semibold transition-colors hover:bg-[var(--color-surface-muted)]"
                        :class="motionEnabled ? 'text-[var(--color-brand)]' : 'text-[var(--color-ink-muted)]'"
                        @click="toggleMotion"
                    >
                        <span
                            class="h-2 w-2 rounded-full transition-colors"
                            :class="motionEnabled ? 'bg-[var(--color-brand)]' : 'bg-gray-400'"
                            aria-hidden="true"
                        />
                        <span>{{ motionEnabled ? 'Animasi' : 'Hemat' }}</span>
                    </button>

                    <Link
                        :href="route('play.notifications.index')"
                        class="inline-flex min-h-[38px] items-center gap-1.5 rounded-xl border border-[var(--color-line)] px-3 text-xs font-bold text-[var(--color-ink)] hover:bg-[var(--color-surface-muted)]"
                    >
                        Notif
                        <span
                            v-if="page.props.unreadNotificationsCount > 0"
                            class="fq-pulse-amber rounded-full bg-[var(--color-accent)] px-1.5 py-0.5 text-[10px] font-extrabold text-white tabular-nums"
                        >
                            {{ page.props.unreadNotificationsCount }}
                        </span>
                    </Link>

                    <div class="relative">
                        <button
                            type="button"
                            :aria-expanded="profileMenuOpen"
                            class="inline-flex min-h-[38px] items-center gap-2 rounded-xl border border-[var(--color-line)] bg-[var(--color-surface)] px-3 text-xs font-bold text-[var(--color-ink)] hover:bg-[var(--color-surface-muted)]"
                            @click="profileMenuOpen = !profileMenuOpen"
                        >
                            <span class="rounded bg-[var(--color-accent-soft)] px-1.5 py-0.5 text-[11px] font-extrabold text-[var(--color-accent)] tabular-nums">
                                Lv {{ page.props.auth?.player?.current_level ?? 1 }}
                            </span>
                            <span>{{ page.props.auth?.player?.display_name || 'Akun' }}</span>
                        </button>

                        <Transition name="fq-dropdown">
                            <div
                                v-if="profileMenuOpen"
                                class="absolute right-0 z-40 mt-2 w-56 rounded-2xl border border-[var(--color-line)] bg-[var(--color-surface)] p-2 shadow-xl"
                            >
                                <Link
                                    v-for="item in accountItems"
                                    :key="item.routeName"
                                    :href="route(item.routeName)"
                                    class="flex min-h-[40px] items-center rounded-xl px-3 text-sm font-semibold text-[var(--color-ink)] transition-colors hover:bg-[var(--color-surface-muted)]"
                                    @click="profileMenuOpen = false"
                                >
                                    {{ item.label }}
                                </Link>
                                <button
                                    type="button"
                                    class="mt-1 flex min-h-[40px] w-full items-center rounded-xl border-t border-[var(--color-line)] px-3 pt-1 text-left text-sm font-semibold text-[var(--color-danger)] transition-colors hover:bg-[var(--color-danger-soft)]"
                                    @click="logout"
                                >
                                    Keluar
                                </button>
                            </div>
                        </Transition>
                    </div>
                </div>

                <div class="flex items-center gap-2 md:hidden">
                    <button
                        v-if="canInstall"
                        type="button"
                        class="inline-flex min-h-[38px] items-center rounded-xl bg-[var(--color-brand)] px-2.5 text-[11px] font-bold text-white"
                        @click="promptInstall"
                    >
                        Pasang
                    </button>
                    <button
                        type="button"
                        class="inline-flex min-h-[40px] min-w-[40px] items-center justify-center rounded-xl border border-[var(--color-line)]"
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
            </div>

            <Transition name="fq-slide">
                <nav v-if="mobileMenuOpen" aria-label="Menu pemain mobile" class="border-t border-[var(--color-line)] bg-[var(--color-surface)] px-4 py-3 md:hidden">
                    <div class="flex flex-col gap-1">
                        <Link
                            v-for="item in [...navItems, ...accountItems]"
                            :key="item.routeName"
                            :href="route(item.routeName)"
                            class="inline-flex min-h-[42px] items-center rounded-lg px-3 text-sm font-semibold"
                            :class="route().current(item.routeName) ? 'bg-[var(--color-brand-soft)] text-[var(--color-brand)]' : 'text-[var(--color-ink)] hover:bg-[var(--color-surface-muted)]'"
                            @click="mobileMenuOpen = false"
                        >
                            {{ item.label }}
                        </Link>
                        <button
                            type="button"
                            class="inline-flex min-h-[42px] items-center justify-between rounded-lg px-3 text-sm font-semibold text-[var(--color-ink)] hover:bg-[var(--color-surface-muted)]"
                            @click="toggleMotion"
                        >
                            <span>Animasi</span>
                            <span class="text-xs font-bold" :class="motionEnabled ? 'text-[var(--color-brand)]' : 'text-[var(--color-ink-muted)]'">
                                {{ motionEnabled ? 'Aktif' : 'Hemat Gerak' }}
                            </span>
                        </button>
                        <Link
                            :href="route('play.notifications.index')"
                            class="inline-flex min-h-[42px] items-center justify-between rounded-lg px-3 text-sm font-semibold text-[var(--color-ink)] hover:bg-[var(--color-surface-muted)]"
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
                            class="mt-2 inline-flex min-h-[42px] items-center rounded-lg border border-[var(--color-line)] px-3 text-left text-sm font-semibold text-[var(--color-danger)] hover:bg-[var(--color-danger-soft)]"
                            @click="logout"
                        >
                            Keluar
                        </button>
                    </div>
                </nav>
            </Transition>
        </header>

        <main
            v-if="fullViewport"
            class="relative flex min-h-0 flex-1 flex-col overflow-hidden"
        >
            <div class="pointer-events-none absolute inset-x-4 top-3 z-30 mx-auto max-w-xl [&>*]:pointer-events-auto">
                <FlashBanner />
            </div>
            <slot />
        </main>

        <main v-else class="mx-auto max-w-6xl px-4 pb-24 pt-8 sm:px-6 md:pb-8">
            <FlashBanner />
            <Transition name="fq-page" mode="out-in" appear>
                <div :key="page.component">
                    <slot />
                </div>
            </Transition>
        </main>

        <!-- Bottom tab bar untuk mobile / PWA -->
        <nav
            aria-label="Navigasi bawah pemain"
            class="fixed inset-x-0 bottom-0 z-30 border-t border-[var(--color-line)] bg-[var(--color-surface)]/95 pb-[env(safe-area-inset-bottom)] backdrop-blur-md md:hidden"
        >
            <div class="mx-auto grid max-w-lg grid-cols-5">
                <Link
                    v-for="tab in bottomTabs"
                    :key="tab.routeName"
                    :href="route(tab.routeName)"
                    class="flex min-h-[56px] flex-col items-center justify-center gap-0.5 text-[11px] font-bold transition-colors"
                    :class="route().current(tab.match) ? 'text-[var(--color-brand)]' : 'text-[var(--color-ink-muted)]'"
                >
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path v-if="tab.icon === 'map'" d="M3 6l6-3 6 3 6-3v15l-6 3-6-3-6 3zM9 3v15M15 6v15" />
                        <path v-else-if="tab.icon === 'bank'" d="M3 10l9-6 9 6M5 10v8M9 10v8M15 10v8M19 10v8M3 18h18" />
                        <path v-else-if="tab.icon === 'book'" d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z" />
                        <path v-else-if="tab.icon === 'quest'" d="M12 2l2.6 6.2L21 9l-4.8 4.4L17.6 20 12 16.6 6.4 20l1.4-6.6L3 9l6.4-.8z" />
                        <path v-else d="M3 10l9-7 9 7v10a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1z" />
                    </svg>
                    <span>{{ tab.label }}</span>
                </Link>
            </div>
        </nav>
    </div>
</template>
