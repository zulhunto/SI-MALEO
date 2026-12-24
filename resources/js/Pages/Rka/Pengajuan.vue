<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { ref, reactive, computed } from 'vue';
import { useToast } from '@/Composables/useToast';
import { showConfirm } from '@/Utils/alert';
import { 
    Plus, Pencil, Trash2, Send, ExternalLink, AlertCircle, 
    Calendar, Clock, CheckCircle2, FileText, ChevronRight, X, MessageSquare, Download
} from 'lucide-vue-next';

const props = defineProps({
    periodeAktif: Object,
    periodeTerakhir: Object,
    submission: Object,
    kategoriOptions: {
        type: Object,
        default: () => ({}),
    },
    userUnit: String,
});

const { addToast } = useToast();

const isFinalizedOperator = computed(() => Boolean(props.submission?.is_finalized_operator));
const canAddSusulan = computed(() => !!props.periodeAktif && !isFinalizedOperator.value);
const isLocked = computed(() => !props.periodeAktif || (props.submission && props.submission.status === 'selesai' && !canAddSusulan.value));
const canEdit = computed(() => !!props.periodeAktif && (!props.submission || props.submission.status !== 'selesai') && !isFinalizedOperator.value);
const hasLockedPrograms = computed(() => Boolean(props.submission?.programs?.some(p => Boolean(p.dikunci_pengaju))));
const hasUnlockedPrograms = computed(() => Boolean(props.submission?.programs?.some(p => !p.dikunci_pengaju)));

const closedBannerInfo = computed(() => {
    const p = props.periodeTerakhir;
    if (!p) {
        return {
            title: 'Periode Pengajuan RKA Sedang Ditutup',
            message: 'Formulir usulan Rencana Kegiatan dan Anggaran (RKA) saat ini tidak dapat diakses atau diubah karena belum ada periode aktif yang dibuka oleh Waka Sarpras.',
        };
    }

    if (p.status !== 'selesai' && p.is_expired) {
        return {
            title: 'Rentang Waktu Pengajuan RKA Telah Berakhir',
            message: `Pengajuan RKA untuk periode ${p.nama_periode} (TA ${p.tahun_anggaran}) telah ditutup secara otomatis karena rentang waktu pengisian (${formatDate(p.tanggal_mulai)} – ${formatDate(p.tanggal_selesai)}) telah berakhir. Hubungi Waka Sarpras apabila diperlukan perpanjangan waktu pengajuan.`,
        };
    }

    if (p.status === 'buka' && p.is_belum_mulai) {
        return {
            title: 'Periode Pengajuan RKA Belum Dimulai',
            message: `Periode ${p.nama_periode} (TA ${p.tahun_anggaran}) dijadwalkan dibuka mulai ${formatDate(p.tanggal_mulai)} sampai dengan ${formatDate(p.tanggal_selesai)}.`,
        };
    }

    if (p.status === 'tutup') {
        return {
            title: 'Periode Pengajuan RKA Sedang Ditutup',
            message: `Pengajuan RKA untuk periode ${p.nama_periode} (TA ${p.tahun_anggaran}) saat ini sedang ditutup sementara oleh Waka Sarpras.`,
        };
    }

    return {
        title: 'Periode Pengajuan RKA Sedang Ditutup',
        message: 'Formulir usulan Rencana Kegiatan dan Anggaran (RKA) saat ini tidak dapat diakses atau diubah karena belum ada periode aktif yang dibuka oleh Waka Sarpras.',
    };
});

const submittingRka = ref(false);

function getSemester(ew) {
    if (!ew) return '';
    if (typeof ew === 'object') {
        const s = ew.semester || (Array.isArray(ew) && ew[0]?.semester) || '';
        if (s) {
            return s.toLowerCase().includes('ganjil') ? 'Semester Ganjil' : (s.toLowerCase().includes('genap') ? 'Semester Genap' : s);
        }
    }
    return '';
}

function getDueDate(ew) {
    if (!ew) return '';
    if (typeof ew === 'object') {
        return ew.due_date || (Array.isArray(ew) && ew[0]?.due_date) || '';
    }
    return '';
}

function getWaktuText(ew) {
    if (!ew) return '';
    if (typeof ew === 'string') return ew.trim();
    if (typeof ew === 'object') {
        const sem = getSemester(ew);
        const due = getDueDate(ew);
        if (sem && due) {
            return `${sem} • Batas: ${formatDueMonthYear(due)}`;
        } else if (sem) {
            return sem;
        } else if (due) {
            return `Batas: ${formatDueMonthYear(due)}`;
        }
        if (ew.waktu) return String(ew.waktu).trim();
        if (Array.isArray(ew) && ew.length > 0) {
            const first = ew[0];
            if (typeof first === 'string') return first.trim();
            if (first && typeof first === 'object') return getWaktuText(first);
        }
    }
    return '';
}

async function confirmDeleteProgram(program) {
    const result = await showConfirm({
        title: 'Hapus Program Kegiatan?',
        text: `Apakah Anda yakin ingin menghapus program "${program.nama_program}" beserta seluruh rincian itemnya?`,
        icon: 'warning',
        isDanger: true,
        confirmText: 'Ya, Hapus',
        cancelText: 'Batal'
    });

    if (result.isConfirmed) {
        router.delete(`/rka/program/${program.id}`, {
            preserveScroll: true,
            onError: (err) => {
                addToast(Object.values(err)[0] || 'Gagal menghapus program.', 'error');
            }
        });
    }
}

async function submitFinalRka() {
    if (!props.submission || !props.submission.programs || props.submission.programs.length === 0) {
        addToast('Tambahkan minimal 1 program kegiatan sebelum mengajukan RKA.', 'warning');
        return;
    }

    const total = props.submission.programs.reduce((acc, p) => acc + (p.items?.length || 0), 0);
    if (total === 0) {
        addToast('Program kegiatan belum memiliki rincian item kebutuhan.', 'warning');
        return;
    }

    const result = await showConfirm({
        title: 'Kirim Usulan RKA?',
        text: 'Kirim usulan RKA ini ke Waka Sarpras untuk ditinjau? Anda tetap dapat merevisi data selama peninjauan belum selesai.',
        icon: 'question',
        confirmText: 'Ya, Kirim Usulan',
        cancelText: 'Batal',
        confirmButtonColor: '#499a13'
    });

    if (result.isConfirmed) {
        submittingRka.value = true;
        router.post(`/rka/submit/${props.submission.id}`, {}, {
            preserveScroll: true,
            onError: (err) => {
                addToast(Object.values(err)[0] || 'Gagal mengirim pengajuan RKA.', 'error');
            },
            onFinish: () => {
                submittingRka.value = false;
            }
        });
    }
}

async function confirmDownloadTemplate() {
    const result = await showConfirm({
        title: 'Informasi Template Pengajuan RKA',
        text: 'Template dokumen ini digunakan oleh pengaju hanya untuk memetakan program dan rincian kebutuhan yang akan diajukan agar sesuai dengan kolom inputan pada sistem SI MALEO. Template ini hanya untuk penyesuaian kerja dan tidak dapat diunggah (upload) ke dalam sistem.',
        icon: 'info',
        confirmText: 'Mengerti & Unduh',
        cancelText: 'Batal',
        confirmButtonColor: '#334155',
    });

    if (result.isConfirmed) {
        window.location.href = route('rka.templateDoc');
    }
}

function formatDueMonthYear(dateStr) {
    if (!dateStr) return '-';
    const cleanStr = String(dateStr).split('T')[0].split(' ')[0];
    const parts = cleanStr.split('-');
    if (parts.length >= 2) {
        const year = parts[0];
        const monthIndex = parseInt(parts[1], 10) - 1;
        const months = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
        return `${months[monthIndex] || parts[1]} ${year}`;
    }
    return dateStr;
}

