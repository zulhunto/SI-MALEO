<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { ref, computed, reactive, watch } from 'vue';
import { useToast } from '@/Composables/useToast';
import { showConfirm } from '@/Utils/alert';
import { 
    ArrowLeft, FileText, FileSpreadsheet, CheckCircle2, 
    Check, ExternalLink, Calendar, Clock, ChevronDown, ChevronUp
} from 'lucide-vue-next';

const props = defineProps({
    submission: {
        type: Object,
        required: true,
    },
    pengajuUnit: {
        type: String,
        default: '-',
    },
});

const { addToast } = useToast();

const savingStatus = ref(false);
const finishingReview = ref(false);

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

const satuanOptions = [
    'Unit',
    'Buah',
    'Set',
    'Paket',
    'Pcs',
    'Pack',
    'Dus',
    'Oh',
    'Roll',
    'Box',
    'Rim',
    'Lembar',
    'Meter',
    'Lusin',
    'Batang',
    'Botol',
    'Kg',
    'Pasang',
    'Eksemplar',
    'Liter',
];

function matchStandardSatuan(satuan) {
    const clean = String(satuan || '').trim().toLowerCase();
    return satuanOptions.find(opt => opt.toLowerCase() === clean) || null;
}

function resolveItemVolume(state, fallbackVolume) {
    const parsed = parseInt(state?.volume, 10);
    return Number.isFinite(parsed) && parsed > 0 ? parsed : (parseInt(fallbackVolume, 10) || 1);
}

function resolveItemSatuan(state, fallbackSatuan) {
    if (!state) return fallbackSatuan || 'Unit';
    if (state.satuan_type === 'Lainnya') {
        return (state.satuan_custom || '').trim();
    }
    return state.satuan_type || state.satuan || fallbackSatuan || 'Unit';
}

function isLongCatatan(text) {
    const str = String(text || '');
    return str.includes('\n') || str.length > 26;
}

function hasItemQtyChanged(item) {
    const state = itemForms[item.id];
    if (!state) return false;
    const vol = resolveItemVolume(state, item.volume);
    const sat = resolveItemSatuan(state, item.satuan);
    return vol !== state.orig_volume || sat !== state.orig_satuan;
}

function isItemAnalisisRequired(item) {
    const state = itemForms[item.id];
    if (!state || state.keputusan !== 'disetujui_dengan_catatan') return false;
    return hasItemQtyChanged(item) ? Boolean(state.wajib_analisis) : true;
}

function buildItemFormState(item) {
    const origVolume = Number(item.volume_usulan ?? item.volume);
    const origSatuan = item.satuan_usulan ?? item.satuan ?? 'Unit';
    const currentSatuan = item.satuan || 'Unit';
    const matched = matchStandardSatuan(currentSatuan);
    const hadQtyChange = item.volume_usulan !== null && (Number(item.volume_usulan) !== Number(item.volume) || item.satuan_usulan !== item.satuan);

    return {
        keputusan: item.keputusan || '',
        catatan: item.catatan || item.catatan_penolakan || '',
        harga_satuan: Number(item.harga_satuan || 0),
        status_tindak_lanjut: item.status_tindak_lanjut || '',
        volume: Number(item.volume),
        satuan: currentSatuan,
        satuan_type: matched || 'Lainnya',
        satuan_custom: matched ? '' : currentSatuan,
        orig_volume: origVolume,
        orig_satuan: origSatuan,
        wajib_analisis: hadQtyChange ? Boolean(item.wajib_analisis) : false,
        saving: false,
    };
}

// Local validation state per item
const itemForms = reactive({});
function syncItemForms(submission) {
    submission?.programs?.forEach(program => {
        program.items?.forEach(item => {
            itemForms[item.id] = buildItemFormState(item);
        });
    });
}
syncItemForms(props.submission);

watch(() => props.submission, (newSub) => {
    syncItemForms(newSub);
}, { deep: true });

function onSatuanTypeChange(item) {
    const state = itemForms[item.id];
    if (!state) return;
    if (state.satuan_type === 'Lainnya') {
        state.satuan = (state.satuan_custom || '').trim();
    } else {
        state.satuan = state.satuan_type;
        state.satuan_custom = '';
    }
}

function onKeputusanChange(item) {
    const state = itemForms[item.id];
    if (state.keputusan === 'disetujui') {
        state.status_tindak_lanjut = 'Diprioritaskan';
        if (!state.harga_satuan || state.harga_satuan <= 0) {
            state.harga_satuan = Number(item.harga_satuan || 0);
        }
        resetStateVolumeToOrig(state);
    } else if (state.keputusan === 'disetujui_dengan_catatan') {
        state.status_tindak_lanjut = 'Disetujui dengan Catatan';
        if (!state.harga_satuan || state.harga_satuan <= 0) {
            state.harga_satuan = Number(item.harga_satuan || 0);
        }
    } else if (state.keputusan === 'belum_disetujui') {
        state.status_tindak_lanjut = 'Belum Disetujui';
        state.harga_satuan = 0;
        resetStateVolumeToOrig(state);
    } else {
        state.status_tindak_lanjut = '';
        state.catatan = '';
        state.harga_satuan = 0;
        resetStateVolumeToOrig(state);
    }
}

