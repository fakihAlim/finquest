<script setup>
import { ref, onMounted, onUnmounted } from 'vue';
import { router, usePage } from '@inertiajs/vue3';
import BrandMark from '@/Components/BrandMark.vue';
import FlashBanner from '@/Components/FlashBanner.vue';

const page = usePage();
const mobileOpen = ref(false);

const navItems = [
    { label: 'Ringkasan', routeName: 'admin.dashboard' },
    { label: 'Pengguna', routeName: 'admin.users.index' },
    { label: 'Keluarga', routeName: 'admin.families.index' },
    { label: 'Konten', routeName: 'admin.learning.index' },
    { label: 'Misi & Badge', routeName: 'admin.gamification.index' },
    { label: 'Ekonomi & XP', routeName: 'admin.economy.index' },
    { label: 'AI Konten', routeName: 'admin.ai.index' },
    { label: 'Audit Log', routeName: 'admin.audit-logs.index' },
];

const logout = () => router.post(route('logout'));
const onKeydown = (e) => {
    if (e.key === 'Escape') mobileOpen.value = false;
};
onMounted(() => window.addEventListener('keydown', onKeydown));
onUnmounted(() => window.removeEventListener('keydown', onKeydown));
</script>

<template>
    <div class="min-h-screen bg-[var(--color-paper)] text-[var(--color-ink)]">
        <header class="sticky top-0 z-30 border-b border-[var(--color-line)] bg-[var(--color-surface)]/92 backdrop-blur-md">
            <div class="mx-auto flex max-w-7xl items-center justify-between gap-4 px-4 py-3 sm:px-6">
                <div class="flex items-center gap-5">
                    <Link :href="route('admin.dashboard')" class="rounded-lg">
                        <BrandMark compact />
                    </Link>
                    <nav aria-label="Menu administrator" class="hidden items-center gap-1 lg:flex">
                        <Link
                            v-for="item in navItems"
                            :key="item.routeName"
                            :href="route(item.routeName)"
                            class="inline-flex min-h-[42px] items-center rounded-lg px-3 text-sm font-semibold transition-colors"
                            :class="
                                route().current(item.routeName)
                                    ? 'bg-[var(--color-parent-soft)] text-[var(--color-parent)]'
                                    : 'text-[var(--color-ink-muted)] hover:bg-[var(--color-surface-muted)] hover:text-[var(--color-ink)]'
                            "
                        >
                            {{ item.label }}
                        </Link>
                    </nav>
                </div>

                <div class="hidden items-center gap-3 lg:flex">
                    <span class="rounded-md bg-[var(--color-parent-soft)] px-2.5 py-1 text-xs font-bold text-[var(--color-parent)]">
                        Admin: {{ page.props.auth?.user?.name }}
                    </span>
                    <button
                        type="button"
                        class="inline-flex min-h-[42px] items-center rounded-lg border border-[var(--color-line)] px-3.5 text-sm font-semibold hover:bg-[var(--color-surface-muted)]"
                        @click="logout"
                    >
                        Keluar
                    </button>
                </div>

                <button
                    type="button"
                    class="inline-flex min-h-[44px] min-w-[44px] items-center justify-center rounded-lg border border-[var(--color-line)] lg:hidden"
                    :aria-expanded="mobileOpen"
                    aria-label="Buka menu admin"
                    @click="mobileOpen = !mobileOpen"
                >
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path v-if="!mobileOpen" d="M4 6h16M4 12h16M4 18h16" />
                        <path v-else d="M6 6l12 12M18 6l-12 12" />
                    </svg>
                </button>
            </div>

            <Transition name="fq-slide">
                <nav v-if="mobileOpen" aria-label="Menu admin mobile" class="border-t border-[var(--color-line)] px-4 py-3 lg:hidden">
                <div class="flex flex-col gap-1">
                    <Link
                        v-for="item in navItems"
                        :key="item.routeName"
                        :href="route(item.routeName)"
                        class="inline-flex min-h-[44px] items-center rounded-lg px-3 text-sm font-semibold"
                        :class="route().current(item.routeName) ? 'bg-[var(--color-parent-soft)] text-[var(--color-parent)]' : 'text-[var(--color-ink)]'"
                        @click="mobileOpen = false"
                    >
                        {{ item.label }}
                    </Link>
                    <button
                        type="button"
                        class="mt-2 inline-flex min-h-[44px] items-center rounded-lg border border-[var(--color-line)] px-3 text-left text-sm font-semibold text-[var(--color-danger)]"
                        @click="logout"
                    >
                        Keluar
                    </button>
                </div>
                </nav>
            </Transition>
        </header>

        <main class="mx-auto max-w-7xl px-4 py-8 sm:px-6">
            <FlashBanner />
            <Transition name="fq-page" mode="out-in" appear>
                <div :key="page.component">
                    <slot />
                </div>
            </Transition>
        </main>
    </div>
</template>
