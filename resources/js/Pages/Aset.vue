<script setup>
import { ref, computed } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import { BuildingOffice2Icon, ComputerDesktopIcon, ClockIcon, ArrowLeftIcon, UserGroupIcon, TagIcon } from '@heroicons/vue/24/outline';
import Navbar from '@/Components/Public/Navbar.vue';
import Footer from '@/Components/Public/Footer.vue';

const props = defineProps({
    canLogin: Boolean,
    canRegister: Boolean,
    itemsProp: {
        type: Array,
        default: () => []
    }
});

const asets = computed(() => props.itemsProp.filter(item => item.jenis === 'ruangan'));

const filter = ref('semua');
const tabs = [
    { key: 'semua', label: 'Semua' },
    { key: 'tersedia', label: 'Tersedia' },
    { key: 'dipinjam', label: 'Sedang Dipinjam' },
];

const filteredAsets = computed(() => {
    if (filter.value === 'semua') return asets.value;
    return asets.value.filter((r) => r.status === filter.value);
});
</script>

<template>
    <Head title="Aset & Ruangan" />

    <div class="relative min-h-screen overflow-hidden bg-slate-50">
        <!-- Soft background decorations -->
        <div class="hidden md:block pointer-events-none select-none">
            <div class="absolute -top-40 -right-40 h-[480px] w-[480px] rounded-full bg-gradient-to-br from-slate-200/40 to-indigo-100/30 blur-3xl"></div>
            <div class="absolute top-1/3 -left-32 h-80 w-80 rounded-full bg-gradient-to-br from-slate-100/50 to-sky-100/30 blur-3xl"></div>
            <div class="absolute bottom-20 right-1/4 h-64 w-64 rounded-full bg-gradient-to-br from-indigo-50/40 to-slate-100/30 blur-2xl"></div>
            <svg class="absolute top-24 left-10 opacity-[0.07]" width="120" height="120" viewBox="0 0 120 120">
                <defs><pattern id="dots-tl" x="0" y="0" width="12" height="12" patternUnits="userSpaceOnUse"><circle cx="2" cy="2" r="1.5" fill="#64748b"/></pattern></defs>
                <rect width="120" height="120" fill="url(#dots-tl)"/>
            </svg>
            <svg class="absolute bottom-32 right-12 opacity-[0.07]" width="100" height="100" viewBox="0 0 100 100">
                <defs><pattern id="dots-br" x="0" y="0" width="12" height="12" patternUnits="userSpaceOnUse"><circle cx="2" cy="2" r="1.5" fill="#64748b"/></pattern></defs>
                <rect width="100" height="100" fill="url(#dots-br)"/>
            </svg>
            <svg class="absolute top-1/2 right-16 opacity-[0.06]" width="200" height="200" viewBox="0 0 200 200">
                <circle cx="100" cy="100" r="90" stroke="#94a3b8" stroke-width="1.5" fill="none"/>
                <circle cx="100" cy="100" r="60" stroke="#94a3b8" stroke-width="1" fill="none"/>
            </svg>
        </div>

        <Navbar :canLogin="canLogin" :canRegister="canRegister" />

        <main class="relative z-10 mx-auto max-w-6xl px-6 pb-20 pt-32 lg:pt-36">
            <div class="mx-auto max-w-2xl text-center">
                <h1 class="mt-2 text-3xl font-extrabold text-emerald-900 sm:text-4xl">Ketersediaan Aset</h1>
                <p class="mt-3 text-sm leading-relaxed text-slate-500">
                    Pantau status seluruh aset barang modal dan fasilitas sekolah secara real-time sebelum mengajukan peminjaman.
                </p>
            </div>

            <div class="mt-8 flex flex-wrap gap-2">
                <button
                    v-for="tab in tabs"
                    :key="tab.key"
                    @click="filter = tab.key"
                    class="rounded-full px-4 py-2 text-xs font-semibold transition"
                    :class="filter === tab.key ? 'bg-emerald-900 text-white' : 'bg-white text-slate-600 hover:bg-slate-100'"
                >
                    {{ tab.label }}
                </button>
            </div>

            <div class="mt-8 grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-3">
                <div v-if="filteredAsets.length === 0" class="col-span-full py-16 text-center text-sm text-slate-400">
                    Belum ada data aset atau ruangan yang terdaftar.
                </div>
                <div v-for="item in filteredAsets" :key="item.nama" class="overflow-hidden rounded-2xl bg-white shadow-sm transition hover:shadow-md">
                    <div class="relative h-40 w-full bg-slate-100">
                        <div class="absolute inset-0 flex items-center justify-center text-slate-300">
                            <BuildingOffice2Icon v-if="item.jenis === 'ruangan'" class="h-10 w-10" />
                            <ComputerDesktopIcon v-else class="h-10 w-10" />
                        </div>
                        <img
                            :src="item.foto"
                            :alt="item.nama"
                            class="relative h-full w-full object-cover"
                            loading="lazy"
                            @error="$event.target.style.display = 'none'"
                        />
                    </div>
                    <div class="p-5">
                        <p class="text-sm font-bold text-slate-800">{{ item.nama }}</p>

                        <span
                            :class="item.status === 'tersedia' ? 'bg-emerald-50 text-emerald-700' : 'bg-orange-50 text-orange-600'"
                            class="mt-3 inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-semibold"
                        >
                            <span :class="item.status === 'tersedia' ? 'bg-emerald-500' : 'bg-orange-500'" class="h-1.5 w-1.5 rounded-full"></span>
                            {{ item.status === 'tersedia' ? 'Tersedia' : 'Sedang Dipinjam' }}
                        </span>

                        <p v-if="item.status !== 'tersedia'" class="mt-2 flex items-center gap-1 text-xs text-slate-500">
                            <ClockIcon class="h-3.5 w-3.5 shrink-0" />
                            {{ item.jamMulai }} – {{ item.jamSelesai }} · {{ item.peminjam }}
                        </p>

                        <template v-if="item.jenis === 'ruangan'">
                            <p class="mt-3 flex items-center gap-1 text-xs text-slate-500">
                                <UserGroupIcon class="h-3.5 w-3.5 shrink-0" />
                                Kapasitas {{ item.kapasitas }} orang
                            </p>

                            <div class="mt-3 flex flex-wrap gap-1.5">
                                <span v-for="f in item.fasilitas" :key="f" class="rounded-full bg-slate-50 px-2.5 py-1 text-[11px] font-medium text-slate-500">
                                    {{ f }}
                                </span>
                            </div>
                        </template>
                        <template v-else>
                            <p class="mt-3 flex items-center gap-1 text-xs text-slate-500">
                                <TagIcon class="h-3.5 w-3.5 shrink-0" />
                                Kategori: {{ item.kategori }}
                            </p>

                            <div class="mt-3 flex flex-wrap gap-1.5">
                                <span v-for="s in item.spesifikasi" :key="s" class="rounded-full bg-slate-50 px-2.5 py-1 text-[11px] font-medium text-slate-500">
                                    {{ s }}
                                </span>
                            </div>
                        </template>
                    </div>
                </div>
            </div>

            <p v-if="filteredAsets.length === 0" class="mt-16 text-center text-sm text-slate-400">
                Tidak ada aset dengan status ini.
            </p>
        </main>

        <Footer :canLogin="canLogin" :canRegister="canRegister" />
    </div>
</template>