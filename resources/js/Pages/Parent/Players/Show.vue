<script setup>
import { useForm } from '@inertiajs/vue3';
import ParentLayout from '@/Layouts/ParentLayout.vue';
import AvatarBadge from '@/Components/AvatarBadge.vue';

const props = defineProps({
    player: {
        type: Object,
        required: true,
    },
    learningProgress: {
        type: Object,
        required: true,
    },
    recentQuests: {
        type: Array,
        default: () => [],
    },
    earnedAchievements: {
        type: Array,
        default: () => [],
    },
    familyCode: {
        type: String,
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
    status: props.player.status,
    pin: '',
});

const submit = () => {
    form.patch(route('parent.players.update', props.player.id), {
        onSuccess: () => form.reset('pin'),
    });
};
</script>

<template>
    <Head :title="`Kelola ${player.display_name}`" />
    <ParentLayout>
        <div class="mb-5">
            <Link :href="route('parent.players.index')" class="text-sm font-semibold text-[var(--color-brand)] hover:underline">
                Kembali ke daftar akun anak
            </Link>
        </div>

        <div class="mx-auto max-w-xl rounded-2xl border border-[var(--color-line)] bg-[var(--color-surface)] p-6 sm:p-8">
            <div class="flex items-center gap-4 border-b border-[var(--color-line)] pb-5">
                <AvatarBadge :name="player.display_name" :avatar-key="form.avatar_key" :avatars="avatars" size="lg" />
                <div class="min-w-0">
                    <h1 class="text-2xl font-bold text-[var(--color-ink)]">{{ player.display_name }}</h1>
                    <p class="text-sm text-[var(--color-ink-muted)]">
                        Kode Keluarga: <strong class="tabular-nums">{{ familyCode }}</strong> · Username: <strong>{{ player.login_username }}</strong>
                    </p>
                    <p class="mt-1 text-xs font-semibold text-[var(--color-brand)] tabular-nums">
                        Dompet: {{ player.wallet_balance_label }} · Tabungan: {{ player.savings_balance_label }} · Deposito: {{ player.deposits_balance_label }}
                    </p>
                </div>
            </div>

            <form class="mt-6 space-y-4" @submit.prevent="submit" novalidate>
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
                    <label for="avatar_key" class="block text-sm font-semibold text-[var(--color-ink)]">Avatar</label>
                    <select
                        id="avatar_key"
                        v-model="form.avatar_key"
                        class="mt-1.5 block min-h-[44px] w-full rounded-xl border border-[var(--color-line)] bg-[var(--color-surface)] px-3.5 text-sm text-[var(--color-ink)]"
                    >
                        <option v-for="avatar in avatars" :key="avatar.key" :value="avatar.key">
                            {{ avatar.label }}
                        </option>
                    </select>
                </div>

                <div>
                    <label for="status" class="block text-sm font-semibold text-[var(--color-ink)]">Status Akun</label>
                    <select
                        id="status"
                        v-model="form.status"
                        class="mt-1.5 block min-h-[44px] w-full rounded-xl border border-[var(--color-line)] bg-[var(--color-surface)] px-3.5 text-sm text-[var(--color-ink)]"
                    >
                        <option value="active">Aktif</option>
                        <option value="inactive">Nonaktif (akun tidak bisa login)</option>
                    </select>
                </div>

                <div>
                    <label for="pin" class="block text-sm font-semibold text-[var(--color-ink)]">Reset PIN Baru (Opsional)</label>
                    <input
                        id="pin"
                        v-model="form.pin"
                        type="password"
                        placeholder="Kosongkan jika tidak ingin mengganti PIN"
                        class="mt-1.5 block min-h-[44px] w-full rounded-xl border border-[var(--color-line)] bg-[var(--color-surface)] px-3.5 text-sm text-[var(--color-ink)]"
                    />
                    <p v-if="form.errors.pin" role="alert" class="mt-1.5 text-xs font-medium text-[var(--color-danger)]">
                        {{ form.errors.pin }}
                    </p>
                </div>

                <button
                    type="submit"
                    :disabled="form.processing"
                    class="inline-flex min-h-[48px] w-full items-center justify-center rounded-xl bg-[var(--color-parent)] px-5 text-sm font-bold text-white hover:bg-[var(--color-parent-hover)] disabled:opacity-60"
                >
                    {{ form.processing ? 'Menyimpan perubahan...' : 'Simpan Perubahan' }}
                </button>
            </form>
        </div>

        <section class="mx-auto mt-6 max-w-xl rounded-2xl border border-[var(--color-line)] bg-[var(--color-surface)] p-6 sm:p-8">
            <h2 class="text-lg font-bold text-[var(--color-ink)]">Kemajuan Belajar Anak</h2>
            <div class="mt-4 grid gap-3 sm:grid-cols-2">
                <div class="rounded-xl bg-[var(--color-brand-soft)] p-4">
                    <p class="text-xs font-semibold text-[var(--color-brand)]">Pelajaran Selesai</p>
                    <p class="mt-1 text-2xl font-extrabold text-[var(--color-ink)] tabular-nums">
                        {{ learningProgress.completed_lessons }} / {{ learningProgress.total_lessons }}
                    </p>
                </div>
                <div class="rounded-xl bg-[var(--color-parent-soft)] p-4">
                    <p class="text-xs font-semibold text-[var(--color-parent)]">Kuis Lulus</p>
                    <p class="mt-1 text-2xl font-extrabold text-[var(--color-ink)] tabular-nums">
                        {{ learningProgress.passed_quizzes }} / {{ learningProgress.total_quizzes }}
                    </p>
                </div>
            </div>

            <div class="mt-5">
                <h3 class="text-sm font-bold text-[var(--color-ink)]">Percobaan Kuis Terbaru</h3>
                <p v-if="learningProgress.recent_attempts.length === 0" class="mt-2 text-sm text-[var(--color-ink-muted)]">
                    Belum ada percobaan kuis yang diselesaikan.
                </p>
                <ul v-else class="mt-2 divide-y divide-[var(--color-line)] text-sm">
                    <li v-for="attempt in learningProgress.recent_attempts" :key="attempt.id" class="flex items-center justify-between gap-3 py-2.5">
                        <div class="min-w-0">
                            <p class="truncate font-semibold text-[var(--color-ink)]">{{ attempt.quiz_title }}</p>
                            <p class="text-xs text-[var(--color-ink-muted)] tabular-nums">{{ attempt.submitted_at_label }}</p>
                        </div>
                        <span
                            class="shrink-0 rounded-md px-2.5 py-0.5 text-xs font-bold tabular-nums"
                            :class="
                                attempt.is_passed
                                    ? 'bg-[var(--color-brand-soft)] text-[var(--color-brand)]'
                                    : 'bg-[var(--color-danger-soft)] text-[var(--color-danger)]'
                            "
                        >
                            Skor {{ attempt.score }}
                        </span>
                    </li>
                </ul>
            </div>
        </section>

        <section class="mx-auto mt-6 max-w-xl rounded-2xl border border-[var(--color-line)] bg-[var(--color-surface)] p-6 sm:p-8">
            <h2 class="text-lg font-bold text-[var(--color-ink)]">Misi & Badge Pencapaian</h2>

            <div class="mt-4">
                <h3 class="text-sm font-bold text-[var(--color-ink)]">Aktivitas Misi Terbaru</h3>
                <p v-if="recentQuests.length === 0" class="mt-2 text-sm text-[var(--color-ink-muted)]">Belum ada aktivitas misi anak.</p>
                <ul v-else class="mt-2 divide-y divide-[var(--color-line)] text-sm">
                    <li v-for="q in recentQuests" :key="q.id" class="flex items-center justify-between gap-3 py-2.5">
                        <div class="min-w-0">
                            <p class="truncate font-semibold text-[var(--color-ink)]">{{ q.title }}</p>
                            <p class="text-xs text-[var(--color-ink-muted)] tabular-nums">{{ q.frequency }} · Progres {{ q.progress_value }}/{{ q.target_value }}</p>
                        </div>
                        <span
                            class="shrink-0 rounded-md px-2 py-0.5 text-xs font-bold"
                            :class="q.status === 'rewarded' ? 'bg-[var(--color-brand-soft)] text-[var(--color-brand)]' : q.status === 'completed' ? 'bg-[var(--color-accent-soft)] text-[var(--color-accent)]' : 'bg-[var(--color-surface-muted)] text-[var(--color-ink-muted)]'"
                        >
                            {{ q.status === 'rewarded' ? 'Diklaim' : q.status === 'completed' ? 'Selesai' : 'Berjalan' }}
                        </span>
                    </li>
                </ul>
            </div>

            <div class="mt-6">
                <h3 class="text-sm font-bold text-[var(--color-ink)]">Badge Diraih ({{ earnedAchievements.length }})</h3>
                <p v-if="earnedAchievements.length === 0" class="mt-2 text-sm text-[var(--color-ink-muted)]">Belum ada badge yang diraih.</p>
                <div v-else class="mt-2 flex flex-wrap gap-2">
                    <span
                        v-for="badge in earnedAchievements"
                        :key="badge.id"
                        class="inline-flex items-center gap-1.5 rounded-lg px-2.5 py-1 text-xs font-bold text-white"
                        :style="{ backgroundColor: badge.badge_color }"
                    >
                        {{ badge.title }} ({{ badge.awarded_at_label }})
                    </span>
                </div>
            </div>
        </section>
    </ParentLayout>
</template>
