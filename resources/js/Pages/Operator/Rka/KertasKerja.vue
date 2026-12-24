<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, useForm, router } from '@inertiajs/vue3';
import { computed, ref, reactive } from 'vue';
import { useToast } from '@/Composables/useToast';
import {
    ArrowLeft,
    FileText,
    FileSpreadsheet,
    CheckCircle2,
    CheckCheck,
    Save,
    ShoppingBag,
    Landmark,
    Unlock,
    X,
    Sparkles,
    Check,
    Coins,
    Calendar,
    Clock,
    ChevronDown,
    ChevronUp,
} from 'lucide-vue-next';

const props = defineProps({
    submission: {
        type: Object,
        required: true,
    },
    unitName: {
        type: String,
        required: true,
    },
});

const { addToast } = useToast();

const formatRupiah = (value) => {
    if (!value) return 'Rp 0';
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    }).format(value || 0);
};

const showFinalizeModal = ref(false);
const showUnlockModal = ref(false);

const finalizeForm = useForm({
    catatan_operator: props.submission.catatan_operator || '',
    programs: [],
});

const unlockForm = useForm({});

const submitFinalisasi = () => {
    finalizeForm.programs = Object.entries(programTimeForms.value).map(([id, val]) => ({
        id: Number(id),
        semester: val.semester,
        due_date: val.due_date,
    }));
    finalizeForm.post(route('operator.rka.finalisasi', props.submission.id), {
        preserveScroll: true,
        onSuccess: () => {
            showFinalizeModal.value = false;
        },
        onError: (err) => {
            addToast(Object.values(err)[0] || 'Gagal memfinalisasi kertas kerja.', 'error');
        },
    });
};

const submitBukaKunci = () => {
    unlockForm.post(route('operator.rka.bukaKunci', props.submission.id), {
        preserveScroll: true,
        onSuccess: () => {
            showUnlockModal.value = false;
        },
        onError: (err) => {
            addToast(Object.values(err)[0] || 'Gagal membuka kunci finalisasi.', 'error');
        },
    });
};

// Form and meta state per item
const forms = ref({});
const itemMeta = ref({});

(props.submission.programs || []).forEach((program) => {
    (program.items || []).forEach((item) => {
        const bnj = parseFloat(item.anggaran_barang_jasa) || 0;
        const mod = parseFloat(item.anggaran_modal) || 0;

        let pos = 'barang_jasa';
        let nominal = bnj;

        if (mod > 0 && bnj === 0) {
            pos = 'modal';
            nominal = mod;
        } else if (mod > 0 && bnj > 0) {
            pos = 'barang_jasa';
            nominal = bnj + mod;
        } else if (bnj === 0 && mod === 0) {
            const isModal =
                program.kategori_label?.toLowerCase().includes('modal') ||
                program.kategori_label?.toLowerCase().includes('gedung') ||
                program.kategori_label?.toLowerCase().includes('aset') ||
                item.kebutuhan?.toLowerCase().includes('laptop') ||
                item.kebutuhan?.toLowerCase().includes('komputer') ||
                item.kebutuhan?.toLowerCase().includes('proyektor') ||
                item.kebutuhan?.toLowerCase().includes('printer') ||
                item.kebutuhan?.toLowerCase().includes('meja') ||
                item.kebutuhan?.toLowerCase().includes('kursi');
            pos = isModal ? 'modal' : 'barang_jasa';
            nominal = 0;
        }

        itemMeta.value[item.id] = {
            pos,
            nominal: nominal || bnj + mod,
        };

        forms.value[item.id] = useForm({
            kode_rekening: item.kode_rekening || '',
            kode_prog: item.kode_prog || '',
            kode_sub_prog: item.kode_sub_prog || '',
            kode_kegiatan: item.kode_kegiatan || '',
            lokasi_kegiatan: item.lokasi_kegiatan || 'SMK NEGERI 1 GORONTALO',
            anggaran_barang_jasa: bnj,
            anggaran_modal: mod,
        });
    });
});

// Helper parsing & penyesuaian jadwal realisasi program oleh Operator ARKAS
function getSemester(ew) {
    if (!ew) return '';
    try {
        const obj = typeof ew === 'string' ? JSON.parse(ew) : ew;
        const s = obj.semester || (Array.isArray(obj) && obj[0]?.semester) || '';
        if (s) {
            return s.toLowerCase().includes('ganjil')
                ? 'Semester Ganjil'
                : s.toLowerCase().includes('genap')
                ? 'Semester Genap'
                : s;
        }
    } catch {
        return '';
    }
    return '';
}

function getDueDate(ew) {
    if (!ew) return '';
    try {
        const obj = typeof ew === 'string' ? JSON.parse(ew) : ew;
        return obj.due_date || (Array.isArray(obj) && obj[0]?.due_date) || '';
    } catch {
        return '';
    }
}

const formatDueMonthYear = (dueDateStr) => {
    if (!dueDateStr) return '-';
    try {
        const [y, m] = dueDateStr.split('-');
        if (!y || !m) return dueDateStr;
        const date = new Date(parseInt(y, 10), parseInt(m, 10) - 1, 1);
        return new Intl.DateTimeFormat('id-ID', { month: 'long', year: 'numeric' }).format(date);
    } catch {
        return dueDateStr;
    }
};

function getUsulanSemester(ew) {
    if (!ew) return '';
    try {
        const obj = typeof ew === 'string' ? JSON.parse(ew) : ew;
        const s = obj.usulan_semester || obj.semester || (Array.isArray(obj) && obj[0]?.semester) || '';
        if (s) {
            return s.toLowerCase().includes('ganjil')
                ? 'Semester Ganjil'
                : s.toLowerCase().includes('genap')
                ? 'Semester Genap'
                : s;
        }
    } catch {
        return '';
    }
    return '';
}

function getUsulanDueDate(ew) {
    if (!ew) return '';
    try {
        const obj = typeof ew === 'string' ? JSON.parse(ew) : ew;
        return obj.usulan_due_date || obj.due_date || (Array.isArray(obj) && obj[0]?.due_date) || '';
    } catch {
        return '';
    }
}

const bulanOptions = [
    { value: '01', label: 'Januari' },
    { value: '02', label: 'Februari' },
    { value: '03', label: 'Maret' },
    { value: '04', label: 'April' },
    { value: '05', label: 'Mei' },
    { value: '06', label: 'Juni' },
    { value: '07', label: 'Juli' },
    { value: '08', label: 'Agustus' },
    { value: '09', label: 'September' },
    { value: '10', label: 'Oktober' },
    { value: '11', label: 'November' },
    { value: '12', label: 'Desember' },
];

