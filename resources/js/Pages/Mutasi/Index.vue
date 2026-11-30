<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import Modal from '@/Components/Modal.vue';
import SignaturePad from '@/Components/SignaturePad.vue';
import ConfirmModal from '@/Components/ConfirmModal.vue';
import { useToast } from '@/Composables/useToast';
import { Head, Link, router } from '@inertiajs/vue3';
import { ref, computed } from 'vue';
import { 
    Search, Plus, Trash2, Box, Calendar, Eye, Pencil, FileText, 
    Clock, CheckCircle2, XCircle, Printer, PenTool, Check 
} from 'lucide-vue-next';

const { addToast } = useToast();

const props = defineProps({
    mutasi: Array
});

const search = ref('');
const filterStatus = ref('semua');

const filtered = computed(() => {
    const q = search.value.toLowerCase();
    return (props.mutasi || []).filter(m => {
        const matchSearch = 
            (m.aset_nama || '').toLowerCase().includes(q) || 
            (m.kode_mutasi || '').toLowerCase().includes(q) || 
            (m.aset_kode || '').toLowerCase().includes(q) ||
            (m.dari_ruangan || '').toLowerCase().includes(q) ||
            (m.ke_ruangan || '').toLowerCase().includes(q);

        const matchStatus = filterStatus.value === 'semua' || m.status === filterStatus.value;

        return matchSearch && matchStatus;
    });
});

const showConfirmModal = ref(false);
const itemToDelete = ref(null);

function hapus(id) {
    itemToDelete.value = id;
    showConfirmModal.value = true;
}

function processHapus() {
    if (itemToDelete.value) {
        router.delete(`/mutasi/${itemToDelete.value}`);
        itemToDelete.value = null;
        showConfirmModal.value = false;
    }
}

function handleExportPdf() {
    window.open('/mutasi/export-pdf', '_blank');
}

// Buka Print Preview Berita Acara Serah Terima (BAST) Mutasi
function handlePrintBast(id) {
    let iframe = document.getElementById('print-bast-mutasi-frame');
    if (!iframe) {
        iframe = document.createElement('iframe');
        iframe.id = 'print-bast-mutasi-frame';
        iframe.style.position = 'fixed';
        iframe.style.right = '0';
        iframe.style.bottom = '0';
        iframe.style.width = '0';
        iframe.style.height = '0';
        iframe.style.border = '0';
        document.body.appendChild(iframe);

        iframe.onload = function() {
            try {
                iframe.contentWindow.focus();
                iframe.contentWindow.print();
            } catch (err) {
                console.error('Gagal mencetak BAST mutasi:', err);
                window.open(iframe.src, '_blank');
            }
        };
    }
    iframe.src = `/mutasi/${id}/print?t=${Date.now()}`;
}

// Modal Tanda Tangan Digital Mutasi Aset
const showTtdModal = ref(false);
const ttdTargetItem = ref(null);
const ttdTipe = ref('sebelumnya'); // 'sebelumnya' | 'baru'
const ttdValue = ref('');
const isSavingTtd = ref(false);

function openTtdModal(item, tipe = 'sebelumnya') {
    ttdTargetItem.value = item;
    ttdTipe.value = tipe;
    ttdValue.value = tipe === 'sebelumnya' ? (item.ttd_pj_sebelumnya || '') : (item.ttd_pj_baru || '');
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

    router.post(`/mutasi/${ttdTargetItem.value.id}/ttd`, {
        tipe: ttdTipe.value,
        ttd: ttdValue.value
    }, {
        preserveScroll: true,
        onSuccess: () => {
            isSavingTtd.value = false;
            if (ttdTargetItem.value) {
                if (ttdTipe.value === 'sebelumnya') {
                    ttdTargetItem.value.ttd_pj_sebelumnya = ttdValue.value;
                    ttdTargetItem.value.has_ttd_sebelumnya = !!ttdValue.value;
                } else {
                    ttdTargetItem.value.ttd_pj_baru = ttdValue.value;
                    ttdTargetItem.value.has_ttd_baru = !!ttdValue.value;
                }
            }
            closeTtdModal();
            addToast('Tanda tangan digital berhasil disimpan!', 'success');
        },
        onError: () => {
            isSavingTtd.value = false;
            addToast('Gagal menyimpan tanda tangan digital.', 'error');
        }
    });
}
</script>

