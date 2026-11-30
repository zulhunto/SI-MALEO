<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { ref, computed } from 'vue';
import FilterDropdown from '@/Components/FilterDropdown.vue';
import { 
    Search, ClipboardList, PackageOpen, TrendingUp, Calendar, 
    Boxes, FileText, Coins, CalendarDays, FileSpreadsheet,
    Download, X
} from 'lucide-vue-next';

const props = defineProps({
    penerimaanProp: { type: Array, default: () => [] },
    totalTransaksi: { type: Number, default: 0 },
    totalUnitMasuk: { type: Number, default: 0 },
    totalNilaiMasuk: { type: Number, default: 0 },
    totalBulanIni: { type: Number, default: 0 },
});

const search = ref('');
const filterState = ref({
    tahun: '',
    bulan: '',
    kategori: '',
    sumber_dana: '',
});

// Bulan Options untuk FilterDropdown
const bulanOptions = [
    { label: 'Januari', value: '01' },
    { label: 'Februari', value: '02' },
    { label: 'Maret', value: '03' },
    { label: 'April', value: '04' },
    { label: 'Mei', value: '05' },
    { label: 'Juni', value: '06' },
    { label: 'Juli', value: '07' },
    { label: 'Agustus', value: '08' },
    { label: 'September', value: '09' },
    { label: 'Oktober', value: '10' },
    { label: 'November', value: '11' },
    { label: 'Desember', value: '12' },
];

// Opsi Tahun unik dari data
const tahunList = computed(() => {
    const list = props.penerimaanProp
        .map(i => i.tanggal_masuk ? i.tanggal_masuk.substring(0, 4) : null)
        .filter(Boolean);
    const unique = [...new Set(list)].sort((a, b) => b.localeCompare(a));
    return unique.length > 0 ? unique : [String(new Date().getFullYear())];
});

// Opsi Kategori unik dari data
const kategoriList = computed(() => {
    const list = props.penerimaanProp.map(i => i.kategori).filter(Boolean);
    return [...new Set(list)].sort();
});

// Opsi Sumber Dana unik dari data
const sumberDanaList = computed(() => {
    const list = props.penerimaanProp
        .map(i => i.sumber_dana)
        .filter(s => s && s !== '-');
    return [...new Set(list)].sort();
});

// Filter options untuk komponen reusable FilterDropdown
const filterOptions = computed(() => {
    const opts = [
        { key: 'tahun', label: 'Tahun Masuk', items: tahunList.value },
        { key: 'bulan', label: 'Bulan Masuk', items: bulanOptions },
    ];
    if (kategoriList.value.length > 0) {
        opts.push({ key: 'kategori', label: 'Kategori', items: kategoriList.value });
    }
    if (sumberDanaList.value.length > 0) {
        opts.push({ key: 'sumber_dana', label: 'Sumber Dana', items: sumberDanaList.value });
    }
    return opts;
});

// Filter data berdasarkan search dan filterState
const filtered = computed(() => {
    return props.penerimaanProp.filter(item => {
        // Search text matching
        if (search.value) {
            const q = search.value.toLowerCase();
            const matchSearch = 
                (item.nama_barang || '').toLowerCase().includes(q) ||
                (item.kategori || '').toLowerCase().includes(q) ||
                (item.no_dokumen || '').toLowerCase().includes(q) ||
                (item.vendor || '').toLowerCase().includes(q) ||
                (item.sumber_dana || '').toLowerCase().includes(q) ||
                (item.keterangan || '').toLowerCase().includes(q);
            if (!matchSearch) return false;
        }

        // Filter Tahun
        if (filterState.value.tahun) {
            const year = (item.tanggal_masuk || '').substring(0, 4);
            if (year !== filterState.value.tahun) return false;
        }

        // Filter Bulan
        if (filterState.value.bulan) {
            const month = (item.tanggal_masuk || '').substring(5, 7);
            if (month !== filterState.value.bulan) return false;
        }

        // Filter Kategori
        if (filterState.value.kategori) {
            if ((item.kategori || '') !== filterState.value.kategori) return false;
        }

        // Filter Sumber Dana
        if (filterState.value.sumber_dana) {
            if ((item.sumber_dana || '') !== filterState.value.sumber_dana) return false;
        }

        return true;
    });
});

