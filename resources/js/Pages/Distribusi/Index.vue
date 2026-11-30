<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import Modal from '@/Components/Modal.vue';
import SignaturePad from '@/Components/SignaturePad.vue';
import { Head, Link, usePage, router } from '@inertiajs/vue3';
import { ref, computed } from 'vue';
import { 
    Plus, 
    Printer, 
    Truck, 
    Search, 
    Calendar, 
    FileText, 
    Download,
    Eye,
    PenTool,
    CheckCircle2
} from 'lucide-vue-next';
import FilterDropdown from '@/Components/FilterDropdown.vue';
import { useToast } from '@/Composables/useToast';

const { addToast } = useToast();

const page = usePage();
const role = computed(() => page.props.auth.user?.role ?? 'user');
const props = defineProps({
    distribusiProp: {
        type: Array,
        default: () => []
    }
});

const distribusi = ref(props.distribusiProp);
const search = ref('');
const filterState = ref({
    ruangan: '',
    tahun: ''
});

// Extract unique rooms from distribusi data
const ruanganList = computed(() => {
    const list = distribusi.value.map(d => d.ke_ruangan).filter(Boolean);
    return [...new Set(list)].sort();
});

// Extract unique years from tanggal_distribusi
const tahunList = computed(() => {
    const list = distribusi.value.map(d => d.tanggal_distribusi ? d.tanggal_distribusi.substring(0,4) : null).filter(Boolean);
    return [...new Set(list)].sort((a,b) => b.localeCompare(a));
});

const filterOptions = computed(() => [
    { key: 'ruangan', label: 'Ruangan Tujuan', items: ruanganList.value },
    { key: 'tahun', label: 'Tahun Distribusi', items: tahunList.value },
]);

const filtered = computed(() => {
    return distribusi.value.filter(d => {
        const q = search.value.toLowerCase();
        const matchSearch = (d.aset_nama || '').toLowerCase().includes(q) || 
                            (d.kode_distribusi || '').toLowerCase().includes(q) ||
                            (d.ke_ruangan || '').toLowerCase().includes(q) ||
                            (d.items_detail || []).some(it => 
                                (it.nama_aset || '').toLowerCase().includes(q) || 
                                (it.kode_aset || '').toLowerCase().includes(q)
                            );
                            
        let matchRuangan = true;
        if (filterState.value.ruangan) {
            matchRuangan = d.ke_ruangan === filterState.value.ruangan;
        }

        let matchTahun = true;
        if (filterState.value.tahun) {
            const y = d.tanggal_distribusi ? d.tanggal_distribusi.substring(0,4) : '';
            matchTahun = y === filterState.value.tahun;
        }

        return matchSearch && matchRuangan && matchTahun;
    });
});

// Unduh Laporan Rekap Distribusi Aset (PDF)
function handleExportPdf() {
    const params = new URLSearchParams();
    if (search.value) params.append('search', search.value);
    if (filterState.value.ruangan) params.append('ruangan', filterState.value.ruangan);
    if (filterState.value.tahun) params.append('tahun', filterState.value.tahun);
    
    window.location.href = `/distribusi/export-pdf?${params.toString()}`;
}

// Buka Print Preview Berita Acara Serah Terima (BAST) langsung tanpa buka tab baru
function handlePrintPreview(id) {
    let iframe = document.getElementById('print-bast-distribusi-frame');
    if (!iframe) {
        iframe = document.createElement('iframe');
        iframe.id = 'print-bast-distribusi-frame';
        iframe.setAttribute('style', 'position: fixed; right: 0; bottom: 0; width: 210mm; height: 297mm; border: 0; opacity: 0.01; pointer-events: none; z-index: -9999;');
        document.body.appendChild(iframe);
    }

    iframe.onload = () => {
        setTimeout(() => {
            try {
                iframe.contentWindow.focus();
                iframe.contentWindow.print();
            } catch (err) {
                console.error('Gagal mencetak BAST distribusi:', err);
            }
        }, 150);
    };

    iframe.src = `/distribusi/${id}/print?t=${Date.now()}`;
}

// Modal Tanda Tangan / Paraf Digital Penerima
const showTtdModal = ref(false);
const ttdTargetItem = ref(null);
const ttdValue = ref('');
const isSavingTtd = ref(false);

function openTtdModal(item) {
    ttdTargetItem.value = item;
    ttdValue.value = item.ttd_pihak_kedua || '';
    showTtdModal.value = true;
}

function closeTtdModal() {
    showTtdModal.value = false;
    ttdTargetItem.value = null;
    ttdValue.value = '';
}

