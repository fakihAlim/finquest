<script setup>
import { computed } from 'vue';
import { usePage } from '@inertiajs/vue3';

const page = usePage();
const success = computed(() => page.props.flash?.success);
const error = computed(() => page.props.flash?.error);
const status = computed(() => page.props.flash?.status);
</script>

<template>
    <div v-if="success || error || status" class="mb-5 space-y-2">
        <div
            v-if="success"
            role="status"
            class="rounded-xl border border-[#b7d9d9] bg-[var(--color-brand-soft)] px-4 py-3 text-sm font-medium text-[#0c4a4a]"
        >
            {{ success }}
        </div>
        <div
            v-if="status"
            role="status"
            class="rounded-xl border border-[#c3d5ea] bg-[var(--color-parent-soft)] px-4 py-3 text-sm font-medium text-[var(--color-parent)]"
        >
            {{ status }}
        </div>
        <div
            v-if="error"
            role="alert"
            class="rounded-xl border border-[#f2c6cc] bg-[var(--color-danger-soft)] px-4 py-3 text-sm font-medium text-[var(--color-danger)]"
        >
            {{ error }}
        </div>
    </div>
</template>
