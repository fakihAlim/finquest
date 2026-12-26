<script setup>
import { ref } from 'vue';
import ParentLayout from '@/Layouts/ParentLayout.vue';
import AvatarBadge from '@/Components/AvatarBadge.vue';
import AnimatedNumber from '@/Components/AnimatedNumber.vue';
import { assetUrl } from '@/lib/asset';

const homeThumbSrc = assetUrl('/images/landmarks/my-home.jpg');

const props = defineProps({
    family: {
        type: Object,
        required: true,
    },
    stats: {
        type: Object,
        required: true,
    },
    players: {
        type: Array,
        required: true,
    },
    recentActivities: {
        type: Array,
        required: true,
    },
    avatars: {
        type: Array,
        default: () => [],
    },
});

const copiedState = ref('');

const copyText = async (text, label) => {
    try {
        await navigator.clipboard.writeText(text);
        copiedState.value = label;
        setTimeout(() => {
            if (copiedState.value === label) copiedState.value = '';
        }, 2000);
    } catch {
        copiedState.value = '';
    }
};

const copyChildLoginInfo = (player) => {
    const loginUrl = typeof window !== 'undefined' ? `${window.location.origin}${assetUrl('/child/login')}` : assetUrl('/child/login');
    const text = `Masuk FinQuest Kids\nLink: ${loginUrl}\nKode Keluarga: ${props.family.family_code}\nUsername: ${player.login_username}\n(PIN diberikan terpisah oleh orang tua)`;
    copyText(text, `child-${player.id}`);
};
</script>

