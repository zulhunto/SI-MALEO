<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import KopSurat from '@/Components/KopSurat.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { ref, computed } from 'vue';
import { 
    Printer, 
    FileText, 
    FileSpreadsheet, 
    ArrowLeft, 
    Search, 
    RotateCcw,
    PackagePlus,
    Boxes,
    Coins,
    ClipboardList,
    Layers,
    Calendar
} from 'lucide-vue-next';

const props = defineProps({
    rekapBarang: {
        type: Array,
        default: () => []
    },
    transaksiList: {
        type: Array,
        default: () => []
    },
    barangList: {
        type: Array,
        default: () => []
    },
    kategoriList: {
        type: Array,
        default: () => []
    },
    sumberDanaList: {
        type: Array,
        default: () => []
    },
    tahuns: {
        type: Array,
        default: () => []
    },
    filterTahun: {
        type: String,
        default: ''
    },
    filterBulan: {
        type: String,
        default: ''
    },
    filterBarang: {
        type: String,
        default: ''
    },
    filterKategori: {
        type: String,
        default: ''
    },
    filterSumberDana: {
        type: String,
        default: ''
    },
    totalTransaksi: {
        type: Number,
        default: 0
    },
    totalUnitMasuk: {
        type: Number,
        default: 0
    },
    totalNilaiMasuk: {
        type: Number,
        default: 0
    },
    totalJenisBarang: {
        type: Number,
        default: 0
    },
    ttdWakaUri: {
        type: String,
        default: ''
    }
});

const activeTab = ref('rekap'); // 'rekap' | 'transaksi'
const search = ref('');
const selectedTahun = ref(props.filterTahun || new Date().getFullYear().toString());
const selectedBulan = ref(props.filterBulan || '');
const selectedBarang = ref(props.filterBarang || '');
const selectedKategori = ref(props.filterKategori || '');

const bulanList = [
    { value: '', label: 'Semua Bulan' },
    { value: '1', label: 'Januari' },
    { value: '2', label: 'Februari' },
    { value: '3', label: 'Maret' },
    { value: '4', label: 'April' },
    { value: '5', label: 'Mei' },
    { value: '6', label: 'Juni' },
    { value: '7', label: 'Juli' },
    { value: '8', label: 'Agustus' },
    { value: '9', label: 'September' },
    { value: '10', label: 'Oktober' },
    { value: '11', label: 'November' },
    { value: '12', label: 'Desember' },
];

function applyFilter() {
    router.get('/laporan/penerimaan-bhp', {
        tahun: selectedTahun.value || undefined,
        bulan: selectedBulan.value || undefined,
        aset_id: selectedBarang.value || undefined,
        kategori: selectedKategori.value || undefined,
    }, { 
        preserveState: true,
        replace: true 
    });
}

function resetFilter() {
    search.value = '';
    selectedTahun.value = new Date().getFullYear().toString();
    selectedBulan.value = '';
    selectedBarang.value = '';
    selectedKategori.value = '';
    applyFilter();
}

// Client-side text search on filtered Rekapitulasi dataset
const filteredRekap = computed(() => {
    return props.rekapBarang.filter(item => {
        const q = search.value.toLowerCase().trim();
        if (!q) return true;

        return (item.nama_barang || '').toLowerCase().includes(q) ||
            (item.kode_barang || '').toLowerCase().includes(q) ||
            (item.kategori || '').toLowerCase().includes(q) ||
            (item.satuan || '').toLowerCase().includes(q);
    });
});

// Client-side text search on filtered Transaksi dataset
const filteredTransaksi = computed(() => {
    return props.transaksiList.filter(item => {
        const q = search.value.toLowerCase().trim();
        if (!q) return true;

        return (item.nama_barang || '').toLowerCase().includes(q) ||
            (item.kode_barang || '').toLowerCase().includes(q) ||
            (item.no_dokumen || '').toLowerCase().includes(q) ||
            (item.vendor || '').toLowerCase().includes(q) ||
            (item.sumber_dana || '').toLowerCase().includes(q) ||
            (item.keterangan || '').toLowerCase().includes(q) ||
            (item.dicatat_oleh || '').toLowerCase().includes(q);
    });
});

