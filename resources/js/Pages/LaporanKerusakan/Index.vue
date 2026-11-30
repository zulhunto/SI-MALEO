<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { ref, computed, watch } from 'vue';
import FilterDropdown from '@/Components/FilterDropdown.vue';
import ImageLightboxModal from '@/Components/ImageLightboxModal.vue';
import { 
    Search, Plus, Eye, Wrench, Clock, CheckCircle2, 
    AlertTriangle, X, MapPin, FileText, ExternalLink, Image as ImageIcon
} from 'lucide-vue-next';
import { useToast } from '@/Composables/useToast';

const props = defineProps({
    laporanProp: { type: Array, default: () => [] },
    activeTab: { type: String, default: 'laporan' }
});

const page = usePage();
const currentUser = computed(() => page.props.auth?.user);
const role = computed(() => currentUser.value?.role ?? 'user');
const isOperatorOrWaka = computed(() => ['operator', 'waka'].includes(role.value));
const isHandler = computed(() => ['operator', 'waka', 'sarpras', 'admin'].includes(role.value));

const { addToast } = useToast();

const search = ref('');
const filterState = ref({
    status: '',
    tingkat: ''
});

const filterOptions = [
    { 
        key: 'status', 
        label: 'Status', 
        items: ['Menunggu Tindak Lanjut', 'Diverifikasi', 'Dalam Penanganan', 'Selesai', 'Tidak Dapat Diperbaiki'] 
    },
    { 
        key: 'tingkat', 
        label: 'Tingkat Kerusakan', 
        items: ['Belum Dinilai', 'Ringan', 'Sedang', 'Berat'] 
    },
];

const statusFilterMap = {
    'Menunggu Tindak Lanjut': 'dilaporkan',
    'Diverifikasi': 'diverifikasi',
    'Dalam Penanganan': 'dalam_perbaikan',
    'Selesai': 'selesai',
    'Tidak Dapat Diperbaiki': 'tidak_dapat_diperbaiki',
};

const tingkatFilterMap = {
    'Belum Dinilai': 'belum',
    'Ringan': 'ringan',
    'Sedang': 'sedang',
    'Berat': 'berat',
};

const laporan = ref(props.laporanProp);

watch(() => props.laporanProp, (newVal) => {
    laporan.value = newVal;
});

// Lightbox state for in-app photo preview
const lightboxState = ref({
    show: false,
    images: [],
    initialIndex: 0,
    title: 'Foto Kerusakan'
});

const openLightbox = (images, initialIndex = 0, title = 'Foto Kerusakan') => {
    lightboxState.value = {
        show: true,
        images: Array.isArray(images) ? images : [images],
        initialIndex,
        title
    };
};

// MALEO Status Config with Dot Indicator
const statusConfig = {
    'dilaporkan': { 
        bg: '#fef6f0', 
        color: '#a04603', 
        dot: '#ef6905', 
        label: 'Menunggu Tindak Lanjut' 
    },
    'diverifikasi': { 
        bg: '#eff6ff', 
        color: '#1d4ed8', 
        dot: '#3b82f6', 
        label: 'Diverifikasi' 
    },
    'dalam_perbaikan': { 
        bg: '#faf5ff', 
        color: '#1d4ed8', 
        dot: '#3b82f6', 
        label: 'Dalam Penanganan' 
    },
    'selesai': { 
        bg: '#f3fbee', 
        color: '#499a13', 
        dot: '#499a13', 
        label: 'Selesai Ditangani' 
    },
    'tidak_dapat_diperbaiki': { 
        bg: '#fff1f2', 
        color: '#be123c', 
        dot: '#f43f5e', 
        label: 'Tidak Dapat Diperbaiki' 
    },
};

// Summary metrics
const stats = computed(() => ({
    total: laporan.value.length,
    menunggu: laporan.value.filter(l => l.status === 'dilaporkan').length,
    proses: laporan.value.filter(l => ['diverifikasi', 'dalam_perbaikan'].includes(l.status)).length,
    selesai: laporan.value.filter(l => l.status === 'selesai').length,
}));

// Filtered list
const filtered = computed(() => laporan.value.filter(l => {
    const q = search.value.toLowerCase();
    const matchSearch = (l.namaAset || '').toLowerCase().includes(q) 
                     || (l.kode || '').toLowerCase().includes(q)
                     || (l.kodeAset || '').toLowerCase().includes(q)
                     || (l.pelapor || '').toLowerCase().includes(q)
                     || (l.lokasiAset || '').toLowerCase().includes(q);

    let matchStatus = true;
    if (filterState.value.status) {
        const targetStatus = statusFilterMap[filterState.value.status];
        matchStatus = (l.status === targetStatus);
    }

    let matchTingkat = true;
    if (filterState.value.tingkat) {
        const targetTingkat = tingkatFilterMap[filterState.value.tingkat];
        if (targetTingkat === 'belum') {
            matchTingkat = !l.tingkatRaw;
        } else {
            matchTingkat = (l.tingkatRaw === targetTingkat);
        }
    }

    return matchSearch && matchStatus && matchTingkat;
}));

