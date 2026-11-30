<script setup>
import { Link } from '@inertiajs/vue3';
import { BuildingOffice2Icon, MapPinIcon, PhoneIcon, EnvelopeIcon } from '@heroicons/vue/24/outline';

defineProps({
    canLogin: Boolean,
    canRegister: Boolean,
});
</script>

<template>
    <footer class="relative z-10 bg-emerald-950 pt-8 text-slate-300">
        <div class="mx-auto max-w-7xl px-6 lg:px-10">
            <div class="grid grid-cols-1 gap-6 pb-6 sm:grid-cols-3">
                <div>
                    <p class="mb-2 text-sm font-bold text-white">Informasi</p>
                    <ul class="space-y-1.5 text-xs">
                        <li><Link :href="route('panduan')" class="hover:text-white">Panduan Penggunaan</Link></li>
                        <li><Link :href="route('aset')" class="hover:text-white">Ketersediaan Aset</Link></li>
                        <li><a href="#" class="hover:text-white">Kebijakan Privasi</a></li>
                        <li><a href="#" class="hover:text-white">Syarat &amp; Ketentuan</a></li>
                    </ul>
                </div>
                <div>
                    <p class="mb-2 text-sm font-bold text-white">Tautan Cepat</p>
                    <ul class="space-y-1.5 text-xs">
                        <li><Link :href="route('welcome')" class="hover:text-white">Beranda</Link></li>
                        <li v-if="canLogin"><Link :href="route('login')" class="hover:text-white">Masuk</Link></li>
                        <li v-if="canRegister"><Link :href="route('register')" class="hover:text-white">Daftar</Link></li>
                    </ul>
                </div>
                <div>
                    <p class="mb-2 text-sm font-bold text-white">Kontak Sarpras</p>
                    <ul class="space-y-1.5 text-xs">
                        <li class="flex gap-2">
                            <MapPinIcon class="h-3.5 w-3.5 shrink-0 text-emerald-400" />
                            <span>Smk Negeri 1 Gorontalo (Ruangan Sarana &amp; Prasarana)</span>
                        </li>
                        <li class="flex gap-2">
                            <PhoneIcon class="h-3.5 w-3.5 shrink-0 text-emerald-400" />
                            <span>(0435) 000-000</span>
                        </li>
                        <li class="flex gap-2">
                            <EnvelopeIcon class="h-3.5 w-3.5 shrink-0 text-emerald-400" />
                            <span>sarpras@smkn1gorontalo.sch.id</span>
                        </li>
                    </ul>
                </div>
            </div>

            <div class="flex gap-2 border-t border-emerald-900 py-3">
                <a href="#" class="flex h-7 w-7 items-center justify-center rounded-full border border-emerald-800 text-slate-400 transition hover:border-white hover:text-white">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-3 w-3" fill="currentColor" viewBox="0 0 24 24"><path d="M12 2.2c3.2 0 3.6 0 4.8.1 1.2.1 2 .2 2.5.4a5 5 0 011.8 1.2 5 5 0 011.2 1.8c.2.5.4 1.3.4 2.5.1 1.2.1 1.6.1 4.8s0 3.6-.1 4.8c-.1 1.2-.2 2-.4 2.5a5 5 0 01-1.2 1.8 5 5 0 01-1.8 1.2c-.5.2-1.3.4-2.5.4-1.2.1-1.6.1-4.8.1s-3.6 0-4.8-.1c-1.2-.1-2-.2-2.5-.4a5 5 0 01-1.8-1.2 5 5 0 01-1.2-1.8c-.2-.5-.4-1.3-.4-2.5-.1-1.2-.1-1.6-.1-4.8s0-3.6.1-4.8c.1-1.2.2-2 .4-2.5a5 5 0 011.2-1.8 5 5 0 011.8-1.2c.5-.2 1.3-.4 2.5-.4C8.4 2.2 8.8 2.2 12 2.2zm0 3a4.8 4.8 0 100 9.6 4.8 4.8 0 000-9.6zm0 7.9a3.1 3.1 0 110-6.2 3.1 3.1 0 010 6.2zm5-8.1a1.1 1.1 0 100 2.2 1.1 1.1 0 000-2.2z"/></svg>
                </a>
                <a href="#" class="flex h-7 w-7 items-center justify-center rounded-full border border-emerald-800 text-slate-400 transition hover:border-white hover:text-white">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-3 w-3" fill="currentColor" viewBox="0 0 24 24"><path d="M12 2a10 10 0 00-3.2 19.5c.5.1.7-.2.7-.5v-1.7c-2.8.6-3.4-1.3-3.4-1.3-.4-1.1-1-1.4-1-1.4-.9-.6.1-.6.1-.6 1 .1 1.5 1 1.5 1 .9 1.6 2.3 1.1 2.9.9.1-.7.4-1.1.6-1.4-2.2-.3-4.6-1.1-4.6-5a4 4 0 011-2.7 3.6 3.6 0 010-2.7s.9-.3 2.9 1a10 10 0 015.3 0c2-1.3 2.9-1 2.9-1a3.6 3.6 0 010 2.7 4 4 0 011 2.7c0 3.9-2.4 4.7-4.6 5 .3.3.6.9.6 1.9v2.8c0 .3.2.6.7.5A10 10 0 0012 2z"/></svg>
                </a>
            </div>

            <div class="flex flex-col items-center justify-between gap-2 border-t border-emerald-900 py-4 text-center text-[11px] text-slate-400 sm:flex-row sm:text-left">
                <p>&copy; {{ new Date().getFullYear() }} SI MALEO — Bagian Sarana dan Prasarana SMK Negeri 1 Gorontalo.</p>
                <div class="text-center sm:text-right leading-relaxed">
                    <p>Dikembangkan oleh mahasiswa Sistem Informasi UNG</p>
                    <p class="text-slate-500">Program Mahasiswa Magang Berdampak Program Studi Sistem Informasi, Universitas Negeri Gorontalo tahun 2026</p>
                </div>
            </div>
        </div>
    </footer>
</template>