<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { ref, computed } from 'vue';
import { useToast } from '@/Composables/useToast';
import FilterDropdown from '@/Components/FilterDropdown.vue';
import { 
    Search, Plus, Calendar, FileText, Download, 
    CheckCircle2, Clock, AlertCircle, AlertTriangle, X, ChevronRight, ArrowRight,
    Lock, Unlock, CalendarPlus, History, Pencil
} from 'lucide-vue-next';

const props = defineProps({
    periodes: {
        type: Array,
        default: () => [],
    },
    submissions: {
        type: Array,
        default: () => [],
    },
    stats: {
        type: Object,
        default: () => ({}),
    },
    today: {
        type: String,
        default: () => new Date().toISOString().split('T')[0],
    },
});

const { addToast } = useToast();

const search = ref('');
const filterState = ref({
    tahun: '',
    status: '',
});

function toDateOnly(dateStr) {
    if (!dateStr) return '';
    return String(dateStr).split('T')[0].split(' ')[0];
}

function addDays(dateStr, days) {
    const clean = toDateOnly(dateStr);
    const parts = clean.split('-').map(Number);
    if (parts.length !== 3 || parts.some(isNaN)) return clean;
    const dt = new Date(Date.UTC(parts[0], parts[1] - 1, parts[2] + days));
    return dt.toISOString().split('T')[0];
}

function diffDays(fromStr, toStr) {
    const a = toDateOnly(fromStr).split('-').map(Number);
    const b = toDateOnly(toStr).split('-').map(Number);
    if (a.length !== 3 || b.length !== 3 || a.some(isNaN) || b.some(isNaN)) return 0;
    const t1 = Date.UTC(a[0], a[1] - 1, a[2]);
    const t2 = Date.UTC(b[0], b[1] - 1, b[2]);
    return Math.round((t2 - t1) / (24 * 60 * 60 * 1000));
}

// Periode Modal (Buka Periode Baru)
const showPeriodeModal = ref(false);
const periodeForm = useForm({
    tahun_anggaran: new Date().getFullYear() + 1,
    nama_periode: `Pengajuan RKA TA ${new Date().getFullYear() + 1}`,
    tanggal_mulai: props.today,
    tanggal_selesai: addDays(props.today, 30),
    keterangan: '',
});

function submitPeriode() {
    periodeForm.post(route('waka.rka.periode.store'), {
        preserveScroll: true,
        onSuccess: () => {
            showPeriodeModal.value = false;
            addToast('Periode RKA baru berhasil dibuka dan notifikasi terkirim!', 'success');
            periodeForm.reset();
            periodeForm.tanggal_mulai = props.today;
            periodeForm.tanggal_selesai = addDays(props.today, 30);
        },
        onError: (err) => {
            addToast(Object.values(err)[0] || 'Gagal membuka periode RKA.', 'error');
        }
    });
}

// Periode Toggle (Buka / Tutup / Perpanjang) Modal
const showToggleModal = ref(false);
const toggleTargetPeriode = ref(null);
const isToggling = ref(false);
const toggleExtendDate = ref('');
const toggleExtendAlasan = ref('');
const toggleAlsoExtend = ref(false);

const toggleMinDate = computed(() => {
    if (!toggleTargetPeriode.value) return props.today;
    if (toggleTargetPeriode.value.is_expired) return props.today;
    const nextAfterEnd = addDays(toggleTargetPeriode.value.tanggal_selesai, 1);
    return props.today > nextAfterEnd ? props.today : nextAfterEnd;
});

function openToggleModal(p) {
    toggleTargetPeriode.value = p;
    toggleExtendAlasan.value = '';
    toggleAlsoExtend.value = false;

    if (p.status === 'tutup' && p.is_expired) {
        toggleExtendDate.value = addDays(props.today, 7);
    } else if (p.status === 'tutup') {
        const currentEnd = toDateOnly(p.tanggal_selesai);
        const base = props.today > currentEnd ? props.today : currentEnd;
        toggleExtendDate.value = addDays(base, 7);
    } else {
        toggleExtendDate.value = '';
    }
    showToggleModal.value = true;
}

function confirmTogglePeriode() {
    if (!toggleTargetPeriode.value) return;

    const isOpening = toggleTargetPeriode.value.status === 'tutup';
    const isReopeningExpired = isOpening && toggleTargetPeriode.value.is_expired;
    const shouldSendExtend = isReopeningExpired || (isOpening && toggleAlsoExtend.value);

    if (shouldSendExtend) {
        if (!toggleExtendDate.value) {
            addToast('Tentukan batas tanggal selesai baru terlebih dahulu.', 'warning');
            return;
        }
        if (toggleExtendDate.value < toggleMinDate.value) {
            addToast(`Tanggal selesai baru minimal ${formatDate(toggleMinDate.value)}.`, 'warning');
            return;
        }
    }

    isToggling.value = true;
    const actionText = toggleTargetPeriode.value.status === 'buka' ? 'ditutup' : 'dibuka';
    const payload = shouldSendExtend
        ? {
            tanggal_selesai: toggleExtendDate.value,
            alasan_perpanjangan: toggleExtendAlasan.value || null,
        }
        : {};

    router.patch(route('waka.rka.periode.toggle', toggleTargetPeriode.value.id), payload, {
        preserveScroll: true,
        onSuccess: () => {
            showToggleModal.value = false;
            toggleTargetPeriode.value = null;
            addToast(
                shouldSendExtend
                    ? 'Periode RKA berhasil dibuka dan waktu pengajuan diperpanjang.'
                    : `Periode RKA berhasil ${actionText}.`,
                'success'
            );
        },
        onError: (err) => {
            addToast(Object.values(err)[0] || 'Gagal mengubah status periode.', 'error');
        },
        onFinish: () => {
            isToggling.value = false;
        }
    });
}

// Perpanjang Waktu Periode Modal
const showExtendModal = ref(false);
const extendTargetPeriode = ref(null);
const extendForm = useForm({
    tanggal_selesai: '',
    alasan_perpanjangan: '',
    buka_kembali: true,
});

