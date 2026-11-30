<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import FilterDropdown from '@/Components/FilterDropdown.vue';
import ImageLightboxModal from '@/Components/ImageLightboxModal.vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { ref, computed, watch } from 'vue';
import { 
    Search, Plus, Eye, Wrench, Clock, CheckCircle2, 
    AlertTriangle, X, MapPin, FileText, 
    Image as ImageIcon
} from 'lucide-vue-next';

const props = defineProps({
    laporanProp: { type: Array, default: () => [] }
});

const page = usePage();
const userRole = computed(() => page.props.auth?.user?.role);

const createLaporUrl = computed(() => {
    if (userRole.value === 'kaprog') return '/program-keahlian/lapor-kerusakan';
    if (userRole.value === 'guru') return '/guru/lapor-kerusakan';
    return '/lapor-kerusakan';
});

// Search & Filter State
const search = ref('');
const currentPage = ref(1);
const perPage = ref(10);

const filterState = ref({
    status: '',
    tingkat: '',
    tipe: '',
});

const filterOptions = computed(() => [
    {
        key: 'status',
        label: 'Status Penanganan',
        items: ['Menunggu Verifikasi', 'Terverifikasi Tim', 'Sedang Diperbaiki', 'Selesai Diperbaiki', 'Tidak Dapat Diperbaiki']
    },
    {
        key: 'tingkat',
        label: 'Tingkat Kerusakan',
        items: ['Ringan', 'Sedang', 'Berat']
    },
    {
        key: 'tipe',
        label: 'Tipe Unit',
        items: ['Aset', 'Ruangan']
    }
]);

const statusFilterMap = {
    'Menunggu Verifikasi': 'dilaporkan',
    'Terverifikasi Tim': 'diverifikasi',
    'Sedang Diperbaiki': 'dalam_perbaikan',
    'Selesai Diperbaiki': 'selesai',
    'Tidak Dapat Diperbaiki': 'tidak_dapat_diperbaiki',
};

const showDetailModal = ref(false);
const selectedItem = ref(null);

// Reset page on search or filter change
watch([search, filterState], () => {
    currentPage.value = 1;
}, { deep: true });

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

const statusConfig = {
    'dilaporkan':              { label: 'Menunggu Verifikasi', color: '#d97706' },
    'diverifikasi':            { label: 'Terverifikasi Tim', color: '#2563eb' },
    'dalam_perbaikan':         { label: 'Sedang Diperbaiki', color: '#2563eb' },
    'selesai':                 { label: 'Selesai Diperbaiki', color: '#16a34a' },
    'tidak_dapat_diperbaiki':  { label: 'Tidak Dapat Diperbaiki', color: '#dc2626' },
};

const counts = computed(() => {
    const list = props.laporanProp || [];
    return {
        total: list.length,
        menunggu: list.filter(i => i.status === 'dilaporkan').length,
        proses: list.filter(i => ['diverifikasi', 'dalam_perbaikan'].includes(i.status)).length,
        selesai: list.filter(i => i.status === 'selesai').length,
    };
});

// Standard MALEO KPI Stats
const stats = computed(() => [
    { 
        label: 'Total Dilaporkan', 
        value: counts.value.total, 
        sub: 'seluruh riwayat laporan', 
        color: '#499a13', 
        icon: AlertTriangle, 
        iconColor: 'text-emerald-500' 
    },
    { 
        label: 'Menunggu Verifikasi', 
        value: counts.value.menunggu, 
        sub: 'antrean tim sarpras', 
        color: '#d97706', 
        icon: Clock, 
        iconColor: 'text-amber-500' 
    },
    { 
        label: 'Dalam Tindak Lanjut', 
        value: counts.value.proses, 
        sub: 'tahap perbaikan unit', 
        color: '#2563eb', 
        icon: Wrench, 
        iconColor: 'text-blue-500' 
    },
    { 
        label: 'Selesai Diperbaiki', 
        value: counts.value.selesai, 
        sub: 'telah tuntas ditangani', 
        color: '#15803d', 
        icon: CheckCircle2, 
        iconColor: 'text-emerald-500' 
    },
]);

