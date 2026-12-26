<script setup>
import { ref } from 'vue';
import { router, useForm } from '@inertiajs/vue3';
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

const editingQuestId = ref(null);
const editQuestForm = useForm({
    title: '',
    description: '',
    frequency: 'daily',
    rule_type: 'complete_lesson',
    target_value: 1,
    xp_reward: 0,
    vrp_reward: 0,
});

const editingAchId = ref(null);
const editAchForm = useForm({
    title: '',
    description: '',
    criteria_type: 'lessons_completed',
    criteria_value: 1,
    badge_color: '#0F5C5C',
});

const saveQuest = () => questForm.post(route('admin.gamification.quests.store'), {
    preserveScroll: true,
    onSuccess: () => questForm.reset('title', 'description'),
});

const startEditQuest = (q) => {
    editingQuestId.value = q.id;
    editQuestForm.clearErrors();
    editQuestForm.title = q.title;
    editQuestForm.description = q.description;
    editQuestForm.frequency = q.frequency;
    editQuestForm.rule_type = q.rule_type;
    editQuestForm.target_value = q.target_value;
    editQuestForm.xp_reward = q.xp_reward;
    editQuestForm.vrp_reward = q.vrp_reward;
};

const cancelEditQuest = () => {
    editingQuestId.value = null;
    editQuestForm.clearErrors();
};

const updateQuest = (id) => {
    editQuestForm.patch(route('admin.gamification.quests.update', id), {
        preserveScroll: true,
        onSuccess: () => {
            editingQuestId.value = null;
        },
    });
};

const deleteQuest = (q) => {
    if (!window.confirm(`Hapus template misi "${q.title}" secara permanen?`)) return;
    router.delete(route('admin.gamification.quests.destroy', q.id), {
        preserveScroll: true,
    });
};

const saveAch = () => achForm.post(route('admin.gamification.achievements.store'), {
    preserveScroll: true,
    onSuccess: () => achForm.reset('title', 'description'),
});

const startEditAch = (a) => {
    editingAchId.value = a.id;
    editAchForm.clearErrors();
    editAchForm.title = a.title;
    editAchForm.description = a.description;
    editAchForm.criteria_type = a.criteria_type;
    editAchForm.criteria_value = a.criteria_value;
    editAchForm.badge_color = a.badge_color;
};

const cancelEditAch = () => {
    editingAchId.value = null;
    editAchForm.clearErrors();
};

const updateAch = (id) => {
    editAchForm.patch(route('admin.gamification.achievements.update', id), {
        preserveScroll: true,
        onSuccess: () => {
            editingAchId.value = null;
        },
    });
};

const deleteAch = (a) => {
    if (!window.confirm(`Hapus achievement "${a.title}" secara permanen?`)) return;
    router.delete(route('admin.gamification.achievements.destroy', a.id), {
        preserveScroll: true,
    });
};

const submitXp = () => {
    if (!xpForm.player_id) return;
    xpForm.post(route('admin.gamification.players.adjust-xp', xpForm.player_id), { onSuccess: () => xpForm.reset('reason') });
};
</script>

