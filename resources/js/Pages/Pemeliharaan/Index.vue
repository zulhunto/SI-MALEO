<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { ref, computed } from 'vue';
import FilterDropdown from '@/Components/FilterDropdown.vue';
import { FileText, FileSpreadsheet, Wrench, Calendar, CheckCircle2, Wallet } from 'lucide-vue-next';

const search        = ref('');
const filterState   = ref({
    kategori: '',
    jenis: '',
    status: ''
});
const filterTgl     = ref('');

const props = defineProps({ 
    pemeliharaanProp: { type: Array, default: () => [] },
    activeTab: { type: String, default: 'pemeliharaan' }
});
const pemeliharaan = ref(props.pemeliharaanProp);


const statusConfig = {
    'Terjadwal': { bg: '#eff6ff', color: '#1d4ed8', dot: '#3b82f6' },
    'Proses':    { bg: '#fef6f0', color: '#a04603', dot: '#ef6905' },
    'Selesai':   { bg: '#f3fbee', color: '#499a13', dot: '#499a13' },
};

const jenisConfig = {
    'Perbaikan':    { bg: '#fff1f2', color: '#be123c' },
    'Servis Rutin': { bg: '#f3fbee', color: '#499a13' },
    'Inspeksi':     { bg: '#eff6ff', color: '#1d4ed8' },
};

const kategoriList = [...new Set(pemeliharaan.value.map(p => p.kategori))];
const jenisList    = [...new Set(pemeliharaan.value.map(p => p.jenis))];

const filterOptions = [
    { key: 'kategori', label: 'Kategori', items: kategoriList },
    { key: 'jenis', label: 'Jenis Pemeliharaan', items: jenisList },
    { key: 'status', label: 'Status', items: ['Terjadwal', 'Proses', 'Selesai'] },
];

const thisMonth = new Date().toISOString().slice(0, 7);

const stats = computed(() => ({
    total:       pemeliharaan.value.length,
    terjadwal:   pemeliharaan.value.filter(p => p.status === 'Terjadwal').length,
    selesaiBulan: pemeliharaan.value.filter(p => p.status === 'Selesai' && p.tanggal.startsWith(thisMonth)).length,
    totalBiaya:  pemeliharaan.value.reduce((acc, p) => acc + p.biaya, 0),
}));

const filtered = computed(() => pemeliharaan.value.filter(p => {
    const q = search.value.toLowerCase();
    const matchSearch = p.namaAset.toLowerCase().includes(q) || p.kodeAset.toLowerCase().includes(q) || p.teknisi.toLowerCase().includes(q);
    const matchKat    = !filterState.value.kategori || p.kategori === filterState.value.kategori;
    const matchJenis  = !filterState.value.jenis    || p.jenis    === filterState.value.jenis;
    const matchStatus = !filterState.value.status   || p.status   === filterState.value.status;
    const matchTgl    = !filterTgl.value      || p.tanggal.startsWith(filterTgl.value);
    return matchSearch && matchKat && matchJenis && matchStatus && matchTgl;
}));

const getQueryString = () => {
    const params = new URLSearchParams();
    if (search.value) params.append('search', search.value);
    if (filterTgl.value) params.append('bulan', filterTgl.value);
    Object.keys(filterState.value).forEach(key => {
        if (filterState.value[key]) params.append(key, filterState.value[key]);
    });
    return params.toString();
};

const handleExportPdf = () => {
    window.location.href = `/pemeliharaan/export?type=pdf&${getQueryString()}`;
};

const handleExportExcel = () => {
    window.location.href = `/pemeliharaan/export?type=excel&${getQueryString()}`;
};

function formatRupiah(n) {
    if (n === 0) return '—';
    return 'Rp ' + n.toLocaleString('id-ID');
}

import ConfirmModal from '@/Components/ConfirmModal.vue';
import { router } from '@inertiajs/vue3';

const showConfirmModal = ref(false);
const itemToDelete = ref(null);

function hapus(id) {
    itemToDelete.value = id;
    showConfirmModal.value = true;
}

function processHapus() {
    if (itemToDelete.value) {
        const id = itemToDelete.value;
        router.delete(`/pemeliharaan/${id}`, {
            preserveScroll: true,
            onSuccess: () => {
                showConfirmModal.value = false;
                itemToDelete.value = null;
            },
            onError: () => {
                showConfirmModal.value = false;
                itemToDelete.value = null;
            }
        });
    }
}
</script>

