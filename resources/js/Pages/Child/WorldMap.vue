<script setup>
import { ref, computed } from 'vue';
import ChildLayout from '@/Layouts/ChildLayout.vue';
import AvatarBadge from '@/Components/AvatarBadge.vue';
import AnimatedNumber from '@/Components/AnimatedNumber.vue';
import { assetUrl } from '@/lib/asset';

const worldMapSrc = assetUrl('/images/world-map.jpg');

const props = defineProps({
    familyName: { type: String, default: 'Keluarga' },
    player: { type: Object, required: true },
    streak: { type: Object, default: () => ({ current_streak: 0, active_today: false }) },
    levelInfo: { type: Object, required: true },
    stats: { type: Object, required: true },
    avatars: { type: Array, default: () => [] },
});

const hoveredKey = ref('');
const tiltX = ref(0);
const tiltY = ref(0);

// Koordinat hitbox dan pin diselaraskan tepat ke ilustrasi 2D public/images/world-map.jpg
const buildings = [
    {
        key: 'home',
        title: 'My Home',
        subtitle: 'Ringkasan saldo, XP, target & hadiah orang tua',
        routeName: 'play.home',
        badge: () => `Lv ${props.levelInfo.level}`,
        color: '#0F766E',
        hit: { left: '10%', top: '18%', width: '21%', height: '29%' },
        pin: { left: '20.5%', top: '47%' },
        delay: '0s',
    },
    {
        key: 'finbank',
        title: 'FinBank',
        subtitle: 'Dompet, Tabungan Pintar berbunga & Deposito',
        routeName: 'play.finbank.overview',
        badge: () => props.stats.total_assets_label,
        color: '#1E3A5F',
        hit: { left: '39%', top: '6%', width: '22%', height: '32%' },
        pin: { left: '50%', top: '38%' },
        delay: '-0.8s',
    },
    {
        key: 'learning',
        title: 'Knowledge Center',
        subtitle: 'Materi literasi, tantangan praktik & kuis XP',
        routeName: 'play.learning.index',
        badge: () => `${props.stats.completed_lessons}/${props.stats.total_lessons} materi`,
        color: '#0369A1',
        hit: { left: '69%', top: '12%', width: '23%', height: '36%' },
        pin: { left: '80.5%', top: '47%' },
        delay: '-1.4s',
    },
    {
        key: 'quests',
        title: 'Quest Center',
        subtitle: 'Misi harian, mingguan & klaim hadiah instan',
        routeName: 'play.quests.index',
        badge: () =>
            props.stats.claimable_quests > 0
                ? `${props.stats.claimable_quests} siap diklaim!`
                : 'Lihat misi',
        highlight: () => props.stats.claimable_quests > 0,
        color: '#B45309',
        hit: { left: '8%', top: '50%', width: '23%', height: '41%' },
        pin: { left: '19.5%', top: '87%' },
        delay: '-2.1s',
    },
    {
        key: 'achievements',
        title: 'Achievement Hall',
        subtitle: 'Koleksi badge pencapaian & riwayat XP Ledger',
        routeName: 'play.achievements.index',
        badge: () => `${props.stats.achievements_count} badge`,
        color: '#4338CA',
        hit: { left: '41%', top: '59%', width: '18%', height: '34%' },
        pin: { left: '50%', top: '90%' },
        delay: '-0.4s',
    },
    {
        key: 'leaderboard',
        title: 'Community Hall',
        subtitle: 'Peringkat sehat antar-saudara satu keluarga',
        routeName: 'play.leaderboard.index',
        badge: () => 'Peringkat',
        color: '#15803D',
        hit: { left: '69%', top: '51%', width: '23%', height: '41%' },
        pin: { left: '80.5%', top: '87%' },
        delay: '-1.7s',
    },
];

const activeBuilding = computed(() =>
    buildings.find((b) => b.key === hoveredKey.value) || buildings[1],
);

const onMove = (e) => {
    const rect = e.currentTarget.getBoundingClientRect();
    const nx = (e.clientX - rect.left) / rect.width - 0.5;
    const ny = (e.clientY - rect.top) / rect.height - 0.5;
    tiltX.value = Math.round(nx * -8);
    tiltY.value = Math.round(ny * -5);
};

