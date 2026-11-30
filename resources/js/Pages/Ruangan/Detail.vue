<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { ref, computed } from 'vue';
import ImageLightboxModal from '@/Components/ImageLightboxModal.vue';

const props = defineProps({
    ruanganProp: { type: Object, default: () => ({}) },
    asetsProp:   { type: Array,  default: () => [] },
});

const ruangan = computed(() => props.ruanganProp || {});
const asetDiRuangan = computed(() => props.asetsProp || []);

const showImageModal = ref(false);

const totalAset = computed(() => {
    if (ruangan.value?.jumlahAset !== undefined && ruangan.value?.jumlahAset !== null) {
        return Number(ruangan.value.jumlahAset);
    }
    return asetDiRuangan.value.reduce((acc, a) => acc + (parseInt(a.jumlah) || 1), 0);
});

const totalAsetRusak = computed(() => {
    if (ruangan.value?.jumlahAsetRusak !== undefined && ruangan.value?.jumlahAsetRusak !== null) {
        return Number(ruangan.value.jumlahAsetRusak);
    }
    return asetDiRuangan.value
        .filter(a => (a.kondisi || '').toLowerCase().includes('rusak'))
        .reduce((acc, a) => acc + (parseInt(a.jumlah) || 1), 0);
});

const kondisiConfig = {
    'Baik':        { bg: '#f3fbee', color: '#2d600b', border: '#c5edab' },
    'Rusak Ringan':{ bg: '#fefbeb', color: '#a88c00', border: '#fcea92' },
    'Rusak Berat': { bg: '#fef2f2', color: '#b91c1c', border: '#fecaca' },
};

const statusConfig = {
    'Tersedia': { bg: '#f3fbee', color: '#499a13', dot: '#499a13' },
    'Digunakan':{ bg: '#eff6ff', color: '#3b82f6', dot: '#2563eb' },
    'aktif':    { bg: '#f3fbee', color: '#499a13', dot: '#499a13' },
    'nonaktif': { bg: '#fef2f2', color: '#b91c1c', dot: '#ef4444' },
};
</script>

