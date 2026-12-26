<script setup>
import { useForm } from '@inertiajs/vue3';
import GuestLayout from '@/Layouts/GuestLayout.vue';

const form = useForm({
    name: '',
    email: '',
    password: '',
    password_confirmation: '',
    accept_privacy: false,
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
        <div class="mx-auto max-w-lg rounded-2xl border border-[var(--color-line)] bg-[var(--color-surface)] p-6 sm:p-8">
            <h1 class="text-2xl font-bold tracking-tight text-[var(--color-ink)]">Daftar Akun Orang Tua</h1>
            <p class="mt-2 text-sm text-[var(--color-ink-muted)]">
                Setelah mendaftar, Anda dapat langsung membuat Family World dan akun anak tanpa menunggu verifikasi email.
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
                        required
                        class="mt-1.5 block min-h-[44px] w-full rounded-xl border border-[var(--color-line)] bg-[var(--color-surface)] px-3.5 text-sm text-[var(--color-ink)]"
                    />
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

                <div class="rounded-xl bg-[var(--color-surface-muted)] p-3.5">
                    <label for="accept_privacy" class="flex items-start gap-3 text-sm text-[var(--color-ink)]">
                        <input
                            id="accept_privacy"
                            v-model="form.accept_privacy"
                            type="checkbox"
                            class="mt-1 h-4 w-4 rounded border-[var(--color-line)] accent-[var(--color-brand)]"
                        />
                        <span>
                            Saya adalah orang tua/wali yang menyetujui kebijakan privasi v1.0 dan memahami bahwa saldo VRp hanya untuk simulasi edukasi.
                        </span>
                    </label>
                    <p v-if="form.errors.accept_privacy" role="alert" class="mt-1.5 text-xs font-medium text-[var(--color-danger)]">
                        {{ form.errors.accept_privacy }}
                    </p>
                </div>

                <button
                    type="submit"
                    :disabled="form.processing"
                    class="inline-flex min-h-[48px] w-full items-center justify-center rounded-xl bg-[var(--color-brand)] px-5 text-sm font-bold text-white hover:bg-[var(--color-brand-hover)] disabled:opacity-60"
                >
                    {{ form.processing ? 'Mendaftarkan akun...' : 'Daftar sebagai Orang Tua' }}
                </button>
            </form>

            <p class="mt-5 text-center text-sm text-[var(--color-ink-muted)]">
                Sudah punya akun?
                <Link :href="route('login')" class="font-semibold text-[var(--color-brand)] underline-offset-2 hover:underline">
                    Masuk di sini
                </Link>
            </p>
        </div>
    </GuestLayout>
</template>
