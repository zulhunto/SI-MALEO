<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { ref, reactive, computed, onMounted, onBeforeUnmount } from 'vue';
import { useToast } from '@/Composables/useToast';
import { showConfirm } from '@/Utils/alert';
import { 
    ArrowLeft, Plus, Trash2, Save, Calendar, Clock, 
    AlertCircle, CheckCircle2, FileText, ExternalLink, HelpCircle, Sparkles,
    ChevronDown, Check
} from 'lucide-vue-next';

const props = defineProps({
    submission: {
        type: Object,
        required: true,
    },
    program: {
        type: Object,
        default: null,
    },
    isEdit: {
        type: Boolean,
        default: false,
    },
    kategoriOptions: {
        type: Object,
        default: () => ({}),
    },
    userUnit: {
        type: String,
        default: '',
    },
    periodeAktif: {
        type: Object,
        default: null,
    },
});

const { addToast } = useToast();
const isSubmitting = ref(false);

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

const activeSatuanDropdown = ref(null);
const satuanSearch = ref('');

function toggleSatuanDropdown(idx) {
    if (activeSatuanDropdown.value === idx) {
        activeSatuanDropdown.value = null;
    } else {
        activeSatuanDropdown.value = idx;
        satuanSearch.value = '';
    }
}

const filteredSatuanOptions = computed(() => {
    const q = satuanSearch.value.trim().toLowerCase();
    if (!q) return satuanOptions;
    return satuanOptions.filter(opt => opt.toLowerCase().includes(q));
});

function selectSatuan(item, opt) {
    if (opt === 'Lainnya') {
        item.satuan_type = 'Lainnya';
        if (!item.satuan_custom) {
            item.satuan_custom = '';
        }
        item.satuan = item.satuan_custom;
    } else {
        item.satuan_type = opt;
        item.satuan = opt;
        item.satuan_custom = '';
    }
    activeSatuanDropdown.value = null;
    satuanSearch.value = '';
}

onMounted(() => {
    const handleOutsideClick = (e) => {
        if (!e.target.closest('.satuan-dropdown-container')) {
            activeSatuanDropdown.value = null;
        }
    };
    window.addEventListener('click', handleOutsideClick);
    onBeforeUnmount(() => {
        window.removeEventListener('click', handleOutsideClick);
    });
});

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
        const val = ew.due_date || (Array.isArray(ew) && ew[0]?.due_date) || '';
        if (typeof val === 'string' && val.length >= 7) {
            return val.substring(0, 7);
        }
        return val;
    }
    return '';
}

const initialItem = () => ({
    id: null,
    kebutuhan: '',
    spesifikasi: '',
    analisis_penggunaan: '',
    volume: 1,
    satuan: 'Unit',
    satuan_type: 'Unit',
    satuan_custom: '',
    link_referensi: '',
    keterangan: '',
    keputusan: null,
    catatan: '',
    show_analisis: false,
});

function applyAnalysisTemplate(item, type) {
    const vol = item.volume || 1;
    const sat = item.satuan || 'unit';
    const namaProg = form.nama_program ? `kegiatan "${form.nama_program}"` : 'kegiatan';

    if (type === 'rombel') {
        item.analisis_penggunaan = `Digunakan untuk praktik ... kelas × ... siswa = total ${vol} ${sat} (alokasi ... per siswa/kelompok).`;
    } else if (type === 'kegiatan') {
        item.analisis_penggunaan = `Kebutuhan operasional pelaksanaan ${namaProg} dengan target ... peserta/jadwal, estimasi kebutuhan ${vol} ${sat}.`;
    } else if (type === 'distribusi') {
        item.analisis_penggunaan = `Didistribusikan untuk alokasi ... ruangan/jurusan, masing-masing memperoleh ... ${sat} untuk periode kegiatan ini.`;
    }
}