function getDueYear(dueDateStr) {
    if (dueDateStr && String(dueDateStr).includes('-')) {
        const y = String(dueDateStr).split('-')[0];
        if (y && y.length === 4) return y;
    }
    return String(props.submission.tahun_anggaran || new Date().getFullYear());
}

function getDueMonth(dueDateStr) {
    if (dueDateStr && String(dueDateStr).includes('-')) {
        const parts = String(dueDateStr).split('-');
        if (parts[1]) return parts[1].substring(0, 2);
    }
    return '';
}

function setDueMonth(programId, monthVal) {
    const pt = programTimeForms.value[programId];
    if (!pt) return;
    const year = getDueYear(pt.due_date);
    pt.due_date = monthVal ? `${year}-${monthVal}` : '';
}

function isRealisasiChanged(programId) {
    const prog = (props.submission.programs || []).find((p) => p.id === programId);
    if (!prog) return false;
    const initialSem = getUsulanSemester(prog.estimasi_waktu);
    const initialDue = getUsulanDueDate(prog.estimasi_waktu);
    const currentSem = programTimeForms.value[programId]?.semester;
    const currentDue = programTimeForms.value[programId]?.due_date;
    return (initialSem && currentSem && initialSem !== currentSem) || (initialDue && currentDue && initialDue !== currentDue);
}

const programTimeForms = ref({});
(props.submission.programs || []).forEach((prog) => {
    programTimeForms.value[prog.id] = {
        semester: getSemester(prog.estimasi_waktu) || 'Semester Ganjil',
        due_date: getDueDate(prog.estimasi_waktu) || '',
        isEditing: false,
    };
});

const setPosBelanja = (itemId, newPos) => {
    if (props.submission.is_finalized) return;
    itemMeta.value[itemId].pos = newPos;
    const nom = parseFloat(itemMeta.value[itemId].nominal) || 0;
    const f = forms.value[itemId];
    if (newPos === 'barang_jasa') {
        f.anggaran_barang_jasa = nom;
        f.anggaran_modal = 0;
    } else if (newPos === 'modal') {
        f.anggaran_modal = nom;
        f.anggaran_barang_jasa = 0;
    }
};

const setNominal = (itemId, newNominal) => {
    if (props.submission.is_finalized) return;
    const val = parseFloat(newNominal) || 0;
    itemMeta.value[itemId].nominal = val;
    const f = forms.value[itemId];
    const pos = itemMeta.value[itemId].pos;
    if (pos === 'barang_jasa') {
        f.anggaran_barang_jasa = val;
        f.anggaran_modal = 0;
    } else if (pos === 'modal') {
        f.anggaran_modal = val;
        f.anggaran_barang_jasa = 0;
    } else {
        f.anggaran_barang_jasa = val;
    }
};

const applyWakaNominal = (itemId, wakaTotal) => {
    setNominal(itemId, wakaTotal);
};

const getJumlah = (itemId) => {
    const f = forms.value[itemId];
    if (!f) return 0;
    return (parseFloat(f.anggaran_barang_jasa) || 0) + (parseFloat(f.anggaran_modal) || 0);
};

const getProgramBarangJasa = (program) => {
    return (program.items || []).reduce((sum, item) => sum + (parseFloat(forms.value[item.id]?.anggaran_barang_jasa) || 0), 0);
};

const getProgramModal = (program) => {
    return (program.items || []).reduce((sum, item) => sum + (parseFloat(forms.value[item.id]?.anggaran_modal) || 0), 0);
};

const getProgramJumlah = (program) => {
    return getProgramBarangJasa(program) + getProgramModal(program);
};

const getProgramTotalWaka = (program) => {
    return (program.items || []).reduce((sum, item) => sum + (parseFloat(item.total_harga) || 0), 0);
};

const getProgramAllocatedCount = (program) => {
    return (program.items || []).filter((item) => getJumlah(item.id) > 0).length;
};

const allItems = computed(() => {
    return (props.submission.programs || []).flatMap((p) => p.items || []);
});

const totalItemsCount = computed(() => allItems.value.length);

const allocatedItemsCount = computed(() => {
    return allItems.value.filter((item) => getJumlah(item.id) > 0).length;
});

const getGrandTotalBarangJasa = computed(() => {
    return (props.submission.programs || []).reduce((sum, program) => sum + getProgramBarangJasa(program), 0);
});

const getGrandTotalModal = computed(() => {
    return (props.submission.programs || []).reduce((sum, program) => sum + getProgramModal(program), 0);
});

const getGrandTotalJumlah = computed(() => {
    return getGrandTotalBarangJasa.value + getGrandTotalModal.value;
});

const getGrandTotalWaka = computed(() => {
    return (props.submission.programs || []).reduce((sum, program) => sum + getProgramTotalWaka(program), 0);
});

// Collapsible state per program (sama seperti Waka RKA Review: semua tertutup saat awal agar clean)
const expandedPrograms = ref({});

function toggleProgram(programId) {
    expandedPrograms.value[programId] = !expandedPrograms.value[programId];
}

function isProgramOpen(programId) {
    return !!expandedPrograms.value[programId];
}

function expandAllPrograms() {
    (props.submission.programs || []).forEach((p) => {
        expandedPrograms.value[p.id] = true;
    });
}

function collapseAllPrograms() {
    expandedPrograms.value = {};
}

const allProgramsExpanded = computed(() => {
    if (!props.submission.programs || props.submission.programs.length === 0) return false;
    return props.submission.programs.every((p) => !!expandedPrograms.value[p.id]);
});

function toggleAllPrograms() {
    if (allProgramsExpanded.value) {
        collapseAllPrograms();
    } else {
        expandAllPrograms();
    }
}

// Per-program save (mirip Simpan Validasi Program Ini di Waka Review)
const programSaving = reactive({});

const saveProgram = (program) => {
    if (!program.items || program.items.length === 0) {
        addToast('Program ini tidak memiliki item untuk disimpan.', 'warning');
        return;
    }

    const itemsData = program.items.map((item) => {
        const f = forms.value[item.id];
        return {
            id: item.id,
            kode_rekening: f.kode_rekening,
            kode_prog: f.kode_prog,
            kode_sub_prog: f.kode_sub_prog,
            kode_kegiatan: f.kode_kegiatan,
            lokasi_kegiatan: f.lokasi_kegiatan,
            anggaran_barang_jasa: f.anggaran_barang_jasa,
            anggaran_modal: f.anggaran_modal,
        };
    });

    const pt = programTimeForms.value[program.id];
    const programsData = pt
        ? [
              {
                  id: Number(program.id),
                  semester: pt.semester,
                  due_date: pt.due_date,
              },
          ]
        : [];

    programSaving[program.id] = true;
    router.post(
        route('operator.rka.batchUpdate', props.submission.id),
        {
            items: itemsData,
            programs: programsData,
        },
        {
            preserveScroll: true,
            onError: (err) => {
                addToast(Object.values(err)[0] || 'Gagal menyimpan alokasi program.', 'error');
            },
            onFinish: () => {
                programSaving[program.id] = false;
            },
        }
    );
};

