<script setup lang="ts">
import { Link } from "@inertiajs/vue3";

const appBasePath = window.location.pathname.startsWith("/gemasi")
    ? "/gemasi"
    : "";
</script>

<template>
    <div
        class="min-h-screen bg-gradient-to-b from-slate-50 via-white to-slate-100"
    >
        <div
            class="mx-auto flex min-h-screen w-full max-w-3xl flex-col items-center justify-center px-6 text-center"
        >
            <img
                :src="`${appBasePath}/images/si-tidur-outline.png`"
                alt="Ilustrasi mahasiswa sedang tidur"
                class="not-found-illustration mb-6 h-auto w-full max-w-sm object-contain sm:max-w-md"
            />
            <p
                class="text-sm font-semibold uppercase tracking-[0.4em] text-slate-400"
            >
                404 Not Found
            </p>
            <h1 class="mt-3 text-3xl font-semibold text-slate-900 sm:text-4xl">
                Oops... Sepertinya Kamu Tersesat!
            </h1>
            <p class="mt-3 text-sm text-slate-600 sm:text-base">
                Halaman yang kamu cari sepertinya tidak tersedia.
            </p>
            <div class="mt-8 flex flex-wrap items-center justify-center gap-3">
                <Link
                    :href="appBasePath || '/'"
                    class="inline-flex items-center rounded-full border border-slate-300 bg-white px-5 py-2.5 text-sm font-semibold text-slate-900 shadow-sm transition hover:border-slate-400"
                >
                    Kembali ke Beranda
                </Link>
                <Link
                    :href="`${appBasePath}/panduan`"
                    class="inline-flex items-center rounded-full border border-transparent bg-slate-900 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-slate-800"
                >
                    Lihat Panduan
                </Link>
            </div>
        </div>
    </div>
</template>

<style scoped>
.not-found-illustration {
    animation: sleeping-float 4s ease-in-out infinite;
    transform-origin: center bottom;
}

@keyframes sleeping-float {
    0%,
    100% {
        transform: translateY(0) rotate(0deg);
    }

    50% {
        transform: translateY(-8px) rotate(-1deg);
    }
}

@media (prefers-reduced-motion: reduce) {
    .not-found-illustration {
        animation: none;
    }
}
</style>
