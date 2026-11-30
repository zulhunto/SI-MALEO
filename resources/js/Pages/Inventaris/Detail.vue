<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { ref, computed, onMounted, watch } from 'vue';
import QRCode from 'qrcode';
import ImageLightboxModal from '@/Components/ImageLightboxModal.vue';
import RestockBhpModal from '@/Components/RestockBhpModal.vue';
import { showSuccess } from '@/Utils/alert';
import { 
    PackagePlus, History, Building2, FileText,
    ArrowLeft, Pencil, Printer, Download, Coins, 
    Package, ExternalLink, Calendar, MapPin, Tag,
    UserCheck, ShieldCheck, ArrowDownRight, ArrowUpRight
} from 'lucide-vue-next';

const props = defineProps({
    aset:                { type: Object, required: true },
    riwayatPeminjaman:   { type: Array, default: () => [] },
    riwayatPemeliharaan: { type: Array, default: () => [] },
    mutasiPersediaan:    { type: Array, default: () => [] },
});

const isHabisPakai = computed(() => props.aset.jenis === 'Barang Habis Pakai' || props.aset.jenis_aset === 'Barang Habis Pakai');

const qrDataUrl = ref('');
const showImageModal = ref(false);

const generateQrCode = async () => {
    if (isHabisPakai.value) return;
    const code = props.aset.qr_code || props.aset.kode || String(props.aset.id);
    if (!code) return;
    try {
        qrDataUrl.value = await QRCode.toDataURL(code, {
            width: 320,
            margin: 1,
            color: {
                dark: '#0f172a',
                light: '#ffffff'
            }
        });
    } catch (err) {
        console.error('Gagal generate QR Code:', err);
    }
};

onMounted(() => {
    generateQrCode();
});

watch(() => props.aset, () => {
    generateQrCode();
}, { deep: true });

function downloadQrCode() {
    if (!qrDataUrl.value) return;
    const link = document.createElement('a');
    link.href = qrDataUrl.value;
    link.download = `QR_${props.aset.kode || props.aset.id}.png`;
    link.click();
}

function printQrLabel() {
    const printWindow = window.open('', '_blank', 'width=600,height=600');
    if (!printWindow) return;
    printWindow.document.write(`
        <!DOCTYPE html>
        <html>
        <head>
            <title>Cetak Label QR - ${props.aset.nama}</title>
            <style>
                body {
                    margin: 0;
                    padding: 20px;
                    display: flex;
                    justify-content: center;
                    align-items: center;
                    min-height: 100vh;
                    font-family: Arial, sans-serif;
                    background: #fff;
                }
                .label-card {
                    width: 280px;
                    border: 2px solid #0f172a;
                    border-radius: 12px;
                    padding: 16px;
                    text-align: center;
                    box-sizing: border-box;
                }
                .label-header {
                    font-size: 11px;
                    font-weight: bold;
                    letter-spacing: 1px;
                    color: #475569;
                    margin-bottom: 6px;
                }
                .label-title {
                    font-size: 15px;
                    font-weight: 800;
                    color: #0f172a;
                    margin-bottom: 12px;
                    line-height: 1.2;
                }
                .qr-img {
                    width: 180px;
                    height: 180px;
                    margin: 0 auto 10px;
                    display: block;
                }
                .code-box {
                    font-family: monospace;
                    font-size: 13px;
                    font-weight: bold;
                    background: #f1f5f9;
                    padding: 4px 8px;
                    border-radius: 6px;
                    display: inline-block;
                    margin-bottom: 6px;
                }
                .label-footer {
                    font-size: 11px;
                    color: #64748b;
                }
            </style>
        </head>
        <body>
            <div class="label-card">
                <div class="label-header">SMKN 1 GORONTALO</div>
                <div class="label-title">${props.aset.nama}</div>
                <img src="${qrDataUrl.value}" class="qr-img" />
                <div class="code-box">${props.aset.qr_code || props.aset.kode}</div>
                <div class="label-footer">${props.aset.jumlah > 1 ? (props.aset.jumlah + ' ' + (props.aset.satuan || 'Unit') + ' • ') : ''}${props.aset.ruangan || 'Inventaris Sekolah'}</div>
            </div>
            <script>
                window.onload = function() {
                    window.print();
                    setTimeout(function() { window.close(); }, 500);
                };
            <\/script>
        </body>
        </html>
    `);
    printWindow.document.close();
}

const activeTab = ref('info');

const page = usePage();
const role = computed(() => page.props.auth?.user?.role ?? 'user');
const canManage = computed(() => {
    if (['admin', 'sarpras'].includes(role.value)) return true;
    if (['kaprog', 'waka'].includes(role.value)) return false;
    if (role.value === 'operator') {
        const perms = page.props.auth?.user?.tipe_user?.permissions || page.props.auth?.user?.tipeUser?.permissions || [];
        if (perms.includes('*')) return true;
        const manageKey = isHabisPakai.value ? 'inventaris_habis_pakai_kelola' : 'inventaris_modal_kelola';
        return perms.includes(manageKey);
    }
    return false;
});

const showRestockModal = ref(false);
const handleRestockSuccess = () => {
    showSuccess('Stok persediaan berhasil ditambahkan dan tercatat dalam riwayat mutasi.');
};

const mutasiList = computed(() => props.mutasiPersediaan || []);

const tabs = computed(() => {
    if (isHabisPakai.value) {
        return [
            { id: 'info', label: 'Informasi Barang & Stok' },
            { id: 'kartu_stok', label: 'Kartu Stok & Mutasi', count: mutasiList.value.length },
        ];
    }
    return [
        { id: 'info', label: 'Informasi KIB & Fisik' },
        { id: 'peminjaman', label: 'Riwayat Peminjaman', count: props.riwayatPeminjaman.length },
        { id: 'pemeliharaan', label: 'Riwayat Pemeliharaan', count: props.riwayatPemeliharaan.length },
    ];
});

const totalMutasiMasuk = computed(() => {
    return mutasiList.value
        .filter(m => m.tipe === 'masuk')
        .reduce((sum, m) => sum + (Number(m.jumlah) || 0), 0);
});

const totalMutasiKeluar = computed(() => {
    return mutasiList.value
        .filter(m => m.tipe === 'keluar')
        .reduce((sum, m) => sum + (Number(m.jumlah) || 0), 0);
});

const kondisiNormalized = computed(() => {
    const k = props.aset.kondisi_barang ?? props.aset.kondisi ?? '';
    if (k.toLowerCase().includes('rusak berat')) return 'Rusak Berat';
    if (k.toLowerCase().includes('rusak ringan')) return 'Rusak Ringan';
    return 'Baik';
});