const minExtendDate = computed(() => {
    if (!extendTargetPeriode.value) return props.today;
    const nextAfterEnd = addDays(extendTargetPeriode.value.tanggal_selesai, 1);
    return props.today > nextAfterEnd ? props.today : nextAfterEnd;
});

const extendAddedDaysFromPrev = computed(() => {
    if (!extendTargetPeriode.value || !extendForm.tanggal_selesai) return 0;
    return diffDays(extendTargetPeriode.value.tanggal_selesai, extendForm.tanggal_selesai);
});

function openExtendModal(p) {
    extendTargetPeriode.value = p;
    const currentEnd = toDateOnly(p.tanggal_selesai);
    const base = props.today > currentEnd ? props.today : currentEnd;
    extendForm.tanggal_selesai = addDays(base, 7);
    extendForm.alasan_perpanjangan = '';
    extendForm.buka_kembali = true;
    extendForm.clearErrors();
    showExtendModal.value = true;
}

function submitExtendPeriode() {
    if (!extendTargetPeriode.value) return;
    if (!extendForm.tanggal_selesai) {
        addToast('Tanggal selesai baru wajib diisi.', 'warning');
        return;
    }
    if (extendForm.tanggal_selesai < minExtendDate.value) {
        addToast(`Tanggal selesai perpanjangan minimal ${formatDate(minExtendDate.value)}.`, 'warning');
        return;
    }

    extendForm.patch(route('waka.rka.periode.extend', extendTargetPeriode.value.id), {
        preserveScroll: true,
        onSuccess: () => {
            showExtendModal.value = false;
            extendTargetPeriode.value = null;
            addToast('Waktu pengajuan RKA berhasil diperpanjang!', 'success');
        },
        onError: (err) => {
            addToast(Object.values(err)[0] || 'Gagal memperpanjang waktu pengajuan RKA.', 'error');
        }
    });
}

// Periode Selesai Confirmation Modal
const showFinishModal = ref(false);
const selectedPeriode = ref(null);
const isFinishing = ref(false);

function openFinishModal(p) {
    selectedPeriode.value = p;
    showFinishModal.value = true;
}

function confirmFinishPeriode() {
    if (!selectedPeriode.value) return;
    isFinishing.value = true;
    router.patch(route('waka.rka.periode.finish', selectedPeriode.value.id), {}, {
        preserveScroll: true,
        onSuccess: () => {
            showFinishModal.value = false;
            selectedPeriode.value = null;
            addToast('Periode RKA berhasil diselesaikan dan resmi diarsipkan ke modul Histori RKA.', 'success');
        },
        onError: (err) => {
            addToast(Object.values(err)[0] || 'Gagal menyelesaikan periode RKA.', 'error');
        },
        onFinish: () => {
            isFinishing.value = false;
        }
    });
}

const statusBadgeConfig = {
    'draft':     { label: 'Draf', bg: 'bg-slate-100', text: 'text-slate-600', dot: 'bg-slate-400' },
    'diajukan':  { label: 'Perlu Diperiksa', bg: 'bg-blue-50', text: 'text-blue-700', dot: 'bg-blue-500' },
    'diperiksa': { label: 'Sedang Diperiksa', bg: 'bg-amber-50', text: 'text-amber-700', dot: 'bg-amber-500' },
    'selesai':   { label: 'Selesai Diputuskan', bg: 'bg-emerald-50', text: 'text-emerald-700', dot: 'bg-emerald-500' },
};

const statusMap = {
    'Perlu Diperiksa': 'diajukan',
    'Sedang Diperiksa': 'diperiksa',
    'Selesai Diputuskan': 'selesai',
    'Draf': 'draft',
};

const tahunOptions = computed(() => {
    const fromSubmissions = props.submissions.map(s => s.tahun_anggaran);
    const fromPeriodes = props.periodes.map(p => p.tahun_anggaran);
    const years = [...new Set([...fromSubmissions, ...fromPeriodes])].filter(Boolean);
    if (years.length === 0) {
        years.push(new Date().getFullYear() + 1);
    }
    return years.sort((a, b) => b - a);
});

const filterOptions = computed(() => [
    { 
        key: 'tahun', 
        label: 'Tahun Anggaran', 
        items: tahunOptions.value.map(yr => `TA ${yr}`) 
    },
    { 
        key: 'status', 
        label: 'Status Usulan', 
        items: ['Perlu Diperiksa', 'Sedang Diperiksa', 'Selesai Diputuskan', 'Draf'] 
    },
]);

const filteredSubmissions = computed(() => {
    return props.submissions.filter(s => {
        const q = search.value.toLowerCase().trim();
        const matchSearch = !q || 
            (s.pengaju_nama || '').toLowerCase().includes(q) || 
            (s.pengaju_unit || '').toLowerCase().includes(q) ||
            (s.pengaju_role || '').toLowerCase().includes(q);
        
        let matchTahun = true;
        if (filterState.value.tahun) {
            const rawYear = filterState.value.tahun.replace('TA ', '').trim();
            matchTahun = String(s.tahun_anggaran) === rawYear;
        }
        
        let matchStatus = true;
        if (filterState.value.status) {
            const mappedVal = statusMap[filterState.value.status] || filterState.value.status;
            matchStatus = s.status === mappedVal;
        }

        return matchSearch && matchTahun && matchStatus;
    });
});

