<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { ref, computed } from 'vue';
import FilterDropdown from '@/Components/FilterDropdown.vue';
import { 
    Search, FileText, FileSpreadsheet, CheckCircle2, 
    X, ChevronRight, Layers, CheckSquare, Wallet 
} from 'lucide-vue-next';

const props = defineProps({
    periodes: {
        type: Array,
        default: () => [],
    },
    submissions: {
        type: Array,
        default: () => [],
    },
    selectedTahun: {
        type: Number,
        default: null,
    },
    availableYears: {
        type: Array,
        default: () => [],
    },
    stats: {
        type: Object,
        default: () => ({}),
    },
});

const search = ref('');
const filterState = ref({
    tahun: props.selectedTahun ? `TA ${props.selectedTahun}` : '',
    unit: '',
});

// Year options for filter dropdown
const tahunOptions = computed(() => {
    const fromSubmissions = props.submissions.map(s => s.tahun_anggaran);
    const fromPeriodes = props.periodes.map(p => p.tahun_anggaran);
    const fromAvailable = props.availableYears || [];
    const years = [...new Set([...fromSubmissions, ...fromPeriodes, ...fromAvailable])].filter(Boolean);
    return years.sort((a, b) => b - a);
});

// Unit options for filter dropdown
const unitOptions = computed(() => {
    const units = [...new Set(props.submissions.map(s => s.pengaju_unit).filter(Boolean))];
    return units.sort();
});

const filterOptions = computed(() => {
    const opts = [];
    if (tahunOptions.value.length > 0) {
        opts.push({ 
            key: 'tahun', 
            label: 'Tahun Anggaran', 
            items: tahunOptions.value.map(yr => `TA ${yr}`) 
        });
    }
    if (unitOptions.value.length > 0) {
        opts.push({ 
            key: 'unit', 
            label: 'Unit Pengusul', 
            items: unitOptions.value 
        });
    }
    return opts;
});

const filteredSubmissions = computed(() => {
    return props.submissions.filter(s => {
        const q = search.value.toLowerCase().trim();
        const matchSearch = !q || 
            (s.pengaju_nama || '').toLowerCase().includes(q) || 
            (s.pengaju_unit || '').toLowerCase().includes(q) ||
            (s.pengaju_role || '').toLowerCase().includes(q) ||
            (s.periode_nama || '').toLowerCase().includes(q);
        
        let matchTahun = true;
        if (filterState.value.tahun) {
            const rawYear = filterState.value.tahun.replace('TA ', '').trim();
            matchTahun = String(s.tahun_anggaran) === rawYear;
        }

        let matchUnit = true;
        if (filterState.value.unit) {
            matchUnit = s.pengaju_unit === filterState.value.unit;
        }

        return matchSearch && matchTahun && matchUnit;
    });
});

const totalProgramsArchived = computed(() => {
    return filteredSubmissions.value.reduce((acc, curr) => acc + (curr.total_program || 0), 0);
});

const totalItemsArchived = computed(() => {
    return filteredSubmissions.value.reduce((acc, curr) => acc + (curr.total_disetujui || 0), 0);
});

const totalAnggaranArchived = computed(() => {
    return filteredSubmissions.value.reduce((acc, curr) => acc + (curr.total_anggaran || 0), 0);
});

function formatRupiah(val) {
    if (!val) return 'Rp 0';
    return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(val);
}
</script>

