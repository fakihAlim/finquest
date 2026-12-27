<script setup>
import { computed } from 'vue';
import { router } from '@inertiajs/vue3';
import ChildLayout from '@/Layouts/ChildLayout.vue';
import LandmarkHeader from '@/Components/LandmarkHeader.vue';
import AvatarBadge from '@/Components/AvatarBadge.vue';

const props = defineProps({
    player: { type: Object, required: true },
    wallet: { type: Object, required: true },
    items: { type: Array, required: true },
    avatars: { type: Array, default: () => [] },
});

const frames = computed(() => props.items.filter((i) => i.type === 'frame'));
const themes = computed(() => props.items.filter((i) => i.type === 'theme'));

const buy = (item) => {
    if (!window.confirm(`Beli "${item.name}" seharga ${item.price_label}?`)) return;
    router.post(route('play.shop.purchase'), { item_key: item.key }, { preserveScroll: true });
};

const equip = (itemType, itemKey) => {
    router.post(route('play.shop.equip'), { item_type: itemType, item_key: itemKey }, { preserveScroll: true });
};
</script>

<template>
    <Head title="Toko Avatar & Tema" />
    <ChildLayout>
        <LandmarkHeader
            title="Toko Avatar & Tema"
            image="/images/landmarks/achievement-hall.jpg"
            accent="#7C3AED"
            soft-bg="#efe8fe"
        >
            <template #aside>
                <div class="flex items-center gap-3 rounded-2xl border border-[#b7d9d9] bg-[var(--color-brand-soft)] px-4 py-2.5">
                    <AvatarBadge :name="player.display_name" :avatar-key="player.avatar_key" :frame-key="player.equipped_frame_key" :avatars="avatars" size="sm" />
                    <div class="text-right">
                        <p class="text-[11px] font-bold text-[var(--color-brand)]">Saldo Dompet</p>
                        <p class="text-base font-extrabold text-[var(--color-ink)] tabular-nums">{{ wallet.balance_label }}</p>
                    </div>
                </div>
            </template>
        </LandmarkHeader>

        <section class="mt-6">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 class="text-lg font-extrabold text-[var(--color-ink)]">Bingkai Avatar</h2>
                <button
                    v-if="player.equipped_frame_key"
                    type="button"
                    class="rounded-lg border border-[var(--color-line)] bg-white px-3 py-1 text-xs font-semibold text-[var(--color-ink-muted)]"
                    @click="equip('frame', null)"
                >
                    Lepas Bingkai
                </button>
            </div>

            <div class="mt-3 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <article
                    v-for="item in frames"
                    :key="item.key"
                    class="fq-card flex flex-col items-center rounded-2xl border border-[var(--color-line)] bg-[var(--color-surface)] p-5 text-center"
                    :class="item.is_equipped ? 'ring-2 ring-[var(--color-brand)]' : ''"
                >
                    <AvatarBadge :name="player.display_name" :avatar-key="player.avatar_key" :frame-key="item.key" :avatars="avatars" size="lg" />
                    <h3 class="mt-3 text-sm font-extrabold text-[var(--color-ink)]">{{ item.name }}</h3>
                    <p class="mt-0.5 text-xs font-bold text-[var(--color-accent)] tabular-nums">{{ item.price_label }}</p>

                    <button
                        v-if="item.is_equipped"
                        type="button"
                        disabled
                        class="mt-4 min-h-[40px] w-full rounded-xl bg-[var(--color-brand-soft)] text-xs font-bold text-[var(--color-brand)]"
                    >
                        Sedang Dipakai
                    </button>
                    <button
                        v-else-if="item.is_owned"
                        type="button"
                        class="fq-btn mt-4 min-h-[40px] w-full rounded-xl bg-[var(--color-parent)] text-xs font-bold text-white"
                        @click="equip('frame', item.key)"
                    >
                        Pakai
                    </button>
                    <button
                        v-else
                        type="button"
                        :disabled="!item.can_afford"
                        class="fq-btn mt-4 min-h-[40px] w-full rounded-xl bg-[var(--color-brand)] text-xs font-bold text-white disabled:opacity-45"
                        @click="buy(item)"
                    >
                        {{ item.can_afford ? 'Beli' : 'Saldo Kurang' }}
                    </button>
                </article>
            </div>
        </section>

        <section class="mt-8">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 class="text-lg font-extrabold text-[var(--color-ink)]">Tema Beranda</h2>
                <button
                    v-if="player.equipped_theme_key"
                    type="button"
                    class="rounded-lg border border-[var(--color-line)] bg-white px-3 py-1 text-xs font-semibold text-[var(--color-ink-muted)]"
                    @click="equip('theme', null)"
                >
                    Tema Bawaan
                </button>
            </div>

            <div class="mt-3 grid gap-4 sm:grid-cols-3">
                <article
                    v-for="item in themes"
                    :key="item.key"
                    class="fq-card flex flex-col justify-between rounded-2xl border border-[var(--color-line)] bg-[var(--color-surface)] p-5"
                    :class="item.is_equipped ? 'ring-2 ring-[var(--color-brand)]' : ''"
                >
                    <div>
                        <div class="h-16 w-full rounded-xl border border-[var(--color-line)] bg-gradient-to-r" :class="item.banner_bg" />
                        <h3 class="mt-3 text-sm font-extrabold text-[var(--color-ink)]">{{ item.name }}</h3>
                        <p class="mt-0.5 text-xs font-bold text-[var(--color-accent)] tabular-nums">{{ item.price_label }}</p>
                    </div>

                    <button
                        v-if="item.is_equipped"
                        type="button"
                        disabled
                        class="mt-4 min-h-[40px] w-full rounded-xl bg-[var(--color-brand-soft)] text-xs font-bold text-[var(--color-brand)]"
                    >
                        Sedang Dipakai
                    </button>
                    <button
                        v-else-if="item.is_owned"
                        type="button"
                        class="fq-btn mt-4 min-h-[40px] w-full rounded-xl bg-[var(--color-parent)] text-xs font-bold text-white"
                        @click="equip('theme', item.key)"
                    >
                        Pakai
                    </button>
                    <button
                        v-else
                        type="button"
                        :disabled="!item.can_afford"
                        class="fq-btn mt-4 min-h-[40px] w-full rounded-xl bg-[var(--color-brand)] text-xs font-bold text-white disabled:opacity-45"
                        @click="buy(item)"
                    >
                        {{ item.can_afford ? 'Beli' : 'Saldo Kurang' }}
                    </button>
                </article>
            </div>
        </section>
    </ChildLayout>
</template>
