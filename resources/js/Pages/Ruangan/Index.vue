<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { ref, computed, watch } from 'vue';
import QRCode from 'qrcode';
import FilterDropdown from '@/Components/FilterDropdown.vue';
import { 
    Search, Plus, Eye, Edit, Printer, Trash2, Box, FileText, FileSpreadsheet, MapPin, X, Download,
    Building2, CheckCircle, Clock, Wrench
} from 'lucide-vue-next';

const props = defineProps({ ruangansProp: { type: Array, default: () => [] } });

const search = ref('');
const filterState = ref({
    jenis: '',
    status: ''
});
const printModalRuangan = ref(null);

const ruangan = computed(() => props.ruangansProp);

const statusConfig = {
    'Tersedia':  { bg: '#f0fdf4', color: '#15803d', dot: '#22c55e' },
    'Digunakan': { bg: '#eff6ff', color: '#1d4ed8', dot: '#3b82f6' },
    'Perbaikan': { bg: '#fef6f0', color: '#a04603', dot: '#ef6905' },
};

const jenisOptions = computed(() => [...new Set(ruangan.value.map(r => r.jenis))]);
const statusOptions = ['Tersedia', 'Digunakan', 'Perbaikan'];

const filterOptions = computed(() => [
    { key: 'jenis', label: 'Jenis Ruangan', items: jenisOptions.value },
    { key: 'status', label: 'Status', items: statusOptions },
]);

const filtered = computed(() => ruangan.value.filter(r => {
    const q = search.value.toLowerCase();
    const matchSearch = r.nama.toLowerCase().includes(q) || r.kode.toLowerCase().includes(q) || r.lokasi.toLowerCase().includes(q);
    const matchJenis  = !filterState.value.jenis  || r.jenis   === filterState.value.jenis;
    const matchStatus = !filterState.value.status || r.status  === filterState.value.status;
    return matchSearch && matchJenis && matchStatus;
}));

watch(filterState, (newVal) => {
    router.get('/ruangan', newVal, { preserveState: true, replace: true, preserveScroll: true });
}, { deep: true });

const getQueryString = () => {
    const params = new URLSearchParams();
    if (search.value) params.append('search', search.value);
    Object.keys(filterState.value).forEach(key => {
        if (filterState.value[key]) params.append(key, filterState.value[key]);
    });
    return params.toString();
};

const handleExportPdf = () => {
    window.location.href = `/ruangan/export?type=pdf&${getQueryString()}`;
};

const handleExportExcel = () => {
    window.location.href = `/ruangan/export?type=excel&${getQueryString()}`;
};

const stats = computed(() => ({
    total:     ruangan.value.length,
    tersedia:  ruangan.value.filter(r => r.status === 'Tersedia').length,
    digunakan: ruangan.value.filter(r => r.status === 'Digunakan').length,
    perbaikan: ruangan.value.filter(r => r.status === 'Perbaikan').length,
}));

import ConfirmModal from '@/Components/ConfirmModal.vue';

const showConfirmModal = ref(false);
const itemToDelete = ref(null);

function hapus(id) {
    itemToDelete.value = id;
    showConfirmModal.value = true;
}

function processHapus() {
    if (itemToDelete.value) {
        router.delete(`/ruangan/${itemToDelete.value}`, { preserveScroll: true });
        itemToDelete.value = null;
        showConfirmModal.value = false;
    }
}

const qrCodeUrl = ref('');

async function openPrintModal(rgn) {
    printModalRuangan.value = rgn;
    qrCodeUrl.value = '';
    if (rgn && (rgn.kode || rgn.id)) {
        const valToEncode = rgn.kode || String(rgn.id);
        try {
            qrCodeUrl.value = await QRCode.toDataURL(valToEncode, {
                width: 400,
                margin: 2,
                errorCorrectionLevel: 'M',
                color: {
                    dark: '#000000',
                    light: '#FFFFFF'
                }
            });
        } catch (e) {
            console.error('Error generating QR code for ruangan:', e);
        }
    }
}

function closePrintModal() {
    printModalRuangan.value = null;
    qrCodeUrl.value = '';
}

function printQr() {
    window.print();
}