<template>
    <Head title="Histori RKA" />
    <AuthenticatedLayout page-title="Histori RKA">

        <!-- Page Header (Identical to RKA Index) -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
            <div>
                <h2 class="text-xl font-extrabold text-slate-900 tracking-tight">
                    Histori RKA
                </h2>
                <p class="text-xs text-slate-500 mt-1">
                    Arsip seluruh usulan RKA yang telah disetujui pada periode tahun anggaran yang telah diselesaikan
                </p>
            </div>
            <div>
                <Link href="/waka/rka"
                      class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-emerald-800 border border-emerald-200 text-xs font-bold transition shadow-2xs">
                    <FileText class="w-4 h-4 text-emerald-600" />
                    Review RKA Aktif
                </Link>
            </div>
        </div>

        <!-- Clean Stats Strip (MALEO Standard) -->
        <div class="grid grid-cols-2 md:grid-cols-4 gap-3.5 mb-6">
            <div style="background:#fff;border-radius:12px;padding:14px 16px;border:1px solid #f1f5f9;box-shadow:0 1px 4px rgba(0,0,0,0.04);">
                <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:8px;">
                    <p style="font-size:11px;color:#94a3b8;font-weight:600;text-transform:uppercase;letter-spacing:0.5px;margin:0;">Usulan RKA Disetujui</p>
                    <CheckCircle2 class="w-4 h-4 text-slate-500" />
                </div>
                <p style="font-size:20px;font-weight:800;color:#0f172a;margin-bottom:2px;">{{ filteredSubmissions.length }}</p>
                <p style="font-size:11px;color:#94a3b8;margin:0;">dokumen usulan disahkan</p>
            </div>

            <div style="background:#fff;border-radius:12px;padding:14px 16px;border:1px solid #f1f5f9;box-shadow:0 1px 4px rgba(0,0,0,0.04);">
                <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:8px;">
                    <p style="font-size:11px;color:#94a3b8;font-weight:600;text-transform:uppercase;letter-spacing:0.5px;margin:0;">Total Program Kerja</p>
                    <Layers class="w-4 h-4 text-blue-500" />
                </div>
                <p style="font-size:20px;font-weight:800;color:#1d4ed8;margin-bottom:2px;">{{ totalProgramsArchived }}</p>
                <p style="font-size:11px;color:#94a3b8;margin:0;">program kerja terealisasi</p>
            </div>

            <div style="background:#fff;border-radius:12px;padding:14px 16px;border:1px solid #f1f5f9;box-shadow:0 1px 4px rgba(0,0,0,0.04);">
                <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:8px;">
                    <p style="font-size:11px;color:#94a3b8;font-weight:600;text-transform:uppercase;letter-spacing:0.5px;margin:0;">Total Item Disetujui</p>
                    <CheckSquare class="w-4 h-4 text-emerald-500" />
                </div>
                <p style="font-size:20px;font-weight:800;color:#16a34a;margin-bottom:2px;">{{ totalItemsArchived }}</p>
                <p style="font-size:11px;color:#94a3b8;margin:0;">rincian belanja disetujui</p>
            </div>

            <div style="background:#fff;border-radius:12px;padding:14px 16px;border:1px solid #f1f5f9;box-shadow:0 1px 4px rgba(0,0,0,0.04);">
                <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:8px;">
                    <p style="font-size:11px;color:#94a3b8;font-weight:600;text-transform:uppercase;letter-spacing:0.5px;margin:0;">Total Anggaran Disetujui</p>
                    <Wallet class="w-4 h-4 text-emerald-500" />
                </div>
                <p style="font-size:20px;font-weight:800;color:#0f172a;margin-bottom:2px;" class="truncate">{{ formatRupiah(totalAnggaranArchived) }}</p>
                <p style="font-size:11px;color:#94a3b8;margin:0;">akumulasi pagu disahkan</p>
            </div>
        </div>

        <!-- Section: Daftar Usulan RKA Diarsipkan (Matching RKA Index Card) -->
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-visible">
            <!-- Table Header & Clean Filters -->
            <div class="px-5 py-3.5 border-b border-slate-100 flex flex-col md:flex-row md:items-center justify-between gap-3">
                <div>
                    <h3 class="text-sm font-bold text-slate-900">Daftar Usulan RKA Diarsipkan</h3>
                    <p class="text-xs text-slate-400 mt-0.5">Daftar usulan RKA berstatus disetujui pada periode tahun anggaran yang telah diselesaikan</p>
                </div>

                <!-- Clean Search & Filter by (MALEO Standard) -->
                <div class="flex items-center gap-3 flex-wrap sm:mr-4">
                    <!-- Expanded search input -->
                    <div class="relative w-full sm:w-80 md:w-96">
                        <Search class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" />
                        <input v-model="search" type="text" placeholder="Cari unit atau nama pengusul..."
                               class="w-full pl-10 pr-9 py-2 text-xs rounded-xl border border-slate-200 bg-white text-slate-800 placeholder-slate-400 focus:bg-white focus:outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500 transition shadow-2xs" />
                        <button v-if="search" @click="search = ''" class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600">
                            <X class="w-3.5 h-3.5" />
                        </button>
                    </div>

                    <!-- Reusable FilterDropdown (Filter by) with align="right" -->
                    <FilterDropdown v-model="filterState" :options="filterOptions" align="right" />

                    <span v-if="filteredSubmissions.length > 0" class="text-xs text-slate-400 whitespace-nowrap hidden lg:inline">
                        {{ filteredSubmissions.length }} usulan
                    </span>
                </div>
            </div>

            <!-- Table -->
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="bg-slate-50/60 border-b border-slate-100 text-[11px] font-semibold text-slate-500 uppercase tracking-wider">
                            <th class="py-3 px-5">Tahun</th>
                            <th class="py-3 px-5">Pengusul / Unit</th>
                            <th class="py-3 px-5 text-center">Program &amp; Item</th>
                            <th class="py-3 px-5">Tgl Selesai</th>
                            <th class="py-3 px-5 text-center">Status</th>
                            <th class="py-3 px-5 text-right">Total Anggaran</th>
                            <th class="py-3 px-5 text-center w-40">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <!-- Empty State -->
                        <tr v-if="filteredSubmissions.length === 0">
                            <td colspan="7" class="py-12 text-center text-slate-400 text-xs">
                                <div class="max-w-sm mx-auto">
                                    <p class="font-medium text-slate-700">Tidak ada data arsip RKA.</p>
                                    <p class="text-[11px] text-slate-400 mt-1">Usulan RKA dari periode yang telah diselesaikan otomatis tersimpan di modul ini.</p>
                                </div>
                            </td>
                        </tr>

                        <!-- Row Item -->
                        <tr v-for="s in filteredSubmissions" :key="s.id" class="hover:bg-slate-50/60 transition-colors">
                            <td class="py-3.5 px-5 font-bold text-slate-900 whitespace-nowrap">
                                <div>TA {{ s.tahun_anggaran }}</div>
                                <div class="text-[11px] text-slate-400 font-normal mt-0.5 truncate max-w-[150px]">{{ s.periode_nama }}</div>
                            </td>
                            <td class="py-3.5 px-5">
                                <p class="font-bold text-slate-900">{{ s.pengaju_unit }}</p>
                                <p class="text-[11px] text-slate-400 mt-0.5">{{ s.pengaju_nama }} ({{ s.pengaju_role }})</p>
                            </td>
                            <td class="py-3.5 px-5 text-center whitespace-nowrap">
                                <span class="font-semibold text-slate-800">{{ s.total_program }} Program</span>
                                <span class="text-emerald-600 text-[11px] font-semibold block mt-0.5">{{ s.total_disetujui }} Item Disetujui</span>
                            </td>
                            <td class="py-3.5 px-5 text-slate-600 whitespace-nowrap">
                                {{ s.tanggal_selesai || '-' }}
                            </td>
                            <td class="py-3.5 px-5 text-center whitespace-nowrap">
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200/60">
                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                    Selesai (Arsip)
                                </span>
                            </td>
                            <td class="py-3.5 px-5 text-right font-bold text-slate-900 whitespace-nowrap">
                                {{ formatRupiah(s.total_anggaran) }}
                            </td>
                            <td class="py-3.5 px-5 text-center whitespace-nowrap">
                                <div class="flex items-center justify-center gap-1.5">
                                    <Link :href="`/waka/rka/histori/${s.id}`"
                                          class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-emerald-500 hover:bg-emerald-600 text-white font-bold text-xs transition shadow-2xs">
                                        <span>Rincian</span>
                                        <ChevronRight class="w-3.5 h-3.5" />
                                    </Link>
                                    <a :href="`/waka/rka/${s.id}/export-pdf`"
                                       title="Unduh Berita Acara PDF"
                                       class="p-1.5 rounded-lg border border-slate-200 hover:bg-slate-100 text-slate-600 transition">
                                        <FileText class="w-3.5 h-3.5 text-rose-500" />
                                    </a>
                                    <a :href="`/waka/rka/${s.id}/export-excel`"
                                       title="Unduh Rekap Excel"
                                       class="p-1.5 rounded-lg border border-slate-200 hover:bg-slate-100 text-slate-600 transition">
                                        <FileSpreadsheet class="w-3.5 h-3.5 text-emerald-600" />
                                    </a>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

    </AuthenticatedLayout>
</template>