// Ringkasan KPI dinamis sesuai data yang terfilter
const currentMonthStr = new Date().toISOString().substring(0, 7);

const statsData = computed(() => {
    const list = filtered.value;
    const count = list.length;
    const units = list.reduce((acc, it) => acc + (Number(it.jumlah) || 0), 0);
    const totalRp = list.reduce((acc, it) => acc + (Number(it.total_nilai) || 0), 0);
    const thisMonth = list.filter(it => (it.tanggal_masuk || '').substring(0, 7) === currentMonthStr).length;

    return {
        count,
        units,
        totalRp,
        thisMonth
    };
});

// Formatting helpers
const formatTanggal = (dateStr) => {
    if (!dateStr) return '-';
    const d = new Date(dateStr);
    return d.toLocaleDateString('id-ID', { day: '2-digit', month: 'long', year: 'numeric' });
};

const formatRupiah = (val) => {
    return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(val || 0);
};

const formatNumber = (val) => {
    return new Intl.NumberFormat('id-ID').format(val || 0);
};

// Modal Export Logic
const showExportModal = ref(false);
const exportType = ref('pdf'); // 'pdf' | 'excel'
const exportTahun = ref('');
const exportBulan = ref('');

const openExportModal = (type) => {
    exportType.value = type;
    // Pre-fill periode dari filter aktif jika ada
    exportTahun.value = filterState.value.tahun || (tahunList.value[0] || String(new Date().getFullYear()));
    exportBulan.value = filterState.value.bulan || '';
    showExportModal.value = true;
};

const executeExport = () => {
    const params = new URLSearchParams();
    if (exportTahun.value) params.set('tahun', exportTahun.value);
    if (exportBulan.value) params.set('bulan', exportBulan.value);
    if (filterState.value.kategori) params.set('kategori', filterState.value.kategori);
    if (filterState.value.sumber_dana) params.set('sumber_dana', filterState.value.sumber_dana);
    if (search.value) params.set('search', search.value);

    const endpoint = exportType.value === 'pdf' 
        ? '/operator/penerimaan-bhp/export-pdf' 
        : '/operator/penerimaan-bhp/export-excel';

    window.location.href = `${endpoint}?${params.toString()}`;
    showExportModal.value = false;
};
</script>

