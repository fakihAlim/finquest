<script setup>
import { assetUrl } from '@/lib/asset';

defineProps({
    compact: {
        type: Boolean,
        default: false,
    },
});

const logoSrc = assetUrl('/icons/icon-192.png');
</script>

<template>
    <span class="fq-coin-hover inline-flex items-center gap-2.5 select-none">
        <img
            :src="logoSrc"
            alt="Logo FinQuest Kids"
            class="fq-coin-target h-9 w-9 shrink-0 rounded-xl shadow-sm transition-transform"
            width="36"
            height="36"
        />
        <span v-if="!compact" class="flex flex-col leading-tight">
            <span class="text-base font-extrabold tracking-tight text-[var(--color-ink)]">FinQuest Kids</span>
            <span class="text-[11px] font-medium text-[var(--color-ink-muted)]">Simulasi Edukasi VRp</span>
        </span>
    </span>
</template>
