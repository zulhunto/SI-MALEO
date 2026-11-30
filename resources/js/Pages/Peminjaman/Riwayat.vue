<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import FilterDropdown from '@/Components/FilterDropdown.vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { ref, computed, watch } from 'vue';
import { 
    Search, Plus, Eye, X, Clock, CheckCircle2, 
    ArrowUpRight, FileText, MapPin, Calendar, 
    Building, Box
} from 'lucide-vue-next';

const props = defineProps({
    riwayatProp: { type: Array, default: () => [] }
});

const page = usePage();
const userRole = computed(() => page.props.auth?.user?.role);

const createPinjamUrl = computed(() => {
    if (userRole.value === 'guru') return '/guru/peminjaman';
    return '/pinjam-aset';
});

// Search & Filter State
const search = ref('');
const currentPage = ref(1);
const perPage = ref(10);

const filterState = ref({
    status: '',
    tipe: '',
});

const filterOptions = computed(() => [
    {
        key: 'status',
        label: 'Status Peminjaman',
        items: ['Menunggu', 'Booking', 'Disetujui', 'Dipinjam', 'Dikembalikan', 'Terlambat', 'Ditolak']
    },
    {
        key: 'tipe',
        label: 'Kategori Unit',
        items: ['Aset', 'Ruangan']
    }
]);

// Detail Modal State
const showDetailModal = ref(false);
const selectedItem = ref(null);

function openDetail(item) {
    selectedItem.value = item;
    showDetailModal.value = true;
}

function closeDetail() {
    showDetailModal.value = false;
    selectedItem.value = null;
}

// Reset page on search or filter change
watch([search, filterState], () => {
    currentPage.value = 1;
}, { deep: true });

// Status Config
const statusConfig = {
    'menunggu':     { label: 'Menunggu' },
    'booking':      { label: 'Booking' },
    'disetujui':    { label: 'Disetujui' },
    'dipinjam':     { label: 'Dipinjam' },
    'dikembalikan': { label: 'Dikembalikan' },
    'terlambat':    { label: 'Terlambat' },
    'ditolak':      { label: 'Ditolak' },
    'dibatalkan':   { label: 'Dibatalkan' },
};

function getStatusLabel(status, statusRaw) {
    const key = (statusRaw || status || '').toLowerCase();
    return statusConfig[key]?.label || status || '-';
}

// Stats Strip (Standard MALEO Design)
const stats = computed(() => {
    const list = props.riwayatProp || [];
    return [
        { 
            label: 'Total Pengajuan', 
            value: list.length, 
            sub: 'seluruh riwayat transaksi', 
            color: '#499a13', 
            icon: FileText, 
            iconColor: 'text-emerald-500' 
        },
        { 
            label: 'Menunggu Konfirmasi', 
            value: list.filter(i => ['menunggu', 'booking'].includes((i.status_raw || i.status || '').toLowerCase())).length, 
            sub: 'antrean persetujuan', 
            color: '#d97706', 
            icon: Clock, 
            iconColor: 'text-amber-500' 
        },
        { 
            label: 'Sedang Dipinjam', 
            value: list.filter(i => ['dipinjam', 'disetujui'].includes((i.status_raw || i.status || '').toLowerCase())).length, 
            sub: 'unit sedang digunakan', 
            color: '#2563eb', 
            icon: ArrowUpRight, 
            iconColor: 'text-blue-500' 
        },
        { 
            label: 'Telah Dikembalikan', 
            value: list.filter(i => (i.status_raw || i.status || '').toLowerCase() === 'dikembalikan').length, 
            sub: 'peminjaman selesai', 
            color: '#15803d', 
            icon: CheckCircle2, 
            iconColor: 'text-emerald-500' 
        },
    ];
});

// Filter Search & Filter by Data
const filteredData = computed(() => {
    let list = props.riwayatProp || [];
    const q = search.value.toLowerCase().trim();

    if (q) {
        list = list.filter(item => 
            (item.kode && item.kode.toLowerCase().includes(q)) ||
            (item.nama && item.nama.toLowerCase().includes(q)) ||
            (item.itemKode && item.itemKode.toLowerCase().includes(q)) ||
            (item.keterangan && item.keterangan.toLowerCase().includes(q)) ||
            (item.tipe && item.tipe.toLowerCase().includes(q)) ||
            (item.lokasi && item.lokasi.toLowerCase().includes(q))
        );
    }

    if (filterState.value.status) {
        const targetStatus = filterState.value.status.toLowerCase();
        list = list.filter(item => {
            const st = (item.status_raw || item.status || '').toLowerCase();
            return st === targetStatus;
        });
    }

    if (filterState.value.tipe) {
        const targetTipe = filterState.value.tipe.toLowerCase();
        list = list.filter(item => (item.tipe || '').toLowerCase() === targetTipe);
    }

    return list;
});