<template>
    <Head title="Mutasi Aset" />
    <AuthenticatedLayout page-title="Mutasi Aset">

        <div class="flex items-center justify-between mb-6 flex-wrap gap-3">
            <div>
                <h2 class="text-xl font-extrabold text-slate-900 dark:text-slate-100 mb-0.5">Mutasi Aset</h2>
                <p class="text-[13px] text-slate-500 dark:text-slate-400">Kelola riwayat perpindahan aset dan penanggung jawab.</p>
            </div>
            
            <div class="flex items-center gap-2.5">
                <button @click="handleExportPdf"
                    class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] hover:bg-slate-50 dark:hover:bg-[#1e293b] text-slate-700 dark:text-slate-200 font-semibold text-[13px] transition-colors shadow-sm cursor-pointer">
                    <FileText class="w-4 h-4 text-rose-500" />
                    Export PDF
                </button>
                <Link href="/mutasi/create"
                    class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-[#499a13] hover:bg-[#3d8210] text-[13px] font-bold text-white no-underline shadow-md shadow-emerald-900/10 transition-colors">
                    <Plus class="w-4 h-4" stroke-width="2.5" />
                    Catat Mutasi
                </Link>
            </div>
        </div>

        <div class="bg-white dark:bg-[#111827] rounded-2xl border border-slate-200 dark:border-[#1f293d] shadow-sm overflow-hidden transition-colors">
            <!-- Filter Bar -->
            <div class="p-4 sm:px-5 border-b border-slate-100 dark:border-[#1f293d] flex items-center justify-between flex-wrap gap-3">
                <div class="flex-1 max-w-[320px] relative">
                    <Search class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" />
                    <input v-model="search" type="text" placeholder="Cari aset, kode, atau ruangan..."
                        class="w-full py-2 pl-9 pr-3 rounded-lg border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] text-[13px] text-slate-800 dark:text-slate-100 placeholder-slate-400 dark:placeholder-slate-500 outline-none focus:border-[#499a13] dark:focus:border-[#499a13] transition-colors" />
                </div>

                <div class="flex items-center gap-2">
                    <button 
                        type="button" 
                        @click="filterStatus = 'semua'"
                        class="px-3 py-1.5 rounded-lg text-xs font-bold transition cursor-pointer border"
                        :class="filterStatus === 'semua' 
                            ? 'bg-[#499a13] text-white border-[#499a13]' 
                            : 'bg-white dark:bg-[#162032] text-slate-600 dark:text-slate-300 border-slate-200 dark:border-[#1f293d] hover:bg-slate-50'"
                    >
                        Semua
                    </button>
                    <button 
                        type="button" 
                        @click="filterStatus = 'menunggu'"
                        class="px-3 py-1.5 rounded-lg text-xs font-bold transition cursor-pointer border"
                        :class="filterStatus === 'menunggu' 
                            ? 'bg-amber-600 text-white border-amber-600' 
                            : 'bg-white dark:bg-[#162032] text-slate-600 dark:text-slate-300 border-slate-200 dark:border-[#1f293d] hover:bg-slate-50'"
                    >
                        Menunggu Persetujuan
                    </button>
                    <button 
                        type="button" 
                        @click="filterStatus = 'selesai'"
                        class="px-3 py-1.5 rounded-lg text-xs font-bold transition cursor-pointer border"
                        :class="filterStatus === 'selesai' 
                            ? 'bg-emerald-600 text-white border-emerald-600' 
                            : 'bg-white dark:bg-[#162032] text-slate-600 dark:text-slate-300 border-slate-200 dark:border-[#1f293d] hover:bg-slate-50'"
                    >
                        Selesai
                    </button>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full border-collapse text-[13px]">
                    <thead>
                        <tr class="bg-slate-50 dark:bg-[#162032] border-b border-slate-200 dark:border-[#1f293d] text-slate-500 dark:text-slate-400">
                            <th class="p-3 px-4 text-left text-[11px] font-bold tracking-wider">KODE & TANGGAL</th>
                            <th class="p-3 px-4 text-left text-[11px] font-bold tracking-wider">ASET MODAL</th>
                            <th class="p-3 px-4 text-left text-[11px] font-bold tracking-wider">LOKASI & PJ ASAL</th>
                            <th class="p-3 px-4 text-left text-[11px] font-bold tracking-wider">LOKASI & PJ BARU</th>
                            <th class="p-3 px-4 text-center text-[11px] font-bold tracking-wider">STATUS</th>
                            <th class="p-3 px-4 text-center text-[11px] font-bold tracking-wider">AKSI</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="m in filtered" :key="m.id" class="border-b border-slate-100 dark:border-[#1f293d] hover:bg-slate-50 dark:hover:bg-[#162032]/70 transition-colors">
                            <td class="p-3 px-4">
                                <span class="font-mono text-xs font-bold text-blue-600 dark:text-blue-400 bg-blue-50 dark:bg-blue-950/40 border border-blue-200 dark:border-blue-800/50 px-2 py-0.5 rounded-md inline-block">{{ m.kode_mutasi }}</span>
                                <div class="flex items-center gap-1 mt-1 text-slate-500 dark:text-slate-400 text-[11px]">
                                    <Calendar class="w-3.5 h-3.5" />
                                    <span>{{ m.tanggal_mutasi }}</span>
                                </div>
                            </td>
                            <td class="p-3 px-4">
                                <div class="flex items-center gap-1.5 flex-wrap">
                                    <p class="font-bold text-slate-900 dark:text-slate-100 m-0">{{ m.aset_nama }}</p>
                                    <span v-if="m.total_items > 1" class="text-[10px] font-bold px-1.5 py-0.5 rounded-md bg-emerald-50 dark:bg-emerald-950/50 text-[#499a13] border border-emerald-200 dark:border-emerald-800/60">
                                        {{ m.total_items }} Unit
                                    </span>
                                </div>
                                <p class="text-[11px] font-mono text-slate-500 dark:text-slate-400 m-0 mt-0.5 truncate max-w-[220px]">{{ m.aset_kode }}</p>
                            </td>
                            <td class="p-3 px-4">
                                <p class="font-semibold text-slate-700 dark:text-slate-300 m-0 mb-0.5">{{ m.dari_ruangan }}</p>
                                <div class="flex items-center gap-1.5 flex-wrap">
                                    <p class="text-[11px] text-slate-400 dark:text-slate-500 m-0">PJ: {{ m.pj_sebelumnya || '-' }}</p>
                                    <button 
                                        type="button" 
                                        @click="openTtdModal(m, 'sebelumnya')"
                                        :class="m.has_ttd_sebelumnya 
                                            ? 'text-emerald-700 dark:text-emerald-400 bg-emerald-50 dark:bg-emerald-950/40 border-emerald-200 dark:border-emerald-800/50 hover:bg-emerald-100 dark:hover:bg-emerald-900/40' 
                                            : 'text-amber-700 dark:text-amber-400 bg-amber-50 dark:bg-amber-950/40 border-amber-200 dark:border-amber-800/50 hover:bg-amber-100 dark:hover:bg-amber-900/40'"
                                        class="inline-flex items-center gap-1 text-[11px] font-semibold border px-2 py-0.5 rounded-md transition cursor-pointer"
                                        :title="m.has_ttd_sebelumnya ? 'TTD Digital PJ Sebelumnya terpasang (klik untuk ubah)' : 'Klik untuk membubuhi TTD Digital PJ Sebelumnya'">
                                        <CheckCircle2 v-if="m.has_ttd_sebelumnya" class="w-3 h-3 text-emerald-600" />
                                        <PenTool v-else class="w-3 h-3 text-amber-600" />
                                        <span>{{ m.has_ttd_sebelumnya ? 'Sudah TTD' : 'Belum TTD' }}</span>
                                    </button>
                                </div>
                            </td>
                            <td class="p-3 px-4">
                                <p class="font-semibold text-emerald-600 dark:text-emerald-400 m-0 mb-0.5">{{ m.ke_ruangan }}</p>
                                <div class="flex items-center gap-1.5 flex-wrap">
                                    <p class="text-[11px] text-slate-400 dark:text-slate-500 m-0">PJ: {{ m.pj_baru || '-' }}</p>
                                    <button 
                                        type="button" 
                                        @click="openTtdModal(m, 'baru')"
                                        :class="m.has_ttd_baru 
                                            ? 'text-emerald-700 dark:text-emerald-400 bg-emerald-50 dark:bg-emerald-950/40 border-emerald-200 dark:border-emerald-800/50 hover:bg-emerald-100 dark:hover:bg-emerald-900/40' 
                                            : 'text-amber-700 dark:text-amber-400 bg-amber-50 dark:bg-amber-950/40 border-amber-200 dark:border-amber-800/50 hover:bg-amber-100 dark:hover:bg-amber-900/40'"
                                        class="inline-flex items-center gap-1 text-[11px] font-semibold border px-2 py-0.5 rounded-md transition cursor-pointer"
                                        :title="m.has_ttd_baru ? 'TTD Digital PJ Baru terpasang (klik untuk ubah)' : 'Klik untuk membubuhi TTD Digital PJ Baru'">
                                        <CheckCircle2 v-if="m.has_ttd_baru" class="w-3 h-3 text-emerald-600" />
                                        <PenTool v-else class="w-3 h-3 text-amber-600" />
                                        <span>{{ m.has_ttd_baru ? 'Sudah TTD' : 'Belum TTD' }}</span>
                                    </button>
                                </div>
                            </td>
                            <td class="p-3 px-4 text-center">
                                <span v-if="m.status === 'menunggu'" 
                                    class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-semibold bg-amber-50 dark:bg-amber-950/40 text-amber-700 dark:text-amber-400 border border-amber-200 dark:border-amber-800/50">
                                    <Clock class="w-3 h-3" />
                                    Menunggu
                                </span>
                                <span v-else-if="m.status === 'ditolak'" 
                                    class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-semibold bg-rose-50 dark:bg-rose-950/40 text-rose-700 dark:text-rose-400 border border-rose-200 dark:border-rose-800/50">
                                    <XCircle class="w-3 h-3" />
                                    Ditolak
                                </span>
                                <span v-else 
                                    class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-semibold bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-800/50">
                                    <CheckCircle2 class="w-3 h-3" />
                                    Selesai
                                </span>
                            </td>
                            <td class="p-3 px-4 text-center">
                                <div class="inline-flex items-center gap-1.5 justify-center">
                                    <!-- Aksi Bubuhi / Edit TTD (Sama seperti Distribusi) -->
                                    <button 
                                        type="button" 
                                        @click="openTtdModal(m, m.has_ttd_sebelumnya ? 'baru' : 'sebelumnya')" 
                                        title="Tanda Tangan Digital BAST Mutasi" 
                                        class="w-8 h-8 rounded-lg bg-blue-50 dark:bg-blue-950/40 text-blue-600 dark:text-blue-400 border border-blue-200 dark:border-blue-800/50 hover:bg-blue-100 dark:hover:bg-blue-900/60 inline-flex items-center justify-center transition-colors cursor-pointer"
                                    >
                                        <PenTool class="w-4 h-4" />
                                    </button>
                                    <button @click="handlePrintBast(m.id)" title="Cetak Berita Acara (BAST) Mutasi"
                                        class="w-8 h-8 rounded-lg bg-emerald-50 dark:bg-emerald-950/40 hover:bg-emerald-100 dark:hover:bg-emerald-900/50 text-[#499a13] dark:text-emerald-400 border border-emerald-200 dark:border-emerald-800/60 inline-flex items-center justify-center transition-colors cursor-pointer">
                                        <Printer class="w-4 h-4" />
                                    </button>
                                    <Link :href="`/mutasi/${m.id}`" title="Lihat Detail"
                                        class="w-8 h-8 rounded-lg bg-slate-100 dark:bg-[#162032] hover:bg-blue-50 dark:hover:bg-blue-950/40 text-blue-600 dark:text-blue-400 border border-slate-200 dark:border-[#1f293d] inline-flex items-center justify-center transition-colors">
                                        <Eye class="w-4 h-4" />
                                    </Link>
                                    <Link :href="`/mutasi/${m.id}/edit`" title="Edit Mutasi"
                                        class="w-8 h-8 rounded-lg bg-slate-100 dark:bg-[#162032] hover:bg-amber-50 dark:hover:bg-amber-950/40 text-amber-600 dark:text-amber-400 border border-slate-200 dark:border-[#1f293d] inline-flex items-center justify-center transition-colors">
                                        <Pencil class="w-4 h-4" />
                                    </Link>
                                    <button @click="hapus(m.id)" title="Hapus Riwayat"
                                        class="w-8 h-8 rounded-lg bg-slate-100 dark:bg-[#162032] hover:bg-rose-50 dark:hover:bg-rose-950/40 text-rose-500 dark:text-rose-400 border border-slate-200 dark:border-[#1f293d] inline-flex items-center justify-center transition-colors cursor-pointer">
                                        <Trash2 class="w-4 h-4" />
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <tr v-if="filtered.length === 0">
                            <td colspan="6" class="p-14 text-center text-slate-400 dark:text-slate-500">
                                <Box class="w-10 h-10 text-slate-300 dark:text-slate-600 mx-auto mb-3" />
                                <p class="font-semibold text-sm text-slate-600 dark:text-slate-300 mb-0">Tidak ada data mutasi</p>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <ConfirmModal 
            :show="showConfirmModal" 
            title="Hapus Riwayat Mutasi" 
            message="Yakin ingin menghapus riwayat mutasi ini? Ini tidak akan mengembalikan aset ke lokasi sebelumnya." 
            @close="showConfirmModal = false; itemToDelete = null" 
            @confirm="processHapus" 
        />

        <!-- MODAL TANDA TANGAN DIGITAL MUTASI ASET -->
        <Modal :show="showTtdModal" @close="closeTtdModal" max-width="md">
            <div class="p-5 border-b border-slate-100 dark:border-[#1f293d] flex items-center justify-between">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-lg bg-emerald-50 dark:bg-emerald-950/50 flex items-center justify-center text-[#499a13]">
                        <PenTool class="w-4 h-4" />
                    </div>
                    <div>
                        <h3 class="text-sm font-bold text-slate-900 dark:text-slate-100 m-0">
                            Tanda Tangan Digital BAST Mutasi
                        </h3>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400 m-0">
                            {{ ttdTipe === 'sebelumnya' ? 'Penanggung Jawab Sebelumnya (Ruangan Asal)' : 'Penanggung Jawab Baru (Ruangan Tujuan)' }}
                        </p>
                    </div>
                </div>
                <button @click="closeTtdModal" class="text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 p-1 rounded-lg transition cursor-pointer">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" /></svg>
                </button>
            </div>

            <div class="p-5 bg-slate-50 dark:bg-[#162032]" v-if="ttdTargetItem">
                <!-- Info Pihak & Mutasi -->
                <div class="mb-3.5 p-3 rounded-xl bg-white dark:bg-[#111827] border border-slate-200 dark:border-[#1f293d] text-xs text-slate-700 dark:text-slate-300 space-y-1.5 shadow-2xs">
                    <div class="flex items-center justify-between">
                        <span class="text-slate-400">Kode Mutasi:</span>
                        <span class="font-mono font-bold text-slate-800 dark:text-slate-200">{{ ttdTargetItem.kode_mutasi }}</span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-slate-400">Peran Penandatangan:</span>
                        <strong class="text-emerald-700 dark:text-emerald-400 font-bold">
                            {{ ttdTipe === 'sebelumnya' ? 'PJ Asal (Yang Menyerahkan)' : 'PJ Baru (Yang Menerima)' }}
                        </strong>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-slate-400">Nama Penanggung Jawab:</span>
                        <strong class="text-slate-900 dark:text-slate-100 text-[13px]">
                            {{ ttdTipe === 'sebelumnya' ? (ttdTargetItem.pj_sebelumnya || '-') : (ttdTargetItem.pj_baru || '-') }}
                        </strong>
                    </div>
                </div>

                <!-- Pilihan Tipe Signer jika ingin berganti -->
                <div class="flex gap-2 mb-3">
                    <button type="button" @click="ttdTipe = 'sebelumnya'; ttdValue = ttdTargetItem.ttd_pj_sebelumnya || ''"
                        class="flex-1 py-1.5 px-2 rounded-lg text-xs font-bold border transition cursor-pointer"
                        :class="ttdTipe === 'sebelumnya' ? 'bg-[#499a13] text-white border-[#499a13]' : 'bg-white dark:bg-[#111827] text-slate-600 dark:text-slate-300 border-slate-200 dark:border-[#1f293d]'">
                        PJ Sebelumnya
                    </button>
                    <button type="button" @click="ttdTipe = 'baru'; ttdValue = ttdTargetItem.ttd_pj_baru || ''"
                        class="flex-1 py-1.5 px-2 rounded-lg text-xs font-bold border transition cursor-pointer"
                        :class="ttdTipe === 'baru' ? 'bg-[#499a13] text-white border-[#499a13]' : 'bg-white dark:bg-[#111827] text-slate-600 dark:text-slate-300 border-slate-200 dark:border-[#1f293d]'">
                        PJ Baru
                    </button>
                </div>

                <SignaturePad
                    v-model="ttdValue"
                    :height="160"
                    placeholder="Tanda tangani di sini (Layar Sentuh / Stylus / Mouse)..."
                />
            </div>

            <div class="p-4 border-t border-slate-100 dark:border-[#1f293d] flex items-center justify-end gap-2 bg-white dark:bg-[#111827]">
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