function resetStateVolumeToOrig(state) {
    state.volume = state.orig_volume;
    const matched = matchStandardSatuan(state.orig_satuan);
    state.satuan = state.orig_satuan;
    state.satuan_type = matched || 'Lainnya';
    state.satuan_custom = matched ? '' : state.orig_satuan;
    state.wajib_analisis = false;
    if (/^Disetujui sebanyak .+ \(diubah dari usulan .+\)\.$/.test((state.catatan || '').trim())) {
        state.catatan = '';
    }
}

const programSaving = reactive({});

function getProgramReviewedCount(program) {
    if (!program.items) return 0;
    return program.items.filter(it => !!itemForms[it.id]?.keputusan).length;
}

function getProgramTotalAnggaran(program) {
    if (!program.items) return 0;
    return program.items.reduce((total, it) => {
        const state = itemForms[it.id];
        if (state?.keputusan === 'disetujui' || state?.keputusan === 'disetujui_dengan_catatan') {
            return total + ((parseFloat(state.harga_satuan) || 0) * resolveItemVolume(state, it.volume));
        }
        return total;
    }, 0);
}

function saveProgram(program) {
    if (!program.items || program.items.length === 0) {
        addToast('Program ini tidak memiliki item untuk divalidasi.', 'warning');
        return;
    }

    const itemsPayload = [];

    for (const item of program.items) {
        const state = itemForms[item.id];
        if (!state || !state.keputusan) {
            continue;
        }

        const effectiveVolume = parseInt(state.volume, 10);
        const effectiveSatuan = resolveItemSatuan(state, item.satuan);

        if (state.keputusan === 'disetujui_dengan_catatan') {
            if (!Number.isFinite(effectiveVolume) || effectiveVolume < 1) {
                addToast(`Volume disetujui untuk item "${item.kebutuhan}" minimal bernilai 1.`, 'error');
                return;
            }
            if (!effectiveSatuan) {
                addToast(`Satuan untuk item "${item.kebutuhan}" wajib diisi.`, 'error');
                return;
            }
        }

        const isQtyChanged = state.keputusan === 'disetujui_dengan_catatan'
            && (effectiveVolume !== state.orig_volume || effectiveSatuan !== state.orig_satuan);

        if (state.keputusan === 'belum_disetujui' && !state.catatan?.trim()) {
            addToast(`Catatan wajib diisi untuk item "${item.kebutuhan}" (Belum Disetujui).`, 'error');
            return;
        }

        if (state.keputusan === 'disetujui_dengan_catatan' && !state.catatan?.trim() && !isQtyChanged) {
            addToast(`Catatan atau perubahan volume/satuan wajib diisi untuk item "${item.kebutuhan}" (Disetujui dengan Catatan).`, 'error');
            return;
        }

        if ((state.keputusan === 'disetujui' || state.keputusan === 'disetujui_dengan_catatan') && (state.harga_satuan === null || state.harga_satuan === '' || state.harga_satuan < 0)) {
            addToast(`Harga satuan wajib diisi untuk item "${item.kebutuhan}" yang disetujui.`, 'error');
            return;
        }

        itemsPayload.push({
            id: item.id,
            keputusan: state.keputusan,
            catatan: state.catatan || '',
            harga_satuan: state.harga_satuan || 0,
            volume: state.keputusan === 'disetujui_dengan_catatan' ? effectiveVolume : state.orig_volume,
            satuan: state.keputusan === 'disetujui_dengan_catatan' ? effectiveSatuan : state.orig_satuan,
            wajib_analisis: state.keputusan === 'disetujui_dengan_catatan' ? (isQtyChanged ? Boolean(state.wajib_analisis) : true) : false,
        });
    }

    if (itemsPayload.length === 0) {
        addToast('Pilih keputusan minimal pada 1 item terlebih dahulu sebelum menyimpan validasi.', 'warning');
        return;
    }

    programSaving[program.id] = true;
    router.post(route('waka.rka.program.validate', program.id), {
        items: itemsPayload,
    }, {
        preserveScroll: true,
        onSuccess: () => {
            addToast(`Validasi ${itemsPayload.length} item pada program "${program.nama_program}" berhasil disimpan!`, 'success');
        },
        onError: (err) => {
            addToast(Object.values(err)[0] || 'Gagal menyimpan validasi program.', 'error');
        },
        onFinish: () => {
            programSaving[program.id] = false;
        }
    });
}

function updateGeneralStatus(newStatus) {
    savingStatus.value = true;
    router.post(route('waka.rka.status.update', props.submission.id), {
        status: newStatus,
    }, {
        preserveScroll: true,
        onSuccess: () => {
            addToast('Status peninjauan berhasil diperbarui.', 'success');
        },
        onError: (err) => {
            addToast(Object.values(err)[0] || 'Gagal memperbarui status.', 'error');
        },
        onFinish: () => {
            savingStatus.value = false;
        }
    });
}

