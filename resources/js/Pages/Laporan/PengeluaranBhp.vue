<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import KopSurat from '@/Components/KopSurat.vue';
import Modal from '@/Components/Modal.vue';
import SignaturePad from '@/Components/SignaturePad.vue';
import { useToast } from '@/Composables/useToast';
import { Head, Link, router } from '@inertiajs/vue3';
import { ref, computed } from 'vue';
import { 
    Printer, 
    FileText, 
    FileSpreadsheet, 
    ArrowLeft, 
    Search, 
    RotateCcw,
    ClipboardList,
    TrendingDown,
    Calendar,
    Package,
    PenTool,
    Trash2,
    Check,
    CheckCircle2
} from 'lucide-vue-next';

const { addToast } = useToast();

const props = defineProps({
    pengeluaranProp: {
        type: Array,
        default: () => []
    },
    barangList: {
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
    totalPengeluaran: {
        type: Number,
        default: 0
    },
    totalBarangKeluar: {
        type: Number,
        default: 0
    },
    totalBulanIni: {
        type: Number,
        default: 0
    },
    module: {
        type: String,
        default: 'laporan'
    },
    backUrl: {
        type: String,
        default: ''
    },
    backLabel: {
        type: String,
        default: ''
    },
    ttdWakaUri: {
        type: String,
        default: ''
    }
});

const search = ref('');
const selectedTahun = ref(props.filterTahun || new Date().getFullYear().toString());
const selectedBulan = ref(props.filterBulan || '');
const selectedBarang = ref(props.filterBarang || '');

const effectiveBackUrl = computed(() => {
    if (props.backUrl) return props.backUrl;
    if (typeof window !== 'undefined') {
        const p = new URLSearchParams(window.location.search);
        if (p.get('from') === 'operator' || window.location.pathname.startsWith('/operator')) {
            return '/operator/pengeluaran-bhp';
        }
    }
    return props.module === 'operator' ? '/operator/pengeluaran-bhp' : '/laporan';
});

const isOperatorContext = computed(() => {
    return effectiveBackUrl.value.includes('operator');
});

const effectiveBackLabel = computed(() => {
    if (props.backLabel) return props.backLabel;
    return isOperatorContext.value ? 'Modul Pengeluaran BHP' : 'Pusat Laporan';
});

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
    const basePath = typeof window !== 'undefined' ? window.location.pathname : (isOperatorContext.value ? '/operator/pengeluaran-bhp/laporan' : '/laporan/pengeluaran-bhp');
    const params = {
        tahun: selectedTahun.value || undefined,
        bulan: selectedBulan.value || undefined,
        aset_id: selectedBarang.value || undefined,
    };
    if (isOperatorContext.value && !basePath.startsWith('/operator')) {
        params.from = 'operator';
    }
    router.get(basePath, params, { 
        preserveState: true,
        replace: true 
    });
}

function resetFilter() {
    search.value = '';
    selectedTahun.value = new Date().getFullYear().toString();
    selectedBulan.value = '';
    selectedBarang.value = '';
    applyFilter();
}

// Client-side text search on filtered dataset
const filteredData = computed(() => {
    return props.pengeluaranProp.filter(item => {
        const q = search.value.toLowerCase().trim();
        if (!q) return true;

        return (item.nama_barang || '').toLowerCase().includes(q) ||
            (item.kode_barang || '').toLowerCase().includes(q) ||
            (item.penerima || '').toLowerCase().includes(q) ||
            (item.keterangan || '').toLowerCase().includes(q) ||
            (item.dicatat_oleh || '').toLowerCase().includes(q) ||
            String(item.no_urut).includes(q);
    });
});

