<script setup>
import { useForm } from '@inertiajs/vue3';
import GuestLayout from '@/Layouts/GuestLayout.vue';

const form = useForm({
    family_code: '',
    username: '',
    pin: '',
});

const submit = () => {
    form.post(route('child.login'), {
        onFinish: () => form.reset('pin'),
    });
};
</script>

<template>
    <Head title="Login Anak" />
    <GuestLayout>
        <div class="mx-auto max-w-md rounded-2xl border border-[var(--color-line)] bg-[var(--color-surface)] p-6 sm:p-8">
            <h1 class="text-2xl font-bold tracking-tight text-[var(--color-ink)]">Masuk Pemain (Anak)</h1>
            <p class="mt-2 text-sm text-[var(--color-ink-muted)]">
                Minta Kode Keluarga, username, dan PIN dari orang tuamu. Tidak perlu alamat email.
            </p>

            <form class="mt-6 space-y-4" @submit.prevent="submit" novalidate>
                <div>
                    <label for="family_code" class="block text-sm font-semibold text-[var(--color-ink)]">Kode Keluarga</label>
                    <input
                        id="family_code"
                        v-model="form.family_code"
                        type="text"
                        placeholder="Contoh: FQ-8K4M"
                        autocomplete="off"
                        required
                        class="mt-1.5 block min-h-[44px] w-full rounded-xl border border-[var(--color-line)] bg-[var(--color-surface)] px-3.5 text-sm uppercase tracking-wider text-[var(--color-ink)] tabular-nums"
                    />
                    <p v-if="form.errors.family_code" role="alert" class="mt-1.5 text-xs font-medium text-[var(--color-danger)]">
                        {{ form.errors.family_code }}
                    </p>
                </div>

                <div>
                    <label for="username" class="block text-sm font-semibold text-[var(--color-ink)]">Username</label>
                    <input
                        id="username"
                        v-model="form.username"
                        type="text"
                        autocomplete="username"
                        required
                        class="mt-1.5 block min-h-[44px] w-full rounded-xl border border-[var(--color-line)] bg-[var(--color-surface)] px-3.5 text-sm text-[var(--color-ink)]"
                    />
                    <p v-if="form.errors.username" role="alert" class="mt-1.5 text-xs font-medium text-[var(--color-danger)]">
                        {{ form.errors.username }}
                    </p>
                </div>

                <div>
                    <label for="pin" class="block text-sm font-semibold text-[var(--color-ink)]">PIN / Kata Sandi</label>
                    <input
                        id="pin"
                        v-model="form.pin"
                        type="password"
                        autocomplete="current-password"
                        required
                        class="mt-1.5 block min-h-[44px] w-full rounded-xl border border-[var(--color-line)] bg-[var(--color-surface)] px-3.5 text-sm text-[var(--color-ink)]"
                    />
                    <p v-if="form.errors.pin" role="alert" class="mt-1.5 text-xs font-medium text-[var(--color-danger)]">
                        {{ form.errors.pin }}
                    </p>
                </div>

                <button
                    type="submit"
                    :disabled="form.processing"
                    class="inline-flex min-h-[48px] w-full items-center justify-center rounded-xl bg-[var(--color-brand)] px-5 text-sm font-bold text-white hover:bg-[var(--color-brand-hover)] disabled:opacity-60"
                >
                    {{ form.processing ? 'Membuka beranda...' : 'Masuk ke FinQuest' }}
                </button>
            </form>

            <p class="mt-5 text-center text-sm text-[var(--color-ink-muted)]">
                Anda orang tua?
                <Link :href="route('login')" class="font-semibold text-[var(--color-parent)] hover:underline">
                    Masuk di halaman Orang Tua
                </Link>
            </p>
        </div>
    </GuestLayout>
</template>
