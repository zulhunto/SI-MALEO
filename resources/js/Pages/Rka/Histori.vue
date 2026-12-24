<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { ref } from 'vue';
import { 
    Clock, CheckCircle2, ChevronDown, ChevronUp, 
    FileText, Plus, ExternalLink, AlertCircle, Coins, Check
} from 'lucide-vue-next';

const formatRupiah = (val) => {
    if (!val || isNaN(val)) return 'Rp 0';
    return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(val);
};

const formatTanggal = (dateStr) => {
    if (!dateStr) return '-';
    try {
        const d = new Date(dateStr);
        if (isNaN(d.getTime())) return dateStr;
        return new Intl.DateTimeFormat('id-ID', {
            day: '2-digit',
            month: 'short',
            year: 'numeric'
        }).format(d);
    } catch {
        return dateStr;
    }
};

const handleDownloadSkPdf = (id) => {
    window.location.href = `/rka/pdf-keputusan/${id}`;
};

const handleDownloadAlokasiPdf = (id) => {
    window.location.href = `/rka/pdf-alokasi/${id}`;
};

const getSemester = (ew) => {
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
};

const getDueDate = (ew) => {
    if (!ew) return '';
    try {
        const obj = typeof ew === 'string' ? JSON.parse(ew) : ew;
        return obj.due_date || (Array.isArray(obj) && obj[0]?.due_date) || '';
    } catch {
        return '';
    }
};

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

const getSubmissionApprovedBudget = (sub) => {
    let total = 0;
    if (!sub || !sub.is_finalized_operator || !sub.programs) return total;
    for (const prog of sub.programs) {
        if (!prog.items) continue;
        for (const item of prog.items) {
            if (item.keputusan === 'disetujui' || item.keputusan === 'disetujui_dengan_catatan') {
                total += Number(item.anggaran_jumlah) || 0;
            }
        }
    }
    return total;
};

const getSubmissionApprovedItemsCount = (sub) => {
    let count = 0;
    if (!sub || !sub.programs) return count;
    for (const prog of sub.programs) {
        if (!prog.items) continue;
        for (const item of prog.items) {
            if (item.keputusan === 'disetujui' || item.keputusan === 'disetujui_dengan_catatan') {
                count++;
            }
        }
    }
    return count;
};

const props = defineProps({
    dalamProses: {
        type: Array,
        default: () => [],
    },
    diputuskan: {
        type: Array,
        default: () => [],
    },
});

const activeTab = ref(props.diputuskan.length > 0 && props.dalamProses.length === 0 ? 'diputuskan' : 'proses');
const expandedMap = ref({});
const expandedPrograms = ref({});

// Buka kartu usulan utama secara default
[...props.dalamProses, ...props.diputuskan].forEach(s => {
    expandedMap.value[s.id] = true;
});

function toggleExpand(id) {
    expandedMap.value[id] = !expandedMap.value[id];
}

function isExpanded(id) {
    return expandedMap.value[id] !== false;
}

// Default rincian tabel kegiatan program adalah TERHIDE (hanya terbuka jika dibuka secara manual oleh pengguna)
const toggleProgram = (progId) => {
    expandedPrograms.value[progId] = !expandedPrograms.value[progId];
};

const isProgramOpen = (progId) => {
    return !!expandedPrograms.value[progId];
};

const expandAllInSubmission = (sub) => {
    if (!sub || !sub.programs) return;
    sub.programs.forEach(p => {
        expandedPrograms.value[p.id] = true;
    });
};

const collapseAllInSubmission = (sub) => {
    if (!sub || !sub.programs) return;
    sub.programs.forEach(p => {
        delete expandedPrograms.value[p.id];
    });
};

const statusConfig = {
    'draft':     { label: 'Draf', text: 'text-slate-500', dot: 'bg-slate-400' },
    'diajukan':  { label: 'Menunggu Pemeriksaan', text: 'text-blue-600', dot: 'bg-blue-500' },
    'diperiksa': { label: 'Sedang Diperiksa', text: 'text-amber-600', dot: 'bg-amber-500' },
    'selesai':   { label: 'Selesai Diputuskan', text: 'text-emerald-600', dot: 'bg-emerald-500' },
};
</script>

