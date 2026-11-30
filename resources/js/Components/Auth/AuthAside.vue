<script setup>
import { Link } from '@inertiajs/vue3';

defineProps({
    quote: { type: String, default: 'Sistem terpadu untuk mengelola seluruh aset dan ruangan sekolah Anda.' },
    name:  { type: String, default: 'Tim Magang Berdampak 2026' },
    role:  { type: String, default: 'Universitas Negeri Gorontalo' },
});
</script>

<template>
    <aside class="hidden lg:flex lg:w-1/2 flex-col justify-between relative overflow-hidden">
        <!-- Background image -->
        <img
            src="/gambar_auth/auth_bg.webp"
            alt=""
            class="absolute inset-0 h-full w-full object-cover object-center"
        />

        <!-- Green overlay -->
        <div class="absolute inset-0 bg-emerald-950/75"></div>

        <!-- Content (all relative z-10) -->
        <!-- Pojok kiri atas: Logo SMK + Tulisan SMK Negeri 1 Gorontalo -->
        <div class="relative z-10 px-14 pt-12">
            <Link :href="route('welcome')" class="inline-flex items-center gap-3.5 group transition-opacity hover:opacity-90">
                <img
                    src="/kop-surat/images/logo-smk.png"
                    alt="Logo SMK Negeri 1 Gorontalo"
                    class="h-12 w-auto object-contain drop-shadow"
                />
                <span class="text-base font-bold tracking-wide text-white drop-shadow">
                    SMK Negeri 1 Gorontalo
                </span>
            </Link>
        </div>


        <!-- Center text -->
        <div class="relative z-10 px-14">
            <h2 class="text-4xl font-extrabold leading-tight text-white">
                Manajemen Aset,<br />
                Layanan &amp; Evaluasi<br />
                <span class="text-orange-500">Operasional.</span>
            </h2>
            <p class="mt-5 max-w-sm text-sm leading-relaxed text-white/70">
                Digitalisasi pengelolaan sarana dan prasarana SMK Negeri 1 Gorontalo dari inventarisasi, peminjaman, pemeliharaan, hingga pelaporan terpadu.
            </p>
        </div>

        <!-- Quote -->
        <div class="relative z-10 border-t border-white/10 px-14 py-12">
            <p class="text-sm italic leading-relaxed text-white/60">"{{ quote }}"</p>
            <p class="mt-3 text-xs font-semibold text-white">{{ name }}</p>
            <p class="text-xs text-emerald-400">{{ role }}</p>
        </div>
    </aside>
</template>