const totalUnitMasukFiltered = computed(() => {
    return filteredRekap.value.reduce((acc, curr) => acc + (Number(curr.total_kuantitas) || 0), 0);
});

const totalNilaiMasukFiltered = computed(() => {
    return filteredRekap.value.reduce((acc, curr) => acc + (Number(curr.total_nilai) || 0), 0);
});

const namaBulanTerpilih = computed(() => {
    if (!selectedBulan.value) return null;
    const found = bulanList.find(b => b.value === String(selectedBulan.value));
    return found ? found.label : null;
});

const todayDateFormatted = computed(() => {
    return new Date().toLocaleDateString('id-ID', {
        day: 'numeric',
        month: 'long',
        year: 'numeric'
    });
});

function formatRupiah(val) {
    return 'Rp ' + Number(val || 0).toLocaleString('id-ID');
}

function formatNumber(val) {
    return Number(val || 0).toLocaleString('id-ID');
}

function formatTanggalIndo(tglStr) {
    if (!tglStr) return '-';
    try {
        const d = new Date(tglStr);
        return d.toLocaleDateString('id-ID', {
            day: '2-digit',
            month: 'short',
            year: 'numeric'
        });
    } catch {
        return tglStr;
    }
}

function cetak() {
    window.print();
}

function exportPdf() {
    const params = new URLSearchParams();
    if (selectedTahun.value) params.append('tahun', selectedTahun.value);
    if (selectedBulan.value) params.append('bulan', selectedBulan.value);
    if (selectedBarang.value) params.append('aset_id', selectedBarang.value);
    if (selectedKategori.value) params.append('kategori', selectedKategori.value);
    window.location.href = `/laporan/penerimaan-bhp/export-pdf?${params.toString()}`;
}

function exportExcel() {
    const params = new URLSearchParams();
    if (selectedTahun.value) params.append('tahun', selectedTahun.value);
    if (selectedBulan.value) params.append('bulan', selectedBulan.value);
    if (selectedBarang.value) params.append('aset_id', selectedBarang.value);
    if (selectedKategori.value) params.append('kategori', selectedKategori.value);
    window.location.href = `/laporan/penerimaan-bhp/export-excel?${params.toString()}`;
}
</script>