const totalJumlahFiltered = computed(() => {
    return filteredData.value.reduce((acc, curr) => acc + (Number(curr.jumlah) || 0), 0);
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

// Modal Paraf State
const showParafModal = ref(false);
const targetParafItem = ref(null);
const parafValue = ref('');
const isSavingParaf = ref(false);
const applyToSameGroup = ref(true);

function openParafModal(item) {
    targetParafItem.value = item;
    parafValue.value = item.ttd_penerima || '';
    applyToSameGroup.value = true;
    showParafModal.value = true;
}

function closeParafModal() {
    showParafModal.value = false;
    targetParafItem.value = null;
    parafValue.value = '';
}

function saveParaf() {
    if (!targetParafItem.value) return;
    isSavingParaf.value = true;

    router.post(`/operator/pengeluaran-bhp/${targetParafItem.value.id}/ttd`, {
        ttd_penerima: parafValue.value,
        same_recipient_date: applyToSameGroup.value,
    }, {
        preserveScroll: true,
        onSuccess: () => {
            isSavingParaf.value = false;
            // Update local state immediately
            if (targetParafItem.value) {
                targetParafItem.value.ttd_penerima = parafValue.value;
                if (applyToSameGroup.value && targetParafItem.value.penerima) {
                    props.pengeluaranProp.forEach(it => {
                        if (it.penerima === targetParafItem.value.penerima && it.tanggal_keluar === targetParafItem.value.tanggal_keluar) {
                            it.ttd_penerima = parafValue.value;
                        }
                    });
                }
            }
            closeParafModal();
            addToast('Paraf penerima berhasil disimpan ke buku catatan.', 'success');
        },
        onError: () => {
            isSavingParaf.value = false;
            addToast('Gagal menyimpan paraf penerima.', 'error');
        }
    });
}

function hapusParaf() {
    if (!targetParafItem.value) return;
    parafValue.value = '';
    saveParaf();
}

function cetak() {
    window.print();
}

function exportPdf() {
    const params = new URLSearchParams();
    if (selectedTahun.value) params.append('tahun', selectedTahun.value);
    if (selectedBulan.value) params.append('bulan', selectedBulan.value);
    const exportBase = isOperatorContext.value
        ? '/operator/pengeluaran-bhp/export-pdf'
        : '/laporan/pengeluaran-bhp/export-pdf';
    window.location.href = `${exportBase}?${params.toString()}`;
}

function exportExcel() {
    const params = new URLSearchParams();
    if (selectedTahun.value) params.append('tahun', selectedTahun.value);
    if (selectedBulan.value) params.append('bulan', selectedBulan.value);
    const exportBase = isOperatorContext.value
        ? '/operator/pengeluaran-bhp/export-excel'
        : '/laporan/pengeluaran-bhp/export-excel';
    window.location.href = `${exportBase}?${params.toString()}`;
}
</script>

<template>
    <Head :title="isOperatorContext ? 'Buku Laporan Pengeluaran BHP' : 'Laporan Pengeluaran BHP'" />
    <AuthenticatedLayout :page-title="isOperatorContext ? 'Pengeluaran BHP' : 'Laporan'">

        <!-- Header Screen Only -->
        <div class="print-hide flex items-center justify-between mb-5 flex-wrap gap-3">
            <div class="flex items-center gap-3">
                <Link :href="effectiveBackUrl" :title="'Kembali ke ' + effectiveBackLabel" class="w-9 h-9 rounded-xl bg-white dark:bg-[#162032] border border-slate-200 dark:border-[#1f293d] inline-flex items-center justify-center text-slate-600 dark:text-slate-300 hover:border-slate-300 dark:hover:border-slate-600 hover:text-[#499a13] transition-colors">
                    <ArrowLeft class="w-4 h-4" />
                </Link>
                <div>
                    <h2 class="text-xl font-extrabold text-slate-900 dark:text-white mb-0.5">Laporan Pengeluaran Barang Habis Pakai</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400">Buku catatan resmi riwayat pengeluaran dan distribusi pemakaian barang habis pakai.</p>
                </div>
            </div>
            <div class="flex gap-2 flex-wrap items-center">
                <button @click="exportExcel" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-xs font-bold text-white border-0 cursor-pointer shadow-sm transition-colors">
                    <FileSpreadsheet class="w-4 h-4" />
                    Unduh Excel
                </button>
                <button @click="exportPdf" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-xs font-bold text-white border-0 cursor-pointer shadow-sm transition-colors">
                    <FileText class="w-4 h-4" />
                    Unduh PDF
                </button>
                <button @click="cetak" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-[#499a13] hover:bg-[#3d8210] text-xs font-bold text-white border-0 cursor-pointer shadow-md transition-colors">
                    <Printer class="w-4 h-4" />
                    Cetak / Simpan
                </button>
            </div>
        </div>

        <!-- Stats Strip Screen Only -->
        <div class="print-hide grid grid-cols-1 sm:grid-cols-3 gap-3 mb-5">
            <div class="bg-white dark:bg-[#111827] rounded-xl p-4 border border-slate-200 dark:border-[#1f293d] shadow-xs flex items-center justify-between">
                <div>
                    <p class="text-[11px] font-semibold text-slate-400 dark:text-slate-500 uppercase tracking-wider mb-1">Total Catatan</p>
                    <p class="text-2xl font-extrabold text-slate-900 dark:text-slate-100 m-0">{{ totalPengeluaran }}</p>
                    <p class="text-[11px] text-slate-400 dark:text-slate-500 mt-1 mb-0">transaksi pengeluaran</p>
                </div>
                <div class="w-10 h-10 rounded-xl bg-[#f3fbee] dark:bg-emerald-950/40 text-[#499a13] flex items-center justify-center">
                    <ClipboardList class="w-5 h-5" />
                </div>
            </div>

            <div class="bg-white dark:bg-[#111827] rounded-xl p-4 border border-slate-200 dark:border-[#1f293d] shadow-xs flex items-center justify-between">
                <div>
                    <p class="text-[11px] font-semibold text-slate-400 dark:text-slate-500 uppercase tracking-wider mb-1">Total Barang Keluar</p>
                    <p class="text-2xl font-extrabold text-[#499a13] m-0">{{ totalBarangKeluar }}</p>
                    <p class="text-[11px] text-slate-400 dark:text-slate-500 mt-1 mb-0">unit / pack terdistribusi</p>
                </div>
                <div class="w-10 h-10 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 text-emerald-600 flex items-center justify-center">
                    <TrendingDown class="w-5 h-5" />
                </div>
            </div>

            <div class="bg-white dark:bg-[#111827] rounded-xl p-4 border border-slate-200 dark:border-[#1f293d] shadow-xs flex items-center justify-between">
                <div>
                    <p class="text-[11px] font-semibold text-slate-400 dark:text-slate-500 uppercase tracking-wider mb-1">Pengeluaran Bulan Ini</p>
                    <p class="text-2xl font-extrabold text-blue-600 dark:text-blue-400 m-0">{{ totalBulanIni }}</p>
                    <p class="text-[11px] text-slate-400 dark:text-slate-500 mt-1 mb-0">transaksi aktif</p>
                </div>
                <div class="w-10 h-10 rounded-xl bg-blue-50 dark:bg-blue-950/40 text-blue-600 flex items-center justify-center">
                    <Calendar class="w-5 h-5" />
                </div>
            </div>
        </div>

        <!-- Filter Bar Screen Only -->
        <div class="print-hide bg-white dark:bg-[#111827] rounded-xl border border-slate-200 dark:border-[#1f293d] p-4 mb-6 flex gap-3 flex-wrap items-center shadow-xs">
            <!-- Cari -->
            <div class="relative flex-1 min-w-[220px]">
                <Search class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" />
                <input 
                    v-model="search" 
                    type="text" 
                    placeholder="Cari penerima, barang, kode, keterangan..." 
                    class="w-full pl-9 pr-3 py-2 rounded-lg border border-slate-200 dark:border-[#1f293d] text-[13px] text-slate-800 dark:text-slate-200 outline-none bg-white dark:bg-[#162032] focus:border-[#499a13]" 
                />
            </div>

            <!-- Filter Tahun -->
            <select 
                v-model="selectedTahun" 
                @change="applyFilter" 
                class="px-3 py-2 rounded-lg border border-slate-200 dark:border-[#1f293d] text-[13px] text-slate-800 dark:text-slate-200 outline-none bg-white dark:bg-[#162032] min-w-[130px] focus:border-[#499a13]"
            >
                <option value="">Semua Tahun</option>
                <option v-for="thn in tahuns" :key="thn" :value="thn">Tahun {{ thn }}</option>
            </select>

            <!-- Filter Bulan -->
            <select 
                v-model="selectedBulan" 
                @change="applyFilter" 
                class="px-3 py-2 rounded-lg border border-slate-200 dark:border-[#1f293d] text-[13px] text-slate-800 dark:text-slate-200 outline-none bg-white dark:bg-[#162032] min-w-[140px] focus:border-[#499a13]"
            >
                <option v-for="b in bulanList" :key="b.value" :value="b.value">{{ b.label }}</option>
            </select>

            <!-- Filter Barang -->
            <select 
                v-model="selectedBarang" 
                @change="applyFilter" 
                class="px-3 py-2 rounded-lg border border-slate-200 dark:border-[#1f293d] text-[13px] text-slate-800 dark:text-slate-200 outline-none bg-white dark:bg-[#162032] min-w-[180px] focus:border-[#499a13]"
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

        <!-- Printable Document Area -->
        <div id="print-area" class="bg-white border border-slate-200 rounded-xl p-8 text-black shadow-xs print:border-none print:shadow-none print:p-0 print:m-0 print:rounded-none">
            
            <!-- Kop Surat Resmi -->
            <KopSurat :landscape="true" />

            <!-- Judul Dokumen -->
            <div style="text-align:center;margin:16px 0 20px 0;">
                <h3 style="font-family:'Bookman Old Style',Georgia,serif;font-size:15pt;font-weight:bold;margin:0 0 4px 0;text-transform:uppercase;letter-spacing:0.5px;">
                    BUKU CATATAN PENGELUARAN BARANG HABIS PAKAI (BHP)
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

            <!-- Tabel Data Pengeluaran BHP -->
            <table style="width:100%;border-collapse:collapse;font-size:10pt;margin-top:12px;color:#000;">
                <thead>
                    <tr style="background:#f1f5f9;font-weight:bold;text-align:center;">
                        <th style="border:1px solid #000;padding:6px 4px;width:38px;">NO</th>
                        <th style="border:1px solid #000;padding:6px 6px;width:95px;">TGL KELUAR</th>
                        <th style="border:1px solid #000;padding:6px 6px;width:110px;">KODE BARANG</th>
                        <th style="border:1px solid #000;padding:6px 8px;text-align:left;">NAMA BARANG</th>
                        <th style="border:1px solid #000;padding:6px 6px;width:60px;">JUMLAH</th>
                        <th style="border:1px solid #000;padding:6px 6px;width:65px;">SATUAN</th>
                        <th style="border:1px solid #000;padding:6px 8px;text-align:left;width:160px;">PENERIMA / KEPERLUAN</th>
                        <th style="border:1px solid #000;padding:6px 6px;width:110px;">DICATAT OLEH</th>
                        <th style="border:1px solid #000;padding:6px 6px;width:80px;">PARAF</th>
                        <th style="border:1px solid #000;padding:6px 6px;text-align:left;width:120px;">KETERANGAN</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-if="filteredData.length === 0">
                        <td colspan="10" style="border:1px solid #000;padding:24px;text-align:center;color:#64748b;font-style:italic;">
                            Tidak ada catatan pengeluaran barang habis pakai yang sesuai dengan kriteria filter.
                        </td>
                    </tr>
                    <tr v-for="(item, index) in filteredData" :key="item.id">
                        <td style="border:1px solid #000;padding:6px 4px;text-align:center;">{{ index + 1 }}</td>
                        <td style="border:1px solid #000;padding:6px 6px;text-align:center;font-size:9pt;">{{ formatTanggalIndo(item.tanggal_keluar) }}</td>
                        <td style="border:1px solid #000;padding:6px 6px;text-align:center;font-family:monospace;font-size:9pt;">{{ item.kode_barang }}</td>
                        <td style="border:1px solid #000;padding:6px 8px;font-weight:600;">{{ item.nama_barang }}</td>
                        <td style="border:1px solid #000;padding:6px 6px;text-align:center;font-weight:700;">{{ item.jumlah }}</td>
                        <td style="border:1px solid #000;padding:6px 6px;text-align:center;">{{ item.satuan }}</td>
                        <td style="border:1px solid #000;padding:6px 8px;">{{ item.penerima }}</td>
                        <td style="border:1px solid #000;padding:6px 6px;text-align:center;font-size:9pt;">{{ item.dicatat_oleh }}</td>
                        <td 
                            style="border:1px solid #000;padding:2px 4px;text-align:center;height:38px;vertical-align:middle;position:relative;"
                            class="hover:bg-emerald-50/40 transition-colors"
                        >
                            <!-- Jika sudah berparaf -->
                            <div 
                                v-if="item.ttd_penerima"
                                @click="openParafModal(item)"
                                title="Klik untuk mengubah atau menghapus paraf"
                                class="cursor-pointer group relative flex items-center justify-center p-0.5 rounded transition"
                            >
                                <img 
                                    :src="item.ttd_penerima" 
                                    alt="Paraf" 
                                    style="max-height:30px;max-width:72px;margin:0 auto;display:block;object-fit:contain;" 
                                />
                                <div class="absolute inset-0 bg-slate-900/10 opacity-0 group-hover:opacity-100 flex items-center justify-center rounded text-[10px] text-slate-800 font-bold print-hide">
                                    <PenTool class="w-3 h-3 mr-0.5" /> Ubah
                                </div>
                            </div>

                            <!-- Jika belum berparaf -->
                            <div v-else>
                                <button
                                    type="button"
                                    @click="openParafModal(item)"
                                    title="Klik untuk membubuhkan paraf langsung di baris ini"
                                    class="print-hide inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10.5px] font-semibold text-emerald-700 bg-emerald-50 hover:bg-emerald-100 border border-emerald-200 transition cursor-pointer"
                                >
                                    <PenTool class="w-2.5 h-2.5 text-emerald-600" />
                                    <span>Paraf</span>
                                </button>
                                <span class="hidden print:inline-block"></span>
                            </div>
                        </td>
                        <td style="border:1px solid #000;padding:6px 6px;font-size:9pt;">{{ item.keterangan }}</td>
                    </tr>
                    <!-- Total Row -->
                    <tr style="background:#f8fafc;font-weight:bold;">
                        <td colspan="4" style="border:1px solid #000;padding:7px 8px;text-align:right;">TOTAL PENGELUARAN BARANG:</td>
                        <td style="border:1px solid #000;padding:7px 6px;text-align:center;color:#499a13;font-size:11pt;">{{ totalJumlahFiltered }}</td>
                        <td colspan="5" style="border:1px solid #000;padding:7px 8px;color:#475569;font-size:9pt;">item terdistribusi</td>
                    </tr>
                </tbody>
            </table>

            <!-- Tanda Tangan Resmi Sesuai Sistem MALEO -->
            <div class="ttd-area" style="display:flex;justify-content:flex-end;margin-top:32px;padding:0 24px;font-size:10pt;color:#000;page-break-inside:avoid;">
                <div style="text-align:center;width:280px;">
                    <p style="margin:0 0 4px 0;line-height:1.4;">
                        Gorontalo, {{ todayDateFormatted }}<br/>
                        <strong>Waka Sarana &amp; Prasarana</strong>
                    </p>
                    <div style="height: 48px; margin: 4px auto; text-align: center; display: flex; align-items: center; justify-content: center;">
                        <img v-if="props.ttdWakaUri" :src="props.ttdWakaUri" alt="QR Tanda Tangan Digital Waka Sarpras" style="width: 44px; height: 44px; display: inline-block; vertical-align: middle;" />
                        <div v-else style="height: 44px;"></div>
                    </div>
                    <p style="font-weight:bold;text-decoration:underline;margin:0;">Sendy Trias Nugraha, S.Kom</p>
                    <p style="margin:2px 0 0 0;font-size:9.5pt;">NIP. 198301042015021001</p>
                </div>
            </div>

        </div>

        <!-- MODAL CEPAT: BUBUHKAN PARAF PENERIMA -->
        <Modal :show="showParafModal" @close="closeParafModal" max-width="md">
            <div style="padding:18px 24px;border-bottom:1px solid #f1f5f9;display:flex;align-items:center;justify-content:space-between;background:#fff;">
                <div style="display:flex;align-items:center;gap:10px;">
                    <div style="width:36px;height:36px;border-radius:10px;background:#f3fbee;display:flex;align-items:center;justify-content:center;">
                        <PenTool class="w-5 h-5 text-[#499a13]" />
                    </div>
                    <div>
                        <h3 style="font-size:15px;font-weight:800;color:#0f172a;margin:0;">Bubuhkan Paraf Penerima</h3>
                        <p style="font-size:12px;color:#64748b;margin:0;">Buku Catatan Pengeluaran Barang Habis Pakai</p>
                    </div>
                </div>
                <button @click="closeParafModal" style="background:none;border:none;color:#94a3b8;cursor:pointer;padding:4px;border-radius:6px;" class="hover:bg-slate-100 hover:text-slate-600 transition">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" /></svg>
                </button>
            </div>

            <div style="padding:20px 24px;background:#f8fafc;" v-if="targetParafItem">
                <!-- Info Ringkas Item Transaksi -->
                <div class="mb-3.5 p-3 rounded-xl bg-white border border-slate-200/90 text-xs text-slate-700 space-y-1.5 shadow-2xs">
                    <div class="flex items-center justify-between">
                        <span class="text-slate-500">Penerima Barang:</span>
                        <strong class="text-slate-900 text-[13px]">{{ targetParafItem.penerima }}</strong>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-slate-500">Tanggal Pengeluaran:</span>
                        <span>{{ formatTanggalIndo(targetParafItem.tanggal_keluar) }}</span>
                    </div>
                    <div class="flex items-center justify-between pt-1.5 border-t border-slate-100">
                        <span class="text-slate-500">Nama Barang:</span>
                        <span class="font-semibold text-emerald-700 truncate max-w-[210px]">{{ targetParafItem.nama_barang }} ({{ targetParafItem.jumlah }} {{ targetParafItem.satuan }})</span>
                    </div>
                </div>

                <!-- Canvas Signature Pad -->
                <SignaturePad
                    v-model="parafValue"
                    :height="160"
                    placeholder="Bubuhkan paraf di sini (Layar Sentuh / Stylus / Mouse)..."
                />

                <div class="mt-2.5 flex items-center gap-2 text-xs text-slate-600">
                    <input 
                        type="checkbox" 
                        id="applyAllCheck" 
                        v-model="applyToSameGroup" 
                        class="rounded border-slate-300 text-[#499a13] focus:ring-[#499a13]"
                    />
                    <label for="applyAllCheck" class="cursor-pointer select-none">
                        Terapkan juga paraf ini ke item lain milik <strong>{{ targetParafItem.penerima }}</strong> pada tanggal yang sama
                    </label>
                </div>
            </div>

            <div style="padding:14px 24px;background:#fff;border-top:1px solid #f1f5f9;display:flex;justify-content:space-between;align-items:center;">
                <div>
                    <button
                        v-if="targetParafItem && targetParafItem.ttd_penerima"
                        type="button"
                        @click="hapusParaf"
                        :disabled="isSavingParaf"
                        class="text-xs font-bold text-rose-600 hover:text-rose-700 inline-flex items-center gap-1 cursor-pointer"
                    >
                        <Trash2 class="w-3.5 h-3.5" />
                        Hapus Paraf
                    </button>
                </div>
                <div class="flex items-center gap-2">
                    <button
                        type="button"
                        @click="closeParafModal"
                        style="padding:9px 18px;border-radius:10px;border:1.5px solid #e8ecf0;background:#fff;font-size:13px;font-weight:600;color:#64748b;cursor:pointer;transition:all 0.15s;"
                    >
                        Batal
                    </button>
                    <button
                        type="button"
                        @click="saveParaf"
                        :disabled="isSavingParaf"
                        style="padding:9px 20px;border-radius:10px;border:none;background:#499a13;font-size:13px;font-weight:700;color:#fff;cursor:pointer;box-shadow:0 4px 14px rgba(73,154,19,0.25);display:inline-flex;align-items:center;gap:8px;transition:opacity 0.15s;"
                        :style="isSavingParaf ? 'opacity:0.7;cursor:not-allowed;' : ''"
                    >
                        <svg v-if="isSavingParaf" class="animate-spin" xmlns="http://www.w3.org/2000/svg" width="15" height="15" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path></svg>
                        <Check v-else class="w-4 h-4" />
                        Simpan Paraf
                    </button>
                </div>
            </div>
        </Modal>

    </AuthenticatedLayout>
</template>

<style>
/* Format Cetak Buku Catatan Pengeluaran BHP: A4 Landscape */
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

