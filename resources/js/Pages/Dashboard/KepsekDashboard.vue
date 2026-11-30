<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import VueApexCharts from 'vue3-apexcharts';
import { 
    Package, 
    Coins, 
    Building2, 
    AlertTriangle, 
    BarChart3, 
    Box, 
    FileText, 
    ArrowRight,
    CheckCircle2
} from 'lucide-vue-next';

const props = defineProps({
    user: Object,
    stats: { 
        type: Object, 
        default: () => ({
            totalAset: 0,
            totalNilai: 0,
            totalRuangan: 0,
            laporanKerusakan: 0,
        }) 
    },
    chartKondisi: { 
        type: Array, 
        default: () => [0, 0, 0, 0] 
    },
    laporanKerusakanTerbaru: { 
        type: Array, 
        default: () => [] 
    }
});

function formatRupiah(val) {
    return 'Rp ' + Number(val || 0).toLocaleString('id-ID');
}

// Chart: Status Aset Keseluruhan (Donut)
const donutOptions = computed(() => ({
    chart: { type: 'donut', height: 260 },
    colors: ['#499a13', '#f59e0b', '#ef4444', '#06b6d4'],
    labels: ['Baik', 'Pemeliharaan', 'Rusak', 'Dipinjam'],
    legend: { position: 'bottom', fontSize: '12px' },
    plotOptions: { 
        pie: { 
            donut: { 
                size: '68%', 
                labels: { 
                    show: true, 
                    total: { 
                        show: true, 
                        label: 'Total Aset', 
                        fontSize: '12px', 
                        color: '#94a3b8', 
                        formatter: () => String(props.stats?.totalAset || 0) 
                    } 
                } 
            } 
        } 
    },
    dataLabels: { enabled: false },
    tooltip: { theme: 'light' },
    stroke: { width: 0 }
}));

const donutSeries = computed(() => props.chartKondisi || [0, 0, 0, 0]);
</script>

