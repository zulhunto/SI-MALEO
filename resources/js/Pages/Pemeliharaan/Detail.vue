<script setup>
import { ref } from 'vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { ArrowLeft, Edit, Wrench, Building2, Calendar, DollarSign, CheckCircle2, Clock, AlertTriangle, User, Eye } from 'lucide-vue-next';
import ImageLightboxModal from '@/Components/ImageLightboxModal.vue';

const props = defineProps({
    detail: { type: Object, required: true }
});

const lightboxState = ref({
    show: false,
    images: [],
    initialIndex: 0,
    title: 'Foto Bukti Kerusakan'
});

const openLightbox = (images, initialIndex = 0, title = 'Foto Bukti Kerusakan') => {
    lightboxState.value = {
        show: true,
        images: Array.isArray(images) ? images : [images],
        initialIndex,
        title
    };
};

const formatRupiah = (val) => {
    return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(val || 0);
};

const statusColors = {
    'dijadwalkan': { bg: '#eff6ff', color: '#1d4ed8', border: '#bfdbfe', label: 'Dijadwalkan' },
    'berlangsung':  { bg: '#fefce8', color: '#a16207', border: '#fef08a', label: 'Sedang Berlangsung' },
    'selesai':      { bg: '#f0fdf4', color: '#15803d', border: '#bbf7d0', label: 'Selesai' },
    'dibatalkan':   { bg: '#fff1f2', color: '#be123c', border: '#fecdd3', label: 'Dibatalkan' },
};
</script>