const kondisiConfig = {
    'Baik':        { bg: 'bg-emerald-50 dark:bg-emerald-950/40', text: 'text-emerald-700 dark:text-emerald-400', border: 'border-emerald-200 dark:border-emerald-800/60', dot: 'bg-emerald-500' },
    'Rusak Ringan':{ bg: 'bg-amber-50 dark:bg-amber-950/40', text: 'text-amber-700 dark:text-amber-400', border: 'border-amber-200 dark:border-amber-800/60', dot: 'bg-amber-500' },
    'Rusak Berat': { bg: 'bg-rose-50 dark:bg-rose-950/40', text: 'text-rose-700 dark:text-rose-400', border: 'border-rose-200 dark:border-rose-800/60', dot: 'bg-rose-500' },
};

function formatRupiah(val) {
    if (!val) return 'Rp 0';
    return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(val);
}

const isImageDoc = computed(() => {
    if (!props.aset.dokumentasi_url) return false;
    return !props.aset.dokumentasi_url.toLowerCase().endsWith('.pdf');
});
</script>

<template>
    <Head :title="`Detail - ${aset.nama}`" />
    <AuthenticatedLayout :page-title="isHabisPakai ? 'Detail Barang Habis Pakai' : 'Detail Aset KIB'">

        <!-- Header Halaman Bersih & Modern -->
        <div class="flex items-center justify-between gap-4 flex-wrap mb-6">
            <div class="flex items-center gap-3.5">
                <Link :href="isHabisPakai ? '/inventaris/habis-pakai' : '/inventaris/modal'" 
                    class="w-10 h-10 rounded-xl border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] hover:bg-slate-50 dark:hover:bg-[#1f293d] flex items-center justify-center text-slate-600 dark:text-slate-300 no-underline transition-colors shrink-0 shadow-xs"
                    title="Kembali ke Daftar Inventaris"
                >
                    <ArrowLeft class="w-4 h-4" />
                </Link>
                <div>
                    <div class="flex items-center gap-2.5 flex-wrap">
                        <h1 class="text-xl sm:text-2xl font-extrabold text-slate-900 dark:text-slate-100 tracking-tight leading-tight m-0">
                            {{ aset.nama }}
                        </h1>
                        <!-- Kode Aset Badge (Modal) -->
                        <span v-if="!isHabisPakai && aset.kode" 
                            class="font-mono text-xs font-bold text-slate-700 dark:text-slate-300 bg-slate-100 dark:bg-slate-800 px-2.5 py-0.5 rounded-md border border-slate-200 dark:border-slate-700"
                        >
                            {{ aset.kode }}
                        </span>
                    </div>

                    <!-- Subtitle Metadata Badges -->
                    <div class="flex items-center gap-2 flex-wrap mt-1">
                        <!-- Badges Habis Pakai -->
                        <template v-if="isHabisPakai">
                            <span class="text-xs font-bold"
                                :class="aset.jumlah <= 0 
                                    ? 'text-rose-600 dark:text-rose-400' 
                                    : (aset.batas_stok_minimum > 0 && aset.jumlah <= aset.batas_stok_minimum)
                                        ? 'text-amber-600 dark:text-amber-400'
                                        : 'text-emerald-600 dark:text-emerald-400'"
                            >
                                Sisa Stok: {{ aset.jumlah }} {{ aset.satuan }}
                            </span>

                            <span v-if="aset.satuan_kemasan && aset.isi_per_kemasan > 1"
                                class="text-xs text-slate-500 dark:text-slate-400 font-medium"
                            >
                                &bull; {{ aset.satuan_kemasan }} @ {{ aset.isi_per_kemasan }} {{ aset.satuan }}
                            </span>

                            <span class="text-xs text-slate-400 dark:text-slate-500">
                                &bull; {{ aset.kategori }} <span v-if="aset.merek_tipe">&bull; {{ aset.merek_tipe }}</span>
                            </span>
                        </template>

                        <!-- Badges Modal -->
                        <template v-else>
                            <span class="inline-flex items-center gap-1.5 text-xs font-bold"
                                :class="kondisiConfig[kondisiNormalized]?.text"
                            >
                                <span class="w-1.5 h-1.5 rounded-full" :class="kondisiConfig[kondisiNormalized]?.dot"></span>
                                {{ kondisiNormalized }}
                            </span>
                            <span class="text-xs text-slate-400 dark:text-slate-500">
                                &bull; {{ aset.kategori }} &bull; {{ aset.ruangan || 'Ruangan Belum Ditentukan' }}
                            </span>
                        </template>
                    </div>
                </div>
            </div>

            <!-- Action Buttons Header -->
            <div class="flex items-center gap-2.5 flex-wrap">
                <button v-if="canManage && isHabisPakai" type="button" @click="showRestockModal = true"
                    class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-[13px] font-bold shadow-sm shadow-emerald-600/20 transition-all cursor-pointer border-0"
                >
                    <PackagePlus class="w-4 h-4" />
                    <span>Tambah Stok Masuk</span>
                </button>

                <button v-if="!isHabisPakai && qrDataUrl" type="button" @click="printQrLabel"
                    class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] hover:bg-slate-50 dark:hover:bg-[#1f293d] text-[13px] font-semibold text-slate-700 dark:text-slate-200 transition-colors shadow-xs cursor-pointer"
                >
                    <Printer class="w-4 h-4 text-slate-500 dark:text-slate-400" />
                    <span>Cetak Label QR</span>
                </button>

                <Link v-if="canManage" :href="`/inventaris/${aset.id}/edit`"
                    class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-[#499a13] hover:bg-[#3d8210] text-white text-[13px] font-bold shadow-sm shadow-emerald-900/10 transition-colors no-underline"
                >
                    <Pencil class="w-3.5 h-3.5" />
                    <span>{{ isHabisPakai ? 'Edit Barang' : 'Edit Aset' }}</span>
                </Link>
            </div>
        </div>

        <!-- Main Responsive Layout (Flex 2 Columns) -->
        <div class="flex flex-col lg:flex-row gap-6 items-start">

            <!-- Left Main Column -->
            <div class="flex-1 min-w-0 w-full space-y-4">

                <!-- Modern Pill Tabs -->
                <div class="inline-flex p-1 rounded-xl bg-slate-100 dark:bg-slate-800/80 border border-slate-200/60 dark:border-slate-700/60">
                    <button v-for="tab in tabs" :key="tab.id"
                        @click="activeTab = tab.id"
                        class="px-4 py-2 rounded-lg text-xs font-bold transition-all whitespace-nowrap cursor-pointer border-0 flex items-center gap-1.5"
                        :class="activeTab === tab.id
                            ? 'bg-white dark:bg-[#111827] text-slate-900 dark:text-slate-100 shadow-xs'
                            : 'bg-transparent text-slate-500 dark:text-slate-400 hover:text-slate-800 dark:hover:text-slate-200'"
                    >
                        <span>{{ tab.label }}</span>
                        <span v-if="tab.count !== undefined && tab.count > 0" 
                            class="text-[10px] px-1.5 py-0.5 rounded-full font-bold"
                            :class="activeTab === tab.id 
                                ? 'bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300' 
                                : 'bg-slate-200/70 dark:bg-slate-700/70 text-slate-500 dark:text-slate-400'"
                        >
                            {{ tab.count }}
                        </span>
                    </button>
                </div>

                <!-- TAB 1: INFORMASI DETAIL ASET / BARANG (Segmented Cards) -->
                <div v-if="activeTab === 'info'" class="space-y-4">
                    
                    <!-- Card 1: Identitas & Klasifikasi Barang -->
                    <div class="bg-white dark:bg-[#111827] rounded-2xl border border-slate-200 dark:border-[#1f293d] shadow-sm p-6 sm:p-7">
                        <div class="flex items-center gap-3 pb-4 mb-5 border-b border-slate-100 dark:border-[#1f293d]">
                            <div class="w-8 h-8 rounded-lg bg-emerald-50 dark:bg-emerald-950/40 text-emerald-600 dark:text-emerald-400 flex items-center justify-center shrink-0">
                                <Package class="w-4 h-4" />
                            </div>
                            <div>
                                <h3 class="text-sm font-bold text-slate-900 dark:text-slate-100 m-0">
                                    {{ isHabisPakai ? 'Identitas Barang Persediaan' : 'Identitas Aset Modal (KIB)' }}
                                </h3>
                                <p class="text-xs text-slate-500 dark:text-slate-400 m-0">
                                    {{ isHabisPakai ? 'Spesifikasi, kemasan satuan, dan informasi dasar barang' : 'Kodefikasi resmi pemerintah, merek, tipe, dan spesifikasi aset' }}
                                </p>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
                            <div>
                                <span class="text-[11px] font-semibold text-slate-400 dark:text-slate-500 uppercase tracking-wider block">
                                    Nama {{ isHabisPakai ? 'Barang' : 'Aset' }}
                                </span>
                                <span class="text-sm font-bold text-slate-900 dark:text-slate-100 block mt-1">
                                    {{ aset.nama }}
                                </span>
                            </div>

                            <div v-if="!isHabisPakai">
                                <span class="text-[11px] font-semibold text-slate-400 dark:text-slate-500 uppercase tracking-wider block">
                                    Kode Barang (Pemerintah)
                                </span>
                                <span class="font-mono text-sm font-semibold text-slate-800 dark:text-slate-200 block mt-1">
                                    {{ aset.kode_barang || '-' }}
                                </span>
                            </div>

                            <div v-if="!isHabisPakai">
                                <span class="text-[11px] font-semibold text-slate-400 dark:text-slate-500 uppercase tracking-wider block">
                                    Nomor Register
                                </span>
                                <span class="font-mono text-sm font-semibold text-slate-800 dark:text-slate-200 block mt-1">
                                    {{ aset.nomor_register || '-' }}
                                </span>
                            </div>

                            <div>
                                <span class="text-[11px] font-semibold text-slate-400 dark:text-slate-500 uppercase tracking-wider block">
                                    Merek / Tipe
                                </span>
                                <span class="text-sm font-semibold text-slate-800 dark:text-slate-200 block mt-1">
                                    {{ aset.merek_tipe || '-' }}
                                </span>
                            </div>

                            <div>
                                <span class="text-[11px] font-semibold text-slate-400 dark:text-slate-500 uppercase tracking-wider block">
                                    {{ isHabisPakai ? 'Sisa Stok & Satuan' : 'Jumlah & Satuan' }}
                                </span>
                                <span class="text-sm font-bold text-slate-900 dark:text-slate-100 block mt-1">
                                    {{ aset.jumlah }} {{ aset.satuan }}
                                </span>
                                <span v-if="isHabisPakai && aset.satuan_kemasan && aset.isi_per_kemasan > 1" 
                                    class="text-xs text-emerald-600 dark:text-emerald-400 font-medium block mt-0.5"
                                >
                                    Pengadaan: {{ aset.satuan_kemasan }} (@ {{ aset.isi_per_kemasan }} {{ aset.satuan }})
                                </span>
                            </div>

                            <div>
                                <span class="text-[11px] font-semibold text-slate-400 dark:text-slate-500 uppercase tracking-wider block">
                                    Kategori & Jenis
                                </span>
                                <span class="text-sm font-semibold text-slate-800 dark:text-slate-200 block mt-1">
                                    {{ aset.kategori }} &bull; {{ aset.jenis || (isHabisPakai ? 'Habis Pakai' : 'Modal') }}
                                </span>
                            </div>

                            <div v-if="isHabisPakai && aset.batas_stok_minimum">
                                <span class="text-[11px] font-semibold text-slate-400 dark:text-slate-500 uppercase tracking-wider block">
                                    Batas Minimum Stok
                                </span>
                                <span class="text-sm font-bold text-rose-600 dark:text-rose-400 block mt-1">
                                    {{ aset.batas_stok_minimum }} {{ aset.satuan }}
                                </span>
                            </div>

                            <div v-if="isHabisPakai && aset.tanggal_kadaluarsa">
                                <span class="text-[11px] font-semibold text-slate-400 dark:text-slate-500 uppercase tracking-wider block">
                                    Tanggal Kedaluwarsa
                                </span>
                                <span class="text-sm font-bold text-amber-600 dark:text-amber-400 block mt-1">
                                    {{ aset.tanggal_kadaluarsa }}
                                </span>
                            </div>

                            <!-- Spesifikasi Teknis -->
                            <div class="col-span-full">
                                <span class="text-[11px] font-semibold text-slate-400 dark:text-slate-500 uppercase tracking-wider block mb-1">
                                    Spesifikasi Teknis
                                </span>
                                <div class="p-3.5 rounded-xl bg-slate-50 dark:bg-[#162032] border border-slate-200/70 dark:border-[#1f293d] text-xs text-slate-700 dark:text-slate-300 leading-relaxed">
                                    {{ aset.spesifikasi || 'Tidak ada catatan spesifikasi khusus.' }}
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Card 2: Perolehan & Keuangan -->
                    <div class="bg-white dark:bg-[#111827] rounded-2xl border border-slate-200 dark:border-[#1f293d] shadow-sm p-6 sm:p-7">
                        <div class="flex items-center gap-3 pb-4 mb-5 border-b border-slate-100 dark:border-[#1f293d]">
                            <div class="w-8 h-8 rounded-lg bg-blue-50 dark:bg-blue-950/40 text-blue-600 dark:text-blue-400 flex items-center justify-center shrink-0">
                                <Coins class="w-4 h-4" />
                            </div>
                            <div>
                                <h3 class="text-sm font-bold text-slate-900 dark:text-slate-100 m-0">
                                    Perolehan & Informasi Anggaran
                                </h3>
                                <p class="text-xs text-slate-500 dark:text-slate-400 m-0">
                                    Nilai pengadaan, dokumen serah terima, dan sumber pendanaan
                                </p>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
                            <div>
                                <span class="text-[11px] font-semibold text-slate-400 dark:text-slate-500 uppercase tracking-wider block">
                                    Cara Perolehan / Sumber Dana
                                </span>
                                <span class="text-sm font-semibold text-slate-800 dark:text-slate-200 block mt-1">
                                    {{ aset.cara_perolehan || '-' }}
                                </span>
                            </div>

                            <div>
                                <span class="text-[11px] font-semibold text-slate-400 dark:text-slate-500 uppercase tracking-wider block">
                                    Tanggal Perolehan Awal
                                </span>
                                <span class="text-sm font-semibold text-slate-800 dark:text-slate-200 block mt-1">
                                    {{ aset.tanggal_perolehan || '-' }}
                                </span>
                            </div>

                            <div>
                                <span class="text-[11px] font-semibold text-slate-400 dark:text-slate-500 uppercase tracking-wider block">
                                    Tahun Pengadaan
                                </span>
                                <span class="text-sm font-bold text-slate-800 dark:text-slate-200 block mt-1">
                                    {{ aset.tahun || aset.tahun_pengadaan || '-' }}
                                </span>
                            </div>

                            <div>
                                <span class="text-[11px] font-semibold text-slate-400 dark:text-slate-500 uppercase tracking-wider block">
                                    Nomor Dokumen / BAST / Nota
                                </span>
                                <span class="font-mono text-xs font-semibold text-slate-700 dark:text-slate-300 block mt-1">
                                    {{ aset.ba || '-' }}
                                </span>
                            </div>

                            <div>
                                <span class="text-[11px] font-semibold text-slate-400 dark:text-slate-500 uppercase tracking-wider block">
                                    Harga Satuan Perolehan
                                </span>
                                <span class="text-sm font-semibold text-slate-800 dark:text-slate-200 block mt-1">
                                    {{ formatRupiah(aset.harga_satuan_perolehan) }}
                                </span>
                            </div>

                            <!-- Nilai Perolehan Total Banner (Clean Minimalist Tile) -->
                            <div class="col-span-full p-4 rounded-xl bg-slate-50 dark:bg-[#162032] border border-slate-200/80 dark:border-[#1f293d] flex items-center justify-between flex-wrap gap-2">
                                <div>
                                    <span class="text-[11px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-wider block">
                                        Nilai Perolehan Total
                                    </span>
                                    <span class="text-xs text-slate-500 dark:text-slate-400">
                                        (Harga Satuan &times; {{ aset.jumlah }} {{ aset.satuan }})
                                    </span>
                                </div>
                                <div class="text-xl font-extrabold text-slate-900 dark:text-slate-100">
                                    {{ formatRupiah(aset.nilai_perolehan) }}
                                </div>
                            </div>

                            <div class="col-span-full" v-if="aset.keterangan">
                                <span class="text-[11px] font-semibold text-slate-400 dark:text-slate-500 uppercase tracking-wider block mb-1">
                                    Keterangan Perolehan
                                </span>
                                <p class="text-xs text-slate-600 dark:text-slate-400 leading-relaxed m-0">
                                    {{ aset.keterangan }}
                                </p>
                            </div>
                        </div>
                    </div>

                    <!-- Card 3: Penempatan & Fisik Lapangan (Khusus Barang Modal) -->
                    <div v-if="!isHabisPakai" class="bg-white dark:bg-[#111827] rounded-2xl border border-slate-200 dark:border-[#1f293d] shadow-sm p-6 sm:p-7">
                        <div class="flex items-center gap-3 pb-4 mb-5 border-b border-slate-100 dark:border-[#1f293d]">
                            <div class="w-8 h-8 rounded-lg bg-purple-50 dark:bg-purple-950/40 text-purple-600 dark:text-purple-400 flex items-center justify-center shrink-0">
                                <Building2 class="w-4 h-4" />
                            </div>
                            <div>
                                <h3 class="text-sm font-bold text-slate-900 dark:text-slate-100 m-0">
                                    Penempatan & Kondisi Lapangan
                                </h3>
                                <p class="text-xs text-slate-500 dark:text-slate-400 m-0">
                                    Lokasi fisik, program keahlian penanggung jawab, dan kondisi unit di sekolah
                                </p>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
                            <div>
                                <span class="text-[11px] font-semibold text-slate-400 dark:text-slate-500 uppercase tracking-wider block">
                                    Program Keahlian
                                </span>
                                <span class="text-sm font-bold text-slate-800 dark:text-slate-200 block mt-1">
                                    {{ aset.program_keahlian || '-' }}
                                </span>
                            </div>

                            <div>
                                <span class="text-[11px] font-semibold text-slate-400 dark:text-slate-500 uppercase tracking-wider block">
                                    Lokasi Ruangan
                                </span>
                                <span class="text-sm font-bold text-slate-800 dark:text-slate-200 block mt-1">
                                    {{ aset.ruangan || 'Tidak ada' }}
                                </span>
                            </div>

                            <div>
                                <span class="text-[11px] font-semibold text-slate-400 dark:text-slate-500 uppercase tracking-wider block">
                                    Penanggung Jawab
                                </span>
                                <span class="text-sm font-semibold text-slate-800 dark:text-slate-200 block mt-1">
                                    {{ aset.penanggung_jawab || '-' }}
                                </span>
                            </div>

                            <div>
                                <span class="text-[11px] font-semibold text-slate-400 dark:text-slate-500 uppercase tracking-wider block">
                                    Kondisi Fisik Barang
                                </span>
                                <div class="mt-1">
                                    <span class="inline-flex items-center gap-1.5 text-xs font-bold"
                                        :class="kondisiConfig[kondisiNormalized]?.text"
                                    >
                                        <span class="w-1.5 h-1.5 rounded-full" :class="kondisiConfig[kondisiNormalized]?.dot"></span>
                                        {{ kondisiNormalized }}
                                    </span>
                                </div>
                            </div>

                            <div class="col-span-full" v-if="aset.catatan_lapangan">
                                <span class="text-[11px] font-semibold text-slate-400 dark:text-slate-500 uppercase tracking-wider block mb-1">
                                    Catatan Lapangan (Status Fisik)
                                </span>
                                <p class="text-xs text-slate-600 dark:text-slate-400 leading-relaxed m-0">
                                    {{ aset.catatan_lapangan }}
                                </p>
                            </div>
                        </div>
                    </div>

                    <!-- Card 4: Berkas & Dokumentasi Fisik -->
                    <div class="bg-white dark:bg-[#111827] rounded-2xl border border-slate-200 dark:border-[#1f293d] shadow-sm p-6 sm:p-7">
                        <div class="flex items-center gap-3 pb-4 mb-5 border-b border-slate-100 dark:border-[#1f293d]">
                            <div class="w-8 h-8 rounded-lg bg-amber-50 dark:bg-amber-950/40 text-amber-600 dark:text-amber-400 flex items-center justify-center shrink-0">
                                <FileText class="w-4 h-4" />
                            </div>
                            <div>
                                <h3 class="text-sm font-bold text-slate-900 dark:text-slate-100 m-0">
                                    Berkas & Foto Dokumentasi
                                </h3>
                                <p class="text-xs text-slate-500 dark:text-slate-400 m-0">
                                    Bukti fisik barang dan dokumen serah terima yang tersimpan
                                </p>
                            </div>
                        </div>

                        <div v-if="aset.dokumentasi_url">
                            <!-- Pratinjau Gambar -->
                            <div v-if="isImageDoc" class="flex items-start gap-4 p-4 rounded-xl bg-slate-50 dark:bg-[#162032] border border-slate-200/80 dark:border-[#1f293d]">
                                <img :src="aset.dokumentasi_url" alt="Dokumentasi Aset" class="w-28 h-20 object-cover rounded-lg border border-slate-200 dark:border-slate-700 shrink-0" />
                                <div>
                                    <div class="text-xs font-bold text-slate-800 dark:text-slate-200">Foto Fisik Barang</div>
                                    <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5 mb-2.5">Dokumentasi fisik tersimpan di database sistem.</p>
                                    <button type="button" @click="showImageModal = true" 
                                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-[#111827] text-xs font-semibold text-[#499a13] hover:bg-slate-50 transition cursor-pointer"
                                    >
                                        <ExternalLink class="w-3.5 h-3.5" />
                                        <span>Buka Ukuran Asli</span>
                                    </button>
                                </div>
                            </div>

                            <!-- Pratinjau Dokumen PDF -->
                            <div v-else class="flex items-center justify-between p-4 rounded-xl bg-slate-50 dark:bg-[#162032] border border-slate-200/80 dark:border-[#1f293d] gap-4">
                                <div class="flex items-center gap-3">
                                    <div class="w-10 h-10 rounded-lg bg-rose-50 dark:bg-rose-950/50 text-rose-500 flex items-center justify-center shrink-0">
                                        <FileText class="w-5 h-5" />
                                    </div>
                                    <div>
                                        <div class="text-xs font-bold text-slate-800 dark:text-slate-200">Berkas Terlampir (PDF)</div>
                                        <div class="text-[11px] text-slate-500">Dokumen faktur atau berita acara serah terima</div>
                                    </div>
                                </div>
                                <a :href="aset.dokumentasi_url" target="_blank" download 
                                    class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-lg bg-[#499a13] hover:bg-[#3d8210] text-white text-xs font-bold transition no-underline shadow-xs"
                                >
                                    <Download class="w-3.5 h-3.5" />
                                    <span>Unduh Dokumen</span>
                                </a>
                            </div>
                        </div>

                        <div v-else class="p-5 rounded-xl bg-slate-50/60 dark:bg-[#162032]/40 border border-dashed border-slate-200 dark:border-[#1f293d] text-center text-xs text-slate-400 dark:text-slate-500">
                            Belum ada file foto atau dokumen yang dilampirkan untuk barang ini.
                        </div>
                    </div>

                </div>

                <!-- TAB 2: KARTU STOK & RIWAYAT MUTASI (Khusus Barang Habis Pakai) -->
                <div v-if="isHabisPakai && activeTab === 'kartu_stok'" class="bg-white dark:bg-[#111827] rounded-2xl border border-slate-200 dark:border-[#1f293d] shadow-sm overflow-hidden">
                    <div class="p-5 border-b border-slate-100 dark:border-[#1f293d] flex items-center justify-between flex-wrap gap-3 bg-slate-50/50 dark:bg-[#162032]/40">
                        <div>
                            <h4 class="text-sm font-bold text-slate-900 dark:text-slate-100 m-0 flex items-center gap-2">
                                <History class="w-4 h-4 text-emerald-600 dark:text-emerald-400" />
                                Kartu Stok & Riwayat Mutasi Persediaan
                            </h4>
                            <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5 m-0">
                                Rekam jejak seluruh transaksi barang masuk (penerimaan) dan barang keluar (distribusi)
                            </p>
                        </div>
                        <button v-if="canManage" @click="showRestockModal = true"
                            class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs shadow-xs transition cursor-pointer border-0"
                        >
                            <PackagePlus class="w-3.5 h-3.5" />
                            Tambah Stok Masuk
                        </button>
                    </div>

                    <!-- Mini KPI Summary Strip -->
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3.5 p-5 bg-white dark:bg-[#111827] border-b border-slate-100 dark:border-[#1f293d]">
                        <div class="p-3.5 rounded-xl bg-emerald-50/60 dark:bg-emerald-950/30 border border-emerald-100 dark:border-emerald-800/50">
                            <span class="text-[10px] font-bold text-emerald-800 dark:text-emerald-300 uppercase tracking-wider block mb-1">Total Masuk (Penerimaan)</span>
                            <div class="text-lg font-extrabold text-emerald-700 dark:text-emerald-300">
                                +{{ totalMutasiMasuk }} <span class="text-xs font-semibold text-emerald-600/80">{{ aset.satuan }}</span>
                            </div>
                        </div>

                        <div class="p-3.5 rounded-xl bg-rose-50/60 dark:bg-rose-950/30 border border-rose-100 dark:border-rose-800/50">
                            <span class="text-[10px] font-bold text-rose-800 dark:text-rose-300 uppercase tracking-wider block mb-1">Total Keluar (Distribusi)</span>
                            <div class="text-lg font-extrabold text-rose-700 dark:text-rose-300">
                                -{{ totalMutasiKeluar }} <span class="text-xs font-semibold text-rose-600/80">{{ aset.satuan }}</span>
                            </div>
                        </div>

                        <div class="p-3.5 rounded-xl bg-slate-50 dark:bg-[#162032] border border-slate-200/80 dark:border-[#1f293d]">
                            <span class="text-[10px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider block mb-1">Sisa Stok Fisik Saat Ini</span>
                            <div class="text-lg font-extrabold text-slate-800 dark:text-slate-100">
                                {{ aset.jumlah }} <span class="text-xs font-semibold text-slate-500">{{ aset.satuan }}</span>
                            </div>
                        </div>
                    </div>

                    <!-- Table Mutasi -->
                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse text-xs">
                            <thead>
                                <tr class="bg-slate-50/90 dark:bg-[#162032]/80 border-b border-slate-200/80 dark:border-[#1f293d] text-slate-500 dark:text-slate-400 uppercase tracking-wider font-bold text-[10px]">
                                    <th class="py-3 px-4">Tanggal</th>
                                    <th class="py-3 px-3">Tipe</th>
                                    <th class="py-3 px-3">No. Dokumen / Ref</th>
                                    <th class="py-3 px-3">Pihak / Rekanan</th>
                                    <th class="py-3 px-3">Kemasan</th>
                                    <th class="py-3 px-3 text-right">Masuk (+)</th>
                                    <th class="py-3 px-3 text-right">Keluar (-)</th>
                                    <th class="py-3 px-4 text-right">Saldo Stok</th>
                                    <th class="py-3 px-4">Dicatat Oleh</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-[#1f293d]">
                                <tr v-for="(m, idx) in mutasiList" :key="m.id || idx" class="hover:bg-slate-50/60 dark:hover:bg-[#162032]/50 transition-colors">
                                    <td class="py-3 px-4 font-semibold text-slate-700 dark:text-slate-300 whitespace-nowrap">
                                        {{ m.tanggal }}
                                    </td>
                                    <td class="py-3 px-3 whitespace-nowrap">
                                        <span v-if="m.tipe === 'masuk'" class="font-bold text-emerald-600 dark:text-emerald-400">
                                            Penerimaan
                                        </span>
                                        <span v-else class="font-bold text-rose-600 dark:text-rose-400">
                                            Pengeluaran
                                        </span>
                                    </td>
                                    <td class="py-3 px-3 font-mono text-slate-600 dark:text-slate-300 whitespace-nowrap">
                                        {{ m.no_dokumen }}
                                    </td>
                                    <td class="py-3 px-3 font-medium text-slate-800 dark:text-slate-200">
                                        {{ m.pihak || '-' }}
                                    </td>
                                    <td class="py-3 px-3 text-slate-500 dark:text-slate-400">
                                        <span v-if="m.jumlah_kemasan && m.satuan_kemasan">
                                            {{ m.jumlah_kemasan }} {{ m.satuan_kemasan }} <span v-if="m.isi_per_kemasan > 1" class="text-[10px] text-slate-400">(@ {{ m.isi_per_kemasan }} {{ m.satuan }})</span>
                                        </span>
                                        <span v-else>-</span>
                                    </td>
                                    <td class="py-3 px-3 text-right font-bold text-emerald-600 dark:text-emerald-400 whitespace-nowrap">
                                        <span v-if="m.tipe === 'masuk'">+{{ m.jumlah }} {{ m.satuan }}</span>
                                        <span v-else class="text-slate-300 dark:text-slate-600">-</span>
                                    </td>
                                    <td class="py-3 px-3 text-right font-bold text-rose-600 dark:text-rose-400 whitespace-nowrap">
                                        <span v-if="m.tipe === 'keluar'">-{{ m.jumlah }} {{ m.satuan }}</span>
                                        <span v-else class="text-slate-300 dark:text-slate-600">-</span>
                                    </td>
                                    <td class="py-3 px-4 text-right font-bold text-slate-800 dark:text-slate-200 whitespace-nowrap">
                                        {{ m.saldo }} {{ m.satuan }}
                                    </td>
                                    <td class="py-3 px-4 text-slate-500 dark:text-slate-400 whitespace-nowrap">
                                        {{ m.pencatat || '-' }}
                                    </td>
                                </tr>
                                <tr v-if="mutasiList.length === 0">
                                    <td colspan="9" class="p-12 text-center text-slate-400 dark:text-slate-500">
                                        <History class="w-10 h-10 text-slate-300 dark:text-slate-600 mx-auto mb-2" />
                                        <p class="font-bold text-sm text-slate-700 dark:text-slate-300 mb-0.5">Belum ada riwayat mutasi persediaan</p>
                                        <p class="text-xs">Pencatatan stok masuk dan pengeluaran akan otomatis terakumulasi di sini.</p>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- TAB 3: RIWAYAT PEMINJAMAN (Modal Only) -->
                <div v-if="!isHabisPakai && activeTab === 'peminjaman'" class="bg-white dark:bg-[#111827] rounded-2xl border border-slate-200 dark:border-[#1f293d] shadow-sm overflow-hidden">
                    <div class="p-5 border-b border-slate-100 dark:border-[#1f293d] flex items-center justify-between bg-slate-50/50 dark:bg-[#162032]/40">
                        <div>
                            <h4 class="text-sm font-bold text-slate-900 dark:text-slate-100 m-0">Riwayat Peminjaman Unit</h4>
                            <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5 m-0">Catatan peminjaman dan pengembalian aset ini oleh guru/staf</p>
                        </div>
                        <span class="text-xs font-bold text-slate-600 dark:text-slate-400 bg-slate-100 dark:bg-slate-800 px-2.5 py-1 rounded-lg">
                            {{ props.riwayatPeminjaman.length }} transaksi
                        </span>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse text-xs">
                            <thead>
                                <tr class="bg-slate-50/90 dark:bg-[#162032]/80 border-b border-slate-200 dark:border-[#1f293d] text-slate-500 uppercase tracking-wider font-bold text-[10px]">
                                    <th class="py-3 px-4">Kode Pinjam</th>
                                    <th class="py-3 px-4">Peminjam</th>
                                    <th class="py-3 px-4">Tgl Pinjam</th>
                                    <th class="py-3 px-4">Tgl Kembali</th>
                                    <th class="py-3 px-4">Kondisi Kembali</th>
                                    <th class="py-3 px-4">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-[#1f293d]">
                                <tr v-for="r in props.riwayatPeminjaman" :key="r.id" class="hover:bg-slate-50/60 dark:hover:bg-[#162032]/50 transition-colors">
                                    <td class="py-3 px-4 font-mono font-semibold text-slate-600 dark:text-slate-300">
                                        {{ r.kode_peminjaman || '-' }}
                                    </td>
                                    <td class="py-3 px-4">
                                        <div class="font-bold text-slate-800 dark:text-slate-200">{{ r.peminjam }}</div>
                                        <div class="text-[11px] text-slate-400">{{ r.jabatan }}</div>
                                    </td>
                                    <td class="py-3 px-4 text-slate-600 dark:text-slate-300">{{ r.tanggal_pinjam }}</td>
                                    <td class="py-3 px-4 text-slate-600 dark:text-slate-300">{{ r.tanggal_kembali || '-' }}</td>
                                    <td class="py-3 px-4">
                                        <span class="text-xs font-semibold"
                                            :class="r.kondisi_kembali === 'Baik' ? 'text-emerald-600 dark:text-emerald-400' : 'text-amber-600 dark:text-amber-400'"
                                        >
                                            {{ r.kondisi_kembali }}
                                        </span>
                                    </td>
                                    <td class="py-3 px-4">
                                        <span class="text-xs font-bold"
                                            :class="r.status === 'Disetujui' || r.status === 'Selesai' ? 'text-emerald-600 dark:text-emerald-400' : 'text-slate-600 dark:text-slate-300'"
                                        >
                                            {{ r.status }}
                                        </span>
                                    </td>
                                </tr>
                                <tr v-if="props.riwayatPeminjaman.length === 0">
                                    <td colspan="6" class="p-12 text-center text-slate-400 text-xs">
                                        Belum ada riwayat peminjaman untuk aset ini.
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- TAB 4: RIWAYAT PEMELIHARAAN (Modal Only) -->
                <div v-if="!isHabisPakai && activeTab === 'pemeliharaan'" class="bg-white dark:bg-[#111827] rounded-2xl border border-slate-200 dark:border-[#1f293d] shadow-sm overflow-hidden">
                    <div class="p-5 border-b border-slate-100 dark:border-[#1f293d] flex items-center justify-between bg-slate-50/50 dark:bg-[#162032]/40">
                        <div>
                            <h4 class="text-sm font-bold text-slate-900 dark:text-slate-100 m-0">Riwayat Pemeliharaan & Servis</h4>
                            <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5 m-0">Log servis, perbaikan, dan perawatan berkala aset</p>
                        </div>
                        <span class="text-xs font-bold text-slate-600 dark:text-slate-400 bg-slate-100 dark:bg-slate-800 px-2.5 py-1 rounded-lg">
                            {{ props.riwayatPemeliharaan.length }} catatan
                        </span>
                    </div>

                    <div class="p-5 space-y-3">
                        <div v-for="p in props.riwayatPemeliharaan" :key="p.id"
                            class="p-4 rounded-xl bg-slate-50 dark:bg-[#162032] border border-slate-200/70 dark:border-[#1f293d] flex items-start justify-between gap-4 flex-wrap"
                        >
                            <div>
                                <div class="text-xs font-bold text-slate-900 dark:text-slate-100">{{ p.jenis }}</div>
                                <div class="text-[11px] text-slate-400 mt-0.5">{{ p.tanggal }} &bull; {{ p.teknisi }}</div>
                                <p class="text-xs text-slate-600 dark:text-slate-400 italic mt-2 m-0">{{ p.catatan }}</p>
                            </div>
                            <div class="text-right shrink-0">
                                <div class="text-xs font-bold text-amber-600">{{ formatRupiah(p.biaya) }}</div>
                                <span class="inline-block mt-1 text-xs font-bold text-emerald-600 dark:text-emerald-400">
                                    {{ p.hasil }}
                                </span>
                            </div>
                        </div>

                        <div v-if="props.riwayatPemeliharaan.length === 0" class="p-12 text-center text-slate-400 text-xs">
                            Belum ada riwayat pemeliharaan untuk aset ini.
                        </div>
                    </div>
                </div>

            </div>

            <!-- Right Sidebar Column (Sticky Summary & Quick Actions) -->
            <div class="w-full lg:w-80 xl:w-[320px] shrink-0 space-y-4 lg:sticky lg:top-20">

                <!-- 1. Foto Fisik Aset (Jika Ada) -->
                <div v-if="aset.dokumentasi_url && isImageDoc" class="bg-white dark:bg-[#111827] rounded-2xl border border-slate-200 dark:border-[#1f293d] p-4 shadow-sm">
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-[11px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-wider">Foto Fisik</span>
                        <button type="button" @click="showImageModal = true" class="text-xs font-bold text-[#499a13] hover:underline bg-transparent border-0 p-0 cursor-pointer">
                            Perbesar
                        </button>
                    </div>
                    <div @click="showImageModal = true" class="aspect-video w-full rounded-xl overflow-hidden border border-slate-200 dark:border-slate-800 relative cursor-pointer group bg-slate-100">
                        <img :src="aset.dokumentasi_url" :alt="aset.nama" class="w-full h-full object-cover group-hover:scale-105 transition duration-300" />
                        <div class="absolute inset-0 bg-black/40 opacity-0 group-hover:opacity-100 transition flex items-center justify-center text-white text-xs font-semibold gap-1.5">
                            <ExternalLink class="w-4 h-4" />
                            <span>Lihat Foto Penuh</span>
                        </div>
                    </div>
                </div>

                <!-- 2. WIDGET KHUSUS BARANG MODAL: QR CODE LABEL -->
                <div v-if="!isHabisPakai" class="bg-white dark:bg-[#111827] rounded-2xl border border-slate-200 dark:border-[#1f293d] p-5 shadow-sm text-center">
                    <div class="flex items-center justify-between mb-3 text-left">
                        <span class="text-[11px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-wider">QR Code Identifikasi</span>
                        <span class="text-[11px] font-bold text-emerald-600 dark:text-emerald-400">Auto Generated</span>
                    </div>

                    <div class="w-40 h-40 mx-auto my-3 bg-white p-2.5 rounded-xl border border-slate-200 dark:border-slate-700 shadow-2xs flex items-center justify-center">
                        <img v-if="qrDataUrl" :src="qrDataUrl" :alt="`QR ${aset.kode}`" class="w-full h-full object-contain" />
                        <div v-else class="text-xs text-slate-400">Menyiapkan QR...</div>
                    </div>

                    <div class="border-t border-slate-100 dark:border-[#1f293d] pt-3 mb-4">
                        <div class="font-mono text-sm font-bold text-slate-900 dark:text-slate-100">{{ aset.qr_code || aset.kode }}</div>
                        <div class="text-[11px] text-slate-400 mt-0.5">SMKN 1 Gorontalo &bull; Aset KIB</div>
                    </div>

                    <div class="grid grid-cols-2 gap-2">
                        <button type="button" @click="downloadQrCode" :disabled="!qrDataUrl"
                            class="py-2 px-3 rounded-xl border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] hover:bg-slate-50 dark:hover:bg-[#1f293d] text-xs font-bold text-slate-700 dark:text-slate-300 flex items-center justify-center gap-1.5 transition cursor-pointer disabled:opacity-50"
                        >
                            <Download class="w-3.5 h-3.5" />
                            <span>Unduh</span>
                        </button>
                        <button type="button" @click="printQrLabel" :disabled="!qrDataUrl"
                            class="py-2 px-3 rounded-xl bg-[#499a13] hover:bg-[#3d8210] text-white text-xs font-bold flex items-center justify-center gap-1.5 shadow-xs transition cursor-pointer border-0 disabled:opacity-50"
                        >
                            <Printer class="w-3.5 h-3.5" />
                            <span>Cetak</span>
                        </button>
                    </div>
                </div>

                <!-- 3. WIDGET KHUSUS BARANG HABIS PAKAI: STATUS & RINGKASAN STOK -->
                <div v-if="isHabisPakai" class="bg-white dark:bg-[#111827] rounded-2xl border border-slate-200 dark:border-[#1f293d] p-5 shadow-sm space-y-4">
                    <div class="flex items-center justify-between pb-3 border-b border-slate-100 dark:border-[#1f293d]">
                        <span class="text-[11px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-wider">Status Persediaan</span>
                        <span class="text-xs font-bold"
                            :class="aset.jumlah <= 0 
                                ? 'text-rose-600 dark:text-rose-400' 
                                : (aset.batas_stok_minimum > 0 && aset.jumlah <= aset.batas_stok_minimum)
                                    ? 'text-amber-600 dark:text-amber-400'
                                    : 'text-emerald-600 dark:text-emerald-400'"
                        >
                            {{ aset.jumlah <= 0 ? 'Habis' : (aset.batas_stok_minimum > 0 && aset.jumlah <= aset.batas_stok_minimum ? 'Menipis' : 'Stok Aman') }}
                        </span>
                    </div>

                    <!-- Clean Hero Stock Counter -->
                    <div class="py-4 px-3 rounded-xl bg-slate-50 dark:bg-[#162032] border border-slate-200/80 dark:border-[#1f293d] text-center">
                        <span class="text-[11px] font-semibold text-slate-400 uppercase tracking-wider block">Sisa Stok Fisik</span>
                        <div class="text-3xl font-black text-slate-900 dark:text-slate-100 mt-1">
                            {{ aset.jumlah }} <span class="text-sm font-bold text-slate-500">{{ aset.satuan }}</span>
                        </div>
                        <div v-if="aset.satuan_kemasan && aset.isi_per_kemasan > 1" class="text-xs text-emerald-600 dark:text-emerald-400 font-semibold mt-1">
                            Setara {{ Math.floor(aset.jumlah / aset.isi_per_kemasan) }} {{ aset.satuan_kemasan }}
                            <span v-if="aset.jumlah % aset.isi_per_kemasan > 0" class="text-slate-500">
                                + {{ aset.jumlah % aset.isi_per_kemasan }} {{ aset.satuan }}
                            </span>
                        </div>
                    </div>

                    <div class="space-y-2.5 text-xs">
                        <div class="flex items-center justify-between py-1 border-b border-slate-100 dark:border-[#1f293d]">
                            <span class="text-slate-500">Batas Stok Min.</span>
                            <span class="font-bold text-slate-800 dark:text-slate-200">
                                {{ aset.batas_stok_minimum ? aset.batas_stok_minimum + ' ' + aset.satuan : '-' }}
                            </span>
                        </div>

                        <div v-if="aset.tanggal_kadaluarsa" class="flex items-center justify-between py-1 border-b border-slate-100 dark:border-[#1f293d]">
                            <span class="text-slate-500">Kedaluwarsa</span>
                            <span class="font-bold text-amber-600">{{ aset.tanggal_kadaluarsa }}</span>
                        </div>

                        <div class="flex items-center justify-between py-1">
                            <span class="text-slate-500">Total Nilai Stok</span>
                            <span class="font-extrabold text-emerald-700 dark:text-emerald-400 text-sm">
                                {{ formatRupiah(aset.nilai_perolehan) }}
                            </span>
                        </div>
                    </div>

                    <!-- Shortcut ke Kartu Stok -->
                    <button type="button" @click="activeTab = 'kartu_stok'"
                        class="w-full py-2.5 px-3 rounded-xl border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] hover:bg-slate-50 dark:hover:bg-[#1f293d] text-xs font-bold text-slate-700 dark:text-slate-300 flex items-center justify-center gap-2 transition cursor-pointer shadow-xs"
                    >
                        <History class="w-3.5 h-3.5 text-slate-400" />
                        <span>Buka Riwayat & Kartu Stok</span>
                    </button>
                </div>

                <!-- 4. WIDGET KHUSUS BARANG MODAL: RINGKASAN PEMANFAATAN -->
                <div v-if="!isHabisPakai" class="bg-white dark:bg-[#111827] rounded-2xl border border-slate-200 dark:border-[#1f293d] p-5 shadow-sm space-y-3">
                    <span class="text-[11px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-wider block pb-2 border-b border-slate-100 dark:border-[#1f293d]">
                        Pemanfaatan Aset
                    </span>

                    <div class="space-y-2.5 text-xs">
                        <div class="flex items-center justify-between py-1 border-b border-slate-100 dark:border-[#1f293d]">
                            <span class="text-slate-500">Lokasi Penempatan</span>
                            <span class="font-bold text-slate-800 dark:text-slate-200">{{ aset.ruangan || '-' }}</span>
                        </div>
                        <div class="flex items-center justify-between py-1 border-b border-slate-100 dark:border-[#1f293d]">
                            <span class="text-slate-500">Total Peminjaman</span>
                            <span class="font-bold text-slate-800 dark:text-slate-200">{{ props.riwayatPeminjaman.length }} kali</span>
                        </div>
                        <div class="flex items-center justify-between py-1">
                            <span class="text-slate-500">Total Servis / Perawatan</span>
                            <span class="font-bold text-slate-800 dark:text-slate-200">{{ props.riwayatPemeliharaan.length }} kali</span>
                        </div>
                    </div>
                </div>

            </div>

        </div>

        <!-- Lightbox Pratinjau Foto Fisik Aset -->
        <ImageLightboxModal 
            :show="showImageModal" 
            :images="aset.dokumentasi_url" 
            :title="'Foto Fisik Aset: ' + aset.nama" 
            @close="showImageModal = false" 
        />

        <!-- Modal Restock Persediaan BHP -->
        <RestockBhpModal 
            :show="showRestockModal" 
            :asset="aset" 
            @close="showRestockModal = false" 
            @success="handleRestockSuccess" 
        />

    </AuthenticatedLayout>
</template>