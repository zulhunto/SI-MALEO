<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, useForm, router } from '@inertiajs/vue3';
import { ref, computed } from 'vue';
import Modal from '@/Components/Modal.vue';
import FilterDropdown from '@/Components/FilterDropdown.vue';
import { 
    Plus, Edit, Trash2, Box, CreditCard, PieChart, 
    Search, FileText, FileSpreadsheet, Calendar, X, Check
} from 'lucide-vue-next';
import { showConfirm } from '@/Utils/alert';
import { useToast } from '@/Composables/useToast';

const { addToast } = useToast();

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

// Search & Filters State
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
    router.get(route('operator.anggaran-pemeliharaan.index'), { tahun: filterTahun.value }, { preserveState: true });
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
    window.open(route('operator.anggaran-pemeliharaan.exportPdf', { tahun: filterTahun.value }), '_blank');
};

const handleExportExcel = () => {
    window.location.href = route('operator.anggaran-pemeliharaan.exportExcel', { tahun: filterTahun.value });
};

// Modal state & Form
const showModal = ref(false);
const isEditing = ref(false);
const editingId = ref(null);

const jenisKegiatanOptions = [
    'Pemeliharaan mobil',
    'Teknisi Listrik',
    'Pemeliharaan Komputer',
    'Pemeliharaan instalasi air',
    'Service AC',
    'Pemeliharaan Taman',
    'Upah Tukang',
    'Pemeliharaan Selasar',
    'Pemeliharaan Meubelayer',
    'Pemeliharan Ruang UKS',
    'Pemeliharaan gedung',
    'Lainnya'
];

const form = useForm({
    tahun: new Date().getFullYear(),
    jenis_kegiatan: '',
    nama_kegiatan_lainnya: '',
    details: [
        { detail_kegiatan: '', anggaran: 0, anggaran_terpakai: 0 }
    ]
});

const addDetail = () => {
    form.details.push({ detail_kegiatan: '', anggaran: 0, anggaran_terpakai: 0 });
};

const removeDetail = (index) => {
    if (form.details.length > 1) {
        form.details.splice(index, 1);
    }
};

const openCreateModal = () => {
    isEditing.value = false;
    form.reset();
    form.tahun = filterTahun.value;
    form.details = [{ detail_kegiatan: '', anggaran: 0, anggaran_terpakai: 0 }];
    showModal.value = true;
};

const openEditModal = (item) => {
    isEditing.value = true;
    editingId.value = item.id;
    
    let jenis = item.jenis_kegiatan;
    let lainnya = '';
    
    if (!jenisKegiatanOptions.includes(jenis) && jenis !== 'Lainnya') {
        jenis = 'Lainnya';
        lainnya = item.jenis_kegiatan;
    }

    form.tahun = item.tahun;
    form.jenis_kegiatan = jenis;
    form.nama_kegiatan_lainnya = lainnya;
    form.details = item.details.map(d => ({
        detail_kegiatan: d.detail_kegiatan,
        anggaran: d.anggaran,
        anggaran_terpakai: d.anggaran_terpakai
    }));
    showModal.value = true;
};

const totalAnggaranForm = computed(() => {
    return form.details.reduce((sum, item) => sum + (parseFloat(item.anggaran) || 0), 0);
});

const totalTerpakaiForm = computed(() => {
    return form.details.reduce((sum, item) => sum + (parseFloat(item.anggaran_terpakai) || 0), 0);
});

const totalBelumTerpakaiForm = computed(() => {
    return totalAnggaranForm.value - totalTerpakaiForm.value;
});

const closeModal = () => {
    showModal.value = false;
    form.reset();
};

const submit = () => {
    if (isEditing.value) {
        form.put(route('operator.anggaran-pemeliharaan.update', editingId.value), {
            onSuccess: () => {
                closeModal();
                addToast('Anggaran pemeliharaan berhasil diperbarui.', 'success');
            },
            onError: (errors) => {
                const firstErr = Object.values(errors)[0] || 'Gagal memperbarui anggaran.';
                addToast(firstErr, 'error');
            }
        });
    } else {
        form.post(route('operator.anggaran-pemeliharaan.store'), {
            onSuccess: () => {
                closeModal();
                addToast('Anggaran pemeliharaan berhasil ditambahkan.', 'success');
            },
            onError: (errors) => {
                const firstErr = Object.values(errors)[0] || 'Gagal menambahkan anggaran. Periksa form.';
                addToast(firstErr, 'error');
            }
        });
    }
};