function downloadQr(rgn) {
    if (!qrCodeUrl.value) return;
    const link = document.createElement('a');
    link.href = qrCodeUrl.value;
    link.download = `${rgn.kode || 'ruangan'}-qr.png`;
    link.click();
}
</script>

<template>
    <Head title="Manajemen Ruangan" />
    <AuthenticatedLayout page-title="Ruangan">

        <!-- Header -->
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:24px;flex-wrap:wrap;gap:12px;">
            <div>
                <h2 style="font-size:20px;font-weight:800;color:#0f172a;margin-bottom:2px;">Manajemen Ruangan</h2>
                <p style="font-size:13px;color:#64748b;">Kelola seluruh data ruangan beserta aset yang terdaftar.</p>
            </div>
            <Link v-if="['admin', 'sarpras', 'operator', 'waka'].includes($page.props.auth.user.role)" href="/ruangan/create"
                style="display:inline-flex;align-items:center;gap:6px;padding:9px 18px;border-radius:10px;background:#499a13;font-size:13px;font-weight:700;color:#fff;text-decoration:none;box-shadow:0 4px 12px rgba(73,154,19,0.25);">
                <Plus class="w-4 h-4" stroke-width="2.5" />
                Tambah Ruangan
            </Link>
        </div>

        <!-- Stats Strip -->
        <div class="grid grid-cols-2 sm:grid-cols-2 md:grid-cols-4 gap-3 mb-5">
            <div v-for="stat in [
                { label:'Total Ruangan',   value: stats.total,     sub: 'seluruh unit ruangan', color:'#499a13', icon: Building2, iconColor: 'text-emerald-500' },
                { label:'Tersedia',        value: stats.tersedia,  sub: 'siap untuk digunakan', color:'#15803d', icon: CheckCircle, iconColor: 'text-green-500' },
                { label:'Digunakan',        value: stats.digunakan, sub: 'sedang aktif terpakai', color:'#1d4ed8', icon: Clock, iconColor: 'text-blue-500' },
                { label:'Dalam Perbaikan', value: stats.perbaikan, sub: 'dalam pemeliharaan',   color:'#ea580c', icon: Wrench, iconColor: 'text-orange-500' },
            ]" :key="stat.label"
                class="bg-white dark:bg-[#111827] border border-slate-100 dark:border-[#1f293d] rounded-xl p-3.5 sm:p-4 shadow-sm transition-colors">
                <div class="flex items-center justify-between mb-2">
                    <p class="text-[11px] text-slate-400 dark:text-slate-500 font-semibold uppercase tracking-wider m-0">{{ stat.label }}</p>
                    <component :is="stat.icon" class="w-4 h-4" :class="stat.iconColor" />
                </div>
                <p class="text-xl font-extrabold mb-0.5" :style="`color:${stat.color};`">{{ stat.value }}</p>
                <p class="text-[11px] text-slate-400 dark:text-slate-500 m-0">{{ stat.sub }}</p>
            </div>
        </div>

        <!-- Table Card -->
        <div class="bg-white dark:bg-[#111827] rounded-2xl border border-slate-200 dark:border-[#1f293d] shadow-sm overflow-hidden transition-colors">

            <!-- Filters & Actions -->
            <div class="p-4 sm:px-5 border-b border-slate-100 dark:border-[#1f293d] flex items-center justify-between gap-3 flex-wrap bg-white dark:bg-[#111827] transition-colors">
                
                <!-- Left side: Search & Filter -->
                <div class="flex items-center gap-2.5 flex-wrap flex-1">
                    <!-- Search -->
                    <div class="flex-1 min-w-[240px] max-w-[380px] relative">
                        <Search class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" />
                        <input v-model="search" type="text" placeholder="Cari nama, kode, atau lokasi..."
                            class="w-full py-2 pl-9 pr-3 rounded-lg border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] text-[13px] text-slate-800 dark:text-slate-100 placeholder-slate-400 dark:placeholder-slate-500 outline-none focus:border-[#499a13] dark:focus:border-[#499a13] transition-colors" />
                    </div>
                    
                    <!-- Reusable FilterDropdown -->
                    <FilterDropdown v-model="filterState" :options="filterOptions" />
                    
                    <span class="text-xs text-slate-400 dark:text-slate-500 whitespace-nowrap" v-if="filtered.length > 0">{{ filtered.length }} ruangan</span>
                </div>

                <!-- Right side: Exports -->
                <div class="flex items-center gap-2">
                    <button @click="handleExportPdf"
                        class="flex items-center gap-2 px-3 py-2 rounded-lg border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] hover:bg-slate-50 dark:hover:bg-[#1e293b] text-slate-700 dark:text-slate-200 font-semibold text-[13px] transition-colors cursor-pointer">
                        <FileText class="w-4 h-4 text-rose-500" />
                        Export PDF
                    </button>
                    <button @click="handleExportExcel"
                        class="flex items-center gap-2 px-3 py-2 rounded-lg border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] hover:bg-slate-50 dark:hover:bg-[#1e293b] text-slate-700 dark:text-slate-200 font-semibold text-[13px] transition-colors cursor-pointer">
                        <FileSpreadsheet class="w-4 h-4 text-emerald-600" />
                        Export Excel
                    </button>
                </div>
            </div>

            <!-- Table -->
            <div class="overflow-x-auto">
                <table class="w-full border-collapse text-[13px]">
                    <thead>
                        <tr class="bg-slate-50 dark:bg-[#162032] border-b border-slate-200 dark:border-[#1f293d] text-slate-500 dark:text-slate-400 text-[11px] text-left">
                            <th class="p-3 px-4 font-bold tracking-wider">KODE</th>
                            <th class="p-3 px-4 font-bold tracking-wider">NAMA RUANGAN</th>
                            <th class="p-3 px-4 font-bold tracking-wider">JENIS</th>
                            <th class="p-3 px-4 font-bold tracking-wider">LOKASI</th>
                            <th class="p-3 px-4 font-bold tracking-wider">KAPASITAS</th>
                            <th class="p-3 px-4 font-bold tracking-wider">ASET</th>
                            <th class="p-3 px-4 font-bold tracking-wider">STATUS</th>
                            <th class="p-3 px-4 font-bold text-center tracking-wider">AKSI</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="r in filtered" :key="r.id"
                            class="border-b border-slate-100 dark:border-[#1f293d] hover:bg-slate-50 dark:hover:bg-[#162032]/70 transition-colors">

                            <!-- Kode -->
                            <td class="p-3 px-4">
                                <span class="font-mono text-xs font-bold text-[#499a13] bg-emerald-50 dark:bg-emerald-950/50 border border-emerald-100 dark:border-emerald-900/40 px-2 py-0.5 rounded-md inline-block">{{ r.kode }}</span>
                            </td>

                            <!-- Nama -->
                            <td class="p-3 px-4">
                                <p class="font-bold text-slate-900 dark:text-slate-100 m-0">{{ r.nama }}</p>
                            </td>

                            <!-- Jenis -->
                            <td class="p-3 px-4 text-slate-600 dark:text-slate-300">{{ r.jenis }}</td>

                            <!-- Lokasi -->
                            <td class="p-3 px-4 text-slate-600 dark:text-slate-300">{{ r.lokasi }}</td>

                            <!-- Kapasitas -->
                            <td class="p-3 px-4 text-slate-600 dark:text-slate-300">{{ r.kapasitas }} org</td>

                            <!-- Aset -->
                            <td class="p-3 px-4">
                                <span class="font-bold text-[#499a13] text-xs">{{ r.jumlahAset }}</span>
                                <span class="text-[11px] text-slate-400 dark:text-slate-500"> item</span>
                            </td>

                            <!-- Status -->
                            <td class="p-3 px-4">
                                <span class="text-xs font-semibold whitespace-nowrap" :style="`color:${statusConfig[r.status]?.color || '#15803d'};`">{{ r.status }}</span>
                            </td>

                            <!-- Aksi -->
                            <td class="p-3 px-4 text-center">
                                <div class="flex items-center justify-center gap-1.5">
                                    <Link :href="`/ruangan/${r.id}`" title="Detail"
                                        class="w-8 h-8 rounded-lg bg-slate-100 dark:bg-[#162032] hover:bg-emerald-50 dark:hover:bg-emerald-950/40 text-emerald-600 dark:text-emerald-400 border border-slate-200 dark:border-[#1f293d] inline-flex items-center justify-center transition-colors">
                                        <Eye class="w-4 h-4" />
                                    </Link>
                                    <template v-if="['admin', 'sarpras', 'operator', 'waka'].includes($page.props.auth.user.role)">
                                        <Link :href="`/ruangan/${r.id}/edit`" title="Edit"
                                            class="w-8 h-8 rounded-lg bg-slate-100 dark:bg-[#162032] hover:bg-yellow-50 dark:hover:bg-yellow-950/40 text-yellow-600 dark:text-yellow-400 border border-slate-200 dark:border-[#1f293d] inline-flex items-center justify-center transition-colors">
                                            <Edit class="w-4 h-4" />
                                        </Link>
                                    </template>
                                    <button @click="openPrintModal(r)" title="Cetak QR"
                                        class="w-8 h-8 rounded-lg bg-slate-100 dark:bg-[#162032] hover:bg-violet-50 dark:hover:bg-violet-950/40 text-violet-600 dark:text-violet-400 border border-slate-200 dark:border-[#1f293d] inline-flex items-center justify-center transition-colors cursor-pointer">
                                        <Printer class="w-4 h-4" />
                                    </button>
                                    <template v-if="['admin', 'sarpras', 'operator', 'waka'].includes($page.props.auth.user.role)">
                                        <button @click="hapus(r.id)" title="Hapus"
                                            class="w-8 h-8 rounded-lg bg-slate-100 dark:bg-[#162032] hover:bg-rose-50 dark:hover:bg-rose-950/40 text-rose-500 dark:text-rose-400 border border-slate-200 dark:border-[#1f293d] inline-flex items-center justify-center transition-colors cursor-pointer">
                                            <Trash2 class="w-4 h-4" />
                                        </button>
                                    </template>
                                </div>
                            </td>
                        </tr>

                        <!-- Empty state -->
                        <tr v-if="filtered.length === 0">
                            <td colspan="8" class="p-14 text-center text-slate-400 dark:text-slate-500">
                                <Box class="w-10 h-10 text-slate-300 dark:text-slate-600 mx-auto mb-3" />
                                <p class="font-semibold text-sm text-slate-600 dark:text-slate-300 mb-1">Ruangan tidak ditemukan</p>
                                <p class="text-xs">Coba ubah filter atau kata kunci pencarian</p>
                                <button @click="search='';filterState={jenis:'',status:''}"
                                    class="mt-4 px-4 py-2 rounded-lg border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] hover:bg-slate-50 dark:hover:bg-[#1f293d] text-[13px] font-semibold text-slate-600 dark:text-slate-300 transition-colors cursor-pointer">
                                    Reset Filter
                                </button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Pagination bar -->
            <div class="p-3.5 sm:px-5 border-t border-slate-100 dark:border-[#1f293d] flex items-center justify-between flex-wrap gap-2.5 bg-white dark:bg-[#111827] transition-colors">
                <p class="text-xs text-slate-400 dark:text-slate-500 m-0">Menampilkan <strong class="text-slate-700 dark:text-slate-200">{{ filtered.length }}</strong> dari <strong class="text-slate-700 dark:text-slate-200">{{ ruangan.length }}</strong> ruangan</p>
                <div class="flex gap-1.5">
                    <button class="px-3 py-1.5 rounded-lg border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] text-xs font-medium text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-[#1f293d] transition-colors cursor-pointer">‹ Sebelumnya</button>
                    <button class="px-3 py-1.5 rounded-lg border-none bg-[#499a13] text-xs font-semibold text-white cursor-pointer">1</button>
                    <button class="px-3 py-1.5 rounded-lg border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] text-xs font-medium text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-[#1f293d] transition-colors cursor-pointer">Berikutnya ›</button>
                </div>
            </div>
        </div>

        <!-- Modal: Cetak QR -->
        <div v-if="printModalRuangan"
            class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm z-50 flex items-center justify-center p-5 no-print"
            @click.self="closePrintModal">
            <div class="bg-white dark:bg-[#111827] border border-slate-200 dark:border-[#1f293d] rounded-2xl max-w-sm w-full shadow-2xl overflow-hidden transition-colors">

                <!-- Header -->
                <div class="flex items-center justify-between p-4 px-5 border-b border-slate-100 dark:border-[#1f293d]">
                    <p class="text-[15px] font-bold text-slate-900 dark:text-slate-100 m-0">Kode QR Ruangan</p>
                    <button @click="closePrintModal"
                        class="w-7 h-7 rounded-lg border-none bg-slate-100 dark:bg-[#162032] text-slate-500 dark:text-slate-400 hover:bg-slate-200 dark:hover:bg-[#1f293d] flex items-center justify-center transition-colors cursor-pointer">
                        <X class="w-4 h-4" />
                    </button>
                </div>

                <!-- Body -->
                <div class="p-6 px-5">
                    <div id="qr-print-area" class="text-center">
                        <div class="w-44 h-44 mx-auto mb-4 bg-white border border-slate-200 dark:border-[#1f293d] rounded-xl shadow-sm flex items-center justify-center p-3 box-border">
                            <img v-if="qrCodeUrl" :src="qrCodeUrl" :alt="`QR ${printModalRuangan.kode}`" class="w-full h-full object-contain" />
                            <div v-else class="text-xs text-slate-400">Membuat QR Code...</div>
                        </div>

                        <!-- Info ruangan -->
                        <p class="text-[15px] font-bold text-slate-900 dark:text-slate-100 mb-1">{{ printModalRuangan.nama }}</p>

                        <div class="inline-flex items-center gap-1.5 bg-slate-100 dark:bg-[#162032] border border-slate-200 dark:border-[#1f293d] px-2.5 py-1 rounded-md mb-2.5">
                            <span class="font-mono text-xs font-bold text-slate-700 dark:text-slate-200">{{ printModalRuangan.kode }}</span>
                        </div>

                        <div class="flex items-center justify-center gap-1.5">
                            <MapPin class="w-3.5 h-3.5 text-slate-400" />
                            <span class="text-xs text-slate-500 dark:text-slate-400">{{ printModalRuangan.lokasi }}</span>
                        </div>
                    </div>
                </div>

                <!-- Footer: aksi -->
                <div class="flex gap-2 p-4 px-5 border-t border-slate-100 dark:border-[#1f293d]">
                    <button @click="downloadQr(printModalRuangan)" :disabled="!qrCodeUrl"
                        class="flex-1 inline-flex items-center justify-center gap-1.5 py-2 px-3 rounded-xl border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] hover:bg-slate-50 dark:hover:bg-[#1e293b] text-[13px] font-semibold text-slate-700 dark:text-slate-200 transition-colors cursor-pointer disabled:opacity-50">
                        <Download class="w-4 h-4 text-slate-600 dark:text-slate-300" />
                        Unduh QR
                    </button>
                    <button @click="printQr" :disabled="!qrCodeUrl"
                        class="flex-1 inline-flex items-center justify-center gap-1.5 py-2 px-3 rounded-xl border-none bg-slate-800 dark:bg-[#1f293d] hover:bg-slate-900 dark:hover:bg-[#283652] text-[13px] font-semibold text-white transition-colors cursor-pointer disabled:opacity-50">
                        <Printer class="w-4 h-4 text-white" />
                        Cetak
                    </button>
                </div>
            </div>
        </div>

        <!-- Modal Konfirmasi Hapus -->
        <ConfirmModal 
            :show="showConfirmModal" 
            title="Hapus Ruangan" 
            message="Yakin ingin menghapus ruangan ini beserta data di dalamnya?" 
            @close="showConfirmModal = false; itemToDelete = null" 
            @confirm="processHapus" 
        />

    </AuthenticatedLayout>
</template>

<style>
@media print {
    body * { visibility: hidden; }
    #qr-print-area, #qr-print-area * { visibility: visible; }
    #qr-print-area {
        position: fixed;
        top: 50%;
        left: 50%;
        transform: translate(-50%, -50%);
    }
    .no-print { display: none !important; }
}
</style>