<template>
    <Head title="Detail Ruangan" />
    <AuthenticatedLayout page-title="Ruangan">

        <!-- Header -->
        <div class="flex items-center justify-between mb-7 flex-wrap gap-4">
            <div class="flex items-center gap-4">
                <Link href="/ruangan" class="w-10 h-10 rounded-xl bg-white dark:bg-[#162032] border border-slate-200 dark:border-[#1f293d] inline-flex items-center justify-center text-slate-600 dark:text-slate-300 hover:border-slate-300 dark:hover:border-slate-600 shadow-2xs transition-all">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
                </Link>
                <div>
                    <div class="flex items-center gap-2.5">
                        <h2 class="text-2xl font-extrabold text-slate-900 dark:text-white tracking-tight">{{ ruangan.nama }}</h2>
                        <span class="font-mono text-sm font-bold text-[#499a13] bg-[#f3fbee] dark:bg-[#499a13]/20 dark:text-[#a3e635] px-2.5 py-1 rounded-lg">{{ ruangan.kode }}</span>
                    </div>
                    <p class="text-sm text-slate-500 dark:text-slate-400 mt-0.5">{{ ruangan.jenis || 'Ruangan' }} · {{ ruangan.lokasi || ruangan.lantai || 'SMKN 1 Gorontalo' }}</p>
                </div>
            </div>
            <div class="flex gap-3 items-center">
                <span class="text-xs font-bold px-3 py-1 rounded-full capitalize" :style="`color:${statusConfig[ruangan.status]?.color || '#499a13'};background:${statusConfig[ruangan.status]?.bg || '#f3fbee'}`">{{ ruangan.status }}</span>
                <Link :href="`/ruangan/${ruangan.id}/edit`" class="px-5 py-2.5 rounded-xl border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] hover:bg-amber-50 dark:hover:bg-amber-950/30 text-amber-500 font-bold text-sm inline-flex items-center no-underline transition-colors shadow-2xs">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5" class="mr-2"><path stroke-linecap="round" stroke-linejoin="round" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z" /></svg> Edit
                </Link>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-[minmax(0,1fr)_340px] gap-6 items-start">
            <div class="flex flex-col gap-6">
                <!-- Stats -->
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <!-- Kapasitas -->
                    <div class="bg-white dark:bg-[#111827] rounded-2xl p-5 border border-slate-200 dark:border-[#1f293d] shadow-xs flex items-center gap-4">
                        <div class="w-13 h-13 rounded-xl bg-[#f3fbee] dark:bg-[#499a13]/10 text-[#499a13] flex items-center justify-center shrink-0">
                            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
                        </div>
                        <div>
                            <p class="text-xl font-extrabold text-[#499a13] mb-0.5">{{ (ruangan.kapasitas ?? 0) }} orang</p>
                            <p class="text-xs font-semibold text-slate-400 dark:text-slate-500 uppercase tracking-wider">Kapasitas</p>
                        </div>
                    </div>

                    <!-- Total Aset -->
                    <div class="bg-white dark:bg-[#111827] rounded-2xl p-5 border border-slate-200 dark:border-[#1f293d] shadow-xs flex items-center gap-4">
                        <div class="w-13 h-13 rounded-xl bg-[#f3fbee] dark:bg-[#499a13]/10 text-[#499a13] flex items-center justify-center shrink-0">
                            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                        </div>
                        <div>
                            <p class="text-xl font-extrabold text-[#499a13] mb-0.5">{{ totalAset }} item</p>
                            <p class="text-xs font-semibold text-slate-400 dark:text-slate-500 uppercase tracking-wider">Total Aset</p>
                        </div>
                    </div>

                    <!-- Aset Rusak -->
                    <div class="bg-white dark:bg-[#111827] rounded-2xl p-5 border border-slate-200 dark:border-[#1f293d] shadow-xs flex items-center gap-4">
                        <div class="w-13 h-13 rounded-xl bg-[#fefbeb] dark:bg-amber-950/20 text-[#d97706] dark:text-amber-400 flex items-center justify-center shrink-0">
                            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                        </div>
                        <div>
                            <p class="text-xl font-extrabold text-[#d97706] dark:text-amber-400 mb-0.5">{{ totalAsetRusak }} item</p>
                            <p class="text-xs font-semibold text-slate-400 dark:text-slate-500 uppercase tracking-wider">Aset Rusak</p>
                        </div>
                    </div>
                </div>

                <!-- Daftar Aset -->
                <div class="bg-white dark:bg-[#111827] rounded-[20px] border border-slate-200 dark:border-[#1f293d] shadow-xs overflow-hidden">
                    <div class="p-5 px-6 border-b border-slate-100 dark:border-[#1f293d] flex items-center justify-between bg-slate-50/50 dark:bg-[#162032]">
                        <h3 class="text-base font-extrabold text-slate-900 dark:text-white">Daftar Aset di Ruangan Ini</h3>
                        <span class="text-[13px] font-bold text-[#499a13] bg-[#f3fbee] dark:bg-[#499a13]/20 dark:text-[#a3e635] px-3 py-1 rounded-full">{{ asetDiRuangan.length }} jenis aset</span>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full border-collapse text-sm">
                            <thead>
                                <tr class="bg-slate-50 dark:bg-[#162032] border-b border-slate-100 dark:border-[#1f293d]">
                                    <th class="px-5 py-3.5 text-left text-xs font-extrabold tracking-wider uppercase text-slate-500 dark:text-slate-400">Kode</th>
                                    <th class="px-5 py-3.5 text-left text-xs font-extrabold tracking-wider uppercase text-slate-500 dark:text-slate-400">Nama Aset</th>
                                    <th class="px-5 py-3.5 text-left text-xs font-extrabold tracking-wider uppercase text-slate-500 dark:text-slate-400">Kategori</th>
                                    <th class="px-5 py-3.5 text-left text-xs font-extrabold tracking-wider uppercase text-slate-500 dark:text-slate-400">Jml</th>
                                    <th class="px-5 py-3.5 text-left text-xs font-extrabold tracking-wider uppercase text-slate-500 dark:text-slate-400">Kondisi</th>
                                </tr>
                            </thead>
                            <tbody v-if="asetDiRuangan.length > 0">
                                <tr v-for="aset in asetDiRuangan" :key="aset.id"
                                    class="border-b border-slate-100 dark:border-[#1f293d] hover:bg-slate-50 dark:hover:bg-[#162032]/70 transition-colors">
                                    <td class="px-5 py-4">
                                        <span class="font-mono text-xs font-semibold text-slate-600 dark:text-slate-400 bg-slate-100 dark:bg-[#162032] border border-slate-200 dark:border-[#1f293d] px-2 py-0.5 rounded-md">{{ aset.kode }}</span>
                                    </td>
                                    <td class="px-5 py-4 font-bold text-slate-900 dark:text-white">{{ aset.nama }}</td>
                                    <td class="px-5 py-4 text-slate-500 dark:text-slate-400 text-[13px] font-medium">{{ aset.kategori }}</td>
                                    <td class="px-5 py-4 text-slate-700 dark:text-slate-300 font-bold">{{ aset.jumlah }}</td>
                                    <td class="px-5 py-4">
                                        <span class="text-xs font-bold px-3 py-1 rounded-full border inline-block"
                                            :style="kondisiConfig[aset.kondisi] ? `background:${kondisiConfig[aset.kondisi].bg};color:${kondisiConfig[aset.kondisi].color};border-color:${kondisiConfig[aset.kondisi].border};` : `background:#f1f5f9;color:#475569;border-color:#e2e8f0;`">
                                            {{ aset.kondisi }}
                                        </span>
                                    </td>
                                </tr>
                            </tbody>
                            <tbody v-else>
                                <tr>
                                    <td colspan="5" class="py-12 text-center text-slate-400 dark:text-slate-500 font-medium">
                                        Belum ada aset yang ditempatkan di ruangan ini.
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Sidebar Info -->
            <div class="flex flex-col gap-5">
                <!-- Foto Ruangan Card -->
                <div class="bg-white dark:bg-[#111827] rounded-[20px] border border-slate-200 dark:border-[#1f293d] p-5 shadow-xs">
                    <div class="flex items-center justify-between mb-3.5">
                        <div class="flex items-center gap-2">
                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="#499a13" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                            <h3 class="text-base font-extrabold text-slate-900 dark:text-white">Foto Ruangan</h3>
                        </div>
                        <button v-if="ruangan.foto" type="button" @click="showImageModal = true" class="text-xs font-bold text-[#499a13] hover:underline bg-transparent border-0 p-0 cursor-pointer">
                            Lihat Penuh
                        </button>
                    </div>
                    
                    <div v-if="ruangan.foto" class="overflow-hidden rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-100 dark:bg-slate-800 relative group aspect-video cursor-pointer" @click="showImageModal = true">
                        <img :src="ruangan.foto" :alt="ruangan.nama" class="w-full h-full object-cover group-hover:scale-105 transition duration-300" />
                        <div class="absolute inset-0 bg-black/40 opacity-0 group-hover:opacity-100 transition flex items-center justify-center text-white text-xs font-semibold gap-1.5">
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                            Buka Ukuran Asli
                        </div>
                    </div>
                    <div v-else class="aspect-video rounded-xl border border-dashed border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/50 flex flex-col items-center justify-center text-slate-400 gap-2 p-4 text-center">
                        <svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                        <span class="text-xs font-medium">Foto ruangan belum diunggah</span>
                    </div>
                </div>

                <!-- Informasi Ruangan -->
                <div class="bg-white dark:bg-[#111827] rounded-[20px] border border-slate-200 dark:border-[#1f293d] p-6 shadow-xs">
                    <div class="flex items-center gap-2.5 mb-5">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="#499a13" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                        <h3 class="text-base font-extrabold text-slate-900 dark:text-white">Informasi Ruangan</h3>
                    </div>
                    <div class="flex flex-col gap-4">
                        <div>
                            <p class="text-xs font-bold text-slate-400 dark:text-slate-500 mb-1 tracking-wider uppercase">Gedung / Lantai</p>
                            <p class="text-sm font-bold text-slate-800 dark:text-slate-200">{{ [ruangan.gedung, ruangan.lantai].filter(Boolean).join(', ') || '-' }}</p>
                        </div>
                        <div>
                            <p class="text-xs font-bold text-slate-400 dark:text-slate-500 mb-1 tracking-wider uppercase">Jenis Ruangan</p>
                            <p class="text-sm font-bold text-slate-800 dark:text-slate-200">{{ ruangan.jenis || '-' }}</p>
                        </div>
                        <div>
                            <p class="text-xs font-bold text-slate-400 dark:text-slate-500 mb-1 tracking-wider uppercase">Program Keahlian</p>
                            <p class="text-sm font-bold text-slate-800 dark:text-slate-200">{{ ruangan.program_keahlian || '-' }}</p>
                        </div>
                        <div>
                            <p class="text-xs font-bold text-slate-400 dark:text-slate-500 mb-1 tracking-wider uppercase">Penanggung Jawab</p>
                            <p class="text-sm font-bold text-slate-800 dark:text-slate-200">{{ ruangan.penanggung_jawab || '-' }}</p>
                        </div>
                    </div>
                </div>

                <!-- Fasilitas -->
                <div class="bg-white dark:bg-[#111827] rounded-[20px] border border-slate-200 dark:border-[#1f293d] p-6 shadow-xs">
                    <div class="flex items-center gap-2.5 mb-4">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="#499a13" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" /></svg>
                        <h3 class="text-base font-extrabold text-slate-900 dark:text-white">Fasilitas</h3>
                    </div>
                    <div v-if="ruangan.fasilitas && ruangan.fasilitas.length > 0" class="flex flex-wrap gap-2">
                        <span v-for="f in ruangan.fasilitas" :key="f" class="text-xs font-bold px-3 py-1.5 rounded-full bg-[#f3fbee] dark:bg-[#499a13]/15 text-[#499a13] dark:text-[#a3e635]">{{ f }}</span>
                    </div>
                    <p v-else class="text-xs font-medium text-slate-400 dark:text-slate-500">Tidak ada fasilitas khusus.</p>
                </div>

                <!-- Action Links -->
                <div class="flex flex-col gap-3">
                    <Link :href="`/laporan/kir?ruangan=${ruangan.id}`" class="p-3.5 rounded-xl bg-[#499a13] text-sm font-bold text-white flex items-center justify-center gap-2 no-underline shadow-lg shadow-green-600/20 hover:brightness-105 active:scale-98 transition-all">
                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" /></svg> 
                        Cetak KIR Ruangan
                    </Link>
                    <Link href="/ruangan" class="block p-3 rounded-xl border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] hover:bg-slate-50 dark:hover:bg-[#1f293d] text-sm font-bold text-slate-600 dark:text-slate-300 no-underline text-center transition-colors">
                        Kembali ke Daftar
                    </Link>
                </div>
            </div>
        </div>

        <!-- Lightbox Pratinjau Foto Ruangan -->
        <ImageLightboxModal 
            :show="showImageModal" 
            :images="ruangan.foto" 
            :title="'Foto Ruangan: ' + ruangan.nama" 
            @close="showImageModal = false" 
        />
    </AuthenticatedLayout>
</template>