const form = reactive({
    submission_id: props.submission.id,
    program_id: props.program?.id || null,
    nama_program: props.program?.nama_program || '',
    kategori_program: props.program?.kategori_program || '',
    kategori_lainnya: props.program?.kategori_lainnya || '',
    semester: props.program ? getSemester(props.program.estimasi_waktu) : '',
    due_date: props.program ? getDueDate(props.program.estimasi_waktu) : '',
    items: props.program?.items?.length > 0
        ? props.program.items.map(item => {
            const isStandard = satuanOptions.includes(item.satuan);
            return {
                id: item.id || null,
                kebutuhan: item.kebutuhan,
                spesifikasi: item.spesifikasi || '',
                analisis_penggunaan: item.analisis_penggunaan || '',
                volume: item.volume,
                volume_usulan: item.volume_usulan ?? null,
                satuan: item.satuan || 'Unit',
                satuan_usulan: item.satuan_usulan ?? null,
                wajib_analisis: Boolean(item.wajib_analisis ?? false),
                satuan_type: isStandard ? (item.satuan || 'Unit') : 'Lainnya',
                satuan_custom: isStandard ? '' : (item.satuan || ''),
                link_referensi: item.link_referensi || '',
                keterangan: item.keterangan || '',
                keputusan: item.keputusan || null,
                catatan: item.catatan || item.catatan_penolakan || '',
                show_analisis: !!(item.analisis_penggunaan || item.keputusan === 'disetujui_dengan_catatan'),
            };
        })
        : [initialItem()],
});

function addItemRow() {
    form.items.push(initialItem());
}

async function removeItemRow(index) {
    if (form.items.length <= 1) {
        addToast('Minimal harus ada 1 item kebutuhan pada program ini.', 'warning');
        return;
    }
    const item = form.items[index];
    if (item.kebutuhan?.trim()) {
        const result = await showConfirm({
            title: 'Hapus Baris Item?',
            text: `Yakin ingin menghapus item "${item.kebutuhan}"?`,
            icon: 'warning',
            isDanger: true,
            confirmText: 'Ya, Hapus',
            cancelText: 'Batal'
        });
        if (!result.isConfirmed) return;
    }
    form.items.splice(index, 1);
}

function saveProgram() {
    if (!form.nama_program.trim()) {
        addToast('Nama program / kegiatan wajib diisi.', 'error');
        return;
    }
    if (!form.kategori_program) {
        addToast('Kategori program / kegiatan wajib dipilih.', 'error');
        return;
    }
    if (form.kategori_program === 'lainnya' && !form.kategori_lainnya.trim()) {
        addToast('Sebutkan kategori lainnya yang dipilih.', 'error');
        return;
    }
    if (!form.semester) {
        addToast('Pilih semester pelaksanaan kegiatan (Semester Ganjil atau Genap).', 'error');
        return;
    }
    if (!form.due_date) {
        addToast('Pilih due date / target batas waktu pelaksanaan kegiatan.', 'error');
        return;
    }
    for (let i = 0; i < form.items.length; i++) {
        const it = form.items[i];
        if (!it.kebutuhan.trim()) {
            addToast(`Nama barang / kebutuhan pada baris ${i + 1} wajib diisi.`, 'error');
            return;
        }
        if (!it.volume || it.volume < 1) {
            addToast(`Volume pada baris ${i + 1} minimal 1.`, 'error');
            return;
        }
        if (it.satuan_type === 'Lainnya') {
            if (!it.satuan_custom || !it.satuan_custom.trim()) {
                addToast(`Satuan barang pada baris ${i + 1} wajib diisi karena memilih opsi 'Lainnya'.`, 'error');
                return;
            }
            it.satuan = it.satuan_custom.trim();
        } else {
            it.satuan = it.satuan_type || it.satuan || 'Unit';
        }
        // Wajib jika barang disetujui dengan catatan dan mewajibkan analisis penggunaan
        const isAdjusted = it.volume_usulan !== null && it.volume_usulan !== undefined
            && (Number(it.volume_usulan) !== Number(it.volume) || it.satuan_usulan !== it.satuan);
        const requiresAnalisis = Boolean(it.wajib_analisis) || !isAdjusted;
        if (it.keputusan === 'disetujui_dengan_catatan' && requiresAnalisis && !it.analisis_penggunaan?.trim()) {
            addToast(`Barang "${it.kebutuhan}" pada baris ${i + 1} berstatus Disetujui dengan Catatan. Anda wajib menyertakan analisis penggunaan sesuai catatan Waka Sarpras.`, 'warning');
            return;
        }
    }

    isSubmitting.value = true;
    router.post(route('rka.saveProgram'), {
        submission_id: form.submission_id,
        program_id: form.program_id,
        nama_program: form.nama_program,
        kategori_program: form.kategori_program,
        kategori_lainnya: form.kategori_lainnya,
        estimasi_waktu: {
            semester: form.semester,
            due_date: form.due_date,
        },
        items: form.items,
    }, {
        onError: (errors) => {
            const firstErr = Object.values(errors)[0] || 'Terjadi kesalahan saat menyimpan program.';
            addToast(firstErr, 'error');
        },
        onFinish: () => {
            isSubmitting.value = false;
        }
    });
}