async function finishReview() {
    // Check if any unreviewed item
    const unreviewed = allItems.value.filter(it => !itemForms[it.id]?.keputusan);
    if (unreviewed.length > 0) {
        addToast(`Masih terdapat ${unreviewed.length} item yang belum diberikan keputusan (Disetujui / Disetujui dg Catatan / Belum Disetujui). Harap berikan keputusan pada semua item sebelum menyelesaikan review.`, 'warning');
        return;
    }

    // Check if any item 'disetujui_dengan_catatan' that requires analisis has empty analisis_penggunaan
    const pendingAnalysis = allItems.value.filter(it => {
        const state = itemForms[it.id];
        return state?.keputusan === 'disetujui_dengan_catatan' && isItemAnalisisRequired(it) && !it.analisis_penggunaan?.trim();
    });
    if (pendingAnalysis.length > 0) {
        addToast(`Terdapat ${pendingAnalysis.length} item "Disetujui dengan Catatan" yang belum dilengkapi analisis penggunaan oleh pengaju. Harap tunggu pengaju menyertakan analisis penggunaan terlebih dahulu.`, 'warning');
        return;
    }

    const hasUnsaved = allItems.value.some(it => {
        const state = itemForms[it.id];
        if (!state || !state.keputusan) return false;
        const savedQtyChanged = it.volume_usulan !== null && (Number(it.volume_usulan) !== Number(it.volume) || it.satuan_usulan !== it.satuan);
        const savedWajibAnalisis = it.keputusan === 'disetujui_dengan_catatan' ? (Boolean(it.wajib_analisis) || !savedQtyChanged) : false;
        return state.keputusan !== (it.keputusan || '')
            || (state.catatan || '') !== (it.catatan || it.catatan_penolakan || '')
            || Number(state.harga_satuan || 0) !== Number(it.harga_satuan || 0)
            || resolveItemVolume(state, it.volume) !== Number(it.volume)
            || resolveItemSatuan(state, it.satuan) !== (it.satuan || '')
            || isItemAnalisisRequired(it) !== savedWajibAnalisis;
    });
    if (hasUnsaved) {
        addToast('Terdapat perubahan validasi yang belum disimpan. Silakan klik "Simpan Validasi Program Ini" terlebih dahulu.', 'warning');
        return;
    }

    const result = await showConfirm({
        title: 'Selesaikan Peninjauan RKA?',
        text: 'Surat Keputusan resmi (tanpa harga) akan langsung dapat diunduh oleh pengaju setelah proses peninjauan diselesaikan.',
        icon: 'question',
        confirmText: 'Ya, Selesaikan',
        cancelText: 'Batal',
        confirmButtonColor: '#499a13'
    });

    if (result.isConfirmed) {
        finishingReview.value = true;
        router.post(`/waka/rka/${props.submission.id}/finish`, {}, {
            preserveScroll: true,
            onError: (err) => {
                addToast(Object.values(err)[0] || 'Gagal menyelesaikan peninjauan.', 'error');
            },
            onFinish: () => {
                finishingReview.value = false;
            }
        });
    }
}

const allItems = computed(() => {
    return props.submission.programs?.flatMap(p => p.items) || [];
});

const stats = computed(() => {
    const items = allItems.value;
    let disetujui = 0;
    let disetujuiCatatan = 0;
    let belumDisetujui = 0;
    let belumDiperiksa = 0;
    let totalAnggaran = 0;

    items.forEach(it => {
        const state = itemForms[it.id];
        const qty = resolveItemVolume(state, it.volume);
        if (state?.keputusan === 'disetujui') {
            disetujui++;
            totalAnggaran += (parseFloat(state.harga_satuan) || 0) * qty;
        } else if (state?.keputusan === 'disetujui_dengan_catatan') {
            disetujuiCatatan++;
            totalAnggaran += (parseFloat(state.harga_satuan) || 0) * qty;
        } else if (state?.keputusan === 'belum_disetujui') {
            belumDisetujui++;
        } else {
            belumDiperiksa++;
        }
    });

    return { 
        total: items.length, 
        disetujui, 
        disetujuiCatatan,
        totalDisetujui: disetujui + disetujuiCatatan,
        belumDisetujui, 
        belumDiperiksa, 
        totalAnggaran 
    };
});

function formatRupiah(val) {
    if (!val) return 'Rp 0';
    return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(val);
}

function formatDateTime(dateStr) {
    if (!dateStr) return '-';
    try {
        const cleanStr = String(dateStr).replace('Z', '').split('.')[0];
        const [datePart, timePart] = cleanStr.includes('T') ? cleanStr.split('T') : cleanStr.split(' ');
        const parts = datePart.split('-');
        if (parts.length === 3) {
            const year = parts[0];
            const monthIndex = parseInt(parts[1], 10) - 1;
            const day = parseInt(parts[2], 10);
            const months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
            const timeFormatted = timePart ? ` ${timePart.substring(0, 5)}` : '';
            return `${day} ${months[monthIndex] || parts[1]} ${year}${timeFormatted}`;
        }
    } catch {
        return dateStr;
    }
    return dateStr;
}

const statusBadgeMap = {
    'draft':     { label: 'Draf', class: 'bg-slate-100 text-slate-600', dot: 'bg-slate-400' },
    'diajukan':  { label: 'Menunggu Peninjauan', class: 'bg-blue-50 text-blue-700', dot: 'bg-blue-500' },
    'diperiksa': { label: 'Sedang Ditinjau', class: 'bg-amber-50 text-amber-700', dot: 'bg-amber-500' },
    'selesai':   { label: 'Selesai Diputuskan', class: 'bg-emerald-50 text-emerald-700', dot: 'bg-emerald-500' },
};

// State toggle buka/tutup rincian per program kegiatan (default: SEMUA TERTUTUP agar rapi & efisien)
const expandedPrograms = ref({});

