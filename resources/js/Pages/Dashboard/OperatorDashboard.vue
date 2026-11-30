<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { ref } from 'vue';
import VueApexCharts from 'vue3-apexcharts';

const props = defineProps({
    user: Object,
    stats: { type: Object, default: () => ({}) },
    peminjamanTerbaru: { type: Array, default: () => [] },
    chartKondisi: { type: Array, default: () => [0, 0, 0, 0] },
});

function formatDate(val) {
    if (!val) return '-';
    try {
        const dt = new Date(val);
        if (isNaN(dt.getTime())) return val;
        return dt.toLocaleDateString('id-ID', { day: '2-digit', month: '2-digit', year: 'numeric' });
    } catch {
        return val;
    }
}

// Chart 1: Tren Peminjaman (Area)
const areaOptions = ref({
    chart: { type: 'area', height: 240, toolbar: { show: false }, sparkline: { enabled: false } },
    colors: ['#499a13', '#6366f1'],
    stroke: { curve: 'smooth', width: 2 },
    fill: { type: 'gradient', gradient: { shadeIntensity: 1, opacityFrom: 0.35, opacityTo: 0.05 } },
    xaxis: { categories: ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu'], labels: { style: { fontSize: '11px', colors: '#94a3b8' } } },
    yaxis: { labels: { style: { fontSize: '11px', colors: '#94a3b8' } } },
    legend: { position: 'top', horizontalAlign: 'right', fontSize: '12px' },
    grid: { borderColor: '#1f293d', strokeDashArray: 4 },
    dataLabels: { enabled: false },
    tooltip: { theme: 'light' },
});
const areaSeries = ref([
    { name: 'Aset Dipinjam', data: [12, 18, 14, 22, 19, 28, 24, 18] },
    { name: 'Dikembalikan', data: [8, 15, 12, 18, 16, 22, 20, 15] },
]);

// Chart 2: Status Aset (Donut)
const donutOptions = ref({
    chart: { type: 'donut', height: 240 },
    colors: ['#499a13', '#ef6905', '#ef4444', '#06b6d4'],
    labels: ['Baik', 'Pemeliharaan', 'Rusak', 'Dipinjam'],
    legend: { position: 'bottom', fontSize: '12px' },
    plotOptions: { pie: { donut: { size: '65%', labels: { show: true, total: { show: true, label: 'Total Aset', fontSize: '12px', color: '#94a3b8', formatter: () => props.stats?.totalAset || 0 } } } } },
    dataLabels: { enabled: false },
    tooltip: { theme: 'light' },
});
const donutSeries = ref(props.chartKondisi);
</script>

<template>
    <Head title="Dashboard Operator" />
    <AuthenticatedLayout page-title="Dashboard Operator">
        
        <!-- Hero Banner -->
        <div style="background:linear-gradient(135deg,#059669 0%,#0284c7 100%) !important;border-radius:16px;padding:28px 32px;margin-bottom:24px;display:flex;align-items:center;justify-content:space-between;overflow:hidden;position:relative;" class="hero-banner shadow-xs">
            <div style="position:absolute;right:-20px;top:-30px;width:200px;height:200px;border-radius:50%;background:rgba(255,255,255,0.07) !important;pointer-events:none;"></div>
            <div style="position:absolute;right:60px;bottom:-50px;width:150px;height:150px;border-radius:50%;background:rgba(255,255,255,0.05) !important;pointer-events:none;"></div>
            <div style="position:relative;z-index:1;">
                <p style="font-size:12px;color:rgba(255,255,255,0.75);font-weight:600;letter-spacing:1px;margin-bottom:6px;">PANEL OPERASIONAL</p>
                <h1 style="font-size:22px;font-weight:800;color:white;margin-bottom:6px;">Selamat Datang, Operator</h1>
                <p style="font-size:13px;color:rgba(255,255,255,0.8);max-width:480px;line-height:1.5;margin:0;">Kelola sirkulasi peminjaman aset, mutasi inventaris, dan tindak lanjut laporan sarpras harian sekolah.</p>
            </div>
            <div style="position:relative;z-index:1;" class="hidden sm:block">
                <svg xmlns="http://www.w3.org/2000/svg" width="72" height="72" fill="none" viewBox="0 0 24 24" stroke="rgba(255,255,255,0.4)" stroke-width="1"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/></svg>
            </div>
        </div>

        <!-- Section Title: Ringkasan -->
        <div class="mb-4">
            <h2 class="text-base font-bold text-slate-800 dark:text-slate-100 m-0">Ringkasan Operasional</h2>
        </div>

        <!-- Stats Cards (5 Cards Grid) -->
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3.5 mb-6">
            <!-- 1. Total Aset -->
            <div class="bg-white dark:bg-[#111827] rounded-2xl p-4 border border-slate-200/80 dark:border-[#1f293d] shadow-xs transition-colors">
                <div class="w-10 h-10 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-100/80 dark:border-emerald-800/40 text-[#499a13] dark:text-emerald-400 flex items-center justify-center mb-2.5">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
                    </svg>
                </div>
                <p class="text-2xl font-extrabold text-slate-800 dark:text-slate-100 leading-tight mb-0.5">{{ stats?.totalAset || 0 }}</p>
                <p class="text-xs text-slate-500 dark:text-slate-400 font-medium m-0">Total Aset</p>
                <p class="text-[11px] text-emerald-600 dark:text-emerald-400 mt-2 font-semibold m-0">Terdaftar di sistem</p>
            </div>

            <!-- 2. Peminjaman Aktif -->
            <div class="bg-white dark:bg-[#111827] rounded-2xl p-4 border border-slate-200/80 dark:border-[#1f293d] shadow-xs transition-colors">
                <div class="w-10 h-10 rounded-xl bg-teal-50 dark:bg-teal-950/40 border border-teal-100/80 dark:border-teal-800/40 text-teal-600 dark:text-teal-400 flex items-center justify-center mb-2.5">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/>
                    </svg>
                </div>
                <p class="text-2xl font-extrabold text-slate-800 dark:text-slate-100 leading-tight mb-0.5">{{ stats?.peminjamanAktif || 0 }}</p>
                <p class="text-xs text-slate-500 dark:text-slate-400 font-medium m-0">Peminjaman Aktif</p>
                <p class="text-[11px] text-teal-600 dark:text-teal-400 mt-2 font-semibold m-0">Berlangsung saat ini</p>
            </div>

            <!-- 3. Menunggu Persetujuan -->
            <div class="bg-white dark:bg-[#111827] rounded-2xl p-4 border border-slate-200/80 dark:border-[#1f293d] shadow-xs transition-colors">
                <div class="w-10 h-10 rounded-xl bg-amber-50 dark:bg-amber-950/40 border border-amber-100/80 dark:border-amber-800/40 text-amber-600 dark:text-amber-400 flex items-center justify-center mb-2.5">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </div>
                <p class="text-2xl font-extrabold text-slate-800 dark:text-slate-100 leading-tight mb-0.5">{{ stats?.menungguPersetujuan || 0 }}</p>
                <p class="text-xs text-slate-500 dark:text-slate-400 font-medium m-0">Menunggu Persetujuan</p>
                <p class="text-[11px] text-amber-600 dark:text-amber-400 mt-2 font-semibold m-0">Perlu ditindaklanjuti</p>
            </div>

            <!-- 4. Aset Rusak -->
            <div class="bg-white dark:bg-[#111827] rounded-2xl p-4 border border-slate-200/80 dark:border-[#1f293d] shadow-xs transition-colors">
                <div class="w-10 h-10 rounded-xl bg-rose-50 dark:bg-rose-950/40 border border-rose-100/80 dark:border-rose-800/40 text-rose-600 dark:text-rose-400 flex items-center justify-center mb-2.5">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                    </svg>
                </div>
                <p class="text-2xl font-extrabold text-slate-800 dark:text-slate-100 leading-tight mb-0.5">{{ stats?.asetRusak || 0 }}</p>
                <p class="text-xs text-slate-500 dark:text-slate-400 font-medium m-0">Aset Rusak</p>
                <p class="text-[11px] text-rose-600 dark:text-rose-400 mt-2 font-semibold m-0">Perlu perbaikan</p>
            </div>

            <!-- 5. Laporan Kerusakan -->
            <div class="bg-white dark:bg-[#111827] rounded-2xl p-4 border border-slate-200/80 dark:border-[#1f293d] shadow-xs transition-colors">
                <div class="w-10 h-10 rounded-xl bg-blue-50 dark:bg-blue-950/40 border border-blue-100/80 dark:border-blue-800/40 text-blue-600 dark:text-blue-400 flex items-center justify-center mb-2.5">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                    </svg>
                </div>
                <p class="text-2xl font-extrabold text-slate-800 dark:text-slate-100 leading-tight mb-0.5">{{ stats?.laporanKerusakan || 0 }}</p>
                <p class="text-xs text-slate-500 dark:text-slate-400 font-medium m-0">Laporan Kerusakan</p>
                <p class="text-[11px] text-blue-600 dark:text-blue-400 mt-2 font-semibold m-0">Belum ditangani</p>
            </div>
        </div>

        <!-- Section Title: Charts -->
        <div class="mb-4">
            <h2 class="text-base font-bold text-slate-800 dark:text-slate-100 m-0">Analitik &amp; Grafik</h2>
        </div>

        <!-- Charts (Area + Donut) -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-5 mb-6">
            <div class="lg:col-span-2 bg-white dark:bg-[#111827] rounded-2xl p-5 border border-slate-200/80 dark:border-[#1f293d] shadow-xs transition-colors">
                <div class="flex justify-between items-center mb-3">
                    <div>
                        <h3 class="text-sm font-bold text-slate-800 dark:text-slate-100 mb-0.5">Tren Peminjaman</h3>
                        <p class="text-xs text-slate-400 m-0">Perbandingan aset dipinjam vs dikembalikan per bulan</p>
                    </div>
                </div>
                <VueApexCharts type="area" height="240" :options="areaOptions" :series="areaSeries" />
            </div>

            <div class="bg-white dark:bg-[#111827] rounded-2xl p-5 border border-slate-200/80 dark:border-[#1f293d] shadow-xs transition-colors">
                <h3 class="text-sm font-bold text-slate-800 dark:text-slate-100 mb-0.5">Kondisi Aset</h3>
                <p class="text-xs text-slate-400 mb-3">Distribusi status seluruh aset</p>
                <VueApexCharts type="donut" height="240" :options="donutOptions" :series="donutSeries" />
            </div>
        </div>

        <!-- Bottom Row: Table & Quick Actions -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Peminjaman Terbaru (2 Cols) -->
            <div class="lg:col-span-2 bg-white dark:bg-[#111827] rounded-2xl p-5 border border-slate-200/80 dark:border-[#1f293d] shadow-xs transition-colors">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-sm font-bold text-slate-800 dark:text-slate-100 m-0">Peminjaman Terbaru</h3>
                    <Link href="/peminjaman" class="text-xs text-[#499a13] hover:underline font-semibold no-underline">
                        Kelola Peminjaman &rarr;
                    </Link>
                </div>
                
                <div class="overflow-x-auto">
                    <table class="w-full border-collapse text-[13px]">
                        <thead>
                            <tr class="bg-slate-50/80 dark:bg-[#162032] border-b border-slate-200/80 dark:border-[#1f293d] text-slate-500 dark:text-slate-400 text-[11px] font-bold">
                                <th class="text-left p-3 px-3.5">PEMINJAM</th>
                                <th class="text-left p-3 px-3.5">ASET / RUANGAN</th>
                                <th class="text-left p-3 px-3.5">TANGGAL PINJAM</th>
                                <th class="text-left p-3 px-3.5">STATUS</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-[#1f293d]">
                            <tr v-if="peminjamanTerbaru.length === 0">
                                <td colspan="4" class="text-center p-8 text-slate-400 dark:text-slate-500 text-xs">
                                    Belum ada peminjaman tercatat.
                                </td>
                            </tr>
                            <tr v-for="item in peminjamanTerbaru" :key="item.id" 
                                class="hover:bg-slate-50 dark:hover:bg-[#162032]/70 transition-colors">
                                <td class="p-3 px-3.5 text-slate-700 dark:text-slate-200 font-semibold">
                                    {{ item.peminjam?.name || item.user?.name || item.nama_peminjam || '-' }}
                                </td>
                                <td class="p-3 px-3.5 text-slate-600 dark:text-slate-300">
                                    {{ item.item_nama || item.ruangan?.nama_ruangan || item.aset?.nama_aset || item.aset?.nama || '-' }}
                                </td>
                                <td class="p-3 px-3.5 text-slate-500 dark:text-slate-400 whitespace-nowrap text-xs">
                                    {{ formatDate(item.tanggal_pinjam) }}
                                </td>
                                <td class="p-3 px-3.5">
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold border"
                                        :class="item.status === 'Dikembalikan' || item.status_raw === 'dikembalikan'
                                            ? 'bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-400 border-emerald-200 dark:border-emerald-800/60' 
                                            : (item.status === 'Menunggu Persetujuan' || item.status === 'Menunggu' || item.status_raw === 'menunggu' 
                                                ? 'bg-amber-50 dark:bg-amber-950/40 text-amber-700 dark:text-amber-400 border-amber-200 dark:border-amber-800/60' 
                                                : (item.status === 'Terlambat' || item.status_raw === 'terlambat'
                                                    ? 'bg-rose-50 dark:bg-rose-950/40 text-rose-700 dark:text-rose-400 border-rose-200 dark:border-rose-800/60'
                                                    : 'bg-sky-50 dark:bg-sky-950/40 text-sky-700 dark:text-sky-400 border-sky-200 dark:border-sky-800/60'))">
                                        <span class="w-1.5 h-1.5 rounded-full"
                                            :class="item.status === 'Dikembalikan' || item.status_raw === 'dikembalikan'
                                                ? 'bg-emerald-500' 
                                                : (item.status === 'Menunggu Persetujuan' || item.status === 'Menunggu' || item.status_raw === 'menunggu' 
                                                    ? 'bg-amber-500' 
                                                    : (item.status === 'Terlambat' || item.status_raw === 'terlambat' ? 'bg-rose-500' : 'bg-sky-500'))"></span>
                                        {{ item.status }}
                                    </span>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Quick Actions (1 Col) -->
            <div class="bg-white dark:bg-[#111827] rounded-2xl p-5 border border-slate-200/80 dark:border-[#1f293d] shadow-xs transition-colors self-start">
                <h3 class="text-sm font-bold text-slate-800 dark:text-slate-100 mb-0.5">Aksi Cepat</h3>
                <p class="text-xs text-slate-400 mb-4">Operasikan distribusi dan sarpras</p>
                
                <div class="flex flex-col gap-2.5">
                    <Link href="/inventaris/modal" 
                        class="flex items-center gap-2.5 p-3 rounded-xl border border-slate-200/80 dark:border-[#1f293d] bg-slate-50/50 dark:bg-[#162032] hover:bg-slate-100 dark:hover:bg-[#1f293d] text-slate-700 dark:text-slate-200 text-xs font-semibold no-underline transition-colors group">
                        <div class="w-7 h-7 rounded-lg bg-emerald-50 dark:bg-emerald-950/50 text-[#499a13] dark:text-emerald-400 flex items-center justify-center">
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
                            </svg>
                        </div>
                        <span>Lihat Inventaris</span>
                    </Link>

                    <Link href="/peminjaman" 
                        class="flex items-center gap-2.5 p-3 rounded-xl border border-slate-200/80 dark:border-[#1f293d] bg-slate-50/50 dark:bg-[#162032] hover:bg-slate-100 dark:hover:bg-[#1f293d] text-slate-700 dark:text-slate-200 text-xs font-semibold no-underline transition-colors group">
                        <div class="w-7 h-7 rounded-lg bg-cyan-50 dark:bg-cyan-950/50 text-cyan-600 dark:text-cyan-400 flex items-center justify-center">
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/>
                            </svg>
                        </div>
                        <span>Kelola Peminjaman</span>
                    </Link>

                    <Link href="/distribusi" 
                        class="flex items-center gap-2.5 p-3 rounded-xl border border-slate-200/80 dark:border-[#1f293d] bg-slate-50/50 dark:bg-[#162032] hover:bg-slate-100 dark:hover:bg-[#1f293d] text-slate-700 dark:text-slate-200 text-xs font-semibold no-underline transition-colors group">
                        <div class="w-7 h-7 rounded-lg bg-teal-50 dark:bg-teal-950/50 text-teal-600 dark:text-teal-400 flex items-center justify-center">
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7"/>
                            </svg>
                        </div>
                        <span>Distribusi Aset</span>
                    </Link>

                    <Link href="/laporan-kerusakan" 
                        class="flex items-center gap-2.5 p-3 rounded-xl border border-slate-200/80 dark:border-[#1f293d] bg-slate-50/50 dark:bg-[#162032] hover:bg-slate-100 dark:hover:bg-[#1f293d] text-slate-700 dark:text-slate-200 text-xs font-semibold no-underline transition-colors group">
                        <div class="w-7 h-7 rounded-lg bg-blue-50 dark:bg-blue-950/50 text-blue-600 dark:text-blue-400 flex items-center justify-center">
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                            </svg>
                        </div>
                        <span>Laporan Kerusakan</span>
                    </Link>
                </div>
            </div>
        </div>

    </AuthenticatedLayout>
</template>
