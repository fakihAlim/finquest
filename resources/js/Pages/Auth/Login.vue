<script setup>
import { useForm } from '@inertiajs/vue3';
import GuestLayout from '@/Layouts/GuestLayout.vue';
import { assetUrl } from '@/lib/asset';

const bannerSrc = assetUrl('/images/landmarks/my-home.jpg');

const form = useForm({
    email: '',
    password: '',
    remember: false,
});

const submit = () => {
    form.post(route('login'), {
        onFinish: () => form.reset('password'),
    });
};
</script>

<template>
    <Head title="Masuk Orang Tua & Admin" />
    <GuestLayout full-viewport>
        <div class="fq-enter mx-auto w-full max-w-md overflow-hidden rounded-3xl border-2 border-white/85 bg-white/95 shadow-xl backdrop-blur-md">
            <div class="relative h-24 overflow-hidden">
                <img :src="bannerSrc" alt="FinQuest Family World" class="h-full w-full object-cover object-center" />
                <div class="absolute inset-0 bg-gradient-to-t from-[#1e3a5f]/75 via-[#1e3a5f]/25 to-transparent" />
                <div class="absolute bottom-3 left-5 right-5 text-white">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-[#dbeafe]">Portal Keluarga & Admin</p>
                    <h1 class="text-xl font-extrabold tracking-tight">Masuk Orang Tua</h1>
                </div>
            </div>

            <div class="p-6">
            <p class="text-sm text-[var(--color-ink-muted)]">
                Gunakan email dan kata sandi akun orang tua atau administrator platform.
            </p>

            <form class="mt-6 space-y-4" @submit.prevent="submit" novalidate>
                <div>
                    <label for="email" class="block text-sm font-semibold text-[var(--color-ink)]">Alamat Email</label>
                    <input
                        id="email"
                        v-model="form.email"
                        type="email"
                        autocomplete="email"
                        required
                        class="mt-1.5 block min-h-[44px] w-full rounded-xl border border-[var(--color-line)] bg-[var(--color-surface)] px-3.5 text-sm text-[var(--color-ink)]"
                    />
                    <p v-if="form.errors.email" role="alert" class="mt-1.5 text-xs font-medium text-[var(--color-danger)]">
                        {{ form.errors.email }}
                    </p>
                </div>

                <div>
                    <div class="flex items-center justify-between gap-2">
                        <label for="password" class="block text-sm font-semibold text-[var(--color-ink)]">Kata Sandi</label>
                        <Link :href="route('password.request')" class="text-xs font-semibold text-[var(--color-brand)] hover:underline">
                            Lupa kata sandi?
                        </Link>
                    </div>
                    <input
                        id="password"
                        v-model="form.password"
                        type="password"
                        autocomplete="current-password"
                        required
                        class="mt-1.5 block min-h-[44px] w-full rounded-xl border border-[var(--color-line)] bg-[var(--color-surface)] px-3.5 text-sm text-[var(--color-ink)]"
                    />
                    <p v-if="form.errors.password" role="alert" class="mt-1.5 text-xs font-medium text-[var(--color-danger)]">
                        {{ form.errors.password }}
                    </p>
                </div>

                <label for="remember" class="flex items-center gap-2.5 text-sm text-[var(--color-ink-muted)]">
                    <input
                        id="remember"
                        v-model="form.remember"
                        type="checkbox"
                        class="h-4 w-4 rounded border-[var(--color-line)] accent-[var(--color-brand)]"
                    />
                    <span>Ingat saya di perangkat ini</span>
                </label>

                <button
                    type="submit"
                    :disabled="form.processing"
                    class="fq-btn inline-flex min-h-[48px] w-full items-center justify-center rounded-xl bg-[var(--color-parent)] px-5 text-sm font-bold text-white hover:bg-[var(--color-parent-hover)] disabled:opacity-60"
                >
                    {{ form.processing ? 'Memproses...' : 'Masuk ke Dashboard →' }}
                </button>
            </form>

            <div class="mt-5 space-y-2 border-t border-[var(--color-line)] pt-4 text-center text-sm text-[var(--color-ink-muted)]">
                <p>
                    Belum punya dunia keluarga?
                    <Link :href="route('register')" class="font-semibold text-[var(--color-brand)] hover:underline">
                        Daftar akun orang tua
                    </Link>
                </p>
                <p>
                    Untuk akun anak, silakan buka
                    <Link :href="route('child.login')" class="font-semibold text-[var(--color-brand)] hover:underline">
                        halaman Login Anak
                    </Link>.
                </p>
            </div>
            </div>
        </div>
    </GuestLayout>
</template>
