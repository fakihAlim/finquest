<script setup>
import { useForm } from '@inertiajs/vue3';
import ChildLayout from '@/Layouts/ChildLayout.vue';
import AvatarBadge from '@/Components/AvatarBadge.vue';

const props = defineProps({
    player: {
        type: Object,
        required: true,
    },
    avatars: {
        type: Array,
        required: true,
    },
});

const form = useForm({
    display_name: props.player.display_name,
    avatar_key: props.player.avatar_key,
});

const submit = () => {
    form.patch(route('play.profile.update'));
};
</script>

<template>
    <Head title="Profil & Avatar" />
    <ChildLayout>
        <div class="mx-auto max-w-xl rounded-2xl border border-[var(--color-line)] bg-[var(--color-surface)] p-6 sm:p-8">
            <div class="flex items-center gap-4 border-b border-[var(--color-line)] pb-5">
                <AvatarBadge :name="form.display_name || player.display_name" :avatar-key="form.avatar_key" :avatars="avatars" size="lg" />
                <div>
                    <h1 class="text-2xl font-bold text-[var(--color-ink)]">Profil & Avatar</h1>
                    <p class="text-sm text-[var(--color-ink-muted)]">Username login: <strong>{{ player.login_username }}</strong></p>
                </div>
            </div>

            <form class="mt-6 space-y-5" @submit.prevent="submit" novalidate>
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

                <fieldset>
                    <legend class="text-sm font-semibold text-[var(--color-ink)]">Pilih Avatar</legend>
                    <div class="mt-2 grid grid-cols-2 gap-3 sm:grid-cols-3">
                        <label
                            v-for="avatar in avatars"
                            :key="avatar.key"
                            :for="`child-avatar-${avatar.key}`"
                            class="flex min-h-[44px] flex-col items-center gap-2 rounded-xl border p-3 text-center text-xs font-semibold transition-colors focus-within:outline-2 focus-within:outline-offset-2 focus-within:outline-[var(--color-brand)]"
                            :class="
                                form.avatar_key === avatar.key
                                    ? 'border-[var(--color-brand)] bg-[var(--color-brand-soft)] text-[var(--color-brand)]'
                                    : 'border-[var(--color-line)] bg-[var(--color-surface)] text-[var(--color-ink-muted)] hover:bg-[var(--color-surface-muted)]'
                            "
                        >
                            <input
                                :id="`child-avatar-${avatar.key}`"
                                v-model="form.avatar_key"
                                type="radio"
                                :value="avatar.key"
                                class="sr-only"
                            />
                            <AvatarBadge :name="avatar.label" :avatar-key="avatar.key" :avatars="avatars" />
                            <span>{{ avatar.label }}</span>
                        </label>
                    </div>
                    <p v-if="form.errors.avatar_key" role="alert" class="mt-1.5 text-xs font-medium text-[var(--color-danger)]">
                        {{ form.errors.avatar_key }}
                    </p>
                </fieldset>

                <button
                    type="submit"
                    :disabled="form.processing"
                    class="inline-flex min-h-[48px] w-full items-center justify-center rounded-xl bg-[var(--color-brand)] px-5 text-sm font-bold text-white hover:bg-[var(--color-brand-hover)] disabled:opacity-60"
                >
                    {{ form.processing ? 'Menyimpan profil...' : 'Simpan Profil' }}
                </button>
            </form>
        </div>
    </ChildLayout>
</template>
