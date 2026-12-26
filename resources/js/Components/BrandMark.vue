<script setup>
defineProps({
    compact: {
        type: Boolean,
        default: false,
    },
});
</script>

<template>
    <span class="inline-flex items-center gap-2.5 select-none">
        <span
            class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-[var(--color-brand)] text-white"
            aria-hidden="true"
        >
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="12" cy="12" r="8" />
                <path d="M12 8v8" />
                <path d="M9.5 10.5c0-1.1 1.1-1.8 2.5-1.8s2.5.7 2.5 1.8c0 1.3-1.3 1.7-2.5 2s-2.5.7-2.5 2c0 1.1 1.1 1.8 2.5 1.8s2.5-.7 2.5-1.8" />
            </svg>
        </span>
        <span v-if="!compact" class="flex flex-col leading-tight">
            <span class="text-base font-bold tracking-tight text-[var(--color-ink)]">FinQuest Kids</span>
            <span class="text-[11px] font-medium text-[var(--color-ink-muted)]">Simulasi Edukasi VRp</span>
        </span>
    </span>
</template>
