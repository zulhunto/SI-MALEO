<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, useForm, router } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import { 
    FileText, 
    FileSpreadsheet,
    Building2, 
    Calendar, 
    CheckCircle2,
    CheckCheck,
    Save, 
    ShoppingBag, 
    Landmark,
    Unlock,
    X,
    ArrowLeft,
    Sparkles,
    Check,
    Coins,
    ChevronDown
} from 'lucide-vue-next';

const props = defineProps({
    submission: {
        type: Object,
        required: true,
    },
    unitName: {
        type: String,
        required: true,
    }
});

const formatRupiah = (value) => {
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        minimumFractionDigits: 0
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
        }
    });
};

const submitBukaKunci = () => {
    unlockForm.post(route('operator.rka.bukaKunci', props.submission.id), {
        preserveScroll: true,
        onSuccess: () => {
            showUnlockModal.value = false;
        }
    });
};

// Form and meta state per item
const forms = ref({});
const itemMeta = ref({});

props.submission.programs.forEach(program => {
    program.items.forEach(item => {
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
            const isModal = program.kategori_label?.toLowerCase().includes('modal') || 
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
            nominal: nominal || (bnj + mod)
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
            return s.toLowerCase().includes('ganjil') ? 'Semester Ganjil' : (s.toLowerCase().includes('genap') ? 'Semester Genap' : s);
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
        const date = new Date(parseInt(y), parseInt(m) - 1, 1);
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
            return s.toLowerCase().includes('ganjil') ? 'Semester Ganjil' : (s.toLowerCase().includes('genap') ? 'Semester Genap' : s);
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

function isRealisasiChanged(programId) {
    const prog = props.submission.programs.find(p => p.id === programId);
    if (!prog) return false;
    const initialSem = getUsulanSemester(prog.estimasi_waktu);
    const initialDue = getUsulanDueDate(prog.estimasi_waktu);
    const currentSem = programTimeForms.value[programId]?.semester;
    const currentDue = programTimeForms.value[programId]?.due_date;
    return (initialSem && currentSem && initialSem !== currentSem) || (initialDue && currentDue && initialDue !== currentDue);
}

const programTimeForms = ref({});
props.submission.programs.forEach(prog => {
    programTimeForms.value[prog.id] = {
        semester: getSemester(prog.estimasi_waktu) || 'Semester Ganjil',
        due_date: getDueDate(prog.estimasi_waktu) || '',
        isEditing: false,
    };
});

const saveProgramTime = (programId) => {
    const pt = programTimeForms.value[programId];
    router.put(route('operator.rka.updateProgramWaktu', programId), {
        semester: pt.semester,
        due_date: pt.due_date
    }, {
        preserveScroll: true,
        onSuccess: () => {
            pt.isEditing = false;
        }
    });
};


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
    return program.items.reduce((sum, item) => sum + (parseFloat(forms.value[item.id]?.anggaran_barang_jasa) || 0), 0);
};

const getProgramModal = (program) => {
    return program.items.reduce((sum, item) => sum + (parseFloat(forms.value[item.id]?.anggaran_modal) || 0), 0);
};

const getProgramJumlah = (program) => {
    return getProgramBarangJasa(program) + getProgramModal(program);
};

const getProgramTotalWaka = (program) => {
    return program.items.reduce((sum, item) => sum + (parseFloat(item.total_harga) || 0), 0);
};

const getGrandTotalBarangJasa = computed(() => {
    return props.submission.programs.reduce((sum, program) => sum + getProgramBarangJasa(program), 0);
});

const getGrandTotalModal = computed(() => {
    return props.submission.programs.reduce((sum, program) => sum + getProgramModal(program), 0);
});

const getGrandTotalJumlah = computed(() => {
    return getGrandTotalBarangJasa.value + getGrandTotalModal.value;
});

const getGrandTotalWaka = computed(() => {
    return props.submission.programs.reduce((sum, program) => sum + getProgramTotalWaka(program), 0);
});

// Batch Save All Items & Program Schedules
const batchForm = useForm({
    items: [],
    programs: [],
});

const saveAll = () => {
    const itemsData = [];
    props.submission.programs.forEach(program => {
        program.items.forEach(item => {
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
    });
};

const copyAllFromWaka = () => {
    props.submission.programs.forEach(program => {
        program.items.forEach(item => {
            if (getJumlah(item.id) === 0) {
                applyWakaNominal(item.id, item.total_harga);
            }
        });
    });
};
</script>

<template>
    <Head :title="`Kertas Kerja — ${unitName}`" />

    <AuthenticatedLayout :page-title="`Kertas Kerja RKA TA ${submission.tahun_anggaran}`">
        
        <!-- Header Halaman Bersih Standard SI MALEO -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6 no-print">
            <div class="flex items-center gap-3">
                <Link :href="route('operator.rka.unitList', submission.periode_id)" 
                      class="w-9 h-9 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-600 flex items-center justify-center transition shadow-2xs shrink-0"
                      title="Kembali ke Daftar Unit Pengaju">
                    <ArrowLeft class="w-4 h-4" />
                </Link>
                <div>
                    <div class="flex items-center gap-2 mb-0.5 flex-wrap">
                        <h2 class="text-xl font-extrabold text-slate-900 tracking-tight">
                            Kertas Kerja — {{ unitName }}
                        </h2>
                        <!-- Status Badge Tanpa Border -->
                        <span v-if="submission.is_finalized" class="inline-flex items-center gap-1.5 text-xs font-semibold text-emerald-600">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                            Selesai Difinalisasi
                        </span>
                        <span v-else class="inline-flex items-center gap-1.5 text-xs font-semibold text-amber-600">
                            <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                            Draf Internal Operator
                        </span>
                    </div>
                    <p class="text-xs text-slate-500">
                        Pengusul: <span class="font-medium text-slate-700">{{ submission.pengaju_nama }}</span> • TA {{ submission.tahun_anggaran }} • Penetapan pos belanja &amp; kodefikasi rekening ARKAS
                    </p>
                </div>
            </div>

            <div class="flex items-center gap-2 flex-wrap">
                <!-- Export Buttons Standard Bersih SI MALEO -->
                <a :href="route('operator.rka.exportPdf', submission.id)" 
                   target="_blank"
                   class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 font-bold text-xs transition shadow-2xs"
                   title="Unduh PDF Kertas Kerja">
                    <FileText class="w-3.5 h-3.5 text-rose-500" />
                    <span>PDF</span>
                </a>
                <a :href="route('operator.rka.exportExcel', submission.id)" 
                   class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 font-bold text-xs transition shadow-2xs"
                   title="Unduh Excel Kertas Kerja">
                    <FileSpreadsheet class="w-3.5 h-3.5 text-emerald-600" />
                    <span>Excel</span>
                </a>

                <!-- Action Finalisasi / Buka Kunci -->
                <template v-if="!submission.is_finalized">
                    <button type="button"
                            @click="showFinalizeModal = true"
                            class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs transition shadow-xs cursor-pointer">
                        <CheckCheck class="w-4 h-4" />
                        <span>Finalisasi Kertas Kerja</span>
                    </button>
                </template>
                <template v-else>
                    <button type="button"
                            @click="showUnlockModal = true"
                            class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-600 font-bold text-xs transition shadow-2xs cursor-pointer"
                            title="Buka kembali kunci finalisasi jika perlu revisi nilai alokasi">
                        <Unlock class="w-3.5 h-3.5" />
                        <span>Buka Kunci</span>
                    </button>
                </template>
            </div>
        </div>

        <!-- Clean Stats Strip (MALEO Standard) -->
        <div class="grid grid-cols-2 md:grid-cols-4 gap-3.5 mb-6 no-print">
            <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-2xs">
                <div class="flex items-center justify-between mb-2">
                    <p class="text-[11px] text-slate-400 font-bold uppercase tracking-wider">Disetujui Waka</p>
                    <Coins class="w-4 h-4 text-slate-400" />
                </div>
                <p class="text-xl font-extrabold text-slate-900 mb-0.5">{{ formatRupiah(getGrandTotalWaka) }}</p>
                <p class="text-[11px] text-slate-400">total usulan disetujui waka</p>
            </div>

            <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-2xs">
                <div class="flex items-center justify-between mb-2">
                    <p class="text-[11px] text-slate-400 font-bold uppercase tracking-wider">Belanja Barang &amp; Jasa</p>
                    <ShoppingBag class="w-4 h-4 text-blue-500" />
                </div>
                <p class="text-xl font-extrabold text-blue-600 mb-0.5">{{ formatRupiah(getGrandTotalBarangJasa) }}</p>
                <p class="text-[11px] text-slate-400">pos operasional &amp; BHP</p>
            </div>

            <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-2xs">
                <div class="flex items-center justify-between mb-2">
                    <p class="text-[11px] text-slate-400 font-bold uppercase tracking-wider">Belanja Modal</p>
                    <Landmark class="w-4 h-4 text-amber-500" />
                </div>
                <p class="text-xl font-extrabold text-amber-600 mb-0.5">{{ formatRupiah(getGrandTotalModal) }}</p>
                <p class="text-[11px] text-slate-400">pos aset tetap &amp; inventaris</p>
            </div>

            <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-2xs">
                <div class="flex items-center justify-between mb-2">
                    <p class="text-[11px] text-slate-400 font-bold uppercase tracking-wider">Total Kertas Kerja</p>
                    <Coins class="w-4 h-4 text-emerald-600" />
                </div>
                <p class="text-xl font-extrabold text-emerald-600 mb-0.5">{{ formatRupiah(getGrandTotalJumlah) }}</p>
                <p class="text-[11px] text-slate-400">alokasi resmi ARKAS</p>
            </div>
        </div>

        <!-- Section Toolbar: Ringkasan & Tombol Aksi Cepat -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-4 no-print">
            <div>
                <h3 class="text-sm font-bold text-slate-900">Rincian Anggaran Belanja Kegiatan</h3>
                <p class="text-xs text-slate-400 mt-0.5">{{ submission.programs.length }} Program Terdaftar • Alokasikan anggaran belanja per item usulan</p>
            </div>

            <!-- Toolbar Actions -->
            <div class="flex items-center gap-2 flex-wrap">
                <template v-if="!submission.is_finalized">
                    <button type="button"
                            @click="copyAllFromWaka"
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 font-semibold text-xs transition shadow-2xs cursor-pointer"
                            title="Salin nominal estimasi Waka untuk seluruh item yang masih bernilai 0">
                        <Sparkles class="w-3.5 h-3.5 text-amber-500" />
                        <span>Salin dari Waka</span>
                    </button>
                </template>
            </div>
        </div>

        <!-- Tabel Per Program (Standar SI MALEO) -->
        <div class="space-y-5 mb-8">
            <div v-for="(program, pIdx) in submission.programs" :key="program.id"
                 class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-visible">
                
                <!-- Program Header Ribbon -->
                <div class="px-5 py-3.5 bg-slate-50/70 border-b border-slate-100 flex flex-col md:flex-row md:items-center md:justify-between gap-3">
                    <div class="flex items-center gap-2.5 flex-wrap">
                        <span class="w-6 h-6 rounded-lg bg-emerald-100 text-emerald-700 font-mono font-bold text-xs flex items-center justify-center shrink-0">
                            {{ pIdx + 1 }}
                        </span>
                        <h3 class="text-sm font-bold text-slate-900 tracking-tight m-0">
                            {{ program.nama_program }}
                        </h3>
                        <span v-if="program.kategori_label" class="text-xs font-semibold text-emerald-600">
                            {{ program.kategori_label }}
                        </span>
                        <span class="text-xs text-slate-400">• {{ program.items.length }} Usulan Disetujui</span>
                    </div>

                    <!-- Nominal Summary Program -->
                    <div class="flex items-center gap-3 text-xs font-mono">
                        <span class="text-slate-500 font-sans">
                            Usulan: <strong class="text-slate-800">{{ formatRupiah(getProgramTotalWaka(program)) }}</strong>
                        </span>
                        <span class="text-slate-300">•</span>
                        <span class="text-emerald-700 font-sans">
                            Alokasi: <strong class="text-emerald-700 font-bold">{{ formatRupiah(getProgramJumlah(program)) }}</strong>
                        </span>
                    </div>
                </div>

                <!-- Bar Penetapan Jadwal Rencana Realisasi ARKAS per Program -->
                <div v-if="programTimeForms[program.id]" 
                     class="px-5 py-3 bg-slate-50/50 border-b border-slate-100/90 flex flex-col md:flex-row md:items-center justify-between gap-3 text-xs">
                    <div class="flex items-center gap-3 flex-wrap">
                        <div class="flex items-center gap-1.5 font-bold text-slate-700 shrink-0">
                            <Calendar class="w-4 h-4 text-emerald-600 shrink-0" />
                            <span>Jadwal Realisasi ARKAS:</span>
                        </div>

                        <!-- Dropdown Semester (Dengan padding & icon chevron rapi) -->
                        <div class="relative">
                            <select v-model="programTimeForms[program.id].semester"
                                    :disabled="submission.is_finalized"
                                    class="h-8 pl-3 pr-8 rounded-xl border border-slate-200 bg-white text-slate-800 font-semibold text-xs focus:outline-none focus:border-emerald-500 transition shadow-2xs disabled:bg-slate-100 cursor-pointer appearance-none">
                                <option value="Semester Ganjil">Semester Ganjil</option>
                                <option value="Semester Genap">Semester Genap</option>
                            </select>
                            <ChevronDown class="w-3.5 h-3.5 text-slate-400 absolute right-2.5 top-1/2 -translate-y-1/2 pointer-events-none" />
                        </div>

                        <!-- Input Kalender Bulan & Tahun Native (Popup Grid Bulan & Tahun) -->
                        <input type="month"
                               v-model="programTimeForms[program.id].due_date"
                               :disabled="submission.is_finalized"
                               @click="$event.target.showPicker && $event.target.showPicker()"
                               class="h-8 px-3 rounded-xl border border-slate-200 bg-white text-slate-800 font-semibold text-xs focus:outline-none focus:border-emerald-500 transition shadow-2xs disabled:bg-slate-100 cursor-pointer" />

                        <!-- Indikator jika disesuaikan ARKAS -->
                        <span v-if="isRealisasiChanged(program.id)" 
                              class="text-xs font-semibold text-amber-600"
                              :title="'Usulan Awal Pengaju: ' + (getUsulanSemester(program.estimasi_waktu) || '-') + ' (' + formatDueMonthYear(getUsulanDueDate(program.estimasi_waktu)) + ')'">
                            Disesuaikan ARKAS (Usulan: {{ getUsulanSemester(program.estimasi_waktu) }})
                        </span>
                    </div>

                    <!-- Usulan Awal Pengusul -->
                    <div class="text-[11px] text-slate-400">
                        Usulan Awal: <strong class="text-slate-600 font-semibold">{{ getUsulanSemester(program.estimasi_waktu) || '-' }}</strong>
                        <template v-if="getUsulanDueDate(program.estimasi_waktu)">
                            • <strong class="text-slate-600 font-semibold">{{ formatDueMonthYear(getUsulanDueDate(program.estimasi_waktu)) }}</strong>
                        </template>
                    </div>
                </div>

                <!-- Formulir Kartu Item Usulan (Standar SI MALEO) -->
                <div class="p-4 sm:p-5 space-y-4">
                    <div v-for="(item, iIdx) in program.items" :key="item.id"
                         class="p-4 sm:p-5 rounded-2xl bg-slate-50/70 border border-slate-200/80 hover:border-slate-300 transition space-y-4">
                        
                        <!-- Header Kartu Item: Info Usulan, Target & Nominal Waka -->
                        <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-3 pb-3 border-b border-slate-200/60">
                            <div class="flex items-start gap-2.5">
                                <span class="px-2.5 py-1 rounded-xl bg-white border border-slate-200 text-xs font-bold text-slate-700 shadow-2xs shrink-0">
                                    Item {{ iIdx + 1 }}
                                </span>
                                <div>
                                    <h4 class="text-xs font-bold text-slate-900 leading-snug">
                                        {{ item.kebutuhan }}
                                    </h4>
                                    <p v-if="item.spesifikasi" class="text-[11px] text-slate-500 italic mt-0.5 leading-relaxed">
                                        {{ item.spesifikasi }}
                                    </p>
                                    <div class="flex items-center gap-2 mt-1.5 text-[11px] text-slate-400 flex-wrap">
                                        <span>Target: <strong class="text-slate-700 font-semibold">{{ item.volume }} {{ item.satuan }}</strong></span>
                                        <span class="text-slate-300">•</span>
                                        <span>Harga Satuan: <strong class="text-slate-700 font-mono">{{ formatRupiah(item.harga_satuan) }}</strong></span>
                                        <template v-if="item.catatan">
                                            <span class="text-slate-300">•</span>
                                            <span class="text-slate-500">Catatan Waka: {{ item.catatan }}</span>
                                        </template>
                                    </div>
                                </div>
                            </div>

                            <!-- Nilai Disetujui Waka -->
                            <div class="shrink-0 flex items-center sm:flex-col sm:items-end justify-between sm:justify-center p-2.5 rounded-xl bg-white border border-slate-200/80 shadow-2xs">
                                <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Disetujui Waka</span>
                                <span class="text-xs font-extrabold text-slate-800 font-mono">{{ formatRupiah(item.total_harga) }}</span>
                            </div>
                        </div>

                        <!-- Form Controls Grid (Clean, Teratur & Lapang) -->
                        <div class="grid grid-cols-1 md:grid-cols-12 gap-3.5 pt-1">
                            <!-- 1. Pos Belanja ARKAS (4 cols) -->
                            <div class="md:col-span-4">
                                <label class="block text-[11px] font-bold text-slate-700 mb-1.5">
                                    Pos Belanja ARKAS
                                </label>
                                <div class="grid grid-cols-2 gap-1.5 p-1 rounded-xl bg-slate-100/90 border border-slate-200/70">
                                    <button type="button" 
                                            @click="setPosBelanja(item.id, 'barang_jasa')"
                                            :disabled="submission.is_finalized"
                                            class="py-2 px-2.5 rounded-lg text-xs font-bold transition flex items-center justify-center gap-1.5 cursor-pointer"
                                            :class="itemMeta[item.id]?.pos === 'barang_jasa' ? 'bg-white text-blue-700 shadow-2xs' : 'text-slate-500 hover:text-slate-800'">
                                        <ShoppingBag class="w-3.5 h-3.5 text-blue-500" />
                                        <span>Barang &amp; Jasa</span>
                                    </button>
                                    <button type="button" 
                                            @click="setPosBelanja(item.id, 'modal')"
                                            :disabled="submission.is_finalized"
                                            class="py-2 px-2.5 rounded-lg text-xs font-bold transition flex items-center justify-center gap-1.5 cursor-pointer"
                                            :class="itemMeta[item.id]?.pos === 'modal' ? 'bg-white text-amber-700 shadow-2xs' : 'text-slate-500 hover:text-slate-800'">
                                        <Landmark class="w-3.5 h-3.5 text-amber-500" />
                                        <span>Modal</span>
                                    </button>
                                </div>
                                <span class="text-[10px] text-slate-400 block mt-1">
                                    {{ itemMeta[item.id]?.pos === 'modal' ? 'Pos aset tetap, alat & inventaris' : 'Pos operasional, barang habis pakai & jasa' }}
                                </span>
                            </div>

                            <!-- 2. Nominal Alokasi ARKAS (4 cols) -->
                            <div class="md:col-span-4">
                                <div class="flex items-center justify-between mb-1.5">
                                    <label class="block text-[11px] font-bold text-slate-700">
                                        Nominal Alokasi ARKAS (Rp)
                                    </label>
                                    <button v-if="!submission.is_finalized && itemMeta[item.id]?.nominal !== parseFloat(item.total_harga)"
                                            type="button"
                                            @click="applyWakaNominal(item.id, item.total_harga)"
                                            class="text-[10px] font-bold text-emerald-600 hover:text-emerald-700 hover:underline inline-flex items-center gap-1 cursor-pointer"
                                            title="Salin nominal persis dari nilai disetujui Waka">
                                        <Sparkles class="w-2.5 h-2.5 text-amber-500" />
                                        <span>Sama dg Waka</span>
                                    </button>
                                </div>
                                <div class="relative">
                                    <span class="absolute left-3 top-1/2 -translate-y-1/2 text-xs font-bold text-slate-400 font-mono">Rp</span>
                                    <input type="number"
                                           min="0"
                                           :disabled="submission.is_finalized"
                                           :value="itemMeta[item.id]?.nominal"
                                           @input="setNominal(item.id, $event.target.value)"
                                           placeholder="0"
                                           class="w-full pl-9 pr-3 py-2 text-xs font-mono font-extrabold rounded-xl border border-slate-200 bg-white text-slate-900 focus:outline-none focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 transition shadow-2xs disabled:bg-slate-100" />
                                </div>
                                <span class="text-[10px] text-slate-400 block mt-1">
                                    Alokasi saat ini: <strong class="font-mono text-slate-700">{{ formatRupiah(itemMeta[item.id]?.nominal) }}</strong>
                                </span>
                            </div>

                            <!-- 3. Kode Rekening Belanja ARKAS (4 cols) -->
                            <div class="md:col-span-4">
                                <label class="block text-[11px] font-bold text-slate-700 mb-1.5">
                                    Kode Rekening Belanja ARKAS
                                </label>
                                <input type="text"
                                       v-model="forms[item.id].kode_rekening"
                                       :disabled="submission.is_finalized"
                                       placeholder="Contoh: 5.1.02.01.01.0024"
                                       class="w-full px-3 py-2 text-xs font-mono rounded-xl border border-slate-200 bg-white placeholder-slate-300 focus:outline-none focus:border-emerald-500 transition shadow-2xs disabled:bg-slate-100" />
                                <span class="text-[10px] text-slate-400 block mt-1">Kode rekening belanja sesuai bagan ARKAS</span>
                            </div>

                            <!-- 4. Kodefikasi Program, Sub Program & Kegiatan (7 cols) -->
                            <div class="md:col-span-7">
                                <label class="block text-[11px] font-bold text-slate-700 mb-1.5">
                                    Kodefikasi Kegiatan ARKAS (Prog • Sub • Keg)
                                </label>
                                <div class="grid grid-cols-3 gap-2">
                                    <div>
                                        <input type="text" 
                                               v-model="forms[item.id].kode_prog" 
                                               :disabled="submission.is_finalized" 
                                               placeholder="01" 
                                               class="w-full text-center text-xs font-mono py-1.5 px-2 rounded-xl border border-slate-200 bg-white placeholder-slate-300 focus:outline-none focus:border-emerald-500 transition shadow-2xs disabled:bg-slate-100" />
                                        <span class="text-[10px] text-slate-400 block text-center mt-0.5">Kode Prog</span>
                                    </div>
                                    <div>
                                        <input type="text" 
                                               v-model="forms[item.id].kode_sub_prog" 
                                               :disabled="submission.is_finalized" 
                                               placeholder="01.02" 
                                               class="w-full text-center text-xs font-mono py-1.5 px-2 rounded-xl border border-slate-200 bg-white placeholder-slate-300 focus:outline-none focus:border-emerald-500 transition shadow-2xs disabled:bg-slate-100" />
                                        <span class="text-[10px] text-slate-400 block text-center mt-0.5">Kode Sub</span>
                                    </div>
                                    <div>
                                        <input type="text" 
                                               v-model="forms[item.id].kode_kegiatan" 
                                               :disabled="submission.is_finalized" 
                                               placeholder="01.02.03" 
                                               class="w-full text-center text-xs font-mono py-1.5 px-2 rounded-xl border border-slate-200 bg-white placeholder-slate-300 focus:outline-none focus:border-emerald-500 transition shadow-2xs disabled:bg-slate-100" />
                                        <span class="text-[10px] text-slate-400 block text-center mt-0.5">Kode Kegiatan</span>
                                    </div>
                                </div>
                            </div>

                            <!-- 5. Lokasi Pelaksanaan (5 cols) -->
                            <div class="md:col-span-5">
                                <label class="block text-[11px] font-bold text-slate-700 mb-1.5">
                                    Lokasi Pelaksanaan
                                </label>
                                <input type="text" 
                                       v-model="forms[item.id].lokasi_kegiatan" 
                                       :disabled="submission.is_finalized" 
                                       placeholder="SMK NEGERI 1 GORONTALO" 
                                       class="w-full px-3 py-1.5 text-xs rounded-xl border border-slate-200 bg-white placeholder-slate-300 focus:outline-none focus:border-emerald-500 transition shadow-2xs disabled:bg-slate-100" />
                                <span class="text-[10px] text-slate-400 block mt-0.5">Sekolah / Unit Pelaksana Kegiatan</span>
                            </div>
                        </div>

                    </div>
                </div>

            </div>
        </div>

        <!-- Tombol Simpan Seluruh Alokasi di Bagian Bawah -->
        <div v-if="!submission.is_finalized" class="flex justify-end mb-8 no-print">
            <button type="button"
                    @click="saveAll"
                    :disabled="batchForm.processing"
                    class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-6 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs transition shadow-2xs hover:shadow-xs disabled:opacity-50 cursor-pointer">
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
                            <div v-for="(program, pIdx) in submission.programs" :key="program.id"
                                 class="p-3 rounded-xl bg-slate-50 border border-slate-200/80 space-y-2">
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
                                            <select v-model="programTimeForms[program.id].semester"
                                                    class="w-full text-xs h-9 pl-3 pr-8 rounded-lg border border-slate-300 bg-white text-slate-800 font-semibold focus:border-emerald-500 focus:ring-0 appearance-none cursor-pointer">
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
                                            <select :value="getDueMonth(programTimeForms[program.id].due_date)"
                                                    @change="setDueMonth(program.id, $event.target.value)"
                                                    class="w-full text-xs h-9 pl-3 pr-8 rounded-lg border border-slate-300 bg-white text-slate-800 font-semibold focus:border-emerald-500 focus:ring-0 appearance-none cursor-pointer">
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
