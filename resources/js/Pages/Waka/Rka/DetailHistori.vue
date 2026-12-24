<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import { 
    ArrowLeft, FileText, FileSpreadsheet, CheckCircle2, 
    XCircle, Archive, MessageSquare, AlertCircle, Info,
    Building2, Calendar, ShieldCheck, ChevronDown, ChevronUp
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
    isReadOnly: {
        type: Boolean,
        default: true,
    },
});

const allItems = computed(() => {
    return props.submission.programs?.flatMap(p => p.items) || [];
});

const stats = computed(() => {
    const items = allItems.value;
    let disetujui = 0;
    let ditolak = 0;
    let belum = 0;
    let totalAnggaran = 0;

    items.forEach(it => {
        if (it.keputusan === 'disetujui' || it.keputusan === 'disetujui_dengan_catatan') {
            disetujui++;
            totalAnggaran += (parseFloat(it.harga_satuan) || 0) * (it.volume || 1);
        } else if (it.keputusan === 'belum_disetujui' || it.keputusan === 'ditolak') {
            ditolak++;
        } else {
            belum++;
        }
    });

    return { total: items.length, disetujui, ditolak, belum, totalAnggaran };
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

// Toggle buka/tutup rincian per program kegiatan (default: SEMUA TERTUTUP agar rapi & efisien)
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
    <Head :title="`Arsip RKA - ${pengajuUnit}`" />
    <AuthenticatedLayout page-title="Arsip RKA">

        <!-- Top Navigation & Action Header -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
            <div class="flex items-center gap-3">
                <Link href="/waka/rka/histori" 
                      class="w-9 h-9 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-600 flex items-center justify-center transition-colors shadow-2xs">
                    <ArrowLeft class="w-4 h-4" />
                </Link>
                <div>
                    <h2 class="text-xl font-extrabold text-slate-900 tracking-tight">
                        Arsip RKA: {{ pengajuUnit }}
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
            </div>
        </div>

        <!-- Read-Only Archive Alert Banner -->
        <div class="bg-amber-50/70 dark:bg-amber-950/20 border border-amber-200/80 dark:border-amber-800/40 rounded-2xl p-4 mb-6 flex items-start gap-3">
            <div class="w-8 h-8 rounded-xl bg-amber-100/80 dark:bg-amber-900/40 flex items-center justify-center shrink-0 text-amber-700 dark:text-amber-400 mt-0.5">
                <Info class="w-4 h-4" />
            </div>
            <div>
                <h4 class="text-xs font-bold text-amber-900 dark:text-amber-400">Arsip Permanen - Mode Baca Saja (Read-Only)</h4>
                <p class="text-xs text-amber-700 dark:text-amber-300 mt-0.5 leading-relaxed">
                    Periode RKA ini (<span class="font-semibold">{{ submission.periode?.nama_periode || 'Periode Tertutup' }}</span>) telah resmi ditutup. Seluruh data usulan, volume, harga satuan, dan keputusan peninjauan telah dikunci dan tidak dapat diubah kembali.
                </p>
            </div>
        </div>

        <!-- Summary Card -->
        <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-xs mb-6">
            <!-- Status & Submission Date Header -->
            <div class="flex items-center justify-between pb-3.5 border-b border-slate-100 flex-wrap gap-2">
                <div class="flex items-center gap-2">
                    <span class="text-xs font-semibold text-slate-500">Status Usulan:</span>
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-800/60">
                        <CheckCircle2 class="w-3.5 h-3.5 text-emerald-600 dark:text-emerald-400" />
                        Selesai Diputuskan
                    </span>
                </div>
                <div class="flex items-center gap-3">
                    <span v-if="submission.tanggal_pengajuan" class="text-xs text-slate-400 font-medium">
                        Diajukan: {{ formatDateTime(submission.tanggal_pengajuan) }}
                    </span>
                    <span class="text-xs font-bold text-slate-600 bg-slate-100 px-2.5 py-0.5 rounded-full">
                        Status Arsip: Terkunci (Final)
                    </span>
                </div>
            </div>

            <!-- 3 Metrics Strip -->
            <div class="grid grid-cols-3 gap-3 my-4">
                <div class="bg-slate-50/70 rounded-xl p-3.5 border border-slate-100">
                    <p class="text-lg font-extrabold text-slate-900 tracking-tight">{{ stats.total }}</p>
                    <p class="text-[11px] font-medium text-slate-500 mt-0.5">Total Item Usulan</p>
                </div>
                <div class="bg-slate-50/70 rounded-xl p-3.5 border border-slate-100">
                    <p class="text-lg font-extrabold text-emerald-600 tracking-tight">{{ stats.disetujui }}</p>
                    <p class="text-[11px] font-medium text-slate-500 mt-0.5">Item Disetujui</p>
                </div>
                <div class="bg-slate-50/70 rounded-xl p-3.5 border border-slate-100">
                    <p class="text-lg font-extrabold text-rose-600 tracking-tight">{{ stats.ditolak }}</p>
                    <p class="text-[11px] font-medium text-slate-500 mt-0.5">Item Ditolak</p>
                </div>
            </div>

            <!-- Total Approved Budget Strip -->
            <div class="p-3.5 rounded-xl bg-slate-50/60 border border-slate-200/80 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                <div>
                    <p class="text-[11px] font-bold text-slate-500 uppercase tracking-wider">Total Anggaran Disetujui</p>
                    <p class="text-xl font-extrabold text-slate-900 mt-0.5">{{ formatRupiah(stats.totalAnggaran) }}</p>
                </div>
                <p class="text-[11px] text-slate-400 font-medium">
                    Total akumulasi dari seluruh item yang disetujui pada pengusulan ini
                </p>
            </div>
        </div>

        <!-- Program & Items Section -->
        <div class="space-y-4">
            <!-- Header Bar with Toggle All -->
            <div class="flex items-center justify-between pb-1 flex-wrap gap-2">
                <div class="flex items-center gap-2">
                    <h3 class="text-sm font-bold text-slate-800">Daftar Program &amp; Rincian Usulan</h3>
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

            <div v-for="(prog, pIdx) in submission.programs" :key="prog.id"
                 class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden transition-all">
                <!-- Program Header (Clickable to Toggle) -->
                <div class="px-5 py-3.5 bg-slate-50/70 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 cursor-pointer select-none hover:bg-slate-100/70 transition-colors"
                     :class="{ 'border-b border-slate-100': isProgramOpen(prog.id) }"
                     @click="toggleProgram(prog.id)">
                    <div class="flex items-center gap-2.5">
                        <span class="w-6 h-6 rounded-lg bg-emerald-500 text-white font-bold text-xs flex items-center justify-center">
                            {{ pIdx + 1 }}
                        </span>
                        <h3 class="text-sm font-bold text-slate-900">
                            {{ prog.nama_program }}
                        </h3>
                    </div>
                    <div class="flex items-center gap-3 text-xs text-slate-500">
                        <span class="bg-slate-200/60 px-2 py-0.5 rounded-md font-medium">{{ prog.items?.length || 0 }} Item</span>
                        <span class="text-slate-300">•</span>
                        <span class="font-bold text-slate-800">
                            Subtotal: {{ formatRupiah(prog.items?.filter(i => i.keputusan === 'disetujui' || i.keputusan === 'disetujui_dengan_catatan').reduce((sum, i) => sum + ((parseFloat(i.harga_satuan) || 0) * (i.volume || 1)), 0)) }}
                        </span>
                        <button type="button"
                                @click.stop="toggleProgram(prog.id)"
                                class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-[11px] font-semibold transition shadow-2xs cursor-pointer ml-1"
                                :title="isProgramOpen(prog.id) ? 'Tutup rincian usulan kegiatan ini' : 'Buka rincian usulan kegiatan ini'">
                            <ChevronUp v-if="isProgramOpen(prog.id)" class="w-3.5 h-3.5 text-slate-500" />
                            <ChevronDown v-else class="w-3.5 h-3.5 text-slate-500" />
                            <span>{{ isProgramOpen(prog.id) ? 'Tutup Rincian' : 'Buka Rincian' }}</span>
                        </button>
                    </div>
                </div>

                <!-- Items Table -->
                <div v-show="isProgramOpen(prog.id)" class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead>
                            <tr class="bg-white border-b border-slate-100 text-[11px] font-semibold text-slate-500 uppercase tracking-wider">
                                <th class="py-3 px-4 w-10 text-center">No</th>
                                <th class="py-3 px-4">Kebutuhan &amp; Spesifikasi</th>
                                <th class="py-3 px-4 text-center">Volume</th>
                                <th class="py-3 px-4 text-center">Keputusan</th>
                                <th class="py-3 px-4 text-right">Harga Satuan</th>
                                <th class="py-3 px-4 text-right">Total Harga</th>
                                <th class="py-3 px-4">Tindak Lanjut / Catatan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-if="!prog.items || prog.items.length === 0">
                                <td colspan="7" class="py-6 text-center text-slate-400 text-xs">
                                    Belum ada rincian item dalam program ini.
                                </td>
                            </tr>
                            <tr v-for="(item, iIdx) in prog.items" :key="item.id" 
                                :class="item.keputusan === 'ditolak' ? 'bg-rose-50/20' : 'hover:bg-slate-50/60'"
                                class="transition-colors">
                                <td class="py-3 px-4 text-center text-slate-400 font-medium">
                                    {{ iIdx + 1 }}
                                </td>
                                <td class="py-3 px-4 max-w-xs">
                                    <p class="font-bold text-slate-800">{{ item.kebutuhan }}</p>
                                    <p v-if="item.spesifikasi" class="text-[11px] text-slate-500 mt-0.5 leading-relaxed">
                                        {{ item.spesifikasi }}
                                    </p>
                                    <div v-if="item.analisis_penggunaan" class="mt-1 text-[11px] text-amber-800 bg-amber-50 px-2 py-0.5 rounded border border-amber-200/60">
                                        <strong>Analisis:</strong> {{ item.analisis_penggunaan }}
                                    </div>
                                </td>
                                <td class="py-3 px-4 text-center whitespace-nowrap">
                                    <span class="font-bold text-slate-800">{{ item.volume }}</span>
                                    <span class="text-slate-400 ml-1">{{ item.satuan }}</span>
                                    <span v-if="item.volume_usulan !== null && (item.volume_usulan != item.volume || (item.satuan_usulan && item.satuan_usulan !== item.satuan))"
                                          class="block text-[10px] text-amber-700 mt-0.5">
                                        Usulan: {{ item.volume_usulan }} {{ item.satuan_usulan || item.satuan }}
                                    </span>
                                </td>
                                <td class="py-3 px-4 text-center whitespace-nowrap">
                                    <span v-if="item.keputusan === 'disetujui'" 
                                          class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        <CheckCircle2 class="w-3.5 h-3.5 text-emerald-600" />
                                        Disetujui
                                    </span>
                                    <span v-else-if="item.keputusan === 'disetujui_dengan_catatan'" 
                                          class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-blue-50 text-blue-700 border border-blue-200">
                                        <CheckCircle2 class="w-3.5 h-3.5 text-blue-600" />
                                        Disetujui dg Catatan
                                    </span>
                                    <span v-else-if="item.keputusan === 'belum_disetujui' || item.keputusan === 'ditolak'" 
                                          class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-rose-50 text-rose-700 border border-rose-200">
                                        <XCircle class="w-3.5 h-3.5 text-rose-600" />
                                        Belum Disetujui
                                    </span>
                                    <span v-else class="text-slate-400 text-xs">
                                        -
                                    </span>
                                </td>
                                <td class="py-3 px-4 text-right font-medium text-slate-700 whitespace-nowrap">
                                    {{ (item.keputusan === 'disetujui' || item.keputusan === 'disetujui_dengan_catatan') ? formatRupiah(item.harga_satuan) : '-' }}
                                </td>
                                <td class="py-3 px-4 text-right font-bold text-slate-900 whitespace-nowrap">
                                    {{ (item.keputusan === 'disetujui' || item.keputusan === 'disetujui_dengan_catatan') ? formatRupiah((item.harga_satuan || 0) * (item.volume || 1)) : '-' }}
                                </td>
                                <td class="py-3 px-4 text-xs text-slate-700">
                                    {{ item.catatan || item.catatan_penolakan || '-' }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

    </AuthenticatedLayout>
</template>