function submitTtd() {
    if (!ttdTargetItem.value) return;
    isSavingTtd.value = true;

    router.post(`/distribusi/${ttdTargetItem.value.id}/ttd`, {
        ttd_pihak_kedua: ttdValue.value
    }, {
        preserveScroll: true,
        onSuccess: () => {
            isSavingTtd.value = false;
            if (ttdTargetItem.value) {
                ttdTargetItem.value.ttd_pihak_kedua = ttdValue.value;
                ttdTargetItem.value.has_ttd = !!ttdValue.value;
            }
            closeTtdModal();
            addToast('Tanda tangan digital penerima berhasil disimpan!', 'success');
        },
        onError: () => {
            isSavingTtd.value = false;
            addToast('Gagal menyimpan tanda tangan digital.', 'error');
        }
    });
}
</script>

<template>
    <Head title="Distribusi Aset" />

    <AuthenticatedLayout page-title="Distribusi Aset">
        <div class="flex items-center justify-between mb-6 flex-wrap gap-3">
            <div>
                <h2 class="text-xl font-extrabold text-slate-900 dark:text-slate-100 mb-0.5">Distribusi Aset Barang</h2>
                <p class="text-[13px] text-slate-500 dark:text-slate-400">Kelola distribusi dan penempatan awal aset baru dari hasil pengadaan.</p>
            </div>
            <div class="flex items-center gap-2.5 flex-wrap">
                <!-- Tombol Export Rekap PDF (Seperti Modul Lainnya) -->
                <button 
                    type="button"
                    @click="handleExportPdf" 
                    title="Export Laporan Rekapitulasi Distribusi Aset ke PDF"
                    class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-white dark:bg-[#162032] border border-slate-200 dark:border-[#1f293d] hover:bg-slate-50 dark:hover:bg-[#1f293d] text-xs font-bold text-slate-700 dark:text-slate-300 transition-colors shadow-2xs cursor-pointer"
                >
                    <FileText class="w-4 h-4 text-rose-500" />
                    <span>Export PDF</span>
                </button>

                <Link href="/distribusi/create" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-[#499a13] hover:bg-[#3d8210] text-[13px] font-bold text-white no-underline shadow-md shadow-emerald-900/10 transition-colors">
                    <Plus class="w-4 h-4" />
                    Catat Distribusi Baru
                </Link>
            </div>
        </div>

        <!-- Pencarian & Filter -->
        <div class="bg-white dark:bg-[#111827] rounded-2xl border border-slate-200 dark:border-[#1f293d] p-4 mb-5 flex items-center flex-wrap gap-3 shadow-sm transition-colors">
            <div class="relative flex-1 min-w-[250px]">
                <Search class="absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 w-4 h-4 pointer-events-none" />
                <input v-model="search" type="text" placeholder="Cari berdasarkan nama aset, kode distribusi, atau ruangan..." class="w-full py-2.5 pl-10 pr-3.5 rounded-lg border border-slate-200 dark:border-[#1f293d] text-[13px] text-slate-800 dark:text-slate-100 placeholder-slate-400 dark:placeholder-slate-500 outline-none bg-slate-50 dark:bg-[#162032] focus:border-[#499a13] dark:focus:border-[#499a13] transition-colors" />
            </div>
            <FilterDropdown v-model="filterState" :options="filterOptions" />
        </div>

        <div class="bg-white dark:bg-[#111827] rounded-2xl border border-slate-200 dark:border-[#1f293d] overflow-hidden shadow-sm transition-colors">
            <div class="overflow-x-auto">
                <table class="w-full border-collapse text-left text-[13px]">
                    <thead>
                        <tr class="bg-slate-50 dark:bg-[#162032] border-b border-slate-200 dark:border-[#1f293d] text-slate-500 dark:text-slate-400">
                            <th class="p-3.5 px-5 text-xs font-bold whitespace-nowrap">KODE DISTRIBUSI</th>
                            <th class="p-3.5 px-5 text-xs font-bold whitespace-nowrap">TANGGAL</th>
                            <th class="p-3.5 px-5 text-xs font-bold">ASET</th>
                            <th class="p-3.5 px-5 text-xs font-bold whitespace-nowrap">RUANGAN TUJUAN</th>
                            <th class="p-3.5 px-5 text-xs font-bold whitespace-nowrap text-center">JUMLAH</th>
                            <th class="p-3.5 px-5 text-xs font-bold whitespace-nowrap">PENERIMA / PARAF</th>
                            <th class="p-3.5 px-5 text-xs font-bold whitespace-nowrap text-right">AKSI</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="item in filtered" :key="item.id" class="border-b border-slate-100 dark:border-[#1f293d] hover:bg-slate-50 dark:hover:bg-[#162032]/70 transition-colors">
                            <td class="p-3.5 px-5 font-semibold text-slate-900 dark:text-slate-100 whitespace-nowrap font-mono">
                                {{ item.kode_distribusi }}
                            </td>
                            <td class="p-3.5 px-5 text-slate-600 dark:text-slate-400 whitespace-nowrap">
                                <div class="flex items-center gap-1.5">
                                    <Calendar class="w-4 h-4 text-slate-400" />
                                    {{ item.tanggal_distribusi }}
                                </div>
                            </td>
                            <td class="p-3.5 px-5">
                                <p class="font-semibold text-slate-900 dark:text-slate-100 m-0">{{ item.aset_nama }}</p>
                                <p class="text-[11px] text-slate-500 dark:text-slate-400 font-mono m-0">{{ item.aset_kode }}</p>
                            </td>
                            <td class="p-3.5 px-5 font-medium text-slate-700 dark:text-slate-300 whitespace-nowrap">{{ item.ke_ruangan }}</td>
                            <td class="p-3.5 px-5 font-bold text-slate-900 dark:text-slate-100 text-center">{{ item.jumlah }}</td>
                            <td class="p-3.5 px-5 whitespace-nowrap">
                                <p class="font-semibold text-slate-900 dark:text-slate-100 m-0">{{ item.nama_pihak_kedua }}</p>
                                <div class="mt-1 flex items-center gap-1.5">
                                    <button 
                                        type="button"
                                        @click="openTtdModal(item)"
                                        v-if="item.has_ttd"
                                        class="inline-flex items-center gap-1 text-[11px] font-semibold text-emerald-700 dark:text-emerald-400 bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800/50 px-2 py-0.5 rounded-md hover:bg-emerald-100 dark:hover:bg-emerald-900/40 transition cursor-pointer"
                                        title="Klik untuk melihat / mengubah tanda tangan digital"
                                    >
                                        <CheckCircle2 class="w-3 h-3 text-emerald-600" />
                                        <span>Sudah TTD</span>
                                    </button>
                                    <button 
                                        type="button"
                                        @click="openTtdModal(item)"
                                        v-else
                                        class="inline-flex items-center gap-1 text-[11px] font-semibold text-amber-700 dark:text-amber-400 bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800/50 px-2 py-0.5 rounded-md hover:bg-amber-100 dark:hover:bg-amber-900/40 transition cursor-pointer"
                                        title="Klik untuk menandatangani Berita Acara secara digital"
                                    >
                                        <PenTool class="w-3 h-3 text-amber-600" />
                                        <span>Belum TTD</span>
                                    </button>
                                </div>
                            </td>
                            <td class="p-3.5 px-5 text-right whitespace-nowrap">
                                <div class="inline-flex items-center justify-end gap-1.5">
                                    <!-- Aksi Bubuhi / Edit TTD -->
                                    <button 
                                        type="button" 
                                        @click="openTtdModal(item)" 
                                        title="Tanda Tangan / Paraf Digital Penerima" 
                                        class="inline-flex items-center justify-center w-8 h-8 rounded-lg bg-blue-50 dark:bg-blue-950/40 text-blue-600 dark:text-blue-400 border border-blue-200 dark:border-blue-800/50 hover:bg-blue-100 dark:hover:bg-blue-900/60 transition-colors cursor-pointer"
                                    >
                                        <PenTool class="w-4 h-4" />
                                    </button>

                                    <!-- Aksi Lihat Detail Distribusi -->
                                    <Link 
                                        :href="`/distribusi/${item.id}`" 
                                        title="Lihat Detail Distribusi" 
                                        class="inline-flex items-center justify-center w-8 h-8 rounded-lg bg-slate-100 dark:bg-[#162032] text-slate-600 dark:text-slate-300 border border-slate-200 dark:border-[#1f293d] hover:bg-slate-200 dark:hover:bg-[#1e293b] hover:text-[#499a13] transition-colors"
                                    >
                                        <Eye class="w-4 h-4" />
                                    </Link>

                                    <!-- Aksi Cetak BAST -->
                                    <button 
                                        type="button" 
                                        @click="handlePrintPreview(item.id)" 
                                        title="Cetak BAST" 
                                        class="inline-flex items-center justify-center w-8 h-8 rounded-lg bg-emerald-50 dark:bg-emerald-950/40 text-[#499a13] border border-emerald-200 dark:border-emerald-800/50 hover:bg-emerald-100 dark:hover:bg-emerald-900/60 transition-colors cursor-pointer"
                                    >
                                        <Printer class="w-4 h-4" />
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <tr v-if="filtered.length === 0">
                            <td colspan="7" class="p-10 px-5 text-center">
                                <div class="inline-flex items-center justify-center w-14 h-14 rounded-full bg-slate-100 dark:bg-[#162032] mb-3">
                                    <Truck class="w-7 h-7 text-slate-400" />
                                </div>
                                <p class="font-semibold text-sm text-slate-600 dark:text-slate-300 mb-1">Belum ada data distribusi</p>
                                <p class="text-xs text-slate-400 dark:text-slate-500 m-0">Data aset yang didistribusikan akan muncul di sini.</p>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            
            <div class="p-3.5 sm:px-5 bg-slate-50 dark:bg-[#111827] border-t border-slate-100 dark:border-[#1f293d] flex items-center justify-between transition-colors">
                <p class="text-xs text-slate-400 dark:text-slate-500 m-0">Menampilkan <strong class="text-slate-700 dark:text-slate-200">{{ filtered.length }}</strong> data distribusi</p>
            </div>
        </div>

        <!-- MODAL TANDA TANGAN DIGITAL PENERIMA DISTRIBUSI -->
        <Modal :show="showTtdModal" @close="closeTtdModal" max-width="md">
            <div class="p-4 px-6 border-b border-slate-100 dark:border-[#1f293d] flex items-center justify-between bg-white dark:bg-[#111827]">
                <div class="flex items-center gap-2.5">
                    <div class="w-9 h-9 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 flex items-center justify-center text-[#499a13]">
                        <PenTool class="w-4 h-4" />
                    </div>
                    <div>
                        <h3 class="text-sm font-extrabold text-slate-900 dark:text-slate-100 m-0">Tanda Tangan Digital Penerima</h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400 m-0">Berita Acara Serah Terima (BAST) Distribusi</p>
                    </div>
                </div>
                <button @click="closeTtdModal" class="text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 p-1 rounded-lg transition cursor-pointer">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" /></svg>
                </button>
            </div>

            <div class="p-5 bg-slate-50 dark:bg-[#162032]" v-if="ttdTargetItem">
                <div class="mb-3.5 p-3 rounded-xl bg-white dark:bg-[#111827] border border-slate-200 dark:border-[#1f293d] text-xs text-slate-700 dark:text-slate-300 space-y-1.5 shadow-2xs">
                    <div class="flex items-center justify-between">
                        <span class="text-slate-400">Penerima (Pihak Kedua):</span>
                        <strong class="text-slate-900 dark:text-slate-100 text-[13px]">{{ ttdTargetItem.nama_pihak_kedua }}</strong>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-slate-400">Ruangan Tujuan:</span>
                        <span class="font-semibold text-emerald-700 dark:text-emerald-400">{{ ttdTargetItem.ke_ruangan }}</span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-slate-400">Kode Distribusi:</span>
                        <span class="font-mono font-bold text-slate-800 dark:text-slate-200">{{ ttdTargetItem.kode_distribusi }}</span>
                    </div>
                </div>

                <SignaturePad
                    v-model="ttdValue"
                    :height="160"
                    placeholder="Tanda tangani di sini (Layar Sentuh / Stylus / Mouse)..."
                />
            </div>

            <div class="p-4 px-6 bg-white dark:bg-[#111827] border-t border-slate-100 dark:border-[#1f293d] flex justify-end items-center gap-2.5">
                <button
                    type="button"
                    @click="closeTtdModal"
                    class="px-4 py-2 rounded-xl border border-slate-200 dark:border-[#1f293d] text-xs font-bold text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-[#1e293b] transition cursor-pointer"
                >
                    Batal
                </button>
                <button
                    type="button"
                    @click="submitTtd"
                    :disabled="isSavingTtd"
                    class="px-5 py-2 rounded-xl bg-[#499a13] hover:bg-[#3d8210] text-xs font-bold text-white shadow-sm transition disabled:opacity-50 cursor-pointer flex items-center gap-2"
                >
                    <span v-if="isSavingTtd">Menyimpan...</span>
                    <span v-else>Simpan TTD Digital</span>
                </button>
            </div>
        </Modal>
    </AuthenticatedLayout>
</template>
