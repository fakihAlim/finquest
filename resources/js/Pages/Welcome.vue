<script setup>
import GuestLayout from '@/Layouts/GuestLayout.vue';
</script>

<template>
    <Head title="Simulasi Literasi Keuangan Keluarga" />
    <GuestLayout>
        <section class="grid gap-10 lg:grid-cols-12 lg:items-center">
            <div class="lg:col-span-7">
                <h1 class="text-3xl font-extrabold tracking-tight text-[var(--color-ink)] sm:text-4xl lg:text-5xl">
                    Belajar mengelola uang saku, tabungan, dan deposito dalam ruang keluarga yang aman.
                </h1>
                <p class="mt-4 max-w-2xl text-base leading-relaxed text-[var(--color-ink-muted)] sm:text-lg">
                    FinQuest Kids membantu anak usia 11 sampai 13 tahun mempraktikkan keputusan keuangan menggunakan mata uang simulasi Virtual Rupiah (VRp), didampingi penuh oleh orang tua.
                </p>

                <div class="mt-8 flex flex-col gap-3 sm:flex-row">
                    <Link
                        :href="route('register')"
                        class="inline-flex min-h-[48px] items-center justify-center rounded-xl bg-[var(--color-brand)] px-6 text-sm font-bold text-white hover:bg-[var(--color-brand-hover)]"
                    >
                        Buat Dunia Keluarga
                    </Link>
                    <Link
                        :href="route('child.login')"
                        class="inline-flex min-h-[48px] items-center justify-center rounded-xl border border-[var(--color-line)] bg-[var(--color-surface)] px-6 text-sm font-bold text-[var(--color-ink)] hover:bg-[var(--color-surface-muted)]"
                    >
                        Masuk dengan Kode Keluarga
                    </Link>
                </div>
            </div>

            <div class="rounded-2xl border border-[var(--color-line)] bg-[var(--color-surface)] p-6 lg:col-span-5">
                <h2 class="text-base font-bold text-[var(--color-ink)]">Ruang Terpisah per Keluarga</h2>
                <dl class="mt-5 space-y-4 text-sm">
                    <div class="border-b border-[var(--color-line)] pb-4">
                        <dt class="font-semibold text-[var(--color-ink)]">Orang Tua (Family Admin)</dt>
                        <dd class="mt-1 text-[var(--color-ink-muted)]">
                            Mendaftar dengan email, membuat kode keluarga, dan mengelola akun anak tanpa mewajibkan email anak.
                        </dd>
                    </div>
                    <div class="border-b border-[var(--color-line)] pb-4">
                        <dt class="font-semibold text-[var(--color-ink)]">Anak (Pemain)</dt>
                        <dd class="mt-1 text-[var(--color-ink-muted)]">
                            Masuk menggunakan Kode Keluarga, username, dan PIN untuk mengelola profil serta berlatih keuangan virtual.
                        </dd>
                    </div>
                    <div>
                        <dt class="font-semibold text-[var(--color-ink)]">Simulasi Tanpa Uang Nyata</dt>
                        <dd class="mt-1 text-[var(--color-ink-muted)]">
                            Seluruh saldo berlabel VRp bersifat edukatif dan tidak dapat ditukar menjadi uang sungguhan.
                        </dd>
                    </div>
                </dl>
            </div>
        </section>
    </GuestLayout>
</template>
