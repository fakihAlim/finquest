<script setup>
import { useForm } from '@inertiajs/vue3';
import GuestLayout from '@/Layouts/GuestLayout.vue';

defineProps({
    status: {
        type: String,
        default: null,
    },
});

const form = useForm({
    email: '',
});

const submit = () => {
    form.post(route('password.email'));
};
</script>

<template>
    <Head title="Lupa Kata Sandi" />
    <GuestLayout>
        <div class="mx-auto max-w-md rounded-2xl border border-[var(--color-line)] bg-[var(--color-surface)] p-6 sm:p-8">
            <h1 class="text-2xl font-bold tracking-tight text-[var(--color-ink)]">Atur Ulang Kata Sandi</h1>
            <p class="mt-2 text-sm text-[var(--color-ink-muted)]">
                Masukkan alamat email akun orang tua Anda untuk menerima tautan reset kata sandi.
            </p>

            <form class="mt-6 space-y-4" @submit.prevent="submit" novalidate>
                <div>
                    <label for="email" class="block text-sm font-semibold text-[var(--color-ink)]">Alamat Email</label>
                    <input
                        id="email"
                        v-model="form.email"
                        type="email"
                        required
                        class="mt-1.5 block min-h-[44px] w-full rounded-xl border border-[var(--color-line)] bg-[var(--color-surface)] px-3.5 text-sm text-[var(--color-ink)]"
                    />
                    <p v-if="form.errors.email" role="alert" class="mt-1.5 text-xs font-medium text-[var(--color-danger)]">
                        {{ form.errors.email }}
                    </p>
                </div>

                <button
                    type="submit"
                    :disabled="form.processing"
                    class="inline-flex min-h-[48px] w-full items-center justify-center rounded-xl bg-[var(--color-parent)] px-5 text-sm font-bold text-white hover:bg-[var(--color-parent-hover)] disabled:opacity-60"
                >
                    {{ form.processing ? 'Mengirim...' : 'Kirim Tautan Reset' }}
                </button>
            </form>

            <p class="mt-5 text-center text-sm text-[var(--color-ink-muted)]">
                <Link :href="route('login')" class="font-semibold text-[var(--color-brand)] hover:underline">
                    Kembali ke halaman Login
                </Link>
            </p>
        </div>
    </GuestLayout>
</template>