// Filter Search & Filter by Data
const filteredLaporan = computed(() => {
    let list = props.laporanProp || [];
    const q = search.value.toLowerCase().trim();

    if (q) {
        list = list.filter(item => 
            (item.kode && item.kode.toLowerCase().includes(q)) ||
            (item.namaAset && item.namaAset.toLowerCase().includes(q)) ||
            (item.kodeAset && item.kodeAset.toLowerCase().includes(q)) ||
            (item.deskripsi && item.deskripsi.toLowerCase().includes(q)) ||
            (item.lokasiAset && item.lokasiAset.toLowerCase().includes(q))
        );
    }

    if (filterState.value.status) {
        const targetStatus = statusFilterMap[filterState.value.status];
        if (targetStatus) {
            list = list.filter(item => item.status === targetStatus);
        }
    }

    if (filterState.value.tingkat) {
        const targetTingkat = filterState.value.tingkat.toLowerCase();
        list = list.filter(item => (item.tingkatKerusakan || '').toLowerCase() === targetTingkat);
    }

    if (filterState.value.tipe) {
        const targetTipe = filterState.value.tipe.toLowerCase();
        list = list.filter(item => (item.targetTipe || '').toLowerCase() === targetTipe);
    }

    return list;
});

const totalPages = computed(() => Math.ceil(filteredLaporan.value.length / perPage.value) || 1);
const paginatedLaporan = computed(() => {
    const start = (currentPage.value - 1) * perPage.value;
    return filteredLaporan.value.slice(start, start + perPage.value);
});

function openDetail(item) {
    selectedItem.value = item;
    showDetailModal.value = true;
}

function closeDetail() {
    showDetailModal.value = false;
    selectedItem.value = null;
}
</script>