function formatDate(dateStr) {
    if (!dateStr) return '-';
    const cleanStr = String(dateStr).split('T')[0].split(' ')[0];
    const parts = cleanStr.split('-');
    if (parts.length === 3) {
        const year = parts[0];
        const monthIndex = parseInt(parts[1], 10) - 1;
        const day = parseInt(parts[2], 10);
        const months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
        return `${day} ${months[monthIndex] || parts[1]} ${year}`;
    }
    return dateStr;
}

const totalItemsCount = computed(() => {
    return props.submission?.programs?.reduce((acc, p) => acc + (p.items?.length || 0), 0) || 0;
});

const statusConfig = {
    'draft':     { label: 'Draf', bg: 'bg-slate-100', text: 'text-slate-600', dot: 'bg-slate-400' },
    'diajukan':  { label: 'Telah Diajukan', bg: 'bg-blue-50', text: 'text-blue-700', dot: 'bg-blue-500' },
    'diperiksa': { label: 'Sedang Diperiksa', bg: 'bg-amber-50', text: 'text-amber-700', dot: 'bg-amber-500' },
    'selesai':   { label: 'Selesai Diputuskan', bg: 'bg-emerald-50', text: 'text-emerald-700', dot: 'bg-emerald-500' },
};

// Computeds for items with catatan and pending analysis
const allItems = computed(() => {
    return props.submission?.programs?.flatMap(p => p.items?.map(it => ({ ...it, programName: p.nama_program })) || []) || [];
});

function isAdjustedByWaka(item) {
    return item?.volume_usulan !== null
        && item?.volume_usulan !== undefined
        && (Number(item.volume_usulan) !== Number(item.volume) || Boolean(item.satuan_usulan && item.satuan_usulan !== item.satuan));
}

function isAnalisisRequired(item) {
    return item?.keputusan === 'disetujui_dengan_catatan' && Boolean(item.wajib_analisis);
}

const itemsWithCatatan = computed(() => {
    return allItems.value.filter(it => it.keputusan === 'disetujui_dengan_catatan');
});

const adjustedCatatanItems = computed(() => {
    return itemsWithCatatan.value.filter(it => isAdjustedByWaka(it));
});

const pendingCatatanItems = computed(() => {
    return itemsWithCatatan.value.filter(it => isAnalisisRequired(it) && !it.analisis_penggunaan?.trim());
});

const completedCatatanItems = computed(() => {
    return itemsWithCatatan.value.filter(it => !isAnalisisRequired(it) || !!it.analisis_penggunaan?.trim());
});

function hasItemDetails(item) {
    if (!item) return false;
    if (item.keputusan === 'disetujui_dengan_catatan') return true;
    if (item.catatan || item.catatan_penolakan) return true;
    if (item.analisis_penggunaan) return true;
    return false;
}

// Modal State for Submitting / Editing Analisis
const showAnalisisModal = ref(false);
const activeItem = ref(null);
const activeProgram = ref(null);
const analisisForm = reactive({
    text: '',
    submitting: false,
});

function openAnalisisModal(item, program = null) {
    activeItem.value = item;
    activeProgram.value = program || props.submission?.programs?.find(p => p.items?.some(it => it.id === item.id)) || null;
    analisisForm.text = item.analisis_penggunaan || '';
    showAnalisisModal.value = true;
}

function closeAnalisisModal() {
    showAnalisisModal.value = false;
    activeItem.value = null;
    activeProgram.value = null;
    analisisForm.text = '';
}

function insertTemplate(type) {
    if (!activeItem.value) return;
    const vol = activeItem.value.volume || 1;
    const sat = activeItem.value.satuan || 'unit';
    const progName = activeProgram.value?.nama_program ? `kegiatan "${activeProgram.value.nama_program}"` : 'kegiatan';

    if (type === 'rombel') {
        analisisForm.text = `Digunakan untuk praktik ... kelas × ... siswa = total ${vol} ${sat} (alokasi ... per siswa/kelompok).`;
    } else if (type === 'kegiatan') {
        analisisForm.text = `Kebutuhan operasional pelaksanaan ${progName} dengan target ... peserta/jadwal, estimasi kebutuhan ${vol} ${sat}.`;
    } else if (type === 'distribusi') {
        analisisForm.text = `Didistribusikan untuk alokasi ... ruangan/jurusan, masing-masing memperoleh ... ${sat} untuk periode kegiatan ini.`;
    }
}

function saveAnalisis() {
    if (!activeItem.value) return;
    if (!analisisForm.text.trim()) {
        addToast('Analisis penggunaan wajib diisi.', 'warning');
        return;
    }
    if (analisisForm.text.trim().length < 5) {
        addToast('Analisis penggunaan minimal 5 karakter.', 'warning');
        return;
    }

    analisisForm.submitting = true;
    router.post(route('rka.item.analisis', activeItem.value.id), {
        analisis_penggunaan: analisisForm.text.trim(),
    }, {
        preserveScroll: true,
        onSuccess: () => {
            addToast(`Analisis penggunaan untuk "${activeItem.value.kebutuhan}" berhasil dikirim ke Waka Sarpras!`, 'success');
            closeAnalisisModal();
        },
        onError: (err) => {
            addToast(Object.values(err)[0] || 'Gagal menyimpan analisis penggunaan.', 'error');
        },
        onFinish: () => {
            analisisForm.submitting = false;
        }
    });
}
</script>

