<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head } from '@inertiajs/vue3';
import { ref } from 'vue';
import VueApexCharts from 'vue3-apexcharts';

const props = defineProps({
    user: Object,
    stats: { type: Object, default: () => ({}) },
    peminjamanTerbaru: { type: Array, default: () => [] },
    chartKondisi: { type: Array, default: () => [0,0,0,0] },
});

// Chart 1: Tren Peminjaman (Area) - Nanti diganti data real per bulan dari controller jika diperlukan, 
// sementara kita biarkan statik dulu untuk series agar UI presentable atau hilangkan dummy.
// Kita fokus stat real dulu.
const areaOptions = ref({
    chart: { type: 'area', height: 240, toolbar: { show: false }, sparkline: { enabled: false } },
    colors: ['#499a13', '#6366f1'],
    stroke: { curve: 'smooth', width: 2 },
    fill: { type: 'gradient', gradient: { shadeIntensity: 1, opacityFrom: 0.35, opacityTo: 0.05 } },
    xaxis: { categories: ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu'], labels: { style: { fontSize: '11px', colors: '#94a3b8' } } },
    yaxis: { labels: { style: { fontSize: '11px', colors: '#94a3b8' } } },
    legend: { position: 'top', horizontalAlign: 'right', fontSize: '12px' },
    grid: { borderColor: '#f1f5f9', strokeDashArray: 4 },
    dataLabels: { enabled: false },
    tooltip: { theme: 'light' },
});
const areaSeries = ref([
    { name: 'Aset Dipinjam', data: [12, 18, 14, 22, 19, 28, 24, 18] },
    { name: 'Dikembalikan', data: [8, 15, 12, 18, 16, 22, 20, 15] },
]);

// Chart 2: Status Aset (Donut) -> Menggunakan props.chartKondisi
const donutOptions = ref({
    chart: { type: 'donut', height: 240 },
    colors: ['#499a13', '#ef6905', '#ef4444', '#06b6d4'],
    labels: ['Baik', 'Pemeliharaan', 'Rusak', 'Dipinjam'],
    legend: { position: 'bottom', fontSize: '12px' },
    plotOptions: { pie: { donut: { size: '65%', labels: { show: true, total: { show: true, label: 'Total Aset', fontSize: '12px', color: '#64748b', formatter: () => props.stats?.totalAset || 0 } } } } },
    dataLabels: { enabled: false },
    tooltip: { theme: 'light' },
});
const donutSeries = ref(props.chartKondisi);

// Chart 3: Laporan Kerusakan per Bulan (Bar) - Statik dulu untuk grafik history
const barOptions = ref({
    chart: { type: 'bar', height: 220, toolbar: { show: false } },
    colors: ['#6366f1'],
    plotOptions: { bar: { borderRadius: 6, columnWidth: '50%' } },
    xaxis: { categories: ['Mar','Apr','Mei','Jun','Jul','Agu'], labels: { style: { fontSize: '11px', colors: '#94a3b8' } } },
    yaxis: { labels: { style: { fontSize: '11px', colors: '#94a3b8' } } },
    grid: { borderColor: '#f1f5f9', strokeDashArray: 4 },
    dataLabels: { enabled: false },
    tooltip: { theme: 'light' },
});
const barSeries = ref([{ name: 'Laporan Kerusakan', data: [3, 5, 2, 7, 4, 5] }]);
</script>

<template>
    <Head title="Dashboard Admin" />
    <AuthenticatedLayout page-title="Dashboard Administrator">
        <!-- Hero Banner -->
        <div style="background:linear-gradient(135deg,#499a13 0%,#6366f1 100%) !important;border-radius:16px;padding:28px 32px;margin-bottom:24px;display:flex;align-items:center;justify-content:space-between;overflow:hidden;position:relative;" class="hero-banner shadow-xs">
            <div style="position:absolute;right:-20px;top:-30px;width:200px;height:200px;border-radius:50%;background:rgba(255,255,255,0.07) !important;pointer-events:none;"></div>
            <div style="position:absolute;right:60px;bottom:-50px;width:150px;height:150px;border-radius:50%;background:rgba(255,255,255,0.05) !important;pointer-events:none;"></div>
            <div style="position:relative;z-index:1;">
                <p style="font-size:12px;color:rgba(255,255,255,0.75);font-weight:600;letter-spacing:1px;margin-bottom:6px;">SELAMAT DATANG</p>
                <h1 style="font-size:22px;font-weight:800;color:white;margin-bottom:6px;">Panel Administrator</h1>
                <p style="font-size:13px;color:rgba(255,255,255,0.8);max-width:380px;line-height:1.5;margin:0;">Kelola pengguna, hak akses, data master, pantau log aktivitas, dan seluruh siklus hidup aset dari sini.</p>
            </div>
            <div style="position:relative;z-index:1;" class="hidden sm:block">
                <svg xmlns="http://www.w3.org/2000/svg" width="72" height="72" fill="none" viewBox="0 0 24 24" stroke="rgba(255,255,255,0.4)" stroke-width="1"><path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
            </div>
        </div>

        <!-- Charts Section (Only for sarpras) -->
        <div v-if="user.role !== 'admin'" class="mb-4">
            <h2 class="text-base font-bold text-slate-800 dark:text-slate-100">Analitik &amp; Grafik</h2>
        </div>

        <!-- Row 1: Area Chart + Donut -->
        <div v-if="user.role !== 'admin'" class="grid grid-cols-1 lg:grid-cols-3 gap-5 mb-5">
            <!-- Area Chart: Tren Peminjaman -->
            <div class="lg:col-span-2 bg-white dark:bg-[#111827] rounded-2xl p-5 border border-slate-200/80 dark:border-[#1f293d] shadow-xs">
                <div class="flex justify-between items-center mb-2">
                    <div>
                        <h3 class="text-sm font-bold text-slate-800 dark:text-slate-100 mb-0.5">Tren Peminjaman</h3>
                        <p class="text-xs text-slate-400">Perbandingan aset dipinjam vs dikembalikan per bulan</p>
                    </div>
                </div>
                <VueApexCharts type="area" height="240" :options="areaOptions" :series="areaSeries" />
            </div>
            <!-- Donut Chart: Status Aset -->
            <div class="bg-white dark:bg-[#111827] rounded-2xl p-5 border border-slate-200/80 dark:border-[#1f293d] shadow-xs">
                <h3 class="text-sm font-bold text-slate-800 dark:text-slate-100 mb-0.5">Kondisi Aset</h3>
                <p class="text-xs text-slate-400 mb-2">Distribusi status seluruh aset</p>
                <VueApexCharts type="donut" height="240" :options="donutOptions" :series="donutSeries" />
            </div>
        </div>

        <!-- Row 2: Bar Chart -->
        <div v-if="user.role !== 'admin'" class="bg-white dark:bg-[#111827] rounded-2xl p-5 border border-slate-200/80 dark:border-[#1f293d] shadow-xs mb-6">
            <h3 class="text-sm font-bold text-slate-800 dark:text-slate-100 mb-0.5">Laporan Kerusakan per Bulan</h3>
            <p class="text-xs text-slate-400 mb-2">Jumlah laporan kerusakan yang masuk 6 bulan terakhir</p>
            <VueApexCharts type="bar" height="220" :options="barOptions" :series="barSeries" />
        </div>

        <div v-if="user.role !== 'admin'" class="mb-4">
            <h2 class="text-base font-bold text-slate-800 dark:text-slate-100">Statistik Manajemen Aset</h2>
        </div>
        <!-- Stats Cards Sarpras (Aset) -->
        <div v-if="user.role !== 'admin'" class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6 gap-3.5 mb-6">
            <div class="bg-white dark:bg-[#111827] rounded-2xl p-4 border border-slate-200/80 dark:border-[#1f293d] shadow-xs transition-colors">
                <div class="w-10 h-10 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-100/80 dark:border-emerald-800/40 text-[#499a13] dark:text-emerald-400 flex items-center justify-center mb-2.5">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                </div>
                <p class="text-2xl font-extrabold text-slate-800 dark:text-slate-100 leading-tight">{{ stats?.totalAset || 0 }}</p>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Total Aset</p>
                <p class="text-[11px] text-emerald-600 dark:text-emerald-400 mt-2 font-semibold">Terdaftar di sistem</p>
            </div>
            <div class="bg-white dark:bg-[#111827] rounded-2xl p-4 border border-slate-200/80 dark:border-[#1f293d] shadow-xs transition-colors">
                <div class="w-10 h-10 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-100/80 dark:border-emerald-800/40 text-emerald-600 dark:text-emerald-400 flex items-center justify-center mb-2.5">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/></svg>
                </div>
                <p class="text-2xl font-extrabold text-slate-800 dark:text-slate-100 leading-tight">{{ stats?.peminjamanAktif || 0 }}</p>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Peminjaman Aktif</p>
                <p class="text-[11px] text-amber-600 dark:text-amber-400 mt-2 font-semibold">Berlangsung saat ini</p>
            </div>
            <div class="bg-white dark:bg-[#111827] rounded-2xl p-4 border border-slate-200/80 dark:border-[#1f293d] shadow-xs transition-colors">
                <div class="w-10 h-10 rounded-xl bg-rose-50 dark:bg-rose-950/40 border border-rose-100/80 dark:border-rose-800/40 text-rose-600 dark:text-rose-400 flex items-center justify-center mb-2.5">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                </div>
                <p class="text-2xl font-extrabold text-slate-800 dark:text-slate-100 leading-tight">{{ stats?.asetRusak || 0 }}</p>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Aset Rusak</p>
                <p class="text-[11px] text-rose-600 dark:text-rose-400 mt-2 font-semibold">Perlu perbaikan</p>
            </div>
            <div class="bg-white dark:bg-[#111827] rounded-2xl p-4 border border-slate-200/80 dark:border-[#1f293d] shadow-xs transition-colors">
                <div class="w-10 h-10 rounded-xl bg-cyan-50 dark:bg-cyan-950/40 border border-cyan-100/80 dark:border-cyan-800/40 text-cyan-600 dark:text-cyan-400 flex items-center justify-center mb-2.5">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                </div>
                <p class="text-2xl font-extrabold text-slate-800 dark:text-slate-100 leading-tight">{{ stats?.ruanganTersedia || 0 }}</p>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Ruangan Tersedia</p>
                <p class="text-[11px] text-emerald-600 dark:text-emerald-400 mt-2 font-semibold">dari {{ stats?.totalRuangan || 0 }} ruangan</p>
            </div>
            <div class="bg-white dark:bg-[#111827] rounded-2xl p-4 border border-slate-200/80 dark:border-[#1f293d] shadow-xs transition-colors">
                <div class="w-10 h-10 rounded-xl bg-amber-50 dark:bg-amber-950/40 border border-amber-100/80 dark:border-amber-800/40 text-amber-600 dark:text-amber-400 flex items-center justify-center mb-2.5">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                </div>
                <p class="text-2xl font-extrabold text-slate-800 dark:text-slate-100 leading-tight">{{ stats?.pemeliharaan || 0 }}</p>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Pemeliharaan</p>
                <p class="text-[11px] text-amber-600 dark:text-amber-400 mt-2 font-semibold">Dalam Perbaikan</p>
            </div>
            <div class="bg-white dark:bg-[#111827] rounded-2xl p-4 border border-slate-200/80 dark:border-[#1f293d] shadow-xs transition-colors">
                <div class="w-10 h-10 rounded-xl bg-blue-50 dark:bg-blue-950/40 border border-blue-100/80 dark:border-blue-800/40 text-blue-600 dark:text-blue-400 flex items-center justify-center mb-2.5">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                </div>
                <p class="text-2xl font-extrabold text-slate-800 dark:text-slate-100 leading-tight">{{ stats?.laporanKerusakan || 0 }}</p>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Laporan Kerusakan</p>
                <p class="text-[11px] text-blue-600 dark:text-blue-400 mt-2 font-semibold">Belum ditangani</p>
            </div>
        </div>

        <div v-if="user.role === 'admin' || user.role === 'sarpras'" class="mb-4">
            <h2 class="text-base font-bold text-slate-800 dark:text-slate-100">Statistik Sistem &amp; Pengguna</h2>
        </div>
        <!-- Stats Cards Admin -->
        <div v-if="user.role === 'admin' || user.role === 'sarpras'" class="grid grid-cols-2 sm:grid-cols-2 md:grid-cols-4 gap-4 mb-6">
            <!-- Card 1 -->
            <div class="bg-white dark:bg-[#111827] rounded-2xl p-5 border border-slate-200/80 dark:border-[#1f293d] shadow-xs transition-colors">
                <div class="flex items-center justify-between mb-3">
                    <div class="w-11 h-11 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-100/80 dark:border-emerald-800/40 text-[#499a13] dark:text-emerald-400 flex items-center justify-center">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                    </div>
                    <span class="text-[11px] font-semibold text-[#499a13] dark:text-emerald-400 bg-emerald-50 dark:bg-emerald-950/50 border border-emerald-200/60 dark:border-emerald-800/40 px-2.5 py-0.5 rounded-full">Aktif</span>
                </div>
                <p class="text-2xl font-extrabold text-slate-800 dark:text-slate-100 mb-0.5">{{ stats?.totalUsers || 0 }}</p>
                <p class="text-xs text-slate-500 dark:text-slate-400 font-medium">Total Pengguna</p>
                <div class="mt-3 h-1 bg-slate-100 dark:bg-slate-800 rounded-full overflow-hidden">
                    <div class="h-full w-3/4 bg-[#499a13] dark:bg-emerald-500 rounded-full"></div>
                </div>
            </div>
            <!-- Card 2 -->
            <div class="bg-white dark:bg-[#111827] rounded-2xl p-5 border border-slate-200/80 dark:border-[#1f293d] shadow-xs transition-colors">
                <div class="flex items-center justify-between mb-3">
                    <div class="w-11 h-11 rounded-xl bg-blue-50 dark:bg-blue-950/40 border border-blue-100/80 dark:border-blue-800/40 text-blue-600 dark:text-blue-400 flex items-center justify-center">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                    </div>
                    <span class="text-[11px] font-semibold text-blue-600 dark:text-blue-400 bg-blue-50 dark:bg-blue-950/50 border border-blue-200/60 dark:border-blue-800/40 px-2.5 py-0.5 rounded-full">3 Role</span>
                </div>
                <p class="text-2xl font-extrabold text-slate-800 dark:text-slate-100 mb-0.5">3</p>
                <p class="text-xs text-slate-500 dark:text-slate-400 font-medium">Hak Akses Tersedia</p>
                <div class="mt-3 h-1 bg-slate-100 dark:bg-slate-800 rounded-full overflow-hidden">
                    <div class="h-full w-full bg-blue-600 dark:bg-blue-500 rounded-full"></div>
                </div>
            </div>
            <!-- Card 3 -->
            <div class="bg-white dark:bg-[#111827] rounded-2xl p-5 border border-slate-200/80 dark:border-[#1f293d] shadow-xs transition-colors">
                <div class="flex items-center justify-between mb-3">
                    <div class="w-11 h-11 rounded-xl bg-amber-50 dark:bg-amber-950/40 border border-amber-100/80 dark:border-amber-800/40 text-amber-600 dark:text-amber-400 flex items-center justify-center">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
                    </div>
                    <span class="text-[11px] font-semibold text-amber-600 dark:text-amber-400 bg-amber-50 dark:bg-amber-950/50 border border-amber-200/60 dark:border-amber-800/40 px-2.5 py-0.5 rounded-full">Hari ini</span>
                </div>
                <p class="text-2xl font-extrabold text-slate-800 dark:text-slate-100 mb-0.5">128</p>
                <p class="text-xs text-slate-500 dark:text-slate-400 font-medium">Log Aktivitas</p>
                <div class="mt-3 h-1 bg-slate-100 dark:bg-slate-800 rounded-full overflow-hidden">
                    <div class="h-full w-3/5 bg-amber-500 dark:bg-amber-400 rounded-full"></div>
                </div>
            </div>
            <!-- Card 4 -->
            <div class="bg-white dark:bg-[#111827] rounded-2xl p-5 border border-slate-200/80 dark:border-[#1f293d] shadow-xs transition-colors">
                <div class="flex items-center justify-between mb-3">
                    <div class="w-11 h-11 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-100/80 dark:border-emerald-800/40 text-[#499a13] dark:text-emerald-400 flex items-center justify-center">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M5.121 17.804A13.937 13.937 0 0112 16c2.5 0 4.847.655 6.879 1.804M15 10a3 3 0 11-6 0 3 3 0 016 0zm6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    </div>
                    <span class="text-[11px] font-semibold text-[#499a13] dark:text-emerald-400 bg-emerald-50 dark:bg-emerald-950/50 border border-emerald-200/60 dark:border-emerald-800/40 px-2.5 py-0.5 rounded-full">Online</span>
                </div>
                <p class="text-2xl font-extrabold text-slate-800 dark:text-slate-100 mb-0.5">5</p>
                <p class="text-xs text-slate-500 dark:text-slate-400 font-medium">Pengguna Aktif</p>
                <div class="mt-3 h-1 bg-slate-100 dark:bg-slate-800 rounded-full overflow-hidden">
                    <div class="h-full w-[30%] bg-emerald-500 dark:bg-emerald-400 rounded-full"></div>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Recent Activity Table -->
            <div v-if="user.role !== 'admin'" class="lg:col-span-2 bg-white dark:bg-[#111827] rounded-2xl p-5 border border-slate-200/80 dark:border-[#1f293d] shadow-xs">
                <h3 class="text-sm font-bold text-slate-800 dark:text-slate-100 mb-4">Peminjaman Terbaru</h3>
                <div class="overflow-x-auto">
                    <table class="w-full text-xs">
                        <thead>
                            <tr class="border-b border-slate-100 dark:border-[#1f293d]">
                                <th class="text-left py-2.5 px-3 text-slate-400 font-semibold text-[11px] uppercase tracking-wider">PEMINJAM</th>
                                <th class="text-left py-2.5 px-3 text-slate-400 font-semibold text-[11px] uppercase tracking-wider">ASET</th>
                                <th class="text-left py-2.5 px-3 text-slate-400 font-semibold text-[11px] uppercase tracking-wider">TANGGAL</th>
                                <th class="text-left py-2.5 px-3 text-slate-400 font-semibold text-[11px] uppercase tracking-wider">STATUS</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-[#1f293d]">
                            <tr v-for="item in peminjamanTerbaru" :key="item.id" class="hover:bg-slate-50/50 dark:hover:bg-[#162032] transition-colors">
                                <td class="py-2.5 px-3 text-slate-800 dark:text-slate-200 font-medium">{{ item.peminjam?.name || item.user?.name || item.nama_peminjam || '-' }}</td>
                                <td class="py-2.5 px-3 text-slate-600 dark:text-slate-400">{{ item.item_nama || item.ruangan?.nama_ruangan || item.aset?.nama_aset || item.aset?.nama || '-' }}</td>
                                <td class="py-2.5 px-3 text-slate-600 dark:text-slate-400">{{ item.tanggal_pinjam || '-' }}</td>
                                <td class="py-2.5 px-3">
                                    <span :class="[
                                        'text-[11px] font-semibold px-2.5 py-0.5 rounded-full inline-block',
                                        item.status === 'Dikembalikan' || item.status_raw === 'dikembalikan'
                                            ? 'bg-emerald-50 dark:bg-emerald-950/50 text-emerald-600 dark:text-emerald-400 border border-emerald-200/60 dark:border-emerald-800/40'
                                            : item.status === 'Menunggu Persetujuan' || item.status === 'Menunggu' || item.status_raw === 'menunggu'
                                            ? 'bg-amber-50 dark:bg-amber-950/50 text-amber-600 dark:text-amber-400 border border-amber-200/60 dark:border-amber-800/40'
                                            : item.status === 'Terlambat' || item.status_raw === 'terlambat'
                                            ? 'bg-rose-50 dark:bg-rose-950/50 text-rose-600 dark:text-rose-400 border border-rose-200/60 dark:border-rose-800/40'
                                            : 'bg-blue-50 dark:bg-blue-950/50 text-blue-600 dark:text-blue-400 border border-blue-200/60 dark:border-blue-800/40'
                                    ]">
                                        {{ item.status }}
                                    </span>
                                </td>
                            </tr>
                            <tr v-if="peminjamanTerbaru.length === 0">
                                <td colspan="4" class="text-center py-6 text-slate-400 text-xs">Belum ada peminjaman</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Quick Actions -->
            <div :class="[user.role === 'admin' ? 'lg:col-span-3' : 'lg:col-span-1', 'bg-white dark:bg-[#111827] rounded-2xl p-5 border border-slate-200/80 dark:border-[#1f293d] shadow-xs self-start']">
                <h3 class="text-sm font-bold text-slate-800 dark:text-slate-100 mb-1">Aksi Cepat</h3>
                <p class="text-xs text-slate-500 dark:text-slate-400 mb-4">Kelola sistem dengan cepat</p>
                <div :class="[user.role === 'admin' ? 'grid grid-cols-1 sm:grid-cols-3 gap-3' : 'flex flex-col gap-2.5']">
                    <a v-if="user.role === 'admin'" href="/user/create" class="flex items-center gap-2.5 px-4 py-3 rounded-xl border border-slate-200 dark:border-[#1f293d] bg-slate-50/50 dark:bg-[#162032] text-xs font-semibold text-slate-700 dark:text-slate-300 hover:border-[#499a13] dark:hover:border-[#499a13] hover:text-[#499a13] dark:hover:text-[#499a13] transition-all">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 text-emerald-600 dark:text-emerald-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                        Tambah User
                    </a>
                    <a v-if="user.role === 'admin'" href="/tipe-user" class="flex items-center gap-2.5 px-4 py-3 rounded-xl border border-slate-200 dark:border-[#1f293d] bg-slate-50/50 dark:bg-[#162032] text-xs font-semibold text-slate-700 dark:text-slate-300 hover:border-blue-500 dark:hover:border-blue-500 hover:text-blue-600 dark:hover:text-blue-400 transition-all">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 text-blue-600 dark:text-blue-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                        Atur Hak Akses
                    </a>
                    <a v-if="user.role === 'admin'" href="/backup-restore" class="flex items-center gap-2.5 px-4 py-3 rounded-xl border border-slate-200 dark:border-[#1f293d] bg-slate-50/50 dark:bg-[#162032] text-xs font-semibold text-slate-700 dark:text-slate-300 hover:border-emerald-500 dark:hover:border-emerald-500 hover:text-emerald-600 dark:hover:text-emerald-400 transition-all">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 text-emerald-600 dark:text-emerald-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 7v10c0 2.21 3.582 4 8 4s8-1.79 8-4V7M4 7c0 2.21 3.582 4 8 4s8-1.79 8-4M4 7c0-2.21 3.582-4 8-4s8 1.79 8 4m0 5c0 2.21-3.582 4-8 4s-8-1.79-8-4"/></svg>
                        Backup &amp; Restore Database
                    </a>
                    <a v-if="user.role !== 'admin'" href="/inventaris/create?jenis=modal" class="flex items-center gap-2.5 px-4 py-3 rounded-xl border border-slate-200 dark:border-[#1f293d] bg-slate-50/50 dark:bg-[#162032] text-xs font-semibold text-slate-700 dark:text-slate-300 hover:border-emerald-500 dark:hover:border-emerald-500 hover:text-emerald-600 dark:hover:text-emerald-400 transition-all">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 text-emerald-600 dark:text-emerald-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                        Tambah Aset
                    </a>
                </div>
            </div>
        </div>


    </AuthenticatedLayout>
</template>

