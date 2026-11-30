<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';

const props = defineProps({
    user: Object,
    stats: { type: Object, default: () => ({}) },
    riwayatPeminjaman: { type: Array, default: () => [] }
});
</script>

<template>
    <Head title="Dashboard Guru" />
    <AuthenticatedLayout page-title="Dashboard Guru">
        <!-- Hero Banner -->
        <div style="background:linear-gradient(135deg,#2563eb 0%,#6366f1 100%) !important;border-radius:16px;padding:28px 32px;margin-bottom:24px;display:flex;align-items:center;justify-content:space-between;overflow:hidden;position:relative;" class="hero-banner shadow-xs">
            <div style="position:absolute;right:-20px;top:-30px;width:200px;height:200px;border-radius:50%;background:rgba(255,255,255,0.07) !important;pointer-events:none;"></div>
            <div style="position:absolute;right:60px;bottom:-50px;width:150px;height:150px;border-radius:50%;background:rgba(255,255,255,0.05) !important;pointer-events:none;"></div>
            <div style="position:relative;z-index:1;">
                <p style="font-size:12px;color:rgba(255,255,255,0.75);font-weight:600;letter-spacing:1px;margin-bottom:6px;">SELAMAT DATANG</p>
                <h1 style="font-size:22px;font-weight:800;color:white;margin-bottom:6px;">Selamat Datang, Bapak/Ibu Guru</h1>
                <p style="font-size:13px;color:rgba(255,255,255,0.8);max-width:520px;line-height:1.5;margin:0;">Ajukan peminjaman barang atau ruangan, pantau status persetujuan, serta laporkan kerusakan aset dengan mudah.</p>
            </div>
            <div style="position:relative;z-index:1;" class="hidden sm:block">
                <svg xmlns="http://www.w3.org/2000/svg" width="72" height="72" fill="none" viewBox="0 0 24 24" stroke="rgba(255,255,255,0.4)" stroke-width="1"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
            </div>
        </div>

        <!-- Stats (Touch-friendly & Dark-mode ready) -->
        <div class="grid grid-cols-2 md:grid-cols-4 gap-3 sm:gap-4 mb-5 sm:mb-6">
            <!-- Peminjaman Aktif -->
            <div class="bg-white dark:bg-[#111827] rounded-xl sm:rounded-2xl p-3.5 sm:p-4 border border-slate-200/80 dark:border-[#1f293d] shadow-xs active:scale-[0.98] transition-all duration-150 flex flex-col justify-between">
                <div>
                    <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl bg-blue-50 dark:bg-blue-950/50 text-blue-600 dark:text-blue-400 flex items-center justify-center mb-2.5">
                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/></svg>
                    </div>
                    <p class="text-xl sm:text-2xl font-extrabold text-slate-800 dark:text-slate-100 leading-none mb-1">{{ stats?.peminjamanAktif || 0 }}</p>
                    <p class="text-xs text-slate-500 dark:text-slate-400 font-medium">Peminjaman Aktif</p>
                </div>
                <div class="mt-3 h-1.5 bg-slate-100 dark:bg-slate-800 rounded-full overflow-hidden">
                    <div class="h-full bg-blue-600 rounded-full" style="width: 45%;"></div>
                </div>
            </div>

            <!-- Menunggu Persetujuan -->
            <div class="bg-white dark:bg-[#111827] rounded-xl sm:rounded-2xl p-3.5 sm:p-4 border border-slate-200/80 dark:border-[#1f293d] shadow-xs active:scale-[0.98] transition-all duration-150 flex flex-col justify-between">
                <div>
                    <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl bg-orange-50 dark:bg-orange-950/50 text-orange-600 dark:text-orange-400 flex items-center justify-center mb-2.5">
                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    </div>
                    <p class="text-xl sm:text-2xl font-extrabold text-slate-800 dark:text-slate-100 leading-none mb-1">{{ stats?.menungguPersetujuan || 0 }}</p>
                    <p class="text-xs text-slate-500 dark:text-slate-400 font-medium">Menunggu Persetujuan</p>
                </div>
                <div class="mt-3 h-1.5 bg-slate-100 dark:bg-slate-800 rounded-full overflow-hidden">
                    <div class="h-full bg-orange-500 rounded-full" style="width: 25%;"></div>
                </div>
            </div>

            <!-- Selesai / Dikembalikan -->
            <div class="bg-white dark:bg-[#111827] rounded-xl sm:rounded-2xl p-3.5 sm:p-4 border border-slate-200/80 dark:border-[#1f293d] shadow-xs active:scale-[0.98] transition-all duration-150 flex flex-col justify-between">
                <div>
                    <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl bg-emerald-50 dark:bg-emerald-950/50 text-[#499a13] dark:text-emerald-400 flex items-center justify-center mb-2.5">
                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    </div>
                    <p class="text-xl sm:text-2xl font-extrabold text-slate-800 dark:text-slate-100 leading-none mb-1">{{ stats?.selesai || 0 }}</p>
                    <p class="text-xs text-slate-500 dark:text-slate-400 font-medium">Selesai / Kembali</p>
                </div>
                <div class="mt-3 h-1.5 bg-slate-100 dark:bg-slate-800 rounded-full overflow-hidden">
                    <div class="h-full bg-[#499a13] rounded-full" style="width: 75%;"></div>
                </div>
            </div>

            <!-- Laporan Kerusakan -->
            <div class="bg-white dark:bg-[#111827] rounded-xl sm:rounded-2xl p-3.5 sm:p-4 border border-slate-200/80 dark:border-[#1f293d] shadow-xs active:scale-[0.98] transition-all duration-150 flex flex-col justify-between">
                <div>
                    <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl bg-rose-50 dark:bg-rose-950/50 text-rose-600 dark:text-rose-400 flex items-center justify-center mb-2.5">
                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                    </div>
                    <p class="text-xl sm:text-2xl font-extrabold text-slate-800 dark:text-slate-100 leading-none mb-1">{{ stats?.laporanKerusakan || 0 }}</p>
                    <p class="text-xs text-slate-500 dark:text-slate-400 font-medium">Lapor Kerusakan</p>
                </div>
                <div class="mt-3 h-1.5 bg-slate-100 dark:bg-slate-800 rounded-full overflow-hidden">
                    <div class="h-full bg-rose-500 rounded-full" style="width: 10%;"></div>
                </div>
            </div>
        </div>

        <!-- Shortcut Action Cards (Touch-friendly & Clean) -->
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 sm:gap-4 mb-5 sm:mb-6">
            <!-- Peminjaman -->
            <Link 
                href="/guru/peminjaman" 
                class="bg-white dark:bg-[#111827] rounded-xl sm:rounded-2xl p-4 border border-slate-200/80 dark:border-[#1f293d] shadow-xs hover:shadow-md hover:border-blue-300 dark:hover:border-blue-800 active:scale-[0.98] transition-all flex items-center gap-3.5 no-underline group"
            >
                <div class="w-11 h-11 sm:w-12 sm:h-12 rounded-xl bg-blue-50 dark:bg-blue-950/60 text-blue-600 dark:text-blue-400 flex items-center justify-center shrink-0 group-hover:scale-105 transition-transform">
                    <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/></svg>
                </div>
                <div class="min-w-0 flex-1">
                    <p class="text-sm sm:text-base font-bold text-slate-800 dark:text-slate-100 mb-0.5 truncate">Peminjaman</p>
                    <p class="text-xs text-slate-500 dark:text-slate-400 truncate">Pinjam aset atau ruangan</p>
                </div>
            </Link>

            <!-- Riwayat -->
            <Link 
                href="/guru/riwayat-peminjaman" 
                class="bg-white dark:bg-[#111827] rounded-xl sm:rounded-2xl p-4 border border-slate-200/80 dark:border-[#1f293d] shadow-xs hover:shadow-md hover:border-emerald-300 dark:hover:border-emerald-800 active:scale-[0.98] transition-all flex items-center gap-3.5 no-underline group"
            >
                <div class="w-11 h-11 sm:w-12 sm:h-12 rounded-xl bg-emerald-50 dark:bg-emerald-950/60 text-[#499a13] dark:text-emerald-400 flex items-center justify-center shrink-0 group-hover:scale-105 transition-transform">
                    <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </div>
                <div class="min-w-0 flex-1">
                    <p class="text-sm sm:text-base font-bold text-slate-800 dark:text-slate-100 mb-0.5 truncate">Riwayat Peminjaman</p>
                    <p class="text-xs text-slate-500 dark:text-slate-400 truncate">Pantau status permohonan</p>
                </div>
            </Link>

            <!-- Lapor Kerusakan -->
            <Link 
                href="/guru/lapor-kerusakan" 
                class="bg-white dark:bg-[#111827] rounded-xl sm:rounded-2xl p-4 border border-rose-200/80 dark:border-rose-900/40 shadow-xs hover:shadow-md hover:border-rose-400 active:scale-[0.98] transition-all flex items-center gap-3.5 no-underline group"
            >
                <div class="w-11 h-11 sm:w-12 sm:h-12 rounded-xl bg-rose-50 dark:bg-rose-950/60 text-rose-600 dark:text-rose-400 flex items-center justify-center shrink-0 group-hover:scale-105 transition-transform">
                    <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                </div>
                <div class="min-w-0 flex-1">
                    <p class="text-sm sm:text-base font-bold text-rose-600 dark:text-rose-400 mb-0.5 truncate">Lapor Kerusakan</p>
                    <p class="text-xs text-slate-500 dark:text-slate-400 truncate">Laporkan kendala fasilitas</p>
                </div>
            </Link>
        </div>

        <!-- Riwayat Peminjaman Saya -->
        <div class="bg-white dark:bg-[#111827] rounded-xl sm:rounded-2xl p-4 sm:p-5 border border-slate-200/80 dark:border-[#1f293d] shadow-xs">
            <div class="flex items-center justify-between mb-3.5">
                <h3 class="text-sm sm:text-base font-bold text-slate-800 dark:text-slate-100">Riwayat Peminjaman Saya</h3>
                <Link href="/guru/riwayat-peminjaman" class="text-xs font-bold text-blue-600 dark:text-blue-400 hover:underline active:opacity-75">
                    Lihat Semua &rarr;
                </Link>
            </div>

            <div v-if="riwayatPeminjaman.length === 0" class="py-6 px-4 text-center rounded-xl bg-slate-50 dark:bg-slate-900/50 border border-dashed border-slate-200 dark:border-slate-800 text-slate-400 dark:text-slate-500 text-xs">
                Belum ada riwayat peminjaman aset atau ruangan.
            </div>

            <div v-else class="space-y-2">
                <div 
                    v-for="item in riwayatPeminjaman" :key="item.id"
                    class="flex items-center justify-between p-3 rounded-xl bg-slate-50 dark:bg-[#162032] border border-slate-100 dark:border-[#1f293d] active:scale-[0.99] transition-all gap-2.5"
                >
                    <div class="flex items-center gap-2.5 min-w-0 flex-1">
                        <div class="w-8 h-8 rounded-lg bg-blue-50 dark:bg-blue-950/60 text-blue-600 dark:text-blue-400 flex items-center justify-center shrink-0">
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/></svg>
                        </div>
                        <div class="min-w-0 flex-1">
                            <p class="text-xs sm:text-[13px] font-bold text-slate-800 dark:text-slate-100 truncate">
                                {{ item.aset?.nama_aset || item.aset?.nama || item.ruangan?.nama_ruangan || 'Aset / Ruangan' }}
                            </p>
                            <p class="text-[10px] sm:text-[11px] text-slate-400 dark:text-slate-500 mt-0.5">
                                {{ item.tanggal_pinjam || '-' }}
                            </p>
                        </div>
                    </div>

                    <span 
                        class="text-[10px] font-bold px-2 py-0.5 rounded-full whitespace-nowrap shrink-0"
                        :class="{
                            'bg-emerald-50 dark:bg-emerald-950/60 text-[#15803d] dark:text-emerald-400 border border-emerald-200 dark:border-emerald-800/60': item.status === 'Dikembalikan',
                            'bg-orange-50 dark:bg-orange-950/60 text-orange-600 dark:text-orange-400 border border-orange-200 dark:border-orange-800/60': item.status === 'Menunggu Persetujuan',
                            'bg-blue-50 dark:bg-blue-950/60 text-blue-600 dark:text-blue-400 border border-blue-200 dark:border-blue-800/60': !['Dikembalikan', 'Menunggu Persetujuan'].includes(item.status)
                        }"
                    >
                        {{ item.status }}
                    </span>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
