<script setup>
import { ref, watch, onMounted, onUnmounted } from 'vue';

const props = defineProps({
    value: {
        type: Number,
        required: true,
    },
    prefix: {
        type: String,
        default: '',
    },
    suffix: {
        type: String,
        default: '',
    },
    duration: {
        type: Number,
        default: 700,
    },
});

const displayed = ref(0);
let rafId = null;

const format = (num) => `${props.prefix}${Math.round(num).toLocaleString('id-ID')}${props.suffix}`;

const animateTo = (target) => {
    if (rafId !== null) {
        cancelAnimationFrame(rafId);
        rafId = null;
    }

    const reduced =
        typeof document !== 'undefined' && document.documentElement.dataset.motion === 'reduced';

    if (reduced || props.duration <= 0) {
        displayed.value = target;
        return;
    }

    const startVal = displayed.value;
    const delta = target - startVal;
    const startTime = performance.now();

    const step = (now) => {
        const progress = Math.min(1, (now - startTime) / props.duration);
        const eased = 1 - Math.pow(1 - progress, 3);
        displayed.value = startVal + delta * eased;

        if (progress < 1) {
            rafId = requestAnimationFrame(step);
        } else {
            displayed.value = target;
            rafId = null;
        }
    };

    rafId = requestAnimationFrame(step);
};

onMounted(() => animateTo(Number(props.value) || 0));
watch(() => props.value, (val) => animateTo(Number(val) || 0));
onUnmounted(() => {
    if (rafId !== null) {
        cancelAnimationFrame(rafId);
    }
});
</script>

<template>
    <span class="tabular-nums">{{ format(displayed) }}</span>
</template>
