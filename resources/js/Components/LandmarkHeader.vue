<script setup>
import { computed } from 'vue';
import { assetUrl } from '@/lib/asset';

const props = defineProps({
    title: { type: String, required: true },
    subtitle: { type: String, default: '' },
    eyebrow: { type: String, default: '' },
    image: { type: String, required: true },
    accent: { type: String, default: '#0f5c5c' },
    softBg: { type: String, default: '#e2efef' },
    backLabel: { type: String, default: 'Peta Dunia' },
    backRoute: { type: String, default: 'play.world' },
});

const resolvedImage = computed(() => assetUrl(props.image));
</script>

<template>
    <section
        class="fq-enter relative overflow-hidden rounded-3xl border-2 border-white/85 bg-white/95 p-4 shadow-md backdrop-blur-md sm:p-6"
    >
        <div
            aria-hidden="true"
            class="pointer-events-none absolute -right-12 -top-12 h-44 w-44 rounded-full opacity-55 blur-2xl"
            :style="{ backgroundColor: softBg }"
        />

        <div class="relative flex flex-col gap-5 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-center">
                <div class="fq-bob relative h-24 w-full shrink-0 overflow-hidden rounded-2xl border-2 border-white shadow-md sm:h-24 sm:w-32">
                    <img
                        :src="resolvedImage"
                        :alt="title"
                        class="h-full w-full object-cover object-center"
                    />
                    <span
                        class="fq-sparkle absolute right-2 top-2 h-2.5 w-2.5 rounded-full bg-[#fde68a] shadow-[0_0_10px_3px_rgba(252,211,77,0.85)]"
                        aria-hidden="true"
                    />
                </div>

                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <Link
                            :href="route(backRoute)"
                            class="inline-flex items-center gap-1 rounded-full border border-[var(--color-line)] bg-[var(--color-paper)] px-2.5 py-0.5 text-[11px] font-bold text-[var(--color-ink-muted)] transition-colors hover:border-[var(--color-brand)] hover:text-[var(--color-brand)]"
                        >
                            ← {{ backLabel }}
                        </Link>
                        <span
                            v-if="eyebrow"
                            class="rounded-full px-2.5 py-0.5 text-[11px] font-bold"
                            :style="{ backgroundColor: softBg, color: accent }"
                        >
                            {{ eyebrow }}
                        </span>
                    </div>

                    <h1 class="mt-2 text-2xl font-extrabold tracking-tight text-[var(--color-ink)] sm:text-3xl">
                        {{ title }}
                    </h1>
                    <p v-if="subtitle" class="mt-1 max-w-xl text-sm text-[var(--color-ink-muted)]">
                        {{ subtitle }}
                    </p>
                </div>
            </div>

            <div v-if="$slots.aside" class="shrink-0">
                <slot name="aside" />
            </div>
        </div>

        <div v-if="$slots.default" class="relative mt-5">
            <slot />
        </div>
    </section>
</template>
