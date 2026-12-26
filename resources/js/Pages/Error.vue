<script setup>
import { computed } from 'vue';

const props = defineProps({
    status: {
        type: Number,
        required: true,
    },
});

const meta = computed(() => {
    const map = {
        403: {
            title: 'Akses Dibatasi',
            description: 'Kamu tidak memiliki izin untuk membuka halaman ini. Pastikan kamu masuk dengan akun yang sesuai.',
        },
        404: {
            title: 'Halaman Tidak Ditemukan',
            description: 'Tautan yang kamu buka tidak tersedia atau sudah dipindahkan.',
        },
        419: {
            title: 'Sesi Berakhir',
            description: 'Halaman sudah terlalu lama terbuka. Muat ulang halaman lalu coba kembali.',
        },
        500: {
            title: 'Terjadi Gangguan Server',
            description: 'Sistem sedang mengalami kendala. Coba beberapa saat lagi.',
        },
        503: {
            title: 'Sedang Pemeliharaan',
            description: 'FinQuest Kids sedang diperbarui sebentar. Silakan kembali beberapa saat lagi.',
        },
    };

    return map[props.status] || map[500];
});
</script>

<template>
    <Head :title="`${status} - ${meta.title}`" />
    <div class="flex min-h-screen items-center justify-center bg-[var(--color-paper)] px-4 py-12 text-[var(--color-ink)]">
        <div class="w-full max-w-md rounded-2xl border border-[var(--color-line)] bg-[var(--color-surface)] p-8 text-center">
            <p class="text-sm font-extrabold tracking-widest text-[var(--color-brand)] tabular-nums">{{ status }}</p>
            <h1 class="mt-2 text-2xl font-extrabold tracking-tight">{{ meta.title }}</h1>
            <p class="mt-3 text-sm leading-relaxed text-[var(--color-ink-muted)]">{{ meta.description }}</p>
            <div class="mt-6 flex flex-col justify-center gap-2 sm:flex-row">
                <Link
                    :href="route('home')"
                    class="inline-flex min-h-[44px] items-center justify-center rounded-xl bg-[var(--color-brand)] px-5 text-sm font-bold text-white hover:bg-[var(--color-brand-hover)]"
                >
                    Kembali ke Halaman Utama
                </Link>
            </div>
        </div>
    </div>
</template>
