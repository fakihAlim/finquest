<script setup>
import { ref, onMounted, onUnmounted } from 'vue';
import { usePage, router } from '@inertiajs/vue3';
import BrandMark from '@/Components/BrandMark.vue';
import FlashBanner from '@/Components/FlashBanner.vue';

const page = usePage();
const mobileMenuOpen = ref(false);
const profileMenuOpen = ref(false);

const navItems = [
    { label: 'Peta', routeName: 'play.world' },
    { label: 'Beranda', routeName: 'play.home' },
    { label: 'FinBank', routeName: 'play.finbank.overview' },
    { label: 'Belajar', routeName: 'play.learning.index' },
    { label: 'Misi', routeName: 'play.quests.index' },
];

const accountItems = [
    { label: 'Pencapaian (Badge)', routeName: 'play.achievements.index' },
    { label: 'Peringkat Keluarga', routeName: 'play.leaderboard.index' },
    { label: 'Profil & Avatar', routeName: 'play.profile.edit' },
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
    <div class="min-h-screen bg-[var(--color-paper)] text-[var(--color-ink)]">
        <header class="border-b border-[var(--color-line)] bg-[var(--color-surface)]">
            <div class="mx-auto flex max-w-6xl items-center justify-between gap-4 px-4 py-3 sm:px-6">
                <div class="flex items-center gap-6">
                    <Link :href="route('play.world')" class="rounded-lg">
                        <BrandMark />
                    </Link>

                    <nav aria-label="Menu pemain" class="hidden items-center gap-1 md:flex">
                        <Link
                            v-for="item in navItems"
                            :key="item.routeName"
                            :href="route(item.routeName)"
                            class="inline-flex min-h-[42px] items-center rounded-lg px-3.5 text-sm font-semibold transition-colors"
                            :class="
                                route().current(item.routeName)
                                    || (item.routeName === 'play.finbank.overview' && route().current('play.finbank.*'))
                                    || (item.routeName === 'play.learning.index' && route().current('play.learning.*'))
                                    ? 'bg-[var(--color-brand-soft)] text-[var(--color-brand)]'
                                    : 'text-[var(--color-ink-muted)] hover:bg-[var(--color-surface-muted)] hover:text-[var(--color-ink)]'
                            "
                        >
                            {{ item.label }}
                        </Link>
                    </nav>
                </div>

                <div class="hidden items-center gap-2.5 md:flex">
                    <Link
                        :href="route('play.notifications.index')"
                        class="inline-flex min-h-[42px] items-center gap-1.5 rounded-lg border border-[var(--color-line)] px-3 text-xs font-bold text-[var(--color-ink)] hover:bg-[var(--color-surface-muted)]"
                    >
                        Notif
                        <span
                            v-if="page.props.unreadNotificationsCount > 0"
                            class="rounded-full bg-[var(--color-accent)] px-1.5 py-0.5 text-[10px] font-extrabold text-white tabular-nums"
                        >
                            {{ page.props.unreadNotificationsCount }}
                        </span>
                    </Link>

                    <div class="relative">
                        <button
                            type="button"
                            :aria-expanded="profileMenuOpen"
                            class="inline-flex min-h-[42px] items-center gap-2 rounded-lg border border-[var(--color-line)] bg-[var(--color-surface)] px-3 text-xs font-bold text-[var(--color-ink)] hover:bg-[var(--color-surface-muted)]"
                            @click="profileMenuOpen = !profileMenuOpen"
                        >
                            <span class="rounded bg-[var(--color-accent-soft)] px-1.5 py-0.5 text-[11px] font-extrabold text-[var(--color-accent)] tabular-nums">
                                Lv {{ page.props.auth?.player?.current_level ?? 1 }}
                            </span>
                            <span>{{ page.props.auth?.player?.display_name || 'Akun' }}</span>
                        </button>

                        <div
                            v-if="profileMenuOpen"
                            class="absolute right-0 z-40 mt-2 w-56 rounded-2xl border border-[var(--color-line)] bg-[var(--color-surface)] p-2 shadow-lg"
                        >
                            <Link
                                v-for="item in accountItems"
                                :key="item.routeName"
                                :href="route(item.routeName)"
                                class="flex min-h-[40px] items-center rounded-xl px-3 text-sm font-semibold text-[var(--color-ink)] hover:bg-[var(--color-surface-muted)]"
                                @click="profileMenuOpen = false"
                            >
                                {{ item.label }}
                            </Link>
                            <button
                                type="button"
                                class="mt-1 flex min-h-[40px] w-full items-center rounded-xl border-t border-[var(--color-line)] px-3 pt-1 text-left text-sm font-semibold text-[var(--color-danger)] hover:bg-[var(--color-danger-soft)]"
                                @click="logout"
                            >
                                Keluar
                            </button>
                        </div>
                    </div>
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

            <nav v-if="mobileMenuOpen" aria-label="Menu pemain mobile" class="border-t border-[var(--color-line)] px-4 py-3 md:hidden">
                <div class="flex flex-col gap-1">
                    <Link
                        v-for="item in [...navItems, ...accountItems]"
                        :key="item.routeName"
                        :href="route(item.routeName)"
                        class="inline-flex min-h-[44px] items-center rounded-lg px-3 text-sm font-semibold"
                        :class="route().current(item.routeName) ? 'bg-[var(--color-brand-soft)] text-[var(--color-brand)]' : 'text-[var(--color-ink)] hover:bg-[var(--color-surface-muted)]'"
                        @click="mobileMenuOpen = false"
                    >
                        {{ item.label }}
                    </Link>
                    <Link
                        :href="route('play.notifications.index')"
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
                        Keluar
                    </button>
                </div>
            </nav>
        </header>

        <main class="mx-auto max-w-6xl px-4 py-8 sm:px-6">
            <FlashBanner />
            <slot />
        </main>
    </div>
</template>