// ===================== MODAL DETAIL =====================
const showDetailModal = ref(false);
const detailItem = ref(null);

function openDetail(item) {
    detailItem.value = item;
    showDetailModal.value = true;
}

function closeDetail() {
    showDetailModal.value = false;
    detailItem.value = null;
}

// ===================== MODAL TINDAK LANJUT =====================
const showTindakModal = ref(false);
const activeItem = ref(null);

const tindakForm = useForm({
    tingkat_kerusakan: '',
    status: 'diverifikasi',
    catatan_penanganan: '',
});

function openTindakLanjut(item) {
    // If opening from detail modal, close detail modal
    if (showDetailModal.value) {
        showDetailModal.value = false;
    }
    activeItem.value = item;
    tindakForm.tingkat_kerusakan = item.tingkatRaw || 'ringan';
    tindakForm.status = item.status === 'dilaporkan' ? 'diverifikasi' : item.status;
    tindakForm.catatan_penanganan = item.catatanPenanganan || '';
    showTindakModal.value = true;
}

function closeTindakModal() {
    showTindakModal.value = false;
    activeItem.value = null;
    tindakForm.reset();
}

function submitTindakLanjut() {
    if (!activeItem.value) return;

    tindakForm.patch(`/laporan-kerusakan/${activeItem.value.id}`, {
        preserveScroll: true,
        onSuccess: () => {
            closeTindakModal();
            addToast('Tindak lanjut berhasil disimpan dan notifikasi telah dikirim ke pelapor.', 'success');
        },
        onError: () => {
            addToast('Gagal menyimpan tindak lanjut. Periksa data kembali.', 'error');
        }
    });
}
</script>

