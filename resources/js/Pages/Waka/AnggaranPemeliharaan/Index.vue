<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, router } from '@inertiajs/vue3';
import { ref, computed } from 'vue';
import FilterDropdown from '@/Components/FilterDropdown.vue';
import { 
    Box, CreditCard, PieChart, Search, FileText, FileSpreadsheet, Calendar
} from 'lucide-vue-next';

const props = defineProps({
    data: {
        type: Array,
        default: () => []
    },
    tahun: [String, Number],
    grandTotalAnggaran: {
        type: Number,
        default: 0
    },
    grandTotalTerpakai: {
        type: Number,
        default: 0
    },
    grandTotalBelumTerpakai: {
        type: Number,
        default: 0
    },
});

const formatRupiah = (value) => {
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        minimumFractionDigits: 0
    }).format(value || 0);
};

// Search & Filter State
const search = ref('');
const filterTahun = ref(props.tahun || new Date().getFullYear());
const filterState = ref({
    jenis_kegiatan: '',
    status_anggaran: '',
});

const currentYear = new Date().getFullYear();
const availableYears = computed(() => {
    const ySet = new Set([
        Number(props.tahun || currentYear),
        currentYear - 2,
        currentYear - 1,
        currentYear,
        currentYear + 1,
        currentYear + 2
    ]);
    return Array.from(ySet).sort((a, b) => b - a);
});

const filterOptions = computed(() => {
    const jenisList = Array.from(new Set(props.data.map(d => d.jenis_kegiatan).filter(Boolean)));
    return [
        { key: 'jenis_kegiatan', label: 'Jenis Kegiatan', items: jenisList },
        { key: 'status_anggaran', label: 'Status Realisasi', items: ['Belum Ada Realisasi', 'Sebagian Terpakai', 'Realisasi Penuh'] }
    ];
});

const applyFilterTahun = () => {
    router.get(route('waka.anggaran-pemeliharaan.index'), { tahun: filterTahun.value }, { preserveState: true });
};

// Filtered Data Computation
const filteredData = computed(() => {
    let result = props.data || [];
    
    // Search
    if (search.value) {
        const q = search.value.toLowerCase().trim();
        result = result.filter(item => {
            const matchJenis = item.jenis_kegiatan?.toLowerCase().includes(q);
            const matchDetails = item.details?.some(d => d.detail_kegiatan?.toLowerCase().includes(q));
            return matchJenis || matchDetails;
        });
    }

    // Filter by jenis kegiatan
    if (filterState.value.jenis_kegiatan) {
        result = result.filter(item => item.jenis_kegiatan === filterState.value.jenis_kegiatan);
    }

    // Filter by status realisasi
    if (filterState.value.status_anggaran) {
        if (filterState.value.status_anggaran === 'Belum Ada Realisasi') {
            result = result.filter(item => (item.total_terpakai || 0) === 0);
        } else if (filterState.value.status_anggaran === 'Realisasi Penuh') {
            result = result.filter(item => (item.total_belum_terpakai || 0) <= 0 && (item.total_anggaran || 0) > 0);
        } else if (filterState.value.status_anggaran === 'Sebagian Terpakai') {
            result = result.filter(item => (item.total_terpakai || 0) > 0 && (item.total_belum_terpakai || 0) > 0);
        }
    }

    return result;
});

// Dynamic totals reflecting filters
const isFiltered = computed(() => !!search.value || !!filterState.value.jenis_kegiatan || !!filterState.value.status_anggaran);

const displayTotalAnggaran = computed(() => {
    if (isFiltered.value) {
        return filteredData.value.reduce((sum, item) => sum + (item.total_anggaran || 0), 0);
    }
    return props.grandTotalAnggaran || 0;
});

const displayTotalTerpakai = computed(() => {
    if (isFiltered.value) {
        return filteredData.value.reduce((sum, item) => sum + (item.total_terpakai || 0), 0);
    }
    return props.grandTotalTerpakai || 0;
});

