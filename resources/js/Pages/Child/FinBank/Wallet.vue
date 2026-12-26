<script setup>
import ChildLayout from '@/Layouts/ChildLayout.vue';
import AvatarBadge from '@/Components/AvatarBadge.vue';
import FinBankTabs from '@/Components/FinBankTabs.vue';
import LandmarkHeader from '@/Components/LandmarkHeader.vue';

defineProps({
    player: { type: Object, required: true },
    wallet: { type: Object, required: true },
    entries: { type: Object, required: true },
    avatars: { type: Array, default: () => [] },
});

const typeLabel = (type) => {
    const map = {
        allowance_manual: 'Uang saku dari orang tua',
        allowance_scheduled: 'Uang saku terjadwal',
        xp_voucher_redeem: 'Tukar voucher XP',
        reversal: 'Koreksi (reversal)',
    };
    return map[type] || type;
};
</script>

<template>
    <Head title="Dompet VRp" />
    <ChildLayout>
        <FinBankTabs />
        <LandmarkHeader
            :title="`Dompet ${player.display_name}`"
            subtitle="Saldo Virtual Rupiah (VRp) siap pakai untuk simulasi edukasi."
            eyebrow="FinBank · Dompet"
            image="/images/landmarks/finbank.jpg"
            accent="#1E3A5F"
            soft-bg="#e6eef7"
        >
            <template #aside>
                <div class="fq-bob">
                    <AvatarBadge :name="player.display_name" :avatar-key="player.avatar_key" :avatars="avatars" size="md" />
                </div>
            </template>

            <div class="fq-pop rounded-2xl border border-[#b7d9d9] bg-[var(--color-brand-soft)] p-5">
                <p class="text-xs font-bold text-[var(--color-brand)]">Saldo Tersedia</p>
                <p class="mt-1 text-4xl font-extrabold tracking-tight text-[var(--color-ink)] tabular-nums">
                    {{ wallet.balance_label }}
                </p>
            </div>
        </LandmarkHeader>

        <section class="mt-6 rounded-2xl border border-[var(--color-line)] bg-[var(--color-surface)] p-6">
            <h2 class="text-lg font-bold text-[var(--color-ink)]">Riwayat Transaksi Dompet</h2>

            <div v-if="entries.data.length === 0" class="mt-5 rounded-xl border border-dashed border-[var(--color-line)] bg-[var(--color-paper)] p-6 text-center">
                <p class="text-sm font-semibold text-[var(--color-ink)]">Belum ada transaksi di dompetmu.</p>
                <p class="mt-1 text-sm text-[var(--color-ink-muted)]">Saat orang tuamu mengirim uang saku VRp, riwayatnya akan muncul di sini.</p>
            </div>

            <template v-else>
                <ul class="mt-4 divide-y divide-[var(--color-line)]">
                    <li v-for="item in entries.data" :key="item.id" class="flex flex-wrap items-center justify-between gap-3 py-4">
                        <div class="min-w-0">
                            <p class="text-sm font-bold text-[var(--color-ink)]">{{ item.description }}</p>
                            <p class="mt-0.5 text-xs text-[var(--color-ink-muted)]">
                                {{ typeLabel(item.transaction_type) }} · {{ item.occurred_at_label }} ·
                                <span class="tabular-nums">{{ item.transaction_number }}</span>
                            </p>
                        </div>
                        <div class="flex shrink-0 flex-col items-end gap-1">
                            <span
                                class="text-sm font-extrabold tabular-nums"
                                :class="item.direction === 'in' ? 'text-[var(--color-brand)]' : 'text-[var(--color-danger)]'"
                            >
                                {{ item.signed_amount_label }}
                            </span>
                            <span
                                v-if="item.status === 'reversed'"
                                class="rounded bg-[var(--color-danger-soft)] px-2 py-0.5 text-[11px] font-semibold text-[var(--color-danger)]"
                            >
                                Dibalik
                            </span>
                        </div>
                    </li>
                </ul>

                <nav v-if="entries.links?.length > 3" aria-label="Paginasi dompet" class="mt-5 flex flex-wrap gap-1.5">
                    <template v-for="(link, idx) in entries.links" :key="idx">
                        <Link
                            v-if="link.url"
                            :href="link.url"
                            class="inline-flex min-h-[38px] items-center rounded-lg border px-3 text-xs font-semibold"
                            :class="
                                link.active
                                    ? 'border-[var(--color-brand)] bg-[var(--color-brand)] text-white'
                                    : 'border-[var(--color-line)] bg-[var(--color-surface)] text-[var(--color-ink)] hover:bg-[var(--color-surface-muted)]'
                            "
                            v-html="link.label"
                        />
                    </template>
                </nav>
            </template>
        </section>
    </ChildLayout>
</template>
