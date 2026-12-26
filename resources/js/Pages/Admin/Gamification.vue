<script setup>
import { useForm } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';

const props = defineProps({
    quests: { type: Array, required: true },
    achievements: { type: Array, required: true },
    players: { type: Array, required: true },
});

const questForm = useForm({
    title: '',
    description: '',
    frequency: 'daily',
    rule_type: 'complete_lesson',
    target_value: 1,
    xp_reward: 15,
    vrp_reward: 0,
});

const achForm = useForm({
    title: '',
    description: '',
    criteria_type: 'lessons_completed',
    criteria_value: 1,
    badge_color: '#0F5C5C',
});

const xpForm = useForm({
    player_id: props.players[0]?.id ?? '',
    delta: 10,
    reason: '',
});

const toggleForm = useForm({});

const saveQuest = () => questForm.post(route('admin.gamification.quests.store'), { onSuccess: () => questForm.reset('title', 'description') });
const saveAch = () => achForm.post(route('admin.gamification.achievements.store'), { onSuccess: () => achForm.reset('title', 'description') });
const submitXp = () => {
    if (!xpForm.player_id) return;
    xpForm.post(route('admin.gamification.players.adjust-xp', xpForm.player_id), { onSuccess: () => xpForm.reset('reason') });
};
</script>

