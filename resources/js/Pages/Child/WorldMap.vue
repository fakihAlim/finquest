<script setup>
import ChildLayout from '@/Layouts/ChildLayout.vue';
import AvatarBadge from '@/Components/AvatarBadge.vue';

const props = defineProps({
    familyName: { type: String, default: 'Keluarga' },
    player: { type: Object, required: true },
    levelInfo: { type: Object, required: true },
    stats: { type: Object, required: true },
    avatars: { type: Array, default: () => [] },
});

const buildings = [
    {
        key: 'home',
        title: 'My Home',
        subtitle: 'Ringkasan saldo, XP, & misi',
        routeName: 'play.home',
        badge: () => `Level ${props.levelInfo.level}`,
        color: '#0F766E',
        pos: { left: '16%', top: '34%' },
    },
    {
        key: 'finbank',
        title: 'FinBank',
        subtitle: 'Dompet, tabungan, deposito',
        routeName: 'play.finbank.overview',
        badge: () => props.stats.total_assets_label,
        color: '#1E3A5F',
        pos: { left: '50%', top: '26%' },
    },
    {
        key: 'learning',
        title: 'Knowledge Center',
        subtitle: 'Materi & kuis keuangan',
        routeName: 'play.learning.index',
        badge: () => `${props.stats.completed_lessons}/${props.stats.total_lessons} materi`,
        color: '#0369A1',
        pos: { left: '84%', top: '34%' },
    },
    {
        key: 'quests',
        title: 'Quest Center',
        subtitle: 'Misi harian & mingguan',
        routeName: 'play.quests.index',
        badge: () =>
            props.stats.claimable_quests > 0
                ? `${props.stats.claimable_quests} siap diklaim`
                : 'Lihat misi',
        highlight: () => props.stats.claimable_quests > 0,
        color: '#B45309',
        pos: { left: '21%', top: '76%' },
    },
    {
        key: 'achievements',
        title: 'Achievement Hall',
        subtitle: 'Badge & riwayat XP',
        routeName: 'play.achievements.index',
        badge: () => `${props.stats.achievements_count} badge`,
        color: '#4338CA',
        pos: { left: '50%', top: '80%' },
    },
    {
        key: 'leaderboard',
        title: 'Community Hall',
        subtitle: 'Leaderboard keluarga',
        routeName: 'play.leaderboard.index',
        badge: () => 'Internal keluarga',
        color: '#15803D',
        pos: { left: '79%', top: '76%' },
    },
];
</script>