// Batch Save All Items & Program Schedules
const batchForm = useForm({
    items: [],
    programs: [],
});

const saveAll = () => {
    const itemsData = [];
    (props.submission.programs || []).forEach((program) => {
        (program.items || []).forEach((item) => {
            const f = forms.value[item.id];
            itemsData.push({
                id: item.id,
                kode_rekening: f.kode_rekening,
                kode_prog: f.kode_prog,
                kode_sub_prog: f.kode_sub_prog,
                kode_kegiatan: f.kode_kegiatan,
                lokasi_kegiatan: f.lokasi_kegiatan,
                anggaran_barang_jasa: f.anggaran_barang_jasa,
                anggaran_modal: f.anggaran_modal,
            });
        });
    });

    const programsData = Object.entries(programTimeForms.value).map(([id, val]) => ({
        id: Number(id),
        semester: val.semester,
        due_date: val.due_date,
    }));

    batchForm.items = itemsData;
    batchForm.programs = programsData;
    batchForm.post(route('operator.rka.batchUpdate', props.submission.id), {
        preserveScroll: true,
        onError: (err) => {
            addToast(Object.values(err)[0] || 'Gagal menyimpan seluruh alokasi.', 'error');
        },
    });
};

const copyAllFromWaka = () => {
    let copiedCount = 0;
    (props.submission.programs || []).forEach((program) => {
        (program.items || []).forEach((item) => {
            if (getJumlah(item.id) === 0 && parseFloat(item.total_harga) > 0) {
                applyWakaNominal(item.id, item.total_harga);
                copiedCount++;
            }
        });
    });

    if (copiedCount > 0) {
        addToast(`Berhasil menyalin nominal persetujuan Waka pada ${copiedCount} item. Klik Simpan untuk menyimpan perubahan.`, 'success');
    } else {
        addToast('Seluruh item sudah memiliki nilai alokasi.', 'info');
    }
};
</script>