const displayTotalBelumTerpakai = computed(() => {
    if (isFiltered.value) {
        return filteredData.value.reduce((sum, item) => sum + (item.total_belum_terpakai || 0), 0);
    }
    return props.grandTotalBelumTerpakai || 0;
});

// Export Handlers
const handleExportPdf = () => {
    window.open(route('waka.anggaran-pemeliharaan.exportPdf', { tahun: filterTahun.value }), '_blank');
};

const handleExportExcel = () => {
    window.location.href = route('waka.anggaran-pemeliharaan.exportExcel', { tahun: filterTahun.value });
};
</script>

<template>
    <Head title="Anggaran Pemeliharaan" />

    <AuthenticatedLayout page-title="Anggaran Pemeliharaan">
        <!-- Header -->
        <div class="flex items-center justify-between mb-6 flex-wrap gap-3 no-print">
            <div>
                <h2 class="text-xl font-extrabold text-slate-900 dark:text-slate-100 mb-0.5">Laporan Anggaran Pemeliharaan</h2>
                <p class="text-[13px] text-slate-500 dark:text-slate-400">Pantau laporan rinci anggaran pemeliharaan sarana & prasarana.</p>
            </div>
        </div>

        <!-- Stats Strip -->
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 mb-5 no-print">
            <div class="bg-white dark:bg-[#111827] rounded-xl p-3.5 sm:p-4 border border-slate-100 dark:border-[#1f293d] shadow-sm transition-colors">
                <div class="flex items-center justify-between mb-2">
                    <p class="text-[11px] text-slate-400 dark:text-slate-500 font-semibold uppercase tracking-wider m-0">Total Anggaran</p>
                    <Box class="w-4 h-4 text-emerald-500" />
                </div>
                <p class="text-xl font-extrabold text-slate-900 dark:text-slate-100 mb-0.5">{{ formatRupiah(displayTotalAnggaran) }}</p>
                <p class="text-[11px] text-slate-400 dark:text-slate-500 m-0">total alokasi dana {{ filterTahun }}</p>
            </div>
            <div class="bg-white dark:bg-[#111827] rounded-xl p-3.5 sm:p-4 border border-slate-100 dark:border-[#1f293d] shadow-sm transition-colors">
                <div class="flex items-center justify-between mb-2">
                    <p class="text-[11px] text-slate-400 dark:text-slate-500 font-semibold uppercase tracking-wider m-0">Anggaran Terpakai</p>
                    <CreditCard class="w-4 h-4 text-blue-500" />
                </div>
                <p class="text-xl font-extrabold text-blue-600 dark:text-blue-400 mb-0.5">{{ formatRupiah(displayTotalTerpakai) }}</p>
                <p class="text-[11px] text-slate-400 dark:text-slate-500 m-0">dana terealisasi</p>
            </div>
            <div class="bg-white dark:bg-[#111827] rounded-xl p-3.5 sm:p-4 border border-slate-100 dark:border-[#1f293d] shadow-sm transition-colors">
                <div class="flex items-center justify-between mb-2">
                    <p class="text-[11px] text-slate-400 dark:text-slate-500 font-semibold uppercase tracking-wider m-0">Belum Terpakai</p>
                    <PieChart class="w-4 h-4 text-orange-500" />
                </div>
                <p class="text-xl font-extrabold text-orange-600 dark:text-orange-400 mb-0.5">{{ formatRupiah(displayTotalBelumTerpakai) }}</p>
                <p class="text-[11px] text-slate-400 dark:text-slate-500 m-0">sisa alokasi dana</p>
            </div>
        </div>

        <!-- Table Card -->
        <div class="bg-white dark:bg-[#111827] rounded-2xl border border-slate-200 dark:border-[#1f293d] shadow-sm overflow-hidden no-print transition-colors">
            
            <!-- Filters & Actions Toolbar -->
            <div class="p-4 sm:px-5 border-b border-slate-100 dark:border-[#1f293d] flex items-center justify-between gap-3 flex-wrap bg-white dark:bg-[#111827] transition-colors">
                
                <!-- Left side: Search & Filter & Year Selector -->
                <div class="flex items-center gap-2.5 flex-wrap flex-1">
                    <!-- Search Input -->
                    <div class="flex-1 min-w-[220px] max-w-[340px] relative">
                        <Search class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" />
                        <input
                            v-model="search"
                            type="text"
                            placeholder="Cari kegiatan atau detail uraian..."
                            class="w-full py-2 pl-9 pr-3 rounded-lg border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] text-[13px] text-slate-800 dark:text-slate-100 placeholder-slate-400 dark:placeholder-slate-500 outline-none focus:border-[#499a13] dark:focus:border-[#499a13] transition-colors"
                        />
                    </div>
                    
                    <!-- Reusable FilterDropdown -->
                    <FilterDropdown v-model="filterState" :options="filterOptions" />

                    <!-- Year Selector -->
                    <div class="relative flex items-center">
                        <select
                            v-model="filterTahun"
                            @change="applyFilterTahun"
                            class="py-2 pl-3 pr-8 rounded-lg border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] text-[13px] font-semibold text-slate-700 dark:text-slate-200 outline-none cursor-pointer focus:border-[#499a13] transition-colors"
                        >
                            <option v-for="y in availableYears" :key="y" :value="y">Tahun {{ y }}</option>
                        </select>
                    </div>

                    <!-- Counter Info -->
                    <span class="text-xs text-slate-400 dark:text-slate-500 whitespace-nowrap" v-if="filteredData.length > 0">
                        {{ filteredData.length }} kegiatan ditemukan
                    </span>
                </div>

                <!-- Right side: Export Quick Links -->
                <div class="flex items-center gap-2">
                    <button
                        type="button"
                        @click="handleExportPdf"
                        class="flex items-center gap-2 px-3 py-2 rounded-lg border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] hover:bg-slate-50 dark:hover:bg-[#1e293b] text-slate-700 dark:text-slate-200 font-semibold text-[13px] transition-colors cursor-pointer"
                    >
                        <FileText class="w-4 h-4 text-rose-500" />
                        Export PDF
                    </button>
                    <button
                        type="button"
                        @click="handleExportExcel"
                        class="flex items-center gap-2 px-3 py-2 rounded-lg border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] hover:bg-slate-50 dark:hover:bg-[#1e293b] text-slate-700 dark:text-slate-200 font-semibold text-[13px] transition-colors cursor-pointer"
                    >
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
                            <th class="p-3 px-4 text-left text-[11px] font-bold tracking-wider uppercase">NO</th>
                            <th class="p-3 px-4 text-left text-[11px] font-bold tracking-wider uppercase">KEGIATAN</th>
                            <th class="p-3 px-4 text-left text-[11px] font-bold tracking-wider uppercase">DETAIL KEGIATAN</th>
                            <th class="p-3 px-4 text-right text-[11px] font-bold tracking-wider uppercase">ANGGARAN (RP)</th>
                            <th class="p-3 px-4 text-right text-[11px] font-bold tracking-wider uppercase">TERPAKAI (RP)</th>
                            <th class="p-3 px-4 text-right text-[11px] font-bold tracking-wider uppercase">BELUM TERPAKAI (RP)</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-[#1f293d]">
                        <!-- Empty State -->
                        <tr v-if="filteredData.length === 0">
                            <td colspan="6" class="p-12 text-center">
                                <div class="flex flex-col items-center justify-center text-slate-400 dark:text-slate-500">
                                    <Box class="w-12 h-12 text-slate-300 dark:text-slate-600 mb-3" stroke-width="1.5" />
                                    <p class="text-slate-700 dark:text-slate-200 font-bold text-sm mb-1">Data tidak ditemukan</p>
                                    <p class="text-xs text-slate-500 dark:text-slate-400 max-w-sm">
                                        {{ search || filterState.jenis_kegiatan ? 'Tidak ada data anggaran yang cocok dengan kriteria pencarian/filter.' : `Belum ada laporan anggaran pemeliharaan untuk tahun ${filterTahun}.` }}
                                    </p>
                                </div>
                            </td>
                        </tr>

                        <!-- Rows -->
                        <template v-for="(item, index) in filteredData" :key="item.id">
                            <template v-for="(detail, dIndex) in item.details" :key="detail.id || dIndex">
                                <tr class="hover:bg-slate-50/70 dark:hover:bg-[#162032]/60 transition-colors">
                                    <td v-if="dIndex === 0" :rowspan="item.details.length" class="p-3 px-4 border-r border-slate-100 dark:border-[#1f293d] align-top text-slate-500 dark:text-slate-400 text-xs">
                                        {{ index + 1 }}
                                    </td>
                                    <td v-if="dIndex === 0" :rowspan="item.details.length" class="p-3 px-4 border-r border-slate-100 dark:border-[#1f293d] align-top font-bold text-slate-900 dark:text-slate-100">
                                        {{ item.jenis_kegiatan }}
                                    </td>
                                    
                                    <td class="p-3 px-4 text-slate-700 dark:text-slate-200">
                                        {{ detail.detail_kegiatan }}
                                    </td>
                                    <td class="p-3 px-4 text-right text-slate-900 dark:text-slate-100 font-medium tabular-nums">
                                        {{ formatRupiah(detail.anggaran) }}
                                    </td>
                                    <td class="p-3 px-4 text-right text-slate-900 dark:text-slate-100 font-medium tabular-nums">
                                        {{ formatRupiah(detail.anggaran_terpakai) }}
                                    </td>
                                    <td class="p-3 px-4 text-right font-semibold tabular-nums" :class="(detail.anggaran - detail.anggaran_terpakai) < 0 ? 'text-rose-600 dark:text-rose-400' : 'text-slate-900 dark:text-slate-100'">
                                        {{ formatRupiah(detail.anggaran - detail.anggaran_terpakai) }}
                                    </td>
                                </tr>
                            </template>
                            <!-- Subtotal for item -->
                            <tr class="bg-slate-50/70 dark:bg-[#162032]/40 border-b border-slate-200 dark:border-[#1f293d] font-semibold text-xs">
                                <td colspan="3" class="p-2.5 px-4 text-right text-slate-500 dark:text-slate-400 tracking-wider uppercase font-bold text-[11px]">
                                    SUBTOTAL {{ item.jenis_kegiatan.toUpperCase() }}:
                                </td>
                                <td class="p-2.5 px-4 text-right font-bold text-slate-900 dark:text-slate-100 tabular-nums">
                                    {{ formatRupiah(item.total_anggaran) }}
                                </td>
                                <td class="p-2.5 px-4 text-right font-bold text-blue-600 dark:text-blue-400 tabular-nums">
                                    {{ formatRupiah(item.total_terpakai) }}
                                </td>
                                <td class="p-2.5 px-4 text-right font-bold text-orange-600 dark:text-orange-400 tabular-nums">
                                    {{ formatRupiah(item.total_belum_terpakai) }}
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>

            <!-- Table Footer -->
            <div class="p-4 px-5 border-t border-slate-100 dark:border-[#1f293d] flex items-center justify-between flex-wrap gap-3 bg-white dark:bg-[#111827] text-xs text-slate-500 dark:text-slate-400 transition-colors">
                <p class="m-0">
                    Menampilkan <span class="font-bold text-slate-800 dark:text-slate-200">{{ filteredData.length }}</span> dari {{ data.length }} kegiatan anggaran
                </p>
                <div class="flex items-center gap-1.5">
                    <span class="px-2.5 py-1 rounded-md bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-400 font-semibold border border-emerald-200 dark:border-emerald-800/50">
                        Tahun Anggaran {{ filterTahun }}
                    </span>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
