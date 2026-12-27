<script setup>
import { computed } from 'vue';

const props = defineProps({
    name: {
        type: String,
        required: true,
    },
    avatarKey: {
        type: String,
        default: 'penjelajah_1',
    },
    frameKey: {
        type: String,
        default: null,
    },
    avatars: {
        type: Array,
        default: () => [],
    },
    size: {
        type: String,
        default: 'md',
    },
});

const frameMap = {
    frame_emerald: 'ring-4 ring-emerald-400 shadow-md shadow-emerald-200/80',
    frame_gold: 'ring-4 ring-amber-400 shadow-md shadow-amber-200/80',
    frame_sky: 'ring-4 ring-sky-400 shadow-md shadow-sky-200/80',
    frame_nebula: 'ring-4 ring-violet-400 shadow-md shadow-violet-200/80',
};

const frameClass = computed(() => (props.frameKey ? frameMap[props.frameKey] || '' : ''));

const colorMap = {
    penjelajah_1: '#0F766E',
    penjelajah_2: '#1D4ED8',
    penjelajah_3: '#B45309',
    penjelajah_4: '#0369A1',
    penjelajah_5: '#4338CA',
    penjelajah_6: '#15803D',
};

const bgColor = computed(() => {
    const match = props.avatars.find((item) => item.key === props.avatarKey);
    return match?.color || colorMap[props.avatarKey] || '#0F766E';
});

const initials = computed(() => {
    const parts = props.name.trim().split(/\s+/).filter(Boolean);
    if (parts.length === 0) return 'P';
    if (parts.length === 1) return parts[0].slice(0, 2).toUpperCase();
    return (parts[0][0] + parts[1][0]).toUpperCase();
});

const sizeClass = computed(() => {
    if (props.size === 'lg') return 'h-14 w-14 text-lg';
    if (props.size === 'sm') return 'h-9 w-9 text-xs';
    return 'h-11 w-11 text-sm';
});
</script>

<template>
    <div
        class="inline-flex shrink-0 items-center justify-center rounded-xl font-bold text-white"
        :class="[sizeClass, frameClass]"
        :style="{ backgroundColor: bgColor }"
        aria-hidden="true"
    >
        {{ initials }}
    </div>
</template>