<template>
    <Head title="Admin: Misi, Badge & XP" />
    <AdminLayout>
        <div class="border-b border-[var(--color-line)] pb-5">
            <h1 class="text-2xl font-extrabold tracking-tight">Template Misi, Achievement & Penyesuaian XP</h1>
            <p class="mt-1 text-sm text-[var(--color-ink-muted)]">Semua perubahan dan penyesuaian XP wajib beralasan dan tercatat di audit log.</p>
        </div>

        <div class="mt-6 grid gap-6 lg:grid-cols-3">
            <form class="space-y-3 rounded-2xl border border-[var(--color-line)] bg-[var(--color-surface)] p-5" @submit.prevent="saveQuest">
                <h2 class="text-base font-bold">Tambah Template Misi</h2>
                <input v-model="questForm.title" type="text" placeholder="Judul misi" required class="block min-h-[42px] w-full rounded-xl border border-[var(--color-line)] px-3 text-sm" />
                <input v-model="questForm.description" type="text" placeholder="Deskripsi" required class="block min-h-[42px] w-full rounded-xl border border-[var(--color-line)] px-3 text-sm" />
                <div class="grid grid-cols-2 gap-2">
                    <select v-model="questForm.frequency" class="min-h-[40px] rounded-lg border border-[var(--color-line)] px-2 text-xs">
                        <option value="daily">daily</option>
                        <option value="weekly">weekly</option>
                        <option value="special">special</option>
                    </select>
                    <select v-model="questForm.rule_type" class="min-h-[40px] rounded-lg border border-[var(--color-line)] px-2 text-xs">
                        <option value="complete_lesson">complete_lesson</option>
                        <option value="pass_quiz">pass_quiz</option>
                        <option value="savings_deposit">savings_deposit</option>
                        <option value="open_deposit">open_deposit</option>
                        <option value="complete_module">complete_module</option>
                    </select>
                </div>
                <div class="grid grid-cols-3 gap-2">
                    <input v-model="questForm.target_value" type="number" min="1" placeholder="Target" class="min-h-[40px] rounded-lg border border-[var(--color-line)] px-2 text-xs tabular-nums" />
                    <input v-model="questForm.xp_reward" type="number" min="0" placeholder="XP" class="min-h-[40px] rounded-lg border border-[var(--color-line)] px-2 text-xs tabular-nums" />
                    <input v-model="questForm.vrp_reward" type="number" min="0" placeholder="VRp" class="min-h-[40px] rounded-lg border border-[var(--color-line)] px-2 text-xs tabular-nums" />
                </div>
                <button type="submit" :disabled="questForm.processing" class="min-h-[42px] w-full rounded-xl bg-[var(--color-parent)] text-sm font-bold text-white">Simpan Misi</button>
            </form>

            <form class="space-y-3 rounded-2xl border border-[var(--color-line)] bg-[var(--color-surface)] p-5" @submit.prevent="saveAch">
                <h2 class="text-base font-bold">Tambah Achievement</h2>
                <input v-model="achForm.title" type="text" placeholder="Judul badge" required class="block min-h-[42px] w-full rounded-xl border border-[var(--color-line)] px-3 text-sm" />
                <input v-model="achForm.description" type="text" placeholder="Deskripsi" required class="block min-h-[42px] w-full rounded-xl border border-[var(--color-line)] px-3 text-sm" />
                <select v-model="achForm.criteria_type" class="block min-h-[40px] w-full rounded-lg border border-[var(--color-line)] px-2 text-xs">
                    <option value="lessons_completed">lessons_completed</option>
                    <option value="quizzes_passed">quizzes_passed</option>
                    <option value="perfect_quiz">perfect_quiz</option>
                    <option value="savings_deposit_count">savings_deposit_count</option>
                    <option value="deposit_opened_count">deposit_opened_count</option>
                    <option value="quests_completed">quests_completed</option>
                    <option value="total_xp">total_xp</option>
                </select>
                <div class="grid grid-cols-2 gap-2">
                    <input v-model="achForm.criteria_value" type="number" min="1" placeholder="Nilai" class="min-h-[40px] rounded-lg border border-[var(--color-line)] px-2 text-xs tabular-nums" />
                    <input v-model="achForm.badge_color" type="text" placeholder="#0F5C5C" class="min-h-[40px] rounded-lg border border-[var(--color-line)] px-2 text-xs" />
                </div>
                <button type="submit" :disabled="achForm.processing" class="min-h-[42px] w-full rounded-xl bg-[var(--color-brand)] text-sm font-bold text-white">Simpan Badge</button>
            </form>

            <form class="space-y-3 rounded-2xl border border-[var(--color-line)] bg-[var(--color-surface)] p-5" @submit.prevent="submitXp">
                <h2 class="text-base font-bold">Penyesuaian XP Manual</h2>
                <select v-model="xpForm.player_id" class="block min-h-[42px] w-full rounded-xl border border-[var(--color-line)] px-3 text-sm">
                    <option v-for="p in players" :key="p.id" :value="p.id">{{ p.display_name }} ({{ p.family_name }} · {{ p.total_xp }} XP)</option>
                </select>
                <input v-model="xpForm.delta" type="number" required placeholder="Contoh: 25 atau -10" class="block min-h-[42px] w-full rounded-xl border border-[var(--color-line)] px-3 text-sm tabular-nums" />
                <input v-model="xpForm.reason" type="text" required minlength="5" placeholder="Alasan wajib (dicatat di audit log)" class="block min-h-[42px] w-full rounded-xl border border-[var(--color-line)] px-3 text-sm" />
                <button type="submit" :disabled="xpForm.processing || !xpForm.player_id" class="min-h-[42px] w-full rounded-xl bg-[var(--color-accent)] text-sm font-bold text-white disabled:opacity-60">Catat Penyesuaian XP</button>
            </form>
        </div>

        <div class="mt-8 grid gap-6 lg:grid-cols-2">
            <section class="rounded-2xl border border-[var(--color-line)] bg-[var(--color-surface)] p-5">
                <h2 class="text-base font-bold">Daftar Template Misi ({{ quests.length }})</h2>
                <ul class="mt-3 divide-y divide-[var(--color-line)] text-sm">
                    <li v-for="q in quests" :key="q.id" class="flex items-center justify-between gap-2 py-2.5">
                        <div>
                            <p class="font-semibold">{{ q.title }}</p>
                            <p class="text-xs text-[var(--color-ink-muted)] tabular-nums">{{ q.frequency }} · {{ q.rule_type }} ({{ q.target_value }}) · +{{ q.xp_reward }} XP</p>
                        </div>
                        <button
                            type="button"
                            class="rounded-md px-2.5 py-1 text-xs font-bold"
                            :class="q.is_active ? 'bg-[var(--color-brand-soft)] text-[var(--color-brand)]' : 'bg-[var(--color-danger-soft)] text-[var(--color-danger)]'"
                            @click="toggleForm.patch(route('admin.gamification.quests.toggle', q.id), { preserveScroll: true })"
                        >
                            {{ q.is_active ? 'Aktif' : 'Nonaktif' }}
                        </button>
                    </li>
                </ul>
            </section>

            <section class="rounded-2xl border border-[var(--color-line)] bg-[var(--color-surface)] p-5">
                <h2 class="text-base font-bold">Daftar Achievement ({{ achievements.length }})</h2>
                <ul class="mt-3 divide-y divide-[var(--color-line)] text-sm">
                    <li v-for="a in achievements" :key="a.id" class="flex items-center justify-between gap-2 py-2.5">
                        <div>
                            <p class="font-semibold">{{ a.title }}</p>
                            <p class="text-xs text-[var(--color-ink-muted)] tabular-nums">{{ a.criteria_type }} >= {{ a.criteria_value }}</p>
                        </div>
                        <button
                            type="button"
                            class="rounded-md px-2.5 py-1 text-xs font-bold"
                            :class="a.is_active ? 'bg-[var(--color-brand-soft)] text-[var(--color-brand)]' : 'bg-[var(--color-danger-soft)] text-[var(--color-danger)]'"
                            @click="toggleForm.patch(route('admin.gamification.achievements.toggle', a.id), { preserveScroll: true })"
                        >
                            {{ a.is_active ? 'Aktif' : 'Nonaktif' }}
                        </button>
                    </li>
                </ul>
            </section>
        </div>
    </AdminLayout>
</template>