const onLeave = () => {
    tiltX.value = 0;
    tiltY.value = 0;
};
</script>

<template>
    <Head title="Peta Dunia" />
    <ChildLayout full-viewport>
        <!-- Satu halaman penuh (tanpa scroll): Bar HUD tipis + Peta Ilustrasi Utama + Dock Bawah -->
        <div
            class="flex min-h-0 flex-1 flex-col justify-between gap-2 overflow-hidden bg-gradient-to-b from-[#bae4f6] via-[#d7f0dc] to-[#b5dba7] px-3 pb-16 pt-2 sm:px-5 sm:pt-2.5 md:pb-2.5"
            @mousemove="onMove"
            @mouseleave="onLeave"
        >
            <!-- Strip HUD Atas Kompak -->
            <div class="mx-auto flex w-full max-w-6xl shrink-0 items-center justify-between gap-2">
                <div class="fq-enter flex items-center gap-2 rounded-2xl border border-white/80 bg-white/90 px-3 py-1.5 shadow-sm backdrop-blur-md">
                    <div class="fq-bob">
                        <AvatarBadge :name="player.display_name" :avatar-key="player.avatar_key" :frame-key="player.equipped_frame_key" :avatars="avatars" size="sm" />
                    </div>
                    <div class="leading-tight">
                        <p class="text-xs font-extrabold text-[var(--color-ink)] sm:text-sm">Kota {{ familyName }}</p>
                        <p class="text-[11px] font-semibold text-[var(--color-ink-muted)] tabular-nums">
                            Lv {{ levelInfo.level }} · <AnimatedNumber :value="player.available_xp ?? player.total_xp" suffix=" XP" />
                        </p>
                    </div>
                </div>

                <div class="flex items-center gap-2">
                    <div
                        class="fq-enter hidden items-center gap-1 rounded-2xl border border-white/80 bg-white/90 px-3 py-1.5 text-xs font-extrabold shadow-sm backdrop-blur-md sm:flex"
                        :class="streak.current_streak > 0 ? 'text-[#c2410c]' : 'text-[var(--color-ink-muted)]'"
                        style="--d: 40ms"
                    >
                        <span aria-hidden="true">{{ streak.current_streak > 0 ? '🔥' : '✨' }}</span>
                        <span class="tabular-nums">{{ streak.current_streak > 0 ? `${streak.current_streak} hari` : 'Mulai Streak' }}</span>
                    </div>

                    <div class="fq-enter flex items-center gap-2 rounded-2xl border border-white/80 bg-white/90 px-3.5 py-1.5 shadow-sm backdrop-blur-md" style="--d: 60ms">
                        <span class="fq-sparkle h-2.5 w-2.5 rounded-full bg-[var(--color-accent)]" aria-hidden="true" />
                        <div class="text-right leading-tight">
                            <p class="text-[10px] font-bold uppercase tracking-wider text-[var(--color-brand)]">Total Aset</p>
                            <p class="text-xs font-extrabold text-[var(--color-ink)] tabular-nums sm:text-sm">{{ stats.total_assets_label }}</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Area Peta 2D Ilustrasi (proporsional 16:9 utuh di desktop, tidak tertutup dock) -->
            <div class="flex min-h-0 flex-1 items-center justify-center overflow-hidden">
                <div
                    class="relative h-full w-full overflow-hidden rounded-3xl border-2 border-white/85 shadow-xl sm:aspect-[16/9] sm:h-auto sm:max-h-full sm:w-auto sm:max-w-full"
                    :style="{
                        transform: `translate3d(${tiltX}px, ${tiltY}px, 0)`,
                        transition: 'transform 0.35s cubic-bezier(0.22, 1, 0.36, 1)',
                    }"
                >
                    <img
                        :src="worldMapSrc"
                        alt="Peta kota 2D FinQuest Kids dengan 6 bangunan interaktif"
                        class="block h-full w-full select-none object-cover object-center"
                        draggable="false"
                    />

                    <!-- Lapisan atmosfer animasi di atas ilustrasi -->
                    <div aria-hidden="true" class="pointer-events-none absolute inset-0 overflow-hidden">
                        <div class="fq-drift absolute left-[5%] top-[4%] h-6 w-20 rounded-full bg-white/45 blur-[2px]" />
                        <div class="fq-drift-rev absolute right-[10%] top-[6%] h-7 w-24 rounded-full bg-white/40 blur-[2px]" />

                        <!-- Burung melintas -->
                        <svg class="fq-bird absolute top-[10%] left-0 h-5 w-8 text-[#1e3a5f]/55" viewBox="0 0 32 16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                            <path d="M2 10 Q9 2 16 10 Q23 2 30 10" />
                        </svg>
                        <svg class="fq-bird fq-bird-delay absolute top-[14%] left-0 h-4 w-7 text-[#1e3a5f]/45" viewBox="0 0 32 16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                            <path d="M2 10 Q9 2 16 10 Q23 2 30 10" />
                        </svg>

                        <!-- Asap cerobong My Home -->
                        <span class="fq-smoke absolute left-[17.5%] top-[19%] h-3.5 w-3.5 rounded-full bg-white/80 blur-[1px]" />
                        <span class="fq-smoke fq-smoke-delay absolute left-[18%] top-[18%] h-3 w-3 rounded-full bg-white/70 blur-[1px]" />

                        <!-- Riak air mancur tengah -->
                        <div class="absolute left-[50%] top-[50%] h-14 w-24 -translate-x-1/2 -translate-y-1/2">
                            <span class="fq-ripple absolute inset-0 rounded-full border-2 border-white/85" />
                            <span class="fq-ripple fq-ripple-delay absolute inset-1 rounded-full border-2 border-cyan-100/85" />
                        </div>

                        <!-- Kilau emas FinBank, piala Achievement Hall & observatorium -->
                        <span class="fq-sparkle absolute left-[50%] top-[15%] h-3.5 w-3.5 -translate-x-1/2 rounded-full bg-[#fde68a] shadow-[0_0_16px_6px_rgba(252,211,77,0.85)]" />
                        <span class="fq-sparkle absolute left-[50%] top-[61%] h-3.5 w-3.5 -translate-x-1/2 rounded-full bg-[#fde68a] shadow-[0_0_16px_6px_rgba(252,211,77,0.85)]" style="animation-delay: 0.8s" />
                        <span class="fq-sparkle absolute left-[78%] top-[14%] h-3 w-3 rounded-full bg-white shadow-[0_0_12px_4px_rgba(255,255,255,0.85)]" style="animation-delay: 1.4s" />
                    </div>

                    <!-- Hitbox klik langsung di atas masing-masing bangunan (desktop/tablet) -->
                    <Link
                        v-for="b in buildings"
                        :key="`hit-${b.key}`"
                        :href="route(b.routeName)"
                        :aria-label="`Masuk ke ${b.title}`"
                        :style="b.hit"
                        class="absolute hidden rounded-3xl transition-all duration-200 sm:block"
                        :class="hoveredKey === b.key ? 'bg-white/15 ring-4 ring-white/85 shadow-[0_0_28px_rgba(255,255,255,0.65)]' : 'hover:bg-white/10'"
                        @mouseenter="hoveredKey = b.key"
                        @focus="hoveredKey = b.key"
                        @mouseleave="hoveredKey = ''"
                    />

                    <!-- Pin label mengambang tepat di bawah tiap bangunan (desktop/tablet) -->
                    <Link
                        v-for="b in buildings"
                        :key="`pin-${b.key}`"
                        :href="route(b.routeName)"
                        :style="{ left: b.pin.left, top: b.pin.top, animationDelay: b.delay }"
                        class="fq-pin-float absolute z-10 hidden items-center gap-1.5 rounded-2xl border-2 border-white bg-white/95 px-2.5 py-1 shadow-lg backdrop-blur-sm transition-all duration-200 hover:scale-110 focus-visible:outline-2 focus-visible:outline-[var(--color-brand)] sm:inline-flex"
                        :class="[
                            b.highlight && b.highlight() ? 'fq-pulse-amber border-[#f5c24b]' : '',
                            hoveredKey === b.key ? 'scale-110 border-[var(--color-brand)]' : '',
                        ]"
                        @mouseenter="hoveredKey = b.key"
                        @focus="hoveredKey = b.key"
                        @mouseleave="hoveredKey = ''"
                    >
                        <span class="h-2.5 w-2.5 shrink-0 rounded-full" :style="{ backgroundColor: b.color }" aria-hidden="true" />
                        <span class="whitespace-nowrap text-[11px] font-extrabold text-[var(--color-ink)] md:text-xs">{{ b.title }}</span>
                        <span
                            class="whitespace-nowrap rounded-md px-1.5 py-0.5 text-[10px] font-extrabold tabular-nums"
                            :class="b.highlight && b.highlight() ? 'bg-[var(--color-accent)] text-white' : 'bg-[var(--color-surface-muted)] text-[var(--color-ink-muted)]'"
                        >
                            {{ b.badge() }}
                        </span>
                    </Link>
                </div>
            </div>

            <!-- Dock Bawah Kompak: Pratinjau Bangunan (desktop) / Grid 3x2 Cepat (mobile) -->
            <div class="mx-auto w-full max-w-4xl shrink-0">
                <div class="fq-enter hidden items-center justify-between gap-4 rounded-2xl border border-white/85 bg-white/92 px-4 py-2 shadow-md backdrop-blur-md sm:flex" style="--d: 120ms">
                    <div class="flex min-w-0 items-center gap-3">
                        <span
                            class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-xl text-xs font-extrabold text-white shadow-xs transition-colors"
                            :style="{ backgroundColor: activeBuilding.color }"
                            aria-hidden="true"
                        >
                            {{ activeBuilding.title.slice(0, 2).toUpperCase() }}
                        </span>
                        <div class="min-w-0">
                            <p class="truncate text-sm font-extrabold text-[var(--color-ink)]">{{ activeBuilding.title }}</p>
                            <p class="truncate text-xs text-[var(--color-ink-muted)]">{{ activeBuilding.subtitle }}</p>
                        </div>
                    </div>

                    <div class="flex shrink-0 items-center gap-1.5">
                        <button
                            v-for="b in buildings"
                            :key="`dock-${b.key}`"
                            type="button"
                            :title="b.title"
                            :aria-label="`Pilih ${b.title}`"
                            class="h-3 w-3 rounded-full transition-all"
                            :style="{
                                backgroundColor: b.color,
                                opacity: activeBuilding.key === b.key ? 1 : 0.35,
                                transform: activeBuilding.key === b.key ? 'scale(1.35)' : 'scale(1)',
                            }"
                            @mouseenter="hoveredKey = b.key"
                            @click="hoveredKey = b.key"
                        />
                        <Link
                            :href="route(activeBuilding.routeName)"
                            class="fq-btn ml-2.5 inline-flex min-h-[36px] items-center rounded-xl bg-[var(--color-brand)] px-4 text-xs font-bold text-white hover:bg-[var(--color-brand-hover)]"
                        >
                            Masuk →
                        </Link>
                    </div>
                </div>

                <!-- Grid 3x2 Mobile tanpa scroll -->
                <div class="grid grid-cols-3 gap-2 rounded-2xl border border-white/85 bg-white/92 p-2 shadow-md backdrop-blur-md sm:hidden">
                    <Link
                        v-for="b in buildings"
                        :key="`mob-${b.key}`"
                        :href="route(b.routeName)"
                        class="flex flex-col items-center justify-center rounded-xl border border-white/70 bg-white px-1.5 py-2 text-center shadow-xs active:scale-95"
                        :class="b.highlight && b.highlight() ? 'fq-pulse-amber border-[#f5c24b]' : ''"
                    >
                        <span class="h-2.5 w-2.5 rounded-full" :style="{ backgroundColor: b.color }" aria-hidden="true" />
                        <span class="mt-1 line-clamp-1 text-[11px] font-extrabold text-[var(--color-ink)]">{{ b.title.replace(' Center', '').replace(' Hall', '') }}</span>
                        <span class="mt-0.5 line-clamp-1 text-[9px] font-bold text-[var(--color-ink-muted)] tabular-nums">{{ b.badge() }}</span>
                    </Link>
                </div>
            </div>
        </div>
    </ChildLayout>
</template>