<template>
    <Head title="Histori Pengajuan RKA" />
    <AuthenticatedLayout page-title="Histori Pengajuan RKA">

        <!-- Page Header -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
            <div>
                <h2 class="text-xl font-extrabold text-slate-900 tracking-tight">Histori Pengajuan RKA</h2>
                <p class="text-xs text-slate-500 mt-1">Pantau progres peninjauan usulan dan unduh Surat Keputusan resmi</p>
            </div>
            <Link href="/rka/pengajuan" 
                  class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold transition shadow-xs">
                <Plus class="w-3.5 h-3.5" stroke-width="2.5" />
                Form Pengajuan RKA
            </Link>
        </div>

        <!-- Clean Tabs -->
        <div class="flex items-center gap-2 mb-6 border-b border-slate-200/80 dark:border-slate-800">
            <button @click="activeTab='proses'"
                    class="pb-3 px-3 text-xs font-bold transition border-b-2 flex items-center gap-2 cursor-pointer"
                    :class="activeTab==='proses' ? 'border-emerald-600 text-emerald-700 dark:text-emerald-400' : 'border-transparent text-slate-500 hover:text-slate-700 dark:text-slate-400 dark:hover:text-slate-200'">
                <span>Dalam Proses</span>
                <span class="px-2 py-0.5 rounded-full text-[11px] font-bold"
                      :class="activeTab==='proses' ? 'bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-400' : 'bg-slate-100 dark:bg-slate-800 text-slate-500 dark:text-slate-400'">
                    {{ dalamProses.length }}
                </span>
            </button>

            <button @click="activeTab='diputuskan'"
                    class="pb-3 px-3 text-xs font-bold transition border-b-2 flex items-center gap-2 cursor-pointer"
                    :class="activeTab==='diputuskan' ? 'border-emerald-600 text-emerald-700 dark:text-emerald-400' : 'border-transparent text-slate-500 hover:text-slate-700 dark:text-slate-400 dark:hover:text-slate-200'">
                <span>Selesai / Diputuskan</span>
                <span class="px-2 py-0.5 rounded-full text-[11px] font-bold"
                      :class="activeTab==='diputuskan' ? 'bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-400' : 'bg-slate-100 dark:bg-slate-800 text-slate-500 dark:text-slate-400'">
                    {{ diputuskan.length }}
                </span>
            </button>
        </div>

        <!-- TAB: DALAM PROSES (OPSI A: Mencakup Draf, Diajukan, Diperiksa, dan yang sudah di-ACC Waka tapi belum finalisasi ARKAS) -->
        <div v-if="activeTab==='proses'">
            <div v-if="dalamProses.length === 0" 
                 class="bg-white rounded-2xl border border-slate-200/80 py-16 px-4 text-center shadow-xs">
                <div class="w-12 h-12 rounded-xl bg-slate-50 text-slate-400 flex items-center justify-center mx-auto mb-3">
                    <Clock class="w-6 h-6 stroke-[1.5]" />
                </div>
                <h4 class="text-sm font-bold text-slate-800 mb-1">Tidak Ada Pengajuan yang Sedang Diproses</h4>
                <p class="text-xs text-slate-400 max-w-sm mx-auto mb-4">
                    Belum ada pengajuan RKA dalam status draf, peninjauan, atau proses alokasi saat ini.
                </p>
                <Link href="/rka/pengajuan" class="text-xs font-bold text-emerald-600 hover:underline">
                    Buka Formulir Pengajuan
                </Link>
            </div>

            <div v-else class="space-y-4">
                <div v-for="item in dalamProses" :key="item.id"
                     class="bg-white rounded-2xl border border-slate-200/80 shadow-xs transition hover:border-slate-300 overflow-hidden">
                    
                    <!-- Header Card -->
                    <div class="p-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                        <div>
                            <div class="flex items-center gap-2 mb-1.5 flex-wrap">
                                <h3 class="text-sm font-bold text-slate-900">Tahun Anggaran {{ item.tahun_anggaran }}</h3>
                                
                                <!-- Status Badge Tanpa Border / Box -->
                                <template v-if="item.status === 'selesai' && !item.is_finalized_operator">
                                    <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-amber-600">
                                        <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                                        Menunggu Finalisasi ARKAS
                                    </span>
                                    <span class="text-slate-300">•</span>
                                    <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-amber-600">
                                        Tahap Akhir Pengajuan
                                    </span>
                                </template>
                                <span v-else 
                                      class="inline-flex items-center gap-1.5 text-xs font-semibold"
                                      :class="statusConfig[item.status]?.text">
                                    <span class="w-1.5 h-1.5 rounded-full" :class="statusConfig[item.status]?.dot"></span>
                                    {{ statusConfig[item.status]?.label }}
                                </span>
                            </div>

                            <p class="text-xs text-slate-500">
                                Periode: <span class="text-slate-700 font-medium">{{ item.periode?.nama_periode || '-' }}</span>
                                <span class="mx-1.5 text-slate-300">•</span>
                                <span v-if="item.status === 'selesai'">Selesai Ditinjau: {{ formatTanggal(item.tanggal_selesai) }}</span>
                                <span v-else>Diajukan: {{ item.tanggal_pengajuan ? formatTanggal(item.tanggal_pengajuan) : 'Belum diajukan (Draf)' }}</span>
                                <span class="mx-1.5 text-slate-300">•</span>
                                <span class="text-slate-600 font-medium">{{ item.programs?.length || 0 }} Kegiatan Usulan</span>
                            </p>
                        </div>

                        <!-- Action Buttons -->
                        <div class="flex items-center gap-2">
                            <!-- Toggle Rincian Usulan RKA -->
                            <button v-if="item.programs?.length > 0"
                                    @click="toggleExpand(item.id)"
                                    class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-white dark:bg-[#162032] border border-slate-200 dark:border-[#1f293d] text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-[#1e293b] text-xs font-bold transition shadow-2xs cursor-pointer">
                                <span>{{ isExpanded(item.id) ? 'Tutup Rincian' : 'Lihat Rincian' }}</span>
                                <ChevronUp v-if="isExpanded(item.id)" class="w-3.5 h-3.5" />
                                <ChevronDown v-else class="w-3.5 h-3.5" />
                            </button>

                            <!-- Hasil Peninjauan (PDF) -->
                            <button v-if="item.status === 'selesai'" 
                                    type="button" 
                                    @click="handleDownloadSkPdf(item.id)"
                                    class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] hover:bg-slate-50 dark:hover:bg-[#1e293b] text-slate-700 dark:text-slate-200 font-semibold text-xs transition-colors shadow-2xs cursor-pointer">
                                <FileText class="w-4 h-4 text-rose-500" />
                                <span>Hasil Peninjauan</span>
                            </button>

                            <!-- Jika masih draf -->
                            <Link v-else-if="item.status === 'draft'" 
                                  href="/rka/pengajuan" 
                                  class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-white dark:bg-[#162032] border border-slate-200 dark:border-[#1f293d] text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-[#1e293b] text-xs font-bold transition shadow-xs">
                                Buka Pengajuan
                            </Link>
                        </div>
                    </div>

                    <!-- Rincian Informasi RKA yang Diajukan (Fokus Langsung ke Data Usulan) -->
                    <div v-if="isExpanded(item.id)" class="border-t border-slate-100 dark:border-slate-800 bg-slate-50/40 dark:bg-slate-900/40 p-5 space-y-4">
                        <!-- Kontrol Ringkasan Program jika lebih dari 1 -->
                        <div v-if="item.programs && item.programs.length > 1" class="flex items-center justify-between text-xs text-slate-500 pb-1 px-1">
                            <span class="font-medium text-[11px]">Terdapat <strong>{{ item.programs.length }}</strong> Kegiatan Program</span>
                            <div class="flex items-center gap-2">
                                <button type="button" 
                                        @click="expandAllInSubmission(item)"
                                        class="text-[11px] font-semibold text-emerald-700 hover:text-emerald-800 hover:underline bg-transparent border-none cursor-pointer p-0">
                                    Buka Semua Rincian
                                </button>
                                <span class="text-slate-300">•</span>
                                <button type="button" 
                                        @click="collapseAllInSubmission(item)"
                                        class="text-[11px] font-semibold text-slate-500 hover:text-slate-700 hover:underline bg-transparent border-none cursor-pointer p-0">
                                    Tutup Semua
                                </button>
                            </div>
                        </div>

                        <div v-for="(p, pIdx) in item.programs" :key="p.id" 
                             class="bg-white dark:bg-[#111827] rounded-xl border border-slate-200/80 dark:border-slate-800 overflow-hidden shadow-2xs">
                            <div class="px-4 py-2.5 bg-slate-50 dark:bg-[#162032] border-b border-slate-100 dark:border-slate-800 text-xs font-bold text-slate-800 dark:text-slate-200 flex items-center justify-between flex-wrap gap-2 cursor-pointer hover:bg-slate-100/70 dark:hover:bg-[#1e293b] transition-colors select-none"
                                 @click="toggleProgram(p.id)">
                                <div class="flex items-center gap-2 flex-wrap">
                                    <span>{{ pIdx + 1 }}. {{ p.nama_program }}</span>
                                    <span v-if="p.kategori_label" class="inline-flex items-center text-[10px] font-semibold text-emerald-600 dark:text-emerald-400">
                                        {{ p.kategori_label }}
                                    </span>
                                    <span v-if="getSemester(p.estimasi_waktu) || getDueDate(p.estimasi_waktu)" class="text-[11px] text-slate-500 dark:text-slate-400 font-normal">
                                        • Realisasi: <strong class="text-slate-700 dark:text-slate-200">{{ getSemester(p.estimasi_waktu) }}</strong>
                                        <template v-if="getDueDate(p.estimasi_waktu)">
                                            ({{ formatDueMonthYear(getDueDate(p.estimasi_waktu)) }})
                                        </template>
                                        <span v-if="item.finalisasi_operator_at" class="ml-1 text-[10px] font-bold text-emerald-700 dark:text-emerald-400 bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800/60 px-1.5 py-0.5 rounded" title="Jadwal realisasi resmi yang telah disepakati & ditetapkan oleh Tim Operator ARKAS">
                                            Final ARKAS
                                        </span>
                                        <span v-else class="ml-1 text-[10px] font-semibold text-amber-700 dark:text-amber-400 bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800/60 px-1.5 py-0.5 rounded" title="Jadwal ini masih berupa usulan pengaju dan belum disepakati final oleh Operator ARKAS">
                                            Usulan Pengaju
                                        </span>
                                    </span>
                                </div>
                                <div class="flex items-center gap-2.5">
                                    <span class="text-[11px] text-slate-500 dark:text-slate-400 font-medium bg-slate-200/60 dark:bg-slate-800/80 px-2 py-0.5 rounded-md">
                                        {{ p.items?.length || 0 }} item
                                    </span>
                                    <button type="button"
                                            @click.stop="toggleProgram(p.id)"
                                            class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] hover:bg-slate-100 dark:hover:bg-[#1e293b] text-slate-700 dark:text-slate-200 text-[11px] font-semibold transition shadow-2xs cursor-pointer"
                                            :title="isProgramOpen(p.id) ? 'Tutup rincian usulan kegiatan ini agar tidak menumpuk' : 'Buka rincian usulan kegiatan ini'">
                                        <ChevronUp v-if="isProgramOpen(p.id)" class="w-3.5 h-3.5 text-slate-500 dark:text-slate-400" />
                                        <ChevronDown v-else class="w-3.5 h-3.5 text-slate-500 dark:text-slate-400" />
                                        <span>{{ isProgramOpen(p.id) ? 'Tutup Rincian' : 'Buka Rincian' }}</span>
                                    </button>
                                </div>
                            </div>

                            <div v-show="isProgramOpen(p.id)">
                                <!-- Desktop Table View -->
                                <div class="hidden md:block overflow-x-auto">
                                    <table class="w-full min-w-[700px] text-left text-xs">
                                        <thead>
                                            <tr class="border-b border-slate-100 dark:border-slate-800 text-[11px] font-bold text-slate-400 uppercase tracking-wider">
                                                <th class="py-2 px-4">Kebutuhan</th>
                                                <th class="py-2 px-3">Spesifikasi</th>
                                                <th class="py-2 px-3 text-center w-14">Vol</th>
                                                <th class="py-2 px-3 text-center w-16">Satuan</th>
                                                <th class="py-2 px-3 text-right w-36">Anggaran Diterima</th>
                                                <th class="py-2 px-3 text-center w-32">Keputusan</th>
                                                <th class="py-2 px-4 min-w-[180px]">Catatan Waka</th>
                                            </tr>
                                        </thead>
                                        <tbody class="divide-y divide-slate-50 dark:divide-slate-800/60">
                                            <tr v-for="it in p.items" :key="it.id">
                                                <td class="py-2.5 px-4 font-semibold text-slate-800 dark:text-slate-200">
                                                    <p>{{ it.kebutuhan }}</p>
                                                    <!-- Analisis Penggunaan Tanpa Border -->
                                                    <div v-if="it.analisis_penggunaan" class="mt-1 text-[11px] text-amber-700 dark:text-amber-400">
                                                        <span class="font-semibold text-amber-800 dark:text-amber-300">Analisis:</span> {{ it.analisis_penggunaan }}
                                                    </div>
                                                </td>
                                                <td class="py-2.5 px-3 text-slate-500 dark:text-slate-400">{{ it.spesifikasi || '-' }}</td>
                                                <td class="py-2.5 px-3 text-center font-bold text-slate-800 dark:text-slate-200">
                                                    <span>{{ it.volume }}</span>
                                                    <span v-if="it.volume_usulan !== null && (it.volume_usulan != it.volume || it.satuan_usulan !== it.satuan)" class="block text-[10px] font-normal text-slate-400 line-through">
                                                        {{ it.volume_usulan }}
                                                    </span>
                                                </td>
                                                <td class="py-2.5 px-3 text-center text-slate-500 dark:text-slate-400">
                                                    <span>{{ it.satuan }}</span>
                                                    <span v-if="it.volume_usulan !== null && (it.volume_usulan != it.volume || it.satuan_usulan !== it.satuan)" class="block text-[10px] text-slate-400 line-through">
                                                        {{ it.satuan_usulan }}
                                                    </span>
                                                </td>
                                                <td class="py-2.5 px-3 text-right font-medium text-amber-600 dark:text-amber-400">
                                                    <span v-if="it.keputusan === 'disetujui' || it.keputusan === 'disetujui_dengan_catatan'">
                                                        Menunggu Finalisasi
                                                    </span>
                                                    <span v-else class="text-slate-300 dark:text-slate-600">-</span>
                                                </td>
                                                <td class="py-2.5 px-3 text-center">
                                                    <!-- Status Keputusan Tanpa Border -->
                                                    <span v-if="it.keputusan === 'disetujui'" 
                                                          class="inline-flex items-center gap-1 text-[11px] font-bold text-emerald-600 dark:text-emerald-400">
                                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                                        Disetujui
                                                    </span>
                                                    <div v-else-if="it.keputusan === 'disetujui_dengan_catatan'" class="inline-flex flex-col items-center">
                                                        <span class="inline-flex items-center gap-1 text-[11px] font-bold text-blue-600 dark:text-blue-400">
                                                            <span class="w-1.5 h-1.5 rounded-full bg-blue-500"></span>
                                                            Disetujui dg Catatan
                                                        </span>
                                                        <span v-if="it.volume_usulan !== null && (it.volume_usulan != it.volume || it.satuan_usulan !== it.satuan)"
                                                              class="text-[10px] font-medium text-amber-700 dark:text-amber-400 mt-0.5">
                                                            {{ it.volume }} {{ it.satuan }} (diubah Waka)
                                                        </span>
                                                    </div>
                                                    <span v-else-if="it.keputusan === 'belum_disetujui' || it.keputusan === 'ditolak'" 
                                                          class="inline-flex items-center gap-1 text-[11px] font-bold text-rose-600 dark:text-rose-400">
                                                        <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span>
                                                        Belum Disetujui
                                                    </span>
                                                    <span v-else class="text-slate-300 dark:text-slate-600">-</span>
                                                </td>
                                                <td class="py-2.5 px-4 text-xs text-slate-700 dark:text-slate-300">
                                                    {{ it.catatan || it.catatan_penolakan || '-' }}
                                                </td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>

                                <!-- Mobile Card View -->
                                <div class="block md:hidden divide-y divide-slate-100 dark:divide-slate-800">
                                    <div v-for="(it, iIdx) in p.items" :key="it.id" class="p-4 space-y-2.5 bg-white dark:bg-[#111827]">
                                        <div class="flex items-start justify-between gap-2">
                                            <div class="flex items-start gap-2 min-w-0">
                                                <span class="w-5 h-5 rounded-md bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 font-bold text-[11px] flex items-center justify-center shrink-0 mt-0.5">
                                                    {{ iIdx + 1 }}
                                                </span>
                                                <div>
                                                    <h5 class="text-xs font-bold text-slate-900 dark:text-white leading-snug break-words">
                                                        {{ it.kebutuhan }}
                                                    </h5>
                                                    <div class="flex items-center gap-2 flex-wrap mt-1">
                                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 text-[11px] font-medium">
                                                            <span class="text-slate-400 text-[10px]">Vol:</span>
                                                            <strong class="font-extrabold">{{ it.volume }}</strong>
                                                            <span>{{ it.satuan }}</span>
                                                            <span v-if="it.volume_usulan !== null && (it.volume_usulan != it.volume || it.satuan_usulan !== it.satuan)" class="text-[10px] text-slate-400 line-through">
                                                                ({{ it.volume_usulan }} {{ it.satuan_usulan }})
                                                            </span>
                                                        </span>
                                                        <span v-if="it.keputusan === 'disetujui' || it.keputusan === 'disetujui_dengan_catatan'" 
                                                              class="text-[11px] font-medium text-amber-600 dark:text-amber-400">
                                                            Menunggu Finalisasi
                                                        </span>
                                                    </div>
                                                </div>
                                            </div>

                                            <div class="shrink-0">
                                                <span v-if="it.keputusan === 'disetujui'" 
                                                      class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-800/60">
                                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                                    Disetujui
                                                </span>
                                                <span v-else-if="it.keputusan === 'disetujui_dengan_catatan'" 
                                                      class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-bold bg-amber-50 text-amber-700 dark:bg-amber-950/40 dark:text-amber-400 border border-amber-200 dark:border-amber-800/60">
                                                    <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                                                    Catatan
                                                </span>
                                                <span v-else-if="it.keputusan === 'belum_disetujui' || it.keputusan === 'ditolak'" 
                                                      class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-bold bg-rose-50 text-rose-700 dark:bg-rose-950/40 dark:text-rose-400 border border-rose-200 dark:border-rose-800/60">
                                                    <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span>
                                                    Belum Disetujui
                                                </span>
                                                <span v-else class="text-slate-400 text-[11px]">-</span>
                                            </div>
                                        </div>

                                        <!-- Spesifikasi -->
                                        <div v-if="it.spesifikasi" class="p-2.5 rounded-lg bg-slate-50 dark:bg-slate-900/50 border border-slate-100 dark:border-slate-800 text-xs">
                                            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 dark:text-slate-500 block mb-0.5">Spesifikasi:</span>
                                            <p class="text-slate-700 dark:text-slate-300 leading-relaxed break-words font-normal">{{ it.spesifikasi }}</p>
                                        </div>

                                        <!-- Analisis Penggunaan -->
                                        <div v-if="it.analisis_penggunaan" class="p-2.5 rounded-lg bg-amber-50/50 dark:bg-amber-950/20 border border-amber-200/60 dark:border-amber-800/40 text-xs">
                                            <span class="text-[10px] font-bold uppercase tracking-wider text-amber-800 dark:text-amber-400 block mb-0.5">Analisis Penggunaan:</span>
                                            <p class="text-slate-800 dark:text-slate-200 leading-relaxed break-words font-normal">{{ it.analisis_penggunaan }}</p>
                                        </div>

                                        <!-- Catatan Waka -->
                                        <div v-if="it.catatan || it.catatan_penolakan" class="p-2.5 rounded-lg bg-slate-50 dark:bg-slate-900/50 border border-slate-200/60 dark:border-slate-800 text-xs">
                                            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 block mb-0.5">Catatan Waka:</span>
                                            <p class="text-slate-800 dark:text-slate-200 leading-relaxed break-words font-normal">{{ it.catatan || it.catatan_penolakan }}</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                </div>
            </div>
        </div>

        <!-- TAB: SELESAI / DIPUTUSKAN (Hanya yang SUDAH Selesai Difinalisasi oleh Operator ARKAS) -->
        <div v-if="activeTab==='diputuskan'">
            <div v-if="diputuskan.length === 0" 
                 class="bg-white rounded-2xl border border-slate-200/80 py-16 px-4 text-center shadow-xs">
                <div class="w-12 h-12 rounded-xl bg-slate-50 text-slate-400 flex items-center justify-center mx-auto mb-3">
                    <CheckCircle2 class="w-6 h-6 stroke-[1.5]" />
                </div>
                <h4 class="text-sm font-bold text-slate-800 mb-1">Belum Ada Pengajuan yang Selesai Difinalisasi</h4>
                <p class="text-xs text-slate-400 max-w-sm mx-auto">
                    Pengajuan RKA yang telah selesai ditinjau Waka Sarpras dan alokasi dananya telah difinalisasi oleh Operator ARKAS akan tampil di sini beserta rincian anggarannya.
                </p>
            </div>

            <div v-else class="space-y-4">
                <div v-for="item in diputuskan" :key="item.id"
                     class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-visible">
                    
                    <!-- Header Card -->
                    <div class="p-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                        <div>
                            <div class="flex items-center gap-2.5 mb-1.5 flex-wrap">
                                <h3 class="text-sm font-bold text-slate-900">Tahun Anggaran {{ item.tahun_anggaran }}</h3>
                                <!-- Status Badge Tanpa Border -->
                                <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-emerald-600">
                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                    Alokasi Selesai
                                </span>
                            </div>
                            <p class="text-xs text-slate-500">
                                Periode: <span class="text-slate-700 font-medium">{{ item.periode?.nama_periode || '-' }}</span>
                                <span class="mx-1.5 text-slate-300">•</span>
                                <span>Difinalisasi ARKAS: {{ item.finalisasi_operator_at_formatted || formatTanggal(item.tanggal_selesai) }}</span>
                                <span class="mx-1.5 text-slate-300">•</span>
                                <span class="text-slate-600 font-medium">{{ item.programs?.length || 0 }} Kegiatan Usulan</span>
                            </p>
                        </div>

                        <div class="flex items-center gap-2">
                            <button @click="toggleExpand(item.id)"
                                    class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-white dark:bg-[#162032] border border-slate-200 dark:border-[#1f293d] text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-[#1e293b] text-xs font-bold transition shadow-2xs cursor-pointer">
                                <span>{{ isExpanded(item.id) ? 'Tutup Rincian' : 'Lihat Rincian' }}</span>
                                <ChevronUp v-if="isExpanded(item.id)" class="w-3.5 h-3.5" />
                                <ChevronDown v-else class="w-3.5 h-3.5" />
                            </button>

                            <button type="button" @click="handleDownloadSkPdf(item.id)"
                                    class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] hover:bg-slate-50 dark:hover:bg-[#1e293b] text-slate-700 dark:text-slate-200 font-semibold text-xs transition-colors shadow-2xs cursor-pointer">
                                <FileText class="w-4 h-4 text-rose-500" />
                                <span>Hasil Peninjauan</span>
                            </button>
                        </div>
                    </div>

                    <!-- Banner Laporan Akhir Alokasi Anggaran (Hasil Finalisasi Resmi ARKAS) - Ramah Dark Mode -->
                    <div class="mx-5 mb-4 p-4 sm:p-5 rounded-2xl bg-emerald-50/70 dark:bg-emerald-950/25 border border-emerald-200/80 dark:border-emerald-800/40 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                        <div class="flex items-start gap-3.5">
                            <div class="w-10 h-10 rounded-xl bg-emerald-600 dark:bg-emerald-500 text-white shadow-xs flex items-center justify-center shrink-0 mt-0.5">
                                <Coins class="w-5 h-5" />
                            </div>
                            <div>
                                <span class="text-[11px] font-bold uppercase tracking-wider text-emerald-800 dark:text-emerald-400">
                                    Laporan Akhir Alokasi Anggaran RKA Diterima
                                </span>
                                <div class="text-2xl font-black text-slate-900 dark:text-white mt-0.5 tracking-tight font-mono">
                                    {{ formatRupiah(getSubmissionApprovedBudget(item)) }}
                                </div>
                                <p class="text-xs text-slate-600 dark:text-slate-400 mt-0.5">
                                    {{ getSubmissionApprovedItemsCount(item) }} usulan disetujui & dialokasikan untuk unit/program Anda.
                                    <span v-if="item.finalisasi_operator_at_formatted" class="text-slate-400 dark:text-slate-500 font-medium"> (Difinalisasi: {{ item.finalisasi_operator_at_formatted }})</span>
                                </p>
                            </div>
                        </div>
                        <div class="flex items-center gap-2 shrink-0">
                            <button type="button" @click="handleDownloadAlokasiPdf(item.id)"
                                    class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] hover:bg-slate-50 dark:hover:bg-[#1e293b] text-slate-700 dark:text-slate-200 font-semibold text-xs transition-colors shadow-2xs cursor-pointer">
                                <FileText class="w-4 h-4 text-rose-500" />
                                <span>Rekap Alokasi (PDF)</span>
                            </button>
                        </div>
                    </div>

                    <!-- Accordion Details -->
                    <div v-if="isExpanded(item.id)" class="border-t border-slate-100 dark:border-slate-800 bg-slate-50/50 dark:bg-slate-900/40 p-5 space-y-4">
                        <!-- Kontrol Ringkasan Program jika lebih dari 1 -->
                        <div v-if="item.programs && item.programs.length > 1" class="flex items-center justify-between text-xs text-slate-500 pb-1 px-1">
                            <span class="font-medium text-[11px]">Terdapat <strong>{{ item.programs.length }}</strong> Kegiatan Program</span>
                            <div class="flex items-center gap-2">
                                <button type="button" 
                                        @click="expandAllInSubmission(item)"
                                        class="text-[11px] font-semibold text-emerald-700 hover:text-emerald-800 hover:underline bg-transparent border-none cursor-pointer p-0">
                                    Buka Semua Rincian
                                </button>
                                <span class="text-slate-300">•</span>
                                <button type="button" 
                                        @click="collapseAllInSubmission(item)"
                                        class="text-[11px] font-semibold text-slate-500 hover:text-slate-700 hover:underline bg-transparent border-none cursor-pointer p-0">
                                    Tutup Semua
                                </button>
                            </div>
                        </div>

                        <div v-for="(p, pIdx) in item.programs" :key="p.id" 
                             class="bg-white dark:bg-[#111827] rounded-xl border border-slate-200/80 dark:border-slate-800 overflow-hidden shadow-xs">
                            <div class="px-4 py-2.5 bg-slate-50 dark:bg-[#162032] border-b border-slate-100 dark:border-slate-800 text-xs font-bold text-slate-800 dark:text-slate-200 flex items-center justify-between flex-wrap gap-2 cursor-pointer hover:bg-slate-100/70 dark:hover:bg-[#1e293b] transition-colors select-none"
                                 @click="toggleProgram(p.id)">
                                <div class="flex items-center gap-2 flex-wrap">
                                    <span>{{ pIdx + 1 }}. {{ p.nama_program }}</span>
                                    <span v-if="p.kategori_label" class="inline-flex items-center text-[10px] font-semibold text-emerald-600 dark:text-emerald-400">
                                        {{ p.kategori_label }}
                                    </span>
                                    <span v-if="getSemester(p.estimasi_waktu) || getDueDate(p.estimasi_waktu)" class="text-[11px] text-slate-500 dark:text-slate-400 font-normal">
                                        • Realisasi: <strong class="text-slate-700 dark:text-slate-200">{{ getSemester(p.estimasi_waktu) }}</strong>
                                        <template v-if="getDueDate(p.estimasi_waktu)">
                                            ({{ formatDueMonthYear(getDueDate(p.estimasi_waktu)) }})
                                        </template>
                                        <span v-if="item.finalisasi_operator_at" class="ml-1 text-[10px] font-bold text-emerald-700 dark:text-emerald-400 bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800/60 px-1.5 py-0.5 rounded" title="Jadwal realisasi resmi yang telah disepakati & ditetapkan oleh Tim Operator ARKAS">
                                            Final ARKAS
                                        </span>
                                        <span v-else class="ml-1 text-[10px] font-semibold text-amber-700 dark:text-amber-400 bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800/60 px-1.5 py-0.5 rounded" title="Jadwal ini masih berupa usulan pengaju dan belum disepakati final oleh Operator ARKAS">
                                            Usulan Pengaju
                                        </span>
                                    </span>
                                </div>
                                <div class="flex items-center gap-2.5">
                                    <span class="text-[11px] text-slate-500 dark:text-slate-400 font-medium bg-slate-200/60 dark:bg-slate-800/80 px-2 py-0.5 rounded-md">
                                        {{ p.items?.length || 0 }} item
                                    </span>
                                    <button type="button"
                                            @click.stop="toggleProgram(p.id)"
                                            class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] hover:bg-slate-50 dark:hover:bg-[#1e293b] text-slate-700 dark:text-slate-200 text-[11px] font-semibold transition shadow-2xs cursor-pointer"
                                            :title="isProgramOpen(p.id) ? 'Tutup rincian usulan kegiatan ini agar tidak menumpuk' : 'Buka rincian usulan kegiatan ini'">
                                        <ChevronUp v-if="isProgramOpen(p.id)" class="w-3.5 h-3.5 text-slate-500 dark:text-slate-400" />
                                        <ChevronDown v-else class="w-3.5 h-3.5 text-slate-500 dark:text-slate-400" />
                                        <span>{{ isProgramOpen(p.id) ? 'Tutup Rincian' : 'Buka Rincian' }}</span>
                                    </button>
                                </div>
                            </div>

                            <div v-show="isProgramOpen(p.id)">
                                <!-- Desktop Table View -->
                                <div class="hidden md:block overflow-x-auto">
                                    <table class="w-full min-w-[700px] text-left text-xs">
                                        <thead>
                                            <tr class="border-b border-slate-100 dark:border-slate-800 text-[11px] font-bold text-slate-400 uppercase tracking-wider">
                                                <th class="py-2 px-4">Kebutuhan</th>
                                                <th class="py-2 px-3">Spesifikasi</th>
                                                <th class="py-2 px-3 text-center w-14">Vol</th>
                                                <th class="py-2 px-3 text-center w-16">Satuan</th>
                                                <th class="py-2 px-3 text-right w-36">Anggaran Diterima</th>
                                                <th class="py-2 px-3 text-center w-32">Keputusan</th>
                                                <th class="py-2 px-4 min-w-[180px]">Catatan Waka</th>
                                            </tr>
                                        </thead>
                                        <tbody class="divide-y divide-slate-50 dark:divide-slate-800/60">
                                            <tr v-for="it in p.items" :key="it.id">
                                                <td class="py-2.5 px-4 font-semibold text-slate-800 dark:text-slate-200">
                                                    <p>{{ it.kebutuhan }}</p>
                                                    <!-- Analisis Penggunaan Tanpa Border -->
                                                    <div v-if="it.analisis_penggunaan" class="mt-1 text-[11px] text-amber-700 dark:text-amber-400">
                                                        <span class="font-semibold text-amber-800 dark:text-amber-300">Analisis:</span> {{ it.analisis_penggunaan }}
                                                    </div>
                                                </td>
                                                <td class="py-2.5 px-3 text-slate-500 dark:text-slate-400">{{ it.spesifikasi || '-' }}</td>
                                                <td class="py-2.5 px-3 text-center font-bold text-slate-800 dark:text-slate-200">
                                                    <span>{{ it.volume }}</span>
                                                    <span v-if="it.volume_usulan !== null && (it.volume_usulan != it.volume || it.satuan_usulan !== it.satuan)" class="block text-[10px] font-normal text-slate-400 line-through">
                                                        {{ it.volume_usulan }}
                                                    </span>
                                                </td>
                                                <td class="py-2.5 px-3 text-center text-slate-500 dark:text-slate-400">
                                                    <span>{{ it.satuan }}</span>
                                                    <span v-if="it.volume_usulan !== null && (it.volume_usulan != it.volume || it.satuan_usulan !== it.satuan)" class="block text-[10px] text-slate-400 line-through">
                                                        {{ it.satuan_usulan }}
                                                    </span>
                                                </td>
                                                <td class="py-2.5 px-3 text-right font-bold text-emerald-700 dark:text-emerald-400">
                                                    <span v-if="it.keputusan === 'disetujui' || it.keputusan === 'disetujui_dengan_catatan'">
                                                        {{ formatRupiah(Number(it.anggaran_jumlah) > 0 ? it.anggaran_jumlah : 0) }}
                                                    </span>
                                                    <span v-else class="text-slate-300 dark:text-slate-600">-</span>
                                                </td>
                                                <td class="py-2.5 px-3 text-center">
                                                    <!-- Status Keputusan Tanpa Border -->
                                                    <span v-if="it.keputusan === 'disetujui'" 
                                                          class="inline-flex items-center gap-1 text-[11px] font-bold text-emerald-600 dark:text-emerald-400">
                                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                                        Disetujui
                                                    </span>
                                                    <div v-else-if="it.keputusan === 'disetujui_dengan_catatan'" class="inline-flex flex-col items-center">
                                                        <span class="inline-flex items-center gap-1 text-[11px] font-bold text-blue-600 dark:text-blue-400">
                                                            <span class="w-1.5 h-1.5 rounded-full bg-blue-500"></span>
                                                            Disetujui dg Catatan
                                                        </span>
                                                        <span v-if="it.volume_usulan !== null && (it.volume_usulan != it.volume || it.satuan_usulan !== it.satuan)"
                                                              class="text-[10px] font-medium text-amber-700 dark:text-amber-400 mt-0.5">
                                                            {{ it.volume }} {{ it.satuan }} (diubah Waka)
                                                        </span>
                                                    </div>
                                                    <span v-else-if="it.keputusan === 'belum_disetujui' || it.keputusan === 'ditolak'" 
                                                          class="inline-flex items-center gap-1 text-[11px] font-bold text-rose-600 dark:text-rose-400">
                                                        <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span>
                                                        Belum Disetujui
                                                    </span>
                                                    <span v-else class="text-slate-300 dark:text-slate-600">-</span>
                                                </td>
                                                <td class="py-2.5 px-4 text-xs text-slate-700 dark:text-slate-300">
                                                    {{ it.catatan || it.catatan_penolakan || '-' }}
                                                </td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>

                                <!-- Mobile Card View -->
                                <div class="block md:hidden divide-y divide-slate-100 dark:divide-slate-800">
                                    <div v-for="(it, iIdx) in p.items" :key="it.id" class="p-4 space-y-2.5 bg-white dark:bg-[#111827]">
                                        <div class="flex items-start justify-between gap-2">
                                            <div class="flex items-start gap-2 min-w-0">
                                                <span class="w-5 h-5 rounded-md bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 font-bold text-[11px] flex items-center justify-center shrink-0 mt-0.5">
                                                    {{ iIdx + 1 }}
                                                </span>
                                                <div>
                                                    <h5 class="text-xs font-bold text-slate-900 dark:text-white leading-snug break-words">
                                                        {{ it.kebutuhan }}
                                                    </h5>
                                                    <div class="flex items-center gap-2 flex-wrap mt-1">
                                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 text-[11px] font-medium">
                                                            <span class="text-slate-400 text-[10px]">Vol:</span>
                                                            <strong class="font-extrabold">{{ it.volume }}</strong>
                                                            <span>{{ it.satuan }}</span>
                                                            <span v-if="it.volume_usulan !== null && (it.volume_usulan != it.volume || it.satuan_usulan !== it.satuan)" class="text-[10px] text-slate-400 line-through">
                                                                ({{ it.volume_usulan }} {{ it.satuan_usulan }})
                                                            </span>
                                                        </span>
                                                        <span v-if="it.keputusan === 'disetujui' || it.keputusan === 'disetujui_dengan_catatan'" 
                                                              class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200/80 dark:border-emerald-800/60 text-emerald-700 dark:text-emerald-400 text-xs font-bold font-mono">
                                                            {{ formatRupiah(Number(it.anggaran_jumlah) > 0 ? it.anggaran_jumlah : 0) }}
                                                        </span>
                                                    </div>
                                                </div>
                                            </div>

                                            <div class="shrink-0">
                                                <span v-if="it.keputusan === 'disetujui'" 
                                                      class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-800/60">
                                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                                    Disetujui
                                                </span>
                                                <span v-else-if="it.keputusan === 'disetujui_dengan_catatan'" 
                                                      class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-bold bg-blue-50 text-blue-700 dark:bg-blue-950/40 dark:text-blue-400 border border-blue-200 dark:border-blue-800/60">
                                                    <span class="w-1.5 h-1.5 rounded-full bg-blue-500"></span>
                                                    Catatan
                                                </span>
                                                <span v-else-if="it.keputusan === 'belum_disetujui' || it.keputusan === 'ditolak'" 
                                                      class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-bold bg-rose-50 text-rose-700 dark:bg-rose-950/40 dark:text-rose-400 border border-rose-200 dark:border-rose-800/60">
                                                    <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span>
                                                    Belum Disetujui
                                                </span>
                                                <span v-else class="text-slate-400 text-[11px]">-</span>
                                            </div>
                                        </div>

                                        <!-- Spesifikasi -->
                                        <div v-if="it.spesifikasi" class="p-2.5 rounded-lg bg-slate-50 dark:bg-slate-900/50 border border-slate-100 dark:border-slate-800 text-xs">
                                            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 dark:text-slate-500 block mb-0.5">Spesifikasi:</span>
                                            <p class="text-slate-700 dark:text-slate-300 leading-relaxed break-words font-normal">{{ it.spesifikasi }}</p>
                                        </div>

                                        <!-- Analisis Penggunaan -->
                                        <div v-if="it.analisis_penggunaan" class="p-2.5 rounded-lg bg-amber-50/50 dark:bg-amber-950/20 border border-amber-200/60 dark:border-amber-800/40 text-xs">
                                            <span class="text-[10px] font-bold uppercase tracking-wider text-amber-800 dark:text-amber-400 block mb-0.5">Analisis Penggunaan:</span>
                                            <p class="text-slate-800 dark:text-slate-200 leading-relaxed break-words font-normal">{{ it.analisis_penggunaan }}</p>
                                        </div>

                                        <!-- Catatan Waka -->
                                        <div v-if="it.catatan || it.catatan_penolakan" class="p-2.5 rounded-lg bg-slate-50 dark:bg-slate-900/50 border border-slate-200/60 dark:border-slate-800 text-xs">
                                            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 block mb-0.5">Catatan Waka:</span>
                                            <p class="text-slate-800 dark:text-slate-200 leading-relaxed break-words font-normal">{{ it.catatan || it.catatan_penolakan }}</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                </div>
            </div>
        </div>

    </AuthenticatedLayout>
</template>
