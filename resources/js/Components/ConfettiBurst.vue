<script setup>
import { ref, watch, onMounted, onUnmounted } from 'vue';

const props = defineProps({
    trigger: {
        type: [Number, Boolean, String],
        default: 0,
    },
    count: {
        type: Number,
        default: 28,
    },
    originX: {
        type: String,
        default: '50%',
    },
    originY: {
        type: String,
        default: '34%',
    },
});

const palette = ['#0f5c5c', '#18a399', '#d9921c', '#f5c24b', '#1e3a5f', '#38bdf8', '#22c55e', '#f97316'];
const particles = ref([]);
let clearTimer = null;

const burst = () => {
    if (typeof window === 'undefined') return;
    if (typeof document !== 'undefined' && document.documentElement.dataset.motion === 'reduced') return;

    const batchId = Date.now() + Math.random();
    particles.value = Array.from({ length: props.count }, (_, idx) => {
        const angle = (Math.PI * 2 * idx) / props.count + (Math.random() - 0.5) * 0.45;
        const speed = 90 + Math.random() * 190;
        const tx = Math.cos(angle) * speed;
        const ty = Math.sin(angle) * speed - (60 + Math.random() * 90);
        const isCircle = idx % 3 === 0;
        const size = 7 + Math.round(Math.random() * 6);

        return {
            id: `${batchId}-${idx}`,
            style: {
                '--origin-x': props.originX,
                '--origin-y': props.originY,
                '--tx': `${tx.toFixed(0)}px`,
                '--ty': `${ty.toFixed(0)}px`,
                '--rot': `${Math.round(300 + Math.random() * 520)}deg`,
                '--size': `${size}px`,
                '--height': isCircle ? `${size}px` : `${Math.round(size * 1.45)}px`,
                '--radius': isCircle ? '9999px' : '2px',
                '--color': palette[idx % palette.length],
                '--dur': `${(1.0 + Math.random() * 0.6).toFixed(2)}s`,
                '--delay': `${Math.round(Math.random() * 120)}ms`,
            },
        };
    });

    if (clearTimer) clearTimeout(clearTimer);
    clearTimer = setTimeout(() => {
        particles.value = [];
    }, 1850);
};

onMounted(() => {
    if (props.trigger) burst();
});

watch(
    () => props.trigger,
    (val) => {
        if (val) burst();
    },
);

onUnmounted(() => {
    if (clearTimer) clearTimeout(clearTimer);
});
</script>

<template>
    <div v-if="particles.length > 0" aria-hidden="true" class="pointer-events-none fixed inset-0 z-[9999] overflow-hidden">
        <span
            v-for="p in particles"
            :key="p.id"
            class="fq-confetti-piece"
            :style="p.style"
        />
    </div>
</template>