function toggleProgram(programId) {
    expandedPrograms.value[programId] = !expandedPrograms.value[programId];
}

function isProgramOpen(programId) {
    return !!expandedPrograms.value[programId];
}

function expandAllPrograms() {
    props.submission.programs?.forEach(p => {
        expandedPrograms.value[p.id] = true;
    });
}

function collapseAllPrograms() {
    expandedPrograms.value = {};
}

const allProgramsExpanded = computed(() => {
    if (!props.submission.programs || props.submission.programs.length === 0) return false;
    return props.submission.programs.every(p => !!expandedPrograms.value[p.id]);
});

function toggleAllPrograms() {
    if (allProgramsExpanded.value) {
        collapseAllPrograms();
    } else {
        expandAllPrograms();
    }
}
</script>

<template>
    <Head :title="`Review RKA - ${pengajuUnit}`" />
    <AuthenticatedLayout page-title="Review RKA">

        <!-- Top Navigation & Action Header -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
            <div class="flex items-center gap-3">
                <Link href="/waka/rka" 
                      class="w-9 h-9 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-600 flex items-center justify-center transition-colors shadow-2xs">
                    <ArrowLeft class="w-4 h-4" />
                </Link>
                <div>
                    <h2 class="text-xl font-extrabold text-slate-900 tracking-tight">
                        Review RKA: {{ pengajuUnit }}
                    </h2>
                    <p class="text-xs text-slate-500 mt-0.5">
                        Tahun Anggaran {{ submission.tahun_anggaran }} • Pengusul: <span class="font-medium text-slate-700">{{ submission.user?.name || '-' }}</span> ({{ submission.user?.role }})
                    </p>
                </div>
            </div>

            <div class="flex items-center gap-2.5 flex-wrap">
                <!-- Export Waka -->
                <a :href="`/waka/rka/${submission.id}/export-pdf`"
                   class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 transition-colors text-slate-700 font-semibold text-xs shadow-2xs">
                    <FileText class="w-3.5 h-3.5 text-rose-500" />
                    <span>Export PDF</span>
                </a>
                <a :href="`/waka/rka/${submission.id}/export-excel`"
                   class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 transition-colors text-slate-700 font-semibold text-xs shadow-2xs">
                    <FileSpreadsheet class="w-3.5 h-3.5 text-emerald-600" />
                    <span>Export Excel</span>
                </a>

                <!-- Finish Review Button -->
                <button v-if="submission.status !== 'selesai'" 
                        @click="finishReview" 
                        :disabled="finishingReview"
                        class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-emerald-500 hover:bg-emerald-600 text-white text-xs font-bold transition shadow-xs disabled:opacity-50 cursor-pointer">
                    <CheckCircle2 class="w-4 h-4" />
                    {{ finishingReview ? 'Memproses...' : 'Selesaikan Peninjauan' }}
                </button>
                <span v-else class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-emerald-50 text-emerald-700 font-semibold text-xs border border-emerald-200">
                    <CheckCircle2 class="w-4 h-4" />
                    Peninjauan Selesai
                </span>
            </div>
        </div>

        <!-- Summary & Status Control Card -->
        <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-xs mb-6">
            <!-- Status & Submission Date Header -->
            <div class="flex items-center justify-between pb-3.5 border-b border-slate-100 flex-wrap gap-3">
                <div class="flex items-center gap-3 flex-wrap">
                    <span class="text-xs font-semibold text-slate-500">Status Pengajuan:</span>
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-medium"
                          :class="statusBadgeMap[submission.status]?.class">
                        <span class="w-1.5 h-1.5 rounded-full" :class="statusBadgeMap[submission.status]?.dot"></span>
                        {{ statusBadgeMap[submission.status]?.label }}
                    </span>

                    <!-- Tombol Tandai Sedang Di Tinjau (Tetap di Atas) -->
                    <button v-if="submission.status === 'diajukan'" 
                            @click="updateGeneralStatus('diperiksa')" 
                            :disabled="savingStatus"
                            class="inline-flex items-center gap-1.5 px-3 py-1 rounded-lg border border-amber-300 bg-amber-50 hover:bg-amber-100 text-amber-800 text-xs font-semibold transition-colors cursor-pointer disabled:opacity-50 shadow-2xs">
                        <Clock class="w-3.5 h-3.5 text-amber-600" />
                        <span>{{ savingStatus ? 'Menyimpan...' : 'Tandai Sedang Di Tinjau' }}</span>
                    </button>
                </div>
                <span v-if="submission.tanggal_pengajuan" class="text-xs text-slate-400 font-medium">
                    Diajukan: {{ formatDateTime(submission.tanggal_pengajuan) }}
                </span>
            </div>

            <!-- 5 Metrics Strip -->
            <div class="grid grid-cols-2 sm:grid-cols-5 gap-3 my-4">
                <div class="bg-slate-50/70 rounded-xl p-3 border border-slate-100">
                    <p class="text-base font-extrabold text-slate-900 tracking-tight">{{ stats.total }}</p>
                    <p class="text-[10px] font-medium text-slate-500 mt-0.5">Total Item Usulan</p>
                </div>
                <div class="bg-slate-50/70 rounded-xl p-3 border border-slate-100">
                    <p class="text-base font-extrabold text-emerald-600 tracking-tight">{{ stats.disetujui }}</p>
                    <p class="text-[10px] font-medium text-slate-500 mt-0.5">Disetujui Penuh</p>
                </div>
                <div class="bg-slate-50/70 rounded-xl p-3 border border-slate-100">
                    <p class="text-base font-extrabold text-blue-600 tracking-tight">{{ stats.disetujuiCatatan }}</p>
                    <p class="text-[10px] font-medium text-slate-500 mt-0.5">Disetujui dg Catatan</p>
                </div>
                <div class="bg-slate-50/70 rounded-xl p-3 border border-slate-100">
                    <p class="text-base font-extrabold text-rose-600 tracking-tight">{{ stats.belumDisetujui }}</p>
                    <p class="text-[10px] font-medium text-slate-500 mt-0.5">Belum Disetujui</p>
                </div>
                <div class="bg-slate-50/70 rounded-xl p-3 border border-slate-100 col-span-2 sm:col-span-1">
                    <p class="text-base font-extrabold text-amber-600 tracking-tight">{{ stats.belumDiperiksa }}</p>
                    <p class="text-[10px] font-medium text-slate-500 mt-0.5">Belum Ditinjau</p>
                </div>
            </div>

            <!-- Total Approved Budget Strip -->
            <div class="p-3.5 rounded-xl bg-slate-50/60 border border-slate-200/80 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                <div>
                    <p class="text-[11px] font-bold text-slate-500 uppercase tracking-wider">Total Estimasi Anggaran Disetujui</p>
                    <p class="text-xl font-extrabold text-slate-900 mt-0.5">{{ formatRupiah(stats.totalAnggaran) }}</p>
                </div>
                <p class="text-[11px] text-slate-400 font-medium">
                    Akumulasi item "Disetujui" dan "Disetujui dengan Catatan" (Volume × Harga Satuan)
                </p>
            </div>
        </div>

        <!-- Unified Programs & Items Review Section -->
        <div class="flex flex-col gap-4">
            <!-- Header Bar with Toggle All -->
            <div class="flex items-center justify-between pb-1 flex-wrap gap-2">
                <div class="flex items-center gap-2">
                    <h3 class="text-sm font-bold text-slate-800">Program Kegiatan &amp; Usulan Kebutuhan</h3>
                    <span class="text-xs text-slate-400 font-medium">({{ submission.programs?.length || 0 }} Program Kegiatan)</span>
                </div>
                <button type="button" 
                        @click="toggleAllPrograms"
                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold transition shadow-2xs cursor-pointer">
                    <ChevronUp v-if="allProgramsExpanded" class="w-3.5 h-3.5 text-slate-500" />
                    <ChevronDown v-else class="w-3.5 h-3.5 text-slate-500" />
                    <span>{{ allProgramsExpanded ? 'Tutup Semua Rincian' : 'Buka Semua Rincian' }}</span>
                </button>
            </div>

            <div v-for="(program, pIdx) in submission.programs" :key="program.id"
                 class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden transition-all">
                <!-- Program Header (Clickable to Toggle) -->
                <div class="px-5 py-3.5 bg-slate-50/60 flex items-center justify-between flex-wrap gap-2 cursor-pointer select-none hover:bg-slate-100/70 transition-colors"
                     :class="{ 'border-b border-slate-100': isProgramOpen(program.id) }"
                     @click="toggleProgram(program.id)">
                    <div class="flex items-center gap-2.5 flex-wrap">
                        <span class="w-6 h-6 rounded-lg bg-emerald-100 text-emerald-700 font-bold text-xs flex items-center justify-center">
                            {{ pIdx + 1 }}
                        </span>
                        <div class="flex items-center gap-2 flex-wrap">
                            <h3 class="text-sm font-bold text-slate-900">
                                {{ program.nama_program }}
                            </h3>
                            <span v-if="program.kategori_label" class="inline-flex items-center text-[11px] font-semibold text-emerald-600">
                                {{ program.kategori_label }}
                            </span>
                            <span v-if="!program.dikunci_pengaju && submission.programs?.some(p => p.dikunci_pengaju)"
                                  class="inline-flex items-center gap-1 text-[10px] font-semibold text-blue-700 bg-blue-50 px-2 py-0.5 rounded-md border border-blue-200/70">
                                <span class="w-1.5 h-1.5 rounded-full bg-blue-500"></span>
                                Program Susulan
                            </span>
                            <span v-if="!isProgramOpen(program.id) && getSemester(program.estimasi_waktu)" class="text-[11px] text-slate-500 font-normal">
                                • {{ getSemester(program.estimasi_waktu) }}
                            </span>
                        </div>
                    </div>
                    <div class="flex items-center gap-2.5">
                        <span class="text-xs text-slate-500 font-medium bg-slate-200/60 px-2 py-0.5 rounded-md">
                            {{ program.items?.length || 0 }} item usulan
                        </span>
                        <button type="button"
                                @click.stop="toggleProgram(program.id)"
                                class="inline-flex items-center gap-1.5 px-3 py-1 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold transition shadow-2xs cursor-pointer"
                                :title="isProgramOpen(program.id) ? 'Tutup rincian usulan kegiatan ini' : 'Buka rincian usulan kegiatan ini'">
                            <ChevronUp v-if="isProgramOpen(program.id)" class="w-3.5 h-3.5 text-slate-500" />
                            <ChevronDown v-else class="w-3.5 h-3.5 text-slate-500" />
                            <span>{{ isProgramOpen(program.id) ? 'Tutup Rincian' : 'Buka Rincian' }}</span>
                        </button>
                    </div>
                </div>

                <!-- Collapsible Body (Default: Hidden / Tertutup) -->
                <div v-show="isProgramOpen(program.id)">
                    <!-- Estimasi Waktu Pelaksanaan Kegiatan (Clean, No Colored Borders) -->
                    <div v-if="getWaktuText(program.estimasi_waktu)" class="px-5 py-2 bg-slate-50/50 border-b border-slate-100 flex items-center flex-wrap gap-2 text-xs">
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

                    <!-- Items Review Table (100% Width, Fit Screen Tanpa Scroll Horizontal) -->
                    <div>
                        <table class="w-full text-left border-collapse text-xs table-fixed">
                            <thead>
                                <tr class="bg-white border-b border-slate-200/80 text-[11px] font-semibold text-slate-500 uppercase tracking-wider">
                                    <th class="py-2.5 px-2 text-center w-[4%]">NO</th>
                                    <th class="py-2.5 px-2 w-[23%]">RINCIAN KEBUTUHAN</th>
                                    <th class="py-2.5 px-2 text-center w-[13%]">VOL &amp; SATUAN</th>
                                    <th class="py-2.5 px-2 w-[9%]">REF / KET</th>
                                    <th class="py-2.5 px-2 w-[15%]">KEPUTUSAN</th>
                                    <th class="py-2.5 px-2 w-[18%]">CATATAN</th>
                                    <th class="py-2.5 px-2 w-[10%]">HARGA SATUAN</th>
                                    <th class="py-2.5 px-2 text-right w-[8%]">TOTAL</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <tr v-for="(item, iIdx) in program.items" :key="item.id"
                                    class="hover:bg-slate-50/50 transition-colors">
                                    <td class="py-2.5 px-2 text-center font-bold text-slate-400 align-top">
                                        <div class="h-[36px] flex items-center justify-center">
                                            {{ iIdx + 1 }}
                                        </div>
                                    </td>

                                    <!-- Rincian Kebutuhan -->
                                    <td class="py-2.5 px-2 align-top">
                                        <p class="font-bold text-slate-900 text-xs leading-snug">{{ item.kebutuhan }}</p>
                                        <p v-if="item.spesifikasi" class="text-[11px] text-slate-500 mt-0.5 leading-relaxed">
                                            {{ item.spesifikasi }}
                                        </p>
                                        <!-- Status & Analisis Penggunaan (Ultra-Clean Inline) -->
                                        <p v-if="itemForms[item.id].keputusan === 'disetujui_dengan_catatan' && hasItemQtyChanged(item)"
                                           class="mt-1 flex items-center gap-1.5 text-[11px] font-medium text-amber-700 leading-snug">
                                            <span class="w-1.5 h-1.5 rounded-full bg-amber-500 shrink-0"></span>
                                            <span>
                                                Disetujui {{ resolveItemVolume(itemForms[item.id], item.volume) }} {{ resolveItemSatuan(itemForms[item.id], item.satuan) || '-' }}
                                                <span class="text-slate-400 font-normal">(usulan {{ itemForms[item.id].orig_volume }} {{ itemForms[item.id].orig_satuan }})</span>
                                            </span>
                                        </p>
                                        <div v-if="item.analisis_penggunaan" class="mt-1.5 pl-2.5 border-l-2 border-slate-200 text-[11px] text-slate-600 leading-relaxed">
                                            <span class="text-[10px] font-semibold text-slate-400 uppercase tracking-wider block">Analisis Penggunaan</span>
                                            <p class="text-slate-700 font-normal">{{ item.analisis_penggunaan }}</p>
                                        </div>
                                        <p v-else-if="isItemAnalisisRequired(item)"
                                           class="mt-1 flex items-center gap-1.5 text-[11px] font-medium text-slate-500 leading-snug">
                                            <span class="w-1.5 h-1.5 rounded-full bg-amber-400 shrink-0"></span>
                                            <span>Menunggu analisis pengaju</span>
                                        </p>
                                    </td>

                                    <!-- Volume & Satuan (Unified Clean Input saat Disetujui dengan Catatan) -->
                                    <td class="py-2.5 px-2 text-center align-top">
                                        <div v-if="itemForms[item.id].keputusan === 'disetujui_dengan_catatan' && submission.periode?.status !== 'selesai'" class="space-y-1">
                                            <div class="flex items-center h-[36px] rounded-lg border border-slate-200 bg-white overflow-hidden transition-colors focus-within:ring-1 focus-within:ring-slate-400 focus-within:border-slate-400">
                                                <input v-model.number="itemForms[item.id].volume"
                                                       type="number" min="1"
                                                       title="Ubah volume yang disetujui Waka"
                                                       class="w-11 h-full px-1 text-center text-xs font-bold text-slate-900 bg-transparent border-0 focus:ring-0 outline-none shrink-0 [appearance:textfield] [&::-webkit-outer-spin-button]:appearance-none [&::-webkit-inner-spin-button]:appearance-none" />
                                                <span class="w-px h-4 bg-slate-200 shrink-0"></span>
                                                <select v-model="itemForms[item.id].satuan_type"
                                                        @change="onSatuanTypeChange(item)"
                                                        title="Ubah satuan yang disetujui Waka"
                                                        class="flex-1 min-w-0 h-full pl-1.5 pr-1 text-[11px] font-medium text-slate-700 bg-transparent border-0 focus:ring-0 outline-none cursor-pointer">
                                                    <option v-for="sat in satuanOptions" :key="sat" :value="sat">{{ sat }}</option>
                                                    <option value="Lainnya">Lainnya...</option>
                                                </select>
                                            </div>
                                            <input v-if="itemForms[item.id].satuan_type === 'Lainnya'"
                                                   v-model="itemForms[item.id].satuan_custom"
                                                   @input="itemForms[item.id].satuan = itemForms[item.id].satuan_custom"
                                                   type="text"
                                                   placeholder="Ketik satuan..."
                                                   class="w-full h-[30px] px-2 text-[11px] text-slate-800 rounded-lg border border-slate-200 bg-white focus:ring-1 focus:ring-slate-400 focus:border-slate-400 outline-none" />
                                            <p v-if="hasItemQtyChanged(item)" class="text-[10px] font-medium text-slate-500 leading-tight">
                                                Usulan: <span class="line-through text-slate-400">{{ itemForms[item.id].orig_volume }} {{ itemForms[item.id].orig_satuan }}</span>
                                            </p>
                                        </div>
                                        <div v-else class="min-h-[36px] flex flex-col items-center justify-center whitespace-nowrap">
                                            <span class="font-bold text-slate-900 text-xs">{{ item.volume }}</span>
                                            <span class="block text-[11px] text-slate-400">{{ item.satuan }}</span>
                                            <span v-if="item.volume_usulan !== null && (item.volume_usulan != item.volume || item.satuan_usulan !== item.satuan)"
                                                  class="block text-[10px] text-amber-700 mt-0.5">
                                                Usulan: {{ item.volume_usulan }} {{ item.satuan_usulan }}
                                            </span>
                                        </div>
                                    </td>

                                    <!-- Ref & Ket -->
                                    <td class="py-2.5 px-2 align-top">
                                        <div class="min-h-[36px] flex flex-col justify-center">
                                            <div v-if="item.link_referensi" class="mb-0.5">
                                                <a :href="item.link_referensi.startsWith('http') ? item.link_referensi : 'https://' + item.link_referensi" 
                                                   target="_blank"
                                                   class="inline-flex items-center gap-1 text-[11px] font-semibold text-emerald-600 hover:text-emerald-700 hover:underline">
                                                    <span>Katalog</span>
                                                    <ExternalLink class="w-2.5 h-2.5" />
                                                </a>
                                            </div>
                                            <p v-if="item.keterangan" class="text-[11px] text-slate-500 break-words leading-relaxed">
                                                {{ item.keterangan }}
                                            </p>
                                            <span v-if="!item.link_referensi && !item.keterangan" class="text-slate-300">-</span>
                                        </div>
                                    </td>

                                    <!-- Keputusan Dropdown (Clean Styling) -->
                                    <td class="py-2.5 px-2 align-top">
                                        <select v-model="itemForms[item.id].keputusan" 
                                                @change="onKeputusanChange(item)"
                                                class="w-full h-[36px] text-xs font-medium rounded-lg border border-slate-200 bg-white text-slate-800 px-2 outline-none focus:ring-1 focus:ring-slate-400 focus:border-slate-400 transition-colors">
                                            <option value="" disabled>-- Pilih Keputusan --</option>
                                            <option value="disetujui">Disetujui</option>
                                            <option value="disetujui_dengan_catatan">Disetujui dg Catatan</option>
                                            <option value="belum_disetujui">Belum Disetujui</option>
                                        </select>
                                        <label v-if="itemForms[item.id].keputusan === 'disetujui_dengan_catatan' && submission.periode?.status !== 'selesai'"
                                               class="mt-1.5 inline-flex items-center gap-1.5 text-[11px] font-medium select-none"
                                               :class="hasItemQtyChanged(item) ? 'text-slate-600 hover:text-slate-900 cursor-pointer' : 'text-slate-500 cursor-default'"
                                               :title="hasItemQtyChanged(item) ? 'Centang jika pengaju tetap wajib menulis analisis penggunaan untuk jumlah yang baru' : 'Otomatis wajib diisi pengaju karena volume/satuan tidak diubah'">
                                            <input type="checkbox"
                                                   :checked="isItemAnalisisRequired(item)"
                                                   :disabled="!hasItemQtyChanged(item)"
                                                   @change="itemForms[item.id].wajib_analisis = $event.target.checked"
                                                   class="w-3.5 h-3.5 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500 disabled:opacity-75 disabled:cursor-default cursor-pointer" />
                                            <span>Wajib analisis pengaju</span>
                                        </label>
                                    </td>

                                    <!-- Kolom Catatan (Clean Aligned Height) -->
                                    <td class="py-2.5 px-2 align-top">
                                        <div v-if="itemForms[item.id].keputusan === 'disetujui_dengan_catatan'">
                                            <textarea v-model="itemForms[item.id].catatan"
                                                      rows="1"
                                                      :placeholder="hasItemQtyChanged(item) ? 'Catatan (opsional)...' : 'Catatan / penyesuaian...'"
                                                      :class="isLongCatatan(itemForms[item.id].catatan) ? 'h-[54px] py-1.5' : 'h-[36px] py-[7px] focus:h-[54px] focus:py-1.5'"
                                                      class="w-full px-2.5 rounded-lg border border-slate-200 bg-white text-xs text-slate-700 placeholder:text-slate-400 focus:ring-1 focus:ring-slate-400 focus:border-slate-400 outline-none resize-none block leading-snug transition-all duration-150"></textarea>
                                        </div>
                                        <div v-else-if="itemForms[item.id].keputusan === 'belum_disetujui'">
                                            <textarea v-model="itemForms[item.id].catatan"
                                                      rows="1"
                                                      placeholder="Alasan belum disetujui..."
                                                      :class="isLongCatatan(itemForms[item.id].catatan) ? 'h-[54px] py-1.5' : 'h-[36px] py-[7px] focus:h-[54px] focus:py-1.5'"
                                                      class="w-full px-2.5 rounded-lg border border-slate-200 bg-white text-xs text-slate-700 placeholder:text-slate-400 focus:ring-1 focus:ring-slate-400 focus:border-slate-400 outline-none resize-none block leading-snug transition-all duration-150"></textarea>
                                        </div>
                                        <div v-else-if="itemForms[item.id].keputusan === 'disetujui'">
                                            <textarea v-model="itemForms[item.id].catatan" 
                                                      rows="1"
                                                      placeholder="Catatan (opsional)..." 
                                                      :class="isLongCatatan(itemForms[item.id].catatan) ? 'h-[54px] py-1.5' : 'h-[36px] py-[7px] focus:h-[54px] focus:py-1.5'"
                                                      class="w-full px-2.5 rounded-lg border border-slate-200 bg-white text-xs text-slate-700 placeholder:text-slate-400 focus:ring-1 focus:ring-slate-400 focus:border-slate-400 outline-none resize-none block leading-snug transition-all duration-150"></textarea>
                                        </div>
                                        <div v-else class="h-[36px] flex items-center px-1 text-xs text-slate-300 italic">
                                            Pilih keputusan
                                        </div>
                                    </td>

                                    <!-- Harga Satuan (Clean Styling) -->
                                    <td class="py-2.5 px-2 align-top">
                                        <div v-if="itemForms[item.id].keputusan === 'disetujui' || itemForms[item.id].keputusan === 'disetujui_dengan_catatan'" class="relative h-[36px] flex items-center">
                                            <span class="absolute inset-y-0 left-0 pl-2 flex items-center pointer-events-none text-[11px] font-medium text-slate-400">Rp</span>
                                            <input v-model.number="itemForms[item.id].harga_satuan"
                                                   type="number" min="0" step="1000" placeholder="0"
                                                   class="w-full h-[36px] pl-6 pr-1.5 text-xs font-semibold text-slate-800 rounded-lg border border-slate-200 bg-white focus:ring-1 focus:ring-slate-400 focus:border-slate-400 outline-none" />
                                        </div>
                                        <div v-else class="h-[36px] flex items-center pl-1 text-xs text-slate-300 font-medium">-</div>
                                    </td>

                                    <!-- Total Harga (Clean Styling) -->
                                    <td class="py-2.5 px-2 align-top text-right font-bold text-xs whitespace-nowrap">
                                        <div v-if="itemForms[item.id].keputusan === 'disetujui' || itemForms[item.id].keputusan === 'disetujui_dengan_catatan'" class="h-[36px] flex items-center justify-end font-bold text-slate-800">
                                            {{ formatRupiah((itemForms[item.id].harga_satuan || 0) * resolveItemVolume(itemForms[item.id], item.volume)) }}
                                        </div>
                                        <div v-else class="h-[36px] flex items-center justify-end font-normal text-slate-300">-</div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <!-- Program Validation Footer: 1 Tombol Simpan Validasi per Program -->
                    <div class="px-5 py-3.5 bg-slate-50/70 border-t border-slate-100 flex items-center justify-between flex-wrap gap-3">
                        <div class="flex items-center gap-2.5 text-xs text-slate-500 flex-wrap">
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-white border border-slate-200 font-semibold text-slate-700 shadow-2xs">
                                <span class="w-2 h-2 rounded-full"
                                      :class="getProgramReviewedCount(program) === (program.items?.length || 0) && (program.items?.length || 0) > 0 ? 'bg-emerald-500' : 'bg-amber-400'"></span>
                                {{ getProgramReviewedCount(program) }} dari {{ program.items?.length || 0 }} item terisi keputusan
                            </span>
                            <span class="text-slate-300">•</span>
                            <span class="text-slate-600 font-medium">
                                Subtotal Program: <strong class="text-slate-900 font-bold">{{ formatRupiah(getProgramTotalAnggaran(program)) }}</strong>
                            </span>
                        </div>

                        <div>
                            <button type="button"
                                    @click="saveProgram(program)"
                                    :disabled="programSaving[program.id]"
                                    class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 active:scale-95 text-white font-bold text-xs shadow-xs transition-all disabled:opacity-50 cursor-pointer">
                                <span v-if="programSaving[program.id]" class="w-3.5 h-3.5 border-2 border-white border-t-transparent rounded-full animate-spin"></span>
                                <Check v-else class="w-4 h-4" stroke-width="2.5" />
                                <span>{{ programSaving[program.id] ? 'Menyimpan...' : 'Simpan Validasi Program Ini' }}</span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

    </AuthenticatedLayout>
</template>