function formatRupiah(val) {
    if (!val) return 'Rp 0';
    return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(val);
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
</script>

<template>
    <Head title="RKA" />
    <AuthenticatedLayout page-title="RKA">

        <!-- Page Header -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
            <div>
                <h2 class="text-xl font-extrabold text-slate-900 tracking-tight">
                    RKA (Rencana Kegiatan dan Anggaran)
                </h2>
                <p class="text-xs text-slate-500 mt-1">
                    Kelola periode usulan anggaran dan tinjau usulan RKA dari Program Keahlian &amp; Koordinator Mapel
                </p>
            </div>
            <div>
                <button @click="showPeriodeModal = true"
                        class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-emerald-500 hover:bg-emerald-600 text-white text-xs font-bold transition shadow-xs cursor-pointer">
                    <Plus class="w-4 h-4" stroke-width="2.5" />
                    Buka Periode Baru
                </button>
            </div>
        </div>

        <!-- Clean Stats Strip (MALEO Standard) -->
        <div class="grid grid-cols-2 md:grid-cols-4 gap-3.5 mb-6">
            <div style="background:#fff;border-radius:12px;padding:14px 16px;border:1px solid #f1f5f9;box-shadow:0 1px 4px rgba(0,0,0,0.04);">
                <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:8px;">
                    <p style="font-size:11px;color:#94a3b8;font-weight:600;text-transform:uppercase;letter-spacing:0.5px;margin:0;">Total Usulan RKA</p>
                    <FileText class="w-4 h-4 text-slate-500" />
                </div>
                <p style="font-size:20px;font-weight:800;color:#0f172a;margin-bottom:2px;">{{ stats.total_submission || 0 }}</p>
                <p style="font-size:11px;color:#94a3b8;margin:0;">dokumen usulan diajukan</p>
            </div>

            <div style="background:#fff;border-radius:12px;padding:14px 16px;border:1px solid #f1f5f9;box-shadow:0 1px 4px rgba(0,0,0,0.04);">
                <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:8px;">
                    <p style="font-size:11px;color:#94a3b8;font-weight:600;text-transform:uppercase;letter-spacing:0.5px;margin:0;">Perlu Diperiksa</p>
                    <AlertCircle class="w-4 h-4 text-blue-500" />
                </div>
                <p style="font-size:20px;font-weight:800;color:#1d4ed8;margin-bottom:2px;">{{ stats.belum_diperiksa || 0 }}</p>
                <p style="font-size:11px;color:#94a3b8;margin:0;">menunggu telaah waka</p>
            </div>

            <div style="background:#fff;border-radius:12px;padding:14px 16px;border:1px solid #f1f5f9;box-shadow:0 1px 4px rgba(0,0,0,0.04);">
                <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:8px;">
                    <p style="font-size:11px;color:#94a3b8;font-weight:600;text-transform:uppercase;letter-spacing:0.5px;margin:0;">Sedang Diperiksa</p>
                    <Clock class="w-4 h-4 text-amber-500" />
                </div>
                <p style="font-size:20px;font-weight:800;color:#d97706;margin-bottom:2px;">{{ stats.sedang_diperiksa || 0 }}</p>
                <p style="font-size:11px;color:#94a3b8;margin:0;">tahap verifikasi & catatan</p>
            </div>

            <div style="background:#fff;border-radius:12px;padding:14px 16px;border:1px solid #f1f5f9;box-shadow:0 1px 4px rgba(0,0,0,0.04);">
                <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:8px;">
                    <p style="font-size:11px;color:#94a3b8;font-weight:600;text-transform:uppercase;letter-spacing:0.5px;margin:0;">Selesai Diputuskan</p>
                    <CheckCircle2 class="w-4 h-4 text-emerald-500" />
                </div>
                <p style="font-size:20px;font-weight:800;color:#16a34a;margin-bottom:2px;">{{ stats.selesai || 0 }}</p>
                <p style="font-size:11px;color:#94a3b8;margin:0;">telah ditetapkan hasil</p>
            </div>
        </div>

        <!-- Section 1: Daftar Periode Pengajuan RKA -->
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-visible mb-6">
            <div class="px-5 py-3.5 border-b border-slate-100 flex items-center justify-between">
                <div>
                    <h3 class="text-sm font-bold text-slate-900">Periode Pengajuan RKA</h3>
                    <p class="text-xs text-slate-400 mt-0.5">Pengaturan status buka/tutup periode usulan tahun anggaran</p>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="bg-slate-50/60 border-b border-slate-100 text-[11px] font-semibold text-slate-500 uppercase tracking-wider">
                            <th class="py-3 px-5">Tahun Anggaran</th>
                            <th class="py-3 px-5">Nama Periode</th>
                            <th class="py-3 px-5">Rentang Waktu</th>
                            <th class="py-3 px-5 text-center">Status</th>
                            <th class="py-3 px-5 text-center">Total Usulan</th>
                            <th class="py-3 px-5 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-if="periodes.length === 0">
                            <td colspan="6" class="py-10 text-center text-slate-400 text-xs">
                                <div class="max-w-sm mx-auto space-y-1">
                                    <p class="font-medium text-slate-700">Tidak ada periode RKA aktif saat ini.</p>
                                    <p class="text-[11px] text-slate-400">Seluruh periode yang telah selesai otomatis diarsipkan ke modul <Link href="/waka/rka/histori" class="text-emerald-600 font-bold hover:underline">Histori RKA</Link>.</p>
                                </div>
                            </td>
                        </tr>
                        <tr v-for="p in periodes" :key="p.id" class="hover:bg-slate-50/60 transition-colors">
                            <td class="py-3.5 px-5 font-bold text-slate-900 whitespace-nowrap">
                                TA {{ p.tahun_anggaran }}
                            </td>
                            <td class="py-3.5 px-5 font-medium text-slate-800">
                                {{ p.nama_periode }}
                            </td>
                            <td class="py-3.5 px-5 text-slate-500 whitespace-nowrap">
                                <div class="inline-flex items-center gap-1.5">
                                    <span>{{ formatDate(p.tanggal_mulai) }} – {{ formatDate(p.tanggal_selesai) }}</span>
                                    <button v-if="p.status === 'buka'"
                                            type="button"
                                            @click="openExtendModal(p)"
                                            class="p-1 rounded-md text-slate-400 hover:text-emerald-600 hover:bg-emerald-50 transition cursor-pointer"
                                            title="Perpanjang batas waktu pengajuan RKA">
                                        <Pencil class="w-3 h-3" />
                                    </button>
                                </div>
                                <span v-if="p.jumlah_perpanjangan > 0" class="block text-[11px] text-slate-400 mt-0.5">
                                    Diperpanjang {{ p.jumlah_perpanjangan }}x<template v-if="p.tanggal_selesai_awal"> (awal: {{ formatDate(p.tanggal_selesai_awal) }})</template>
                                </span>
                            </td>
                            <td class="py-3.5 px-5 text-center whitespace-nowrap">
                                <span v-if="p.effective_status === 'aktif'" class="text-xs font-semibold text-emerald-600 dark:text-emerald-400">
                                    Buka
                                </span>
                                <span v-else-if="p.effective_status === 'terjadwal'" class="text-xs font-semibold text-slate-600 dark:text-slate-300">
                                    Terjadwal
                                </span>
                                <template v-else-if="p.effective_status === 'waktu_berakhir'">
                                    <span class="text-xs font-semibold text-rose-600 dark:text-rose-400">
                                        Tutup
                                    </span>
                                    <span class="block text-[11px] text-slate-400 mt-0.5">Waktu berakhir</span>
                                </template>
                                <span v-else-if="p.effective_status === 'tutup'" class="text-xs font-semibold text-slate-500 dark:text-slate-400">
                                    Tutup
                                </span>
                                <span v-else-if="p.status === 'selesai'" class="text-xs font-semibold text-indigo-600 dark:text-indigo-400">
                                    Selesai (Arsip)
                                </span>
                            </td>
                            <td class="py-3.5 px-5 text-center font-bold text-slate-800">
                                {{ p.submissions_count || 0 }}
                            </td>
                            <td class="py-3.5 px-5 text-center whitespace-nowrap">
                                <div class="flex items-center justify-center gap-1.5">
                                    <!-- Jika Periode Buka -->
                                    <button v-if="p.status === 'buka'"
                                            @click="openToggleModal(p)"
                                            class="text-xs font-semibold px-2.5 py-1 rounded-lg border border-slate-200 bg-white text-slate-600 hover:bg-rose-50 hover:text-rose-600 hover:border-rose-200 transition cursor-pointer"
                                            title="Tutup sementara pengajuan usulan RKA">
                                        Tutup Periode
                                    </button>

                                    <!-- Jika Periode Tutup (Sementara atau Waktu Berakhir) -->
                                    <template v-else-if="p.status === 'tutup'">
                                        <button @click="openToggleModal(p)"
                                                class="text-xs font-semibold px-2.5 py-1 rounded-lg border border-emerald-200 bg-emerald-50 text-emerald-700 hover:bg-emerald-100 transition cursor-pointer"
                                                :title="p.is_expired ? 'Buka kembali & perpanjang batas waktu pengajuan RKA' : 'Buka kembali periode usulan'">
                                            Buka Periode
                                        </button>
                                        <button @click="openFinishModal(p)"
                                                class="text-xs font-semibold px-2.5 py-1 rounded-lg border border-slate-200 bg-white text-slate-700 hover:bg-emerald-50 hover:text-emerald-700 hover:border-emerald-200 transition cursor-pointer inline-flex items-center gap-1"
                                                title="Selesaikan dan arsipkan periode ini ke Histori RKA">
                                            <CheckCircle2 class="w-3.5 h-3.5 text-emerald-600" />
                                            Selesai
                                        </button>
                                    </template>

                                    <!-- Jika Periode Selesai (Arsip Permanen, tidak dapat dibuka lagi) -->
                                    <template v-else-if="p.status === 'selesai'">
                                        <Link :href="`/waka/rka/histori?tahun=${p.tahun_anggaran}`" 
                                              class="text-xs font-semibold px-2.5 py-1 rounded-lg border border-slate-200 bg-slate-50 text-slate-600 hover:bg-slate-100 hover:text-slate-900 transition inline-flex items-center gap-1"
                                              title="Lihat arsip usulan di Histori RKA">
                                            <Clock class="w-3.5 h-3.5 text-slate-500" />
                                            Histori RKA
                                        </Link>
                                    </template>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Section 2: Daftar Usulan RKA Masuk -->
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-visible">
            <!-- Table Header & Clean Filters -->
            <div class="px-5 py-3.5 border-b border-slate-100 flex flex-col md:flex-row md:items-center justify-between gap-3">
                <div>
                    <h3 class="text-sm font-bold text-slate-900">Daftar Usulan RKA Masuk (Periode Aktif)</h3>
                    <p class="text-xs text-slate-400 mt-0.5">Daftar berkas pengajuan RKA periode berjalan yang masuk untuk diperiksa</p>
                </div>

                <!-- Clean Search & Filter by (MALEO Standard) -->
                <div class="flex items-center gap-3 flex-wrap sm:mr-4">
                    <!-- Expanded search input -->
                    <div class="relative w-full sm:w-80 md:w-96">
                        <Search class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" />
                        <input v-model="search" type="text" placeholder="Cari unit atau nama pengusul..."
                               class="w-full pl-10 pr-9 py-2 text-xs rounded-xl border border-slate-200 bg-white text-slate-800 placeholder-slate-400 focus:bg-white focus:outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500 transition shadow-2xs" />
                        <button v-if="search" @click="search = ''" class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600">
                            <X class="w-3.5 h-3.5" />
                        </button>
                    </div>

                    <!-- Reusable FilterDropdown (Filter by) with align="right" so popover opens comfortably inwards -->
                    <FilterDropdown v-model="filterState" :options="filterOptions" align="right" />

                    <span v-if="filteredSubmissions.length > 0" class="text-xs text-slate-400 whitespace-nowrap hidden lg:inline">
                        {{ filteredSubmissions.length }} usulan
                    </span>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="bg-slate-50/60 border-b border-slate-100 text-[11px] font-semibold text-slate-500 uppercase tracking-wider">
                            <th class="py-3 px-5">Tahun</th>
                            <th class="py-3 px-5">Pengusul / Unit</th>
                            <th class="py-3 px-5 text-center">Program &amp; Item</th>
                            <th class="py-3 px-5">Tgl Pengajuan</th>
                            <th class="py-3 px-5 text-center">Status</th>
                            <th class="py-3 px-5 text-right">Estimasi Disetujui</th>
                            <th class="py-3 px-5 text-center w-36">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-if="filteredSubmissions.length === 0">
                            <td colspan="7" class="py-12 text-center text-slate-400 text-xs">
                                <div class="max-w-sm mx-auto">
                                    <p class="font-medium text-slate-700">Tidak ada data usulan RKA pada periode aktif.</p>
                                    <p class="text-[11px] text-slate-400 mt-1">Usulan RKA dari periode yang telah diselesaikan otomatis terarsip di modul <Link href="/waka/rka/histori" class="text-emerald-600 font-bold hover:underline">Histori RKA</Link>.</p>
                                </div>
                            </td>
                        </tr>
                        <tr v-for="s in filteredSubmissions" :key="s.id" class="hover:bg-slate-50/60 transition-colors">
                            <td class="py-3.5 px-5 font-bold text-slate-900 whitespace-nowrap">
                                TA {{ s.tahun_anggaran }}
                            </td>
                            <td class="py-3.5 px-5">
                                <p class="font-bold text-slate-900">{{ s.pengaju_unit }}</p>
                                <p class="text-[11px] text-slate-400 mt-0.5">{{ s.pengaju_nama }} ({{ s.pengaju_role }})</p>
                            </td>
                            <td class="py-3.5 px-5 text-center whitespace-nowrap">
                                <span class="font-semibold text-slate-800">{{ s.total_program }} Program</span>
                                <span class="text-slate-400 text-[11px] block">{{ s.total_item }} Item</span>
                            </td>
                            <td class="py-3.5 px-5 text-slate-500 whitespace-nowrap">
                                {{ formatDate(s.tanggal_pengajuan) }}
                            </td>
                            <td class="py-3.5 px-5 text-center whitespace-nowrap">
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-medium"
                                      :class="[statusBadgeConfig[s.status]?.bg, statusBadgeConfig[s.status]?.text]">
                                    <span class="w-1.5 h-1.5 rounded-full" :class="statusBadgeConfig[s.status]?.dot"></span>
                                    {{ statusBadgeConfig[s.status]?.label }}
                                </span>
                                <span v-if="s.unreviewed_count > 0 && s.has_susulan" class="block text-[10px] font-medium text-blue-600 mt-1">
                                    {{ s.unreviewed_count }} item susulan baru
                                </span>
                            </td>
                            <td class="py-3.5 px-5 text-right whitespace-nowrap">
                                <p class="font-bold text-emerald-600">{{ formatRupiah(s.total_anggaran) }}</p>
                                <p class="text-[11px] text-slate-400">{{ s.total_disetujui }} item disetujui</p>
                            </td>
                            <td class="py-3.5 px-5 text-center whitespace-nowrap">
                                <div class="flex items-center justify-center gap-1.5">
                                    <Link :href="`/waka/rka/${s.id}/review`"
                                          class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-emerald-500 hover:bg-emerald-600 text-white text-xs font-semibold transition shadow-xs">
                                        Review
                                        <ArrowRight class="w-3.5 h-3.5" />
                                    </Link>
                                    <a v-if="s.status === 'selesai'" 
                                       :href="`/waka/rka/${s.id}/export-pdf`" 
                                       target="_blank" 
                                       title="Download PDF Keputusan Waka"
                                       class="w-7 h-7 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-500 hover:text-slate-800 flex items-center justify-center transition shadow-2xs">
                                        <Download class="w-3.5 h-3.5" />
                                    </a>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Modal Buka Periode Baru (Clean Minimalist) -->
        <div v-if="showPeriodeModal" 
             class="fixed inset-0 bg-slate-900/40 backdrop-blur-xs z-50 flex items-center justify-center p-4">
            <div class="bg-white rounded-2xl w-full max-w-lg shadow-xl border border-slate-200/80 overflow-visible">
                <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
                    <div>
                        <h3 class="text-sm font-bold text-slate-900">Buka Periode Pengajuan RKA</h3>
                        <p class="text-xs text-slate-400 mt-0.5">Tentukan tahun anggaran dan jadwal batas akhir pengajuan</p>
                    </div>
                    <button @click="showPeriodeModal = false" 
                            class="text-slate-400 hover:text-slate-600 p-1 rounded-lg hover:bg-slate-100 transition cursor-pointer">
                        <X class="w-4 h-4" />
                    </button>
                </div>

                <form @submit.prevent="submitPeriode" class="p-6 space-y-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">
                            Tahun Anggaran <span class="text-rose-500">*</span>
                        </label>
                        <input v-model.number="periodeForm.tahun_anggaran" type="number" min="2020" max="2050" required
                               class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs text-slate-800 focus:outline-none focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 transition" />
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">
                            Nama Periode <span class="text-rose-500">*</span>
                        </label>
                        <input v-model="periodeForm.nama_periode" type="text" required
                               class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs text-slate-800 focus:outline-none focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 transition" />
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1.5">
                                Tanggal Mulai <span class="text-rose-500">*</span>
                            </label>
                            <input v-model="periodeForm.tanggal_mulai" type="date" required
                                   class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs text-slate-800 focus:outline-none focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 transition" />
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1.5">
                                Tanggal Selesai <span class="text-rose-500">*</span>
                            </label>
                            <input v-model="periodeForm.tanggal_selesai" type="date" required
                                   class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs text-slate-800 focus:outline-none focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 transition" />
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">
                            Keterangan / Pengumuman
                        </label>
                        <textarea v-model="periodeForm.keterangan" rows="3" placeholder="Informasi atau panduan pengusulan..."
                                  class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs text-slate-800 focus:outline-none focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 transition resize-none"></textarea>
                    </div>

                    <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2">
                        <button type="button" @click="showPeriodeModal = false"
                                class="px-3.5 py-2 rounded-xl border border-slate-200 text-slate-600 hover:bg-slate-50 text-xs font-semibold transition cursor-pointer">
                            Batal
                        </button>
                        <button type="submit" :disabled="periodeForm.processing"
                                class="px-4 py-2 rounded-xl bg-emerald-500 hover:bg-emerald-600 text-white text-xs font-bold transition shadow-xs cursor-pointer disabled:opacity-50">
                            {{ periodeForm.processing ? 'Menyimpan...' : 'Buka Periode' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal Konfirmasi Buka / Tutup Periode RKA -->
        <div v-if="showToggleModal" 
             class="fixed inset-0 bg-slate-900/40 backdrop-blur-xs z-50 flex items-center justify-center p-4">
            <div class="bg-white rounded-2xl w-full max-w-md shadow-2xl border border-slate-200/80 overflow-hidden max-h-[90vh] flex flex-col">
                <!-- Header with Alert / Lock Icon -->
                <div class="p-5 pb-0 flex items-start gap-3.5 shrink-0">
                    <div class="w-10 h-10 rounded-xl flex items-center justify-center shrink-0"
                         :class="toggleTargetPeriode?.status === 'buka' 
                             ? 'bg-amber-50 border border-amber-200 text-amber-600' 
                             : 'bg-emerald-50 border border-emerald-200 text-emerald-600'">
                        <component :is="toggleTargetPeriode?.status === 'buka' ? Lock : Unlock" class="w-5 h-5" />
                    </div>
                    <div class="flex-1">
                        <h3 class="text-sm font-bold text-slate-900">
                            {{ toggleTargetPeriode?.status === 'buka' ? 'Konfirmasi Tutup Periode RKA' : 'Konfirmasi Buka Periode RKA' }}
                        </h3>
                        <p class="text-xs text-slate-500 mt-0.5">
                            {{ toggleTargetPeriode?.status === 'buka'
                                ? 'Tutup sementara pengajuan usulan RKA'
                                : (toggleTargetPeriode?.is_expired ? 'Buka kembali & perpanjang batas waktu pengajuan RKA' : 'Buka kembali pengajuan usulan RKA') }}
                        </p>
                    </div>
                    <button @click="showToggleModal = false" 
                            class="text-slate-400 hover:text-slate-600 p-1 rounded-lg hover:bg-slate-100 transition cursor-pointer">
                        <X class="w-4 h-4" />
                    </button>
                </div>

                <!-- Body Content -->
                <div class="p-5 space-y-3.5 overflow-y-auto">
                    <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200/60 text-xs space-y-1.5">
                        <div class="flex justify-between">
                            <span class="text-slate-500">Tahun Anggaran:</span>
                            <span class="font-bold text-slate-900">TA {{ toggleTargetPeriode?.tahun_anggaran }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-slate-500">Nama Periode:</span>
                            <span class="font-semibold text-slate-800 text-right max-w-[200px] truncate">{{ toggleTargetPeriode?.nama_periode }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-slate-500">Rentang Waktu:</span>
                            <span class="font-semibold text-slate-800">{{ formatDate(toggleTargetPeriode?.tanggal_mulai) }} – {{ formatDate(toggleTargetPeriode?.tanggal_selesai) }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-slate-500">Total Berkas Usulan:</span>
                            <span class="font-bold text-slate-900">{{ toggleTargetPeriode?.submissions_count || 0 }} usulan</span>
                        </div>
                    </div>

                    <!-- Mode Tutup Periode -->
                    <div v-if="toggleTargetPeriode?.status === 'buka'" class="p-3.5 rounded-xl text-xs space-y-1 bg-amber-50/80 border border-amber-200/80 text-amber-900">
                        <div class="flex items-center gap-1.5 font-bold text-amber-800">
                            <AlertCircle class="w-4 h-4 shrink-0" />
                            <span>Informasi Penutupan</span>
                        </div>
                        <p class="text-[11px] leading-relaxed text-amber-800/90">
                            Saat periode ditutup, pengaju RKA tidak dapat mengirim atau mengubah usulan baru. Anda tetap dapat meninjau usulan masuk di modul ini atau membukanya kembali nanti jika diperlukan.
                        </p>
                    </div>

                    <!-- Mode Buka Periode -->
                    <template v-else>
                        <!-- Callout informasi -->
                        <div v-if="toggleTargetPeriode?.is_expired"
                             class="p-3.5 rounded-xl bg-slate-50 border border-slate-200/80 text-xs space-y-1">
                            <div class="flex items-center gap-1.5 font-bold text-slate-800">
                                <AlertCircle class="w-4 h-4 text-amber-500 shrink-0" />
                                <span>Rentang Waktu Telah Berakhir</span>
                            </div>
                            <p class="text-[11px] leading-relaxed text-slate-600">
                                Batas waktu sebelumnya berakhir pada <strong>{{ formatDate(toggleTargetPeriode?.tanggal_selesai) }}</strong>.
                                Tentukan tanggal selesai baru agar pengajuan dapat diakses kembali oleh pengusul.
                            </p>
                        </div>

                        <div v-else class="p-3.5 rounded-xl text-xs space-y-1 bg-emerald-50/80 border border-emerald-200/80 text-emerald-900">
                            <div class="flex items-center gap-1.5 font-bold text-emerald-800">
                                <AlertCircle class="w-4 h-4 shrink-0" />
                                <span>Informasi Pembukaan</span>
                            </div>
                            <p class="text-[11px] leading-relaxed text-emerald-800/90">
                                Periode usulan RKA akan kembali dibuka. Kepala Program dan Koordinator Mapel dapat kembali melengkapi atau mengajukan berkas usulan kegiatan.
                            </p>
                        </div>

                        <!-- Opsi tambahan perpanjangan jika belum expired -->
                        <label v-if="!toggleTargetPeriode?.is_expired"
                               class="flex items-center gap-2.5 p-3 rounded-xl border border-slate-200/80 bg-white cursor-pointer hover:bg-slate-50/60 transition">
                            <input v-model="toggleAlsoExtend" type="checkbox"
                                   class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500" />
                            <span class="text-xs font-semibold text-slate-700">Perpanjang batas waktu pengajuan sekaligus</span>
                        </label>

                        <!-- Form Perpanjangan (otomatis tampil jika expired, atau jika dicentang) -->
                        <div v-if="toggleTargetPeriode?.is_expired || toggleAlsoExtend" class="space-y-3 pt-1">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1.5">
                                    Tanggal Selesai Baru <span class="text-rose-500">*</span>
                                </label>
                                <input v-model="toggleExtendDate" type="date" :min="toggleMinDate" required
                                       class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-white text-xs text-slate-800 focus:outline-none focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 transition" />
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1.5">
                                    Catatan Perpanjangan (Opsional)
                                </label>
                                <textarea v-model="toggleExtendAlasan" rows="2"
                                          placeholder="Contoh: Tambahan waktu penyelesaian draf RKA..."
                                          class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-white text-xs text-slate-800 focus:outline-none focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 resize-none transition"></textarea>
                            </div>

                            <!-- Riwayat perpanjangan ringkas jika ada -->
                            <div v-if="(toggleTargetPeriode?.riwayat_perpanjangan?.length || 0) > 0"
                                 class="pt-2 border-t border-slate-100">
                                <p class="text-[11px] font-semibold text-slate-500 mb-1.5 flex items-center gap-1">
                                    <History class="w-3.5 h-3.5 text-slate-400" />
                                    <span>Riwayat Perpanjangan ({{ toggleTargetPeriode.riwayat_perpanjangan.length }}x)</span>
                                </p>
                                <div class="space-y-1.5 max-h-28 overflow-y-auto">
                                    <div v-for="(item, idx) in [...toggleTargetPeriode.riwayat_perpanjangan].reverse()" :key="idx"
                                         class="p-2 rounded-lg bg-slate-50 border border-slate-200/60 text-[11px] flex items-center justify-between gap-2">
                                        <span class="text-slate-700 font-medium">
                                            {{ formatDate(item.tanggal_selesai_lama) }} &rarr; {{ formatDate(item.tanggal_selesai_baru) }}
                                        </span>
                                        <span class="text-emerald-600 font-semibold">+{{ item.tambahan_hari }} hr</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </template>
                </div>

                <!-- Footer Buttons -->
                <div class="px-5 py-3.5 bg-slate-50/80 border-t border-slate-100 flex items-center justify-end gap-2 shrink-0">
                    <button type="button" @click="showToggleModal = false" :disabled="isToggling"
                            class="px-3.5 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold transition cursor-pointer disabled:opacity-50">
                        Batal
                    </button>
                    <button type="button" @click="confirmTogglePeriode" :disabled="isToggling"
                            class="px-4 py-2 rounded-xl text-white text-xs font-bold transition shadow-xs cursor-pointer inline-flex items-center gap-1.5 disabled:opacity-50"
                            :class="toggleTargetPeriode?.status === 'buka' 
                                ? 'bg-amber-600 hover:bg-amber-700' 
                                : 'bg-emerald-600 hover:bg-emerald-700'">
                        <span v-if="isToggling">Memproses...</span>
                        <template v-else>
                            <component :is="toggleTargetPeriode?.status === 'buka' ? Lock : Unlock" class="w-4 h-4" />
                            <span>
                                {{ toggleTargetPeriode?.status === 'buka'
                                    ? 'Ya, Tutup Periode'
                                    : (toggleTargetPeriode?.is_expired || toggleAlsoExtend ? 'Buka & Perpanjang' : 'Ya, Buka Periode') }}
                            </span>
                        </template>
                    </button>
                </div>
            </div>
        </div>

        <!-- Modal Perpanjang Waktu Pengajuan RKA (Untuk Periode yang Sedang Buka) -->
        <div v-if="showExtendModal"
             class="fixed inset-0 bg-slate-900/40 backdrop-blur-xs z-50 flex items-center justify-center p-4">
            <div class="bg-white rounded-2xl w-full max-w-lg shadow-2xl border border-slate-200/80 overflow-hidden max-h-[90vh] flex flex-col">
                <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between shrink-0">
                    <div class="flex items-center gap-3">
                        <div class="w-9 h-9 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-600 flex items-center justify-center shrink-0">
                            <CalendarPlus class="w-4 h-4" />
                        </div>
                        <div>
                            <h3 class="text-sm font-bold text-slate-900">Perpanjang Waktu Pengajuan RKA</h3>
                            <p class="text-xs text-slate-400 mt-0.5">Tambahkan batas akhir waktu pengusulan RKA</p>
                        </div>
                    </div>
                    <button @click="showExtendModal = false"
                            class="text-slate-400 hover:text-slate-600 p-1 rounded-lg hover:bg-slate-100 transition cursor-pointer">
                        <X class="w-4 h-4" />
                    </button>
                </div>

                <form @submit.prevent="submitExtendPeriode" class="p-6 space-y-4 overflow-y-auto">
                    <!-- Ringkasan Periode -->
                    <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200/60 text-xs space-y-1.5">
                        <div class="flex justify-between gap-2">
                            <span class="text-slate-500">Periode:</span>
                            <span class="font-bold text-slate-900 text-right">
                                {{ extendTargetPeriode?.nama_periode }} (TA {{ extendTargetPeriode?.tahun_anggaran }})
                            </span>
                        </div>
                        <div class="flex justify-between gap-2">
                            <span class="text-slate-500">Jadwal Saat Ini:</span>
                            <span class="font-semibold text-slate-800">
                                {{ formatDate(extendTargetPeriode?.tanggal_mulai) }} – {{ formatDate(extendTargetPeriode?.tanggal_selesai) }}
                            </span>
                        </div>
                        <div v-if="extendTargetPeriode?.jumlah_perpanjangan > 0" class="flex justify-between gap-2">
                            <span class="text-slate-500">Batas Awal:</span>
                            <span class="font-semibold text-slate-700">
                                {{ formatDate(extendTargetPeriode?.tanggal_selesai_awal) }} (diperpanjang {{ extendTargetPeriode?.jumlah_perpanjangan }}x)
                            </span>
                        </div>
                    </div>

                    <!-- Tanggal Selesai Baru -->
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">
                            Batas Tanggal Selesai Baru <span class="text-rose-500">*</span>
                        </label>

                        <input v-model="extendForm.tanggal_selesai" type="date" :min="minExtendDate" required
                               class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs text-slate-800 focus:outline-none focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 transition" />

                        <p v-if="extendForm.errors.tanggal_selesai" class="text-[11px] text-rose-600 font-medium mt-1">
                            {{ extendForm.errors.tanggal_selesai }}
                        </p>
                        <p v-else-if="extendForm.tanggal_selesai && extendAddedDaysFromPrev > 0" class="text-[11px] text-emerald-700 font-medium mt-1.5 flex items-center gap-1">
                            <CheckCircle2 class="w-3.5 h-3.5 shrink-0" />
                            <span>
                                Diperpanjang <strong>+{{ extendAddedDaysFromPrev }} hari</strong> dari batas sebelumnya.
                            </span>
                        </p>
                    </div>

                    <!-- Alasan Perpanjangan -->
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">
                            Alasan / Catatan Perpanjangan (Opsional)
                        </label>
                        <textarea v-model="extendForm.alasan_perpanjangan" rows="2"
                                  placeholder="Contoh: Tambahan waktu bagi Kaprog & Koordinator Mapel untuk melengkapi rincian RKA..."
                                  class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs text-slate-800 focus:outline-none focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 transition resize-none"></textarea>
                    </div>

                    <!-- Riwayat Perpanjangan Sebelumnya -->
                    <div v-if="(extendTargetPeriode?.riwayat_perpanjangan?.length || 0) > 0"
                         class="pt-2 border-t border-slate-100">
                        <h4 class="text-[11px] font-bold text-slate-600 uppercase tracking-wider mb-2 flex items-center gap-1.5">
                            <History class="w-3.5 h-3.5 text-slate-400" />
                            <span>Riwayat Perpanjangan ({{ extendTargetPeriode.riwayat_perpanjangan.length }})</span>
                        </h4>
                        <div class="space-y-2 max-h-36 overflow-y-auto pr-1">
                            <div v-for="(item, idx) in [...extendTargetPeriode.riwayat_perpanjangan].reverse()" :key="idx"
                                 class="p-2.5 rounded-xl bg-slate-50 border border-slate-200/60 text-[11px]">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="font-bold text-slate-800">
                                        {{ formatDate(item.tanggal_selesai_lama) }} &rarr; {{ formatDate(item.tanggal_selesai_baru) }}
                                    </span>
                                    <span class="text-emerald-600 font-semibold">
                                        +{{ item.tambahan_hari }} hari
                                    </span>
                                </div>
                                <p v-if="item.alasan" class="text-slate-600 mt-1">{{ item.alasan }}</p>
                                <p class="text-[10px] text-slate-400 mt-1">
                                    Oleh {{ item.diperpanjang_oleh_nama || 'Waka' }} • {{ item.diperpanjang_pada }}
                                </p>
                            </div>
                        </div>
                    </div>

                    <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2">
                        <button type="button" @click="showExtendModal = false" :disabled="extendForm.processing"
                                class="px-3.5 py-2 rounded-xl border border-slate-200 text-slate-600 hover:bg-slate-50 text-xs font-semibold transition cursor-pointer disabled:opacity-50">
                            Batal
                        </button>
                        <button type="submit" :disabled="extendForm.processing"
                                class="px-4 py-2 rounded-xl bg-emerald-500 hover:bg-emerald-600 text-white text-xs font-bold transition shadow-xs cursor-pointer inline-flex items-center gap-1.5 disabled:opacity-50">
                            <CalendarPlus class="w-4 h-4" />
                            <span>{{ extendForm.processing ? 'Menyimpan...' : 'Simpan Perpanjangan' }}</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal Konfirmasi Selesaikan Periode RKA (Arsip Permanen) -->
        <div v-if="showFinishModal" 
             class="fixed inset-0 bg-slate-900/40 backdrop-blur-xs z-50 flex items-center justify-center p-4">
            <div class="bg-white rounded-2xl w-full max-w-md shadow-2xl border border-slate-200/80 overflow-visible">
                <!-- Header with Alert Icon -->
                <div class="p-5 pb-0 flex items-start gap-3.5">
                    <div class="w-10 h-10 rounded-xl bg-amber-50 border border-amber-200 flex items-center justify-center shrink-0 text-amber-600">
                        <AlertTriangle class="w-5 h-5" />
                    </div>
                    <div class="flex-1">
                        <h3 class="text-sm font-bold text-slate-900">Konfirmasi Selesaikan Periode RKA</h3>
                        <p class="text-xs text-slate-500 mt-0.5">Penetapan akhir dan pengarsipan permanen periode RKA</p>
                    </div>
                    <button @click="showFinishModal = false" 
                            class="text-slate-400 hover:text-slate-600 p-1 rounded-lg hover:bg-slate-100 transition cursor-pointer">
                        <X class="w-4 h-4" />
                    </button>
                </div>

                <!-- Body Content -->
                <div class="p-5 space-y-3.5">
                    <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200/60 text-xs space-y-1.5">
                        <div class="flex justify-between">
                            <span class="text-slate-500">Tahun Anggaran:</span>
                            <span class="font-bold text-slate-900">TA {{ selectedPeriode?.tahun_anggaran }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-slate-500">Nama Periode:</span>
                            <span class="font-semibold text-slate-800 text-right max-w-[200px] truncate">{{ selectedPeriode?.nama_periode }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-slate-500">Total Berkas Usulan:</span>
                            <span class="font-bold text-slate-900">{{ selectedPeriode?.submissions_count || 0 }} usulan</span>
                        </div>
                    </div>

                    <!-- Warning Alert Banner -->
                    <div class="p-3.5 rounded-xl bg-rose-50 border border-rose-200/80 text-rose-800 text-xs space-y-1.5">
                        <div class="flex items-center gap-1.5 font-bold text-rose-700">
                            <AlertCircle class="w-4 h-4 shrink-0" />
                            <span>PERINGATAN PENTING</span>
                        </div>
                        <p class="text-[11px] leading-relaxed text-rose-700/90">
                            Jika periode tahun anggaran yang dibuka sudah diselesaikan, maka <strong>periode TIDAK AKAN BISA DIBUKA LAGI</strong>. Seluruh data usulan akan resmi diarsipkan ke dalam modul <strong>Histori RKA</strong>.
                        </p>
                    </div>
                </div>

                <!-- Footer Buttons -->
                <div class="px-5 py-3.5 bg-slate-50/80 border-t border-slate-100 flex items-center justify-end gap-2">
                    <button type="button" @click="showFinishModal = false" :disabled="isFinishing"
                            class="px-3.5 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold transition cursor-pointer disabled:opacity-50">
                        Batal
                    </button>
                    <button type="button" @click="confirmFinishPeriode" :disabled="isFinishing"
                            class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold transition shadow-xs cursor-pointer inline-flex items-center gap-1.5 disabled:opacity-50">
                        <span v-if="isFinishing">Memproses...</span>
                        <template v-else>
                            <CheckCircle2 class="w-4 h-4" />
                            <span>Ya, Selesaikan Periode</span>
                        </template>
                    </button>
                </div>
            </div>
        </div>

    </AuthenticatedLayout>
</template>