<template>
    <Head :title="`Detail Pemeliharaan - ${detail.kode_pemeliharaan}`" />
    <AuthenticatedLayout page-title="Detail Pemeliharaan">
        <!-- Header -->
        <div class="flex items-center justify-between mb-6 flex-wrap gap-4">
            <div class="flex items-center gap-3">
                <Link href="/pemeliharaan" class="w-9 h-9 rounded-xl bg-white border border-slate-200 flex items-center justify-center text-slate-600 hover:bg-slate-50 transition shadow-sm">
                    <ArrowLeft class="w-4 h-4" />
                </Link>
                <div>
                    <div class="flex items-center gap-2">
                        <h2 class="text-xl font-bold text-slate-900">{{ detail.kode_pemeliharaan }}</h2>
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold border"
                            :style="`background:${statusColors[detail.status]?.bg || '#f1f5f9'}; color:${statusColors[detail.status]?.color || '#475569'}; border-color:${statusColors[detail.status]?.border || '#e2e8f0'};`">
                            {{ statusColors[detail.status]?.label || detail.status }}
                        </span>
                    </div>
                    <p class="text-xs text-slate-500 mt-0.5">Informasi detail agenda pemeliharaan dan perbaikan aset/ruangan.</p>
                </div>
            </div>

            <Link :href="`/pemeliharaan/${detail.id}/edit`"
                class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-slate-900 text-white text-xs font-semibold hover:bg-slate-800 transition shadow-sm">
                <Edit class="w-3.5 h-3.5" />
                Perbarui Status / Edit
            </Link>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Left 2 Cols: Main Info -->
            <div class="lg:col-span-2 space-y-6">
                <!-- Deskripsi Pekerjaan Card -->
                <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm">
                    <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider mb-4 flex items-center gap-2">
                        <Wrench class="w-4 h-4 text-emerald-600" />
                        Deskripsi Pekerjaan
                    </h3>
                    <p class="text-sm text-slate-700 leading-relaxed bg-slate-50 p-4 rounded-xl border border-slate-100 whitespace-pre-line">
                        {{ detail.deskripsi_pekerjaan }}
                    </p>

                    <div class="mt-6 pt-6 border-t border-slate-100 grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <span class="text-xs text-slate-400 font-medium block">Hasil Pemeliharaan:</span>
                            <p class="text-sm font-semibold text-slate-800 mt-1">{{ detail.hasil_pemeliharaan || 'Belum ada catatan hasil' }}</p>
                        </div>
                        <div>
                            <span class="text-xs text-slate-400 font-medium block">Kondisi Setelah Tindakan:</span>
                            <span class="inline-block mt-1 px-2.5 py-1 rounded-lg text-xs font-semibold uppercase tracking-wider"
                                :class="detail.kondisi_setelah === 'baik' ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-slate-100 text-slate-700'">
                                {{ detail.kondisi_setelah || 'Belum Dievaluasi' }}
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Laporan Kerusakan Terkait (Jika Ada) -->
                <div v-if="detail.laporan_kerusakan" class="bg-amber-50/50 dark:bg-amber-950/20 rounded-2xl border border-amber-200 dark:border-amber-800/40 p-6 shadow-sm">
                    <h3 class="text-sm font-bold text-amber-900 dark:text-amber-400 uppercase tracking-wider mb-3 flex items-center gap-2">
                        <AlertTriangle class="w-4 h-4 text-amber-600 dark:text-amber-500" />
                        Berasal Dari Laporan Kerusakan
                    </h3>
                    <div class="grid grid-cols-2 gap-4 text-xs text-slate-600 dark:text-slate-400 mb-2">
                        <div><strong class="text-slate-800 dark:text-slate-200">Kode Laporan:</strong> {{ detail.laporan_kerusakan.kode }}</div>
                        <div><strong class="text-slate-800 dark:text-slate-200">Pelapor:</strong> {{ detail.laporan_kerusakan.pelapor }}</div>
                    </div>
                    <p class="text-xs text-slate-600 dark:text-slate-300 bg-white/80 dark:bg-[#162032]/80 p-3 rounded-lg border border-amber-100 dark:border-amber-900/40 italic">
                        "{{ detail.laporan_kerusakan.deskripsi }}"
                    </p>

                    <!-- Foto Kerusakan Terlampir -->
                    <div v-if="detail.laporan_kerusakan.foto_urls && detail.laporan_kerusakan.foto_urls.length > 0" class="mt-3">
                        <span class="text-[11px] font-bold text-amber-900 block mb-1.5">Foto Bukti Kerusakan dari Pelapor:</span>
                        <div class="grid grid-cols-2 sm:grid-cols-3 gap-2">
                            <button 
                                v-for="(url, idx) in detail.laporan_kerusakan.foto_urls" 
                                :key="idx" 
                                type="button"
                                @click="openLightbox(detail.laporan_kerusakan.foto_urls, idx, 'Bukti Kerusakan: ' + detail.kode_pemeliharaan)"
                                class="group relative block aspect-video rounded-lg overflow-hidden border border-amber-200 hover:opacity-95 shadow-2xs cursor-pointer p-0 bg-slate-100 text-left"
                                title="Klik untuk melihat foto"
                            >
                                <img :src="url" alt="Foto Kerusakan" class="w-full h-full object-cover group-hover:scale-105 transition duration-300" />
                                <div class="absolute inset-0 bg-black/40 opacity-0 group-hover:opacity-100 transition flex items-center justify-center text-white text-[11px] font-semibold gap-1">
                                    <Eye class="w-3.5 h-3.5 text-emerald-400" /> Lihat
                                </div>
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right Col: Meta & Petugas -->
            <div class="space-y-6">
                <!-- Target Item Card -->
                <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm">
                    <h3 class="text-xs font-bold text-slate-400 uppercase tracking-wider mb-4 flex items-center gap-2">
                        <Building2 class="w-4 h-4 text-slate-600" />
                        Sasaran Pemeliharaan
                    </h3>
                    <div class="p-4 rounded-xl bg-slate-50 border border-slate-100">
                        <span class="text-[10px] uppercase font-bold tracking-wider px-2 py-0.5 rounded bg-slate-200 text-slate-700">
                            {{ detail.target_tipe === 'ruangan' ? 'Gedung / Ruangan' : 'Aset / Barang' }}
                        </span>
                        <h4 class="text-base font-bold text-slate-900 mt-2">{{ detail.nama_target }}</h4>
                        <p class="text-xs text-slate-500 font-mono mt-0.5">{{ detail.kode_target }}</p>
                        <p class="text-xs text-slate-500 mt-2 flex items-center gap-1">
                            <span class="text-slate-400">Lokasi:</span> {{ detail.lokasi }}
                        </p>
                    </div>
                </div>

                <!-- Finansial & Jadwal -->
                <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm space-y-4 text-xs">
                    <h3 class="font-bold text-slate-400 uppercase tracking-wider mb-2 flex items-center gap-2">
                        <Calendar class="w-4 h-4 text-slate-600" />
                        Jadwal & Anggaran
                    </h3>
                    <div class="flex justify-between items-center py-2 border-b border-slate-100">
                        <span class="text-slate-500">Tanggal Mulai:</span>
                        <span class="font-semibold text-slate-800">{{ detail.tanggal_mulai }}</span>
                    </div>
                    <div class="flex justify-between items-center py-2 border-b border-slate-100">
                        <span class="text-slate-500">Tanggal Selesai:</span>
                        <span class="font-semibold text-slate-800">{{ detail.tanggal_selesai }}</span>
                    </div>
                    <div class="flex justify-between items-center py-2 border-b border-slate-100">
                        <span class="text-slate-500">Jenis Pemeliharaan:</span>
                        <span class="font-semibold text-slate-800">{{ detail.jenis_pemeliharaan }}</span>
                    </div>
                    <div class="flex justify-between items-center py-2 border-b border-slate-100">
                        <span class="text-slate-500">Total Biaya:</span>
                        <span class="font-bold text-emerald-600 text-sm">{{ formatRupiah(detail.biaya) }}</span>
                    </div>
                    <div class="flex justify-between items-center py-2 border-b border-slate-100">
                        <span class="text-slate-500">Sumber Dana:</span>
                        <span class="font-semibold text-slate-800">{{ detail.sumber_dana }}</span>
                    </div>
                    <div class="flex justify-between items-center pt-2">
                        <span class="text-slate-500">Petugas / Teknisi:</span>
                        <span class="font-semibold text-slate-800 flex items-center gap-1">
                            <User class="w-3.5 h-3.5 text-slate-400" />
                            {{ detail.petugas }}
                        </span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Lightbox Modal -->
        <ImageLightboxModal 
            :show="lightboxState.show" 
            :images="lightboxState.images" 
            :initial-index="lightboxState.initialIndex" 
            :title="lightboxState.title" 
            @close="lightboxState.show = false" 
        />
    </AuthenticatedLayout>
</template>
