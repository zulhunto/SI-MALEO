<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { 
    FileText, 
    Calendar,
    ArrowRight
} from 'lucide-vue-next';

defineProps({
    periodes: {
        type: Array,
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
</script>

<template>
    <Head title="Kertas Kerja RKA" />

    <AuthenticatedLayout page-title="Kertas Kerja RKA">

        <!-- Header -->
        <div class="flex items-center justify-between mb-6 flex-wrap gap-3 no-print">
            <div>
                <h2 class="text-xl font-extrabold text-slate-800 dark:text-slate-100 mb-0.5">Kertas Kerja RKA</h2>
                <p class="text-xs text-slate-500 dark:text-slate-400 m-0">Kelola penyusunan anggaran belanja sekolah berdasarkan RKA yang telah disetujui Waka Sarpras.</p>
            </div>
        </div>

        <div v-if="periodes.length === 0" class="bg-white dark:bg-[#111827] rounded-2xl border border-slate-200/80 dark:border-[#1f293d] shadow-xs p-12 text-center transition-colors">
            <div class="w-16 h-16 bg-slate-100 dark:bg-[#162032] rounded-full flex items-center justify-center mx-auto mb-4 text-slate-400 dark:text-slate-500">
                <FileText class="w-8 h-8" />
            </div>
            <h3 class="text-base font-bold text-slate-800 dark:text-slate-100 mb-1 m-0">Belum Ada Kertas Kerja</h3>
            <p class="text-xs text-slate-500 dark:text-slate-400 m-0">Belum ada periode RKA yang telah ditutup oleh Waka Sarpras.</p>
        </div>

        <div v-else class="grid gap-6 md:grid-cols-2 lg:grid-cols-3">
            <div v-for="periode in periodes" :key="periode.id" 
                class="bg-white dark:bg-[#111827] rounded-2xl border border-slate-200/80 dark:border-[#1f293d] shadow-xs overflow-hidden flex flex-col hover:shadow-md transition-all group">
                <div class="p-5 sm:p-6 border-b border-slate-100 dark:border-[#1f293d]">
                    <div class="flex items-start justify-between gap-3 mb-4">
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="w-10 h-10 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-100/80 dark:border-emerald-800/40 text-[#499a13] dark:text-emerald-400 flex items-center justify-center shrink-0">
                                <Calendar class="w-5 h-5" />
                            </div>
                            <div class="min-w-0">
                                <h3 class="font-bold text-slate-800 dark:text-slate-100 text-sm sm:text-base m-0 truncate">{{ periode.nama_periode }}</h3>
                                <p class="text-xs text-slate-500 dark:text-slate-400 font-medium m-0">Tahun Anggaran {{ periode.tahun_anggaran }}</p>
                            </div>
                        </div>
                        <!-- Status Badge -->
                        <span v-if="periode.total_pengajuan === 0" class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-400 dark:text-slate-500 shrink-0">
                            <span class="w-1.5 h-1.5 rounded-full bg-slate-300 dark:bg-slate-600"></span>
                            Belum Ada Usulan
                        </span>
                        <span v-else-if="periode.is_finalized" class="inline-flex items-center gap-1.5 text-xs font-semibold text-emerald-600 dark:text-emerald-400 shrink-0">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                            Semua Selesai
                        </span>
                        <span v-else-if="periode.status_finalisasi === 'sebagian'" class="inline-flex items-center gap-1.5 text-xs font-semibold text-sky-600 dark:text-sky-400 shrink-0">
                            <span class="w-1.5 h-1.5 rounded-full bg-sky-500"></span>
                            {{ periode.total_finalized }}/{{ periode.total_pengajuan }} Unit
                        </span>
                        <span v-else class="inline-flex items-center gap-1.5 text-xs font-semibold text-amber-600 dark:text-amber-400 shrink-0">
                            <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                            Perlu Finalisasi
                        </span>
                    </div>
                    
                    <div class="flex flex-col gap-2.5">
                        <div class="flex justify-between items-center text-xs">
                            <span class="text-slate-500 dark:text-slate-400">Progres Unit Pengusul</span>
                            <span class="font-semibold text-slate-700 dark:text-slate-200">{{ periode.total_finalized }} / {{ periode.total_pengajuan }} Selesai</span>
                        </div>
                        <div class="flex justify-between items-center text-xs">
                            <span class="text-slate-500 dark:text-slate-400">Total Item Disetujui</span>
                            <span class="font-semibold text-slate-700 dark:text-slate-200">{{ periode.total_item }} Item</span>
                        </div>
                        <div class="flex justify-between items-center text-xs">
                            <span class="text-slate-500 dark:text-slate-400">Estimasi Usulan Waka</span>
                            <span class="font-semibold text-indigo-600 dark:text-indigo-400">{{ formatRupiah(periode.total_anggaran) }}</span>
                        </div>
                        <div class="flex justify-between items-center text-xs pt-2.5 border-t border-slate-100 dark:border-[#1f293d]">
                            <span class="text-slate-600 dark:text-slate-400 font-medium">Nilai Kertas Kerja</span>
                            <span class="font-bold text-[#499a13] dark:text-emerald-400 text-sm">{{ formatRupiah(periode.anggaran_jumlah) }}</span>
                        </div>
                    </div>
                </div>
                <div class="p-4 bg-slate-50/60 dark:bg-[#162032]/60 mt-auto">
                    <Link 
                        :href="route('operator.rka.unitList', periode.id)" 
                        class="w-full flex items-center justify-center gap-2 py-2.5 px-4 bg-white dark:bg-[#111827] border border-slate-200/80 dark:border-[#1f293d] hover:border-[#499a13] dark:hover:border-[#499a13] text-slate-700 dark:text-slate-200 hover:text-[#499a13] dark:hover:text-emerald-400 rounded-xl font-semibold text-xs no-underline transition-colors group/btn"
                    >
                        Kelola Kertas Kerja Unit
                        <ArrowRight class="w-4 h-4 transition-transform group-hover/btn:translate-x-1" />
                    </Link>
                </div>
            </div>
        </div>

    </AuthenticatedLayout>
</template>
