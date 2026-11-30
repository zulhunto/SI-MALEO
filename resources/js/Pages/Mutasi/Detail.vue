<script setup>
import { ref } from 'vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import Modal from '@/Components/Modal.vue';
import SignaturePad from '@/Components/SignaturePad.vue';
import { useToast } from '@/Composables/useToast';
import { Head, Link, router } from '@inertiajs/vue3';
import { 
    ArrowLeft, 
    Pencil, 
    FileText, 
    Building2, 
    User, 
    Calendar, 
    Box, 
    ArrowRight, 
    ArrowDown,
    Clock, 
    CheckCircle2, 
    XCircle,
    AlertCircle,
    ShieldCheck,
    Check,
    X,
    Layers,
    Tag,
    Info,
    Printer,
    PenTool
} from 'lucide-vue-next';

const { addToast } = useToast();

const props = defineProps({
    mutasi: {
        type: Object,
        required: true
    }
});

const showRejectModal = ref(false);
const rejectNote = ref('');
const isSubmitting = ref(false);

const handleExportPdf = () => {
    window.open('/mutasi/export-pdf', '_blank');
};

const handlePrintBast = () => {
    let iframe = document.getElementById('print-bast-mutasi-detail-frame');
    if (!iframe) {
        iframe = document.createElement('iframe');
        iframe.id = 'print-bast-mutasi-detail-frame';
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
    iframe.src = `/mutasi/${props.mutasi.id}/print?t=${Date.now()}`;
};

// Modal Tanda Tangan Digital BAST
const showTtdModal = ref(false);
const ttdTipe = ref('sebelumnya'); // 'sebelumnya' | 'baru'
const ttdValue = ref('');
const isSavingTtd = ref(false);

function openTtdModal(tipe = 'sebelumnya') {
    ttdTipe.value = tipe;
    ttdValue.value = tipe === 'sebelumnya' 
        ? (props.mutasi.ttd_penanggung_jawab_sebelumnya || '') 
        : (props.mutasi.ttd_penanggung_jawab_baru || '');
    showTtdModal.value = true;
}

function closeTtdModal() {
    showTtdModal.value = false;
    ttdValue.value = '';
}

function submitTtd() {
    isSavingTtd.value = true;

    router.post(`/mutasi/${props.mutasi.id}/ttd`, {
        tipe: ttdTipe.value,
        ttd: ttdValue.value
    }, {
        preserveScroll: true,
        onSuccess: () => {
            isSavingTtd.value = false;
            if (ttdTipe.value === 'sebelumnya') {
                props.mutasi.ttd_penanggung_jawab_sebelumnya = ttdValue.value;
                props.mutasi.has_ttd_sebelumnya = !!ttdValue.value;
            } else {
                props.mutasi.ttd_penanggung_jawab_baru = ttdValue.value;
                props.mutasi.has_ttd_baru = !!ttdValue.value;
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

const handleApprove = () => {
    if (confirm(`Apakah Anda yakin ingin menyetujui mutasi ini? Seluruh aset (${props.mutasi.total_items || (props.mutasi.items ? props.mutasi.items.length : 1)} unit) akan resmi dipindahkan ke ${props.mutasi.ke_ruangan?.nama_ruangan || 'ruangan tujuan'}.`)) {
        isSubmitting.value = true;
        router.post(`/mutasi/${props.mutasi.id}/approve`, {}, {
            preserveScroll: true,
            onFinish: () => { isSubmitting.value = false; }
        });
    }
};

const handleReject = () => {
    if (!rejectNote.value.trim()) {
        alert('Mohon cantumkan alasan atau catatan penolakan mutasi.');
        return;
    }
    isSubmitting.value = true;
    router.post(`/mutasi/${props.mutasi.id}/reject`, { catatan: rejectNote.value }, {
        preserveScroll: true,
        onSuccess: () => {
            showRejectModal.value = false;
            rejectNote.value = '';
        },
        onFinish: () => {
            isSubmitting.value = false;
        }
    });
};
</script>

<template>
    <Head :title="`Detail Mutasi - ${mutasi.kode_mutasi}`" />
    <AuthenticatedLayout page-title="Detail Mutasi Aset">
        
        <!-- Header Halaman -->
        <div class="flex items-center justify-between mb-6 flex-wrap gap-4">
            <div class="flex items-center gap-3">
                <Link href="/mutasi" 
                    class="w-10 h-10 rounded-xl border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] hover:bg-slate-50 dark:hover:bg-[#1f293d] flex items-center justify-center text-slate-600 dark:text-slate-300 no-underline transition-colors shadow-sm shrink-0"
                    title="Kembali ke Daftar Mutasi">
                    <ArrowLeft class="w-4 h-4" />
                </Link>
                <div>
                    <div class="flex items-center gap-2.5 flex-wrap">
                        <h2 class="text-xl font-extrabold text-slate-900 dark:text-slate-100 m-0">
                            Detail Mutasi Aset
                        </h2>
                        <span class="font-mono text-xs font-bold text-slate-600 dark:text-slate-300 bg-slate-100 dark:bg-[#1e293b] border border-slate-200 dark:border-[#2b3952] px-2.5 py-0.5 rounded-lg">
                            {{ mutasi.kode_mutasi }}
                        </span>
                        
                        <!-- Status Badge -->
                        <span v-if="mutasi.status === 'selesai'" 
                            class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-800/50">
                            <CheckCircle2 class="w-3.5 h-3.5" />
                            Selesai (Disetujui)
                        </span>
                        <span v-else-if="mutasi.status === 'ditolak'" 
                            class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-rose-50 dark:bg-rose-950/40 text-rose-700 dark:text-rose-400 border border-rose-200 dark:border-rose-800/50">
                            <XCircle class="w-3.5 h-3.5" />
                            Ditolak
                        </span>
                        <span v-else 
                            class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-amber-50 dark:bg-amber-950/40 text-amber-700 dark:text-amber-400 border border-amber-200 dark:border-amber-800/50">
                            <Clock class="w-3.5 h-3.5" />
                            Menunggu Persetujuan
                        </span>
                    </div>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-1 mb-0">
                        Pencatatan perpindahan unit aset antar ruangan dan pembaruan penanggung jawab.
                    </p>
                </div>
            </div>

            <!-- Tombol Aksi Header -->
            <div class="flex items-center gap-2 flex-wrap">
                <!-- Action Buttons for Approver (Waka / Sarpras / Admin) -->
                <template v-if="mutasi.can_approve">
                    <button @click="showRejectModal = true" :disabled="isSubmitting"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl border border-rose-200 dark:border-rose-900/60 bg-rose-50 dark:bg-rose-950/30 text-rose-700 dark:text-rose-400 hover:bg-rose-100 text-[13px] font-bold transition-colors cursor-pointer disabled:opacity-50">
                        <X class="w-4 h-4" />
                        Tolak
                    </button>
                    <button @click="handleApprove" :disabled="isSubmitting"
                        class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-[#499a13] hover:bg-[#3d8210] text-white text-[13px] font-bold shadow-md shadow-emerald-900/10 transition-colors cursor-pointer disabled:opacity-50">
                        <Check class="w-4 h-4 stroke-[2.5]" />
                        Setujui Mutasi
                    </button>
                </template>

                <!-- Tombol Tanda Tangan Digital BAST (Sama seperti Distribusi) -->
                <button 
                    type="button" 
                    @click="openTtdModal(mutasi.has_ttd_sebelumnya ? 'baru' : 'sebelumnya')"
                    class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl bg-blue-50 dark:bg-blue-950/40 text-blue-600 dark:text-blue-400 border border-blue-200 dark:border-blue-800/50 hover:bg-blue-100 dark:hover:bg-blue-900/60 font-bold text-xs transition-colors shadow-2xs cursor-pointer"
                    title="Tanda Tangan Digital BAST Mutasi"
                >
                    <PenTool class="w-4 h-4" />
                    <span>{{ (mutasi.has_ttd_sebelumnya || mutasi.has_ttd_baru) ? 'Ubah TTD BAST' : 'Tanda Tangan BAST' }}</span>
                </button>

                <button 
                    type="button" 
                    @click="handlePrintBast"
                    class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 text-[#499a13] border border-emerald-200 dark:border-emerald-800/50 hover:bg-emerald-100 dark:hover:bg-emerald-900/60 font-bold text-xs transition-colors shadow-2xs cursor-pointer"
                    title="Cetak Berita Acara Serah Terima Mutasi Aset"
                >
                    <Printer class="w-4 h-4" />
                    <span>Cetak BAST</span>
                </button>

                <a 
                    :href="`/mutasi/${mutasi.id}/export-bast`" 
                    target="_blank"
                    class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] hover:bg-slate-50 dark:hover:bg-[#1e293b] text-slate-700 dark:text-slate-200 font-semibold text-xs transition-colors shadow-2xs no-underline"
                    title="Unduh Berita Acara (BAST) Format PDF"
                >
                    <FileText class="w-4 h-4 text-[#499a13]" />
                    <span>BAST PDF</span>
                </a>

                <button @click="handleExportPdf"
                    class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] hover:bg-slate-50 dark:hover:bg-[#1e293b] text-slate-700 dark:text-slate-200 font-semibold text-[13px] transition-colors shadow-sm cursor-pointer">
                    <FileText class="w-4 h-4 text-rose-500" />
                    Export PDF
                </button>
                <Link v-if="mutasi.status !== 'selesai' && mutasi.status !== 'ditolak'" :href="`/mutasi/${mutasi.id}/edit`"
                    class="inline-flex items-center gap-2 px-4 py-2 rounded-xl border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] hover:bg-slate-50 dark:hover:bg-[#1e293b] text-slate-700 dark:text-slate-200 text-[13px] font-bold no-underline shadow-sm transition-colors">
                    <Pencil class="w-4 h-4 text-slate-500" />
                    Edit
                </Link>
            </div>
        </div>

        <!-- Banner Info Status Verifikasi -->
        <div v-if="mutasi.status === 'menunggu'" 
            class="mb-6 p-4 rounded-2xl bg-amber-50/80 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-800/60 flex items-start gap-3.5 transition-colors">
            <div class="w-9 h-9 rounded-xl bg-amber-100 dark:bg-amber-900/60 flex items-center justify-center text-amber-700 dark:text-amber-400 shrink-0 mt-0.5">
                <Clock class="w-5 h-5" />
            </div>
            <div class="flex-1 text-xs">
                <h4 class="text-sm font-bold text-amber-900 dark:text-amber-200 m-0 mb-1">
                    Menunggu Persetujuan Waka Sarpras / Admin
                </h4>
                <p class="text-amber-800/90 dark:text-amber-300/90 m-0 leading-relaxed">
                    Pengajuan mutasi untuk <strong>{{ mutasi.total_items || (mutasi.items ? mutasi.items.length : 1) }} unit aset</strong> ini belum disetujui. Posisi master aset di sistem belum dipindahkan ke ruangan baru sampai permohonan disetujui secara resmi.
                </p>
            </div>
        </div>

        <div v-else-if="mutasi.status === 'ditolak'" 
            class="mb-6 p-4 rounded-2xl bg-rose-50/80 dark:bg-rose-950/30 border border-rose-200 dark:border-rose-800/60 flex items-start gap-3.5 transition-colors">
            <div class="w-9 h-9 rounded-xl bg-rose-100 dark:bg-rose-900/60 flex items-center justify-center text-rose-700 dark:text-rose-400 shrink-0 mt-0.5">
                <XCircle class="w-5 h-5" />
            </div>
            <div class="flex-1 text-xs">
                <h4 class="text-sm font-bold text-rose-900 dark:text-rose-200 m-0 mb-1">
                    Pengajuan Mutasi Ditolak
                </h4>
                <p class="text-rose-800/90 dark:text-rose-300/90 m-0 leading-relaxed">
                    {{ mutasi.catatan ? `Alasan penolakan: "${mutasi.catatan}"` : 'Pengajuan mutasi tidak disetujui oleh pihak berwenang.' }}
                </p>
            </div>
        </div>

        <div v-else-if="mutasi.status === 'selesai' && mutasi.penyetuju" 
            class="mb-6 p-4 rounded-2xl bg-emerald-50/70 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-800/60 flex items-center gap-3.5 transition-colors">
            <div class="w-9 h-9 rounded-xl bg-emerald-100 dark:bg-emerald-900/60 flex items-center justify-center text-emerald-700 dark:text-emerald-400 shrink-0">
                <ShieldCheck class="w-5 h-5" />
            </div>
            <div class="flex-1 text-xs">
                <p class="text-emerald-900 dark:text-emerald-200 m-0 font-medium">
                    Mutasi telah diverifikasi dan disetujui oleh <strong>{{ mutasi.penyetuju.name }}</strong> ({{ mutasi.penyetuju.role ? mutasi.penyetuju.role.toUpperCase() : 'WAKA/SARPRAS' }}). Seluruh aset telah resmi tercatat di <strong>{{ mutasi.ke_ruangan?.nama_ruangan || 'ruangan tujuan' }}</strong>.
                </p>
            </div>
        </div>

        <!-- Grid Konten -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
            
            <!-- Kolom Kiri (2 Kolom): Alur Perpindahan & Daftar Aset -->
            <div class="lg:col-span-2 space-y-6">
                
                <!-- Card Utama: Alur Perpindahan Aset -->
                <div class="bg-white dark:bg-[#111827] rounded-2xl border border-slate-200 dark:border-[#1f293d] shadow-sm overflow-hidden transition-colors">
                    
                    <!-- Header Card -->
                    <div class="px-6 py-4 border-b border-slate-100 dark:border-[#1f293d] flex items-center justify-between flex-wrap gap-2">
                        <div class="flex items-center gap-2">
                            <span class="w-2 h-2 rounded-full bg-[#499a13]"></span>
                            <h3 class="text-xs font-bold text-slate-700 dark:text-slate-200 uppercase tracking-wider m-0">
                                Alur Perpindahan Mutasi
                            </h3>
                        </div>
                        <span class="text-xs font-medium text-slate-500 dark:text-slate-400 flex items-center gap-1.5">
                            <Calendar class="w-3.5 h-3.5 text-slate-400" />
                            {{ mutasi.tanggal_mutasi_formatted || mutasi.tanggal_mutasi }}
                        </span>
                    </div>

                    <!-- Flow Diagram (Asal ➔ Tujuan) -->
                    <div class="p-6">
                        <div class="flex flex-col md:flex-row items-stretch md:items-center gap-4">
                            
                            <!-- Box Lokasi Asal -->
                            <div class="flex-1 p-5 rounded-2xl border border-slate-200 dark:border-[#1f293d] bg-slate-50/60 dark:bg-[#162032]/40">
                                <div class="flex items-center justify-between mb-3">
                                    <span class="text-[11px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-wider">
                                        Lokasi Asal
                                    </span>
                                    <span v-if="mutasi.dari_ruangan && mutasi.dari_ruangan.kode_ruangan !== '-'" 
                                        class="font-mono text-[11px] font-semibold text-slate-500 dark:text-slate-400 bg-white dark:bg-[#111827] px-2 py-0.5 rounded border border-slate-200 dark:border-[#1f293d]">
                                        {{ mutasi.dari_ruangan.kode_ruangan }}
                                    </span>
                                </div>

                                <div class="flex items-start gap-3">
                                    <div class="w-10 h-10 rounded-xl bg-slate-200/70 dark:bg-slate-800 flex items-center justify-center text-slate-600 dark:text-slate-300 shrink-0">
                                        <Building2 class="w-5 h-5" />
                                    </div>
                                    <div class="min-w-0">
                                        <h4 class="text-base font-extrabold text-slate-900 dark:text-slate-100 m-0 truncate">
                                            {{ mutasi.dari_ruangan ? mutasi.dari_ruangan.nama_ruangan : '-' }}
                                        </h4>
                                        <p v-if="mutasi.dari_program_keahlian" class="text-xs text-slate-500 dark:text-slate-400 mt-1 mb-0 line-clamp-1">
                                            {{ mutasi.dari_program_keahlian }}
                                        </p>
                                    </div>
                                </div>

                                <div class="mt-4 pt-3.5 border-t border-slate-200/80 dark:border-[#1f293d] flex items-center gap-2">
                                    <div class="w-6 h-6 rounded-full bg-slate-200 dark:bg-slate-700 flex items-center justify-center text-slate-600 dark:text-slate-300 shrink-0">
                                        <User class="w-3.5 h-3.5" />
                                    </div>
                                    <div class="min-w-0">
                                        <span class="text-[10px] text-slate-400 dark:text-slate-500 block leading-none">PJ Lama</span>
                                        <span class="text-xs font-semibold text-slate-700 dark:text-slate-300 truncate block mt-0.5">
                                            {{ mutasi.penanggung_jawab_sebelumnya || '-' }}
                                        </span>
                                    </div>
                                </div>
                            </div>

                            <!-- Indikator Panah Tengah -->
                            <div class="flex md:flex-col items-center justify-center shrink-0 self-center">
                                <div class="w-10 h-10 rounded-full bg-emerald-50 dark:bg-emerald-950/60 border border-emerald-200 dark:border-emerald-800 flex items-center justify-center text-emerald-600 dark:text-emerald-400 shadow-sm">
                                    <ArrowRight class="w-5 h-5 hidden md:block" />
                                    <ArrowDown class="w-5 h-5 md:hidden" />
                                </div>
                            </div>

                            <!-- Box Lokasi Tujuan (Baru) -->
                            <div class="flex-1 p-5 rounded-2xl border border-emerald-200 dark:border-emerald-800/80 bg-emerald-50/30 dark:bg-emerald-950/20">
                                <div class="flex items-center justify-between mb-3">
                                    <span class="text-[11px] font-bold text-emerald-700 dark:text-emerald-400 uppercase tracking-wider">
                                        Lokasi Baru (Tujuan)
                                    </span>
                                    <span v-if="mutasi.ke_ruangan && mutasi.ke_ruangan.kode_ruangan !== '-'" 
                                        class="font-mono text-[11px] font-semibold text-emerald-700 dark:text-emerald-300 bg-white dark:bg-[#111827] px-2 py-0.5 rounded border border-emerald-200 dark:border-emerald-800/50">
                                        {{ mutasi.ke_ruangan.kode_ruangan }}
                                    </span>
                                </div>

                                <div class="flex items-start gap-3">
                                    <div class="w-10 h-10 rounded-xl bg-emerald-100 dark:bg-emerald-900/50 flex items-center justify-center text-emerald-700 dark:text-emerald-300 shrink-0">
                                        <Building2 class="w-5 h-5" />
                                    </div>
                                    <div class="min-w-0">
                                        <h4 class="text-base font-extrabold text-emerald-900 dark:text-emerald-200 m-0 truncate">
                                            {{ mutasi.ke_ruangan ? mutasi.ke_ruangan.nama_ruangan : '-' }}
                                        </h4>
                                        <p v-if="mutasi.ke_program_keahlian" class="text-xs text-emerald-700/80 dark:text-emerald-400/80 mt-1 mb-0 line-clamp-1">
                                            {{ mutasi.ke_program_keahlian }}
                                        </p>
                                    </div>
                                </div>

                                <div class="mt-4 pt-3.5 border-t border-emerald-200/80 dark:border-emerald-900/60 flex items-center gap-2">
                                    <div class="w-6 h-6 rounded-full bg-emerald-200 dark:bg-emerald-800 flex items-center justify-center text-emerald-800 dark:text-emerald-200 shrink-0">
                                        <User class="w-3.5 h-3.5" />
                                    </div>
                                    <div class="min-w-0">
                                        <span class="text-[10px] text-emerald-700/80 dark:text-emerald-400/80 block leading-none">PJ Baru</span>
                                        <span class="text-xs font-bold text-emerald-900 dark:text-emerald-200 truncate block mt-0.5">
                                            {{ mutasi.penanggung_jawab_baru || '-' }}
                                        </span>
                                    </div>
                                </div>
                            </div>

                        </div>
                    </div>

                    <!-- Keterangan & Catatan Mutasi (Clean Editorial Layout) -->
                    <div class="px-6 py-5 bg-slate-50/40 dark:bg-[#162032]/20 border-t border-slate-100 dark:border-[#1f293d] space-y-4">
                        
                        <!-- Alasan Mutasi -->
                        <div>
                            <span class="text-[11px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-wider block mb-1">
                                Alasan Perpindahan
                            </span>
                            <p class="text-sm text-slate-800 dark:text-slate-200 m-0 leading-relaxed font-normal">
                                {{ mutasi.alasan }}
                            </p>
                        </div>

                    </div>

                </div>

                <!-- Card Daftar Aset yang Dimutasi (Mendukung Multi Aset 1 Transaksi) -->
                <div class="bg-white dark:bg-[#111827] rounded-2xl border border-slate-200 dark:border-[#1f293d] shadow-sm overflow-hidden transition-colors">
                    <div class="px-6 py-4 border-b border-slate-100 dark:border-[#1f293d] flex items-center justify-between flex-wrap gap-2">
                        <div class="flex items-center gap-2">
                            <Box class="w-4 h-4 text-[#499a13]" />
                            <h3 class="text-xs font-bold text-slate-700 dark:text-slate-200 uppercase tracking-wider m-0">
                                Daftar Aset yang Dimutasi
                            </h3>
                        </div>
                        <span class="text-xs font-bold text-emerald-700 dark:text-emerald-400 bg-emerald-50 dark:bg-emerald-950/40 px-2.5 py-0.5 rounded-full border border-emerald-200 dark:border-emerald-800/40">
                            Total: {{ (mutasi.items && mutasi.items.length) || (mutasi.total_items) || 1 }} Unit
                        </span>
                    </div>

                    <!-- Tabel Aset -->
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs">
                            <thead class="bg-slate-50 dark:bg-[#162032]/60 text-slate-500 dark:text-slate-400 font-semibold uppercase tracking-wider border-b border-slate-200 dark:border-[#1f293d]">
                                <tr>
                                    <th class="py-3 px-4 w-12 text-center">No</th>
                                    <th class="py-3 px-4">Nama & Spek Aset</th>
                                    <th class="py-3 px-4">Kode Aset</th>
                                    <th class="py-3 px-4">Register</th>
                                    <th class="py-3 px-4">Kondisi</th>
                                    <th class="py-3 px-4">Ruangan Asal</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-[#1f293d]">
                                <template v-if="mutasi.items && mutasi.items.length">
                                    <tr v-for="(item, idx) in mutasi.items" :key="item.id || idx"
                                        class="hover:bg-slate-50/70 dark:hover:bg-[#162032]/40 transition-colors">
                                        <td class="py-3 px-4 text-center font-medium text-slate-400">
                                            {{ idx + 1 }}
                                        </td>
                                        <td class="py-3 px-4">
                                            <div class="flex items-center gap-3">
                                                <div v-if="item.foto" class="w-9 h-9 rounded-lg overflow-hidden bg-slate-100 dark:bg-slate-800 shrink-0 border border-slate-200 dark:border-[#1f293d]">
                                                    <img :src="item.foto" :alt="item.nama_aset" class="w-full h-full object-cover" />
                                                </div>
                                                <div v-else class="w-9 h-9 rounded-lg bg-emerald-50 dark:bg-emerald-950/30 flex items-center justify-center text-emerald-600 dark:text-emerald-400 shrink-0">
                                                    <Box class="w-4 h-4" />
                                                </div>
                                                <div class="min-w-0">
                                                    <div class="font-bold text-slate-900 dark:text-slate-100 truncate flex items-center gap-2">
                                                        <span>{{ item.nama_aset }}</span>
                                                        <span v-if="item.jumlah > 1" class="text-[10px] font-semibold text-emerald-700 dark:text-emerald-400 bg-emerald-50 dark:bg-emerald-950/60 px-1.5 py-0.5 rounded">
                                                            {{ item.jumlah }} {{ item.satuan || 'Unit' }}
                                                        </span>
                                                    </div>
                                                    <div class="text-[11px] text-slate-500 dark:text-slate-400 truncate">
                                                        {{ item.merek_tipe && item.merek_tipe !== '-' ? item.merek_tipe : (item.kategori || '-') }}
                                                    </div>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="py-3 px-4 font-mono font-bold text-blue-600 dark:text-blue-400">
                                            {{ item.kode_aset || '-' }}
                                        </td>
                                        <td class="py-3 px-4 font-mono font-medium text-slate-600 dark:text-slate-300">
                                            {{ item.nomor_register || '-' }}
                                        </td>
                                        <td class="py-3 px-4">
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[11px] font-semibold"
                                                :class="item.kondisi_barang === 'Baik' ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-400' : 'bg-amber-50 text-amber-700 dark:bg-amber-950/40 dark:text-amber-400'">
                                                <span class="w-1.5 h-1.5 rounded-full" :class="item.kondisi_barang === 'Baik' ? 'bg-emerald-500' : 'bg-amber-500'"></span>
                                                {{ item.kondisi_barang || 'Baik' }}
                                            </span>
                                        </td>
                                        <td class="py-3 px-4 text-slate-600 dark:text-slate-300">
                                            {{ item.dari_ruangan || (mutasi.dari_ruangan ? mutasi.dari_ruangan.nama_ruangan : '-') }}
                                        </td>
                                    </tr>
                                </template>

                                <!-- Fallback jika data aset tunggal -->
                                <tr v-else-if="mutasi.aset" class="hover:bg-slate-50/70 dark:hover:bg-[#162032]/40 transition-colors">
                                    <td class="py-3 px-4 text-center font-medium text-slate-400">1</td>
                                    <td class="py-3 px-4">
                                        <div class="font-bold text-slate-900 dark:text-slate-100">{{ mutasi.aset.nama_aset }}</div>
                                        <div class="text-[11px] text-slate-500 dark:text-slate-400">{{ mutasi.aset.merek_tipe || '-' }}</div>
                                    </td>
                                    <td class="py-3 px-4 font-mono font-bold text-blue-600 dark:text-blue-400">{{ mutasi.aset.kode_aset || '-' }}</td>
                                    <td class="py-3 px-4 font-mono font-medium text-slate-600 dark:text-slate-300">{{ mutasi.aset.nomor_register || '-' }}</td>
                                    <td class="py-3 px-4">
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[11px] font-semibold bg-emerald-50 text-emerald-700">
                                            {{ mutasi.aset.kondisi_barang || 'Baik' }}
                                        </span>
                                    </td>
                                    <td class="py-3 px-4 text-slate-600 dark:text-slate-300">{{ mutasi.dari_ruangan ? mutasi.dari_ruangan.nama_ruangan : '-' }}</td>
                                </tr>

                                <tr v-else>
                                    <td colspan="6" class="py-8 text-center text-slate-400">
                                        Tidak ada aset yang terdaftar pada transaksi mutasi ini.
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

            </div>

            <!-- Kolom Kanan (1 Kolom): Ringkasan Administrasi & Penanggung Jawab -->
            <div class="space-y-6">
                
                <!-- Card Berita Acara Serah Terima (BAST) -->
                <div class="bg-white dark:bg-[#111827] rounded-2xl border border-slate-200 dark:border-[#1f293d] p-5 shadow-sm transition-colors text-xs">
                    <div class="flex items-center justify-between pb-3 mb-3 border-b border-slate-100 dark:border-[#1f293d]">
                        <div class="flex items-center gap-2">
                            <FileText class="w-4 h-4 text-[#499a13]" />
                            <span class="font-bold text-slate-700 dark:text-slate-200 uppercase tracking-wider text-[11px]">
                                Berita Acara (BAST)
                            </span>
                        </div>
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-semibold bg-emerald-50 dark:bg-emerald-950/40 text-[#499a13] border border-emerald-200 dark:border-emerald-800/40">
                            Digital
                        </span>
                    </div>

                    <div class="space-y-3 mb-4">
                        <div class="flex items-center justify-between py-1.5 border-b border-slate-100 dark:border-[#1f293d]">
                            <span class="text-slate-400">Nomor BAST:</span>
                            <span class="font-mono font-bold text-slate-800 dark:text-slate-200">BA-MUT/{{ mutasi.kode_mutasi }}</span>
                        </div>
                        <div class="flex items-center justify-between py-1.5 border-b border-slate-100 dark:border-[#1f293d]">
                            <span class="text-slate-400">Tanggal:</span>
                            <span class="font-semibold text-slate-700 dark:text-slate-300">{{ mutasi.tanggal_mutasi }}</span>
                        </div>
                    </div>

                    <!-- Status Tanda Tangan 3 Pihak -->
                    <div class="space-y-2.5 mb-4">
                        <span class="text-[11px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider block">
                            Status Tanda Tangan
                        </span>

                        <!-- 1. Penanggung Jawab Sebelumnya -->
                        <div class="p-2.5 rounded-xl border border-slate-200/90 dark:border-[#1f293d] bg-slate-50/60 dark:bg-[#162032]/40">
                            <div class="flex items-center justify-between mb-1">
                                <span class="text-[10px] font-bold text-slate-500 uppercase">1. PJ Sebelumnya</span>
                                <span v-if="mutasi.has_ttd_sebelumnya || mutasi.ttd_penanggung_jawab_sebelumnya" 
                                    class="inline-flex items-center gap-1 text-[10px] font-bold text-emerald-600 dark:text-emerald-400">
                                    <CheckCircle2 class="w-3 h-3" /> Sudah TTD
                                </span>
                                <span v-else class="inline-flex items-center gap-1 text-[10px] font-bold text-amber-600 dark:text-amber-400">
                                    <Clock class="w-3 h-3" /> Belum TTD
                                </span>
                            </div>
                            <div class="flex items-center justify-between">
                                <span class="font-semibold text-slate-800 dark:text-slate-200 text-xs truncate max-w-[150px]">
                                    {{ mutasi.pj_sebelumnya || (mutasi.dari_ruangan && mutasi.dari_ruangan.penanggung_jawab) || '-' }}
                                </span>
                                <button type="button" @click="openTtdModal('sebelumnya')"
                                    class="inline-flex items-center gap-1 px-2 py-1 rounded-lg text-[11px] font-bold transition cursor-pointer"
                                    :class="(mutasi.has_ttd_sebelumnya || mutasi.ttd_penanggung_jawab_sebelumnya)
                                        ? 'bg-slate-200/70 hover:bg-slate-200 text-slate-700 dark:bg-slate-800 dark:text-slate-300' 
                                        : 'bg-emerald-600 hover:bg-emerald-700 text-white shadow-xs'">
                                    <PenTool class="w-3 h-3" />
                                    <span>{{ (mutasi.has_ttd_sebelumnya || mutasi.ttd_penanggung_jawab_sebelumnya) ? 'Ubah' : 'TTD' }}</span>
                                </button>
                            </div>
                        </div>

                        <!-- 2. Penanggung Jawab Baru -->
                        <div class="p-2.5 rounded-xl border border-slate-200/90 dark:border-[#1f293d] bg-slate-50/60 dark:bg-[#162032]/40">
                            <div class="flex items-center justify-between mb-1">
                                <span class="text-[10px] font-bold text-slate-500 uppercase">2. PJ Baru</span>
                                <span v-if="mutasi.has_ttd_baru || mutasi.ttd_penanggung_jawab_baru" 
                                    class="inline-flex items-center gap-1 text-[10px] font-bold text-emerald-600 dark:text-emerald-400">
                                    <CheckCircle2 class="w-3 h-3" /> Sudah TTD
                                </span>
                                <span v-else class="inline-flex items-center gap-1 text-[10px] font-bold text-amber-600 dark:text-amber-400">
                                    <Clock class="w-3 h-3" /> Belum TTD
                                </span>
                            </div>
                            <div class="flex items-center justify-between">
                                <span class="font-semibold text-slate-800 dark:text-slate-200 text-xs truncate max-w-[150px]">
                                    {{ mutasi.pj_baru || (mutasi.ke_ruangan && mutasi.ke_ruangan.penanggung_jawab) || '-' }}
                                </span>
                                <button type="button" @click="openTtdModal('baru')"
                                    class="inline-flex items-center gap-1 px-2 py-1 rounded-lg text-[11px] font-bold transition cursor-pointer"
                                    :class="(mutasi.has_ttd_baru || mutasi.ttd_penanggung_jawab_baru)
                                        ? 'bg-slate-200/70 hover:bg-slate-200 text-slate-700 dark:bg-slate-800 dark:text-slate-300' 
                                        : 'bg-emerald-600 hover:bg-emerald-700 text-white shadow-xs'">
                                    <PenTool class="w-3 h-3" />
                                    <span>{{ (mutasi.has_ttd_baru || mutasi.ttd_penanggung_jawab_baru) ? 'Ubah' : 'TTD' }}</span>
                                </button>
                            </div>
                        </div>

                        <!-- 3. Mengetahui Waka Sarpras -->
                        <div class="p-2.5 rounded-xl border border-emerald-200/60 dark:border-emerald-900/40 bg-emerald-50/40 dark:bg-emerald-950/20">
                            <div class="flex items-center justify-between mb-1">
                                <span class="text-[10px] font-bold text-slate-500 uppercase">3. Mengetahui Waka Sarpras</span>
                                <span class="inline-flex items-center gap-1 text-[10px] font-bold text-[#499a13] dark:text-emerald-400">
                                    <ShieldCheck class="w-3 h-3" /> TTD Sistem
                                </span>
                            </div>
                            <div class="flex items-center justify-between">
                                <div>
                                    <div class="font-bold text-slate-800 dark:text-slate-200 text-xs">Sendy Trias Nugraha, S.Kom</div>
                                    <div class="text-[10px] text-slate-500">NIP. 19830104 201502 1 001</div>
                                </div>
                                <span class="text-[10px] font-semibold text-emerald-700 dark:text-emerald-400 bg-emerald-100 dark:bg-emerald-900/60 px-2 py-0.5 rounded">
                                    QR Code
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- Shortcut Cetak & Unduh BAST -->
                    <div class="space-y-2 pt-3 border-t border-slate-100 dark:border-[#1f293d]">
                        <button 
                            type="button" 
                            @click="handlePrintBast"
                            class="w-full py-2.5 px-3 rounded-xl bg-[#499a13] hover:bg-[#3d8210] text-white font-bold text-xs flex items-center justify-center gap-2 shadow-sm transition cursor-pointer"
                        >
                            <Printer class="w-4 h-4" />
                            <span>Cetak BAST (Print Preview)</span>
                        </button>
                        <a 
                            :href="`/mutasi/${mutasi.id}/export-bast`"
                            target="_blank"
                            class="w-full py-2 px-3 rounded-xl border border-slate-200 dark:border-[#1f293d] hover:bg-slate-50 dark:hover:bg-[#162032] text-slate-700 dark:text-slate-200 font-semibold text-xs flex items-center justify-center gap-2 transition no-underline shadow-2xs"
                        >
                            <FileText class="w-4 h-4 text-emerald-600" />
                            <span>Unduh PDF BAST</span>
                        </a>
                    </div>
                </div>

                <!-- Card Log Administrasi & Verifikasi -->
                <div class="bg-white dark:bg-[#111827] rounded-2xl border border-slate-200 dark:border-[#1f293d] p-5 shadow-sm transition-colors text-xs">
                    <div class="flex items-center gap-2 pb-3 mb-3 border-b border-slate-100 dark:border-[#1f293d]">
                        <Clock class="w-4 h-4 text-slate-400" />
                        <span class="font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider text-[11px]">
                            Log Administrasi
                        </span>
                    </div>

                    <div class="space-y-3.5">
                        <!-- Status Transaksi -->
                        <div>
                            <span class="text-slate-400 dark:text-slate-500 block text-[11px] mb-1">Status Validasi</span>
                            <div class="flex items-center gap-2">
                                <span v-if="mutasi.status === 'selesai'" class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-xs font-bold bg-emerald-50 text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-800/40">
                                    <CheckCircle2 class="w-3.5 h-3.5" />
                                    Telah Disetujui
                                </span>
                                <span v-else-if="mutasi.status === 'ditolak'" class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-xs font-bold bg-rose-50 text-rose-700 dark:bg-rose-950/40 dark:text-rose-400 border border-rose-200 dark:border-rose-800/40">
                                    <XCircle class="w-3.5 h-3.5" />
                                    Pengajuan Ditolak
                                </span>
                                <span v-else class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-xs font-bold bg-amber-50 text-amber-700 dark:bg-amber-950/40 dark:text-amber-400 border border-amber-200 dark:border-amber-800/40">
                                    <Clock class="w-3.5 h-3.5" />
                                    Menunggu Review
                                </span>
                            </div>
                        </div>

                        <!-- Diajukan Oleh -->
                        <div class="pt-3 border-t border-slate-100 dark:border-[#1f293d]">
                            <span class="text-slate-400 dark:text-slate-500 block text-[11px]">Diajukan Oleh</span>
                            <p class="font-bold text-slate-800 dark:text-slate-200 m-0 mt-0.5">
                                {{ mutasi.pengaju ? mutasi.pengaju.name : '-' }}
                            </p>
                            <span v-if="mutasi.pengaju && mutasi.pengaju.role" class="text-[10px] font-semibold text-slate-400 dark:text-slate-500 uppercase tracking-wider">
                                {{ mutasi.pengaju.role }}
                            </span>
                        </div>

                        <!-- Disetujui Oleh (Jika Selesai) -->
                        <div class="pt-3 border-t border-slate-100 dark:border-[#1f293d]">
                            <span class="text-slate-400 dark:text-slate-500 block text-[11px]">Disetujui / Diverifikasi Oleh</span>
                            <template v-if="mutasi.penyetuju">
                                <p class="font-bold text-emerald-700 dark:text-emerald-400 m-0 mt-0.5 flex items-center gap-1.5">
                                    <ShieldCheck class="w-4 h-4" />
                                    {{ mutasi.penyetuju.name }}
                                </p>
                                <span v-if="mutasi.penyetuju.role" class="text-[10px] font-semibold text-slate-400 dark:text-slate-500 uppercase tracking-wider">
                                    {{ mutasi.penyetuju.role }}
                                </span>
                            </template>
                            <template v-else-if="mutasi.status === 'menunggu'">
                                <p class="text-slate-500 italic m-0 mt-0.5">
                                    Menunggu otorisasi Waka Sarpras
                                </p>
                            </template>
                            <template v-else>
                                <p class="text-slate-400 italic m-0 mt-0.5">
                                    -
                                </p>
                            </template>
                        </div>

                        <!-- Waktu Input -->
                        <div class="pt-3 border-t border-slate-100 dark:border-[#1f293d]">
                            <span class="text-slate-400 dark:text-slate-500 block text-[11px]">Waktu Pencatatan Sistem</span>
                            <p class="font-semibold text-slate-700 dark:text-slate-300 m-0 mt-0.5">
                                {{ mutasi.created_at }} WITA
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Card Ringkasan Mutasi -->
                <div class="bg-white dark:bg-[#111827] rounded-2xl border border-slate-200 dark:border-[#1f293d] p-5 shadow-sm transition-colors text-xs">
                    <div class="flex items-center gap-2 pb-3 mb-3 border-b border-slate-100 dark:border-[#1f293d]">
                        <Layers class="w-4 h-4 text-[#499a13]" />
                        <span class="font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider text-[11px]">
                            Ringkasan Perpindahan
                        </span>
                    </div>

                    <div class="space-y-2.5">
                        <div class="flex items-center justify-between">
                            <span class="text-slate-500 dark:text-slate-400">Total Unit Aset</span>
                            <span class="font-bold text-slate-800 dark:text-slate-200">{{ (mutasi.items && mutasi.items.length) || (mutasi.total_items) || 1 }} Unit</span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="text-slate-500 dark:text-slate-400">Ruangan Asal</span>
                            <span class="font-semibold text-slate-800 dark:text-slate-200 truncate max-w-[140px] text-right">{{ mutasi.dari_ruangan ? mutasi.dari_ruangan.nama_ruangan : '-' }}</span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="text-slate-500 dark:text-slate-400">Ruangan Tujuan</span>
                            <span class="font-semibold text-emerald-600 dark:text-emerald-400 truncate max-w-[140px] text-right">{{ mutasi.ke_ruangan ? mutasi.ke_ruangan.nama_ruangan : '-' }}</span>
                        </div>
                    </div>
                </div>

            </div>

        </div>

        <!-- MODAL TANDA TANGAN DIGITAL MUTASI (PJ SEBELUMNYA / PJ BARU) -->
        <Modal :show="showTtdModal" @close="closeTtdModal" max-width="md">
            <div class="p-4 px-6 border-b border-slate-100 dark:border-[#1f293d] flex items-center justify-between bg-white dark:bg-[#111827]">
                <div class="flex items-center gap-2.5">
                    <div class="w-9 h-9 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 flex items-center justify-center text-[#499a13]">
                        <PenTool class="w-4 h-4" />
                    </div>
                    <div>
                        <h3 class="text-sm font-extrabold text-slate-900 dark:text-slate-100 m-0">
                            Tanda Tangan Digital BAST Mutasi
                        </h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400 m-0">Kode Mutasi: {{ mutasi.kode_mutasi }}</p>
                    </div>
                </div>
                <button @click="closeTtdModal" class="text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 p-1 rounded-lg transition cursor-pointer">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" /></svg>
                </button>
            </div>

            <div class="p-5 bg-slate-50 dark:bg-[#162032]">
                <!-- Info Pihak & Ruangan -->
                <div class="mb-3.5 p-3 rounded-xl bg-white dark:bg-[#111827] border border-slate-200 dark:border-[#1f293d] text-xs text-slate-700 dark:text-slate-300 space-y-1.5 shadow-2xs">
                    <div class="flex items-center justify-between">
                        <span class="text-slate-400">Peran:</span>
                        <strong class="text-emerald-700 dark:text-emerald-400 font-bold">
                            {{ ttdTipe === 'sebelumnya' ? 'Penanggung Jawab Sebelumnya (Yang Menyerahkan)' : 'Penanggung Jawab Baru (Yang Menerima)' }}
                        </strong>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-slate-400">Nama Penanggung Jawab:</span>
                        <strong class="text-slate-900 dark:text-slate-100 text-[13px]">
                            {{ ttdTipe === 'sebelumnya' ? (mutasi.pj_sebelumnya || (mutasi.dari_ruangan && mutasi.dari_ruangan.penanggung_jawab) || '-') : (mutasi.pj_baru || (mutasi.ke_ruangan && mutasi.ke_ruangan.penanggung_jawab) || '-') }}
                        </strong>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-slate-400">Ruangan:</span>
                        <span class="font-semibold text-slate-700 dark:text-slate-300">
                            {{ ttdTipe === 'sebelumnya' ? (mutasi.dari_ruangan ? mutasi.dari_ruangan.nama_ruangan : '-') : (mutasi.ke_ruangan ? mutasi.ke_ruangan.nama_ruangan : '-') }}
                        </span>
                    </div>
                </div>

                <!-- Pilihan Tipe Signer jika ingin berganti -->
                <div class="flex gap-2 mb-3">
                    <button type="button" @click="openTtdModal('sebelumnya')"
                        class="flex-1 py-1.5 px-2 rounded-lg text-xs font-bold border transition cursor-pointer"
                        :class="ttdTipe === 'sebelumnya' ? 'bg-[#499a13] text-white border-[#499a13]' : 'bg-white dark:bg-[#111827] text-slate-600 dark:text-slate-300 border-slate-200 dark:border-[#1f293d]'">
                        PJ Sebelumnya
                    </button>
                    <button type="button" @click="openTtdModal('baru')"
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

    <!-- Modal Penolakan Mutasi -->
    <Teleport to="body">
        <div v-if="showRejectModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs animate-in fade-in duration-200">
            <div class="bg-white dark:bg-[#111827] rounded-2xl border border-slate-200 dark:border-[#1f293d] shadow-2xl max-w-md w-full p-6 space-y-4">
                <div class="flex items-center justify-between pb-3 border-b border-slate-100 dark:border-[#1f293d]">
                    <div class="flex items-center gap-2.5">
                        <div class="w-9 h-9 rounded-xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-900/50 flex items-center justify-center text-rose-600">
                            <XCircle class="w-5 h-5" />
                        </div>
                        <div>
                            <h3 class="text-base font-extrabold text-slate-900 dark:text-slate-100 m-0">Tolak Mutasi Aset</h3>
                            <p class="text-xs text-slate-500 dark:text-slate-400 m-0">Kode Mutasi: {{ mutasi.kode_mutasi }}</p>
                        </div>
                    </div>
                    <button @click="showRejectModal = false" class="p-1 rounded-lg text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 transition-colors">
                        <X class="w-5 h-5" />
                    </button>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">
                        Alasan / Catatan Penolakan <span class="text-rose-500">*</span>
                    </label>
                    <textarea v-model="rejectNote" rows="4" 
                        class="w-full text-xs p-3 rounded-xl border border-slate-200 dark:border-[#1f293d] bg-slate-50/50 dark:bg-[#162032] text-slate-800 dark:text-slate-200 outline-none focus:border-rose-500 focus:ring-1 focus:ring-rose-500 transition-all placeholder:text-slate-400"
                        placeholder="Tuliskan alasan mengapa mutasi ini ditolak agar pemohon mengetahui keterangannya..."></textarea>
                </div>

                <div class="flex items-center justify-end gap-2.5 pt-2">
                    <button type="button" @click="showRejectModal = false" :disabled="isSubmitting"
                        class="px-4 py-2 rounded-xl border border-slate-200 dark:border-[#1f293d] text-xs font-bold text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-[#1e293b] transition-colors cursor-pointer">
                        Batal
                    </button>
                    <button type="button" @click="handleReject" :disabled="isSubmitting"
                        class="px-5 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold shadow-md shadow-rose-900/10 transition-colors cursor-pointer disabled:opacity-50">
                        {{ isSubmitting ? 'Memproses...' : 'Konfirmasi Tolak Mutasi' }}
                    </button>
                </div>
            </div>
        </div>
    </Teleport>
</template>
