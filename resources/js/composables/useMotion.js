import { ref } from 'vue';

const STORAGE_KEY = 'fq_motion';
const motionEnabled = ref(true);
let initialized = false;

const applyMotion = (enabled) => {
    motionEnabled.value = enabled;
    if (typeof document !== 'undefined') {
        document.documentElement.dataset.motion = enabled ? 'on' : 'reduced';
    }
};

export function useMotion() {
    if (!initialized && typeof window !== 'undefined') {
        initialized = true;
        try {
            const saved = window.localStorage.getItem(STORAGE_KEY);
            applyMotion(saved !== 'reduced');
        } catch {
            applyMotion(true);
        }
    }

    const toggleMotion = () => {
        const next = !motionEnabled.value;
        applyMotion(next);
        try {
            window.localStorage.setItem(STORAGE_KEY, next ? 'on' : 'reduced');
        } catch {
            // abaikan bila storage dibatasi
        }
    };

    const isMotionReduced = () => {
        if (typeof document !== 'undefined' && document.documentElement.dataset.motion === 'on') {
            return false;
        }
        if (typeof document !== 'undefined' && document.documentElement.dataset.motion === 'reduced') {
            return true;
        }
        return Boolean(typeof window !== 'undefined' && window.matchMedia?.('(prefers-reduced-motion: reduce)').matches);
    };

    return {
        motionEnabled,
        toggleMotion,
        isMotionReduced,
    };
}