<template>
    <Head title="Admin: Misi, Badge & XP" />
    <AdminLayout>
        <div class="border-b border-[var(--color-line)] pb-4">
            <h1 class="text-2xl font-extrabold tracking-tight">Template Misi, Achievement & Penyesuaian XP</h1>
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
                <p v-if="Object.keys(questForm.errors).length" role="alert" class="text-xs font-semibold text-[var(--color-danger)]">{{ Object.values(questForm.errors)[0] }}</p>
                <button type="submit" :disabled="questForm.processing" class="min-h-[42px] w-full rounded-xl bg-[var(--color-parent)] text-sm font-bold text-white disabled:opacity-60">Simpan Misi</button>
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
                    <div class="flex items-center gap-1.5">
                        <input v-model="achForm.badge_color" type="color" aria-label="Pilih warna badge" class="h-[40px] w-10 shrink-0 cursor-pointer rounded-lg border border-[var(--color-line)] p-0.5" />
                        <input v-model="achForm.badge_color" type="text" placeholder="#0F5C5C" class="min-h-[40px] w-full rounded-lg border border-[var(--color-line)] px-2 text-xs" />
                    </div>
                </div>
                <p v-if="Object.keys(achForm.errors).length" role="alert" class="text-xs font-semibold text-[var(--color-danger)]">{{ Object.values(achForm.errors)[0] }}</p>
                <button type="submit" :disabled="achForm.processing" class="min-h-[42px] w-full rounded-xl bg-[var(--color-brand)] text-sm font-bold text-white disabled:opacity-60">Simpan Badge</button>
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
                <p class="mt-1 text-xs text-[var(--color-ink-muted)]">Template yang sudah memiliki riwayat progres anak hanya bisa dinonaktifkan agar riwayat tetap utuh.</p>
                <ul class="mt-3 divide-y divide-[var(--color-line)] text-sm">
                    <li v-for="q in quests" :key="q.id" class="py-3">
                        <form v-if="editingQuestId === q.id" class="space-y-2.5 rounded-xl border border-[var(--color-line)] bg-[var(--color-paper)] p-3" @submit.prevent="updateQuest(q.id)">
                            <input v-model="editQuestForm.title" type="text" required placeholder="Judul misi" class="block min-h-[38px] w-full rounded-lg border border-[var(--color-line)] bg-white px-2.5 text-xs font-semibold" />
                            <input v-model="editQuestForm.description" type="text" required placeholder="Deskripsi" class="block min-h-[38px] w-full rounded-lg border border-[var(--color-line)] bg-white px-2.5 text-xs" />
                            <div class="grid grid-cols-2 gap-2">
                                <select v-model="editQuestForm.frequency" class="min-h-[36px] rounded-lg border border-[var(--color-line)] bg-white px-2 text-xs">
                                    <option value="daily">daily</option>
                                    <option value="weekly">weekly</option>
                                    <option value="special">special</option>
                                </select>
                                <select v-model="editQuestForm.rule_type" class="min-h-[36px] rounded-lg border border-[var(--color-line)] bg-white px-2 text-xs">
                                    <option value="complete_lesson">complete_lesson</option>
                                    <option value="pass_quiz">pass_quiz</option>
                                    <option value="savings_deposit">savings_deposit</option>
                                    <option value="open_deposit">open_deposit</option>
                                    <option value="complete_module">complete_module</option>
                                </select>
                            </div>
                            <div class="grid grid-cols-3 gap-2">
                                <label class="text-[11px] font-semibold text-[var(--color-ink-muted)]">
                                    Target
                                    <input v-model="editQuestForm.target_value" type="number" min="1" max="100" required class="mt-0.5 block min-h-[36px] w-full rounded-lg border border-[var(--color-line)] bg-white px-2 text-xs text-[var(--color-ink)] tabular-nums" />
                                </label>
                                <label class="text-[11px] font-semibold text-[var(--color-ink-muted)]">
                                    XP
                                    <input v-model="editQuestForm.xp_reward" type="number" min="0" max="5000" required class="mt-0.5 block min-h-[36px] w-full rounded-lg border border-[var(--color-line)] bg-white px-2 text-xs text-[var(--color-ink)] tabular-nums" />
                                </label>
                                <label class="text-[11px] font-semibold text-[var(--color-ink-muted)]">
                                    VRp
                                    <input v-model="editQuestForm.vrp_reward" type="number" min="0" max="100000" required class="mt-0.5 block min-h-[36px] w-full rounded-lg border border-[var(--color-line)] bg-white px-2 text-xs text-[var(--color-ink)] tabular-nums" />
                                </label>
                            </div>
                            <p v-if="Object.keys(editQuestForm.errors).length" role="alert" class="text-xs font-semibold text-[var(--color-danger)]">{{ Object.values(editQuestForm.errors)[0] }}</p>
                            <div class="flex items-center justify-end gap-2">
                                <button type="button" class="rounded-lg border border-[var(--color-line)] bg-white px-3 py-1.5 text-xs font-bold text-[var(--color-ink-muted)]" @click="cancelEditQuest">Batal</button>
                                <button type="submit" :disabled="editQuestForm.processing" class="rounded-lg bg-[var(--color-parent)] px-3.5 py-1.5 text-xs font-bold text-white disabled:opacity-60">
                                    {{ editQuestForm.processing ? 'Menyimpan...' : 'Simpan' }}
                                </button>
                            </div>
                        </form>

                        <div v-else class="flex flex-wrap items-start justify-between gap-2">
                            <div class="min-w-0 flex-1">
                                <p class="font-semibold">{{ q.title }}</p>
                                <p class="mt-0.5 text-xs text-[var(--color-ink-muted)]">{{ q.description }}</p>
                                <p class="mt-1 text-xs text-[var(--color-ink-muted)] tabular-nums">
                                    {{ q.frequency }} · {{ q.rule_type }} ({{ q.target_value }}) · +{{ q.xp_reward }} XP<span v-if="q.vrp_reward > 0"> · +{{ q.vrp_reward_label }}</span>
                                    <span v-if="q.player_quests_count > 0" class="ml-1 rounded bg-[var(--color-surface-muted)] px-1.5 py-0.5 font-semibold">dipakai {{ q.player_quests_count }}x</span>
                                </p>
                            </div>
                            <div class="flex shrink-0 items-center gap-1.5">
                                <button
                                    type="button"
                                    class="rounded-md px-2.5 py-1 text-xs font-bold"
                                    :class="q.is_active ? 'bg-[var(--color-brand-soft)] text-[var(--color-brand)]' : 'bg-[var(--color-danger-soft)] text-[var(--color-danger)]'"
                                    @click="toggleForm.patch(route('admin.gamification.quests.toggle', q.id), { preserveScroll: true })"
                                >
                                    {{ q.is_active ? 'Aktif' : 'Nonaktif' }}
                                </button>
                                <button
                                    type="button"
                                    class="rounded-md border border-[var(--color-line)] bg-white px-2.5 py-1 text-xs font-bold text-[var(--color-ink)] hover:bg-[var(--color-paper)]"
                                    @click="startEditQuest(q)"
                                >
                                    Edit
                                </button>
                                <button
                                    type="button"
                                    :disabled="q.player_quests_count > 0"
                                    :title="q.player_quests_count > 0 ? 'Sudah memiliki riwayat progres anak — gunakan tombol Aktif/Nonaktif' : 'Hapus template misi'"
                                    class="rounded-md bg-[var(--color-danger-soft)] px-2.5 py-1 text-xs font-bold text-[var(--color-danger)] disabled:cursor-not-allowed disabled:opacity-45"
                                    @click="deleteQuest(q)"
                                >
                                    Hapus
                                </button>
                            </div>
                        </div>
                    </li>
                </ul>
            </section>

            <section class="rounded-2xl border border-[var(--color-line)] bg-[var(--color-surface)] p-5">
                <h2 class="text-base font-bold">Daftar Achievement ({{ achievements.length }})</h2>
                <p class="mt-1 text-xs text-[var(--color-ink-muted)]">Achievement yang sudah diraih anak hanya bisa dinonaktifkan agar riwayat badge tetap utuh.</p>
                <ul class="mt-3 divide-y divide-[var(--color-line)] text-sm">
                    <li v-for="a in achievements" :key="a.id" class="py-3">
                        <form v-if="editingAchId === a.id" class="space-y-2.5 rounded-xl border border-[var(--color-line)] bg-[var(--color-paper)] p-3" @submit.prevent="updateAch(a.id)">
                            <input v-model="editAchForm.title" type="text" required placeholder="Judul badge" class="block min-h-[38px] w-full rounded-lg border border-[var(--color-line)] bg-white px-2.5 text-xs font-semibold" />
                            <input v-model="editAchForm.description" type="text" required placeholder="Deskripsi" class="block min-h-[38px] w-full rounded-lg border border-[var(--color-line)] bg-white px-2.5 text-xs" />
                            <select v-model="editAchForm.criteria_type" class="block min-h-[36px] w-full rounded-lg border border-[var(--color-line)] bg-white px-2 text-xs">
                                <option value="lessons_completed">lessons_completed</option>
                                <option value="quizzes_passed">quizzes_passed</option>
                                <option value="perfect_quiz">perfect_quiz</option>
                                <option value="savings_deposit_count">savings_deposit_count</option>
                                <option value="deposit_opened_count">deposit_opened_count</option>
                                <option value="quests_completed">quests_completed</option>
                                <option value="total_xp">total_xp</option>
                            </select>
                            <div class="grid grid-cols-2 gap-2">
                                <label class="text-[11px] font-semibold text-[var(--color-ink-muted)]">
                                    Nilai Kriteria
                                    <input v-model="editAchForm.criteria_value" type="number" min="1" max="100000" required class="mt-0.5 block min-h-[36px] w-full rounded-lg border border-[var(--color-line)] bg-white px-2 text-xs text-[var(--color-ink)] tabular-nums" />
                                </label>
                                <label class="text-[11px] font-semibold text-[var(--color-ink-muted)]">
                                    Warna Badge
                                    <div class="mt-0.5 flex items-center gap-1.5">
                                        <input v-model="editAchForm.badge_color" type="color" aria-label="Pilih warna badge" class="h-[36px] w-9 shrink-0 cursor-pointer rounded-lg border border-[var(--color-line)] bg-white p-0.5" />
                                        <input v-model="editAchForm.badge_color" type="text" required placeholder="#0F5C5C" class="min-h-[36px] w-full rounded-lg border border-[var(--color-line)] bg-white px-2 text-xs text-[var(--color-ink)]" />
                                    </div>
                                </label>
                            </div>
                            <p v-if="Object.keys(editAchForm.errors).length" role="alert" class="text-xs font-semibold text-[var(--color-danger)]">{{ Object.values(editAchForm.errors)[0] }}</p>
                            <div class="flex items-center justify-end gap-2">
                                <button type="button" class="rounded-lg border border-[var(--color-line)] bg-white px-3 py-1.5 text-xs font-bold text-[var(--color-ink-muted)]" @click="cancelEditAch">Batal</button>
                                <button type="submit" :disabled="editAchForm.processing" class="rounded-lg bg-[var(--color-brand)] px-3.5 py-1.5 text-xs font-bold text-white disabled:opacity-60">
                                    {{ editAchForm.processing ? 'Menyimpan...' : 'Simpan' }}
                                </button>
                            </div>
                        </form>

                        <div v-else class="flex flex-wrap items-start justify-between gap-2">
                            <div class="flex min-w-0 flex-1 items-start gap-2.5">
                                <span class="mt-1 h-4 w-4 shrink-0 rounded-full border border-black/10" :style="{ backgroundColor: a.badge_color }" />
                                <div class="min-w-0">
                                    <p class="font-semibold">{{ a.title }}</p>
                                    <p class="mt-0.5 text-xs text-[var(--color-ink-muted)]">{{ a.description }}</p>
                                    <p class="mt-1 text-xs text-[var(--color-ink-muted)] tabular-nums">
                                        {{ a.criteria_type }} &gt;= {{ a.criteria_value }}
                                        <span v-if="a.awards_count > 0" class="ml-1 rounded bg-[var(--color-surface-muted)] px-1.5 py-0.5 font-semibold">diraih {{ a.awards_count }} anak</span>
                                    </p>
                                </div>
                            </div>
                            <div class="flex shrink-0 items-center gap-1.5">
                                <button
                                    type="button"
                                    class="rounded-md px-2.5 py-1 text-xs font-bold"
                                    :class="a.is_active ? 'bg-[var(--color-brand-soft)] text-[var(--color-brand)]' : 'bg-[var(--color-danger-soft)] text-[var(--color-danger)]'"
                                    @click="toggleForm.patch(route('admin.gamification.achievements.toggle', a.id), { preserveScroll: true })"
                                >
                                    {{ a.is_active ? 'Aktif' : 'Nonaktif' }}
                                </button>
                                <button
                                    type="button"
                                    class="rounded-md border border-[var(--color-line)] bg-white px-2.5 py-1 text-xs font-bold text-[var(--color-ink)] hover:bg-[var(--color-paper)]"
                                    @click="startEditAch(a)"
                                >
                                    Edit
                                </button>
                                <button
                                    type="button"
                                    :disabled="a.awards_count > 0"
                                    :title="a.awards_count > 0 ? 'Sudah diraih anak — gunakan tombol Aktif/Nonaktif' : 'Hapus achievement'"
                                    class="rounded-md bg-[var(--color-danger-soft)] px-2.5 py-1 text-xs font-bold text-[var(--color-danger)] disabled:cursor-not-allowed disabled:opacity-45"
                                    @click="deleteAch(a)"
                                >
                                    Hapus
                                </button>
                            </div>
                        </div>
                    </li>
                </ul>
            </section>
        </div>
    </AdminLayout>
</template>