<template>
    <Head :title="`Kertas Kerja RKA - ${unitName}`" />

    <AuthenticatedLayout :page-title="`Kertas Kerja RKA TA ${submission.tahun_anggaran}`">

        <!-- Top Navigation & Action Header (Disamakan dengan Waka RKA Review) -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6 no-print">
            <div class="flex items-center gap-3">
                <Link
                    :href="route('operator.rka.unitList', submission.periode_id)"
                    class="w-9 h-9 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-600 flex items-center justify-center transition-colors shadow-2xs shrink-0"
                    title="Kembali ke Daftar Unit Pengaju"
                >
                    <ArrowLeft class="w-4 h-4" />
                </Link>
                <div>
                    <h2 class="text-xl font-extrabold text-slate-900 tracking-tight">
                        Kertas Kerja RKA: {{ unitName }}
                    </h2>
                    <p class="text-xs text-slate-500 mt-0.5">
                        Tahun Anggaran {{ submission.tahun_anggaran }} • Pengusul: <span class="font-medium text-slate-700">{{ submission.pengaju_nama }}</span> • Penetapan pos belanja &amp; kode rekening ARKAS
                    </p>
                </div>
            </div>

            <div class="flex items-center gap-2.5 flex-wrap">
                <!-- Export Kertas Kerja (Route & output export tetap dipertahankan) -->
                <a
                    :href="route('operator.rka.exportPdf', submission.id)"
                    target="_blank"
                    class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 transition-colors text-slate-700 font-semibold text-xs shadow-2xs"
                    title="Unduh PDF Kertas Kerja"
                >
                    <FileText class="w-3.5 h-3.5 text-rose-500" />
                    <span>Export PDF</span>
                </a>
                <a
                    :href="route('operator.rka.exportExcel', submission.id)"
                    class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 transition-colors text-slate-700 font-semibold text-xs shadow-2xs"
                    title="Unduh Excel Kertas Kerja"
                >
                    <FileSpreadsheet class="w-3.5 h-3.5 text-emerald-600" />
                    <span>Export Excel</span>
                </a>

                <!-- Finalisasi / Buka Kunci -->
                <button
                    v-if="!submission.is_finalized"
                    type="button"
                    @click="showFinalizeModal = true"
                    class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-emerald-500 hover:bg-emerald-600 text-white text-xs font-bold transition shadow-xs cursor-pointer"
                >
                    <CheckCheck class="w-4 h-4" />
                    <span>Finalisasi Kertas Kerja</span>
                </button>
                <template v-else>
                    <span class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-emerald-50 text-emerald-700 font-semibold text-xs border border-emerald-200">
                        <CheckCircle2 class="w-4 h-4" />
                        <span>Selesai Difinalisasi</span>
                    </span>
                    <button
                        type="button"
                        @click="showUnlockModal = true"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 font-semibold text-xs transition shadow-2xs cursor-pointer"
                        title="Buka kembali kunci finalisasi jika perlu revisi nilai alokasi"
                    >
                        <Unlock class="w-3.5 h-3.5 text-amber-600" />
                        <span>Buka Kunci</span>
                    </button>
                </template>
            </div>
        </div>

        <!-- Unified Summary & Status Control Card (Disamakan dengan Waka RKA Review) -->
        <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-xs mb-6 no-print">
            <!-- Status & Periode Header -->
            <div class="flex items-center justify-between pb-3.5 border-b border-slate-100 flex-wrap gap-3">
                <div class="flex items-center gap-3 flex-wrap">
                    <span class="text-xs font-semibold text-slate-500">Status Kertas Kerja:</span>
                    <span
                        v-if="submission.is_finalized"
                        class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-medium bg-emerald-50 text-emerald-700"
                    >
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                        Selesai Difinalisasi
                    </span>
                    <span
                        v-else
                        class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-medium bg-amber-50 text-amber-700"
                    >
                        <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                        Draf Internal Operator
                    </span>

                    <!-- Quick Action: Salin Nominal dari Waka -->
                    <button
                        v-if="!submission.is_finalized"
                        type="button"
                        @click="copyAllFromWaka"
                        class="inline-flex items-center gap-1.5 px-3 py-1 rounded-lg border border-amber-300 bg-amber-50 hover:bg-amber-100 text-amber-800 text-xs font-semibold transition-colors cursor-pointer shadow-2xs"
                        title="Salin nominal estimasi Waka untuk seluruh item yang masih bernilai 0"
                    >
                        <Sparkles class="w-3.5 h-3.5 text-amber-600" />
                        <span>Salin Semua dari Waka</span>
                    </button>
                </div>

                <span v-if="submission.is_finalized && submission.finalisasi_operator_at" class="text-xs text-slate-400 font-medium">
                    Difinalisasi: {{ submission.finalisasi_operator_at }}<template v-if="submission.operator_nama"> ({{ submission.operator_nama }})</template>
                </span>
                <span v-else-if="submission.nama_periode" class="text-xs text-slate-400 font-medium">
                    {{ submission.nama_periode }} • TA {{ submission.tahun_anggaran }}
                </span>
            </div>

            <!-- 5 Metrics Strip -->
            <div class="grid grid-cols-2 sm:grid-cols-5 gap-3 my-4">
                <div class="bg-slate-50/70 rounded-xl p-3 border border-slate-100">
                    <p class="text-base font-extrabold text-slate-900 tracking-tight">{{ totalItemsCount }}</p>
                    <p class="text-[10px] font-medium text-slate-500 mt-0.5">Total Item Disetujui</p>
                </div>
                <div class="bg-slate-50/70 rounded-xl p-3 border border-slate-100">
                    <p class="text-base font-extrabold text-emerald-600 tracking-tight">{{ allocatedItemsCount }}</p>
                    <p class="text-[10px] font-medium text-slate-500 mt-0.5">Item Teralokasi</p>
                </div>
                <div class="bg-slate-50/70 rounded-xl p-3 border border-slate-100">
                    <p class="text-sm sm:text-base font-extrabold text-slate-800 tracking-tight">{{ formatRupiah(getGrandTotalWaka) }}</p>
                    <p class="text-[10px] font-medium text-slate-500 mt-0.5">Disetujui Waka</p>
                </div>
                <div class="bg-slate-50/70 rounded-xl p-3 border border-slate-100">
                    <p class="text-sm sm:text-base font-extrabold text-blue-600 tracking-tight">{{ formatRupiah(getGrandTotalBarangJasa) }}</p>
                    <p class="text-[10px] font-medium text-slate-500 mt-0.5">Belanja Barang &amp; Jasa</p>
                </div>
                <div class="bg-slate-50/70 rounded-xl p-3 border border-slate-100 col-span-2 sm:col-span-1">
                    <p class="text-sm sm:text-base font-extrabold text-amber-600 tracking-tight">{{ formatRupiah(getGrandTotalModal) }}</p>
                    <p class="text-[10px] font-medium text-slate-500 mt-0.5">Belanja Modal</p>
                </div>
            </div>

            <!-- Total Allocation Strip -->
            <div class="p-3.5 rounded-xl bg-slate-50/60 border border-slate-200/80 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                <div>
                    <p class="text-[11px] font-bold text-slate-500 uppercase tracking-wider">Total Alokasi Resmi Kertas Kerja (ARKAS)</p>
                    <p class="text-xl font-extrabold text-slate-900 mt-0.5">{{ formatRupiah(getGrandTotalJumlah) }}</p>
                </div>
                <div class="text-left sm:text-right">
                    <p class="text-[11px] text-slate-400 font-medium">
                        Akumulasi Belanja Barang &amp; Jasa + Belanja Modal seluruh program kegiatan
                    </p>
                    <p v-if="submission.catatan_operator" class="text-[11px] text-slate-600 font-medium mt-0.5">
                        Catatan Operator: {{ submission.catatan_operator }}
                    </p>
                </div>
            </div>
        </div>

        <!-- Unified Programs & Items Allocation Section (Accordion + Clean Table seperti Waka RKA Review) -->
        <div class="flex flex-col gap-4 mb-6">
            <!-- Header Bar with Toggle All -->
            <div class="flex items-center justify-between pb-1 flex-wrap gap-2 no-print">
                <div class="flex items-center gap-2">
                    <h3 class="text-sm font-bold text-slate-800">Program Kegiatan &amp; Rincian Alokasi Belanja</h3>
                    <span class="text-xs text-slate-400 font-medium">({{ submission.programs?.length || 0 }} Program Kegiatan)</span>
                </div>
                <button
                    type="button"
                    @click="toggleAllPrograms"
                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold transition shadow-2xs cursor-pointer"
                >
                    <ChevronUp v-if="allProgramsExpanded" class="w-3.5 h-3.5 text-slate-500" />
                    <ChevronDown v-else class="w-3.5 h-3.5 text-slate-500" />
                    <span>{{ allProgramsExpanded ? 'Tutup Semua Rincian' : 'Buka Semua Rincian' }}</span>
                </button>
            </div>

            <!-- Empty State -->
            <div
                v-if="!submission.programs || submission.programs.length === 0"
                class="bg-white rounded-2xl border border-slate-200/80 p-10 text-center shadow-xs"
            >
                <p class="text-sm font-bold text-slate-700 mb-1">Belum Ada Program Disetujui</p>
                <p class="text-xs text-slate-400">Unit pengusul ini belum memiliki program atau item usulan yang disetujui oleh Waka Sarpras.</p>
            </div>

            <!-- Collapsible Program Cards -->
            <div
                v-for="(program, pIdx) in submission.programs"
                :key="program.id"
                class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden transition-all"
            >
                <!-- Program Header (Clickable to Toggle) -->
                <div
                    class="px-5 py-3.5 bg-slate-50/60 flex items-center justify-between flex-wrap gap-2 cursor-pointer select-none hover:bg-slate-100/70 transition-colors"
                    :class="{ 'border-b border-slate-100': isProgramOpen(program.id) }"
                    @click="toggleProgram(program.id)"
                >
                    <div class="flex items-center gap-2.5 flex-wrap">
                        <span class="w-6 h-6 rounded-lg bg-emerald-100 text-emerald-700 font-bold text-xs flex items-center justify-center shrink-0">
                            {{ pIdx + 1 }}
                        </span>
                        <div class="flex items-center gap-2 flex-wrap">
                            <h3 class="text-sm font-bold text-slate-900">
                                {{ program.nama_program }}
                            </h3>
                            <span v-if="program.kategori_label" class="inline-flex items-center text-[11px] font-semibold text-emerald-600">
                                {{ program.kategori_label }}
                            </span>
                            <span v-if="!isProgramOpen(program.id) && programTimeForms[program.id]" class="text-[11px] text-slate-500 font-normal">
                                • {{ programTimeForms[program.id].semester }}
                                <template v-if="programTimeForms[program.id].due_date">
                                    ({{ formatDueMonthYear(programTimeForms[program.id].due_date) }})
                                </template>
                            </span>
                        </div>
                    </div>

                    <div class="flex items-center gap-2.5 flex-wrap">
                        <span class="text-xs text-slate-500 font-medium bg-slate-200/60 px-2 py-0.5 rounded-md">
                            {{ program.items?.length || 0 }} item
                        </span>
                        <span class="text-xs text-slate-600 font-medium hidden sm:inline">
                            Alokasi: <strong class="text-emerald-700 font-bold">{{ formatRupiah(getProgramJumlah(program)) }}</strong>
                        </span>
                        <button
                            type="button"
                            @click.stop="toggleProgram(program.id)"
                            class="inline-flex items-center gap-1.5 px-3 py-1 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold transition shadow-2xs cursor-pointer"
                            :title="isProgramOpen(program.id) ? 'Tutup rincian alokasi program ini' : 'Buka rincian alokasi program ini'"
                        >
                            <ChevronUp v-if="isProgramOpen(program.id)" class="w-3.5 h-3.5 text-slate-500" />
                            <ChevronDown v-else class="w-3.5 h-3.5 text-slate-500" />
                            <span>{{ isProgramOpen(program.id) ? 'Tutup Rincian' : 'Buka Rincian' }}</span>
                        </button>
                    </div>
                </div>

                <!-- Collapsible Body (Default: Hidden / Tertutup seperti Waka Review) -->
                <div v-show="isProgramOpen(program.id)">
                    <!-- Bar Jadwal Realisasi ARKAS (Sama seperti bar Usulan Pelaksanaan di Waka Review) -->
                    <div
                        v-if="programTimeForms[program.id]"
                        class="px-5 py-2.5 bg-slate-50/50 border-b border-slate-100 flex flex-col md:flex-row md:items-center justify-between gap-2.5 text-xs"
                    >
                        <div class="flex items-center gap-2.5 flex-wrap">
                            <span class="text-slate-600 font-semibold text-[11px] flex items-center gap-1.5 shrink-0">
                                <Calendar class="w-3.5 h-3.5 text-emerald-600 shrink-0" />
                                Jadwal Realisasi ARKAS:
                            </span>

                            <div class="relative">
                                <select
                                    v-model="programTimeForms[program.id].semester"
                                    :disabled="submission.is_finalized"
                                    class="h-8 pl-2.5 pr-7 rounded-lg border border-slate-200 bg-white text-slate-800 font-medium text-xs outline-none focus:ring-1 focus:ring-slate-400 focus:border-slate-400 transition disabled:bg-slate-100 cursor-pointer appearance-none"
                                >
                                    <option value="Semester Ganjil">Semester Ganjil</option>
                                    <option value="Semester Genap">Semester Genap</option>
                                </select>
                                <ChevronDown class="w-3.5 h-3.5 text-slate-400 absolute right-2 top-1/2 -translate-y-1/2 pointer-events-none" />
                            </div>

                            <input
                                type="month"
                                v-model="programTimeForms[program.id].due_date"
                                :disabled="submission.is_finalized"
                                @click="$event.target.showPicker && $event.target.showPicker()"
                                class="h-8 px-2.5 rounded-lg border border-slate-200 bg-white text-slate-800 font-medium text-xs outline-none focus:ring-1 focus:ring-slate-400 focus:border-slate-400 transition disabled:bg-slate-100 cursor-pointer"
                            />

                            <span
                                v-if="isRealisasiChanged(program.id)"
                                class="text-[11px] font-semibold text-amber-600 flex items-center gap-1"
                                :title="'Usulan Awal Pengaju: ' + (getUsulanSemester(program.estimasi_waktu) || '-') + ' (' + formatDueMonthYear(getUsulanDueDate(program.estimasi_waktu)) + ')'"
                            >
                                <Clock class="w-3 h-3" />
                                Disesuaikan ARKAS
                            </span>
                        </div>

                        <div class="text-[11px] text-slate-400 font-medium">
                            Usulan Awal:
                            <strong class="text-slate-600 font-semibold">{{ getUsulanSemester(program.estimasi_waktu) || '-' }}</strong>
                            <template v-if="getUsulanDueDate(program.estimasi_waktu)">
                                • <strong class="text-slate-600 font-semibold">{{ formatDueMonthYear(getUsulanDueDate(program.estimasi_waktu)) }}</strong>
                            </template>
                        </div>
                    </div>

                    <!-- Clean Items Table (Mengikuti struktur tabel Waka RKA Review) -->
                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[960px] text-left border-collapse text-xs table-fixed">
                            <thead>
                                <tr class="bg-white border-b border-slate-200/80 text-[11px] font-semibold text-slate-500 uppercase tracking-wider">
                                    <th class="py-2.5 px-2 text-center w-[4%]">NO</th>
                                    <th class="py-2.5 px-2 w-[24%]">RINCIAN KEBUTUHAN</th>
                                    <th class="py-2.5 px-2 text-right w-[11%]">PAGU WAKA</th>
                                    <th class="py-2.5 px-2 w-[13%]">POS BELANJA</th>
                                    <th class="py-2.5 px-2 w-[15%]">ALOKASI ARKAS</th>
                                    <th class="py-2.5 px-2 w-[17%]">KODE REKENING &amp; LOKASI</th>
                                    <th class="py-2.5 px-2 w-[16%]">KODEFIKASI KEGIATAN</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <tr
                                    v-for="(item, iIdx) in program.items"
                                    :key="item.id"
                                    class="hover:bg-slate-50/50 transition-colors"
                                >
                                    <!-- No -->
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
                                        <p class="text-[11px] text-slate-500 mt-1">
                                            Target: <strong class="text-slate-700 font-semibold">{{ item.volume }} {{ item.satuan }}</strong>
                                            <span v-if="item.volume_usulan !== null && (item.volume_usulan != item.volume || item.satuan_usulan !== item.satuan)" class="text-amber-700"> (Usulan: {{ item.volume_usulan }} {{ item.satuan_usulan }})</span>
                                            • Satuan: <strong class="text-slate-700 font-semibold">{{ formatRupiah(item.harga_satuan) }}</strong>
                                        </p>
                                        <div v-if="item.catatan" class="mt-1.5 p-2 rounded-lg bg-slate-50 border border-slate-200 text-[11px] text-slate-700 leading-relaxed">
                                            <span class="text-[10px] font-semibold text-slate-400 uppercase tracking-wider block mb-0.5">Catatan Waka:</span>
                                            <p class="text-slate-800 font-normal m-0">{{ item.catatan }}</p>
                                        </div>
                                    </td>

                                    <!-- Pagu Disetujui Waka -->
                                    <td class="py-2.5 px-2 align-top text-right whitespace-nowrap">
                                        <div class="h-[36px] flex items-center justify-end font-bold text-slate-800 font-mono">
                                            {{ formatRupiah(item.total_harga) }}
                                        </div>
                                    </td>

                                    <!-- Pos Belanja ARKAS -->
                                    <td class="py-2.5 px-2 align-top">
                                        <select
                                            :value="itemMeta[item.id]?.pos || 'barang_jasa'"
                                            @change="setPosBelanja(item.id, $event.target.value)"
                                            :disabled="submission.is_finalized"
                                            class="w-full h-[36px] text-xs font-medium rounded-lg border border-slate-200 bg-white text-slate-800 px-2 outline-none focus:ring-1 focus:ring-slate-400 focus:border-slate-400 transition-colors disabled:bg-slate-100 cursor-pointer"
                                        >
                                            <option value="barang_jasa">Barang &amp; Jasa</option>
                                            <option value="modal">Belanja Modal</option>
                                        </select>
                                        <span class="block text-[10px] text-slate-400 mt-1 leading-tight">
                                            {{ itemMeta[item.id]?.pos === 'modal' ? 'Aset tetap & inventaris' : 'Operasional, BHP & jasa' }}
                                        </span>
                                    </td>

                                    <!-- Nominal Alokasi ARKAS -->
                                    <td class="py-2.5 px-2 align-top">
                                        <div class="relative h-[36px] flex items-center">
                                            <span class="absolute inset-y-0 left-0 pl-2 flex items-center pointer-events-none text-[11px] font-medium text-slate-400">Rp</span>
                                            <input
                                                type="number"
                                                min="0"
                                                :disabled="submission.is_finalized"
                                                :value="itemMeta[item.id]?.nominal"
                                                @input="setNominal(item.id, $event.target.value)"
                                                placeholder="0"
                                                class="w-full h-[36px] pl-6 pr-2 text-xs font-semibold text-slate-800 font-mono rounded-lg border border-slate-200 bg-white focus:ring-1 focus:ring-slate-400 focus:border-slate-400 outline-none disabled:bg-slate-100"
                                            />
                                        </div>
                                        <div class="mt-1 flex items-center justify-between gap-1">
                                            <button
                                                v-if="!submission.is_finalized && itemMeta[item.id]?.nominal !== parseFloat(item.total_harga)"
                                                type="button"
                                                @click="applyWakaNominal(item.id, item.total_harga)"
                                                class="text-[10px] font-semibold text-emerald-600 hover:text-emerald-700 hover:underline inline-flex items-center gap-1 cursor-pointer"
                                                title="Salin nominal persis dari nilai disetujui Waka"
                                            >
                                                <Sparkles class="w-2.5 h-2.5 text-amber-500" />
                                                <span>Sama dg Waka</span>
                                            </button>
                                            <span v-else class="text-[10px] text-slate-400">
                                                {{ formatRupiah(itemMeta[item.id]?.nominal) }}
                                            </span>
                                        </div>
                                    </td>

                                    <!-- Kode Rekening & Lokasi -->
                                    <td class="py-2.5 px-2 align-top space-y-1.5">
                                        <input
                                            type="text"
                                            v-model="forms[item.id].kode_rekening"
                                            :disabled="submission.is_finalized"
                                            placeholder="Rek: 5.1.02.01.01.0024"
                                            title="Kode Rekening Belanja ARKAS"
                                            class="w-full h-[36px] px-2.5 text-xs font-mono text-slate-800 rounded-lg border border-slate-200 bg-white placeholder:text-slate-300 focus:ring-1 focus:ring-slate-400 focus:border-slate-400 outline-none disabled:bg-slate-100"
                                        />
                                        <input
                                            type="text"
                                            v-model="forms[item.id].lokasi_kegiatan"
                                            :disabled="submission.is_finalized"
                                            placeholder="Lokasi pelaksanaan..."
                                            title="Lokasi Pelaksanaan / Unit Pelaksana"
                                            class="w-full h-[30px] px-2.5 text-[11px] text-slate-600 rounded-lg border border-slate-200 bg-slate-50/60 focus:bg-white placeholder:text-slate-300 focus:ring-1 focus:ring-slate-400 focus:border-slate-400 outline-none disabled:bg-slate-100"
                                        />
                                    </td>

                                    <!-- Kodefikasi Kegiatan (Prog • Sub • Keg) -->
                                    <td class="py-2.5 px-2 align-top space-y-1.5">
                                        <div class="grid grid-cols-2 gap-1.5">
                                            <input
                                                type="text"
                                                v-model="forms[item.id].kode_prog"
                                                :disabled="submission.is_finalized"
                                                placeholder="Prog: 01"
                                                title="Kode Program"
                                                class="w-full h-[36px] px-1.5 text-center text-[11px] font-mono text-slate-800 rounded-lg border border-slate-200 bg-white placeholder:text-slate-300 focus:ring-1 focus:ring-slate-400 focus:border-slate-400 outline-none disabled:bg-slate-100"
                                            />
                                            <input
                                                type="text"
                                                v-model="forms[item.id].kode_sub_prog"
                                                :disabled="submission.is_finalized"
                                                placeholder="Sub: 01.02"
                                                title="Kode Sub Program"
                                                class="w-full h-[36px] px-1.5 text-center text-[11px] font-mono text-slate-800 rounded-lg border border-slate-200 bg-white placeholder:text-slate-300 focus:ring-1 focus:ring-slate-400 focus:border-slate-400 outline-none disabled:bg-slate-100"
                                            />
                                        </div>
                                        <input
                                            type="text"
                                            v-model="forms[item.id].kode_kegiatan"
                                            :disabled="submission.is_finalized"
                                            placeholder="Keg: 01.02.03"
                                            title="Kode Kegiatan"
                                            class="w-full h-[30px] px-2 text-center text-[11px] font-mono text-slate-700 rounded-lg border border-slate-200 bg-slate-50/60 focus:bg-white placeholder:text-slate-300 focus:ring-1 focus:ring-slate-400 focus:border-slate-400 outline-none disabled:bg-slate-100"
                                        />
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <!-- Program Footer: 1 Tombol Simpan per Program (Sama seperti Waka Review) -->
                    <div class="px-5 py-3.5 bg-slate-50/70 border-t border-slate-100 flex items-center justify-between flex-wrap gap-3">
                        <div class="flex items-center gap-2.5 text-xs text-slate-500 flex-wrap">
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-white border border-slate-200 font-semibold text-slate-700 shadow-2xs">
                                <span
                                    class="w-2 h-2 rounded-full"
                                    :class="getProgramAllocatedCount(program) === (program.items?.length || 0) && (program.items?.length || 0) > 0 ? 'bg-emerald-500' : 'bg-amber-400'"
                                ></span>
                                {{ getProgramAllocatedCount(program) }} dari {{ program.items?.length || 0 }} item teralokasi
                            </span>
                            <span class="text-slate-300">•</span>
                            <span class="text-slate-500 font-medium">
                                Usulan Waka: <strong class="text-slate-800">{{ formatRupiah(getProgramTotalWaka(program)) }}</strong>
                            </span>
                            <span class="text-slate-300">•</span>
                            <span class="text-slate-600 font-medium">
                                Alokasi ARKAS: <strong class="text-emerald-700 font-bold">{{ formatRupiah(getProgramJumlah(program)) }}</strong>
                            </span>
                        </div>

                        <div v-if="!submission.is_finalized">
                            <button
                                type="button"
                                @click="saveProgram(program)"
                                :disabled="programSaving[program.id]"
                                class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 active:scale-95 text-white font-bold text-xs shadow-xs transition-all disabled:opacity-50 cursor-pointer"
                            >
                                <span v-if="programSaving[program.id]" class="w-3.5 h-3.5 border-2 border-white border-t-transparent rounded-full animate-spin"></span>
                                <Check v-else class="w-4 h-4" stroke-width="2.5" />
                                <span>{{ programSaving[program.id] ? 'Menyimpan...' : 'Simpan Program Ini' }}</span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Tombol Simpan Seluruh Alokasi (Jika mengedit lebih dari satu program sekaligus) -->
        <div v-if="!submission.is_finalized && submission.programs?.length > 0" class="flex justify-end mb-8 no-print">
            <button
                type="button"
                @click="saveAll"
                :disabled="batchForm.processing"
                class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs transition shadow-xs disabled:opacity-50 cursor-pointer"
            >
                <Save class="w-4 h-4" />
                <span>{{ batchForm.processing ? 'Menyimpan...' : 'Simpan Seluruh Alokasi' }}</span>
            </button>
        </div>

        <!-- MODAL KONFIRMASI FINALISASI KERTAS KERJA -->
        <div v-if="showFinalizeModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
            <div class="bg-white rounded-2xl shadow-xl border border-slate-100 max-w-lg w-full overflow-hidden transition-all animate-in fade-in zoom-in-95">
                <div class="p-6 border-b border-slate-100 flex items-center justify-between">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center font-bold">
                            <CheckCheck class="w-5 h-5" />
                        </div>
                        <div>
                            <h3 class="text-base font-extrabold text-slate-900">Finalisasi Kertas Kerja — {{ unitName }}</h3>
                            <p class="text-xs text-slate-500">Tahap Akhir Pengesahan Alokasi Anggaran Belanja Unit</p>
                        </div>
                    </div>
                    <button @click="showFinalizeModal = false" class="text-slate-400 hover:text-slate-600 p-1 rounded-lg hover:bg-slate-50 cursor-pointer">
                        <X class="w-5 h-5" />
                    </button>
                </div>

                <form @submit.prevent="submitFinalisasi" class="p-6 space-y-4">
                    <div class="p-4 rounded-xl bg-emerald-50/60 border border-emerald-100">
                        <p class="text-xs text-emerald-800 leading-relaxed m-0">
                            <strong>Perhatian:</strong> Finalisasi ini merupakan tahap penentuan akhir dana RKA untuk unit <strong>{{ unitName }}</strong>. Nilai alokasi belanja yang Anda tetapkan di Kertas Kerja ini akan menjadi nilai resmi yang diterima dan ditampilkan kepada pengusul ({{ submission.pengaju_nama }}).
                        </p>
                    </div>

                    <!-- Ringkasan Anggaran -->
                    <div class="grid grid-cols-2 gap-3">
                        <div class="p-3 rounded-xl bg-slate-50 border border-slate-100">
                            <span class="text-[11px] font-bold text-slate-500 uppercase">Barang &amp; Jasa</span>
                            <p class="text-sm font-extrabold text-blue-700 font-mono mt-1">{{ formatRupiah(getGrandTotalBarangJasa) }}</p>
                        </div>
                        <div class="p-3 rounded-xl bg-slate-50 border border-slate-100">
                            <span class="text-[11px] font-bold text-slate-500 uppercase">Belanja Modal</span>
                            <p class="text-sm font-extrabold text-amber-700 font-mono mt-1">{{ formatRupiah(getGrandTotalModal) }}</p>
                        </div>
                        <div class="col-span-2 p-3.5 rounded-xl bg-emerald-50 border border-emerald-100 flex items-center justify-between">
                            <span class="text-xs font-extrabold text-emerald-900 uppercase">Total Alokasi Final:</span>
                            <span class="text-base font-black text-emerald-700 font-mono">{{ formatRupiah(getGrandTotalJumlah) }}</span>
                        </div>
                    </div>

                    <!-- Penetapan Jadwal Rencana Realisasi Anggaran (Semester & Target Waktu) -->
                    <div class="space-y-2.5 pt-1">
                        <div class="flex items-center justify-between">
                            <label class="block text-xs font-bold text-slate-800">
                                Penetapan Jadwal Rencana Realisasi (ARKAS)
                            </label>
                            <span class="text-[11px] text-slate-500 font-medium">
                                {{ submission.programs.length }} Kegiatan
                            </span>
                        </div>
                        <p class="text-[11px] text-slate-500 m-0 leading-relaxed">
                            Jadwal realisasi yang diisi oleh pengusul bersifat <strong>usulan awal</strong>. Pada tahap finalisasi akhir ini, Anda dapat menyepakati atau menyesuaikan kembali target semester dan bulan realisasi resmi ARKAS:
                        </p>

                        <div class="space-y-2.5 max-h-56 overflow-y-auto pr-1">
                            <div
                                v-for="(program, pIdx) in submission.programs"
                                :key="program.id"
                                class="p-3 rounded-xl bg-slate-50 border border-slate-200/80 space-y-2"
                            >
                                <div class="flex items-start justify-between gap-2">
                                    <div class="min-w-0">
                                        <p class="text-xs font-bold text-slate-900 truncate m-0">
                                            {{ pIdx + 1 }}. {{ program.nama_program }}
                                        </p>
                                        <p class="text-[10px] text-slate-500 m-0 mt-0.5">
                                            Usulan Pengaju:
                                            <strong class="text-slate-700">
                                                {{ getUsulanSemester(program.estimasi_waktu) || 'Belum diisi' }}
                                                <template v-if="getUsulanDueDate(program.estimasi_waktu)">
                                                    • {{ formatDueMonthYear(getUsulanDueDate(program.estimasi_waktu)) }}
                                                </template>
                                            </strong>
                                        </p>
                                    </div>
                                    <span v-if="isRealisasiChanged(program.id)" class="text-[10px] font-bold text-amber-700 bg-amber-50 border border-amber-200 px-2 py-0.5 rounded shrink-0">
                                        Disesuaikan ARKAS
                                    </span>
                                    <span v-else class="text-[10px] font-semibold text-emerald-700 bg-emerald-50 border border-emerald-200 px-2 py-0.5 rounded shrink-0">
                                        Sesuai Usulan
                                    </span>
                                </div>

                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 pt-1">
                                    <div>
                                        <label class="block text-[10px] font-bold text-slate-600 mb-1">
                                            Semester Realisasi Final ARKAS
                                        </label>
                                        <div class="relative">
                                            <select
                                                v-model="programTimeForms[program.id].semester"
                                                class="w-full text-xs h-9 pl-3 pr-8 rounded-lg border border-slate-300 bg-white text-slate-800 font-semibold focus:border-emerald-500 focus:ring-0 appearance-none cursor-pointer"
                                            >
                                                <option value="Semester Ganjil">Semester Ganjil</option>
                                                <option value="Semester Genap">Semester Genap</option>
                                            </select>
                                            <ChevronDown class="w-3.5 h-3.5 text-slate-400 absolute right-2.5 top-1/2 -translate-y-1/2 pointer-events-none" />
                                        </div>
                                    </div>
                                    <div>
                                        <label class="block text-[10px] font-bold text-slate-600 mb-1">
                                            Bulan &amp; Tahun Realisasi Final
                                        </label>
                                        <div class="relative">
                                            <select
                                                :value="getDueMonth(programTimeForms[program.id].due_date)"
                                                @change="setDueMonth(program.id, $event.target.value)"
                                                class="w-full text-xs h-9 pl-3 pr-8 rounded-lg border border-slate-300 bg-white text-slate-800 font-semibold focus:border-emerald-500 focus:ring-0 appearance-none cursor-pointer"
                                            >
                                                <option value="" disabled>-- Pilih Bulan Pelaksanaan --</option>
                                                <option v-for="m in bulanOptions" :key="m.value" :value="m.value">
                                                    {{ m.label }} {{ getDueYear(programTimeForms[program.id].due_date) }}
                                                </option>
                                            </select>
                                            <ChevronDown class="w-3.5 h-3.5 text-slate-400 absolute right-2.5 top-1/2 -translate-y-1/2 pointer-events-none" />
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Catatan Operator -->
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">
                            Catatan Operator ARKAS (Opsional)
                        </label>
                        <textarea
                            v-model="finalizeForm.catatan_operator"
                            rows="3"
                            placeholder="Tuliskan catatan alokasi atau arahan realisasi anggaran jika ada..."
                            class="w-full text-xs rounded-xl border border-slate-200 p-3 focus:outline-none focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500"
                        ></textarea>
                    </div>

                    <div class="flex items-center justify-end gap-2.5 pt-2">
                        <button
                            type="button"
                            @click="showFinalizeModal = false"
                            class="px-4 py-2.5 rounded-xl border border-slate-200 text-slate-600 text-xs font-bold hover:bg-slate-50 transition cursor-pointer"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            :disabled="finalizeForm.processing"
                            class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-extrabold shadow-sm transition disabled:opacity-50 cursor-pointer"
                        >
                            <svg v-if="finalizeForm.processing" class="animate-spin w-4 h-4 text-white" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path></svg>
                            <CheckCheck v-else class="w-4 h-4" />
                            <span>{{ finalizeForm.processing ? 'Memproses...' : 'Ya, Finalisasi Kertas Kerja' }}</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- MODAL BUKA KUNCI FINALISASI -->
        <div v-if="showUnlockModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
            <div class="bg-white rounded-2xl shadow-xl border border-slate-100 max-w-md w-full overflow-hidden transition-all animate-in fade-in zoom-in-95">
                <div class="p-6 border-b border-slate-100 flex items-center justify-between">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center font-bold">
                            <Unlock class="w-5 h-5" />
                        </div>
                        <div>
                            <h3 class="text-base font-extrabold text-slate-900">Buka Kunci — {{ unitName }}</h3>
                            <p class="text-xs text-slate-500">Edit kembali nilai alokasi anggaran unit</p>
                        </div>
                    </div>
                    <button @click="showUnlockModal = false" class="text-slate-400 hover:text-slate-600 p-1 rounded-lg hover:bg-slate-50 cursor-pointer">
                        <X class="w-5 h-5" />
                    </button>
                </div>

                <div class="p-6 space-y-4">
                    <p class="text-xs text-slate-600 leading-relaxed">
                        Membuka kembali kunci finalisasi untuk <strong>{{ unitName }}</strong> akan mengembalikan lembar kerja ini ke status draf internal Operator, dan sementara waktu menonaktifkan tampilan nominal akhir pada histori pengusul hingga difinalisasi kembali.
                    </p>

                    <div class="flex items-center justify-end gap-2.5 pt-2">
                        <button
                            type="button"
                            @click="showUnlockModal = false"
                            class="px-4 py-2.5 rounded-xl border border-slate-200 text-slate-600 text-xs font-bold hover:bg-slate-50 transition cursor-pointer"
                        >
                            Batal
                        </button>
                        <button
                            type="button"
                            @click="submitBukaKunci"
                            :disabled="unlockForm.processing"
                            class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-amber-600 hover:bg-amber-700 text-white text-xs font-extrabold shadow-sm transition disabled:opacity-50 cursor-pointer"
                        >
                            <svg v-if="unlockForm.processing" class="animate-spin w-4 h-4 text-white" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path></svg>
                            <Unlock v-else class="w-4 h-4" />
                            <span>{{ unlockForm.processing ? 'Membuka...' : 'Ya, Buka Kunci' }}</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>

    </AuthenticatedLayout>
</template>
