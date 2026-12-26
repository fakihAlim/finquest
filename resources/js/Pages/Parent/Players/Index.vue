<script setup>
import { useForm } from '@inertiajs/vue3';
import ParentLayout from '@/Layouts/ParentLayout.vue';
import AvatarBadge from '@/Components/AvatarBadge.vue';

const props = defineProps({
    family: {
        type: Object,
        required: true,
    },
    players: {
        type: Array,
        required: true,
    },
    avatars: {
        type: Array,
        required: true,
    },
    policyVersion: {
        type: String,
        default: '1.0',
    },
});

const form = useForm({
    display_name: '',
    login_username: '',
    pin: '',
    avatar_key: props.avatars[0]?.key || 'penjelajah_1',
    consent_accepted: false,
});

const submit = () => {
    form.post(route('parent.players.store'), {
        onSuccess: () => form.reset('display_name', 'login_username', 'pin', 'consent_accepted'),
    });
};
</script>

<template>
    <Head title="Manajemen Akun Anak" />
    <ParentLayout>
        <div class="border-b border-[var(--color-line)] pb-5">
            <h1 class="text-2xl font-extrabold tracking-tight text-[var(--color-ink)]">Akun Anak</h1>
            <p class="mt-1 text-sm text-[var(--color-ink-muted)]">
                Bagikan Kode Keluarga
                <strong class="rounded bg-[var(--color-accent-soft)] px-2 py-0.5 font-bold tracking-wider text-[var(--color-accent)] tabular-nums">
                    {{ family.family_code }}
                </strong>
                bersama username dan PIN untuk login anak di halaman Login Anak.
            </p>
        </div>

        <div class="mt-6 grid gap-6 lg:grid-cols-12">
            <section class="rounded-2xl border border-[var(--color-line)] bg-[var(--color-surface)] p-6 lg:col-span-5">
                <h2 class="text-lg font-bold text-[var(--color-ink)]">Tambah Akun Anak Baru</h2>
                <form class="mt-5 space-y-4" @submit.prevent="submit" novalidate>
                    <div>
                        <label for="display_name" class="block text-sm font-semibold text-[var(--color-ink)]">Nama Tampilan</label>
                        <input
                            id="display_name"
                            v-model="form.display_name"
                            type="text"
                            required
                            class="mt-1.5 block min-h-[44px] w-full rounded-xl border border-[var(--color-line)] bg-[var(--color-surface)] px-3.5 text-sm text-[var(--color-ink)]"
                        />
                        <p v-if="form.errors.display_name" role="alert" class="mt-1.5 text-xs font-medium text-[var(--color-danger)]">
                            {{ form.errors.display_name }}
                        </p>
                    </div>

                    <div>
                        <label for="login_username" class="block text-sm font-semibold text-[var(--color-ink)]">Username Login</label>
                        <input
                            id="login_username"
                            v-model="form.login_username"
                            type="text"
                            placeholder="Contoh: raka_01"
                            required
                            class="mt-1.5 block min-h-[44px] w-full rounded-xl border border-[var(--color-line)] bg-[var(--color-surface)] px-3.5 text-sm text-[var(--color-ink)]"
                        />
                        <p v-if="form.errors.login_username" role="alert" class="mt-1.5 text-xs font-medium text-[var(--color-danger)]">
                            {{ form.errors.login_username }}
                        </p>
                    </div>

                    <div>
                        <label for="pin" class="block text-sm font-semibold text-[var(--color-ink)]">PIN / Kata Sandi Anak</label>
                        <input
                            id="pin"
                            v-model="form.pin"
                            type="password"
                            placeholder="Minimal 4 karakter"
                            required
                            class="mt-1.5 block min-h-[44px] w-full rounded-xl border border-[var(--color-line)] bg-[var(--color-surface)] px-3.5 text-sm text-[var(--color-ink)]"
                        />
                        <p v-if="form.errors.pin" role="alert" class="mt-1.5 text-xs font-medium text-[var(--color-danger)]">
                            {{ form.errors.pin }}
                        </p>
                    </div>

                    <fieldset>
                        <legend class="text-sm font-semibold text-[var(--color-ink)]">Pilih Avatar Awal</legend>
                        <div class="mt-2 grid grid-cols-2 gap-2 sm:grid-cols-3">
                            <label
                                v-for="avatar in avatars"
                                :key="avatar.key"
                                :for="`avatar-${avatar.key}`"
                                class="flex min-h-[44px] flex-col items-center gap-1.5 rounded-xl border p-2.5 text-center text-xs font-medium transition-colors focus-within:outline-2 focus-within:outline-offset-2 focus-within:outline-[var(--color-brand)]"
                                :class="
                                    form.avatar_key === avatar.key
                                        ? 'border-[var(--color-brand)] bg-[var(--color-brand-soft)] text-[var(--color-brand)]'
                                        : 'border-[var(--color-line)] bg-[var(--color-surface)] text-[var(--color-ink-muted)] hover:bg-[var(--color-surface-muted)]'
                                "
                            >
                                <input
                                    :id="`avatar-${avatar.key}`"
                                    v-model="form.avatar_key"
                                    type="radio"
                                    :value="avatar.key"
                                    class="sr-only"
                                />
                                <AvatarBadge :name="avatar.label" :avatar-key="avatar.key" :avatars="avatars" size="sm" />
                                <span class="leading-tight">{{ avatar.label }}</span>
                            </label>
                        </div>
                        <p v-if="form.errors.avatar_key" role="alert" class="mt-1.5 text-xs font-medium text-[var(--color-danger)]">
                            {{ form.errors.avatar_key }}
                        </p>
                    </fieldset>

                    <div class="rounded-xl bg-[var(--color-surface-muted)] p-3.5">
                        <label for="consent_accepted" class="flex items-start gap-2.5 text-xs leading-relaxed text-[var(--color-ink)]">
                            <input
                                id="consent_accepted"
                                v-model="form.consent_accepted"
                                type="checkbox"
                                class="mt-0.5 h-4 w-4 rounded border-[var(--color-line)] accent-[var(--color-brand)]"
                            />
                            <span>
                                Saya menyetujui pembuatan akun anak ini sesuai kebijakan privasi v{{ policyVersion }} tanpa mengumpulkan email anak.
                            </span>
                        </label>
                        <p v-if="form.errors.consent_accepted" role="alert" class="mt-1.5 text-xs font-medium text-[var(--color-danger)]">
                            {{ form.errors.consent_accepted }}
                        </p>
                    </div>

                    <button
                        type="submit"
                        :disabled="form.processing"
                        class="inline-flex min-h-[48px] w-full items-center justify-center rounded-xl bg-[var(--color-brand)] px-5 text-sm font-bold text-white hover:bg-[var(--color-brand-hover)] disabled:opacity-60"
                    >
                        {{ form.processing ? 'Membuat akun...' : 'Buat Akun Anak' }}
                    </button>
                </form>
            </section>

            <section class="rounded-2xl border border-[var(--color-line)] bg-[var(--color-surface)] p-6 lg:col-span-7">
                <h2 class="text-lg font-bold text-[var(--color-ink)]">Daftar Anak ({{ players.length }})</h2>

                <div v-if="players.length === 0" class="mt-6 rounded-xl border border-dashed border-[var(--color-line)] bg-[var(--color-paper)] p-6 text-center">
                    <p class="text-sm font-semibold text-[var(--color-ink)]">Belum ada akun anak.</p>
                    <p class="mt-1 text-sm text-[var(--color-ink-muted)]">Gunakan formulir di samping untuk membuat akun anak pertama.</p>
                </div>

                <ul v-else class="mt-4 divide-y divide-[var(--color-line)]">
                    <li v-for="player in players" :key="player.id" class="flex flex-wrap items-center justify-between gap-3 py-4">
                        <div class="flex min-w-0 items-center gap-3">
                            <AvatarBadge :name="player.display_name" :avatar-key="player.avatar_key" :avatars="avatars" />
                            <div class="min-w-0">
                                <p class="truncate text-sm font-bold text-[var(--color-ink)]">{{ player.display_name }}</p>
                                <p class="text-xs text-[var(--color-ink-muted)]">
                                    Username: <strong>{{ player.login_username }}</strong> · Level {{ player.current_level }} · {{ player.total_xp }} XP
                                </p>
                            </div>
                        </div>
                        <div class="flex items-center gap-2">
                            <span
                                class="rounded-md px-2 py-0.5 text-xs font-semibold"
                                :class="
                                    player.status === 'active'
                                        ? 'bg-[var(--color-brand-soft)] text-[var(--color-brand)]'
                                        : 'bg-[var(--color-danger-soft)] text-[var(--color-danger)]'
                                "
                            >
                                {{ player.status === 'active' ? 'Aktif' : 'Nonaktif' }}
                            </span>
                            <Link
                                :href="route('parent.players.show', player.id)"
                                class="inline-flex min-h-[40px] items-center rounded-lg border border-[var(--color-line)] px-3.5 text-xs font-semibold text-[var(--color-ink)] hover:bg-[var(--color-surface-muted)]"
                            >
                                Kelola
                            </Link>
                        </div>
                    </li>
                </ul>
            </section>
        </div>
    </ParentLayout>
</template>