<template>
    <Head title="Dashboard Kepala Sekolah" />
    <AuthenticatedLayout page-title="Dashboard Kepala Sekolah">

        <!-- Hero Banner -->
        <div style="background:linear-gradient(135deg,#1e40af 0%,#3b82f6 100%) !important;border-radius:16px;padding:28px 32px;margin-bottom:24px;overflow:hidden;position:relative;" class="hero-banner shadow-xs">
            <div style="position:absolute;right:-20px;top:-30px;width:200px;height:200px;border-radius:50%;background:rgba(255,255,255,0.07) !important;pointer-events:none;"></div>
            <div style="position:absolute;right:60px;bottom:-50px;width:150px;height:150px;border-radius:50%;background:rgba(255,255,255,0.05) !important;pointer-events:none;"></div>
            <div class="relative z-10 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <p style="font-size:12px;color:rgba(255,255,255,0.75);font-weight:600;letter-spacing:1px;margin-bottom:6px;">PORTAL EKSEKUTIF KEPALA SEKOLAH</p>
                    <h1 style="font-size:22px;font-weight:800;color:white;margin-bottom:6px;">Laporan &amp; Monitoring Aset Sekolah</h1>
                    <p style="font-size:13px;color:rgba(255,255,255,0.8);max-width:540px;line-height:1.5;margin:0;">
                        Tinjau rekapitulasi inventaris, kartu inventaris barang (KIB), inventaris ruangan (KIR), serta dokumen berita acara secara terpadu.
                    </p>
                </div>
                <div class="shrink-0">
                    <Link href="/laporan" 
                        class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-white text-blue-800 hover:bg-blue-50 text-xs font-bold no-underline shadow-md transition-all dark-keep-white">
                        <span>Pusat Dokumen Laporan</span>
                        <ArrowRight class="w-4 h-4" />
                    </Link>
                </div>
            </div>
        </div>

        <!-- Section Title: Ringkasan -->
        <div class="mb-4">
            <h2 class="text-base font-bold text-slate-800 dark:text-slate-100 m-0">Ringkasan Eksekutif</h2>
        </div>

        <!-- Stats Cards (4 Cards Grid) -->
        <div class="grid grid-cols-2 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
            <!-- Total Aset -->
            <div class="bg-white dark:bg-[#111827] rounded-2xl p-4 sm:p-5 border border-slate-200/80 dark:border-[#1f293d] shadow-xs transition-colors">
                <div class="w-10 h-10 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-100/80 dark:border-emerald-800/40 text-[#499a13] dark:text-emerald-400 flex items-center justify-center mb-2.5">
                    <Package class="w-5 h-5" />
                </div>
                <p class="text-2xl font-extrabold text-slate-800 dark:text-slate-100 leading-tight mb-0.5">{{ stats?.totalAset || 0 }}</p>
                <p class="text-xs text-slate-500 dark:text-slate-400 font-medium m-0">Total Aset Terdaftar</p>
            </div>

            <!-- Total Nilai Aset -->
            <div class="bg-white dark:bg-[#111827] rounded-2xl p-4 sm:p-5 border border-slate-200/80 dark:border-[#1f293d] shadow-xs transition-colors">
                <div class="w-10 h-10 rounded-xl bg-blue-50 dark:bg-blue-950/40 border border-blue-100/80 dark:border-blue-800/40 text-blue-600 dark:text-blue-400 flex items-center justify-center mb-2.5">
                    <Coins class="w-5 h-5" />
                </div>
                <p class="text-xl sm:text-2xl font-extrabold text-slate-800 dark:text-slate-100 leading-tight mb-0.5 tracking-tight">{{ formatRupiah(stats?.totalNilai || 0) }}</p>
                <p class="text-xs text-slate-500 dark:text-slate-400 font-medium m-0">Total Nilai Perolehan</p>
            </div>

            <!-- Total Ruangan -->
            <div class="bg-white dark:bg-[#111827] rounded-2xl p-4 sm:p-5 border border-slate-200/80 dark:border-[#1f293d] shadow-xs transition-colors">
                <div class="w-10 h-10 rounded-xl bg-purple-50 dark:bg-purple-950/40 border border-purple-100/80 dark:border-purple-800/40 text-purple-600 dark:text-purple-400 flex items-center justify-center mb-2.5">
                    <Building2 class="w-5 h-5" />
                </div>
                <p class="text-2xl font-extrabold text-slate-800 dark:text-slate-100 leading-tight mb-0.5">{{ stats?.totalRuangan || 0 }}</p>
                <p class="text-xs text-slate-500 dark:text-slate-400 font-medium m-0">Ruangan / Lab Terdata</p>
            </div>

            <!-- Laporan Kerusakan -->
            <div class="bg-white dark:bg-[#111827] rounded-2xl p-4 sm:p-5 border border-slate-200/80 dark:border-[#1f293d] shadow-xs transition-colors">
                <div class="w-10 h-10 rounded-xl bg-rose-50 dark:bg-rose-950/40 border border-rose-100/80 dark:border-rose-800/40 text-rose-600 dark:text-rose-400 flex items-center justify-center mb-2.5">
                    <AlertTriangle class="w-5 h-5" />
                </div>
                <p class="text-2xl font-extrabold text-slate-800 dark:text-slate-100 leading-tight mb-0.5">{{ stats?.laporanKerusakan || 0 }}</p>
                <p class="text-xs text-slate-500 dark:text-slate-400 font-medium m-0">Laporan Kerusakan Masuk</p>
            </div>
        </div>

        <!-- Section: Charts & Quick Reports -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 mb-6">
            
            <!-- Donut Chart: Status Aset (5 Cols) -->
            <div class="lg:col-span-5 bg-white dark:bg-[#111827] rounded-2xl p-5 border border-slate-200/80 dark:border-[#1f293d] shadow-xs flex flex-col justify-between transition-colors">
                <div>
                    <h3 class="text-sm font-bold text-slate-800 dark:text-slate-100 mb-0.5">Kondisi Keseluruhan Aset</h3>
                    <p class="text-xs text-slate-400 mb-4">Proporsi kondisi barang yang terdata dalam sistem</p>
                </div>
                
                <VueApexCharts type="donut" height="260" :options="donutOptions" :series="donutSeries" />
                
                <div class="mt-4 pt-3 border-t border-slate-100 dark:border-[#1f293d] flex items-center justify-around text-xs text-slate-500 dark:text-slate-400">
                    <span>Baik: <strong class="text-[#499a13] dark:text-emerald-400">{{ donutSeries[0] || 0 }}</strong></span>
                    <span>Pemeliharaan: <strong class="text-amber-600 dark:text-amber-400">{{ donutSeries[1] || 0 }}</strong></span>
                    <span>Rusak: <strong class="text-rose-600 dark:text-rose-400">{{ donutSeries[2] || 0 }}</strong></span>
                    <span>Dipinjam: <strong class="text-cyan-600 dark:text-cyan-400">{{ donutSeries[3] || 0 }}</strong></span>
                </div>
            </div>

            <!-- Akses Cepat Dokumen Laporan (7 Cols) -->
            <div class="lg:col-span-7 bg-white dark:bg-[#111827] rounded-2xl p-5 border border-slate-200/80 dark:border-[#1f293d] shadow-xs transition-colors">
                <div class="flex items-center justify-between mb-4">
                    <div>
                        <h3 class="text-sm font-bold text-slate-800 dark:text-slate-100 mb-0.5">Pusat Dokumen Laporan</h3>
                        <p class="text-xs text-slate-400 m-0">Akses langsung seluruh format laporan resmi sarpras</p>
                    </div>
                    <Link href="/laporan" class="text-xs text-blue-600 dark:text-blue-400 font-bold no-underline hover:underline">
                        Lihat Semua &rarr;
                    </Link>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <!-- KIB -->
                    <Link href="/laporan/kib" 
                        class="flex items-center gap-3 p-3.5 rounded-xl border border-slate-200/80 dark:border-[#1f293d] bg-slate-50/50 dark:bg-[#162032] hover:bg-slate-100 dark:hover:bg-[#1f293d] transition-all no-underline group">
                        <div class="w-10 h-10 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-100/80 dark:border-emerald-800/40 text-[#499a13] dark:text-emerald-400 flex items-center justify-center shrink-0">
                            <Box class="w-5 h-5" />
                        </div>
                        <div class="flex-1 min-w-0">
                            <h4 class="text-xs font-bold text-slate-800 dark:text-slate-100 mb-0.5">KIB (Inventaris Modal)</h4>
                            <p class="text-[11px] text-slate-500 dark:text-slate-400 line-clamp-1 m-0">Buku inventaris barang modal & audit fisik.</p>
                        </div>
                        <ArrowRight class="w-4 h-4 text-slate-400 group-hover:translate-x-0.5 transition-transform" />
                    </Link>

                    <!-- KIR -->
                    <Link href="/laporan/kir" 
                        class="flex items-center gap-3 p-3.5 rounded-xl border border-slate-200/80 dark:border-[#1f293d] bg-slate-50/50 dark:bg-[#162032] hover:bg-slate-100 dark:hover:bg-[#1f293d] transition-all no-underline group">
                        <div class="w-10 h-10 rounded-xl bg-blue-50 dark:bg-blue-950/40 border border-blue-100/80 dark:border-blue-800/40 text-blue-600 dark:text-blue-400 flex items-center justify-center shrink-0">
                            <Building2 class="w-5 h-5" />
                        </div>
                        <div class="flex-1 min-w-0">
                            <h4 class="text-xs font-bold text-slate-800 dark:text-slate-100 mb-0.5">KIR (Inventaris Ruangan)</h4>
                            <p class="text-[11px] text-slate-500 dark:text-slate-400 line-clamp-1 m-0">Daftar aset per ruang & laboratorium.</p>
                        </div>
                        <ArrowRight class="w-4 h-4 text-slate-400 group-hover:translate-x-0.5 transition-transform" />
                    </Link>

                    <!-- Rekapitulasi Kondisi -->
                    <Link href="/laporan/rekapitulasi" 
                        class="flex items-center gap-3 p-3.5 rounded-xl border border-slate-200/80 dark:border-[#1f293d] bg-slate-50/50 dark:bg-[#162032] hover:bg-slate-100 dark:hover:bg-[#1f293d] transition-all no-underline group">
                        <div class="w-10 h-10 rounded-xl bg-amber-50 dark:bg-amber-950/40 border border-amber-100/80 dark:border-amber-800/40 text-amber-600 dark:text-amber-400 flex items-center justify-center shrink-0">
                            <BarChart3 class="w-5 h-5" />
                        </div>
                        <div class="flex-1 min-w-0">
                            <h4 class="text-xs font-bold text-slate-800 dark:text-slate-100 mb-0.5">Rekapitulasi Kondisi</h4>
                            <p class="text-[11px] text-slate-500 dark:text-slate-400 line-clamp-1 m-0">Agregat kondisi barang & estimasi nilai.</p>
                        </div>
                        <ArrowRight class="w-4 h-4 text-slate-400 group-hover:translate-x-0.5 transition-transform" />
                    </Link>

                    <!-- Berita Acara -->
                    <Link href="/laporan/berita-acara" 
                        class="flex items-center gap-3 p-3.5 rounded-xl border border-slate-200/80 dark:border-[#1f293d] bg-slate-50/50 dark:bg-[#162032] hover:bg-slate-100 dark:hover:bg-[#1f293d] transition-all no-underline group">
                        <div class="w-10 h-10 rounded-xl bg-purple-50 dark:bg-purple-950/40 border border-purple-100/80 dark:border-purple-800/40 text-purple-600 dark:text-purple-400 flex items-center justify-center shrink-0">
                            <FileText class="w-5 h-5" />
                        </div>
                        <div class="flex-1 min-w-0">
                            <h4 class="text-xs font-bold text-slate-800 dark:text-slate-100 mb-0.5">Berita Acara</h4>
                            <p class="text-[11px] text-slate-500 dark:text-slate-400 line-clamp-1 m-0">Serah terima barang, mutasi & peminjaman.</p>
                        </div>
                        <ArrowRight class="w-4 h-4 text-slate-400 group-hover:translate-x-0.5 transition-transform" />
                    </Link>
                </div>
            </div>
        </div>

        <!-- Monitoring Laporan Kerusakan Terkini -->
        <div class="bg-white dark:bg-[#111827] rounded-2xl p-5 border border-slate-200/80 dark:border-[#1f293d] shadow-xs transition-colors">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h3 class="text-sm font-bold text-slate-800 dark:text-slate-100 mb-0.5">Monitoring Laporan Kerusakan Sarpras</h3>
                    <p class="text-xs text-slate-400 m-0">Laporan kondisi sarpras terkini yang dilaporkan oleh unit / guru</p>
                </div>
                <Link href="/laporan/rekapitulasi" class="text-xs text-blue-600 dark:text-blue-400 font-bold no-underline hover:underline">
                    Buka Rekapitulasi &rarr;
                </Link>
            </div>
            
            <div class="flex flex-col gap-2.5">
                <div v-if="laporanKerusakanTerbaru.length === 0" 
                    class="p-8 text-center text-slate-400 dark:text-slate-500 text-xs bg-slate-50 dark:bg-[#162032] rounded-xl border border-slate-100 dark:border-[#1f293d]">
                    <CheckCircle2 class="w-7 h-7 text-emerald-500 mx-auto mb-2" />
                    Tidak ada laporan kerusakan aset yang perlu ditindaklanjuti saat ini. Semua kondisi terpantau baik.
                </div>
                <div v-for="item in laporanKerusakanTerbaru" :key="item.id" 
                    class="flex items-center justify-between p-3 rounded-xl bg-slate-50 dark:bg-[#162032] border border-slate-200/80 dark:border-[#1f293d] transition-colors">
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="w-9 h-9 rounded-xl bg-rose-50 dark:bg-rose-950/40 border border-rose-100/80 dark:border-rose-800/40 text-rose-600 dark:text-rose-400 flex items-center justify-center shrink-0">
                            <AlertTriangle class="w-4 h-4" />
                        </div>
                        <div class="min-w-0">
                            <p class="text-xs font-bold text-slate-800 dark:text-slate-100 truncate m-0">
                                {{ item.aset?.nama_aset || item.aset?.nama || 'Aset Terhapus' }}
                            </p>
                            <p class="text-[11px] text-slate-400 dark:text-slate-500 m-0">
                                Pelapor: <strong class="text-slate-600 dark:text-slate-300">{{ item.pelapor?.name || 'Sistem' }}</strong> 
                                &bull; Prioritas: <span class="font-semibold text-amber-600 dark:text-amber-400">{{ item.prioritas || 'Normal' }}</span>
                            </p>
                        </div>
                    </div>
                    <span class="text-[11px] font-bold px-2.5 py-1 rounded-lg border ml-2 shrink-0"
                        :class="item.status === 'Selesai' 
                            ? 'bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-400 border-emerald-200 dark:border-emerald-800/60' 
                            : 'bg-rose-50 dark:bg-rose-950/40 text-rose-700 dark:text-rose-400 border-rose-200 dark:border-rose-800/60'">
                        {{ item.status || 'Menunggu' }}
                    </span>
                </div>
            </div>
        </div>

    </AuthenticatedLayout>
</template>
