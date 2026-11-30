<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { ref, computed } from 'vue';
import { 
    FileText, 
    CheckCircle2, 
    ArrowRight, 
    ArrowLeft, 
    Search, 
    Building2, 
    Coins, 
    X 
} from 'lucide-vue-next';

const props = defineProps({
    periode: {
        type: Object,
        required: true,
    },
    submissions: {
        type: Array,
        required: true,
    },
    stats: {
        type: Object,
        required: true,
    }
});

const searchQuery = ref('');
const statusFilter = ref('all'); // 'all', 'pending', 'finalized'

const formatRupiah = (value) => {
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        minimumFractionDigits: 0
    }).format(value || 0);
};

const filteredSubmissions = computed(() => {
    return props.submissions.filter(sub => {
        // Status filter
        if (statusFilter.value === 'pending' && sub.is_finalized) return false;
        if (statusFilter.value === 'finalized' && !sub.is_finalized) return false;

        // Search query
        if (!searchQuery.value.trim()) return true;
        const q = searchQuery.value.toLowerCase();
        const matchUnit = (sub.unit_name || '').toLowerCase().includes(q);
        const matchPengaju = (sub.pengaju_nama || '').toLowerCase().includes(q);
        return matchUnit || matchPengaju;
    });
});
</script>

<template>
    <Head :title="`Kertas Kerja RKA TA ${periode.tahun_anggaran}`" />

    <AuthenticatedLayout :page-title="`Kertas Kerja RKA TA ${periode.tahun_anggaran}`">
        
        <!-- Page Header Standard SI MALEO -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
            <div class="flex items-center gap-3">
                <Link 
                    :href="route('operator.rka.index')"
                    class="w-9 h-9 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-600 flex items-center justify-center transition shadow-2xs shrink-0"
                    title="Kembali ke Daftar Periode"
                >
                    <ArrowLeft class="w-4 h-4" />
                </Link>
                <div>
                    <h2 class="text-xl font-extrabold text-slate-900 tracking-tight">
                        Kertas Kerja RKA — TA {{ periode.tahun_anggaran }}
                    </h2>
                    <p class="text-xs text-slate-500 mt-0.5">
                        Pilih unit pengusul untuk mengelola dan memfinalisasi lembar kertas kerja per pengaju
                    </p>
                </div>
            </div>
        </div>

        <!-- Clean Stats Strip (MALEO Standard) -->
        <div class="grid grid-cols-2 md:grid-cols-4 gap-3.5 mb-6">
            <div style="background:#fff;border-radius:12px;padding:14px 16px;border:1px solid #f1f5f9;box-shadow:0 1px 4px rgba(0,0,0,0.04);">
                <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:8px;">
                    <p style="font-size:11px;color:#94a3b8;font-weight:600;text-transform:uppercase;letter-spacing:0.5px;margin:0;">Total Unit Pengaju</p>
                    <Building2 class="w-4 h-4 text-slate-400" />
                </div>
                <p style="font-size:20px;font-weight:800;color:#0f172a;margin-bottom:2px;">{{ stats.total_unit }} Unit</p>
                <p style="font-size:11px;color:#94a3b8;margin:0;">usulan disetujui waka</p>
            </div>

            <div style="background:#fff;border-radius:12px;padding:14px 16px;border:1px solid #f1f5f9;box-shadow:0 1px 4px rgba(0,0,0,0.04);">
                <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:8px;">
                    <p style="font-size:11px;color:#94a3b8;font-weight:600;text-transform:uppercase;letter-spacing:0.5px;margin:0;">Progres Finalisasi</p>
                    <CheckCircle2 class="w-4 h-4 text-emerald-500" />
                </div>
                <p style="font-size:20px;font-weight:800;color:#0f172a;margin-bottom:2px;">{{ stats.total_finalized }} / {{ stats.total_unit }}</p>
                <p style="font-size:11px;color:#94a3b8;margin:0;">{{ stats.total_pending > 0 ? `${stats.total_pending} unit belum finalisasi` : 'semua unit selesai' }}</p>
            </div>

            <div style="background:#fff;border-radius:12px;padding:14px 16px;border:1px solid #f1f5f9;box-shadow:0 1px 4px rgba(0,0,0,0.04);">
                <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:8px;">
                    <p style="font-size:11px;color:#94a3b8;font-weight:600;text-transform:uppercase;letter-spacing:0.5px;margin:0;">Estimasi Waka</p>
                    <Coins class="w-4 h-4 text-indigo-500" />
                </div>
                <p style="font-size:20px;font-weight:800;color:#0f172a;margin-bottom:2px;">{{ formatRupiah(stats.total_usulan_waka) }}</p>
                <p style="font-size:11px;color:#94a3b8;margin:0;">total pagu disetujui waka</p>
            </div>

            <div style="background:#fff;border-radius:12px;padding:14px 16px;border:1px solid #f1f5f9;box-shadow:0 1px 4px rgba(0,0,0,0.04);">
                <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:8px;">
                    <p style="font-size:11px;color:#94a3b8;font-weight:600;text-transform:uppercase;letter-spacing:0.5px;margin:0;">Total Kertas Kerja</p>
                    <Coins class="w-4 h-4 text-emerald-600" />
                </div>
                <p style="font-size:20px;font-weight:800;color:#059669;margin-bottom:2px;">{{ formatRupiah(stats.total_alokasi_arkas) }}</p>
                <p style="font-size:11px;color:#94a3b8;margin:0;">alokasi belanja resmi ARKAS</p>
            </div>
        </div>

        <!-- Section: Tabel Daftar Unit Pengaju (Standard SI MALEO) -->
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-visible">
            <!-- Table Header Bar & Clean Filters -->
            <div class="px-5 py-3.5 border-b border-slate-100 flex flex-col md:flex-row md:items-center justify-between gap-3">
                <div>
                    <h3 class="text-sm font-bold text-slate-900">Daftar Unit Pengaju RKA</h3>
                    <p class="text-xs text-slate-400 mt-0.5">Usulan yang telah disetujui Waka Sarpras pada periode {{ periode.nama_periode }}</p>
                </div>

                <div class="flex items-center gap-3 flex-wrap">
                    <!-- Search Input -->
                    <div class="relative w-full sm:w-64">
                        <Search class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" />
                        <input 
                            v-model="searchQuery" 
                            type="text" 
                            placeholder="Cari unit atau nama pengusul..."
                            class="w-full pl-10 pr-8 py-2 text-xs rounded-xl border border-slate-200 bg-white text-slate-800 placeholder-slate-400 focus:bg-white focus:outline-none focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 transition shadow-2xs" 
                        />
                        <button v-if="searchQuery" @click="searchQuery = ''" class="absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600">
                            <X class="w-3.5 h-3.5" />
                        </button>
                    </div>

                    <!-- Clean Segmented Filter Tabs -->
                    <div class="inline-flex p-1 rounded-xl bg-slate-100 text-xs font-semibold">
                        <button 
                            type="button"
                            @click="statusFilter = 'all'"
                            class="px-2.5 py-1 rounded-lg transition-all"
                            :class="statusFilter === 'all' ? 'bg-white text-slate-900 shadow-2xs font-bold' : 'text-slate-500 hover:text-slate-800'"
                        >
                            Semua ({{ submissions.length }})
                        </button>
                        <button 
                            type="button"
                            @click="statusFilter = 'pending'"
                            class="px-2.5 py-1 rounded-lg transition-all"
                            :class="statusFilter === 'pending' ? 'bg-white text-amber-700 shadow-2xs font-bold' : 'text-slate-500 hover:text-slate-800'"
                        >
                            Belum Final ({{ stats.total_pending }})
                        </button>
                        <button 
                            type="button"
                            @click="statusFilter = 'finalized'"
                            class="px-2.5 py-1 rounded-lg transition-all"
                            :class="statusFilter === 'finalized' ? 'bg-white text-emerald-700 shadow-2xs font-bold' : 'text-slate-500 hover:text-slate-800'"
                        >
                            Selesai ({{ stats.total_finalized }})
                        </button>
                    </div>
                </div>
            </div>

            <!-- Desktop View Table -->
            <div class="hidden md:block overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="bg-slate-50/60 border-b border-slate-100 text-[11px] font-semibold text-slate-500 uppercase tracking-wider">
                            <th class="py-3 px-5">Unit Pengaju / Pengusul</th>
                            <th class="py-3 px-5 text-center">Kegiatan &amp; Usulan</th>
                            <th class="py-3 px-5 text-right">Disetujui Waka</th>
                            <th class="py-3 px-5 text-right">Alokasi ARKAS</th>
                            <th class="py-3 px-5 text-center">Status Finalisasi</th>
                            <th class="py-3 px-5 text-center w-48">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-if="filteredSubmissions.length === 0">
                            <td colspan="6" class="py-12 text-center text-slate-400 text-xs">
                                <div class="max-w-sm mx-auto">
                                    <p class="font-medium text-slate-700">Tidak ada data unit pengaju.</p>
                                    <p class="text-[11px] text-slate-400 mt-1">
                                        {{ searchQuery ? 'Tidak ada unit yang cocok dengan kriteria pencarian.' : 'Belum ada pengajuan usulan yang disetujui Waka Sarpras pada periode ini.' }}
                                    </p>
                                </div>
                            </td>
                        </tr>
                        <tr v-for="sub in filteredSubmissions" :key="sub.id" class="hover:bg-slate-50/60 transition-colors">
                            <td class="py-3.5 px-5">
                                <p class="font-bold text-slate-900 text-[13px]">{{ sub.unit_name }}</p>
                                <p class="text-[11px] text-slate-400 mt-0.5">Pengusul: {{ sub.pengaju_nama }}</p>
                            </td>
                            <td class="py-3.5 px-5 text-center whitespace-nowrap">
                                <span class="font-semibold text-slate-800">{{ sub.total_program }} Program</span>
                                <span class="text-slate-400 text-[11px] block">{{ sub.total_item }} Usulan Disetujui</span>
                            </td>
                            <td class="py-3.5 px-5 text-right whitespace-nowrap">
                                <p class="font-bold text-slate-800 font-mono">{{ formatRupiah(sub.total_usulan_waka) }}</p>
                                <p class="text-[11px] text-slate-400">Total usulan waka</p>
                            </td>
                            <td class="py-3.5 px-5 text-right whitespace-nowrap">
                                <p class="font-bold font-mono" :class="sub.total_alokasi_arkas > 0 ? 'text-emerald-600' : 'text-slate-400'">
                                    {{ formatRupiah(sub.total_alokasi_arkas) }}
                                </p>
                                <p v-if="sub.total_alokasi_arkas > 0" class="text-[11px] text-slate-400">
                                    BHP: {{ formatRupiah(sub.anggaran_barang_jasa) }}
                                </p>
                                <p v-else class="text-[11px] text-slate-400">Belum diisi</p>
                            </td>
                            <td class="py-3.5 px-5 text-center whitespace-nowrap">
                                <span v-if="sub.is_finalized" class="inline-flex items-center gap-1.5 text-xs font-semibold text-emerald-600">
                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                    Selesai Difinalisasi
                                </span>
                                <span v-else class="inline-flex items-center gap-1.5 text-xs font-semibold text-amber-600">
                                    <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                                    Belum Difinalisasi
                                </span>
                            </td>
                            <td class="py-3.5 px-5 text-center whitespace-nowrap">
                                <div class="flex items-center justify-center gap-1.5">
                                    <Link 
                                        :href="route('operator.rka.kertasKerja', sub.id)"
                                        class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg text-xs font-semibold transition shadow-xs"
                                        :class="sub.is_finalized ? 'border border-slate-200 bg-white hover:bg-slate-50 text-slate-700' : 'bg-emerald-600 hover:bg-emerald-700 text-white'"
                                    >
                                        <span>{{ sub.is_finalized ? 'Buka Kertas Kerja' : 'Kelola Kertas Kerja' }}</span>
                                        <ArrowRight class="w-3.5 h-3.5" />
                                    </Link>

                                    <a 
                                        v-if="sub.is_finalized"
                                        :href="route('operator.rka.exportPdf', sub.id)" 
                                        target="_blank"
                                        class="w-7 h-7 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-rose-500 flex items-center justify-center transition shadow-2xs"
                                        title="Unduh PDF Kertas Kerja Unit"
                                    >
                                        <FileText class="w-3.5 h-3.5" />
                                    </a>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Mobile View (Stacked List) -->
            <div class="block md:hidden divide-y divide-slate-100">
                <div v-if="filteredSubmissions.length === 0" class="py-8 text-center text-slate-400 text-xs px-4">
                    Tidak ada data unit pengaju.
                </div>
                <div v-for="sub in filteredSubmissions" :key="sub.id" class="p-4 space-y-3">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <p class="font-bold text-slate-900 text-sm">{{ sub.unit_name }}</p>
                            <p class="text-xs text-slate-400 mt-0.5">Pengusul: {{ sub.pengaju_nama }}</p>
                        </div>
                        <span v-if="sub.is_finalized" class="inline-flex items-center gap-1.5 text-xs font-semibold text-emerald-600 shrink-0">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                            Selesai
                        </span>
                        <span v-else class="inline-flex items-center gap-1.5 text-xs font-semibold text-amber-600 shrink-0">
                            <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                            Belum Final
                        </span>
                    </div>

                    <div class="grid grid-cols-2 gap-2 text-xs py-2 px-3 rounded-xl bg-slate-50">
                        <div>
                            <span class="text-slate-400 block text-[11px]">Disetujui Waka:</span>
                            <span class="font-bold text-slate-700 font-mono">{{ formatRupiah(sub.total_usulan_waka) }}</span>
                        </div>
                        <div>
                            <span class="text-slate-400 block text-[11px]">Alokasi ARKAS:</span>
                            <span class="font-bold text-emerald-600 font-mono">{{ formatRupiah(sub.total_alokasi_arkas) }}</span>
                        </div>
                    </div>

                    <div class="flex items-center justify-between gap-2 pt-1">
                        <span class="text-xs text-slate-400">{{ sub.total_program }} Program · {{ sub.total_item }} Usulan</span>
                        <div class="flex items-center gap-1.5">
                            <a 
                                v-if="sub.is_finalized"
                                :href="route('operator.rka.exportPdf', sub.id)" 
                                target="_blank"
                                class="w-8 h-8 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-rose-500 flex items-center justify-center transition shadow-2xs"
                                title="Unduh PDF Kertas Kerja"
                            >
                                <FileText class="w-3.5 h-3.5" />
                            </a>
                            <Link 
                                :href="route('operator.rka.kertasKerja', sub.id)"
                                class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg text-xs font-semibold transition shadow-xs"
                                :class="sub.is_finalized ? 'border border-slate-200 bg-white text-slate-700' : 'bg-emerald-600 text-white'"
                            >
                                <span>{{ sub.is_finalized ? 'Buka' : 'Kelola' }}</span>
                                <ArrowRight class="w-3.5 h-3.5" />
                            </Link>
                        </div>
                    </div>
                </div>
            </div>

        </div>

    </AuthenticatedLayout>
</template>