<template>
    <Head title="Pengajuan RKA" />
    <AuthenticatedLayout page-title="Pengajuan RKA">

        <!-- Banner jika periode TUTUP / WAKTU BERAKHIR -->
        <div v-if="!periodeAktif" class="bg-white rounded-2xl border border-rose-100 p-6 shadow-xs mb-6">
            <div class="flex items-start gap-4">
                <div class="w-10 h-10 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center shrink-0">
                    <AlertCircle class="w-5 h-5" />
                </div>
                <div class="flex-1">
                    <h3 class="text-base font-bold text-slate-900 mb-1">{{ closedBannerInfo.title }}</h3>
                    <p class="text-xs text-slate-500 leading-relaxed mb-3">
                        {{ closedBannerInfo.message }}
                    </p>
                    <div class="flex items-center gap-4 text-xs flex-wrap">
                        <span v-if="periodeTerakhir" class="text-slate-400">
                            Periode terakhir: {{ periodeTerakhir.nama_periode }} (TA {{ periodeTerakhir.tahun_anggaran }}) • {{ formatDate(periodeTerakhir.tanggal_mulai) }} – {{ formatDate(periodeTerakhir.tanggal_selesai) }}
                        </span>
                        <button type="button"
                                @click="confirmDownloadTemplate"
                                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 font-semibold transition cursor-pointer">
                            <Download class="w-3.5 h-3.5 text-slate-500" />
                            <span>Unduh Template RKA (.docx)</span>
                        </button>
                        <Link href="/rka/histori" class="text-emerald-600 font-semibold hover:underline inline-flex items-center gap-1">
                            Buka Histori Pengajuan <ChevronRight class="w-3.5 h-3.5" />
                        </Link>
                    </div>
                </div>
            </div>
        </div>

        <!-- Halaman jika periode BUKA -->
        <div v-else>
            <!-- Page Header Clean & Minimal -->
            <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 mb-6">
                <div class="min-w-0 flex-1">
                    <div class="flex items-center gap-3 flex-wrap">
                        <h2 class="text-xl font-extrabold text-slate-900 tracking-tight">
                            Pengajuan RKA TA {{ periodeAktif.tahun_anggaran }}
                        </h2>
                        <!-- Status Badge -->
                        <span v-if="submission" 
                              class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold"
                              :class="[statusConfig[submission.status]?.bg, statusConfig[submission.status]?.text]">
                            <span class="w-1.5 h-1.5 rounded-full" :class="statusConfig[submission.status]?.dot"></span>
                            {{ statusConfig[submission.status]?.label }}
                        </span>
                    </div>

                    <!-- Clean Subtitle Metadata -->
                    <p class="text-xs text-slate-500 mt-1.5 flex flex-wrap items-center gap-x-2 gap-y-1">
                        <span>Unit: <strong class="text-slate-700 font-semibold">{{ userUnit }}</strong></span>
                        <span class="text-slate-300">•</span>
                        <span>
                            Batas Waktu:
                            <span class="text-slate-700 font-medium">{{ formatDate(periodeAktif.tanggal_mulai) }} – {{ formatDate(periodeAktif.tanggal_selesai) }}</span>
                            <span v-if="periodeAktif.jumlah_perpanjangan > 0" class="text-emerald-600 font-medium ml-1">(Diperpanjang {{ periodeAktif.jumlah_perpanjangan }}x)</span>
                        </span>
                        <span v-if="periodeAktif.sisa_hari !== null && periodeAktif.sisa_hari >= 0" class="text-slate-300">•</span>
                        <span v-if="periodeAktif.sisa_hari !== null && periodeAktif.sisa_hari >= 0"
                              :class="periodeAktif.sisa_hari <= 2 ? 'text-amber-600 font-semibold' : 'text-slate-500 font-medium'">
                            {{ periodeAktif.sisa_hari === 0 ? 'Hari terakhir pengajuan' : `Sisa ${periodeAktif.sisa_hari} hari` }}
                        </span>
                        <template v-if="isFinalizedOperator">
                            <span class="text-slate-300">•</span>
                            <span class="text-slate-400 font-medium">(Difinalisasi ARKAS - Terkunci)</span>
                        </template>
                        <template v-else-if="submission?.status === 'selesai' && canAddSusulan">
                            <span class="text-slate-300">•</span>
                            <span class="text-emerald-600 font-medium">Program lama terkunci • Tambah program susulan dibuka</span>
                        </template>
                        <template v-else-if="submission?.status !== 'selesai'">
                            <span class="text-slate-300">•</span>
                            <span class="text-emerald-600 font-medium">{{ hasLockedPrograms ? 'Program lama terkunci • Tambah susulan dibuka' : 'Revisi diperbolehkan' }}</span>
                        </template>
                        <template v-else>
                            <span class="text-slate-300">•</span>
                            <span class="text-slate-400 font-medium">(Terkunci)</span>
                        </template>
                    </p>
                    <p v-if="periodeAktif.jumlah_perpanjangan > 0 && periodeAktif.alasan_perpanjangan" class="text-[11px] text-slate-400 mt-1">
                        Catatan perpanjangan: {{ periodeAktif.alasan_perpanjangan }}
                    </p>
                </div>

                <!-- Primary Top Actions -->
                <div class="flex flex-wrap sm:flex-nowrap items-center gap-2 shrink-0">
                    <button type="button"
                            @click="confirmDownloadTemplate"
                            class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2 rounded-xl bg-white border border-slate-200 text-slate-700 hover:bg-slate-50 hover:border-slate-300 text-xs font-bold whitespace-nowrap transition shadow-xs active:scale-95 cursor-pointer"
                            title="Unduh template dokumen Word pemetaan program RKA">
                        <Download class="w-3.5 h-3.5 text-slate-500 shrink-0" />
                        <span>Unduh Template (.docx)</span>
                    </button>

                    <Link v-if="canEdit || (submission?.status === 'selesai' && canAddSusulan)" :href="route('rka.program.create')"
                          class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2 rounded-xl bg-white border border-slate-200 text-slate-700 hover:bg-slate-50 hover:border-slate-300 text-xs font-bold whitespace-nowrap transition shadow-xs active:scale-95 cursor-pointer">
                        <Plus class="w-4 h-4 text-slate-500 shrink-0" stroke-width="2.5" />
                        <span>{{ (submission?.status === 'selesai' || hasLockedPrograms) ? 'Tambah Program Susulan' : 'Tambah Program' }}</span>
                    </Link>

                    <button v-if="canEdit && submission && submission.programs?.length > 0 && (!hasLockedPrograms || hasUnlockedPrograms)"
                            @click="submitFinalRka" :disabled="submittingRka"
                            class="inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-xl bg-emerald-500 hover:bg-emerald-600 text-white text-xs font-bold whitespace-nowrap transition shadow-xs active:scale-95 cursor-pointer disabled:opacity-50">
                        <Send v-if="!submittingRka" class="w-3.5 h-3.5 shrink-0" stroke-width="2.5" />
                        <span v-else class="w-3.5 h-3.5 border-2 border-white border-t-transparent rounded-full animate-spin shrink-0"></span>
                        <span>{{ submission.status === 'draft' ? 'Ajukan RKA' : (hasLockedPrograms ? 'Kirim Usulan Tambahan' : 'Perbarui Pengajuan') }}</span>
                    </button>
                </div>
            </div>

            <!-- Info Banner jika Pengaju sedang menambahkan Program Susulan -->
            <div v-if="canEdit && submission?.status === 'diperiksa' && hasLockedPrograms && hasUnlockedPrograms"
                 class="mb-5 p-3.5 rounded-xl bg-white border border-slate-200/80 shadow-2xs flex items-center justify-between gap-3 flex-wrap">
                <div class="flex items-center gap-3">
                    <div class="w-8 h-8 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center shrink-0 border border-blue-200/60">
                        <AlertCircle class="w-4 h-4" />
                    </div>
                    <div>
                        <h4 class="text-xs font-bold text-slate-900">Mode Usulan Program Susulan</h4>
                        <p class="text-[11px] text-slate-500 mt-0.5">
                            Program yang sudah ditinjau tetap terkunci. Bila seluruh program tambahan sudah lengkap, klik <strong>Kirim Usulan Tambahan</strong> agar Waka Sarpras segera meninjau.
                        </p>
                    </div>
                </div>
            </div>

            <!-- Feedback Banner jika ada Item Disetujui dengan Catatan (Wajib Analisis) -->
            <div v-if="pendingCatatanItems.length > 0" class="mb-5 p-3.5 rounded-xl bg-white border border-slate-200/80 shadow-2xs flex items-center justify-between gap-4 flex-wrap">
                <div class="flex items-center gap-3">
                    <div class="w-8 h-8 rounded-lg bg-amber-50 text-amber-600 flex items-center justify-center shrink-0 border border-amber-200/60">
                        <AlertCircle class="w-4 h-4" />
                    </div>
                    <div>
                        <h4 class="text-xs font-bold text-slate-900 flex items-center gap-2">
                            <span>Tindak Lanjut Diperlukan</span>
                            <span class="text-slate-300 font-normal">•</span>
                            <span class="text-amber-700 font-semibold text-[11px]">{{ pendingCatatanItems.length }} barang disetujui dengan catatan</span>
                        </h4>
                        <p class="text-[11px] text-slate-500 mt-0.5">
                            Waka Sarpras memerlukan analisis penggunaan agar proses peninjauan dapat difinalisasi.
                        </p>
                    </div>
                </div>
                <div class="flex items-center gap-2 flex-wrap">
                    <button v-for="it in pendingCatatanItems" :key="it.id"
                            @click="openAnalisisModal(it)"
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-xs font-medium transition cursor-pointer shadow-2xs">
                        <FileText class="w-3.5 h-3.5 text-slate-300" />
                        <span>Tulis Analisis: {{ it.kebutuhan }}</span>
                    </button>
                </div>
            </div>

            <!-- Info Banner jika ada Item dengan Penyesuaian Volume/Satuan oleh Waka (Clean White Surface) -->
            <div v-if="adjustedCatatanItems.length > 0" class="mb-5 p-3.5 rounded-xl bg-white border border-slate-200/80 shadow-2xs flex items-start gap-3">
                <div class="w-8 h-8 rounded-lg bg-amber-50 text-amber-600 flex items-center justify-center shrink-0 border border-amber-200/60">
                    <AlertCircle class="w-4 h-4" />
                </div>
                <div class="min-w-0 flex-1">
                    <h4 class="text-xs font-bold text-slate-900 flex items-center gap-2 flex-wrap">
                        <span>Penyesuaian Volume / Satuan oleh Waka</span>
                        <span class="text-slate-300 font-normal">•</span>
                        <span class="text-amber-700 font-semibold text-[11px]">{{ adjustedCatatanItems.length }} barang disesuaikan</span>
                    </h4>
                    <div class="flex flex-wrap gap-1.5 mt-2">
                        <span v-for="adj in adjustedCatatanItems" :key="adj.id"
                              class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-slate-50 border border-slate-200/80 text-[11px] text-slate-700">
                            <span class="font-semibold text-slate-900">{{ adj.kebutuhan }}:</span>
                            <span class="font-bold text-amber-700">{{ adj.volume }} {{ adj.satuan }}</span>
                            <span class="text-slate-400 text-[10px]">(usulan {{ adj.volume_usulan }} {{ adj.satuan_usulan || adj.satuan }})</span>
                        </span>
                    </div>
                </div>
            </div>

            <!-- Banner Semua Analisis Catatan Telah Lengkap (Clean) -->
            <div v-if="pendingCatatanItems.length === 0 && itemsWithCatatan.length > 0 && completedCatatanItems.length === itemsWithCatatan.length && submission?.status !== 'selesai'" 
                 class="mb-5 p-3 rounded-xl bg-white border border-emerald-200/80 shadow-2xs flex items-center gap-2.5">
                <CheckCircle2 class="w-4 h-4 text-emerald-600 shrink-0" />
                <span class="text-xs text-slate-600">
                    <strong class="text-slate-900 font-semibold">Analisis Penggunaan Lengkap:</strong> Seluruh barang telah dilengkapi analisis penggunaan dan siap difinalisasi oleh Waka Sarpras.
                </span>
            </div>

            <!-- Main Content: Unified Card -->
            <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-visible">
                
                <!-- Table Card Header -->
                <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between flex-wrap gap-2">
                    <div>
                        <h3 class="text-sm font-bold text-slate-900">Program Kegiatan &amp; Rincian Barang</h3>
                        <p class="text-xs text-slate-400 mt-0.5">Daftar usulan kegiatan yang diajukan beserta spesifikasi kebutuhan</p>
                    </div>
                    <div class="text-xs font-semibold text-slate-500 bg-slate-50 px-2.5 py-1 rounded-lg border border-slate-100">
                        {{ submission?.programs?.length || 0 }} Program • {{ totalItemsCount }} Item
                    </div>
                </div>

                <!-- Empty State -->
                <div v-if="!submission?.programs || submission.programs.length === 0" 
                     class="py-16 px-4 text-center">
                    <div class="w-12 h-12 rounded-xl bg-slate-50 text-slate-400 flex items-center justify-center mx-auto mb-3">
                        <FileText class="w-6 h-6 stroke-[1.5]" />
                    </div>
                    <h4 class="text-sm font-bold text-slate-800 mb-1">Belum Ada Program Kegiatan</h4>
                    <p class="text-xs text-slate-400 max-w-sm mx-auto mb-4">
                        Mulai susun usulan RKA dengan menambahkan kegiatan dan rincian barang yang dibutuhkan unit Anda.
                    </p>
                    <Link v-if="canEdit" :href="route('rka.program.create')"
                          class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-emerald-500 hover:bg-emerald-600 text-white text-xs font-bold transition shadow-xs cursor-pointer">
                        <Plus class="w-4 h-4" stroke-width="2.5" />
                        Tambah Program Pertama
                    </Link>
                </div>

                <!-- Program List inside Unified Container -->
                <div v-else class="divide-y divide-slate-100">
                    <div v-for="(program, pIdx) in submission.programs" :key="program.id" class="group">
                        
                        <!-- Section Program Bar (Subtle & Clean) -->
                        <div class="px-4 sm:px-5 py-3 bg-slate-50/70 border-y border-slate-100 flex items-center justify-between flex-wrap gap-2.5">
                            <div class="flex items-center gap-2 flex-wrap min-w-0">
                                <span class="text-xs font-bold text-emerald-600">{{ pIdx + 1 }}.</span>
                                <h4 class="text-xs font-bold text-slate-800 tracking-tight break-words">{{ program.nama_program }}</h4>
                                <span v-if="program.kategori_label" class="inline-flex items-center text-[10px] sm:text-[11px] font-semibold text-emerald-700 bg-emerald-50 px-2 py-0.5 rounded-md border border-emerald-100">
                                    {{ program.kategori_label }}
                                </span>
                                <span v-if="program.dikunci_pengaju" class="inline-flex items-center gap-1 text-[10px] font-semibold text-slate-500 bg-white px-2 py-0.5 rounded-md border border-slate-200/80">
                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                    Sudah Ditinjau
                                </span>
                                <span v-else-if="hasLockedPrograms" class="inline-flex items-center gap-1 text-[10px] font-semibold text-blue-700 bg-blue-50 px-2 py-0.5 rounded-md border border-blue-200/70">
                                    <span class="w-1.5 h-1.5 rounded-full bg-blue-500"></span>
                                    Program Susulan
                                </span>
                                <span class="text-[11px] text-slate-400 font-medium shrink-0">({{ program.items?.length || 0 }} item)</span>
                            </div>

                            <div v-if="canEdit && !program.dikunci_pengaju" class="flex items-center gap-1.5 shrink-0">
                                <Link :href="route('rka.program.edit', program.id)"
                                      class="inline-flex items-center gap-1 px-2.5 py-1 text-xs font-semibold text-amber-700 bg-amber-50 hover:bg-amber-100 rounded-lg border border-amber-200/60 transition active:scale-95 cursor-pointer"
                                      title="Edit Kegiatan & Item">
                                    <Pencil class="w-3.5 h-3.5 text-amber-600" />
                                    <span>Edit</span>
                                </Link>
                                <button @click="confirmDeleteProgram(program)"
                                        class="inline-flex items-center gap-1 px-2.5 py-1 text-xs font-semibold text-rose-700 bg-rose-50 hover:bg-rose-100 rounded-lg border border-rose-200/60 transition active:scale-95 cursor-pointer"
                                        title="Hapus Kegiatan">
                                    <Trash2 class="w-3.5 h-3.5 text-rose-600" />
                                    <span>Hapus</span>
                                </button>
                            </div>
                        </div>

                        <!-- Estimasi Waktu Pelaksanaan Kegiatan (Clean, No Colored Borders) -->
                        <div v-if="getWaktuText(program.estimasi_waktu)" class="px-4 sm:px-5 py-2 bg-slate-50/50 border-b border-slate-100 flex items-center flex-wrap gap-2 text-xs">
                            <span class="text-slate-500 font-medium text-[11px] flex items-center gap-1.5">
                                <Calendar class="w-3.5 h-3.5 text-slate-400 shrink-0" />
                                Usulan Pelaksanaan:
                            </span>
                            <span v-if="getSemester(program.estimasi_waktu)" class="font-semibold text-slate-800 text-xs">
                                {{ getSemester(program.estimasi_waktu) }}
                            </span>
                            <span v-if="getSemester(program.estimasi_waktu) && getDueDate(program.estimasi_waktu)" class="text-slate-300">
                                •
                            </span>
                            <span v-if="getDueDate(program.estimasi_waktu)" class="font-medium text-slate-600 text-xs flex items-center gap-1.5">
                                <Clock class="w-3.5 h-3.5 text-slate-400" />
                                Due Date: {{ formatDueMonthYear(getDueDate(program.estimasi_waktu)) }}
                            </span>
                            <span v-if="!getSemester(program.estimasi_waktu) && !getDueDate(program.estimasi_waktu)" class="font-medium text-slate-700 text-xs">
                                {{ getWaktuText(program.estimasi_waktu) }}
                            </span>
                        </div>

                        <!-- Items Table Desktop View (hidden md:block) -->
                        <div class="hidden md:block overflow-x-auto">
                            <table class="w-full min-w-[700px] border-collapse text-left text-xs">
                                <thead>
                                    <tr class="border-b border-slate-100 text-[11px] font-bold text-slate-400 uppercase tracking-wider">
                                        <th class="py-2.5 px-4 w-10 text-center">No</th>
                                        <th class="py-2.5 px-3 min-w-[200px]">Kebutuhan / Barang</th>
                                        <th class="py-2.5 px-3 min-w-[180px]">Spesifikasi</th>
                                        <th class="py-2.5 px-3 w-16 text-center">Vol</th>
                                        <th class="py-2.5 px-3 w-20 text-center">Satuan</th>
                                        <th class="py-2.5 px-3 w-20 text-center">Ref</th>
                                        <th class="py-2.5 px-4 min-w-[150px] text-center">Status Keputusan</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    <template v-for="(item, iIdx) in program.items" :key="item.id">
                                        <!-- Main Item Row -->
                                        <tr class="hover:bg-slate-50/50 transition">
                                            <td class="py-3 px-4 text-center text-slate-400 font-medium text-xs align-top">
                                                {{ iIdx + 1 }}
                                            </td>
                                            <td class="py-3 px-3 font-semibold text-slate-800 align-top">
                                                {{ item.kebutuhan }}
                                            </td>
                                            <td class="py-3 px-3 text-slate-500 leading-relaxed align-top">
                                                {{ item.spesifikasi || '-' }}
                                            </td>
                                            <td class="py-3 px-3 text-center font-bold text-slate-800 align-top">
                                                <span>{{ item.volume }}</span>
                                                <span v-if="isAdjustedByWaka(item)" class="block text-[10px] font-normal text-slate-400 line-through">
                                                    {{ item.volume_usulan }}
                                                </span>
                                            </td>
                                            <td class="py-3 px-3 text-center text-slate-500 align-top">
                                                <span>{{ item.satuan }}</span>
                                                <span v-if="item.satuan_usulan && item.satuan_usulan !== item.satuan" class="block text-[10px] text-slate-400 line-through">
                                                    {{ item.satuan_usulan }}
                                                </span>
                                            </td>
                                            <td class="py-3 px-3 text-center align-top">
                                                <a v-if="item.link_referensi" 
                                                   :href="item.link_referensi.startsWith('http') ? item.link_referensi : 'https://' + item.link_referensi" 
                                                   target="_blank" 
                                                   class="inline-flex items-center gap-1 text-emerald-600 hover:text-emerald-700 font-medium">
                                                    <span>Link</span>
                                                    <ExternalLink class="w-3 h-3" />
                                                </a>
                                                <span v-else class="text-slate-300">-</span>
                                            </td>

                                            <!-- Status Peninjauan Waka (Clean) -->
                                            <td class="py-3 px-4 text-center align-top whitespace-nowrap">
                                                <span v-if="item.keputusan === 'disetujui'" 
                                                      class="inline-flex items-center gap-1.5 text-xs font-semibold text-emerald-600">
                                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                                    Disetujui
                                                </span>
                                                <div v-else-if="item.keputusan === 'disetujui_dengan_catatan'" class="inline-flex flex-col items-center">
                                                    <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-amber-600">
                                                        <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                                                        Disetujui dg Catatan
                                                    </span>
                                                    <span v-if="isAdjustedByWaka(item)" class="text-[10px] font-semibold text-amber-700 mt-0.5">
                                                        Sebanyak {{ item.volume }} {{ item.satuan }} (diubah Waka)
                                                    </span>
                                                </div>
                                                <span v-else-if="item.keputusan === 'belum_disetujui' || item.keputusan === 'ditolak'" 
                                                      class="inline-flex items-center gap-1.5 text-xs font-semibold text-rose-600">
                                                    <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span>
                                                    Belum Disetujui
                                                </span>
                                                <span v-else-if="submission?.status === 'diajukan' || submission?.status === 'diperiksa'"
                                                      class="inline-flex items-center gap-1.5 text-xs font-medium text-slate-500">
                                                    <span class="w-1.5 h-1.5 rounded-full bg-slate-400"></span>
                                                    Sedang Ditinjau
                                                </span>
                                                <span v-else class="text-slate-300 text-xs font-medium">-</span>
                                            </td>
                                        </tr>

                                        <!-- Full-Width Detail Row (Sepanjang List Item): Catatan Waka & Analisis Penggunaan -->
                                        <tr v-if="hasItemDetails(item)" class="bg-slate-50/40">
                                            <td colspan="7" class="pt-1 pb-3.5 px-4 sm:px-5">
                                                <div class="space-y-2.5 w-full">
                                                    <!-- Khusus Item Disetujui dengan Catatan -->
                                                    <template v-if="item.keputusan === 'disetujui_dengan_catatan'">
                                                        <!-- Info Penyesuaian Volume oleh Waka -->
                                                        <div v-if="isAdjustedByWaka(item)" class="text-xs w-full bg-white border border-slate-200/80 rounded-lg px-3.5 py-2 text-slate-700 flex items-center justify-between flex-wrap gap-2">
                                                            <span class="flex items-center gap-2">
                                                                <span class="w-1.5 h-1.5 rounded-full bg-amber-500 shrink-0"></span>
                                                                <span>Disetujui sebanyak <strong class="font-semibold text-slate-900">{{ item.volume }} {{ item.satuan }}</strong> (diubah oleh Waka Sarpras).</span>
                                                            </span>
                                                            <span class="text-[11px] text-slate-400">
                                                                Usulan awal: <span class="line-through">{{ item.volume_usulan }} {{ item.satuan_usulan || item.satuan }}</span>
                                                            </span>
                                                        </div>

                                                        <!-- Catatan Waka -->
                                                        <div v-if="item.catatan || item.catatan_penolakan" class="text-xs w-full">
                                                            <span class="text-[10px] font-semibold text-slate-400 block mb-1">Catatan Waka:</span>
                                                            <p class="text-slate-800 bg-white border border-slate-200/80 rounded-lg px-3.5 py-2 leading-relaxed text-xs">
                                                                {{ item.catatan || item.catatan_penolakan }}
                                                            </p>
                                                        </div>

                                                        <!-- Analisis Penggunaan: Jika Sudah Diisi (Clean & Minimalist) -->
                                                        <div v-if="item.analisis_penggunaan" class="text-xs pt-0.5 w-full">
                                                            <div class="flex items-center justify-between mb-1">
                                                                <span class="text-[10px] font-semibold text-slate-400 uppercase tracking-wider">
                                                                    Analisis Penggunaan:
                                                                </span>
                                                                <button v-if="canEdit && !program.dikunci_pengaju" @click="openAnalisisModal(item, program)" 
                                                                        class="inline-flex items-center gap-1 text-[11px] font-semibold text-amber-600 hover:text-amber-700 hover:underline cursor-pointer">
                                                                    <Pencil class="w-3 h-3 text-amber-600" />
                                                                    <span>Edit</span>
                                                                </button>
                                                            </div>
                                                            <p class="text-slate-800 bg-white border border-slate-200/80 rounded-lg px-3.5 py-2 leading-relaxed text-xs font-normal">
                                                                {{ item.analisis_penggunaan }}
                                                            </p>
                                                        </div>

                                                        <!-- Analisis Penggunaan: Belum Diisi -->
                                                        <div v-else-if="isAnalisisRequired(item)" class="pt-0.5 flex items-center justify-between gap-3 flex-wrap bg-amber-50/60 border border-amber-200/70 rounded-lg px-3.5 py-2.5 w-full">
                                                            <div class="text-xs text-amber-800 flex items-center gap-2">
                                                                <span class="w-1.5 h-1.5 rounded-full bg-amber-500 shrink-0"></span>
                                                                <span v-if="isAdjustedByWaka(item)">
                                                                    Disetujui sebanyak <strong>{{ item.volume }} {{ item.satuan }}</strong> (diubah Waka dari {{ item.volume_usulan }} {{ item.satuan_usulan || item.satuan }}). <strong>Wajib</strong> menuliskan analisis penggunaan sebelum peninjauan diselesaikan.
                                                                </span>
                                                                <span v-else>Item ini disetujui dengan catatan. <strong>Wajib</strong> menuliskan analisis penggunaan sebelum peninjauan diselesaikan.</span>
                                                            </div>
                                                            <button v-if="canEdit && !program.dikunci_pengaju" @click="openAnalisisModal(item, program)" 
                                                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold shadow-2xs transition cursor-pointer shrink-0">
                                                                <Plus class="w-3.5 h-3.5" stroke-width="2.5" />
                                                                <span>Tulis Analisis Penggunaan</span>
                                                            </button>
                                                        </div>
                                                        <div v-else-if="canEdit && !program.dikunci_pengaju" class="pt-0.5 flex items-center justify-between gap-3 flex-wrap bg-white border border-slate-200/80 rounded-lg px-3.5 py-2.5 w-full">
                                                            <span class="text-xs text-slate-500">
                                                                {{ isAdjustedByWaka(item) ? 'Penyesuaian volume/satuan telah ditetapkan Waka. ' : '' }}Analisis penggunaan bersifat opsional.
                                                            </span>
                                                            <button @click="openAnalisisModal(item, program)" 
                                                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-white hover:bg-slate-50 border border-slate-200 text-slate-700 text-xs font-semibold transition cursor-pointer shrink-0">
                                                                <Plus class="w-3.5 h-3.5 text-slate-500" stroke-width="2.5" />
                                                                <span>Tambah Analisis (Opsional)</span>
                                                            </button>
                                                        </div>
                                                    </template>

                                                    <!-- Jika Disetujui Penuh -->
                                                    <template v-else-if="item.keputusan === 'disetujui'">
                                                        <div v-if="item.catatan" class="text-xs w-full">
                                                            <span class="text-[10px] font-semibold text-slate-400 block mb-1">Catatan Waka:</span>
                                                            <p class="text-slate-800 bg-white border border-slate-200/80 rounded-lg px-3.5 py-2 leading-relaxed text-xs">
                                                                {{ item.catatan }}
                                                            </p>
                                                        </div>
                                                        <div v-if="item.analisis_penggunaan" class="text-xs pt-0.5 w-full">
                                                            <span class="text-[10px] font-semibold text-slate-400 uppercase tracking-wider block mb-1">Analisis Penggunaan:</span>
                                                            <p class="text-slate-800 bg-white border border-slate-200/80 rounded-lg px-3.5 py-2 leading-relaxed text-xs font-normal">
                                                                {{ item.analisis_penggunaan }}
                                                            </p>
                                                        </div>
                                                    </template>

                                                    <!-- Jika Belum Disetujui -->
                                                    <template v-else-if="item.keputusan === 'belum_disetujui' || item.keputusan === 'ditolak'">
                                                        <div v-if="item.catatan || item.catatan_penolakan" class="p-3 rounded-lg bg-rose-50/60 border border-rose-200/80 text-xs text-rose-900 leading-relaxed w-full">
                                                            <span class="font-bold block text-rose-800 text-[10px] uppercase tracking-wide mb-1">Catatan Alasan Belum Disetujui:</span>
                                                            {{ item.catatan || item.catatan_penolakan }}
                                                        </div>
                                                    </template>

                                                    <!-- Default jika belum diputuskan tapi ada analisis -->
                                                    <template v-else-if="item.analisis_penggunaan">
                                                        <div class="text-xs w-full">
                                                            <span class="text-[10px] font-semibold text-slate-400 uppercase tracking-wider block mb-1">Analisis Penggunaan:</span>
                                                            <p class="text-slate-800 bg-white border border-slate-200/80 rounded-lg px-3.5 py-2 leading-relaxed text-xs font-normal">
                                                                {{ item.analisis_penggunaan }}
                                                            </p>
                                                        </div>
                                                    </template>
                                                </div>
                                            </td>
                                        </tr>
                                    </template>
                                </tbody>
                            </table>
                        </div>

                        <!-- Items Mobile Card View (block md:hidden) -->
                        <div class="block md:hidden divide-y divide-slate-100">
                            <div v-for="(item, iIdx) in program.items" :key="item.id" class="p-4 space-y-3 bg-white">
                                <!-- Top Row: No, Nama Kebutuhan & Status Keputusan -->
                                <div class="flex items-start justify-between gap-2.5">
                                    <div class="flex items-start gap-2.5 min-w-0">
                                        <span class="w-6 h-6 rounded-lg bg-emerald-50 text-emerald-700 font-bold text-xs flex items-center justify-center shrink-0 border border-emerald-200/60 mt-0.5">
                                            {{ iIdx + 1 }}
                                        </span>
                                        <div>
                                            <h5 class="text-sm font-bold text-slate-900 leading-snug break-words">
                                                {{ item.kebutuhan }}
                                            </h5>
                                            <!-- Chips: Volume & Satuan & Ref Link -->
                                            <div class="flex items-center gap-2 flex-wrap mt-1.5">
                                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-slate-100 text-slate-700 text-[11px] font-medium border border-slate-200/70">
                                                    <span class="text-slate-400 text-[10px]">Vol:</span>
                                                    <strong class="font-extrabold text-slate-800">{{ item.volume }}</strong>
                                                    <span class="text-slate-500">{{ item.satuan }}</span>
                                                    <span v-if="isAdjustedByWaka(item)" class="text-[10px] text-slate-400 line-through ml-0.5">({{ item.volume_usulan }} {{ item.satuan_usulan || item.satuan }})</span>
                                                </span>

                                                <a v-if="item.link_referensi" 
                                                   :href="item.link_referensi.startsWith('http') ? item.link_referensi : 'https://' + item.link_referensi" 
                                                   target="_blank" 
                                                   class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-emerald-50 text-emerald-700 text-[11px] font-semibold border border-emerald-200/80 hover:bg-emerald-100 active:scale-95 transition">
                                                    <ExternalLink class="w-3 h-3 text-emerald-600" />
                                                    <span>Ref Link</span>
                                                </a>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Status Keputusan Badge (Clean Pill) -->
                                    <div class="shrink-0">
                                        <span v-if="item.keputusan === 'disetujui'" 
                                              class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200/70">
                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                            Disetujui
                                        </span>
                                        <span v-else-if="item.keputusan === 'disetujui_dengan_catatan'" 
                                              class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold bg-amber-50 text-amber-700 border border-amber-200/70">
                                            <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                                            Catatan
                                        </span>
                                        <span v-else-if="item.keputusan === 'belum_disetujui' || item.keputusan === 'ditolak'" 
                                              class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold bg-rose-50 text-rose-700 border border-rose-200/70">
                                            <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span>
                                            Belum Disetujui
                                        </span>
                                        <span v-else-if="submission?.status === 'diajukan' || submission?.status === 'diperiksa'"
                                              class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-medium bg-slate-100 text-slate-600">
                                            <span class="w-1.5 h-1.5 rounded-full bg-slate-400"></span>
                                            Ditinjau
                                        </span>
                                        <span v-else class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-medium text-slate-400 bg-slate-50 border border-slate-100">
                                            Draf
                                        </span>
                                    </div>
                                </div>

                                <!-- Spesifikasi (Full Width Callout) -->
                                <div class="p-3 rounded-xl bg-slate-50/80 border border-slate-200/70 text-xs">
                                    <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block mb-1">
                                        Spesifikasi Teknis:
                                    </span>
                                    <p class="text-slate-700 font-normal leading-relaxed break-words">
                                        {{ item.spesifikasi || '-' }}
                                    </p>
                                </div>

                                <!-- Catatan Waka & Analisis Penggunaan (Khusus Mobile) -->
                                <div v-if="hasItemDetails(item)" class="space-y-2.5 pt-1">
                                    <!-- Disetujui dengan Catatan -->
                                    <template v-if="item.keputusan === 'disetujui_dengan_catatan'">
                                        <!-- Penyesuaian Volume Waka -->
                                        <div v-if="isAdjustedByWaka(item)" class="p-3 rounded-xl bg-white border border-slate-200/80 text-xs text-slate-700 flex items-center gap-2">
                                            <span class="w-1.5 h-1.5 rounded-full bg-amber-500 shrink-0"></span>
                                            <span>
                                                Disetujui <strong class="text-slate-900">{{ item.volume }} {{ item.satuan }}</strong>
                                                <span class="text-slate-400 ml-1">(usulan <span class="line-through">{{ item.volume_usulan }} {{ item.satuan_usulan || item.satuan }}</span>)</span>
                                            </span>
                                        </div>

                                        <!-- Catatan Waka -->
                                        <div v-if="item.catatan || item.catatan_penolakan" class="p-3 rounded-xl bg-slate-50 border border-slate-200/80 text-xs">
                                            <div class="flex items-center gap-1.5 text-slate-500 font-bold text-[10px] uppercase tracking-wider mb-1">
                                                <AlertCircle class="w-3.5 h-3.5 text-amber-500 shrink-0" />
                                                <span>Catatan Waka Sarpras:</span>
                                            </div>
                                            <p class="text-slate-800 font-normal leading-relaxed break-words">
                                                {{ item.catatan || item.catatan_penolakan }}
                                            </p>
                                        </div>

                                        <!-- Analisis: Sudah Diisi -->
                                        <div v-if="item.analisis_penggunaan" class="p-3 rounded-xl bg-emerald-50/40 border border-emerald-200/70 text-xs space-y-1.5">
                                            <div class="flex items-center justify-between">
                                                <span class="text-[10px] font-bold text-emerald-800 uppercase tracking-wider">
                                                    Analisis Penggunaan:
                                                </span>
                                                <button v-if="canEdit && !program.dikunci_pengaju" @click="openAnalisisModal(item, program)" 
                                                        class="inline-flex items-center gap-1 text-[11px] font-bold text-amber-600 hover:text-amber-700 active:scale-95 transition cursor-pointer">
                                                    <Pencil class="w-3 h-3 text-amber-600" />
                                                    <span>Edit Analisis</span>
                                                </button>
                                            </div>
                                            <p class="text-slate-800 leading-relaxed font-normal break-words">
                                                {{ item.analisis_penggunaan }}
                                            </p>
                                        </div>

                                        <!-- Analisis: Belum Diisi -->
                                        <div v-else-if="isAnalisisRequired(item)" class="p-3.5 rounded-xl bg-amber-50 border border-amber-300 space-y-2">
                                            <div class="text-xs text-amber-900 flex items-start gap-2">
                                                <AlertCircle class="w-4 h-4 text-amber-600 shrink-0 mt-0.5" />
                                                <span v-if="isAdjustedByWaka(item)" class="leading-snug">
                                                    Disetujui sebanyak <strong>{{ item.volume }} {{ item.satuan }}</strong> (diubah Waka dari {{ item.volume_usulan }} {{ item.satuan_usulan || item.satuan }}). <strong>Wajib</strong> mengisi analisis penggunaan agar disetujui final.
                                                </span>
                                                <span v-else class="leading-snug">Disetujui dg catatan. <strong>Wajib</strong> mengisi analisis penggunaan agar disetujui final.</span>
                                            </div>
                                            <button v-if="canEdit && !program.dikunci_pengaju" @click="openAnalisisModal(item, program)" 
                                                    class="w-full inline-flex items-center justify-center gap-2 py-2 px-3 rounded-xl bg-emerald-600 hover:bg-emerald-700 active:scale-95 text-white text-xs font-bold shadow-xs transition cursor-pointer">
                                                <Plus class="w-3.5 h-3.5" stroke-width="2.5" />
                                                <span>Tulis Analisis Penggunaan</span>
                                            </button>
                                        </div>
                                        <div v-else-if="canEdit && !program.dikunci_pengaju" class="p-3 rounded-xl bg-white border border-slate-200/80 space-y-2">
                                            <p class="text-[11px] text-slate-500 leading-snug">
                                                {{ isAdjustedByWaka(item) ? 'Volume/satuan sudah ditetapkan Waka. ' : '' }}Analisis penggunaan bersifat opsional.
                                            </p>
                                            <button @click="openAnalisisModal(item, program)" 
                                                    class="w-full inline-flex items-center justify-center gap-1.5 py-2 px-3 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold transition cursor-pointer">
                                                <Plus class="w-3.5 h-3.5 text-slate-500" stroke-width="2.5" />
                                                <span>Tambah Analisis (Opsional)</span>
                                            </button>
                                        </div>
                                    </template>

                                    <!-- Disetujui Penuh -->
                                    <template v-else-if="item.keputusan === 'disetujui'">
                                        <div v-if="item.catatan" class="p-3 rounded-xl bg-slate-50 border border-slate-200/80 text-xs">
                                            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block mb-1">Catatan Waka:</span>
                                            <p class="text-slate-800 font-normal leading-relaxed break-words">{{ item.catatan }}</p>
                                        </div>
                                        <div v-if="item.analisis_penggunaan" class="p-3 rounded-xl bg-emerald-50/40 border border-emerald-200/70 text-xs">
                                            <span class="text-[10px] font-bold uppercase tracking-wider text-emerald-800 block mb-1">Analisis Penggunaan:</span>
                                            <p class="text-slate-800 font-normal leading-relaxed break-words">{{ item.analisis_penggunaan }}</p>
                                        </div>
                                    </template>

                                    <!-- Belum Disetujui / Ditolak -->
                                    <template v-else-if="item.keputusan === 'belum_disetujui' || item.keputusan === 'ditolak'">
                                        <div v-if="item.catatan || item.catatan_penolakan" class="p-3 rounded-xl bg-rose-50/60 border border-rose-200/80 text-xs leading-relaxed">
                                            <span class="font-bold block text-rose-800 text-[10px] uppercase tracking-wide mb-1">Alasan Belum Disetujui:</span>
                                            <p class="text-rose-900 font-normal break-words">{{ item.catatan || item.catatan_penolakan }}</p>
                                        </div>
                                    </template>

                                    <!-- Default Analisis jika ada tapi belum diputuskan -->
                                    <template v-else-if="item.analisis_penggunaan">
                                        <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/80 text-xs">
                                            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block mb-1">Analisis Penggunaan:</span>
                                            <p class="text-slate-800 font-normal leading-relaxed break-words">{{ item.analisis_penggunaan }}</p>
                                        </div>
                                    </template>
                                </div>

                            </div>
                        </div>

                    </div>
                </div>

                <!-- Footer Clean Summary -->
                <div v-if="submission?.programs?.length > 0" class="px-4 sm:px-5 py-3 bg-slate-50/50 border-t border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-xs text-slate-500">
                    <span class="font-medium text-slate-700">Total usulan: {{ submission.programs.length }} kegiatan ({{ totalItemsCount }} item)</span>
                    <span v-if="submission.status === 'draft'" class="text-slate-500">
                        Pastikan data lengkap, lalu klik <strong>Ajukan RKA</strong> untuk mengirim ke Waka.
                    </span>
                    <span v-else-if="pendingCatatanItems.length > 0" class="text-amber-700 font-bold">
                        ⚠️ Terdapat {{ pendingCatatanItems.length }} item memerlukan analisis penggunaan Anda.
                    </span>
                    <span v-else-if="submission.status === 'diajukan' || submission.status === 'diperiksa'" class="text-emerald-700 font-medium">
                        ✓ Usulan sedang dalam proses peninjauan Waka Sarpras.
                    </span>
                    <span v-else-if="submission.status === 'selesai' && canAddSusulan" class="text-slate-500">
                        Peninjauan selesai. Anda masih dapat menambah <strong>Program Susulan</strong> selama periode aktif dan belum difinalisasi ARKAS.
                    </span>
                </div>
            </div>
        </div>

        <!-- Modal Sertakan / Edit Analisis Penggunaan -->
        <div v-if="showAnalisisModal" class="fixed inset-0 z-50 flex items-end sm:items-center justify-center p-0 sm:p-4 bg-slate-900/60 backdrop-blur-xs">
            <div class="bg-white rounded-t-3xl sm:rounded-2xl max-w-lg w-full p-5 sm:p-6 shadow-2xl border border-slate-200 animate-in fade-in zoom-in duration-150 max-h-[90vh] overflow-y-auto">
                <div class="flex items-center justify-between pb-3.5 border-b border-slate-100">
                    <div class="flex items-center gap-2.5">
                        <div class="w-8 h-8 rounded-lg bg-slate-100 text-slate-700 flex items-center justify-center shrink-0">
                            <FileText class="w-4 h-4" />
                        </div>
                        <div>
                            <h3 class="text-xs font-bold text-slate-900">
                                Sertakan Analisis Penggunaan
                            </h3>
                            <p class="text-[11px] text-slate-400">
                                {{ activeProgram?.nama_program || 'Program Kegiatan' }}
                            </p>
                        </div>
                    </div>
                    <button @click="closeAnalisisModal" class="p-1 rounded-lg text-slate-400 hover:text-slate-600 hover:bg-slate-100 transition cursor-pointer">
                        <X class="w-4 h-4" />
                    </button>
                </div>

                <div class="py-4 space-y-3.5">
                    <!-- Info Barang -->
                    <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-200/80 flex items-center justify-between text-xs">
                        <div>
                            <span class="text-[10px] font-semibold text-slate-400 uppercase tracking-wider block">Barang / Kebutuhan</span>
                            <span class="text-xs font-bold text-slate-800">{{ activeItem?.kebutuhan }}</span>
                        </div>
                        <div class="text-right">
                            <span class="text-[10px] font-semibold text-slate-400 uppercase tracking-wider block">Volume &amp; Satuan</span>
                            <span class="text-xs font-bold text-slate-800">{{ activeItem?.volume }} {{ activeItem?.satuan }}</span>
                            <span v-if="isAdjustedByWaka(activeItem)" class="block text-[10px] text-amber-700 font-medium">
                                Usulan awal: {{ activeItem?.volume_usulan }} {{ activeItem?.satuan_usulan || activeItem?.satuan }}
                            </span>
                        </div>
                    </div>

                    <!-- Catatan Waka -->
                    <div v-if="activeItem?.catatan || activeItem?.catatan_penolakan" class="p-2.5 rounded-xl bg-slate-50 border border-slate-200 text-xs text-slate-700">
                        <span class="font-semibold block text-slate-500 text-[10px] uppercase tracking-wider mb-1 flex items-center gap-1">
                            <MessageSquare class="w-3 h-3 text-slate-400 shrink-0" />
                            Catatan dari Waka Sarpras:
                        </span>
                        <p class="text-slate-800 leading-relaxed font-normal">{{ activeItem.catatan || activeItem.catatan_penolakan }}</p>
                    </div>

                    <!-- Textarea Analisis Penggunaan -->
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">
                            Penjabaran / Analisis Penggunaan <span class="text-rose-500">*</span>
                        </label>

                        <!-- Template helpers -->
                        <div class="flex items-center gap-1.5 flex-wrap mb-2">
                            <span class="text-[10px] text-slate-400 font-medium">Bantuan format:</span>
                            <button type="button" @click="insertTemplate('rombel')" class="text-[10px] font-medium px-2 py-0.5 rounded-md bg-slate-100 hover:bg-slate-200 text-slate-700 transition cursor-pointer">
                                + Rombel / Siswa
                            </button>
                            <button type="button" @click="insertTemplate('kegiatan')" class="text-[10px] font-medium px-2 py-0.5 rounded-md bg-slate-100 hover:bg-slate-200 text-slate-700 transition cursor-pointer">
                                + Kegiatan
                            </button>
                            <button type="button" @click="insertTemplate('distribusi')" class="text-[10px] font-medium px-2 py-0.5 rounded-md bg-slate-100 hover:bg-slate-200 text-slate-700 transition cursor-pointer">
                                + Distribusi Ruangan
                            </button>
                        </div>

                        <textarea v-model="analisisForm.text" rows="4"
                                  placeholder="Jelaskan dasar perhitungan, peruntukan praktikum, atau kebutuhan operasional barang ini..."
                                  class="w-full px-3 py-2.5 rounded-xl border border-slate-200 bg-white text-xs text-slate-800 placeholder:text-slate-400 focus:outline-none focus:ring-1 focus:ring-emerald-500 resize-none transition leading-relaxed"></textarea>
                        <span class="text-[10px] text-slate-400 mt-1 block">Minimal 5 karakter. Analisis ini akan langsung diterima Waka Sarpras untuk menyelesaikan peninjauan.</span>
                    </div>
                </div>

                <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2.5">
                    <button type="button" @click="closeAnalisisModal" :disabled="analisisForm.submitting"
                            class="px-4 py-2 rounded-xl border border-slate-200 hover:bg-slate-50 text-xs font-semibold text-slate-600 transition cursor-pointer disabled:opacity-50">
                        Batal
                    </button>
                    <button type="button" @click="saveAnalisis" :disabled="analisisForm.submitting"
                            class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-xs font-bold text-white transition shadow-xs cursor-pointer disabled:opacity-50 flex items-center gap-1.5">
                        <span v-if="analisisForm.submitting" class="w-3.5 h-3.5 border-2 border-white border-t-transparent rounded-full animate-spin"></span>
                        <span>Simpan &amp; Kirim Analisis</span>
                    </button>
                </div>
            </div>
        </div>

    </AuthenticatedLayout>
</template>