<template>
    <Head title="Laporan Rekapitulasi Penerimaan BHP" />
    <AuthenticatedLayout page-title="Laporan">

        <!-- Header Screen Only -->
        <div class="print-hide flex items-center justify-between mb-5 flex-wrap gap-3">
            <div class="flex items-center gap-3">
                <Link href="/laporan" title="Kembali ke Pusat Laporan" class="w-9 h-9 rounded-xl bg-white dark:bg-[#162032] border border-slate-200 dark:border-[#1f293d] inline-flex items-center justify-center text-slate-600 dark:text-slate-300 hover:border-slate-300 dark:hover:border-slate-600 hover:text-[#499a13] transition-colors shadow-xs">
                    <ArrowLeft class="w-4 h-4" />
                </Link>
                <div>
                    <h2 class="text-xl font-extrabold text-slate-900 dark:text-white mb-0.5">Laporan Rekapitulasi Penerimaan BHP</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400">Laporan resmi rekapitulasi pengadaan barang masuk dan persediaan barang habis pakai.</p>
                </div>
            </div>
            <div class="flex gap-2 flex-wrap items-center">
                <button @click="exportExcel" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-xs font-bold text-white border-0 cursor-pointer shadow-xs transition-colors">
                    <FileSpreadsheet class="w-4 h-4" />
                    Unduh Excel
                </button>
                <button @click="exportPdf" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-xs font-bold text-white border-0 cursor-pointer shadow-xs transition-colors">
                    <FileText class="w-4 h-4" />
                    Unduh PDF
                </button>
                <button @click="cetak" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-[#499a13] hover:bg-[#3d8210] text-xs font-bold text-white border-0 cursor-pointer shadow-md transition-colors">
                    <Printer class="w-4 h-4" />
                    Cetak Laporan
                </button>
            </div>
        </div>

        <!-- Stats Strip (Gaya Standar Sistem MALEO) -->
        <div class="print-hide grid grid-cols-2 sm:grid-cols-2 md:grid-cols-4 gap-3 mb-6">
            <div class="bg-white dark:bg-[#111827] rounded-xl p-3.5 sm:p-4 border border-slate-100 dark:border-[#1f293d] shadow-sm transition-colors">
                <div class="flex items-center justify-between mb-2">
                    <p class="text-[11px] text-slate-400 dark:text-slate-500 font-semibold uppercase tracking-wider m-0">Total Transaksi</p>
                    <PackagePlus class="w-4 h-4 text-[#499a13]" />
                </div>
                <p class="text-lg font-extrabold mb-0.5 text-slate-900 dark:text-slate-100">{{ totalTransaksi }} Transaksi</p>
                <p class="text-[11px] text-slate-400 dark:text-slate-500 m-0">penerimaan &amp; restock masuk</p>
            </div>

            <div class="bg-white dark:bg-[#111827] rounded-xl p-3.5 sm:p-4 border border-slate-100 dark:border-[#1f293d] shadow-sm transition-colors">
                <div class="flex items-center justify-between mb-2">
                    <p class="text-[11px] text-slate-400 dark:text-slate-500 font-semibold uppercase tracking-wider m-0">Total Unit Masuk</p>
                    <Boxes class="w-4 h-4 text-blue-500" />
                </div>
                <p class="text-lg font-extrabold mb-0.5 text-blue-600 dark:text-blue-400">+{{ formatNumber(totalUnitMasuk) }} Unit</p>
                <p class="text-[11px] text-slate-400 dark:text-slate-500 m-0">kuantitas persediaan masuk</p>
            </div>

            <div class="bg-white dark:bg-[#111827] rounded-xl p-3.5 sm:p-4 border border-slate-100 dark:border-[#1f293d] shadow-sm transition-colors">
                <div class="flex items-center justify-between mb-2">
                    <p class="text-[11px] text-slate-400 dark:text-slate-500 font-semibold uppercase tracking-wider m-0">Total Nilai Pengadaan</p>
                    <Coins class="w-4 h-4 text-purple-500" />
                </div>
                <p class="text-lg font-extrabold mb-0.5 text-purple-600 dark:text-purple-400">{{ formatRupiah(totalNilaiMasuk) }}</p>
                <p class="text-[11px] text-slate-400 dark:text-slate-500 m-0">anggaran belanja BHP</p>
            </div>

            <div class="bg-white dark:bg-[#111827] rounded-xl p-3.5 sm:p-4 border border-slate-100 dark:border-[#1f293d] shadow-sm transition-colors">
                <div class="flex items-center justify-between mb-2">
                    <p class="text-[11px] text-slate-400 dark:text-slate-500 font-semibold uppercase tracking-wider m-0">Jenis Barang BHP</p>
                    <ClipboardList class="w-4 h-4 text-orange-500" />
                </div>
                <p class="text-lg font-extrabold mb-0.5 text-slate-900 dark:text-slate-100">{{ totalJenisBarang }} Item</p>
                <p class="text-[11px] text-slate-400 dark:text-slate-500 m-0">terdata dalam rekapitulasi</p>
            </div>
        </div>

        <!-- Filter & View Mode Toolbar Screen Only -->
        <div class="print-hide bg-white dark:bg-[#111827] rounded-xl border border-slate-200 dark:border-[#1f293d] p-4 mb-6 flex flex-col gap-3 shadow-xs">
            <div class="flex items-center justify-between gap-3 flex-wrap border-b border-slate-100 dark:border-[#1f293d] pb-3">
                <!-- Mode Tampilan Tab -->
                <div class="flex gap-2">
                    <button 
                        @click="activeTab = 'rekap'"
                        class="px-4 py-2 rounded-xl text-xs font-bold cursor-pointer transition-colors flex items-center gap-1.5"
                        :class="activeTab === 'rekap' 
                            ? 'border border-[#499a13] bg-[#f3fbee] dark:bg-[#499a13]/20 text-[#35740d] dark:text-[#a3e635]' 
                            : 'border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] text-slate-500 dark:text-slate-400 hover:bg-slate-50 dark:hover:bg-[#1f293d]'">
                        <Layers class="w-3.5 h-3.5" />
                        Rekapitulasi per Barang
                    </button>
                    <button 
                        @click="activeTab = 'transaksi'"
                        class="px-4 py-2 rounded-xl text-xs font-bold cursor-pointer transition-colors flex items-center gap-1.5"
                        :class="activeTab === 'transaksi' 
                            ? 'border border-[#499a13] bg-[#f3fbee] dark:bg-[#499a13]/20 text-[#35740d] dark:text-[#a3e635]' 
                            : 'border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] text-slate-500 dark:text-slate-400 hover:bg-slate-50 dark:hover:bg-[#1f293d]'">
                        <Calendar class="w-3.5 h-3.5" />
                        Rincian Transaksi Masuk
                    </button>
                </div>

                <div class="text-xs text-slate-500 dark:text-slate-400">
                    Menampilkan <span class="font-bold text-slate-800 dark:text-slate-200">{{ activeTab === 'rekap' ? filteredRekap.length : filteredTransaksi.length }}</span> data
                </div>
            </div>

            <div class="flex gap-3 flex-wrap items-center">
                <!-- Cari -->
                <div class="relative flex-1 min-w-[200px]">
                    <Search class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" />
                    <input 
                        v-model="search" 
                        type="text" 
                        placeholder="Cari barang, kode, faktur, vendor..." 
                        class="w-full pl-9 pr-3 py-2 rounded-lg border border-slate-200 dark:border-[#1f293d] text-[13px] text-slate-800 dark:text-slate-200 outline-none bg-white dark:bg-[#162032] focus:border-[#499a13]" 
                    />
                </div>

                <!-- Filter Tahun -->
                <select 
                    v-model="selectedTahun" 
                    @change="applyFilter" 
                    class="px-3 py-2 rounded-lg border border-slate-200 dark:border-[#1f293d] text-[13px] text-slate-800 dark:text-slate-200 outline-none bg-white dark:bg-[#162032] min-w-[125px] focus:border-[#499a13]"
                >
                    <option value="">Semua Tahun</option>
                    <option v-for="thn in tahuns" :key="thn" :value="thn">Tahun {{ thn }}</option>
                </select>

                <!-- Filter Bulan -->
                <select 
                    v-model="selectedBulan" 
                    @change="applyFilter" 
                    class="px-3 py-2 rounded-lg border border-slate-200 dark:border-[#1f293d] text-[13px] text-slate-800 dark:text-slate-200 outline-none bg-white dark:bg-[#162032] min-w-[135px] focus:border-[#499a13]"
                >
                    <option v-for="b in bulanList" :key="b.value" :value="b.value">{{ b.label }}</option>
                </select>

                <!-- Filter Kategori -->
                <select 
                    v-if="kategoriList.length > 0"
                    v-model="selectedKategori" 
                    @change="applyFilter" 
                    class="px-3 py-2 rounded-lg border border-slate-200 dark:border-[#1f293d] text-[13px] text-slate-800 dark:text-slate-200 outline-none bg-white dark:bg-[#162032] min-w-[150px] focus:border-[#499a13]"
                >
                    <option value="">Semua Kategori</option>
                    <option v-for="kat in kategoriList" :key="kat" :value="kat">{{ kat }}</option>
                </select>

                <!-- Filter Barang -->
                <select 
                    v-model="selectedBarang" 
                    @change="applyFilter" 
                    class="px-3 py-2 rounded-lg border border-slate-200 dark:border-[#1f293d] text-[13px] text-slate-800 dark:text-slate-200 outline-none bg-white dark:bg-[#162032] min-w-[170px] focus:border-[#499a13]"
                >
                    <option value="">Semua Barang BHP</option>
                    <option v-for="brg in barangList" :key="brg.id" :value="brg.id">{{ brg.nama_barang }}</option>
                </select>

                <!-- Reset Filter -->
                <button 
                    @click="resetFilter" 
                    title="Reset Filter"
                    class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg border border-slate-200 dark:border-[#1f293d] text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800 text-xs font-semibold cursor-pointer transition-colors"
                >
                    <RotateCcw class="w-3.5 h-3.5" />
                    Reset
                </button>
            </div>
        </div>

        <!-- Printable Document Area (Kertas A4 Resmi Landscape) -->
        <div id="print-area" class="bg-white border border-slate-200 rounded-xl p-8 text-black shadow-xs print:border-none print:shadow-none print:p-0 print:m-0 print:rounded-none">
            
            <!-- Kop Surat Resmi -->
            <KopSurat :landscape="true" />

            <!-- Judul Dokumen -->
            <div style="text-align:center;margin:16px 0 20px 0;">
                <h3 style="font-family:'Bookman Old Style',Georgia,serif;font-size:15pt;font-weight:bold;margin:0 0 4px 0;text-transform:uppercase;letter-spacing:0.5px;">
                    LAPORAN REKAPITULASI BARANG HABIS PAKAI (PENERIMAAN)
                </h3>
                <p style="font-family:'Bookman Old Style',Georgia,serif;font-size:11pt;font-weight:bold;margin:0 0 4px 0;text-transform:uppercase;">
                    SMK NEGERI 1 GORONTALO
                </p>
                <p style="font-size:10pt;color:#334155;margin:0;font-weight:600;">
                    <span v-if="namaBulanTerpilih">Periode: Bulan {{ namaBulanTerpilih }} {{ selectedTahun ? 'Tahun ' + selectedTahun : '' }}</span>
                    <span v-else-if="selectedTahun">Periode: Tahun {{ selectedTahun }}</span>
                    <span v-else>Periode: Seluruh Riwayat Terdata</span>
                </p>
            </div>

            <!-- ================= TABEL 1: REKAPITULASI PER BARANG (FORMAT UTAMA PDF) ================= -->
            <table v-if="activeTab === 'rekap'" style="width:100%;border-collapse:collapse;font-size:9.5pt;margin-top:12px;color:#000;">
                <thead>
                    <tr style="background-color:#f1f5f9;">
                        <th style="border:1px solid #64748b;padding:6px 4px;width:4%;text-align:center;">NO</th>
                        <th style="border:1px solid #64748b;padding:6px 8px;width:20%;text-align:left;">NAMA BARANG PERSEDIAAN</th>
                        <th style="border:1px solid #64748b;padding:6px 6px;width:10%;text-align:center;">KATEGORI</th>
                        <th style="border:1px solid #64748b;padding:6px 6px;width:7%;text-align:center;">SATUAN</th>
                        <th style="border:1px solid #64748b;padding:6px 6px;width:12%;text-align:center;">KEMASAN PENGADAAN</th>
                        <th style="border:1px solid #64748b;padding:6px 8px;width:22%;text-align:left;">RINCIAN TGL &amp; JUMLAH MASUK</th>
                        <th style="border:1px solid #64748b;padding:6px 6px;width:9%;text-align:right;">TOTAL MASUK</th>
                        <th style="border:1px solid #64748b;padding:6px 6px;width:9%;text-align:right;">TOTAL NILAI</th>
                        <th style="border:1px solid #64748b;padding:6px 6px;width:7%;text-align:right;">SISA STOK</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="(item, idx) in filteredRekap" :key="item.aset_id || idx" style="border-bottom:1px solid #cbd5e1;">
                        <td style="border:1px solid #64748b;padding:6px 4px;text-align:center;font-weight:bold;vertical-align:top;">{{ idx + 1 }}</td>
                        <td style="border:1px solid #64748b;padding:6px 8px;vertical-align:top;">
                            <strong style="color:#0f172a;">{{ item.nama_barang }}</strong>
                            <div v-if="item.kode_barang && item.kode_barang !== '-'" style="font-family:monospace;font-size:8pt;color:#64748b;">
                                {{ item.kode_barang }}
                            </div>
                        </td>
                        <td style="border:1px solid #64748b;padding:6px 6px;text-align:center;vertical-align:top;">{{ item.kategori }}</td>
                        <td style="border:1px solid #64748b;padding:6px 6px;text-align:center;vertical-align:top;">{{ item.satuan }}</td>
                        <td style="border:1px solid #64748b;padding:6px 6px;text-align:center;vertical-align:top;">
                            <span v-if="item.satuan_kemasan && item.isi_per_kemasan > 1">
                                {{ item.satuan_kemasan }} <br><span style="font-size:8pt;color:#64748b;">(@ {{ item.isi_per_kemasan }} {{ item.satuan }})</span>
                            </span>
                            <span v-else>{{ item.satuan }}</span>
                        </td>
                        <td style="border:1px solid #64748b;padding:6px 8px;vertical-align:top;">
                            <div v-if="item.riwayat_masuk && item.riwayat_masuk.length > 0">
                                <div v-for="(rw, rIdx) in item.riwayat_masuk" :key="rIdx" style="font-size:8.5pt;line-height:1.35;padding:1px 0;border-bottom:1px dotted #e2e8f0;">
                                    <span style="color:#475569;font-weight:600;">{{ rw.tanggal }}:</span>
                                    <strong style="color:#15803d;margin-left:4px;">+{{ formatNumber(rw.jumlah) }} {{ rw.satuan }}</strong>
                                    <span v-if="rw.kemasan" style="color:#64748b;font-size:8pt;margin-left:4px;">({{ rw.kemasan }})</span>
                                </div>
                            </div>
                            <span v-else style="color:#94a3b8;font-style:italic;">-</span>
                        </td>
                        <td style="border:1px solid #64748b;padding:6px 6px;text-align:right;font-weight:bold;color:#15803d;vertical-align:top;">
                            +{{ formatNumber(item.total_kuantitas) }} {{ item.satuan }}
                        </td>
                        <td style="border:1px solid #64748b;padding:6px 6px;text-align:right;font-weight:bold;vertical-align:top;">
                            {{ formatRupiah(item.total_nilai) }}
                        </td>
                        <td style="border:1px solid #64748b;padding:6px 6px;text-align:right;font-weight:bold;color:#0284c7;vertical-align:top;">
                            {{ formatNumber(item.stok_sekarang) }} {{ item.satuan }}
                        </td>
                    </tr>
                    <tr v-if="filteredRekap.length === 0">
                        <td colspan="9" style="border:1px solid #64748b;padding:24px;text-align:center;color:#64748b;font-style:italic;">
                            Tidak ada data penerimaan persediaan barang habis pakai pada periode ini.
                        </td>
                    </tr>
                </tbody>
                <tfoot v-if="filteredRekap.length > 0">
                    <tr style="background-color:#f8fafc;font-weight:bold;">
                        <td colspan="6" style="border:1px solid #64748b;padding:8px;text-align:right;">
                            TOTAL KESELURUHAN ({{ filteredRekap.length }} JENIS BARANG):
                        </td>
                        <td style="border:1px solid #64748b;padding:8px 6px;text-align:right;color:#15803d;">
                            +{{ formatNumber(totalUnitMasukFiltered) }} Unit
                        </td>
                        <td style="border:1px solid #64748b;padding:8px 6px;text-align:right;color:#0f172a;">
                            {{ formatRupiah(totalNilaiMasukFiltered) }}
                        </td>
                        <td style="border:1px solid #64748b;padding:8px 6px;text-align:center;">-</td>
                    </tr>
                </tfoot>
            </table>

            <!-- ================= TABEL 2: RINCIAN TRANSAKSI MASUK ================= -->
            <table v-else style="width:100%;border-collapse:collapse;font-size:9.5pt;margin-top:12px;color:#000;">
                <thead>
                    <tr style="background-color:#f1f5f9;">
                        <th style="border:1px solid #64748b;padding:6px 4px;width:4%;text-align:center;">NO</th>
                        <th style="border:1px solid #64748b;padding:6px 6px;width:10%;text-align:center;">TANGGAL MASUK</th>
                        <th style="border:1px solid #64748b;padding:6px 8px;width:13%;text-align:left;">NO. DOKUMEN</th>
                        <th style="border:1px solid #64748b;padding:6px 8px;width:20%;text-align:left;">NAMA BARANG</th>
                        <th style="border:1px solid #64748b;padding:6px 6px;width:10%;text-align:center;">KATEGORI</th>
                        <th style="border:1px solid #64748b;padding:6px 6px;width:9%;text-align:right;">JUMLAH</th>
                        <th style="border:1px solid #64748b;padding:6px 6px;width:10%;text-align:right;">HARGA SATUAN</th>
                        <th style="border:1px solid #64748b;padding:6px 6px;width:11%;text-align:right;">TOTAL NILAI</th>
                        <th style="border:1px solid #64748b;padding:6px 8px;width:13%;text-align:left;">VENDOR / SUMBER DANA</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="(trx, idx) in filteredTransaksi" :key="trx.id || idx" style="border-bottom:1px solid #cbd5e1;">
                        <td style="border:1px solid #64748b;padding:6px 4px;text-align:center;font-weight:bold;vertical-align:middle;">{{ idx + 1 }}</td>
                        <td style="border:1px solid #64748b;padding:6px 6px;text-align:center;vertical-align:middle;">{{ formatTanggalIndo(trx.tanggal_masuk) }}</td>
                        <td style="border:1px solid #64748b;padding:6px 8px;font-family:monospace;font-size:8.5pt;vertical-align:middle;">{{ trx.no_dokumen }}</td>
                        <td style="border:1px solid #64748b;padding:6px 8px;vertical-align:middle;">
                            <strong>{{ trx.nama_barang }}</strong>
                            <div v-if="trx.kemasan" style="font-size:8pt;color:#64748b;">Kemasan: {{ trx.kemasan }}</div>
                        </td>
                        <td style="border:1px solid #64748b;padding:6px 6px;text-align:center;vertical-align:middle;">{{ trx.kategori }}</td>
                        <td style="border:1px solid #64748b;padding:6px 6px;text-align:right;font-weight:bold;color:#15803d;vertical-align:middle;">
                            +{{ formatNumber(trx.jumlah) }} {{ trx.satuan }}
                        </td>
                        <td style="border:1px solid #64748b;padding:6px 6px;text-align:right;vertical-align:middle;">
                            {{ formatRupiah(trx.harga_satuan) }}
                        </td>
                        <td style="border:1px solid #64748b;padding:6px 6px;text-align:right;font-weight:bold;vertical-align:middle;">
                            {{ formatRupiah(trx.total_nilai) }}
                        </td>
                        <td style="border:1px solid #64748b;padding:6px 8px;vertical-align:middle;">
                            <div>{{ trx.vendor }}</div>
                            <div v-if="trx.sumber_dana && trx.sumber_dana !== '-'" style="font-size:8pt;color:#64748b;">Dana: {{ trx.sumber_dana }}</div>
                        </td>
                    </tr>
                    <tr v-if="filteredTransaksi.length === 0">
                        <td colspan="9" style="border:1px solid #64748b;padding:24px;text-align:center;color:#64748b;font-style:italic;">
                            Tidak ada data transaksi penerimaan persediaan barang habis pakai pada periode ini.
                        </td>
                    </tr>
                </tbody>
                <tfoot v-if="filteredTransaksi.length > 0">
                    <tr style="background-color:#f8fafc;font-weight:bold;">
                        <td colspan="5" style="border:1px solid #64748b;padding:8px;text-align:right;">
                            TOTAL KESELURUHAN ({{ filteredTransaksi.length }} TRANSAKSI):
                        </td>
                        <td style="border:1px solid #64748b;padding:8px 6px;text-align:right;color:#15803d;">
                            +{{ formatNumber(filteredTransaksi.reduce((a, c) => a + (Number(c.jumlah) || 0), 0)) }} Unit
                        </td>
                        <td style="border:1px solid #64748b;padding:8px 6px;text-align:center;">-</td>
                        <td style="border:1px solid #64748b;padding:8px 6px;text-align:right;color:#0f172a;">
                            {{ formatRupiah(filteredTransaksi.reduce((a, c) => a + (Number(c.total_nilai) || 0), 0)) }}
                        </td>
                        <td style="border:1px solid #64748b;padding:8px 6px;text-align:center;">-</td>
                    </tr>
                </tfoot>
            </table>

            <!-- Blok Tanda Tangan Resmi -->
            <div class="ttd-area" style="margin-top:28px;">
                <table style="width:100%;border:none !important;">
                    <tr style="border:none !important;">
                        <td style="width:60%;border:none !important;text-align:left;vertical-align:top;padding:4px;">
                            <p style="margin:0 0 2px 0;font-size:9pt;">Mengetahui / Disiapkan oleh:</p>
                            <p style="margin:0 0 8px 0;font-weight:bold;font-size:9.5pt;">Petugas Pengurus Barang Inventaris</p>
                            <div style="height:48px;"></div>
                            <p style="margin:0;font-weight:bold;font-size:9.5pt;"><u>(.......................................................)</u></p>
                            <p style="margin:2px 0 0 0;font-size:8.5pt;color:#475569;">SMK Negeri 1 Gorontalo</p>
                        </td>
                        <td style="width:40%;border:none !important;text-align:center;vertical-align:top;padding:4px;">
                            <p style="margin:0 0 2px 0;font-size:9pt;">Gorontalo, {{ todayDateFormatted }}</p>
                            <p style="margin:0 0 6px 0;font-weight:bold;font-size:9.5pt;">Wakil Kepala Sekolah Bidang Sarana &amp; Prasarana</p>
                            <div style="height:48px;margin:4px auto;text-align:center;">
                                <img v-if="ttdWakaUri" :src="ttdWakaUri" style="width:46px;height:46px;display:inline-block;vertical-align:middle;" alt="QR TTD Waka" />
                                <div v-else style="height:46px;"></div>
                            </div>
                            <p style="margin:0;font-weight:bold;font-size:9.5pt;"><u>Sendy Trias Nugraha, S.Kom</u></p>
                            <p style="margin:2px 0 0 0;font-size:8.5pt;color:#475569;">NIP. 198301042015021001</p>
                        </td>
                    </tr>
                </table>
            </div>

        </div>

    </AuthenticatedLayout>
</template>

<style>
/* Format Cetak Buku Rekapitulasi Penerimaan BHP: A4 Landscape */
@media print {
    @page {
        size: A4 landscape;
        margin: 8mm 10mm;
    }

    aside,
    .sidebar-wrapper,
    .navbar-header,
    nav,
    .print-hide,
    .no-print {
        display: none !important;
        visibility: hidden !important;
        height: 0 !important;
        width: 0 !important;
        overflow: hidden !important;
    }

    #print-area {
        position: static !important;
        left: auto !important;
        top: auto !important;
        width: 100% !important;
        max-width: 100% !important;
        margin: 0 !important;
        padding: 0 !important;
        border: none !important;
        box-shadow: none !important;
        background: #ffffff !important;
        color: #000000 !important;
    }

    #print-area table {
        width: 100% !important;
        border-collapse: collapse !important;
        font-size: 8.5pt !important;
    }

    #print-area th,
    #print-area td {
        border: 1px solid #000000 !important;
        color: #000000 !important;
        padding: 4px 6px !important;
    }

    #print-area thead th {
        background-color: #f1f5f9 !important;
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
    }

    .ttd-area {
        page-break-inside: avoid !important;
        margin-top: 24px !important;
    }
}
</style>