<template>
    <Head title="Laporan Kerusakan Aset" />
    <AuthenticatedLayout page-title="Laporan Kerusakan">

        <!-- Header -->
        <div class="flex items-center justify-between mb-6 flex-wrap gap-3">
            <div>
                <h2 class="text-xl font-extrabold text-slate-900 dark:text-slate-100 mb-0.5">
                    Pemeliharaan & Perbaikan
                </h2>
                <p class="text-[13px] text-slate-500 dark:text-slate-400">
                    {{ isOperatorOrWaka 
                        ? 'Tindak lanjuti laporan kerusakan dari pengguna dan catat riwayat pemeliharaan aset.' 
                        : 'Pantau status penanganan laporan kerusakan dan perbaikan aset.' 
                    }}
                </p>
            </div>

            <!-- Header Action -->
            <div v-if="!isOperatorOrWaka">
                <Link href="/laporan-kerusakan/create"
                    class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-[#499a13] hover:bg-[#3d8210] text-[13px] font-bold text-white no-underline shadow-md shadow-emerald-900/10 transition-colors">
                    <Plus class="w-4 h-4" stroke-width="2.5" />
                    Laporkan Kerusakan
                </Link>
            </div>
        </div>

        <!-- Custom Tabs for Unified Module (Only for handlers) -->
        <div v-if="isHandler" class="flex gap-8 border-b border-slate-200 dark:border-[#1f293d] mb-6">
            <!-- Tab: Laporan Masuk -->
            <Link href="/pemeliharaan?tab=laporan" 
                class="pb-3 text-sm font-bold no-underline transition-all border-b-2"
                :class="props.activeTab === 'laporan' ? 'text-slate-900 dark:text-slate-100 border-[#499a13]' : 'text-slate-500 dark:text-slate-400 border-transparent hover:text-slate-700 dark:hover:text-slate-300'">
                Laporan Masuk
            </Link>
            <!-- Tab: Riwayat Pemeliharaan -->
            <Link href="/pemeliharaan?tab=pemeliharaan"
                class="pb-3 text-sm font-bold no-underline transition-all border-b-2"
                :class="props.activeTab === 'pemeliharaan' ? 'text-slate-900 dark:text-slate-100 border-[#499a13]' : 'text-slate-500 dark:text-slate-400 border-transparent hover:text-slate-700 dark:hover:text-slate-300'">
                Data Pemeliharaan
            </Link>
        </div>

        <!-- Stat Cards (Standard MALEO Design) -->
        <div class="grid grid-cols-2 sm:grid-cols-2 md:grid-cols-4 gap-3 mb-5">
            <div v-for="stat in [
                { label: 'Total Laporan',            value: stats.total,    sub: 'seluruh aduan kerusakan', color: '#499a13', icon: FileText, iconColor: 'text-emerald-500' },
                { label: 'Menunggu Tindak Lanjut',   value: stats.menunggu, sub: 'menanti telaah petugas', color: '#ea580c', icon: AlertTriangle, iconColor: 'text-amber-500' },
                { label: 'Dalam Penanganan',         value: stats.proses,   sub: 'sedang tahap perbaikan',  color: '#1d4ed8', icon: Wrench, iconColor: 'text-blue-500' },
                { label: 'Selesai Ditangani',        value: stats.selesai,  sub: 'tuntas diperbaiki',       color: '#15803d', icon: CheckCircle2, iconColor: 'text-green-500' },
            ]" :key="stat.label"
                class="bg-white dark:bg-[#111827] rounded-xl p-3.5 sm:p-4 border border-slate-100 dark:border-[#1f293d] shadow-sm transition-colors">
                <div class="flex items-center justify-between mb-2">
                    <p class="text-[11px] text-slate-400 dark:text-slate-500 font-semibold uppercase tracking-wider m-0">{{ stat.label }}</p>
                    <component :is="stat.icon" class="w-4 h-4" :class="stat.iconColor" />
                </div>
                <p class="text-xl font-extrabold mb-0.5" :style="`color:${stat.color};`">{{ stat.value }}</p>
                <p class="text-[11px] text-slate-400 dark:text-slate-500 m-0">{{ stat.sub }}</p>
            </div>
        </div>

        <!-- Table Card (Standard MALEO Design) -->
        <div class="bg-white dark:bg-[#111827] rounded-2xl border border-slate-200 dark:border-[#1f293d] shadow-sm overflow-hidden transition-colors">

            <!-- Filters & Actions Toolbar -->
            <div class="p-4 sm:px-5 border-b border-slate-100 dark:border-[#1f293d] flex items-center justify-between gap-3 flex-wrap">
                
                <!-- Left side: Search & FilterDropdown -->
                <div class="flex items-center gap-2.5 flex-wrap flex-1">
                    <!-- Search input -->
                    <div class="flex-1 min-w-[240px] max-w-[380px] relative">
                        <Search class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" />
                        <input v-model="search" type="text" placeholder="Cari kode, aset, pelapor, atau lokasi..."
                            class="w-full py-2 pl-9 pr-3 rounded-lg border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] text-[13px] text-slate-800 dark:text-slate-100 placeholder-slate-400 dark:placeholder-slate-500 outline-none focus:border-[#499a13] dark:focus:border-[#499a13] transition-colors" />
                    </div>

                    <!-- MALEO Reusable FilterDropdown -->
                    <FilterDropdown v-model="filterState" :options="filterOptions" />

                    <!-- Count info -->
                    <span class="text-xs text-slate-400 dark:text-slate-500 whitespace-nowrap" v-if="filtered.length > 0">
                        {{ filtered.length }} laporan
                    </span>
                </div>

            </div>

            <!-- Standard Table Layout -->
            <div class="overflow-x-auto">
                <table class="w-full border-collapse text-[13px]">
                    <thead>
                        <tr class="bg-slate-50 dark:bg-[#162032] border-b border-slate-200 dark:border-[#1f293d] text-slate-500 dark:text-slate-400">
                            <th class="p-3 px-4 text-left text-[11px] font-bold tracking-wider">KODE</th>
                            <th class="p-3 px-4 text-left text-[11px] font-bold tracking-wider">NAMA ASET & KODE</th>
                            <th class="p-3 px-4 text-left text-[11px] font-bold tracking-wider">PELAPOR & LOKASI</th>
                            <th class="p-3 px-4 text-left text-[11px] font-bold tracking-wider">TANGGAL</th>
                            <th class="p-3 px-4 text-left text-[11px] font-bold tracking-wider">TINGKAT KERUSAKAN</th>
                            <th class="p-3 px-4 text-left text-[11px] font-bold tracking-wider">STATUS PENANGANAN</th>
                            <th class="p-3 px-4 text-center text-[11px] font-bold tracking-wider">AKSI</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="item in filtered" :key="item.id"
                            class="border-b border-slate-100 dark:border-[#1f293d] hover:bg-slate-50 dark:hover:bg-[#162032]/70 transition-colors">

                            <!-- Kode Laporan -->
                            <td class="p-3 px-4">
                                <span class="font-mono text-xs font-semibold text-slate-700 dark:text-slate-200 bg-slate-100 dark:bg-[#162032] border border-slate-200 dark:border-[#1f293d] px-2 py-0.5 rounded-md inline-block">
                                    {{ item.kode }}
                                </span>
                            </td>

                            <!-- Nama Aset & Kode Aset -->
                            <td class="p-3 px-4">
                                <p class="font-bold text-slate-900 dark:text-slate-100 m-0 mb-0.5">{{ item.namaAset }}</p>
                                <p class="text-[11px] text-slate-400 dark:text-slate-500 font-mono m-0">{{ item.kodeAset }}</p>
                            </td>

                            <!-- Pelapor & Lokasi -->
                            <td class="p-3 px-4">
                                <p class="font-semibold text-slate-900 dark:text-slate-100 m-0 mb-0.5">{{ item.pelapor }}</p>
                                <p class="text-[11px] text-slate-500 dark:text-slate-400 inline-flex items-center gap-1 m-0">
                                    <MapPin class="w-3 h-3 text-slate-400" /> {{ item.lokasiAset }}
                                </p>
                            </td>

                            <!-- Tanggal Laporan -->
                            <td class="p-3 px-4 text-slate-500 dark:text-slate-400 whitespace-nowrap text-xs">
                                {{ item.tanggal }}
                            </td>

                            <!-- Tingkat Kerusakan -->
                            <td class="p-3 px-4">
                                <span v-if="item.tingkatRaw === 'ringan'" class="text-xs font-semibold text-emerald-600 dark:text-emerald-400">
                                    Ringan
                                </span>
                                <span v-else-if="item.tingkatRaw === 'sedang'" class="text-xs font-semibold text-orange-600 dark:text-orange-400">
                                    Sedang
                                </span>
                                <span v-else-if="item.tingkatRaw === 'berat'" class="text-xs font-semibold text-rose-600 dark:text-rose-400">
                                    Berat
                                </span>
                                <span v-else class="text-xs font-medium text-slate-400">
                                    Menunggu Penilaian
                                </span>
                            </td>

                            <!-- Status Penanganan -->
                            <td class="p-3 px-4">
                                <span class="text-xs font-semibold whitespace-nowrap"
                                    :class="{
                                        'text-amber-600 dark:text-amber-400': item.status === 'dilaporkan',
                                        'text-blue-600 dark:text-blue-400': ['diverifikasi', 'dalam_perbaikan'].includes(item.status),
                                        'text-emerald-600 dark:text-emerald-400': item.status === 'selesai',
                                        'text-rose-600 dark:text-rose-400': item.status === 'tidak_dapat_diperbaiki'
                                    }">
                                    {{ statusConfig[item.status]?.label || item.status }}
                                </span>
                                <p v-if="item.ditanganiOleh" class="text-[10px] text-slate-400 dark:text-slate-500 mt-0.5 m-0">
                                    Oleh: {{ item.ditanganiOleh }}
                                </p>
                            </td>

                            <!-- Aksi -->
                            <td class="p-3 px-4 text-center">
                                <div class="flex items-center justify-center gap-1.5">
                                    <!-- Detail Action -->
                                    <button @click="openDetail(item)" title="Lihat Detail"
                                        class="w-8 h-8 rounded-lg bg-slate-100 dark:bg-[#162032] hover:bg-emerald-50 dark:hover:bg-emerald-950/40 text-[#499a13] border border-slate-200 dark:border-[#1f293d] inline-flex items-center justify-center transition-colors cursor-pointer">
                                        <Eye class="w-4 h-4" />
                                    </button>

                                    <!-- Tindak Lanjut Action for Handlers -->
                                    <button v-if="isHandler" @click="openTindakLanjut(item)" title="Tindak Lanjuti Laporan"
                                        class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-[#499a13] hover:bg-[#3d8210] text-white text-xs font-bold border-none cursor-pointer shadow-sm transition-colors">
                                        <Wrench class="w-3.5 h-3.5" />
                                        <span>Tindak Lanjuti</span>
                                    </button>
                                </div>
                            </td>
                        </tr>

                        <!-- Empty state -->
                        <tr v-if="filtered.length === 0">
                            <td colspan="7" class="p-14 text-center text-slate-400 dark:text-slate-500">
                                <AlertTriangle class="w-10 h-10 text-slate-300 dark:text-slate-600 mx-auto mb-3" />
                                <p class="font-semibold text-sm text-slate-600 dark:text-slate-300 mb-1">Tidak ada laporan kerusakan</p>
                                <p class="text-xs">Coba ubah filter atau kata kunci pencarian</p>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Pagination Bar (Standard MALEO Design) -->
            <div class="p-3.5 sm:px-5 border-t border-slate-100 dark:border-[#1f293d] flex items-center justify-between flex-wrap gap-2.5 bg-white dark:bg-[#111827] transition-colors">
                <p class="text-xs text-slate-400 dark:text-slate-500 m-0">
                    Menampilkan <strong class="text-slate-700 dark:text-slate-200">{{ filtered.length }}</strong> dari <strong class="text-slate-700 dark:text-slate-200">{{ laporan.length }}</strong> laporan
                </p>
                <div class="flex gap-1.5">
                    <button class="px-3 py-1.5 rounded-lg border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] text-xs font-medium text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-[#1f293d] transition-colors cursor-pointer">
                        ‹ Sebelumnya
                    </button>
                    <button class="px-3 py-1.5 rounded-lg border-none bg-[#499a13] text-xs font-semibold text-white cursor-pointer">
                        1
                    </button>
                    <button class="px-3 py-1.5 rounded-lg border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] text-xs font-medium text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-[#1f293d] transition-colors cursor-pointer">
                        Berikutnya ›
                    </button>
                </div>
            </div>
        </div>

        <!-- =================== MODAL DETAIL LAPORAN =================== -->
        <div v-if="showDetailModal && detailItem" 
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs transition-opacity animate-in fade-in"
            @click.self="closeDetail">
            <div class="bg-white dark:bg-[#111827] rounded-2xl border border-slate-200 dark:border-[#1f293d] shadow-xl max-w-lg w-full overflow-hidden transition-colors">
                
                <!-- Modal Header -->
                <div class="p-4 px-5 border-b border-slate-100 dark:border-[#1f293d] flex items-center justify-between">
                    <div class="flex items-center gap-2.5">
                        <div class="w-9 h-9 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 flex items-center justify-center">
                            <FileText class="w-5 h-5 text-[#499a13]" />
                        </div>
                        <div>
                            <h3 class="text-base font-extrabold text-slate-900 dark:text-slate-100 m-0">Detail Laporan Kerusakan</h3>
                            <p class="text-xs text-slate-500 dark:text-slate-400 m-0">{{ detailItem.kode }}</p>
                        </div>
                    </div>
                    <button @click="closeDetail" 
                        class="p-1 rounded-lg hover:bg-slate-100 dark:hover:bg-[#162032] text-slate-400 hover:text-slate-600 dark:hover:text-slate-300 transition-colors cursor-pointer">
                        <X class="w-5 h-5" />
                    </button>
                </div>

                <!-- Modal Body -->
                <div class="p-5 max-h-[75vh] overflow-y-auto flex flex-col gap-4">
                    
                    <!-- Badges Status & Tingkat -->
                    <div class="flex items-center gap-2 flex-wrap">
                        <!-- Status Pill -->
                        <span class="inline-flex items-center gap-1.5 text-[11px] font-semibold px-3 py-1 rounded-full"
                            :style="`background:${statusConfig[detailItem.status]?.bg || '#f1f5f9'};color:${statusConfig[detailItem.status]?.color || '#475569'};`">
                            <span class="w-1.5 h-1.5 rounded-full" :style="`background:${statusConfig[detailItem.status]?.dot || '#94a3b8'};`"></span>
                            {{ statusConfig[detailItem.status]?.label || detailItem.status }}
                        </span>

                        <!-- Tingkat Kerusakan Pill -->
                        <span v-if="detailItem.tingkatRaw"
                            class="text-[11px] font-semibold px-3 py-1 rounded-full bg-slate-50 dark:bg-[#162032] border border-slate-200 dark:border-[#1f293d] text-slate-700 dark:text-slate-200">
                            Tingkat: {{ detailItem.tingkatKerusakan }}
                        </span>
                        <span v-else
                            class="text-[11px] font-medium px-3 py-1 rounded-full bg-slate-50 dark:bg-[#162032] border border-dashed border-slate-300 dark:border-slate-700 text-slate-400">
                            Tingkat: Menunggu Penilaian
                        </span>
                    </div>

                    <!-- Asset & Report Meta Grid -->
                    <div class="grid grid-cols-2 gap-3 bg-slate-50 dark:bg-[#162032] border border-slate-200 dark:border-[#1f293d] rounded-xl p-3.5">
                        <div>
                            <span class="text-[11px] text-slate-400 dark:text-slate-500 block">Nama Aset</span>
                            <span class="text-[13px] font-bold text-slate-900 dark:text-slate-100">{{ detailItem.namaAset }}</span>
                        </div>
                        <div>
                            <span class="text-[11px] text-slate-400 dark:text-slate-500 block">Kode Aset</span>
                            <span class="text-xs font-mono font-semibold text-[#499a13]">{{ detailItem.kodeAset }}</span>
                        </div>
                        <div>
                            <span class="text-[11px] text-slate-400 dark:text-slate-500 block">Lokasi Ruangan</span>
                            <span class="text-xs font-semibold text-slate-700 dark:text-slate-300">{{ detailItem.lokasiAset }}</span>
                        </div>
                        <div>
                            <span class="text-[11px] text-slate-400 dark:text-slate-500 block">Tanggal Dilaporkan</span>
                            <span class="text-xs font-semibold text-slate-700 dark:text-slate-300">{{ detailItem.tanggal }}</span>
                        </div>
                        <div class="col-span-2 border-t border-dashed border-slate-200 dark:border-slate-700 pt-2 mt-1">
                            <span class="text-[11px] text-slate-400 dark:text-slate-500 block">Dilaporkan Oleh</span>
                            <span class="text-xs font-semibold text-slate-900 dark:text-slate-100">
                                {{ detailItem.pelapor }} <span class="text-slate-400 font-normal">({{ detailItem.jabatan }})</span>
                            </span>
                        </div>
                    </div>

                    <!-- Deskripsi Kerusakan -->
                    <div>
                        <span class="text-xs font-bold text-slate-900 dark:text-slate-100 block mb-1.5">Deskripsi Kerusakan dari Pelapor</span>
                        <div class="bg-white dark:bg-[#162032] border border-slate-200 dark:border-[#1f293d] rounded-xl p-3 text-[13px] text-slate-700 dark:text-slate-300 leading-relaxed">
                            {{ detailItem.deskripsi }}
                        </div>
                    </div>

                    <!-- Foto Kerusakan dari Pelapor -->
                    <div>
                        <div class="flex items-center justify-between mb-1.5">
                            <span class="text-xs font-bold text-slate-900 dark:text-slate-100 flex items-center gap-1.5">
                                <ImageIcon class="w-4 h-4 text-[#499a13]" />
                                Foto Bukti Kerusakan
                            </span>
                            <span class="text-[11px] text-slate-400 font-medium">
                                {{ detailItem.fotoUrls?.length || 0 }} Foto Terlampir
                            </span>
                        </div>

                        <div v-if="detailItem.fotoUrls && detailItem.fotoUrls.length > 0" class="grid grid-cols-2 sm:grid-cols-3 gap-2.5">
                            <button 
                                v-for="(url, idx) in detailItem.fotoUrls" 
                                :key="idx" 
                                type="button"
                                @click="openLightbox(detailItem.fotoUrls, idx, 'Foto Kerusakan: ' + (detailItem.namaAset || 'Laporan'))"
                                class="group relative block aspect-video rounded-xl overflow-hidden border border-slate-200 dark:border-[#1f293d] bg-slate-100 dark:bg-slate-800 hover:opacity-95 transition text-left cursor-pointer p-0"
                                title="Klik untuk memperbesar foto di layar"
                            >
                                <img :src="url" alt="Foto Kerusakan" class="w-full h-full object-cover group-hover:scale-105 transition duration-300" />
                                <div class="absolute inset-0 bg-black/40 opacity-0 group-hover:opacity-100 transition flex items-center justify-center text-white text-[11px] font-semibold gap-1.5">
                                    <Eye class="w-4 h-4 text-emerald-400" /> Lihat Penuh
                                </div>
                            </button>
                        </div>
                        <div v-else class="p-3 text-center rounded-xl border border-dashed border-slate-200 dark:border-slate-800 bg-slate-50/50 dark:bg-[#162032]/20 text-xs text-slate-400">
                            Pelapor tidak menyertakan foto kerusakan pada laporan ini.
                        </div>

                        <!-- Referensi Foto Aset Master Inventaris -->
                        <div v-if="detailItem.fotoAset" class="mt-2.5 pt-2 border-t border-slate-100 dark:border-[#1f293d] flex items-center justify-between text-xs">
                            <span class="text-slate-500 dark:text-slate-400">Foto Referensi Aset Inventaris:</span>
                            <button 
                                type="button" 
                                @click="openLightbox(detailItem.fotoAset, 0, 'Foto Master Aset: ' + (detailItem.namaAset || ''))"
                                class="font-bold text-[#499a13] hover:underline flex items-center gap-1.5 cursor-pointer bg-transparent border-0 p-0"
                            >
                                <Eye class="w-3.5 h-3.5" /> Lihat Foto Aset
                            </button>
                        </div>
                    </div>

                    <!-- Tindak Lanjut Info (jika sudah ditangani) -->
                    <div v-if="detailItem.catatanPenanganan || detailItem.ditanganiOleh"
                        class="bg-emerald-50/70 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-800/40 rounded-xl p-3">
                        <div class="flex items-center gap-1.5 text-xs font-bold text-emerald-800 dark:text-emerald-300 mb-1">
                            <CheckCircle2 class="w-4 h-4 text-[#499a13]" />
                            Tindak Lanjut oleh: {{ detailItem.ditanganiOleh || 'Petugas Sarpras' }}
                        </div>
                        <p v-if="detailItem.tanggalSelesai" class="text-[11px] text-slate-500 dark:text-slate-400 m-0 mb-1.5">
                            Selesai pada: {{ detailItem.tanggalSelesai }}
                        </p>
                        <p v-if="detailItem.catatanPenanganan" class="text-xs text-slate-700 dark:text-slate-300 m-0 leading-relaxed">
                            {{ detailItem.catatanPenanganan }}
                        </p>
                    </div>

                </div>

                <!-- Modal Footer -->
                <div class="p-3.5 px-5 border-t border-slate-100 dark:border-[#1f293d] bg-slate-50 dark:bg-[#162032] flex items-center justify-end gap-2.5">
                    <button @click="closeDetail"
                        class="px-4 py-2 rounded-lg border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#111827] hover:bg-slate-50 dark:hover:bg-[#1f293d] text-slate-700 dark:text-slate-200 font-semibold text-[13px] transition-colors cursor-pointer">
                        Tutup
                    </button>
                    <button v-if="isHandler" @click="openTindakLanjut(detailItem)"
                        class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-[#499a13] hover:bg-[#3d8210] text-white text-[13px] font-bold border-none cursor-pointer shadow-md shadow-emerald-900/10 transition-colors">
                        <Wrench class="w-4 h-4" />
                        Tindak Lanjuti Sekarang
                    </button>
                </div>

            </div>
        </div>

        <!-- =================== MODAL TINDAK LANJUT =================== -->
        <div v-if="showTindakModal && activeItem" 
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs transition-opacity animate-in fade-in"
            @click.self="closeTindakModal">
            <div class="bg-white dark:bg-[#111827] rounded-2xl border border-slate-200 dark:border-[#1f293d] shadow-xl max-w-lg w-full overflow-hidden transition-colors">
                
                <!-- Modal Header -->
                <div class="p-4 px-5 border-b border-slate-100 dark:border-[#1f293d] flex items-center justify-between">
                    <div class="flex items-center gap-2.5">
                        <div class="w-9 h-9 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 flex items-center justify-center">
                            <Wrench class="w-5 h-5 text-[#499a13]" />
                        </div>
                        <div>
                            <h3 class="text-base font-extrabold text-slate-900 dark:text-slate-100 m-0">Tindak Lanjut Penanganan</h3>
                            <p class="text-xs text-slate-500 dark:text-slate-400 m-0">{{ activeItem.kode }} — {{ activeItem.namaAset }}</p>
                        </div>
                    </div>
                    <button @click="closeTindakModal" 
                        class="p-1 rounded-lg hover:bg-slate-100 dark:hover:bg-[#162032] text-slate-400 hover:text-slate-600 dark:hover:text-slate-300 transition-colors cursor-pointer">
                        <X class="w-5 h-5" />
                    </button>
                </div>

                <!-- Form -->
                <form @submit.prevent="submitTindakLanjut">
                    <div class="p-5 max-h-[75vh] overflow-y-auto flex flex-col gap-4">
                        
                        <!-- Info Card Ringkas -->
                        <div class="bg-slate-50 dark:bg-[#162032] border border-slate-200 dark:border-[#1f293d] rounded-xl p-3 text-xs">
                            <div class="flex justify-between mb-1">
                                <span class="text-slate-500 dark:text-slate-400">Pelapor:</span>
                                <strong class="text-slate-900 dark:text-slate-100">{{ activeItem.pelapor }} ({{ activeItem.jabatan }})</strong>
                            </div>
                            <div class="flex justify-between mb-1.5">
                                <span class="text-slate-500 dark:text-slate-400">Lokasi Aset:</span>
                                <span class="text-slate-700 dark:text-slate-300">{{ activeItem.lokasiAset }}</span>
                            </div>
                            <div class="border-t border-dashed border-slate-200 dark:border-slate-700 pt-1.5 text-slate-600 dark:text-slate-300 leading-relaxed">
                                <span class="text-slate-400 text-[11px] block">Keterangan Kerusakan:</span>
                                {{ activeItem.deskripsi }}
                            </div>
                        </div>

                        <!-- Tingkat Kerusakan (Ditentukan oleh Operator / Waka) -->
                        <div>
                            <label class="text-[13px] font-bold text-slate-900 dark:text-slate-100 block mb-1">
                                Tingkat Kerusakan <span class="text-rose-500">*</span>
                            </label>
                            <p class="text-[11px] text-slate-500 dark:text-slate-400 m-0 mb-2">
                                Tentukan klasifikasi kerusakan berdasarkan pemeriksaan fisik aset.
                            </p>
                            <div class="grid grid-cols-3 gap-2">
                                <label 
                                    :class="tindakForm.tingkat_kerusakan === 'ringan' ? 'border-[#499a13] bg-emerald-50 dark:bg-emerald-950/40 text-emerald-800 dark:text-emerald-300' : 'border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-[#1e293b]'"
                                    class="border rounded-xl p-3 flex flex-col items-center justify-center cursor-pointer text-center transition-all">
                                    <input type="radio" v-model="tindakForm.tingkat_kerusakan" value="ringan" class="hidden" />
                                    <span class="w-2 h-2 rounded-full mb-1" :class="tindakForm.tingkat_kerusakan === 'ringan' ? 'bg-[#499a13]' : 'bg-slate-300 dark:bg-slate-600'"></span>
                                    <span class="text-[12px] font-bold">Ringan</span>
                                </label>
                                <label 
                                    :class="tindakForm.tingkat_kerusakan === 'sedang' ? 'border-amber-500 bg-amber-50 dark:bg-amber-950/40 text-amber-900 dark:text-amber-300' : 'border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-[#1e293b]'"
                                    class="border rounded-xl p-3 flex flex-col items-center justify-center cursor-pointer text-center transition-all">
                                    <input type="radio" v-model="tindakForm.tingkat_kerusakan" value="sedang" class="hidden" />
                                    <span class="w-2 h-2 rounded-full mb-1" :class="tindakForm.tingkat_kerusakan === 'sedang' ? 'bg-amber-500' : 'bg-slate-300 dark:bg-slate-600'"></span>
                                    <span class="text-[12px] font-bold">Sedang</span>
                                </label>
                                <label 
                                    :class="tindakForm.tingkat_kerusakan === 'berat' ? 'border-rose-500 bg-rose-50 dark:bg-rose-950/40 text-rose-900 dark:text-rose-300' : 'border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-[#1e293b]'"
                                    class="border rounded-xl p-3 flex flex-col items-center justify-center cursor-pointer text-center transition-all">
                                    <input type="radio" v-model="tindakForm.tingkat_kerusakan" value="berat" class="hidden" />
                                    <span class="w-2 h-2 rounded-full mb-1" :class="tindakForm.tingkat_kerusakan === 'berat' ? 'bg-rose-500' : 'bg-slate-300 dark:bg-slate-600'"></span>
                                    <span class="text-[12px] font-bold">Berat</span>
                                </label>
                            </div>
                        </div>

                        <!-- Status Penanganan -->
                        <div>
                            <label class="text-[13px] font-bold text-slate-900 dark:text-slate-100 block mb-1">
                                Status Penanganan <span class="text-rose-500">*</span>
                            </label>
                            <select v-model="tindakForm.status"
                                class="w-full py-2 px-3 rounded-lg border border-slate-200 dark:border-[#1f293d] text-[13px] text-slate-800 dark:text-slate-100 bg-white dark:bg-[#162032] outline-none focus:border-[#499a13] dark:focus:border-[#499a13] transition-colors">
                                <option value="diverifikasi">Diverifikasi (Laporan telah diverifikasi & disetujui)</option>
                                <option value="dalam_perbaikan">Dalam Penanganan / Perbaikan (Sedang ditangani teknisi)</option>
                                <option value="selesai">Selesai Ditangani (Perbaikan tuntas, aset siap digunakan)</option>
                                <option value="tidak_dapat_diperbaiki">Tidak Dapat Diperbaiki (Aset rusak permanen)</option>
                            </select>
                        </div>

                        <!-- Catatan Penanganan -->
                        <div>
                            <label class="text-[13px] font-bold text-slate-900 dark:text-slate-100 block mb-1">
                                Catatan Penanganan
                            </label>
                            <textarea v-model="tindakForm.catatan_penanganan" rows="3"
                                placeholder="Tuliskan tindakan teknis yang diambil, suku cadang yang diganti, atau instruksi tindak lanjut..."
                                class="w-full py-2 px-3 rounded-lg border border-slate-200 dark:border-[#1f293d] text-[13px] text-slate-800 dark:text-slate-100 bg-white dark:bg-[#162032] outline-none focus:border-[#499a13] dark:focus:border-[#499a13] transition-colors"></textarea>
                        </div>

                        <!-- Info Notifikasi Otomatis -->
                        <div class="bg-emerald-50 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-800/40 rounded-xl p-3 flex items-start gap-2">
                            <CheckCircle2 class="w-4 h-4 text-[#499a13] shrink-0 mt-0.5" />
                            <p class="text-[11px] text-emerald-800 dark:text-emerald-300 m-0 leading-relaxed">
                                Pelapor (<strong>{{ activeItem.pelapor }}</strong>) akan otomatis menerima notifikasi pembaruan status dan tingkat kerusakan pada akun mereka.
                            </p>
                        </div>

                    </div>

                    <!-- Modal Footer -->
                    <div class="p-3.5 px-5 border-t border-slate-100 dark:border-[#1f293d] bg-slate-50 dark:bg-[#162032] flex items-center justify-end gap-2.5">
                        <button type="button" @click="closeTindakModal"
                            class="px-4 py-2 rounded-lg border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#111827] hover:bg-slate-50 dark:hover:bg-[#1f293d] text-slate-700 dark:text-slate-200 font-semibold text-[13px] transition-colors cursor-pointer">
                            Batal
                        </button>
                        <button type="submit" :disabled="tindakForm.processing"
                            class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-[#499a13] hover:bg-[#3d8210] text-white text-[13px] font-bold border-none cursor-pointer shadow-md shadow-emerald-900/10 transition-colors">
                            <CheckCircle2 class="w-4 h-4" />
                            {{ tindakForm.processing ? 'Menyimpan...' : 'Simpan Tindak Lanjut' }}
                        </button>
                    </div>
                </form>

            </div>
        </div>

        <!-- Lightbox Pratinjau Foto Layar Penuh -->
        <ImageLightboxModal 
            :show="lightboxState.show" 
            :images="lightboxState.images" 
            :initial-index="lightboxState.initialIndex" 
            :title="lightboxState.title" 
            @close="lightboxState.show = false" 
        />

    </AuthenticatedLayout>
</template>

