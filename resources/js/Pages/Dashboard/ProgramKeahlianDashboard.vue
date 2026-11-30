<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';

const props = defineProps({
    user: Object,
    stats: { type: Object, default: () => ({}) },
    riwayatPengadaan: { type: Array, default: () => [] },
    laporanKerusakanTerbaru: { type: Array, default: () => [] }
});
</script>

<template>
    <Head title="Dashboard Program Keahlian" />
    <AuthenticatedLayout page-title="Dashboard Program Keahlian">
        <!-- Hero Banner -->
        <div style="background:linear-gradient(135deg,#0284c7 0%,#0d9488 100%) !important;border-radius:16px;padding:28px 32px;margin-bottom:24px;display:flex;align-items:center;justify-content:space-between;overflow:hidden;position:relative;" class="hero-banner shadow-xs">
            <div style="position:absolute;right:-20px;top:-30px;width:200px;height:200px;border-radius:50%;background:rgba(255,255,255,0.07) !important;pointer-events:none;"></div>
            <div style="position:absolute;right:60px;bottom:-50px;width:150px;height:150px;border-radius:50%;background:rgba(255,255,255,0.05) !important;pointer-events:none;"></div>
            <div style="position:relative;z-index:1;">
                <p style="font-size:12px;color:rgba(255,255,255,0.75);font-weight:600;letter-spacing:1px;margin-bottom:6px;">SELAMAT DATANG</p>
                <h1 style="font-size:22px;font-weight:800;color:white;margin-bottom:6px;">Dashboard Kepala Program Keahlian / PJ</h1>
                <p style="font-size:13px;color:rgba(255,255,255,0.8);max-width:520px;line-height:1.5;margin:0;">Pantau inventaris, susun usulan RKA, serta pantau laporan kerusakan aset di area tanggung jawab Anda.</p>
            </div>
            <div style="position:relative;z-index:1;" class="hidden sm:block">
                <svg xmlns="http://www.w3.org/2000/svg" width="72" height="72" fill="none" viewBox="0 0 24 24" stroke="rgba(255,255,255,0.4)" stroke-width="1"><path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
            </div>
        </div>

        <!-- Section Title -->
        <div class="flex items-center justify-between mb-3.5 sm:mb-4">
            <h2 class="text-sm sm:text-base font-bold text-slate-800 dark:text-slate-100 flex items-center gap-2">
                <span>Statistik Manajemen Aset &amp; RKA</span>
            </h2>
        </div>
        
        <!-- Stats Cards (Touch-friendly & Dark-mode ready) -->
        <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 gap-3 sm:gap-4 mb-5 sm:mb-6">
            <!-- Total Aset -->
            <div class="bg-white dark:bg-[#111827] rounded-xl sm:rounded-2xl p-3.5 sm:p-4 border border-slate-200/80 dark:border-[#1f293d] shadow-xs active:scale-[0.98] transition-all duration-150 flex flex-col justify-between">
                <div>
                    <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl bg-sky-50 dark:bg-sky-950/50 text-sky-600 dark:text-sky-400 flex items-center justify-center mb-2.5">
                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                    </div>
                    <p class="text-xl sm:text-2xl font-extrabold text-slate-800 dark:text-slate-100 leading-none mb-1">{{ stats?.totalAset || 0 }}</p>
                    <p class="text-xs text-slate-500 dark:text-slate-400 font-medium">Total Aset</p>
                </div>
                <p class="text-[10px] sm:text-[11px] text-sky-600 dark:text-sky-400 font-bold mt-2.5 truncate">Berada di area Anda</p>
            </div>
            
            <!-- Aset Rusak -->
            <div class="bg-white dark:bg-[#111827] rounded-xl sm:rounded-2xl p-3.5 sm:p-4 border border-slate-200/80 dark:border-[#1f293d] shadow-xs active:scale-[0.98] transition-all duration-150 flex flex-col justify-between">
                <div>
                    <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl bg-rose-50 dark:bg-rose-950/50 text-rose-600 dark:text-rose-400 flex items-center justify-center mb-2.5">
                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                    </div>
                    <p class="text-xl sm:text-2xl font-extrabold text-slate-800 dark:text-slate-100 leading-none mb-1">{{ stats?.asetRusak || 0 }}</p>
                    <p class="text-xs text-slate-500 dark:text-slate-400 font-medium">Aset Rusak</p>
                </div>
                <p class="text-[10px] sm:text-[11px] text-rose-600 dark:text-rose-400 font-bold mt-2.5 truncate">Perlu perhatian</p>
            </div>

            <!-- RKA Menunggu -->
            <div class="bg-white dark:bg-[#111827] rounded-xl sm:rounded-2xl p-3.5 sm:p-4 border border-slate-200/80 dark:border-[#1f293d] shadow-xs active:scale-[0.98] transition-all duration-150 flex flex-col justify-between">
                <div>
                    <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl bg-amber-50 dark:bg-amber-950/50 text-amber-600 dark:text-amber-400 flex items-center justify-center mb-2.5">
                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    </div>
                    <p class="text-xl sm:text-2xl font-extrabold text-slate-800 dark:text-slate-100 leading-none mb-1">{{ stats?.rkaMenunggu || 0 }}</p>
                    <p class="text-xs text-slate-500 dark:text-slate-400 font-medium">RKA Menunggu</p>
                </div>
                <p class="text-[10px] sm:text-[11px] text-amber-600 dark:text-amber-400 font-bold mt-2.5 truncate">Proses review</p>
            </div>

            <!-- RKA Selesai -->
            <div class="bg-white dark:bg-[#111827] rounded-xl sm:rounded-2xl p-3.5 sm:p-4 border border-slate-200/80 dark:border-[#1f293d] shadow-xs active:scale-[0.98] transition-all duration-150 flex flex-col justify-between">
                <div>
                    <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl bg-emerald-50 dark:bg-emerald-950/50 text-[#499a13] dark:text-emerald-400 flex items-center justify-center mb-2.5">
                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    </div>
                    <p class="text-xl sm:text-2xl font-extrabold text-slate-800 dark:text-slate-100 leading-none mb-1">{{ stats?.rkaSelesai || 0 }}</p>
                    <p class="text-xs text-slate-500 dark:text-slate-400 font-medium">RKA Selesai</p>
                </div>
                <p class="text-[10px] sm:text-[11px] text-[#499a13] dark:text-emerald-400 font-bold mt-2.5 truncate">Selesai direview</p>
            </div>

            <!-- Menunggu Perbaikan (Full width on 2-col mobile if odd, or 2nd col) -->
            <div class="col-span-2 sm:col-span-1 bg-white dark:bg-[#111827] rounded-xl sm:rounded-2xl p-3.5 sm:p-4 border border-slate-200/80 dark:border-[#1f293d] shadow-xs active:scale-[0.98] transition-all duration-150 flex flex-col justify-between">
                <div>
                    <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl bg-orange-50 dark:bg-orange-950/50 text-orange-600 dark:text-orange-400 flex items-center justify-center mb-2.5">
                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                    </div>
                    <p class="text-xl sm:text-2xl font-extrabold text-slate-800 dark:text-slate-100 leading-none mb-1">{{ stats?.menungguPerbaikan || 0 }}</p>
                    <p class="text-xs text-slate-500 dark:text-slate-400 font-medium">Menunggu Perbaikan</p>
                </div>
                <p class="text-[10px] sm:text-[11px] text-orange-600 dark:text-orange-400 font-bold mt-2.5 truncate">Dijadwalkan</p>
            </div>
        </div>

        <!-- 2 Column Section: RKA & Laporan Kerusakan -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 sm:gap-6">
            <!-- Riwayat RKA -->
            <div class="bg-white dark:bg-[#111827] rounded-xl sm:rounded-2xl p-4 sm:p-5 border border-slate-200/80 dark:border-[#1f293d] shadow-xs">
                <div class="flex items-center justify-between mb-3.5">
                    <h3 class="text-sm sm:text-base font-bold text-slate-800 dark:text-slate-100">Histori Pengajuan RKA</h3>
                    <Link href="/rka/histori" class="text-xs font-bold text-sky-600 dark:text-sky-400 hover:underline active:opacity-75">
                        Lihat Semua &rarr;
                    </Link>
                </div>
                <div class="py-6 px-4 text-center rounded-xl bg-slate-50 dark:bg-slate-900/50 border border-dashed border-slate-200 dark:border-slate-800 text-slate-400 dark:text-slate-500 text-xs">
                    Kunjungi menu Histori Pengajuan RKA untuk melihat riwayat lengkap usulan sarpras.
                </div>
            </div>

            <!-- Laporan Kerusakan Terbaru -->
            <div class="bg-white dark:bg-[#111827] rounded-xl sm:rounded-2xl p-4 sm:p-5 border border-slate-200/80 dark:border-[#1f293d] shadow-xs">
                <div class="flex items-center justify-between mb-3.5">
                    <h3 class="text-sm sm:text-base font-bold text-slate-800 dark:text-slate-100">Laporan Kerusakan Terbaru</h3>
                    <Link href="/laporan-kerusakan" class="text-xs font-bold text-rose-600 dark:text-rose-400 hover:underline active:opacity-75">
                        Lihat Semua &rarr;
                    </Link>
                </div>

                <div v-if="laporanKerusakanTerbaru.length === 0" class="py-6 px-4 text-center rounded-xl bg-slate-50 dark:bg-slate-900/50 border border-dashed border-slate-200 dark:border-slate-800 text-slate-400 dark:text-slate-500 text-xs">
                    Tidak ada laporan kerusakan aset di area Anda saat ini.
                </div>

                <div v-else class="space-y-2">
                    <div 
                        v-for="lapor in laporanKerusakanTerbaru" :key="lapor.id" 
                        class="flex items-start justify-between p-3 rounded-xl bg-slate-50 dark:bg-[#162032] border border-slate-100 dark:border-[#1f293d] active:scale-[0.99] transition-all gap-2.5"
                    >
                        <div class="flex items-start gap-2.5 min-w-0 flex-1">
                            <div class="w-8 h-8 rounded-lg bg-rose-50 dark:bg-rose-950/60 text-rose-600 dark:text-rose-400 flex items-center justify-center shrink-0 mt-0.5">
                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                            </div>
                            <div class="min-w-0 flex-1">
                                <p class="text-xs sm:text-[13px] font-bold text-slate-800 dark:text-slate-100 truncate leading-snug">
                                    {{ lapor.aset?.nama_aset || lapor.kode_laporan }}
                                </p>
                                <p class="text-[11px] text-slate-500 dark:text-slate-400 line-clamp-1 mt-0.5">
                                    {{ lapor.deskripsi_kerusakan }}
                                </p>
                                <p class="text-[10px] text-slate-400 dark:text-slate-500 mt-1">
                                    {{ new Date(lapor.created_at).toLocaleDateString('id-ID') }}
                                </p>
                            </div>
                        </div>

                        <span 
                            class="text-[10px] font-bold px-2 py-0.5 rounded-full whitespace-nowrap shrink-0"
                            :class="{
                                'bg-emerald-50 dark:bg-emerald-950/60 text-[#15803d] dark:text-emerald-400 border border-emerald-200 dark:border-emerald-800/60': ['Disetujui', 'Selesai'].includes(lapor.status),
                                'bg-rose-50 dark:bg-rose-950/60 text-rose-600 dark:text-rose-400 border border-rose-200 dark:border-rose-800/60': lapor.status === 'Ditolak',
                                'bg-blue-50 dark:bg-blue-950/60 text-blue-600 dark:text-blue-400 border border-blue-200 dark:border-blue-800/60': ['Sedang Diproses','Diproses'].includes(lapor.status),
                                'bg-amber-50 dark:bg-amber-950/60 text-amber-700 dark:text-amber-400 border border-amber-200 dark:border-amber-800/60': !['Disetujui', 'Selesai', 'Ditolak', 'Sedang Diproses', 'Diproses'].includes(lapor.status)
                            }"
                        >
                            {{ lapor.status }}
                        </span>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Aksi Cepat / Shortcut Buttons -->
        <div class="mt-4 sm:mt-6 bg-white dark:bg-[#111827] rounded-xl sm:rounded-2xl p-4 sm:p-5 border border-slate-200/80 dark:border-[#1f293d] shadow-xs">
            <h3 class="text-sm sm:text-base font-bold text-slate-800 dark:text-slate-100 mb-1">Aksi Cepat</h3>
            <p class="text-xs text-slate-500 dark:text-slate-400 mb-3.5">Pintasan navigasi sarana &amp; prasarana program keahlian</p>
            
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                <Link 
                    href="/program-keahlian/inventaris/modal" 
                    class="flex items-center gap-2.5 px-3.5 py-2.5 rounded-xl border border-slate-200 dark:border-[#1f293d] bg-slate-50/70 dark:bg-[#162032] hover:bg-sky-50 dark:hover:bg-sky-950/40 hover:border-sky-300 dark:hover:border-sky-800/60 text-slate-700 dark:text-slate-200 text-xs sm:text-[13px] font-semibold active:scale-95 transition-all"
                >
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" class="text-sky-600 shrink-0"><path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                    <span>Lihat Inventaris Modal</span>
                </Link>

                <Link 
                    href="/rka/pengajuan" 
                    class="flex items-center gap-2.5 px-3.5 py-2.5 rounded-xl border border-slate-200 dark:border-[#1f293d] bg-slate-50/70 dark:bg-[#162032] hover:bg-emerald-50 dark:hover:bg-emerald-950/40 hover:border-emerald-300 dark:hover:border-emerald-800/60 text-slate-700 dark:text-slate-200 text-xs sm:text-[13px] font-semibold active:scale-95 transition-all"
                >
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" class="text-[#499a13] shrink-0"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                    <span>Ajukan Usulan RKA</span>
                </Link>

                <Link 
                    href="/program-keahlian/lapor-kerusakan" 
                    class="flex items-center gap-2.5 px-3.5 py-2.5 rounded-xl border border-slate-200 dark:border-[#1f293d] bg-slate-50/70 dark:bg-[#162032] hover:bg-rose-50 dark:hover:bg-rose-950/40 hover:border-rose-300 dark:hover:border-rose-800/60 text-slate-700 dark:text-slate-200 text-xs sm:text-[13px] font-semibold active:scale-95 transition-all"
                >
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" class="text-rose-600 shrink-0"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                    <span>Laporkan Kerusakan</span>
                </Link>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
