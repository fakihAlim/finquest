<script setup>
import { computed, ref, watch } from 'vue';
import { usePage } from '@inertiajs/vue3';
import ConfettiBurst from '@/Components/ConfettiBurst.vue';

const page = usePage();
const dismissedKey = ref('');
const burstTick = ref(0);

const success = computed(() => page.props.flash?.success);
const error = computed(() => page.props.flash?.error);
const status = computed(() => page.props.flash?.status);

const messageKey = computed(() => `${success.value || ''}|${status.value || ''}|${error.value || ''}`);
const isVisible = computed(() => Boolean(success.value || error.value || status.value) && dismissedKey.value !== messageKey.value);

const isCelebration = computed(() => {
    const text = (success.value || '').toLowerCase();
    return text.includes('+xp') || text.includes(' xp') || text.includes('badge') || text.includes('naik ke level') || text.includes('lulus') || text.includes('diklaim') || text.includes('tercapai');
});

watch(
    messageKey,
    (next) => {
        dismissedKey.value = '';
        if (next && isCelebration.value) {
            burstTick.value += 1;
        }
    },
    { immediate: true },
);

const dismiss = () => {
    dismissedKey.value = messageKey.value;
};
</script>

<template>
    <ConfettiBurst :trigger="burstTick" :count="isCelebration ? 26 : 0" origin-x="50%" origin-y="18%" />

    <Transition name="fq-slide">
        <div v-if="isVisible" class="mb-5 space-y-2">
            <div
                v-if="success"
                role="status"
                class="fq-toast relative overflow-hidden rounded-2xl border border-[#9fd0d0] bg-[var(--color-brand-soft)] px-4 py-3 text-sm font-semibold text-[#0c4a4a] shadow-sm"
            >
                <div class="flex items-center justify-between gap-3">
                    <div class="flex items-center gap-2.5">
                        <span
                            class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-[var(--color-brand)] text-white"
                            :class="isCelebration ? 'fq-pulse-teal' : ''"
                            aria-hidden="true"
                        >
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round">
                                <path v-if="isCelebration" d="M12 2l2.6 6.2L21 9l-4.8 4.4L17.6 20 12 16.6 6.4 20l1.4-6.6L3 9l6.4-.8z" />
                                <path v-else d="M20 6L9 17l-5-5" />
                            </svg>
                        </span>
                        <span>{{ success }}</span>
                    </div>
                    <button
                        type="button"
                        aria-label="Tutup pesan"
                        class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-lg text-[#0c4a4a]/70 hover:bg-black/5 hover:text-[#0c4a4a]"
                        @click="dismiss"
                    >
                        ×
                    </button>
                </div>
            </div>

            <div
                v-if="status"
                role="status"
                class="fq-toast relative overflow-hidden rounded-2xl border border-[#c3d5ea] bg-[var(--color-parent-soft)] px-4 py-3 text-sm font-semibold text-[var(--color-parent)] shadow-sm"
            >
                <div class="flex items-center justify-between gap-3">
                    <span>{{ status }}</span>
                    <button
                        type="button"
                        aria-label="Tutup pesan"
                        class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-lg text-[var(--color-parent)]/70 hover:bg-black/5"
                        @click="dismiss"
                    >
                        ×
                    </button>
                </div>
            </div>

            <div
                v-if="error"
                role="alert"
                class="fq-toast relative overflow-hidden rounded-2xl border border-[#f2c6cc] bg-[var(--color-danger-soft)] px-4 py-3 text-sm font-semibold text-[var(--color-danger)] shadow-sm"
            >
                <div class="flex items-center justify-between gap-3">
                    <span>{{ error }}</span>
                    <button
                        type="button"
                        aria-label="Tutup pesan"
                        class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-lg text-[var(--color-danger)]/70 hover:bg-black/5"
                        @click="dismiss"
                    >
                        ×
                    </button>
                </div>
            </div>
        </div>
    </Transition>
</template>
