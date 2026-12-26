<script setup>
import BrandMark from '@/Components/BrandMark.vue';
import FlashBanner from '@/Components/FlashBanner.vue';
</script>

<template>
    <div class="min-h-screen bg-[var(--color-paper)] text-[var(--color-ink)]">
        <header class="border-b border-[var(--color-line)] bg-[var(--color-surface)]">
            <div class="mx-auto flex max-w-6xl items-center justify-between gap-4 px-4 py-3 sm:px-6">
                <Link :href="route('home')" class="rounded-lg focus-visible:outline-2">
                    <BrandMark />
                </Link>
                <nav aria-label="Navigasi utama" class="flex items-center gap-2 sm:gap-3">
                    <Link
                        :href="route('child.login')"
                        class="inline-flex min-h-[44px] items-center rounded-lg px-3 text-sm font-semibold text-[var(--color-brand)] hover:bg-[var(--color-brand-soft)]"
                    >
                        Masuk Anak
                    </Link>
                    <Link
                        :href="route('login')"
                        class="inline-flex min-h-[44px] items-center rounded-lg border border-[var(--color-line)] bg-[var(--color-surface)] px-3.5 text-sm font-semibold text-[var(--color-ink)] hover:bg-[var(--color-surface-muted)]"
                    >
                        Masuk Orang Tua
                    </Link>
                </nav>
            </div>
        </header>

        <main class="mx-auto max-w-6xl px-4 py-8 sm:px-6 sm:py-12">
            <FlashBanner />
            <slot />
        </main>

        <footer class="border-t border-[var(--color-line)] bg-[var(--color-surface)] py-6">
            <div class="mx-auto flex max-w-6xl flex-col gap-2 px-4 text-xs text-[var(--color-ink-muted)] sm:flex-row sm:items-center sm:justify-between sm:px-6">
                <p>FinQuest Kids menggunakan Virtual Rupiah (VRp) khusus untuk simulasi edukasi dan tidak memiliki nilai uang sungguhan.</p>
                <p>Zona waktu operasional: Asia/Jakarta</p>
            </div>
        </footer>
    </div>
</template>