function formatDate(dateStr) {
    if (!dateStr) return '-';
    const parts = String(dateStr).split('T')[0].split(' ')[0].split('-');
    if (parts.length === 3) {
        const year = parts[0];
        const monthIndex = parseInt(parts[1], 10) - 1;
        const day = parseInt(parts[2], 10);
        const months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
        return `${day} ${months[monthIndex] || parts[1]} ${year}`;
    }
    return dateStr;
}
</script>

<template>
    <Head :title="isEdit ? 'Edit Program Kegiatan' : 'Tambah Program Kegiatan'" />
    <AuthenticatedLayout :page-title="isEdit ? 'Edit Program Kegiatan' : 'Tambah Program Kegiatan'">

        <!-- Top Navigation & Header -->
        <div class="mb-6">
            <!-- Breadcrumbs -->
            <div class="flex items-center gap-2 text-xs text-slate-400 mb-3">
                <Link :href="route('rka.pengajuan')" class="hover:text-slate-700 transition font-medium">
                    Pengajuan RKA
                </Link>
                <span class="text-slate-300">/</span>
                <span class="text-slate-600 font-semibold">
                    {{ isEdit ? 'Edit Usulan Program' : 'Tambah Usulan Program Kegiatan' }}
                </span>
            </div>

            <!-- Header Info Card -->
            <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-xs flex items-center justify-between gap-4">
                <div class="flex items-start gap-3.5">
                    <Link :href="route('rka.pengajuan')" 
                          class="w-10 h-10 rounded-xl border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#111827] hover:bg-slate-50 dark:hover:bg-[#162032] flex items-center justify-center text-slate-600 dark:text-slate-300 transition-colors shadow-2xs group cursor-pointer"
                          title="Kembali ke Pengajuan RKA">
                        <ArrowLeft class="w-4 h-4 transition-transform group-hover:-translate-x-0.5" />
                    </Link>
                    <div>
                        <div class="flex items-center gap-2.5 flex-wrap">
                            <h2 class="text-lg font-extrabold text-slate-900 tracking-tight">
                                {{ isEdit ? 'Edit Program / Kegiatan' : ((submission.status === 'selesai' || submission.programs?.some(p => p.dikunci_pengaju)) ? 'Tambah Program Susulan' : 'Tambah Program / Kegiatan Baru') }}
                            </h2>
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-slate-100 text-slate-700 border border-slate-200">
                                {{ userUnit }}
                            </span>
                            <span v-if="periodeAktif" class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-slate-100 text-slate-600">
                                TA {{ periodeAktif.tahun_anggaran }} (s.d. {{ formatDate(periodeAktif.tanggal_selesai) }})
                            </span>
                        </div>
                        <p class="text-xs text-slate-500 mt-1">
                            {{ (!isEdit && (submission.status === 'selesai' || submission.programs?.some(p => p.dikunci_pengaju)))
                                ? 'Program baru ini akan ditambahkan sebagai usulan susulan tanpa mengubah program yang sudah selesai ditinjau Waka Sarpras.'
                                : 'Lengkapi deskripsi program kerja dan rincikan seluruh barang/peralatan kebutuhan sarana & prasarana.' }}
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Form Body -->
        <form @submit.prevent="saveProgram" class="space-y-6">

            <!-- Card 1: Informasi Program & Target Waktu Pelaksanaan -->
            <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-100 bg-slate-50/60 flex items-center gap-3">
                    <div class="w-8 h-8 rounded-lg bg-emerald-500 text-white flex items-center justify-center font-bold text-xs shadow-xs shadow-emerald-500/20">
                        1
                    </div>
                    <div>
                        <h3 class="text-sm font-bold text-slate-900">Informasi Program &amp; Waktu Pelaksanaan</h3>
                        <p class="text-xs text-slate-400 mt-0.5">Tentukan nama usulan program kerja, kategori bidang, dan target jadwal pelaksanaan</p>
                    </div>
                </div>

                <div class="p-6 space-y-5">
                    <!-- Nama Program -->
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">
                            Nama Program / Kegiatan <span class="text-rose-500">*</span>
                        </label>
                        <input v-model="form.nama_program" type="text" 
                               placeholder="Contoh: Peningkatan Fasilitas Praktik Jaringan Komputer / Pengadaan Alat Ukur Kelistrikan"
                               class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-xs text-slate-800 placeholder:text-slate-300 focus:outline-none focus:border-slate-400 transition" />
                        <p class="text-[11px] text-slate-400 mt-1">Gunakan nama program yang jelas dan mendeskripsikan tujuan kegiatan.</p>
                    </div>

                    <!-- Kategori Program / Kegiatan -->
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">
                            Kategori Program / Kegiatan <span class="text-rose-500">*</span>
                        </label>
                        <select v-model="form.kategori_program"
                                class="w-full px-4 py-2.5 rounded-xl border border-slate-200 bg-white text-xs text-slate-800 focus:outline-none focus:border-slate-400 transition cursor-pointer">
                            <option value="" disabled>-- Pilih Kategori Program / Kegiatan --</option>
                            <option v-for="(label, key) in kategoriOptions" :key="key" :value="key">
                                {{ label }}
                            </option>
                        </select>

                        <!-- Input kondisional jika memilih "Lainnya" -->
                        <div v-if="form.kategori_program === 'lainnya'" class="mt-3 p-3.5 rounded-xl bg-slate-50 border border-slate-200">
                            <label class="block text-xs font-semibold text-slate-700 mb-1">
                                Sebutkan Kategori Lainnya <span class="text-rose-500">*</span>
                            </label>
                            <input v-model="form.kategori_lainnya" type="text"
                                   placeholder="Ketikkan kategori program/kegiatan Anda..."
                                   class="w-full px-3.5 py-2 rounded-lg border border-slate-200 bg-white text-xs text-slate-800 placeholder:text-slate-400 focus:outline-none focus:border-slate-400 transition" />
                        </div>
                    </div>

                    <!-- Estimasi Waktu: Semester & Due Date -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 pt-2">
                        <!-- Dropdown Semester -->
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1.5 flex items-center gap-1.5">
                                <Calendar class="w-4 h-4 text-slate-500" />
                                Usulan Semester Pelaksanaan <span class="text-rose-500">*</span>
                            </label>
                            <select v-model="form.semester"
                                    class="w-full px-4 py-2.5 rounded-xl border border-slate-200 bg-white text-xs text-slate-800 focus:outline-none focus:border-slate-400 transition cursor-pointer">
                                <option value="" disabled>-- Pilih Usulan Semester --</option>
                                <option value="Semester Ganjil">Semester Ganjil</option>
                                <option value="Semester Genap">Semester Genap</option>
                            </select>
                            <p class="text-[11px] text-slate-400 mt-1">Jadwal semester yang diusulkan oleh unit pengaju.</p>
                        </div>

                        <!-- Due Date (Target Waktu Pelaksanaan: Bulan & Tahun) -->
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1.5 flex items-center gap-1.5">
                                <Clock class="w-4 h-4 text-slate-500" />
                                Usulan Target Waktu (Bulan &amp; Tahun) <span class="text-rose-500">*</span>
                            </label>
                            <input v-model="form.due_date" type="month"
                                   class="w-full px-4 py-2 rounded-xl border border-slate-200 bg-white text-xs text-slate-800 focus:outline-none focus:border-slate-400 transition cursor-pointer" />
                            <p class="text-[11px] text-slate-400 mt-1">Usulan target bulan &amp; tahun pelaksanaan kegiatan.</p>
                        </div>
                    </div>

                    <!-- Info Usulan Realisasi vs Finalisasi Operator ARKAS -->
                    <div class="mt-3 p-3 rounded-xl bg-amber-50/70 border border-amber-200/80 text-[11px] text-amber-800 flex items-start gap-2">
                        <AlertCircle class="w-4 h-4 text-amber-600 shrink-0 mt-0.5" />
                        <p class="m-0 leading-relaxed">
                            <strong>Catatan Rencana Realisasi:</strong> Jadwal semester dan bulan yang Anda pilih di atas bersifat <strong>usulan awal</strong>. Penetapan resmi semester dan target waktu pelaksanaan akan disepakati dan diputuskan pada tahap finalisasi oleh Tim Operator ARKAS sesuai ketersediaan anggaran.
                        </p>
                    </div>
                </div>
            </div>

            <!-- Card 2: Rincian Barang / Kebutuhan -->
            <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-visible">
                <div class="px-6 py-4 border-b border-slate-100 bg-slate-50/60 rounded-t-2xl flex items-center justify-between flex-wrap gap-3">
                    <div class="flex items-center gap-3">
                        <div class="w-8 h-8 rounded-lg bg-emerald-500 text-white flex items-center justify-center font-bold text-xs shadow-xs shadow-emerald-500/20">
                            2
                        </div>
                        <div>
                            <div class="flex items-center gap-2">
                                <h3 class="text-sm font-bold text-slate-900">Rincian Barang &amp; Kebutuhan</h3>
                                <span class="px-2 py-0.5 rounded-md bg-white border border-slate-200 text-slate-600 font-semibold text-xs">
                                    {{ form.items.length }} Item
                                </span>
                            </div>
                            <p class="text-xs text-slate-400 mt-0.5">Rincikan barang yang dibutuhkan, volume, satuan, spesifikasi, dan justifikasi penggunaannya</p>
                        </div>
                    </div>
                </div>

                <div class="p-6 space-y-4">
                    <!-- Item List Card -->
                    <div v-for="(item, idx) in form.items" :key="idx"
                         class="p-5 rounded-2xl bg-slate-50/70 border border-slate-200/80 hover:border-slate-300 transition space-y-4 relative overflow-visible"
                         :style="{ zIndex: activeSatuanDropdown === idx ? 40 : 1 }">
                        
                        <!-- Item Header -->
                        <div class="flex items-center justify-between pb-3 border-b border-slate-200/60">
                            <div class="flex items-center gap-2">
                                <span class="px-2.5 py-1 rounded-lg bg-white border border-slate-200 text-xs font-bold text-slate-700">
                                    Item {{ idx + 1 }}
                                </span>
                                <span v-if="item.kebutuhan" class="text-xs font-semibold text-slate-600 truncate max-w-md">
                                    {{ item.kebutuhan }}
                                </span>
                            </div>

                            <button v-if="form.items.length > 1" type="button" @click="removeItemRow(idx)"
                                    class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-xs font-semibold text-rose-600 hover:bg-rose-50 transition cursor-pointer"
                                    title="Hapus baris ini">
                                <Trash2 class="w-3.5 h-3.5" />
                                <span>Hapus</span>
                            </button>
                        </div>

                        <!-- Item Fields Grid -->
                        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-12 gap-3.5">
                            <!-- Nama Barang -->
                            <div class="md:col-span-5">
                                <label class="block text-[11px] font-bold text-slate-700 mb-1">
                                    Nama Barang / Kebutuhan <span class="text-rose-500">*</span>
                                </label>
                                <input v-model="item.kebutuhan" type="text" placeholder="Contoh: Kabel UTP Cat6 305m / Kertas HVS A4 80gr"
                                       class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-white text-xs text-slate-800 placeholder:text-slate-300 focus:outline-none focus:border-emerald-500 transition" />
                            </div>

                            <!-- Volume -->
                            <div class="md:col-span-2">
                                <label class="block text-[11px] font-bold text-slate-700 mb-1">
                                    Volume <span class="text-rose-500">*</span>
                                </label>
                                <input v-model.number="item.volume" type="number" min="1" placeholder="1"
                                       :disabled="item.keputusan === 'disetujui_dengan_catatan' && item.volume_usulan !== null"
                                       class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-white text-xs text-slate-800 focus:outline-none focus:border-emerald-500 text-center font-bold transition disabled:bg-slate-100 disabled:text-slate-600" />
                            </div>

                            <!-- Satuan -->
                            <div class="md:col-span-2 relative satuan-dropdown-container">
                                <label class="block text-[11px] font-bold text-slate-700 mb-1">
                                    Satuan <span class="text-rose-500">*</span>
                                </label>

                                <!-- Trigger Button (Menyerupai Select Box) -->
                                <button type="button"
                                        :disabled="item.keputusan === 'disetujui_dengan_catatan' && item.volume_usulan !== null"
                                        @click.stop="toggleSatuanDropdown(idx)"
                                        class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-white text-xs text-slate-800 focus:outline-none focus:border-emerald-500 transition cursor-pointer flex items-center justify-between gap-1 shadow-2xs hover:border-slate-300 disabled:bg-slate-100 disabled:text-slate-600 disabled:cursor-not-allowed">
                                    <span class="truncate font-medium text-slate-800">
                                        {{ item.satuan_type === 'Lainnya' ? (item.satuan_custom ? item.satuan_custom : 'Lainnya') : (item.satuan_type || item.satuan || 'Unit') }}
                                    </span>
                                    <ChevronDown class="w-3.5 h-3.5 text-slate-400 shrink-0 transition-transform duration-200"
                                                 :class="{ 'rotate-180': activeSatuanDropdown === idx }" />
                                </button>

                                <!-- Dropdown List: PASTI KE BAWAH (top-full mt-1) -->
                                <div v-if="activeSatuanDropdown === idx"
                                     class="absolute left-0 top-full mt-1 w-full min-w-[160px] rounded-xl border border-slate-200 bg-white shadow-xl z-50 overflow-hidden text-xs">
                                    <!-- Search Filter Satuan -->
                                    <div class="p-1.5 border-b border-slate-100 bg-slate-50/70">
                                        <input v-model="satuanSearch"
                                               type="text"
                                               placeholder="Cari satuan..."
                                               @click.stop
                                               class="w-full px-2.5 py-1 text-xs rounded-lg border border-slate-200 bg-white focus:outline-none focus:border-emerald-500 placeholder:text-slate-400" />
                                    </div>

                                    <!-- Daftar Opsi Satuan (Scrollable) -->
                                    <div class="max-h-48 overflow-y-auto divide-y divide-slate-50 py-1">
                                        <button v-for="sat in filteredSatuanOptions"
                                                :key="sat"
                                                type="button"
                                                @click.stop="selectSatuan(item, sat)"
                                                class="w-full px-3 py-1.5 text-left transition-colors flex items-center justify-between cursor-pointer"
                                                :class="(item.satuan_type !== 'Lainnya' && (item.satuan_type === sat || item.satuan === sat)) ? 'bg-emerald-50 text-emerald-700 font-bold' : 'text-slate-700 hover:bg-slate-50'">
                                            <span>{{ sat }}</span>
                                            <Check v-if="item.satuan_type !== 'Lainnya' && (item.satuan_type === sat || item.satuan === sat)" class="w-3.5 h-3.5 text-emerald-600" />
                                        </button>
                                        <div v-if="filteredSatuanOptions.length === 0" class="px-3 py-2 text-slate-400 text-[11px] text-center">
                                            Satuan tidak ditemukan
                                        </div>
                                    </div>

                                    <!-- Opsi: Lainnya (Ketik Sendiri) -->
                                    <div class="border-t border-slate-100 bg-slate-50/50 p-1">
                                        <button type="button"
                                                @click.stop="selectSatuan(item, 'Lainnya')"
                                                class="w-full px-2.5 py-1.5 rounded-lg text-left transition-colors flex items-center justify-between cursor-pointer text-emerald-600 hover:bg-emerald-50 font-semibold"
                                                :class="item.satuan_type === 'Lainnya' ? 'bg-emerald-100/70 text-emerald-800 font-bold' : ''">
                                            <span>+ Lainnya (Ketik sendiri)</span>
                                            <Check v-if="item.satuan_type === 'Lainnya'" class="w-3.5 h-3.5 text-emerald-600" />
                                        </button>
                                    </div>
                                </div>

                                <!-- Input Mandiri jika memilih "Lainnya" -->
                                <div v-if="item.satuan_type === 'Lainnya'" class="mt-1.5">
                                    <input v-model="item.satuan_custom"
                                           @input="item.satuan = item.satuan_custom"
                                           type="text"
                                           placeholder="Ketik satuan..."
                                           class="w-full px-2.5 py-1.5 rounded-lg border border-emerald-400 bg-emerald-50/20 text-xs text-slate-800 placeholder:text-slate-400 focus:outline-none focus:border-emerald-600 focus:bg-white transition" />
                                </div>
                            </div>

                            <!-- Link Referensi -->
                            <div class="md:col-span-3">
                                <label class="block text-[11px] font-bold text-slate-700 mb-1">
                                    Link Referensi
                                </label>
                                <input v-model="item.link_referensi" type="text" placeholder="https://tokopedia.com/... atau katalog"
                                       class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-white text-xs text-slate-800 placeholder:text-slate-300 focus:outline-none focus:border-emerald-500 transition" />
                            </div>

                            <!-- Spesifikasi Detail -->
                            <div class="md:col-span-12">
                                <label class="block text-[11px] font-bold text-slate-700 mb-1">
                                    Spesifikasi Detail Teknis / Merk / Tipe
                                </label>
                                <input v-model="item.spesifikasi" type="text" placeholder="Contoh: Belden Asli Original, 1000Mbps, 24 AWG, warna abu-abu"
                                       class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-white text-xs text-slate-800 placeholder:text-slate-300 focus:outline-none focus:border-emerald-500 transition" />
                            </div>

                            <!-- Penjabaran / Analisis Penggunaan jika Disetujui dengan Catatan oleh Waka -->
                            <div v-if="item.keputusan === 'disetujui_dengan_catatan'" class="md:col-span-12 p-3.5 rounded-xl border border-slate-200 bg-white space-y-2.5 transition">
                                <div class="flex items-center justify-between flex-wrap gap-2">
                                    <label class="text-xs font-bold text-slate-800 flex items-center gap-1.5">
                                        <AlertCircle class="w-3.5 h-3.5 text-amber-500 shrink-0" />
                                        <span>Analisis Penggunaan ({{ (item.wajib_analisis || item.volume_usulan === null) ? 'Wajib - Sesuai Catatan Waka' : 'Opsional - Volume/Satuan Disesuaikan Waka' }})</span>
                                        <span v-if="item.wajib_analisis || item.volume_usulan === null" class="text-rose-500 font-extrabold">*</span>
                                    </label>
                                    <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-amber-600">
                                        <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                                        Disetujui dg Catatan
                                    </span>
                                </div>

                                <!-- Box Penyesuaian Volume/Satuan oleh Waka -->
                                <div v-if="item.volume_usulan !== null && (Number(item.volume_usulan) !== Number(item.volume) || item.satuan_usulan !== item.satuan)"
                                     class="p-2.5 rounded-lg bg-slate-50 border border-slate-200/80 text-xs text-slate-700 flex items-center gap-2">
                                    <span class="w-1.5 h-1.5 rounded-full bg-amber-500 shrink-0"></span>
                                    <span>
                                        Disetujui sebanyak <strong class="text-slate-900">{{ item.volume }} {{ item.satuan }}</strong> (diubah oleh Waka dari usulan awal <span class="line-through text-slate-400">{{ item.volume_usulan }} {{ item.satuan_usulan }}</span>).
                                    </span>
                                </div>

                                <!-- Box Catatan Waka -->
                                <div v-if="item.catatan" class="p-2.5 rounded-lg bg-slate-50 border border-slate-200 text-xs text-slate-700">
                                    <span class="font-semibold text-[10px] uppercase tracking-wider block text-slate-400 mb-0.5">Catatan Waka Sarpras:</span>
                                    <span class="text-slate-800 font-normal leading-relaxed">{{ item.catatan }}</span>
                                </div>
                                
                                <div class="flex items-center justify-between flex-wrap gap-2 pt-0.5">
                                    <div class="flex items-center gap-1.5 flex-wrap">
                                        <span class="text-[10px] text-slate-500 font-medium">Contoh format:</span>
                                        <button type="button" 
                                                @click="applyAnalysisTemplate(item, 'rombel')"
                                                class="text-[10px] font-medium px-2 py-0.5 rounded-md bg-white border border-slate-200 text-slate-600 hover:text-emerald-600 transition cursor-pointer">
                                            + Rombel / Siswa
                                        </button>
                                        <button type="button" 
                                                @click="applyAnalysisTemplate(item, 'kegiatan')"
                                                class="text-[10px] font-medium px-2 py-0.5 rounded-md bg-white border border-slate-200 text-slate-600 hover:text-emerald-600 transition cursor-pointer">
                                            + Kegiatan
                                        </button>
                                        <button type="button" 
                                                @click="applyAnalysisTemplate(item, 'distribusi')"
                                                class="text-[10px] font-medium px-2 py-0.5 rounded-md bg-white border border-slate-200 text-slate-600 hover:text-emerald-600 transition cursor-pointer">
                                            + Distribusi Ruangan
                                        </button>
                                    </div>
                                </div>

                                <textarea v-model="item.analisis_penggunaan" rows="2"
                                          placeholder="Rincian dasar perhitungan atau justifikasi penggunaan sesuai arahan catatan Waka Sarpras..."
                                          class="w-full px-3 py-2 rounded-xl border border-amber-300 dark:border-amber-700 bg-white dark:bg-[#111827] text-xs text-slate-800 dark:text-slate-200 placeholder:text-slate-400 focus:outline-none focus:border-amber-500 resize-none transition"></textarea>
                            </div>

                            <!-- Opsi Analisis Penggunaan Tambahan (Opsional untuk item reguler) -->
                            <div v-else class="md:col-span-12">
                                <div v-if="!item.show_analisis && !item.analisis_penggunaan" class="flex items-center justify-end">
                                    <button type="button" @click="item.show_analisis = true"
                                            class="text-[11px] font-semibold text-slate-500 hover:text-emerald-600 inline-flex items-center gap-1 transition cursor-pointer">
                                        <FileText class="w-3 h-3" />
                                        + Tambah Analisis / Justifikasi Penggunaan (Opsional)
                                    </button>
                                </div>
                                <div v-else class="p-3.5 rounded-xl border border-slate-200/80 bg-slate-50/60 dark:bg-[#162032]/40 space-y-2 transition">
                                    <div class="flex items-center justify-between flex-wrap gap-2">
                                        <label class="text-xs font-bold text-slate-700 dark:text-slate-300 flex items-center gap-1.5">
                                            <FileText class="w-3.5 h-3.5 text-slate-500 shrink-0" />
                                            <span>Analisis &amp; Justifikasi Penggunaan</span>
                                            <span class="text-slate-400 font-normal text-[11px]">(Opsional)</span>
                                        </label>
                                        <button type="button" @click="item.show_analisis = false; item.analisis_penggunaan = ''"
                                                class="text-[10px] text-slate-400 hover:text-rose-500 transition cursor-pointer">
                                            Batal / Tutup
                                        </button>
                                    </div>
                                    <div class="flex items-center gap-1.5 flex-wrap pt-0.5">
                                        <span class="text-[10px] text-slate-400 font-medium">Bantuan format:</span>
                                        <button type="button" @click="applyAnalysisTemplate(item, 'rombel')" class="text-[10px] font-medium px-2 py-0.5 rounded-md bg-white border border-slate-200 text-slate-600 hover:text-emerald-600 transition cursor-pointer">+ Rombel</button>
                                        <button type="button" @click="applyAnalysisTemplate(item, 'kegiatan')" class="text-[10px] font-medium px-2 py-0.5 rounded-md bg-white border border-slate-200 text-slate-600 hover:text-emerald-600 transition cursor-pointer">+ Kegiatan</button>
                                        <button type="button" @click="applyAnalysisTemplate(item, 'distribusi')" class="text-[10px] font-medium px-2 py-0.5 rounded-md bg-white border border-slate-200 text-slate-600 hover:text-emerald-600 transition cursor-pointer">+ Distribusi</button>
                                    </div>
                                    <textarea v-model="item.analisis_penggunaan" rows="2"
                                              placeholder="Rincian dasar perhitungan atau peruntukan penggunaan barang (opsional)..."
                                              class="w-full px-3 py-2 rounded-xl border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#111827] text-xs text-slate-800 dark:text-slate-200 placeholder:text-slate-400 focus:outline-none focus:border-emerald-500 resize-none transition"></textarea>
                                </div>
                            </div>
                        </div>

                    </div>

                    <!-- Bottom Add Row Button (Only 1 button used) -->
                    <div class="pt-2">
                        <button type="button" @click="addItemRow"
                                class="w-full py-3.5 rounded-2xl border-2 border-dashed border-slate-200 hover:border-slate-400 hover:bg-slate-50 text-slate-600 hover:text-slate-900 text-xs font-bold flex items-center justify-center gap-2 transition cursor-pointer">
                            <Plus class="w-4 h-4 text-slate-500" />
                            <span>Tambah Baris Item</span>
                        </button>
                    </div>
                </div>
            </div>

            <!-- Bottom Actions Bar (Clean, Non-Sticky) -->
            <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-4 sm:p-5 flex flex-col sm:flex-row items-center justify-between gap-4">
                <div class="flex items-center gap-2 text-xs text-slate-500 w-full sm:w-auto justify-between sm:justify-start">
                    <span class="font-bold text-slate-800">{{ form.items.length }} Item</span>
                    <span>dirincikan untuk kegiatan ini</span>
                </div>

                <div class="flex items-center gap-2.5 w-full sm:w-auto">
                    <Link :href="route('rka.pengajuan')"
                          class="flex-1 sm:flex-initial text-center px-5 py-2.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-bold transition shadow-2xs active:scale-95">
                        Batal
                    </Link>
                    <button type="submit" :disabled="isSubmitting"
                            class="flex-1 sm:flex-initial inline-flex items-center justify-center gap-2 px-6 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold transition shadow-xs cursor-pointer active:scale-95 disabled:opacity-50">
                        <Save v-if="!isSubmitting" class="w-4 h-4" />
                        <span v-else class="w-4 h-4 border-2 border-white border-t-transparent rounded-full animate-spin"></span>
                        <span>{{ isSubmitting ? 'Menyimpan...' : 'Simpan Program Kegiatan' }}</span>
                    </button>
                </div>
            </div>

        </form>

    </AuthenticatedLayout>
</template>