const deleteItem = async (id) => {
    const result = await showConfirm({
        title: 'Hapus Anggaran Pemeliharaan?',
        text: 'Apakah Anda yakin ingin menghapus data anggaran ini? Tindakan ini tidak dapat dibatalkan.',
        icon: 'warning',
        isDanger: true,
        confirmText: 'Ya, Hapus',
        cancelText: 'Batal'
    });

    if (result.isConfirmed) {
        router.delete(`/operator/anggaran-pemeliharaan/${id}`, {
            preserveScroll: true,
            onSuccess: () => {
                addToast('Data anggaran pemeliharaan berhasil dihapus.', 'success');
            },
            onError: (errors) => {
                const firstErr = Object.values(errors)[0] || 'Gagal menghapus data anggaran.';
                addToast(firstErr, 'error');
            }
        });
    }
};
</script>

<template>
    <Head title="Anggaran Pemeliharaan" />

    <AuthenticatedLayout page-title="Anggaran Pemeliharaan">
        <!-- Header -->
        <div class="flex items-center justify-between mb-6 flex-wrap gap-3 no-print">
            <div>
                <h2 class="text-xl font-extrabold text-slate-900 dark:text-slate-100 mb-0.5">Anggaran Pemeliharaan</h2>
                <p class="text-[13px] text-slate-500 dark:text-slate-400">Kelola anggaran pemeliharaan sarana & prasarana secara rinci.</p>
            </div>
            <div class="flex items-center gap-2.5">
                <button
                    @click="openCreateModal"
                    class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl bg-[#499a13] hover:bg-[#3d8210] text-[13px] font-bold text-white shadow-md shadow-emerald-900/10 transition-colors cursor-pointer border-0"
                >
                    <Plus class="w-4 h-4" stroke-width="2.5" />
                    Tambah Anggaran
                </button>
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

                <!-- Right side: Exports -->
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
                            <th class="p-3 px-4 text-center text-[11px] font-bold tracking-wider uppercase">AKSI</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-[#1f293d]">
                        <!-- Empty State -->
                        <tr v-if="filteredData.length === 0">
                            <td colspan="7" class="p-12 text-center">
                                <div class="flex flex-col items-center justify-center text-slate-400 dark:text-slate-500">
                                    <Box class="w-12 h-12 text-slate-300 dark:text-slate-600 mb-3" stroke-width="1.5" />
                                    <p class="text-slate-700 dark:text-slate-200 font-bold text-sm mb-1">Data tidak ditemukan</p>
                                    <p class="text-xs text-slate-500 dark:text-slate-400 max-w-sm">
                                        {{ search || filterState.jenis_kegiatan ? 'Tidak ada data anggaran yang cocok dengan kriteria pencarian/filter.' : `Belum ada anggaran pemeliharaan untuk tahun ${filterTahun}.` }}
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
                                    
                                    <td v-if="dIndex === 0" :rowspan="item.details.length" class="p-3 px-4 border-l border-slate-100 dark:border-[#1f293d] align-top text-center">
                                        <div class="flex items-center justify-center gap-1.5">
                                            <button @click="openEditModal(item)" title="Edit" class="w-8 h-8 rounded-lg flex items-center justify-center cursor-pointer border-0 bg-blue-50 dark:bg-blue-950/40 text-blue-600 dark:text-blue-400 hover:bg-blue-100 dark:hover:bg-blue-900/60 transition-colors">
                                                <Edit class="w-4 h-4" />
                                            </button>
                                            <button @click="deleteItem(item.id)" title="Hapus" class="w-8 h-8 rounded-lg flex items-center justify-center cursor-pointer border-0 bg-rose-50 dark:bg-rose-950/40 text-rose-600 dark:text-rose-400 hover:bg-rose-100 dark:hover:bg-rose-900/60 transition-colors">
                                                <Trash2 class="w-4 h-4" />
                                            </button>
                                        </div>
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
                                <td class="p-2.5 px-4"></td>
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

        <!-- Form Modal -->
        <Modal :show="showModal" @close="closeModal" maxWidth="4xl">
            <!-- Modal Header -->
            <div class="p-5 px-6 border-b border-slate-100 dark:border-[#1f293d] flex items-center justify-between bg-white dark:bg-[#111827]">
                <div class="flex items-center gap-3">
                    <div class="w-9 h-9 rounded-xl bg-emerald-50 dark:bg-emerald-950/50 flex items-center justify-center text-[#499a13] dark:text-emerald-400 border border-emerald-200 dark:border-emerald-800/40">
                        <CreditCard class="w-5 h-5" />
                    </div>
                    <div>
                        <h2 class="text-base font-extrabold text-slate-900 dark:text-slate-100 m-0">
                            {{ isEditing ? 'Edit Anggaran Pemeliharaan' : 'Tambah Anggaran Pemeliharaan' }}
                        </h2>
                        <p class="text-xs text-slate-500 dark:text-slate-400 m-0">
                            Kelola rencana dan realisasi anggaran pemeliharaan sarana & prasarana
                        </p>
                    </div>
                </div>
                <button
                    type="button"
                    @click="closeModal"
                    class="w-8 h-8 rounded-lg border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] flex items-center justify-center text-slate-400 hover:text-slate-700 dark:hover:text-slate-200 cursor-pointer transition-colors"
                >
                    <X class="w-4 h-4" />
                </button>
            </div>

            <!-- Form Content -->
            <form @submit.prevent="submit">
                <div class="p-6 max-h-[calc(85vh-145px)] overflow-y-auto flex flex-col gap-5 bg-slate-50/60 dark:bg-[#0b0f19]">
                    
                    <!-- 1. Informasi Pokok Kegiatan -->
                    <div class="bg-white dark:bg-[#111827] rounded-xl border border-slate-200/80 dark:border-[#1f293d] p-5 shadow-xs">
                        <div class="flex items-center gap-2 mb-4 pb-3 border-b border-slate-100 dark:border-[#1f293d]">
                            <div class="w-7 h-7 rounded-lg bg-emerald-50 dark:bg-emerald-950/40 text-[#499a13] dark:text-emerald-400 flex items-center justify-center">
                                <Calendar class="w-4 h-4" />
                            </div>
                            <div>
                                <h4 class="text-xs font-bold text-slate-800 dark:text-slate-200 m-0">Informasi Pokok Kegiatan</h4>
                                <p class="text-[11px] text-slate-400 dark:text-slate-500 m-0">Tahun periode dan klasifikasi kegiatan pemeliharaan</p>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">
                                    Tahun Anggaran <span class="text-rose-500">*</span>
                                </label>
                                <input
                                    v-model="form.tahun"
                                    type="number"
                                    required
                                    placeholder="YYYY"
                                    class="w-full py-2.5 px-3.5 rounded-xl border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] text-[13px] text-slate-800 dark:text-slate-100 outline-none focus:border-[#499a13] dark:focus:border-[#499a13] transition-colors"
                                    :class="form.errors.tahun ? 'border-rose-500' : ''"
                                />
                                <p v-if="form.errors.tahun" class="text-[11px] text-rose-500 mt-1">{{ form.errors.tahun }}</p>
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">
                                    Jenis Kegiatan <span class="text-rose-500">*</span>
                                </label>
                                <select
                                    v-model="form.jenis_kegiatan"
                                    required
                                    class="w-full py-2.5 px-3.5 rounded-xl border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] text-[13px] text-slate-800 dark:text-slate-100 outline-none cursor-pointer focus:border-[#499a13] dark:focus:border-[#499a13] transition-colors"
                                    :class="form.errors.jenis_kegiatan ? 'border-rose-500' : ''"
                                >
                                    <option value="" disabled>Pilih Kegiatan</option>
                                    <option v-for="opt in jenisKegiatanOptions" :key="opt" :value="opt">{{ opt }}</option>
                                </select>
                                <p v-if="form.errors.jenis_kegiatan" class="text-[11px] text-rose-500 mt-1">{{ form.errors.jenis_kegiatan }}</p>
                            </div>

                            <div v-if="form.jenis_kegiatan === 'Lainnya'" class="md:col-span-2">
                                <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">
                                    Nama Kegiatan (Lainnya / Manual) <span class="text-rose-500">*</span>
                                </label>
                                <input
                                    v-model="form.nama_kegiatan_lainnya"
                                    type="text"
                                    required
                                    placeholder="Tuliskan nama jenis kegiatan pemeliharaan..."
                                    class="w-full py-2.5 px-3.5 rounded-xl border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] text-[13px] text-slate-800 dark:text-slate-100 outline-none focus:border-[#499a13] dark:focus:border-[#499a13] transition-colors"
                                    :class="form.errors.nama_kegiatan_lainnya ? 'border-rose-500' : ''"
                                />
                                <p v-if="form.errors.nama_kegiatan_lainnya" class="text-[11px] text-rose-500 mt-1">{{ form.errors.nama_kegiatan_lainnya }}</p>
                            </div>
                        </div>
                    </div>

                    <!-- 2. Rincian Kegiatan & Biaya Table -->
                    <div class="bg-white dark:bg-[#111827] rounded-xl border border-slate-200/80 dark:border-[#1f293d] p-5 shadow-xs">
                        <div class="flex items-center justify-between mb-4 pb-3 border-b border-slate-100 dark:border-[#1f293d] flex-wrap gap-2">
                            <div class="flex items-center gap-2">
                                <div class="w-7 h-7 rounded-lg bg-emerald-50 dark:bg-emerald-950/40 text-[#499a13] dark:text-emerald-400 flex items-center justify-center">
                                    <Box class="w-4 h-4" />
                                </div>
                                <div>
                                    <h4 class="text-xs font-bold text-slate-800 dark:text-slate-200 m-0">Rincian Detail Kegiatan</h4>
                                    <p class="text-[11px] text-slate-400 dark:text-slate-500 m-0">Daftar uraian pekerjaan beserta alokasi dan realisasi biaya</p>
                                </div>
                            </div>

                            <button
                                type="button"
                                @click="addDetail"
                                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-emerald-50 dark:bg-emerald-950/50 border border-emerald-200 dark:border-emerald-800/60 text-[#499a13] dark:text-emerald-400 text-xs font-bold hover:bg-emerald-100 dark:hover:bg-emerald-900/60 transition-colors cursor-pointer"
                            >
                                <Plus class="w-3.5 h-3.5" stroke-width="2.5" />
                                Tambah Detail
                            </button>
                        </div>

                        <!-- Table Rincian -->
                        <div class="overflow-x-auto border border-slate-200 dark:border-[#1f293d] rounded-xl">
                            <table class="w-full border-collapse text-left text-[13px]">
                                <thead>
                                    <tr class="bg-slate-50 dark:bg-[#162032] border-b border-slate-200 dark:border-[#1f293d] text-slate-500 dark:text-slate-400">
                                        <th class="p-2.5 px-3 text-[11px] font-bold w-11 text-center uppercase tracking-wider">No</th>
                                        <th class="p-2.5 px-3.5 text-[11px] font-bold min-w-[240px] uppercase tracking-wider">Detail Pekerjaan <span class="text-rose-500">*</span></th>
                                        <th class="p-2.5 px-3.5 text-[11px] font-bold w-44 text-right uppercase tracking-wider">Anggaran (Rp) <span class="text-rose-500">*</span></th>
                                        <th class="p-2.5 px-3.5 text-[11px] font-bold w-44 text-right uppercase tracking-wider">Terpakai (Rp)</th>
                                        <th class="p-2.5 px-3.5 text-[11px] font-bold w-40 text-right uppercase tracking-wider">Sisa (Rp)</th>
                                        <th class="p-2.5 px-3 text-[11px] font-bold w-12 text-center uppercase tracking-wider">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100 dark:divide-[#1f293d]">
                                    <tr v-for="(detail, index) in form.details" :key="index" class="hover:bg-slate-50 dark:hover:bg-[#162032]/60 transition-colors">
                                        <td class="p-2.5 px-3 text-center align-middle">
                                            <span class="inline-flex items-center justify-center w-6 h-6 rounded-md bg-slate-100 dark:bg-[#162032] text-xs font-bold text-slate-500 dark:text-slate-400">
                                                {{ index + 1 }}
                                            </span>
                                        </td>
                                        <td class="p-2.5 px-3.5 align-top">
                                            <input
                                                v-model="detail.detail_kegiatan"
                                                type="text"
                                                required
                                                placeholder="Contoh: Perbaikan Atap Kelas..."
                                                class="w-full py-2 px-3 rounded-lg border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] text-[13px] text-slate-800 dark:text-slate-100 outline-none focus:border-[#499a13] dark:focus:border-[#499a13] transition-colors"
                                                :class="form.errors[`details.${index}.detail_kegiatan`] ? 'border-rose-500' : ''"
                                            />
                                            <p v-if="form.errors[`details.${index}.detail_kegiatan`]" class="text-[11px] text-rose-500 mt-1">
                                                {{ form.errors[`details.${index}.detail_kegiatan`] }}
                                            </p>
                                        </td>
                                        <td class="p-2.5 px-3.5 align-top">
                                            <input
                                                v-model.number="detail.anggaran"
                                                type="number"
                                                min="0"
                                                required
                                                placeholder="0"
                                                class="w-full py-2 px-3 rounded-lg border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] text-[13px] font-mono font-semibold text-slate-800 dark:text-slate-100 outline-none focus:border-[#499a13] dark:focus:border-[#499a13] text-right transition-colors"
                                                :class="form.errors[`details.${index}.anggaran`] ? 'border-rose-500' : ''"
                                            />
                                            <p v-if="form.errors[`details.${index}.anggaran`]" class="text-[11px] text-rose-500 mt-1">
                                                {{ form.errors[`details.${index}.anggaran`] }}
                                            </p>
                                        </td>
                                        <td class="p-2.5 px-3.5 align-top">
                                            <input
                                                v-model.number="detail.anggaran_terpakai"
                                                type="number"
                                                min="0"
                                                placeholder="0"
                                                class="w-full py-2 px-3 rounded-lg border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] text-[13px] font-mono font-semibold text-slate-800 dark:text-slate-100 outline-none focus:border-[#499a13] dark:focus:border-[#499a13] text-right transition-colors"
                                                :class="form.errors[`details.${index}.anggaran_terpakai`] ? 'border-rose-500' : ''"
                                            />
                                            <p v-if="form.errors[`details.${index}.anggaran_terpakai`]" class="text-[11px] text-rose-500 mt-1">
                                                {{ form.errors[`details.${index}.anggaran_terpakai`] }}
                                            </p>
                                        </td>
                                        <td class="p-2.5 px-3.5 align-top text-right">
                                            <div class="py-2 px-3 rounded-lg bg-slate-50 dark:bg-[#162032] border border-slate-200 dark:border-[#1f293d] text-[13px] font-mono font-semibold text-slate-800 dark:text-slate-200 text-right whitespace-nowrap">
                                                {{ formatRupiah((detail.anggaran || 0) - (detail.anggaran_terpakai || 0)) }}
                                            </div>
                                        </td>
                                        <td class="p-2.5 px-3 text-center align-middle">
                                            <button
                                                type="button"
                                                @click="removeDetail(index)"
                                                :disabled="form.details.length === 1"
                                                class="w-8 h-8 rounded-lg border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] text-slate-400 hover:text-rose-600 dark:hover:text-rose-400 hover:border-rose-200 dark:hover:border-rose-900 inline-flex items-center justify-center cursor-pointer transition-colors disabled:opacity-30 disabled:cursor-not-allowed"
                                                title="Hapus detail ini"
                                            >
                                                <Trash2 class="w-4 h-4" />
                                            </button>
                                        </td>
                                    </tr>
                                </tbody>
                                <tfoot>
                                    <tr class="bg-slate-50 dark:bg-[#162032] border-t border-slate-200 dark:border-[#1f293d] font-bold text-xs">
                                        <td colspan="2" class="p-3 px-3.5 text-right text-slate-500 dark:text-slate-400 tracking-wider">
                                            TOTAL FORM:
                                        </td>
                                        <td class="p-3 px-3.5 text-right font-mono text-[13px] font-bold text-slate-900 dark:text-slate-100">
                                            {{ formatRupiah(totalAnggaranForm) }}
                                        </td>
                                        <td class="p-3 px-3.5 text-right font-mono text-[13px] font-bold text-blue-600 dark:text-blue-400">
                                            {{ formatRupiah(totalTerpakaiForm) }}
                                        </td>
                                        <td class="p-3 px-3.5 text-right font-mono text-[13px] font-bold text-orange-600 dark:text-orange-400">
                                            {{ formatRupiah(totalBelumTerpakaiForm) }}
                                        </td>
                                        <td></td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Modal Footer -->
                <div class="p-4 px-6 bg-white dark:bg-[#111827] border-t border-slate-100 dark:border-[#1f293d] flex justify-end items-center gap-2.5">
                    <button
                        type="button"
                        @click="closeModal"
                        class="px-4 py-2.5 rounded-xl border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] text-[13px] font-semibold text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-[#1e293b] cursor-pointer transition-colors"
                    >
                        Batal
                    </button>
                    <button
                        type="submit"
                        :disabled="form.processing"
                        class="px-5 py-2.5 rounded-xl border-0 bg-[#499a13] hover:bg-[#3d8210] text-[13px] font-bold text-white cursor-pointer shadow-md shadow-emerald-900/10 inline-flex items-center gap-2 transition-all disabled:opacity-60 disabled:cursor-not-allowed"
                    >
                        <span v-if="form.processing" class="inline-block w-4 h-4 border-2 border-white border-t-transparent rounded-full animate-spin"></span>
                        <Check v-else class="w-4 h-4" stroke-width="2.5" />
                        {{ isEditing ? 'Perbarui Data' : 'Simpan Data' }}
                    </button>
                </div>
            </form>
        </Modal>
    </AuthenticatedLayout>
</template>