// Pagination Calculations
const totalPages = computed(() => Math.ceil(filteredData.value.length / perPage.value) || 1);
const paginatedData = computed(() => {
    const start = (currentPage.value - 1) * perPage.value;
    return filteredData.value.slice(start, start + perPage.value);
});
</script>

<template>
    <Head title="Riwayat Peminjaman" />
    <AuthenticatedLayout page-title="Riwayat Peminjaman">

        <!-- Header (Standard MALEO Design) -->
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:24px;flex-wrap:wrap;gap:12px;">
            <div>
                <h2 style="font-size:20px;font-weight:800;color:#0f172a;margin-bottom:2px;" class="dark:text-slate-100">
                    Riwayat Peminjaman
                </h2>
                <p style="font-size:13px;color:#64748b;" class="dark:text-slate-400">
                    Pantau status pengajuan peminjaman aset maupun pemakaian ruangan sekolah Anda.
                </p>
            </div>
            <Link :href="createPinjamUrl"
                style="display:inline-flex;align-items:center;gap:6px;padding:9px 18px;border-radius:10px;background:#499a13;font-size:13px;font-weight:700;color:#fff;text-decoration:none;box-shadow:0 4px 12px rgba(73,154,19,0.25);">
                <Plus class="w-4 h-4" stroke-width="2.5" />
                Pinjam Baru
            </Link>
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
                            placeholder="Cari kode transaksi, nama aset, atau keperluan..."
                            class="w-full py-2 pl-9 pr-8 rounded-lg border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] text-[13px] text-slate-800 dark:text-slate-100 placeholder-slate-400 dark:placeholder-slate-500 outline-none focus:border-[#499a13] dark:focus:border-[#499a13] transition-colors" 
                        />
                        <button v-if="search" @click="search = ''" class="absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 cursor-pointer">
                            <X class="w-3.5 h-3.5" />
                        </button>
                    </div>

                    <!-- Reusable FilterDropdown -->
                    <FilterDropdown v-model="filterState" :options="filterOptions" />

                    <span class="text-xs text-slate-400 dark:text-slate-500 whitespace-nowrap" v-if="filteredData.length > 0">
                        {{ filteredData.length }} data peminjaman
                    </span>
                </div>
            </div>

            <!-- Table -->
            <div class="overflow-x-auto">
                <table class="w-full border-collapse text-[13px]">
                    <thead>
                        <tr class="bg-slate-50 dark:bg-[#162032] border-b border-slate-200 dark:border-[#1f293d] text-slate-500 dark:text-slate-400 text-[11px] text-left">
                            <th class="p-3 px-4 font-bold tracking-wider">KODE</th>
                            <th class="p-3 px-4 font-bold tracking-wider">UNIT (ASET / RUANGAN)</th>
                            <th class="p-3 px-4 font-bold tracking-wider">KATEGORI</th>
                            <th class="p-3 px-4 font-bold tracking-wider">WAKTU PEMINJAMAN</th>
                            <th class="p-3 px-4 font-bold tracking-wider">STATUS</th>
                            <th class="p-3 px-4 font-bold text-center tracking-wider">AKSI</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="item in paginatedData" :key="item.id"
                            class="border-b border-slate-100 dark:border-[#1f293d] hover:bg-slate-50 dark:hover:bg-[#162032]/70 transition-colors">
                            
                            <!-- Kode -->
                            <td class="p-3 px-4">
                                <span class="font-mono text-xs font-bold text-[#499a13] bg-emerald-50 dark:bg-emerald-950/50 border border-emerald-100 dark:border-emerald-900/40 px-2 py-0.5 rounded-md inline-block">
                                    {{ item.kode }}
                                </span>
                            </td>

                            <!-- Nama Unit & Keperluan -->
                            <td class="p-3 px-4 align-top">
                                <div v-if="item.items_list && item.items_list.length > 1">
                                    <ol class="list-decimal pl-4 space-y-0.5 my-0 text-slate-900 dark:text-slate-100 font-bold">
                                        <li v-for="(sub, sIdx) in item.items_list" :key="sIdx">
                                            <span>{{ sub.nama }}</span>
                                            <span class="text-[10px] text-slate-400 font-mono font-normal ml-1">({{ sub.kode }})</span>
                                        </li>
                                    </ol>
                                </div>
                                <p v-else class="font-bold text-slate-900 dark:text-slate-100 m-0 mb-0.5">{{ item.nama }}</p>
                                <p class="text-[11px] text-slate-400 dark:text-slate-500 m-0 line-clamp-1 mt-0.5" :title="item.keterangan">
                                    {{ item.keterangan || '-' }}
                                </p>
                            </td>

                            <!-- Kategori -->
                            <td class="p-3 px-4 text-slate-600 dark:text-slate-300">
                                {{ item.tipe }}
                            </td>

                            <!-- Waktu Peminjaman -->
                            <td class="p-3 px-4 text-slate-600 dark:text-slate-300">
                                <div class="text-[13px] font-medium text-slate-800 dark:text-slate-200">
                                    {{ item.tanggal === item.tanggalKembali ? item.tanggal : (item.tanggal + ' s/d ' + item.tanggalKembali) }}
                                </div>
                                <div v-if="item.waktu" class="text-[11px] text-emerald-600 dark:text-emerald-400 font-semibold mt-0.5">
                                    {{ item.waktu }}
                                </div>
                                <div v-else-if="item.tanggal !== item.tanggalKembali" class="text-[11px] text-slate-400 dark:text-slate-500 mt-0.5">
                                    s/d {{ item.tanggalKembali }}
                                </div>
                            </td>

                            <!-- Status (Clean Text, No Border) -->
                            <td class="p-3 px-4">
                                <span class="text-xs font-semibold whitespace-nowrap"
                                    :class="{
                                        'text-amber-600 dark:text-amber-400': ['menunggu', 'booking'].includes((item.status_raw || item.status || '').toLowerCase()),
                                        'text-blue-600 dark:text-blue-400': ['disetujui', 'dipinjam'].includes((item.status_raw || item.status || '').toLowerCase()),
                                        'text-emerald-600 dark:text-emerald-400': (item.status_raw || item.status || '').toLowerCase() === 'dikembalikan',
                                        'text-rose-600 dark:text-rose-400': ['terlambat', 'ditolak'].includes((item.status_raw || item.status || '').toLowerCase()),
                                        'text-slate-500 dark:text-slate-400': (item.status_raw || item.status || '').toLowerCase() === 'dibatalkan'
                                    }">
                                    {{ getStatusLabel(item.status, item.status_raw) }}
                                </span>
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
                        <tr v-if="filteredData.length === 0">
                            <td colspan="6" class="p-14 text-center text-slate-400 dark:text-slate-500">
                                <FileText class="w-10 h-10 mx-auto mb-2.5 text-slate-300 dark:text-slate-600" />
                                <p class="font-bold text-sm text-slate-700 dark:text-slate-300 mb-1">Belum Ada Riwayat Peminjaman</p>
                                <p class="text-xs m-0">Anda belum pernah mengajukan peminjaman aset/ruangan atau data yang dicari tidak ditemukan.</p>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Pagination Bar (Standard MALEO Design) -->
            <div class="p-3.5 sm:px-5 border-t border-slate-100 dark:border-[#1f293d] flex items-center justify-between flex-wrap gap-2.5 bg-white dark:bg-[#111827] transition-colors">
                <p class="text-xs text-slate-400 dark:text-slate-500 m-0">
                    Menampilkan <strong class="text-slate-700 dark:text-slate-200">{{ filteredData.length > 0 ? (currentPage - 1) * perPage + 1 : 0 }} - {{ Math.min(currentPage * perPage, filteredData.length) }}</strong> dari <strong class="text-slate-700 dark:text-slate-200">{{ filteredData.length }}</strong> data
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

        <!-- =================== MODAL RINCIAN PEMINJAMAN =================== -->
        <div v-if="showDetailModal && selectedItem" 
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
                            <h3 class="text-base font-extrabold text-slate-900 dark:text-slate-100 m-0">Rincian Peminjaman</h3>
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
                            <span class="text-[11px] text-slate-400 dark:text-slate-500 block">Status Pengajuan</span>
                            <span class="text-xs font-bold"
                                :class="{
                                    'text-amber-600 dark:text-amber-400': ['menunggu', 'booking'].includes((selectedItem.status_raw || selectedItem.status || '').toLowerCase()),
                                    'text-blue-600 dark:text-blue-400': ['disetujui', 'dipinjam'].includes((selectedItem.status_raw || selectedItem.status || '').toLowerCase()),
                                    'text-emerald-600 dark:text-emerald-400': (selectedItem.status_raw || selectedItem.status || '').toLowerCase() === 'dikembalikan',
                                    'text-rose-600 dark:text-rose-400': ['terlambat', 'ditolak'].includes((selectedItem.status_raw || selectedItem.status || '').toLowerCase()),
                                    'text-slate-500 dark:text-slate-400': (selectedItem.status_raw || selectedItem.status || '').toLowerCase() === 'dibatalkan'
                                }">
                                {{ getStatusLabel(selectedItem.status, selectedItem.status_raw) }}
                            </span>
                        </div>
                        <span class="text-xs font-semibold text-slate-600 dark:text-slate-300">
                            Tipe: {{ selectedItem.tipe }}
                        </span>
                    </div>

                    <!-- Ringkasan Unit -->
                    <div class="bg-slate-50 dark:bg-[#162032] border border-slate-200 dark:border-[#1f293d] rounded-xl p-3.5 text-xs">
                        <div v-if="selectedItem.items_list && selectedItem.items_list.length > 1" class="mb-3">
                            <span class="text-[11px] text-slate-400 dark:text-slate-500 block mb-1">Daftar Unit Dipinjam ({{ selectedItem.items_list.length }} unit)</span>
                            <ol class="list-decimal pl-4 space-y-1 font-semibold text-slate-800 dark:text-slate-200">
                                <li v-for="(it, idx) in selectedItem.items_list" :key="idx">
                                    {{ it.nama }} <span class="font-mono text-emerald-700 dark:text-emerald-400 font-normal text-[11px]">({{ it.kode }})</span>
                                </li>
                            </ol>
                        </div>
                        <div v-else class="grid grid-cols-2 gap-3 mb-3">
                            <div>
                                <span class="text-[11px] text-slate-400 dark:text-slate-500 block">Unit Dipinjam</span>
                                <strong class="text-slate-900 dark:text-slate-100">{{ selectedItem.nama }}</strong>
                            </div>
                            <div>
                                <span class="text-[11px] text-slate-400 dark:text-slate-500 block">Kode Register</span>
                                <span class="font-mono text-emerald-700 dark:text-emerald-400 font-bold">{{ selectedItem.itemKode || '-' }}</span>
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-3 border-t border-slate-200 dark:border-[#1f293d] pt-2.5">
                            <div>
                                <span class="text-[11px] text-slate-400 dark:text-slate-500 block">Lokasi Unit</span>
                                <span class="text-slate-700 dark:text-slate-300 font-medium">{{ selectedItem.lokasi || '-' }}</span>
                            </div>
                            <div>
                                <span class="text-[11px] text-slate-400 dark:text-slate-500 block">Tanggal Pengajuan</span>
                                <span class="text-slate-700 dark:text-slate-300 font-medium">{{ selectedItem.created_at || selectedItem.tanggal }}</span>
                            </div>
                        </div>
                        <div class="col-span-2 border-t border-slate-200 dark:border-[#1f293d] pt-2 mt-2.5 flex items-center justify-between flex-wrap gap-2">
                            <div>
                                <span class="text-[11px] text-slate-400 dark:text-slate-500 block">Jadwal Pemakaian</span>
                                <span class="font-semibold text-slate-800 dark:text-slate-200">
                                    {{ selectedItem.tanggal === selectedItem.tanggalKembali ? selectedItem.tanggal : (selectedItem.tanggal + ' s/d ' + selectedItem.tanggalKembali) }}
                                    <span v-if="selectedItem.waktu" class="text-emerald-600 dark:text-emerald-400 font-bold block sm:inline sm:ml-1">({{ selectedItem.waktu }})</span>
                                </span>
                            </div>
                            <div v-if="selectedItem.tanggalKembaliAktual">
                                <span class="text-[11px] text-slate-400 dark:text-slate-500 block">Tanggal Dikembalikan</span>
                                <span class="font-bold text-emerald-600 dark:text-emerald-400">{{ selectedItem.tanggalKembaliAktual }}</span>
                            </div>
                        </div>
                    </div>

                    <!-- Keperluan Kegiatan -->
                    <div>
                        <span class="text-xs font-bold text-slate-900 dark:text-slate-100 block mb-1.5">Keperluan / Agenda</span>
                        <div class="bg-white dark:bg-[#162032] border border-slate-200 dark:border-[#1f293d] rounded-xl p-3 text-xs text-slate-700 dark:text-slate-300 leading-relaxed whitespace-pre-line">
                            {{ selectedItem.keterangan || 'Tidak ada keterangan keperluan khusus.' }}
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

    </AuthenticatedLayout>
</template>