<template>
    <Head title="Histori Penerimaan Barang Habis Pakai" />

    <AuthenticatedLayout page-title="Histori Penerimaan BHP">
        <!-- Header Halaman -->
        <div class="flex items-center justify-between mb-6 flex-wrap gap-3">
            <div>
                <h2 class="text-xl font-extrabold text-slate-900 dark:text-slate-100 tracking-tight">
                    Histori Penerimaan Barang Habis Pakai
                </h2>
                <p class="text-[13px] text-slate-500 dark:text-slate-400 mt-0.5">
                    Rekam jejak riwayat penerimaan barang, faktur/BAST, dan penambahan stok persediaan BHP.
                </p>
            </div>
            <div class="flex items-center gap-2.5">
                <Link href="/inventaris/habis-pakai"
                    class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl bg-white dark:bg-[#111827] border border-slate-200 dark:border-[#1f293d] text-[13px] font-bold text-slate-700 dark:text-slate-200 hover:border-[#499a13] hover:text-[#499a13] dark:hover:border-[#499a13] dark:hover:text-[#499a13] transition-colors shadow-sm"
                >
                    <Boxes class="w-4 h-4 text-emerald-600 dark:text-emerald-400" />
                    Katalog Persediaan BHP
                </Link>
            </div>
        </div>

        <!-- Stats Strip (KPI Cards) -->
        <div class="grid grid-cols-2 sm:grid-cols-2 md:grid-cols-4 gap-3 mb-5">
            <div class="bg-white dark:bg-[#111827] border border-slate-100 dark:border-[#1f293d] rounded-xl p-3.5 sm:p-4 shadow-sm transition-colors">
                <div class="flex items-center justify-between mb-2">
                    <p class="text-[11px] text-slate-400 dark:text-slate-500 font-semibold uppercase tracking-wider m-0">TOTAL TRANSAKSI</p>
                    <ClipboardList class="w-4 h-4 text-emerald-500" />
                </div>
                <p class="text-xl font-extrabold mb-0.5 text-slate-900 dark:text-slate-100">{{ formatNumber(statsData.count) }}</p>
                <p class="text-[11px] text-slate-400 dark:text-slate-500 m-0">catatan penerimaan</p>
            </div>

            <div class="bg-white dark:bg-[#111827] border border-slate-100 dark:border-[#1f293d] rounded-xl p-3.5 sm:p-4 shadow-sm transition-colors">
                <div class="flex items-center justify-between mb-2">
                    <p class="text-[11px] text-slate-400 dark:text-slate-500 font-semibold uppercase tracking-wider m-0">TOTAL UNIT MASUK</p>
                    <TrendingUp class="w-4 h-4 text-emerald-600" />
                </div>
                <p class="text-xl font-extrabold mb-0.5 text-emerald-600 dark:text-emerald-400">+{{ formatNumber(statsData.units) }}</p>
                <p class="text-[11px] text-slate-400 dark:text-slate-500 m-0">total unit/item bertambah</p>
            </div>

            <div class="bg-white dark:bg-[#111827] border border-slate-100 dark:border-[#1f293d] rounded-xl p-3.5 sm:p-4 shadow-sm transition-colors">
                <div class="flex items-center justify-between mb-2">
                    <p class="text-[11px] text-slate-400 dark:text-slate-500 font-semibold uppercase tracking-wider m-0">TOTAL NILAI PENGADAAN</p>
                    <Coins class="w-4 h-4 text-blue-500" />
                </div>
                <p class="text-lg font-extrabold mb-0.5 text-blue-600 dark:text-blue-400">{{ formatRupiah(statsData.totalRp) }}</p>
                <p class="text-[11px] text-slate-400 dark:text-slate-500 m-0">akumulasi nilai faktur/nota</p>
            </div>

            <div class="bg-white dark:bg-[#111827] border border-slate-100 dark:border-[#1f293d] rounded-xl p-3.5 sm:p-4 shadow-sm transition-colors">
                <div class="flex items-center justify-between mb-2">
                    <p class="text-[11px] text-slate-400 dark:text-slate-500 font-semibold uppercase tracking-wider m-0">TRANSAKSI BULAN INI</p>
                    <CalendarDays class="w-4 h-4 text-amber-500" />
                </div>
                <p class="text-xl font-extrabold mb-0.5 text-amber-600 dark:text-amber-400">{{ formatNumber(statsData.thisMonth) }}</p>
                <p class="text-[11px] text-slate-400 dark:text-slate-500 m-0">penerimaan bulan ini</p>
            </div>
        </div>

        <!-- Table Card (Struktur & Toolbar Seragam dengan Modul Lain) -->
        <div class="bg-white dark:bg-[#111827] rounded-2xl border border-slate-200 dark:border-[#1f293d] shadow-sm overflow-hidden transition-colors">
            
            <!-- Filters & Actions Toolbar -->
            <div class="p-4 sm:px-5 border-b border-slate-100 dark:border-[#1f293d] flex items-center justify-between gap-3 flex-wrap bg-white dark:bg-[#111827] transition-colors">
                <!-- Sisi Kiri: Search & FilterDropdown -->
                <div class="flex items-center gap-2.5 flex-wrap flex-1">
                    <!-- Search Input -->
                    <div class="flex-1 min-w-[240px] max-w-[360px] relative">
                        <Search class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" />
                        <input 
                            v-model="search" 
                            type="text" 
                            placeholder="Cari nama barang, no dokumen, vendor, keterangan..."
                            class="w-full py-2 pl-9 pr-3 rounded-lg border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] text-[13px] text-slate-800 dark:text-slate-100 placeholder-slate-400 dark:placeholder-slate-500 outline-none focus:border-[#499a13] dark:focus:border-[#499a13] transition-colors"
                        />
                    </div>
                    
                    <!-- MALEO Reusable FilterDropdown -->
                    <FilterDropdown v-model="filterState" :options="filterOptions" />

                    <!-- Counter Info -->
                    <span class="text-xs text-slate-400 dark:text-slate-500 whitespace-nowrap pl-1" v-if="filtered.length > 0">
                        {{ filtered.length }} data ditemukan
                    </span>
                </div>

                <!-- Sisi Kanan: Tombol Export Standar SI MALEO -->
                <div class="flex items-center gap-2">
                    <button 
                        type="button" 
                        @click="openExportModal('pdf')"
                        class="flex items-center gap-2 px-3 py-2 rounded-lg border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] hover:bg-slate-50 dark:hover:bg-[#1e293b] text-slate-700 dark:text-slate-200 font-semibold text-[13px] transition-colors cursor-pointer shadow-2xs"
                        title="Export Laporan ke format PDF"
                    >
                        <FileText class="w-4 h-4 text-rose-500" />
                        <span>Export PDF</span>
                    </button>

                    <button 
                        type="button" 
                        @click="openExportModal('excel')"
                        class="flex items-center gap-2 px-3 py-2 rounded-lg border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] hover:bg-slate-50 dark:hover:bg-[#1e293b] text-slate-700 dark:text-slate-200 font-semibold text-[13px] transition-colors cursor-pointer shadow-2xs"
                        title="Export Laporan ke format Excel (.xlsx)"
                    >
                        <FileSpreadsheet class="w-4 h-4 text-emerald-600" />
                        <span>Export Excel</span>
                    </button>
                </div>
            </div>

            <!-- Table Data -->
            <div class="overflow-x-auto">
                <table class="w-full border-collapse text-[13px]">
                    <thead>
                        <tr class="bg-slate-50 dark:bg-[#162032] border-b border-slate-200 dark:border-[#1f293d] text-slate-500 dark:text-slate-400">
                            <th class="p-3 px-4 text-center text-[11px] font-bold tracking-wider uppercase w-12">NO</th>
                            <th class="p-3 px-4 text-left text-[11px] font-bold tracking-wider uppercase whitespace-nowrap">TGL MASUK</th>
                            <th class="p-3 px-4 text-left text-[11px] font-bold tracking-wider uppercase">NAMA BARANG PERSEDIAAN</th>
                            <th class="p-3 px-4 text-left text-[11px] font-bold tracking-wider uppercase whitespace-nowrap">NO. DOKUMEN</th>
                            <th class="p-3 px-4 text-left text-[11px] font-bold tracking-wider uppercase whitespace-nowrap">KEMASAN & ISI</th>
                            <th class="p-3 px-4 text-center text-[11px] font-bold tracking-wider uppercase whitespace-nowrap">KUANTITAS MASUK</th>
                            <th class="p-3 px-4 text-right text-[11px] font-bold tracking-wider uppercase whitespace-nowrap">HARGA SATUAN</th>
                            <th class="p-3 px-4 text-right text-[11px] font-bold tracking-wider uppercase whitespace-nowrap">TOTAL NILAI</th>
                            <th class="p-3 px-4 text-left text-[11px] font-bold tracking-wider uppercase">PEMASOK / VENDOR</th>
                            <th class="p-3 px-4 text-left text-[11px] font-bold tracking-wider uppercase whitespace-nowrap">SUMBER DANA</th>
                            <th class="p-3 px-4 text-left text-[11px] font-bold tracking-wider uppercase">KETERANGAN</th>
                        </tr>
                    </thead>
                    <tbody>
                        <template v-if="filtered.length === 0">
                            <tr>
                                <td colspan="11" class="py-16 px-4 text-center">
                                    <div class="flex flex-col items-center justify-center text-slate-400">
                                        <PackageOpen class="w-12 h-12 text-slate-300 dark:text-slate-600 mb-3" stroke-width="1.5" />
                                        <p class="text-slate-700 dark:text-slate-300 font-bold text-sm mb-1">Data tidak ditemukan</p>
                                        <p class="text-xs text-slate-400 dark:text-slate-500 max-w-sm">
                                            Tidak ada riwayat penerimaan barang masuk yang sesuai dengan filter atau pencarian Anda.
                                        </p>
                                    </div>
                                </td>
                            </tr>
                        </template>

                        <tr 
                            v-for="(item, idx) in filtered" 
                            :key="item.id" 
                            class="border-b border-slate-100 dark:border-[#1f293d] hover:bg-slate-50/80 dark:hover:bg-[#162032]/60 transition-colors"
                        >
                            <!-- No -->
                            <td class="p-3 px-4 text-center">
                                <span class="inline-flex items-center justify-center w-7 h-7 rounded-md bg-slate-100 dark:bg-slate-800 text-xs font-bold text-slate-600 dark:text-slate-400">
                                    {{ idx + 1 }}
                                </span>
                            </td>

                            <!-- Tanggal Masuk -->
                            <td class="p-3 px-4 whitespace-nowrap">
                                <div class="flex items-center gap-2 text-slate-700 dark:text-slate-300 font-semibold text-[13px]">
                                    <Calendar class="w-3.5 h-3.5 text-emerald-600 dark:text-emerald-400 shrink-0" />
                                    <span>{{ formatTanggal(item.tanggal_masuk) }}</span>
                                </div>
                            </td>

                            <!-- Nama Barang & Kategori -->
                            <td class="p-3 px-4">
                                <div class="font-bold text-slate-900 dark:text-slate-100 text-[13px] leading-tight">
                                    {{ item.nama_barang }}
                                </div>
                                <div class="text-[11px] text-slate-400 dark:text-slate-500 mt-0.5">
                                    {{ item.kategori }}
                                </div>
                            </td>

                            <!-- No Dokumen -->
                            <td class="p-3 px-4 whitespace-nowrap">
                                <span 
                                    v-if="item.no_dokumen && item.no_dokumen !== '-'" 
                                    class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md bg-slate-100 dark:bg-slate-800/80 border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-300 font-mono text-xs font-semibold"
                                >
                                    <FileText class="w-3 h-3 text-slate-400 shrink-0" />
                                    <span>{{ item.no_dokumen }}</span>
                                </span>
                                <span v-else class="text-slate-400 text-xs">-</span>
                            </td>

                            <!-- Detail Kemasan & Isi -->
                            <td class="p-3 px-4 whitespace-nowrap text-xs text-slate-700 dark:text-slate-300">
                                <template v-if="item.jumlah_kemasan && item.isi_per_kemasan > 1">
                                    <span class="font-semibold text-slate-800 dark:text-slate-200">{{ item.jumlah_kemasan }} {{ item.satuan_kemasan }}</span>
                                    <span class="text-slate-400 dark:text-slate-500 ml-1">(@ {{ item.isi_per_kemasan }} {{ item.satuan }})</span>
                                </template>
                                <template v-else-if="item.jumlah_kemasan">
                                    <span class="text-slate-700 dark:text-slate-300">{{ item.jumlah_kemasan }} {{ item.satuan_kemasan || item.satuan }}</span>
                                </template>
                                <span v-else class="text-slate-400">-</span>
                            </td>

                            <!-- Kuantitas Masuk -->
                            <td class="p-3 px-4 text-center whitespace-nowrap">
                                <span class="font-bold text-emerald-600 dark:text-emerald-400 text-[13px]">
                                    +{{ formatNumber(item.jumlah) }} {{ item.satuan }}
                                </span>
                            </td>

                            <!-- Harga Satuan -->
                            <td class="p-3 px-4 text-right whitespace-nowrap text-[13px] text-slate-700 dark:text-slate-300">
                                <span v-if="item.harga_satuan > 0">
                                    {{ formatRupiah(item.harga_satuan) }}
                                </span>
                                <span v-else class="text-slate-400">-</span>
                            </td>

                            <!-- Total Nilai -->
                            <td class="p-3 px-4 text-right whitespace-nowrap">
                                <span v-if="item.total_nilai > 0" class="font-bold text-slate-900 dark:text-slate-100 text-[13px]">
                                    {{ formatRupiah(item.total_nilai) }}
                                </span>
                                <span v-else class="text-slate-400 text-xs">-</span>
                            </td>

                            <!-- Pemasok / Vendor -->
                            <td class="p-3 px-4 text-[13px] font-semibold text-slate-800 dark:text-slate-200">
                                {{ item.vendor || '-' }}
                            </td>

                            <!-- Sumber Dana -->
                            <td class="p-3 px-4 whitespace-nowrap text-xs text-slate-600 dark:text-slate-400">
                                {{ item.sumber_dana || '-' }}
                            </td>

                            <!-- Keterangan -->
                            <td class="p-3 px-4 text-xs text-slate-500 dark:text-slate-400 max-w-[220px]">
                                <span class="block truncate" :title="item.keterangan">
                                    {{ item.keterangan || '-' }}
                                </span>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Footer Counter Info -->
            <div class="p-4 sm:px-5 border-t border-slate-100 dark:border-[#1f293d] flex items-center justify-between gap-3 flex-wrap bg-white dark:bg-[#111827] text-xs text-slate-500 transition-colors">
                <p class="m-0">
                    Menampilkan <span class="font-bold text-slate-800 dark:text-slate-200">{{ filtered.length }}</span> catatan riwayat penerimaan BHP
                </p>
                <p class="m-0 text-slate-400" v-if="search">
                    Hasil pencarian untuk "<span class="text-slate-600 dark:text-slate-300 font-medium">{{ search }}</span>"
                </p>
            </div>
        </div>

        <!-- ==================== CLEAN MODAL EXPORT LAPORAN ==================== -->
        <div v-if="showExportModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-xs">
            <div class="bg-white dark:bg-[#111827] rounded-2xl border border-slate-200 dark:border-[#1f293d] shadow-2xl w-full max-w-md overflow-hidden animate-in fade-in zoom-in-95 duration-150">
                
                <!-- Modal Header -->
                <div class="p-5 border-b border-slate-100 dark:border-[#1f293d] flex items-center justify-between">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-xl flex items-center justify-center shrink-0"
                            :class="exportType === 'pdf' ? 'bg-rose-50 text-rose-600 dark:bg-rose-950/40 dark:text-rose-400' : 'bg-emerald-50 text-emerald-600 dark:bg-emerald-950/40 dark:text-emerald-400'"
                        >
                            <FileText v-if="exportType === 'pdf'" class="w-5 h-5" />
                            <FileSpreadsheet v-else class="w-5 h-5" />
                        </div>
                        <div>
                            <h3 class="text-base font-bold text-slate-900 dark:text-slate-100 m-0">
                                Export Laporan Rekapitulasi BHP
                            </h3>
                            <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5 m-0">
                                Unduh dokumen laporan format {{ exportType.toUpperCase() }}
                            </p>
                        </div>
                    </div>
                    <button 
                        type="button" 
                        @click="showExportModal = false"
                        class="w-8 h-8 rounded-lg text-slate-400 hover:text-slate-600 hover:bg-slate-100 dark:hover:bg-slate-800 flex items-center justify-center transition cursor-pointer border-0 bg-transparent"
                    >
                        <X class="w-4 h-4" />
                    </button>
                </div>

                <!-- Modal Body -->
                <div class="p-6 space-y-4">
                    
                    <!-- Periode Filter -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="text-xs font-semibold text-slate-600 dark:text-slate-400 block mb-1.5">
                                Tahun Laporan
                            </label>
                            <select 
                                v-model="exportTahun"
                                class="w-full h-10 px-3 rounded-xl border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] text-xs text-slate-800 dark:text-slate-200 cursor-pointer transition-colors focus:border-[#499a13] focus:ring-1 focus:ring-[#499a13] focus:outline-none"
                                style="outline: none !important;"
                            >
                                <option value="">Semua Tahun</option>
                                <option v-for="t in tahunList" :key="t" :value="t">{{ t }}</option>
                            </select>
                        </div>

                        <div>
                            <label class="text-xs font-semibold text-slate-600 dark:text-slate-400 block mb-1.5">
                                Bulan Laporan
                            </label>
                            <select 
                                v-model="exportBulan"
                                class="w-full h-10 px-3 rounded-xl border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] text-xs text-slate-800 dark:text-slate-200 cursor-pointer transition-colors focus:border-[#499a13] focus:ring-1 focus:ring-[#499a13] focus:outline-none"
                                style="outline: none !important;"
                            >
                                <option value="">Semua Bulan</option>
                                <option v-for="b in bulanOptions" :key="b.value" :value="b.value">{{ b.label }}</option>
                            </select>
                        </div>
                    </div>

                    <!-- Keterangan Laporan Rekapitulasi -->
                    <div class="p-3.5 rounded-xl bg-slate-50 dark:bg-[#162032] border border-slate-200/80 dark:border-[#1f293d] text-xs text-slate-600 dark:text-slate-400 space-y-1.5">
                        <div class="font-bold text-slate-800 dark:text-slate-200 flex items-center gap-1.5">
                            <span class="w-1.5 h-1.5 rounded-full bg-[#499a13]"></span>
                            Struktur Laporan Rekapitulasi BHP:
                        </div>
                        <p class="text-[11px] leading-relaxed m-0 text-slate-500 dark:text-slate-400">
                            Memuat daftar barang persediaan, rincian tanggal &amp; kuantitas pengadaan masuk, total akumulasi masuk, total nilai belanja, dan sisa stok fisik saat ini.
                        </p>
                    </div>

                </div>

                <!-- Modal Footer -->
                <div class="p-4 sm:px-6 bg-slate-50 dark:bg-[#162032] border-t border-slate-100 dark:border-[#1f293d] flex items-center justify-end gap-2.5">
                    <button 
                        type="button" 
                        @click="showExportModal = false"
                        class="px-4 py-2 rounded-xl border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#111827] text-xs font-bold text-slate-700 dark:text-slate-300 hover:bg-slate-50 transition cursor-pointer"
                    >
                        Batal
                    </button>

                    <button 
                        type="button" 
                        @click="executeExport"
                        class="inline-flex items-center gap-2 px-4 py-2 rounded-xl text-white text-xs font-bold transition shadow-xs cursor-pointer border-0"
                        :class="exportType === 'pdf' ? 'bg-rose-600 hover:bg-rose-700 shadow-rose-600/20' : 'bg-emerald-600 hover:bg-emerald-700 shadow-emerald-600/20'"
                    >
                        <Download class="w-3.5 h-3.5" />
                        <span>Unduh {{ exportType === 'pdf' ? 'Dokumen PDF' : 'File Excel' }}</span>
                    </button>
                </div>

            </div>
        </div>

    </AuthenticatedLayout>
</template>
