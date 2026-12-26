<script setup>
import { useForm } from '@inertiajs/vue3';
import GuestLayout from '@/Layouts/GuestLayout.vue';
import { assetUrl } from '@/lib/asset';

const bannerSrc = assetUrl('/images/landmarks/my-home.jpg');

const form = useForm({
    name: '',
    email: '',
    password: '',
    password_confirmation: '',
});

const submit = () => {
    form.post(route('register'), {
        onFinish: () => form.reset('password', 'password_confirmation'),
    });
};
</script>

<template>
    <Head title="Daftar Akun Orang Tua" />
    <GuestLayout>
        <div class="fq-enter mx-auto max-w-lg overflow-hidden rounded-3xl border-2 border-white/85 bg-white/95 shadow-xl backdrop-blur-md">
            <div class="relative h-24 overflow-hidden">
                <img :src="bannerSrc" alt="Buat Family World" class="h-full w-full object-cover object-center" />
                <div class="absolute inset-0 bg-gradient-to-t from-[#0f5c5c]/80 via-[#0f5c5c]/25 to-transparent" />
                <div class="absolute bottom-3 left-6 right-6 text-white">
                    <h1 class="text-xl font-extrabold tracking-tight">Daftar Akun Orang Tua</h1>
                </div>
            </div>

            <div class="p-6 sm:p-7">
            <p class="text-sm text-[var(--color-ink-muted)]">
                Buat akun untuk mulai mengelola Family World dan akun anak.
            </p>

            <form class="mt-6 space-y-4" @submit.prevent="submit" novalidate>
                <div>
                    <label for="name" class="block text-sm font-semibold text-[var(--color-ink)]">Nama Lengkap</label>
                    <input
                        id="name"
                        v-model="form.name"
                        type="text"
                        autocomplete="name"
                        required
                        class="mt-1.5 block min-h-[44px] w-full rounded-xl border border-[var(--color-line)] bg-[var(--color-surface)] px-3.5 text-sm text-[var(--color-ink)]"
                    />
                    <p v-if="form.errors.name" role="alert" class="mt-1.5 text-xs font-medium text-[var(--color-danger)]">
                        {{ form.errors.name }}
                    </p>
                </div>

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
                    <label for="password" class="block text-sm font-semibold text-[var(--color-ink)]">Kata Sandi</label>
                    <input
                        id="password"
                        v-model="form.password"
                        type="password"
                        autocomplete="new-password"
                        minlength="8"
                        required
                        class="mt-1.5 block min-h-[44px] w-full rounded-xl border border-[var(--color-line)] bg-[var(--color-surface)] px-3.5 text-sm text-[var(--color-ink)]"
                    />
                    <p class="mt-1 text-xs text-[var(--color-ink-muted)]">Minimal 8 karakter.</p>
                    <p v-if="form.errors.password" role="alert" class="mt-1.5 text-xs font-medium text-[var(--color-danger)]">
                        {{ form.errors.password }}
                    </p>
                </div>

                <div>
                    <label for="password_confirmation" class="block text-sm font-semibold text-[var(--color-ink)]">Konfirmasi Kata Sandi</label>
                    <input
                        id="password_confirmation"
                        v-model="form.password_confirmation"
                        type="password"
                        autocomplete="new-password"
                        required
                        class="mt-1.5 block min-h-[44px] w-full rounded-xl border border-[var(--color-line)] bg-[var(--color-surface)] px-3.5 text-sm text-[var(--color-ink)]"
                    />
                </div>

                <button
                    type="submit"
                    :disabled="form.processing"
                    class="fq-btn inline-flex min-h-[48px] w-full items-center justify-center rounded-xl bg-[var(--color-brand)] px-5 text-sm font-bold text-white hover:bg-[var(--color-brand-hover)] disabled:opacity-60"
                >
                    {{ form.processing ? 'Mendaftarkan akun...' : 'Daftar sebagai Orang Tua →' }}
                </button>
            </form>

            <p class="mt-5 text-center text-sm text-[var(--color-ink-muted)]">
                Sudah punya akun?
                <Link :href="route('login')" class="font-semibold text-[var(--color-brand)] underline-offset-2 hover:underline">
                    Masuk di sini
                </Link>
            </p>
            </div>
        </div>
    </GuestLayout>
</template>