<template>
    <Head title="Riwayat Laporan Kerusakan" />
    <AuthenticatedLayout page-title="Riwayat Laporan Kerusakan">

        <!-- Header (Standard MALEO Design) -->
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:24px;flex-wrap:wrap;gap:12px;">
            <div>
                <h2 style="font-size:20px;font-weight:800;color:#0f172a;margin-bottom:2px;" class="dark:text-slate-100">
                    Riwayat Laporan Kerusakan
                </h2>
                <p style="font-size:13px;color:#64748b;" class="dark:text-slate-400">
                    Pantau status dan tindak lanjut perbaikan dari laporan kerusakan aset atau ruangan yang telah Anda laporkan.
                </p>
            </div>

            <div>
                <Link :href="createLaporUrl" 
                    style="display:inline-flex;align-items:center;gap:6px;padding:9px 18px;border-radius:10px;background:#499a13;font-size:13px;font-weight:700;color:#fff;text-decoration:none;box-shadow:0 4px 12px rgba(73,154,19,0.25);">
                    <Plus class="w-4 h-4" stroke-width="2.5" />
                    Buat Laporan Baru
                </Link>
            </div>
        </div>

        <!-- Stats Strip (Standard MALEO Design) -->
        <div class="grid grid-cols-2 sm:grid-cols-2 md:grid-cols-4 gap-3 mb-5">
            <div v-for="stat in stats" :key="stat.label" 
                class="bg-white dark:bg-[#111827] border border-slate-100 dark:border-[#1f293d] rounded-xl p-3.5 sm:p-4 shadow-sm transition-colors">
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
            
            <!-- Toolbar: Pencarian & Filter by -->
            <div class="p-4 sm:px-5 border-b border-slate-100 dark:border-[#1f293d] flex items-center justify-between gap-3 flex-wrap bg-white dark:bg-[#111827] transition-colors">
                <div class="flex items-center gap-2.5 flex-wrap flex-1">
                    <div class="flex-1 min-w-[240px] max-w-[380px] relative">
                        <Search class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" />
                        <input 
                            v-model="search"
                            type="text" 
                            placeholder="Cari kode laporan, nama barang, atau lokasi..."
                            class="w-full py-2 pl-9 pr-8 rounded-lg border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] text-[13px] text-slate-800 dark:text-slate-100 placeholder-slate-400 dark:placeholder-slate-500 outline-none focus:border-[#499a13] dark:focus:border-[#499a13] transition-colors"
                        />
                        <button v-if="search" @click="search = ''" class="absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 cursor-pointer">
                            <X class="w-3.5 h-3.5" />
                        </button>
                    </div>

                    <!-- Reusable FilterDropdown -->
                    <FilterDropdown v-model="filterState" :options="filterOptions" />

                    <span class="text-xs text-slate-400 dark:text-slate-500 whitespace-nowrap" v-if="filteredLaporan.length > 0">
                        {{ filteredLaporan.length }} laporan
                    </span>
                </div>
            </div>

            <!-- Table Content -->
            <div class="overflow-x-auto">
                <table class="w-full border-collapse text-[13px]">
                    <thead>
                        <tr class="bg-slate-50 dark:bg-[#162032] border-b border-slate-200 dark:border-[#1f293d] text-slate-500 dark:text-slate-400 text-[11px] text-left">
                            <th class="p-3 px-4 font-bold tracking-wider">KODE</th>
                            <th class="p-3 px-4 font-bold tracking-wider">ASET / RUANGAN</th>
                            <th class="p-3 px-4 font-bold tracking-wider">LOKASI</th>
                            <th class="p-3 px-4 font-bold tracking-wider">TANGGAL LAPORAN</th>
                            <th class="p-3 px-4 font-bold tracking-wider">TINGKAT</th>
                            <th class="p-3 px-4 font-bold tracking-wider">STATUS</th>
                            <th class="p-3 px-4 font-bold text-center tracking-wider">AKSI</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="item in paginatedLaporan" :key="item.id" 
                            class="border-b border-slate-100 dark:border-[#1f293d] hover:bg-slate-50 dark:hover:bg-[#162032]/70 transition-colors">
                            
                            <!-- Kode -->
                            <td class="p-3 px-4">
                                <span class="font-mono text-xs font-bold text-[#499a13] bg-emerald-50 dark:bg-emerald-950/50 border border-emerald-100 dark:border-emerald-900/40 px-2 py-0.5 rounded-md inline-block">
                                    {{ item.kode }}
                                </span>
                            </td>

                            <!-- Aset / Ruangan -->
                            <td class="p-3 px-4">
                                <p class="font-bold text-slate-900 dark:text-slate-100 m-0 mb-0.5">{{ item.namaAset }}</p>
                                <div class="flex items-center gap-1.5 mt-0.5">
                                    <span class="font-mono text-[10px] text-slate-500 bg-slate-100 dark:bg-[#162032] px-1.5 py-0.5 rounded border border-slate-200 dark:border-[#1f293d]">
                                        {{ item.kodeAset }}
                                    </span>
                                    <span v-if="item.jumlahRusak > 1" class="text-[10px] font-bold text-amber-700 dark:text-amber-400 bg-amber-50 dark:bg-amber-950/40 px-1.5 py-0.5 rounded border border-amber-200 dark:border-amber-900/60">
                                        {{ item.jumlahRusak }} Unit Rusak
                                    </span>
                                </div>
                            </td>

                            <!-- Lokasi -->
                            <td class="p-3 px-4 text-slate-600 dark:text-slate-300">
                                <span class="flex items-center gap-1 text-xs">
                                    <MapPin class="w-3.5 h-3.5 text-slate-400 shrink-0" />
                                    {{ item.lokasiAset }}
                                </span>
                            </td>

                            <!-- Tanggal Laporan -->
                            <td class="p-3 px-4 text-slate-500 dark:text-slate-400 whitespace-nowrap text-xs">
                                {{ item.tanggal }}
                            </td>

                            <!-- Tingkat Kerusakan (Clean Text, No Border) -->
                            <td class="p-3 px-4">
                                <span class="font-semibold text-xs whitespace-nowrap"
                                    :class="item.tingkatKerusakan?.toLowerCase() === 'berat' 
                                        ? 'text-rose-600 dark:text-rose-400' 
                                        : (item.tingkatKerusakan?.toLowerCase() === 'ringan' 
                                            ? 'text-blue-600 dark:text-blue-400' 
                                            : 'text-amber-600 dark:text-amber-400')">
                                    {{ item.tingkatKerusakan }}
                                </span>
                            </td>

                            <!-- Status (Clean Text, No Border) -->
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

                            <!-- Aksi (Standard Square Button) -->
                            <td class="p-3 px-4 text-center">
                                <div class="flex items-center justify-center gap-1.5">
                                    <button 
                                        @click="openDetail(item)"
                                        title="Detail"
                                        class="w-8 h-8 rounded-lg bg-slate-100 dark:bg-[#162032] hover:bg-emerald-50 dark:hover:bg-emerald-950/40 text-[#499a13] border border-slate-200 dark:border-[#1f293d] inline-flex items-center justify-center transition-colors cursor-pointer">
                                        <Eye class="w-4 h-4" />
                                    </button>
                                </div>
                            </td>
                        </tr>

                        <!-- Empty State -->
                        <tr v-if="filteredLaporan.length === 0">
                            <td colspan="7" class="p-14 text-center text-slate-400 dark:text-slate-500">
                                <AlertTriangle class="w-10 h-10 text-slate-300 dark:text-slate-600 mx-auto mb-3" />
                                <p class="font-bold text-sm text-slate-700 dark:text-slate-300 mb-1">Tidak Ada Riwayat Laporan</p>
                                <p class="text-xs m-0">Anda belum pernah membuat laporan kerusakan aset atau data tidak ditemukan.</p>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Pagination Bar (Standard MALEO Design) -->
            <div class="p-3.5 sm:px-5 border-t border-slate-100 dark:border-[#1f293d] flex items-center justify-between flex-wrap gap-2.5 bg-white dark:bg-[#111827] transition-colors">
                <p class="text-xs text-slate-400 dark:text-slate-500 m-0">
                    Menampilkan <strong class="text-slate-700 dark:text-slate-200">{{ filteredLaporan.length > 0 ? (currentPage - 1) * perPage + 1 : 0 }} - {{ Math.min(currentPage * perPage, filteredLaporan.length) }}</strong> dari <strong class="text-slate-700 dark:text-slate-200">{{ filteredLaporan.length }}</strong> laporan
                </p>
                <div class="flex gap-1.5" v-if="totalPages > 1">
                    <button :disabled="currentPage === 1" @click="currentPage--"
                        class="px-3 py-1.5 rounded-lg border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] text-xs font-medium text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-[#1f293d] transition-colors cursor-pointer disabled:opacity-40 disabled:cursor-not-allowed">
                        ‹ Sebelumnya
                    </button>
                    <button v-for="p in totalPages" :key="p" @click="currentPage = p"
                        :class="p === currentPage 
                            ? 'px-3 py-1.5 rounded-lg border-none bg-[#499a13] text-xs font-semibold text-white cursor-pointer' 
                            : 'px-3 py-1.5 rounded-lg border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] text-xs font-medium text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-[#1f293d] transition-colors cursor-pointer'">
                        {{ p }}
                    </button>
                    <button :disabled="currentPage === totalPages" @click="currentPage++"
                        class="px-3 py-1.5 rounded-lg border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] text-xs font-medium text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-[#1f293d] transition-colors cursor-pointer disabled:opacity-40 disabled:cursor-not-allowed">
                        Berikutnya ›
                    </button>
                </div>
            </div>

        </div>

        <!-- =================== MODAL DETAIL LAPORAN =================== -->
        <div v-if="showDetailModal && selectedItem" 
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs transition-opacity animate-in fade-in"
            @click.self="closeDetail">
            <div class="bg-white dark:bg-[#111827] rounded-2xl border border-slate-200 dark:border-[#1f293d] shadow-xl max-w-lg w-full overflow-hidden transition-colors">
                
                <!-- Modal Header -->
                <div class="p-4 px-5 border-b border-slate-100 dark:border-[#1f293d] flex items-center justify-between">
                    <div class="flex items-center gap-2.5">
                        <div class="w-9 h-9 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 flex items-center justify-center">
                            <Wrench class="w-5 h-5 text-[#499a13]" />
                        </div>
                        <div>
                            <h3 class="text-base font-extrabold text-slate-900 dark:text-slate-100 m-0">Detail Laporan Kerusakan</h3>
                            <p class="text-xs font-mono text-slate-500 dark:text-slate-400 m-0">{{ selectedItem.kode }}</p>
                        </div>
                    </div>
                    <button @click="closeDetail" 
                        class="p-1 rounded-lg hover:bg-slate-100 dark:hover:bg-[#162032] text-slate-400 hover:text-slate-600 dark:hover:text-slate-300 transition-colors cursor-pointer">
                        <X class="w-5 h-5" />
                    </button>
                </div>

                <!-- Modal Body -->
                <div class="p-5 max-h-[75vh] overflow-y-auto space-y-4">
                    
                    <!-- Status Header -->
                    <div class="p-3.5 rounded-xl border border-slate-200 dark:border-[#1f293d] bg-slate-50 dark:bg-[#162032] flex items-center justify-between flex-wrap gap-2">
                        <div>
                            <span class="text-[11px] text-slate-400 dark:text-slate-500 block">Status Laporan</span>
                            <span class="text-xs font-bold"
                                :class="{
                                    'text-amber-600 dark:text-amber-400': selectedItem.status === 'dilaporkan',
                                    'text-blue-600 dark:text-blue-400': ['diverifikasi', 'dalam_perbaikan'].includes(selectedItem.status),
                                    'text-emerald-600 dark:text-emerald-400': selectedItem.status === 'selesai',
                                    'text-rose-600 dark:text-rose-400': selectedItem.status === 'tidak_dapat_diperbaiki'
                                }">
                                {{ statusConfig[selectedItem.status]?.label || selectedItem.status }}
                            </span>
                        </div>
                        <span class="text-xs font-semibold"
                            :class="selectedItem.tingkatKerusakan?.toLowerCase() === 'berat' 
                                ? 'text-rose-600 dark:text-rose-400' 
                                : (selectedItem.tingkatKerusakan?.toLowerCase() === 'ringan' 
                                    ? 'text-blue-600 dark:text-blue-400' 
                                    : 'text-amber-600 dark:text-amber-400')">
                            Tingkat: {{ selectedItem.tingkatKerusakan }}
                        </span>
                    </div>

                    <!-- Ringkasan Target Aset -->
                    <div class="grid grid-cols-2 gap-3 bg-slate-50 dark:bg-[#162032] border border-slate-200 dark:border-[#1f293d] rounded-xl p-3.5 text-xs">
                        <div>
                            <span class="text-[11px] text-slate-400 dark:text-slate-500 block">Nama Unit</span>
                            <strong class="text-slate-900 dark:text-slate-100">{{ selectedItem.namaAset }}</strong>
                        </div>
                        <div>
                            <span class="text-[11px] text-slate-400 dark:text-slate-500 block">Kode Unit</span>
                            <span class="font-mono text-emerald-700 dark:text-emerald-400 font-bold">{{ selectedItem.kodeAset }}</span>
                        </div>
                        <div>
                            <span class="text-[11px] text-slate-400 dark:text-slate-500 block">Lokasi Unit</span>
                            <span class="text-slate-700 dark:text-slate-300 font-medium">{{ selectedItem.lokasiAset }}</span>
                        </div>
                        <div>
                            <span class="text-[11px] text-slate-400 dark:text-slate-500 block">Tanggal Dilaporkan</span>
                            <span class="text-slate-700 dark:text-slate-300 font-medium">{{ selectedItem.tanggal }}</span>
                        </div>
                    </div>

                    <!-- Rincian Kerusakan -->
                    <div>
                        <span class="text-xs font-bold text-slate-900 dark:text-slate-100 block mb-1.5">Deskripsi Kerusakan</span>
                        <div class="bg-white dark:bg-[#162032] border border-slate-200 dark:border-[#1f293d] rounded-xl p-3 text-xs text-slate-700 dark:text-slate-300 leading-relaxed whitespace-pre-line">
                            {{ selectedItem.deskripsi }}
                        </div>
                    </div>

                    <!-- Tindak Lanjut Penanganan Sarpras -->
                    <div>
                        <span class="text-xs font-bold text-slate-900 dark:text-slate-100 block mb-1.5">Catatan Penanganan Tim Sarpras</span>
                        <div v-if="selectedItem.ditanganiOleh || selectedItem.catatanPenanganan" class="p-3 rounded-xl bg-slate-50 dark:bg-[#162032] border border-slate-200 dark:border-[#1f293d] text-xs space-y-1.5">
                            <p v-if="selectedItem.ditanganiOleh" class="m-0 text-slate-700 dark:text-slate-300">
                                Ditangani oleh: <strong>{{ selectedItem.ditanganiOleh }}</strong>
                            </p>
                            <p v-if="selectedItem.tanggalSelesai" class="m-0 text-[11px] text-emerald-700 dark:text-emerald-400 font-semibold">
                                Selesai pada: {{ selectedItem.tanggalSelesai }}
                            </p>
                            <div v-if="selectedItem.catatanPenanganan" class="p-2.5 rounded-lg bg-white dark:bg-[#111827] border border-slate-200 dark:border-[#1f293d] italic text-xs">
                                "{{ selectedItem.catatanPenanganan }}"
                            </div>
                        </div>
                        <div v-else class="text-xs text-slate-400 italic">
                            Laporan sedang dalam antrean pemeriksaan oleh petugas Sarpras.
                        </div>
                    </div>

                    <!-- Foto Kerusakan -->
                    <div>
                        <span class="text-xs font-bold text-slate-900 dark:text-slate-100 block mb-1.5 flex items-center gap-1.5">
                            <ImageIcon class="w-4 h-4 text-[#499a13]" />
                            Foto Kerusakan yang Diunggah
                        </span>
                        <div v-if="selectedItem.fotoUrls && selectedItem.fotoUrls.length > 0" class="grid grid-cols-2 sm:grid-cols-3 gap-2.5">
                            <button 
                                v-for="(url, idx) in selectedItem.fotoUrls" 
                                :key="idx" 
                                type="button"
                                @click="openLightbox(selectedItem.fotoUrls, idx, 'Foto Kerusakan: ' + (selectedItem.namaAset || 'Laporan'))"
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
                            Tidak ada foto yang dilampirkan pada laporan ini.
                        </div>

                        <!-- Referensi Foto Aset Master Inventaris -->
                        <div v-if="selectedItem.fotoAset" class="mt-2.5 pt-2 border-t border-slate-100 dark:border-[#1f293d] flex items-center justify-between text-xs">
                            <span class="text-slate-500 dark:text-slate-400">Foto Referensi Aset Inventaris:</span>
                            <button 
                                type="button"
                                @click="openLightbox(selectedItem.fotoAset, 0, 'Foto Master Aset: ' + (selectedItem.namaAset || ''))"
                                class="font-bold text-[#499a13] hover:underline flex items-center gap-1.5 cursor-pointer bg-transparent border-0 p-0"
                            >
                                <Eye class="w-3.5 h-3.5" /> Lihat Foto Aset
                            </button>
                        </div>
                    </div>

                </div>

                <!-- Modal Footer -->
                <div class="p-3.5 px-5 border-t border-slate-100 dark:border-[#1f293d] bg-slate-50 dark:bg-[#162032] flex items-center justify-end">
                    <button @click="closeDetail"
                        class="px-4 py-2 rounded-xl border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#111827] hover:bg-slate-50 dark:hover:bg-[#1f293d] text-slate-700 dark:text-slate-200 font-semibold text-xs transition cursor-pointer">
                        Tutup
                    </button>
                </div>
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