<template>
    <Head title="Peta Dunia" />
    <ChildLayout>
        <section class="mb-5 flex flex-col gap-4 rounded-2xl border border-[var(--color-line)] bg-[var(--color-surface)] p-5 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex items-center gap-3.5">
                <AvatarBadge :name="player.display_name" :avatar-key="player.avatar_key" :avatars="avatars" />
                <div>
                    <h1 class="text-xl font-extrabold tracking-tight text-[var(--color-ink)] sm:text-2xl">
                        Kota {{ familyName }}
                    </h1>
                    <p class="text-xs text-[var(--color-ink-muted)] tabular-nums">
                        {{ player.display_name }} · Level {{ levelInfo.level }} ({{ levelInfo.title }}) · {{ player.total_xp }} XP
                    </p>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-3">
                <div class="rounded-xl bg-[var(--color-brand-soft)] px-4 py-2 text-right">
                    <p class="text-[11px] font-semibold text-[var(--color-brand)]">Total Aset Simulasi</p>
                    <p class="text-base font-extrabold text-[var(--color-ink)] tabular-nums">{{ stats.total_assets_label }}</p>
                </div>
                <Link
                    :href="route('play.home')"
                    class="inline-flex min-h-[44px] items-center rounded-xl border border-[var(--color-line)] px-4 text-sm font-semibold hover:bg-[var(--color-surface-muted)]"
                >
                    Ringkasan Saya
                </Link>
            </div>
        </section>

        <!-- Peta SVG 2D interaktif untuk tablet & desktop -->
        <section
            aria-label="Peta dunia interaktif 2D"
            class="relative hidden overflow-hidden rounded-3xl border border-[var(--color-line)] bg-[#dcebd7] shadow-sm sm:block"
        >
            <div class="relative aspect-[1200/660] w-full">
                <svg
                    viewBox="0 0 1200 660"
                    class="h-full w-full"
                    role="img"
                    aria-label="Ilustrasi peta kota FinQuest Kids dengan 6 bangunan"
                >
                    <defs>
                        <linearGradient id="skyGrad" x1="0" y1="0" x2="0" y2="1">
                            <stop offset="0%" stop-color="#d7ecf2" />
                            <stop offset="100%" stop-color="#eef5e8" />
                        </linearGradient>
                    </defs>

                    <!-- Langit & bukit belakang -->
                    <rect width="1200" height="660" fill="url(#skyGrad)" />
                    <path d="M0 155 Q240 85 520 135 T1200 120 L1200 660 L0 660 Z" fill="#cbe0c4" />
                    <path d="M0 210 Q320 165 650 205 T1200 185 L1200 660 L0 660 Z" fill="#dcead3" />

                    <!-- Awan lembut -->
                    <g fill="#ffffff" opacity="0.72">
                        <ellipse cx="190" cy="68" rx="46" ry="18" />
                        <ellipse cx="222" cy="62" rx="34" ry="16" />
                        <ellipse cx="970" cy="58" rx="52" ry="19" />
                        <ellipse cx="1010" cy="54" rx="32" ry="15" />
                    </g>

                    <!-- Alun-alun & jalur penghubung batu -->
                    <path
                        d="M210 245 Q420 350 600 355 Q780 350 990 245"
                        fill="none"
                        stroke="#e6decb"
                        stroke-width="46"
                        stroke-linecap="round"
                    />
                    <path
                        d="M260 505 Q430 420 600 355 Q770 420 940 505"
                        fill="none"
                        stroke="#e6decb"
                        stroke-width="46"
                        stroke-linecap="round"
                    />
                    <line x1="600" y1="185" x2="600" y2="520" stroke="#e6decb" stroke-width="50" stroke-linecap="round" />

                    <!-- Bundaran tengah -->
                    <circle cx="600" cy="355" r="76" fill="#ebe3d2" stroke="#cfc5ad" stroke-width="4" />
                    <circle cx="600" cy="355" r="34" fill="#9fd3d9" stroke="#6aaeb6" stroke-width="4" />
                    <circle cx="600" cy="355" r="10" fill="#d9eef0" />

                    <!-- Pohon taman -->
                    <g>
                        <g transform="translate(88, 250)">
                            <rect x="-5" y="12" width="10" height="22" rx="3" fill="#7c5a3c" />
                            <circle cx="0" cy="4" r="24" fill="#5e9668" />
                            <circle cx="-10" cy="0" r="16" fill="#6eab77" />
                        </g>
                        <g transform="translate(1115, 255)">
                            <rect x="-5" y="12" width="10" height="22" rx="3" fill="#7c5a3c" />
                            <circle cx="0" cy="4" r="24" fill="#5e9668" />
                            <circle cx="9" cy="-2" r="15" fill="#6eab77" />
                        </g>
                        <g transform="translate(390, 200)">
                            <rect x="-4" y="10" width="8" height="18" rx="2" fill="#7c5a3c" />
                            <circle cx="0" cy="3" r="18" fill="#4f885a" />
                        </g>
                        <g transform="translate(810, 200)">
                            <rect x="-4" y="10" width="8" height="18" rx="2" fill="#7c5a3c" />
                            <circle cx="0" cy="3" r="18" fill="#4f885a" />
                        </g>
                        <g transform="translate(115, 535)">
                            <rect x="-5" y="12" width="10" height="22" rx="3" fill="#7c5a3c" />
                            <circle cx="0" cy="4" r="25" fill="#4f885a" />
                        </g>
                        <g transform="translate(1090, 535)">
                            <rect x="-5" y="12" width="10" height="22" rx="3" fill="#7c5a3c" />
                            <circle cx="0" cy="4" r="25" fill="#4f885a" />
                        </g>
                        <g transform="translate(415, 535)">
                            <rect x="-4" y="10" width="8" height="18" rx="2" fill="#7c5a3c" />
                            <circle cx="0" cy="3" r="18" fill="#5e9668" />
                        </g>
                        <g transform="translate(785, 535)">
                            <rect x="-4" y="10" width="8" height="18" rx="2" fill="#7c5a3c" />
                            <circle cx="0" cy="3" r="18" fill="#5e9668" />
                        </g>
                    </g>

                    <!-- Bangunan 1: My Home (kiri atas) -->
                    <g transform="translate(192, 224)">
                        <ellipse cx="0" cy="54" rx="76" ry="18" fill="#233224" opacity="0.16" />
                        <rect x="-56" y="-4" width="112" height="58" rx="8" fill="#fffaf0" stroke="#c8bfb0" stroke-width="3" />
                        <polygon points="-70,0 0,-56 70,0" fill="#0f766e" />
                        <rect x="-14" y="20" width="28" height="34" rx="4" fill="#9a5b06" />
                        <rect x="-42" y="12" width="18" height="18" rx="3" fill="#cfe6ec" />
                        <rect x="24" y="12" width="18" height="18" rx="3" fill="#cfe6ec" />
                    </g>

                    <!-- Bangunan 2: FinBank (tengah atas) -->
                    <g transform="translate(600, 168)">
                        <ellipse cx="0" cy="60" rx="92" ry="20" fill="#233224" opacity="0.18" />
                        <rect x="-78" y="-6" width="156" height="66" rx="6" fill="#f7f9fc" stroke="#b9c6d6" stroke-width="3" />
                        <polygon points="-88,-4 0,-60 88,-4" fill="#1e3a5f" />
                        <rect x="-82" y="-6" width="164" height="12" fill="#c9881a" />
                        <rect x="-58" y="10" width="14" height="44" rx="2" fill="#d7e1ec" />
                        <rect x="-32" y="10" width="14" height="44" rx="2" fill="#d7e1ec" />
                        <rect x="18" y="10" width="14" height="44" rx="2" fill="#d7e1ec" />
                        <rect x="44" y="10" width="14" height="44" rx="2" fill="#d7e1ec" />
                        <rect x="-14" y="22" width="28" height="38" rx="4" fill="#0f5c5c" />
                        <circle cx="0" cy="-30" r="13" fill="#fcf0d8" stroke="#c9881a" stroke-width="3" />
                    </g>

                    <!-- Bangunan 3: Knowledge Center (kanan atas) -->
                    <g transform="translate(1008, 224)">
                        <ellipse cx="0" cy="54" rx="78" ry="18" fill="#233224" opacity="0.16" />
                        <rect x="-60" y="-8" width="120" height="62" rx="8" fill="#f6fbff" stroke="#b8d0e0" stroke-width="3" />
                        <rect x="-66" y="-28" width="132" height="24" rx="6" fill="#0369a1" />
                        <rect x="-46" y="10" width="22" height="26" rx="3" fill="#d4ebf7" />
                        <rect x="24" y="10" width="22" height="26" rx="3" fill="#d4ebf7" />
                        <rect x="-14" y="18" width="28" height="36" rx="4" fill="#1e3a5f" />
                    </g>

                    <!-- Bangunan 4: Quest Center (kiri bawah) -->
                    <g transform="translate(252, 502)">
                        <ellipse cx="0" cy="54" rx="78" ry="18" fill="#233224" opacity="0.16" />
                        <rect x="-58" y="-6" width="116" height="60" rx="8" fill="#fffaf0" stroke="#dbcbb0" stroke-width="3" />
                        <polygon points="-68,-4 0,-50 68,-4" fill="#b45309" />
                        <rect x="-38" y="8" width="76" height="16" rx="3" fill="#fcf0d8" stroke="#d19a47" stroke-width="2" />
                        <rect x="-14" y="28" width="28" height="26" rx="4" fill="#78350f" />
                    </g>

                    <!-- Bangunan 5: Achievement Hall (tengah bawah) -->
                    <g transform="translate(600, 528)">
                        <ellipse cx="0" cy="56" rx="82" ry="18" fill="#233224" opacity="0.16" />
                        <rect x="-64" y="-8" width="128" height="62" rx="8" fill="#f7f6ff" stroke="#c8c6e6" stroke-width="3" />
                        <path d="M-70 -6 L0 -54 L70 -6 Z" fill="#4338ca" />
                        <circle cx="0" cy="14" r="14" fill="#fcf0d8" stroke="#b45309" stroke-width="3" />
                        <rect x="-16" y="30" width="32" height="24" rx="4" fill="#312e81" />
                    </g>

                    <!-- Bangunan 6: Community Hall (kanan bawah) -->
                    <g transform="translate(948, 502)">
                        <ellipse cx="0" cy="54" rx="78" ry="18" fill="#233224" opacity="0.16" />
                        <rect x="-58" y="-6" width="116" height="60" rx="8" fill="#f4fbf6" stroke="#b9d6c2" stroke-width="3" />
                        <polygon points="-68,-4 0,-50 68,-4" fill="#15803d" />
                        <rect x="-42" y="10" width="20" height="20" rx="3" fill="#d9f0df" />
                        <rect x="22" y="10" width="20" height="20" rx="3" fill="#d9f0df" />
                        <rect x="-14" y="22" width="28" height="32" rx="4" fill="#14532d" />
                    </g>
                </svg>

                <!-- Label & hotspot interaktif native Link (aksesibel keyboard) -->
                <Link
                    v-for="b in buildings"
                    :key="b.key"
                    :href="route(b.routeName)"
                    :style="{ left: b.pos.left, top: b.pos.top }"
                    class="group absolute -translate-x-1/2 -translate-y-1/2 flex flex-col items-center rounded-2xl border border-white/80 bg-[var(--color-surface)]/95 px-3.5 py-2 text-center shadow-md transition-transform hover:-translate-y-[54%] hover:border-[var(--color-brand)] focus-visible:outline-2 focus-visible:outline-[var(--color-brand)]"
                >
                    <span class="whitespace-nowrap text-xs font-extrabold text-[var(--color-ink)] md:text-sm">
                        {{ b.title }}
                    </span>
                    <span
                        class="mt-0.5 whitespace-nowrap rounded-md px-2 py-0.5 text-[11px] font-bold tabular-nums"
                        :class="
                            b.highlight && b.highlight()
                                ? 'bg-[var(--color-accent)] text-white'
                                : 'bg-[var(--color-surface-muted)] text-[var(--color-ink-muted)]'
                        "
                    >
                        {{ b.badge() }}
                    </span>
                </Link>
            </div>
        </section>

        <!-- Direktori bangunan responsif untuk layar ponsel (< 640px) -->
        <section aria-label="Daftar bangunan MVP" class="grid grid-cols-1 gap-3 sm:hidden">
            <Link
                v-for="b in buildings"
                :key="b.key"
                :href="route(b.routeName)"
                class="flex min-h-[68px] items-center justify-between gap-3 rounded-2xl border border-[var(--color-line)] bg-[var(--color-surface)] p-4 active:bg-[var(--color-surface-muted)]"
            >
                <div class="flex min-w-0 items-center gap-3">
                    <span
                        class="h-11 w-11 shrink-0 rounded-xl"
                        :style="{ backgroundColor: b.color }"
                        aria-hidden="true"
                    />
                    <div class="min-w-0">
                        <p class="truncate text-sm font-extrabold text-[var(--color-ink)]">{{ b.title }}</p>
                        <p class="truncate text-xs text-[var(--color-ink-muted)]">{{ b.subtitle }}</p>
                    </div>
                </div>
                <span
                    class="shrink-0 rounded-md px-2 py-1 text-[11px] font-bold tabular-nums"
                    :class="
                        b.highlight && b.highlight()
                            ? 'bg-[var(--color-accent)] text-white'
                            : 'bg-[var(--color-surface-muted)] text-[var(--color-ink-muted)]'
                    "
                >
                    {{ b.badge() }}
                </span>
            </Link>
        </section>
    </ChildLayout>
</template>