<template>
    <Head title="Pemeliharaan Aset" />
    <AuthenticatedLayout page-title="Pemeliharaan">

        <!-- Header -->
        <div class="flex items-center justify-between mb-6 flex-wrap gap-3">
            <div>
                <h2 class="text-xl font-extrabold text-slate-900 dark:text-slate-100 mb-0.5">Pemeliharaan Aset</h2>
                <p class="text-[13px] text-slate-500 dark:text-slate-400">Kelola jadwal dan riwayat pemeliharaan aset.</p>
            </div>
            <Link href="/pemeliharaan/create"
                class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-[#499a13] hover:bg-[#3d8210] text-[13px] font-bold text-white no-underline shadow-md shadow-emerald-900/10 transition-colors">
                <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                Catat Pemeliharaan
            </Link>
        </div>

        <!-- Custom Tabs for Unified Module -->
        <div class="flex gap-8 border-b border-slate-200 dark:border-[#1f293d] mb-6">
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

        <!-- Stat Cards -->
        <div class="grid grid-cols-2 sm:grid-cols-2 md:grid-cols-4 gap-3 mb-5">
            <div v-for="stat in [
                { label:'Total Catatan',     value: stats.total,         display: String(stats.total),                       sub: 'seluruh kegiatan terdata',    color:'#499a13', icon: Wrench, iconColor: 'text-emerald-500' },
                { label:'Terjadwal',         value: stats.terjadwal,     display: String(stats.terjadwal),                   sub: 'agenda perawatan berjalan',   color:'#1d4ed8', icon: Calendar, iconColor: 'text-blue-500' },
                { label:'Selesai Bulan Ini', value: stats.selesaiBulan,  display: String(stats.selesaiBulan),                sub: 'tuntas dikerjakan bulan ini', color:'#15803d', icon: CheckCircle2, iconColor: 'text-green-500' },
                { label:'Total Biaya',       value: stats.totalBiaya,    display: 'Rp '+stats.totalBiaya.toLocaleString('id-ID'), sub: 'akumulasi biaya perawatan', color:'#0f172a', icon: Wallet, iconColor: 'text-slate-500' },
            ]" :key="stat.label"
                class="bg-white dark:bg-[#111827] rounded-xl p-3.5 sm:p-4 border border-slate-100 dark:border-[#1f293d] shadow-sm transition-colors">
                <div class="flex items-center justify-between mb-2">
                    <p class="text-[11px] text-slate-400 dark:text-slate-500 font-semibold uppercase tracking-wider m-0">{{ stat.label }}</p>
                    <component :is="stat.icon" class="w-4 h-4" :class="stat.iconColor" />
                </div>
                <p class="text-xl font-extrabold mb-0.5" :style="`color:${stat.color};`">{{ stat.display }}</p>
                <p class="text-[11px] text-slate-400 dark:text-slate-500 m-0">{{ stat.sub }}</p>
            </div>
        </div>

        <!-- Table Card -->
        <div class="bg-white dark:bg-[#111827] rounded-2xl border border-slate-200 dark:border-[#1f293d] shadow-sm overflow-hidden transition-colors">

            <!-- Filters & Actions -->
            <div class="p-4 sm:px-5 border-b border-slate-100 dark:border-[#1f293d] flex items-center justify-between gap-3 flex-wrap">
                
                <!-- Left side: Search & Filter -->
                <div class="flex items-center gap-2.5 flex-wrap flex-1">
                    <div class="flex-1 min-w-[200px] relative">
                        <svg class="absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" xmlns="http://www.w3.org/2000/svg" width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="#94a3b8" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                        <input v-model="search" type="text" placeholder="Cari nama aset, kode, atau teknisi..."
                            class="w-full py-2 pl-9 pr-3 rounded-lg border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] text-[13px] text-slate-800 dark:text-slate-100 placeholder-slate-400 dark:placeholder-slate-500 outline-none focus:border-[#499a13] dark:focus:border-[#499a13] transition-colors" />
                    </div>
                    <FilterDropdown v-model="filterState" :options="filterOptions" />
                    <input v-model="filterTgl" type="month"
                        class="py-2 px-3 rounded-lg border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] text-[13px] text-slate-800 dark:text-slate-100 outline-none cursor-pointer transition-colors" />
                    <span class="text-xs text-slate-400 dark:text-slate-500 whitespace-nowrap" v-if="filtered.length > 0">{{ filtered.length }} catatan</span>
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
                        <tr class="bg-slate-50 dark:bg-[#162032] border-b border-slate-200 dark:border-[#1f293d] text-slate-500 dark:text-slate-400">
                            <th class="p-3 px-4 text-left text-[11px] font-bold tracking-wider">KODE ASET</th>
                            <th class="p-3 px-4 text-left text-[11px] font-bold tracking-wider">NAMA ASET</th>
                            <th class="p-3 px-4 text-left text-[11px] font-bold tracking-wider">SUMBER</th>
                            <th class="p-3 px-4 text-left text-[11px] font-bold tracking-wider">JENIS & TANGGAL</th>
                            <th class="p-3 px-4 text-left text-[11px] font-bold tracking-wider">TEKNISI</th>
                            <th class="p-3 px-4 text-right text-[11px] font-bold tracking-wider">ANGGARAN</th>
                            <th class="p-3 px-4 text-left text-[11px] font-bold tracking-wider">HASIL / STATUS</th>
                            <th class="p-3 px-4 text-center text-[11px] font-bold tracking-wider">AKSI</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="item in filtered" :key="item.id"
                            class="border-b border-slate-100 dark:border-[#1f293d] hover:bg-slate-50 dark:hover:bg-[#162032]/70 transition-colors">

                            <!-- Kode Aset -->
                            <td class="p-3 px-4">
                                <span class="font-mono text-xs font-semibold text-slate-700 dark:text-slate-200 bg-slate-100 dark:bg-[#162032] border border-slate-200 dark:border-[#1f293d] px-2 py-0.5 rounded-md inline-block">
                                    {{ item.kodeAset }}
                                </span>
                            </td>

                            <!-- Nama Aset -->
                            <td class="p-3 px-4">
                                <p class="font-bold text-slate-900 dark:text-slate-100 m-0 mb-0.5">{{ item.namaAset }}</p>
                                <p class="text-[11px] text-slate-400 dark:text-slate-500 m-0">{{ item.kategori }}</p>
                            </td>

                            <!-- Sumber -->
                            <td class="p-3 px-4">
                                <span v-if="item.sumber === 'Dari Laporan'" class="text-[11px] font-semibold px-2.5 py-0.5 rounded-full bg-orange-50 dark:bg-orange-950/40 text-orange-700 dark:text-orange-400 border border-orange-200 dark:border-orange-800/50">Laporan</span>
                                <span v-else class="text-[11px] font-semibold px-2.5 py-0.5 rounded-full bg-slate-100 dark:bg-[#162032] text-slate-600 dark:text-slate-300 border border-slate-200 dark:border-[#1f293d]">Mandiri</span>
                            </td>

                            <!-- Jenis & Tanggal -->
                            <td class="p-3 px-4">
                                <span class="text-[11px] font-semibold px-2.5 py-0.5 rounded-full inline-block mb-1 border border-slate-200 dark:border-[#1f293d] bg-slate-100 dark:bg-[#162032] text-slate-700 dark:text-slate-300">
                                    {{ item.jenis }}
                                </span>
                                <p class="text-[11px] text-slate-500 dark:text-slate-400 whitespace-nowrap m-0">{{ item.tanggal }}</p>
                            </td>

                            <!-- Teknisi -->
                            <td class="p-3 px-4 text-slate-700 dark:text-slate-300 max-w-[180px]">
                                <p class="whitespace-nowrap overflow-hidden text-ellipsis m-0">{{ item.teknisi }}</p>
                            </td>

                            <!-- Anggaran -->
                            <td class="p-3 px-4 text-right">
                                <p class="font-bold text-slate-900 dark:text-slate-100 whitespace-nowrap mb-0.5">{{ formatRupiah(item.biaya) }}</p>
                                <span v-if="item.sumberDana && item.sumberDana !== '-'" class="text-[10px] font-bold px-1.5 py-0.5 rounded bg-slate-100 dark:bg-[#162032] border border-slate-200 dark:border-[#1f293d] text-slate-600 dark:text-slate-400">{{ item.sumberDana }}</span>
                            </td>

                            <!-- Hasil / Status -->
                            <td class="p-3 px-4">
                                <span class="text-xs font-semibold whitespace-nowrap"
                                    :class="{
                                        'text-blue-600 dark:text-blue-400': item.status === 'Terjadwal',
                                        'text-amber-600 dark:text-amber-400': item.status === 'Proses',
                                        'text-emerald-600 dark:text-emerald-400': item.status === 'Selesai'
                                    }">
                                    {{ item.status }}
                                </span>
                                <p class="text-[11px] text-slate-400 dark:text-slate-500 mt-0.5 max-w-[160px] whitespace-nowrap overflow-hidden text-ellipsis m-0">{{ item.hasil }}</p>
                            </td>

                            <!-- Aksi -->
                            <td class="p-3 px-4 text-center">
                                <div class="flex items-center justify-center gap-1.5">
                                    <Link :href="`/pemeliharaan/${item.id}`" title="Lihat Detail"
                                        class="w-8 h-8 rounded-lg bg-slate-100 dark:bg-[#162032] hover:bg-emerald-50 dark:hover:bg-emerald-950/40 text-emerald-600 dark:text-emerald-400 border border-slate-200 dark:border-[#1f293d] inline-flex items-center justify-center transition-colors">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                    </Link>
                                    <Link :href="`/pemeliharaan/${item.id}/edit`" title="Edit"
                                        class="w-8 h-8 rounded-lg bg-slate-100 dark:bg-[#162032] hover:bg-yellow-50 dark:hover:bg-yellow-950/40 text-yellow-600 dark:text-yellow-400 border border-slate-200 dark:border-[#1f293d] inline-flex items-center justify-center transition-colors">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                    </Link>
                                    <button @click="hapus(item.id)" title="Hapus"
                                        class="w-8 h-8 rounded-lg bg-slate-100 dark:bg-[#162032] hover:bg-rose-50 dark:hover:bg-rose-950/40 text-rose-500 dark:text-rose-400 border border-slate-200 dark:border-[#1f293d] inline-flex items-center justify-center transition-colors cursor-pointer">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                    </button>
                                </div>
                            </td>
                        </tr>

                        <!-- Empty state -->
                        <tr v-if="filtered.length === 0">
                            <td colspan="8" class="p-14 text-center text-slate-400 dark:text-slate-500">
                                <svg class="mx-auto mb-3" xmlns="http://www.w3.org/2000/svg" width="40" height="40" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M11.42 15.17L17.25 21A2.652 2.652 0 0021 17.25l-5.877-5.877M11.42 15.17l2.496-3.03c.317-.384.74-.626 1.208-.766M11.42 15.17l-4.655 5.653a2.548 2.548 0 11-3.586-3.586l5.654-4.654m5.965-3.404a2.25 2.25 0 00-3.586 2.586"/></svg>
                                <p class="font-semibold text-sm text-slate-600 dark:text-slate-300 mb-1">Tidak ada catatan pemeliharaan</p>
                                <p class="text-xs">Coba ubah filter atau kata kunci pencarian</p>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Pagination bar -->
            <div class="p-3.5 sm:px-5 border-t border-slate-100 dark:border-[#1f293d] flex items-center justify-between flex-wrap gap-2.5 bg-white dark:bg-[#111827] transition-colors">
                <p class="text-xs text-slate-400 dark:text-slate-500 m-0">Menampilkan <strong class="text-slate-700 dark:text-slate-200">{{ filtered.length }}</strong> dari <strong class="text-slate-700 dark:text-slate-200">{{ pemeliharaan.length }}</strong> catatan</p>
                <div class="flex gap-1.5">
                    <button class="px-3 py-1.5 rounded-lg border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] text-xs font-medium text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-[#1f293d] transition-colors cursor-pointer">‹ Sebelumnya</button>
                    <button class="px-3 py-1.5 rounded-lg border-none bg-[#499a13] text-xs font-semibold text-white cursor-pointer">1</button>
                    <button class="px-3 py-1.5 rounded-lg border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] text-xs font-medium text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-[#1f293d] transition-colors cursor-pointer">Berikutnya ›</button>
                </div>
            </div>
        </div>

        <!-- Modal Konfirmasi Hapus -->
        <ConfirmModal 
            :show="showConfirmModal" 
            title="Hapus Pemeliharaan" 
            message="Yakin ingin menghapus catatan pemeliharaan ini?" 
            @close="showConfirmModal = false; itemToDelete = null" 
            @confirm="processHapus" 
        />

    </AuthenticatedLayout>
</template>