<template>
    <Head title="Dashboard Orang Tua" />
    <ParentLayout>
        <div class="fq-enter flex flex-col gap-4 rounded-3xl border-2 border-white/85 bg-white/92 p-5 shadow-sm backdrop-blur-md sm:flex-row sm:items-center sm:justify-between">
            <div class="flex items-center gap-4">
                <div class="hidden h-16 w-20 shrink-0 overflow-hidden rounded-2xl border-2 border-white shadow-sm sm:block">
                    <img :src="homeThumbSrc" alt="Family World" class="h-full w-full object-cover" />
                </div>
                <div>
                    <h1 class="text-2xl font-extrabold tracking-tight text-[var(--color-ink)] sm:text-3xl">{{ family.name }}</h1>
                    <p class="mt-1 flex flex-wrap items-center gap-2 text-sm text-[var(--color-ink-muted)]">
                        <span>Zona waktu {{ family.timezone }} · Kode Login Anak:</span>
                        <strong class="rounded bg-[var(--color-accent-soft)] px-2 py-0.5 font-bold tracking-wider text-[var(--color-accent)] tabular-nums">
                            {{ family.family_code }}
                        </strong>
                        <button
                            type="button"
                            class="fq-btn inline-flex min-h-[34px] items-center rounded-lg border border-[var(--color-line)] bg-[var(--color-surface)] px-2.5 text-xs font-semibold text-[var(--color-ink)] hover:bg-[var(--color-surface-muted)]"
                            @click="copyText(family.family_code, 'code')"
                        >
                            {{ copiedState === 'code' ? 'Tersalin!' : 'Salin Kode' }}
                        </button>
                    </p>
                </div>
            </div>
            <Link
                :href="route('parent.players.index')"
                class="fq-btn inline-flex min-h-[44px] items-center justify-center rounded-xl bg-[var(--color-brand)] px-5 text-sm font-bold text-white hover:bg-[var(--color-brand-hover)]"
            >
                Kelola Akun Anak
            </Link>
        </div>

        <section class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-3" aria-label="Ringkasan keluarga">
            <div class="fq-card fq-pop rounded-2xl border border-[var(--color-line)] bg-[var(--color-surface)] p-5" style="--d: 60ms">
                <p class="text-xs font-semibold text-[var(--color-ink-muted)]">Total Akun Anak</p>
                <p class="mt-2 text-3xl font-extrabold text-[var(--color-ink)]">
                    <AnimatedNumber :value="Number(stats.total_children)" />
                </p>
            </div>
            <div class="fq-card fq-pop rounded-2xl border border-[var(--color-line)] bg-[var(--color-surface)] p-5" style="--d: 120ms">
                <p class="text-xs font-semibold text-[var(--color-ink-muted)]">Akun Aktif</p>
                <p class="mt-2 text-3xl font-extrabold text-[var(--color-brand)]">
                    <AnimatedNumber :value="Number(stats.active_children)" />
                </p>
            </div>
            <div class="fq-card fq-pop rounded-2xl border border-[var(--color-line)] bg-[var(--color-surface)] p-5 sm:col-span-2 lg:col-span-1" style="--d: 180ms">
                <p class="text-xs font-semibold text-[var(--color-ink-muted)]">Kode Keluarga</p>
                <p class="mt-2 text-2xl font-extrabold tracking-wider text-[var(--color-parent)] tabular-nums">{{ family.family_code }}</p>
            </div>
        </section>

        <div class="mt-8 grid gap-6 lg:grid-cols-12">
            <section class="rounded-2xl border border-[var(--color-line)] bg-[var(--color-surface)] p-6 lg:col-span-7">
                <div class="flex items-center justify-between gap-3">
                    <h2 class="text-lg font-bold text-[var(--color-ink)]">Daftar Pemain Keluarga</h2>
                    <Link :href="route('parent.players.index')" class="text-sm font-semibold text-[var(--color-brand)] hover:underline">
                        Tambah Anak
                    </Link>
                </div>

                <div v-if="players.length === 0" class="mt-6 rounded-xl border border-dashed border-[var(--color-line)] bg-[var(--color-paper)] p-6 text-center">
                    <p class="text-sm font-semibold text-[var(--color-ink)]">Belum ada akun anak di keluarga ini.</p>
                    <p class="mt-1 text-sm text-[var(--color-ink-muted)]">Buat akun pertama dengan username dan PIN tanpa memerlukan alamat email anak.</p>
                    <Link
                        :href="route('parent.players.index')"
                        class="mt-4 inline-flex min-h-[44px] items-center justify-center rounded-xl bg-[var(--color-brand)] px-4 text-sm font-bold text-white hover:bg-[var(--color-brand-hover)]"
                    >
                        Buat Akun Anak Pertama
                    </Link>
                </div>

                <ul v-else class="mt-4 divide-y divide-[var(--color-line)]">
                    <li v-for="player in players" :key="player.id" class="flex flex-wrap items-center justify-between gap-3 py-3.5">
                        <div class="flex min-w-0 items-center gap-3">
                            <AvatarBadge :name="player.display_name" :avatar-key="player.avatar_key" :avatars="avatars" />
                            <div class="min-w-0">
                                <p class="truncate text-sm font-bold text-[var(--color-ink)]">{{ player.display_name }}</p>
                                <p class="text-xs text-[var(--color-ink-muted)]">
                                    Dompet <strong class="text-[var(--color-brand)] tabular-nums">{{ player.wallet_balance_label }}</strong> ·
                                    Tabungan <strong class="tabular-nums">{{ player.savings_balance_label }}</strong> ·
                                    Deposito <strong class="tabular-nums">{{ player.deposits_balance_label }}</strong>
                                </p>
                            </div>
                        </div>
                        <div class="flex shrink-0 flex-wrap items-center gap-2">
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
                            <button
                                type="button"
                                class="inline-flex min-h-[38px] items-center rounded-lg border border-[var(--color-line)] px-2.5 text-xs font-semibold text-[var(--color-ink)] hover:bg-[var(--color-surface-muted)]"
                                @click="copyChildLoginInfo(player)"
                            >
                                {{ copiedState === `child-${player.id}` ? 'Tersalin!' : 'Salin Info Login' }}
                            </button>
                            <Link
                                :href="route('parent.allowances.index', { player: player.id })"
                                class="inline-flex min-h-[38px] items-center rounded-lg bg-[var(--color-brand-soft)] px-3 text-xs font-bold text-[var(--color-brand)] hover:bg-[var(--color-brand)] hover:text-white"
                            >
                                Beri Uang Saku
                            </Link>
                            <Link
                                :href="route('parent.players.show', player.id)"
                                class="inline-flex min-h-[38px] items-center rounded-lg border border-[var(--color-line)] px-3 text-xs font-semibold text-[var(--color-ink)] hover:bg-[var(--color-surface-muted)]"
                            >
                                Detail
                            </Link>
                        </div>
                    </li>
                </ul>
            </section>

            <section class="rounded-2xl border border-[var(--color-line)] bg-[var(--color-surface)] p-6 lg:col-span-5">
                <h2 class="text-lg font-bold text-[var(--color-ink)]">Aktivitas Terbaru</h2>
                <p v-if="recentActivities.length === 0" class="mt-4 text-sm text-[var(--color-ink-muted)]">
                    Belum ada aktivitas tercatat untuk keluarga ini.
                </p>
                <ul v-else class="mt-4 space-y-3">
                    <li
                        v-for="item in recentActivities"
                        :key="item.id"
                        class="flex items-center justify-between gap-3 border-b border-[var(--color-line)] pb-3 text-sm last:border-b-0 last:pb-0"
                    >
                        <span class="font-medium text-[var(--color-ink)]">{{ item.action }}</span>
                        <span class="shrink-0 text-xs text-[var(--color-ink-muted)] tabular-nums">{{ item.created_at_label }}</span>
                    </li>
                </ul>
            </section>
        </div>
    </ParentLayout>
</template>
