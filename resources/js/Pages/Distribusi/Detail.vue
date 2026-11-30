<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import Modal from '@/Components/Modal.vue';
import SignaturePad from '@/Components/SignaturePad.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { ref } from 'vue';
import { 
    ArrowLeft, 
    Printer, 
    Building2, 
    UserCheck, 
    Calendar, 
    Box, 
    CheckCircle2, 
    FileText, 
    ExternalLink, 
    Info, 
    ShieldCheck, 
    Clock, 
    Layers,
    PenTool
} from 'lucide-vue-next';
import { useToast } from '@/Composables/useToast';

const { addToast } = useToast();

const props = defineProps({
    distribusi: {
        type: Object,
        required: true
    }
});

const showTtdModal = ref(false);
const ttdValue = ref(props.distribusi.ttd_pihak_kedua || '');
const isSavingTtd = ref(false);

function openTtdModal() {
    ttdValue.value = props.distribusi.ttd_pihak_kedua || '';
    showTtdModal.value = true;
}

function closeTtdModal() {
    showTtdModal.value = false;
}

function submitTtd() {
    isSavingTtd.value = true;

    router.post(`/distribusi/${props.distribusi.id}/ttd`, {
        ttd_pihak_kedua: ttdValue.value
    }, {
        preserveScroll: true,
        onSuccess: () => {
            isSavingTtd.value = false;
            props.distribusi.ttd_pihak_kedua = ttdValue.value;
            closeTtdModal();
            addToast('Tanda tangan digital penerima berhasil disimpan!', 'success');
        },
        onError: () => {
            isSavingTtd.value = false;
            addToast('Gagal menyimpan tanda tangan digital.', 'error');
        }
    });
}

function handlePrintPreview() {
    let iframe = document.getElementById('print-bast-distribusi-detail-frame');
    if (!iframe) {
        iframe = document.createElement('iframe');
        iframe.id = 'print-bast-distribusi-detail-frame';
        iframe.setAttribute('style', 'position: fixed; right: 0; bottom: 0; width: 210mm; height: 297mm; border: 0; opacity: 0.01; pointer-events: none; z-index: -9999;');
        document.body.appendChild(iframe);
    }

    iframe.onload = () => {
        setTimeout(() => {
            try {
                iframe.contentWindow.focus();
                iframe.contentWindow.print();
            } catch (err) {
                console.error('Gagal mencetak BAST distribusi:', err);
            }
        }, 150);
    };

    iframe.src = `/distribusi/${props.distribusi.id}/print?t=${Date.now()}`;
}
</script>

<template>
    <Head :title="`Detail Distribusi - ${distribusi.kode_distribusi}`" />
    <AuthenticatedLayout page-title="Detail Distribusi Aset">
        
        <!-- Header Halaman -->
        <div class="flex items-center justify-between mb-6 flex-wrap gap-4">
            <div class="flex items-center gap-3">
                <Link href="/distribusi" 
                    class="w-10 h-10 rounded-xl border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] hover:bg-slate-50 dark:hover:bg-[#1f293d] flex items-center justify-center text-slate-600 dark:text-slate-300 no-underline transition-colors shadow-2xs shrink-0 cursor-pointer"
                    title="Kembali ke Daftar Distribusi">
                    <ArrowLeft class="w-4 h-4" />
                </Link>
                <div>
                    <div class="flex items-center gap-2.5 flex-wrap">
                        <h2 class="text-xl font-extrabold text-slate-900 dark:text-slate-100 m-0">
                            Detail Distribusi Aset
                        </h2>
                        <span class="font-mono text-xs font-bold text-slate-700 dark:text-slate-200 bg-slate-100 dark:bg-[#162032] border border-slate-200 dark:border-[#1f293d] px-2.5 py-0.5 rounded-lg">
                            {{ distribusi.kode_distribusi }}
                        </span>
                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-50 dark:bg-emerald-950/40 text-[#499a13] dark:text-emerald-400 border border-emerald-200 dark:border-emerald-800/50">
                            <CheckCircle2 class="w-3.5 h-3.5" />
                            Tercatat Resmi
                        </span>
                    </div>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-1 mb-0">
                        Dokumen Berita Acara Serah Terima (BAST) dan penempatan awal aset ke ruangan.
                    </p>
                </div>
            </div>

            <!-- Tombol Aksi Header -->
            <div class="flex items-center gap-2.5 flex-wrap">
                <button 
                    type="button" 
                    @click="openTtdModal"
                    class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl bg-blue-50 dark:bg-blue-950/40 text-blue-600 dark:text-blue-400 border border-blue-200 dark:border-blue-800/50 hover:bg-blue-100 dark:hover:bg-blue-900/60 font-bold text-xs transition-colors shadow-2xs cursor-pointer"
                >
                    <PenTool class="w-4 h-4" />
                    <span>{{ distribusi.ttd_pihak_kedua ? 'Ubah TTD Penerima' : 'Tanda Tangan Penerima' }}</span>
                </button>
                <button 
                    type="button" 
                    @click="handlePrintPreview"
                    class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 text-[#499a13] border border-emerald-200 dark:border-emerald-800/50 hover:bg-emerald-100 dark:hover:bg-emerald-900/60 font-bold text-xs transition-colors shadow-2xs cursor-pointer"
                >
                    <Printer class="w-4 h-4" />
                    <span>Cetak BAST</span>
                </button>
            </div>
        </div>

        <!-- Grid Konten -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
            
            <!-- Kolom Utama (2 Kolom): Informasi BAST & Daftar Barang -->
            <div class="lg:col-span-2 space-y-6">
                
                <!-- Card 1: Pihak & Ruangan Serah Terima -->
                <div class="bg-white dark:bg-[#111827] rounded-2xl border border-slate-200 dark:border-[#1f293d] shadow-xs overflow-hidden transition-colors">
                    <div class="px-6 py-4 border-b border-slate-100 dark:border-[#1f293d] flex items-center justify-between flex-wrap gap-2">
                        <div class="flex items-center gap-2">
                            <Building2 class="w-4 h-4 text-[#499a13]" />
                            <h3 class="text-xs font-bold text-slate-700 dark:text-slate-200 uppercase tracking-wider m-0">
                                Informasi Penempatan & Para Pihak
                            </h3>
                        </div>
                        <span class="text-xs font-medium text-slate-500 dark:text-slate-400 flex items-center gap-1.5">
                            <Calendar class="w-3.5 h-3.5 text-slate-400" />
                            {{ distribusi.tanggal_formatted }}
                        </span>
                    </div>

                    <div class="p-6 grid grid-cols-1 md:grid-cols-2 gap-4">
                        
                        <!-- Pihak Pertama (Penyerah) -->
                        <div class="p-4 rounded-xl border border-slate-200/90 dark:border-[#1f293d] bg-slate-50/60 dark:bg-[#162032]/40">
                            <span class="text-[10px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-wider block mb-2">
                                Pihak Pertama (Yang Menyerahkan)
                            </span>
                            <div class="flex items-start gap-3">
                                <div class="w-9 h-9 rounded-lg bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800/50 flex items-center justify-center text-[#499a13] shrink-0">
                                    <ShieldCheck class="w-4 h-4" />
                                </div>
                                <div class="min-w-0">
                                    <h4 class="text-sm font-extrabold text-slate-900 dark:text-slate-100 m-0 truncate">
                                        Sendy Trias Nugraha, S.Kom
                                    </h4>
                                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5 mb-0">
                                        Wakil Kepala Sekolah Bidang Sarana dan Prasarana
                                    </p>
                                    <p class="text-[11px] font-mono text-slate-400 dark:text-slate-500 mt-1 mb-0">
                                        NIP. 198301042015021001
                                    </p>
                                </div>
                            </div>
                        </div>

                        <!-- Pihak Kedua (Penerima) -->
                        <div class="p-4 rounded-xl border border-slate-200/90 dark:border-[#1f293d] bg-slate-50/60 dark:bg-[#162032]/40">
                            <div class="flex items-center justify-between mb-2">
                                <span class="text-[10px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-wider block">
                                    Pihak Kedua (Yang Menerima)
                                </span>
                                <span v-if="distribusi.ttd_pihak_kedua" class="inline-flex items-center gap-1 text-[10px] font-bold text-emerald-700 dark:text-emerald-400 bg-emerald-50 dark:bg-emerald-950/50 border border-emerald-200 dark:border-emerald-800/50 px-2 py-0.5 rounded-full">
                                    <CheckCircle2 class="w-3 h-3 text-emerald-600" />
                                    Sudah TTD Digital
                                </span>
                                <span v-else class="inline-flex items-center gap-1 text-[10px] font-bold text-amber-700 dark:text-amber-400 bg-amber-50 dark:bg-amber-950/50 border border-amber-200 dark:border-amber-800/50 px-2 py-0.5 rounded-full">
                                    <PenTool class="w-3 h-3 text-amber-600" />
                                    Belum TTD
                                </span>
                            </div>
                            <div class="flex items-start gap-3">
                                <div class="w-9 h-9 rounded-lg bg-blue-50 dark:bg-blue-950/40 border border-blue-200 dark:border-blue-800/50 flex items-center justify-center text-blue-600 dark:text-blue-400 shrink-0">
                                    <UserCheck class="w-4 h-4" />
                                </div>
                                <div class="min-w-0 flex-1">
                                    <h4 class="text-sm font-extrabold text-slate-900 dark:text-slate-100 m-0 truncate">
                                        {{ distribusi.nama_pihak_kedua }}
                                    </h4>
                                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5 mb-0">
                                        {{ distribusi.jabatan_pihak_kedua }}
                                    </p>
                                    <p class="text-[11px] font-semibold text-emerald-600 dark:text-emerald-400 mt-1 mb-0 flex items-center gap-1">
                                        <Building2 class="w-3 h-3" />
                                        {{ distribusi.ruangan_tujuan ? distribusi.ruangan_tujuan.nama_ruangan : '' }}
                                    </p>

                                    <!-- TTD Preview jika ada -->
                                    <div v-if="distribusi.ttd_pihak_kedua" class="mt-3 p-2 bg-white dark:bg-[#111827] rounded-lg border border-slate-200 dark:border-[#1f293d] inline-block">
                                        <p class="text-[10px] text-slate-400 dark:text-slate-500 mb-1">Paraf Digital:</p>
                                        <img :src="distribusi.ttd_pihak_kedua" alt="TTD Penerima" class="h-10 max-w-[140px] object-contain dark:invert" />
                                    </div>
                                    <div v-else class="mt-2.5">
                                        <button 
                                            type="button" 
                                            @click="openTtdModal"
                                            class="inline-flex items-center gap-1.5 text-xs text-blue-600 dark:text-blue-400 hover:underline font-semibold cursor-pointer"
                                        >
                                            <PenTool class="w-3 h-3" />
                                            Tanda Tangani Sekarang
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>

                    </div>
                </div>

                <!-- Card 2: Daftar Item Barang yang Didistribusikan -->
                <div class="bg-white dark:bg-[#111827] rounded-2xl border border-slate-200 dark:border-[#1f293d] shadow-xs overflow-hidden transition-colors">
                    <div class="px-6 py-4 border-b border-slate-100 dark:border-[#1f293d] flex items-center justify-between flex-wrap gap-2">
                        <div class="flex items-center gap-2">
                            <Box class="w-4 h-4 text-[#499a13]" />
                            <h3 class="text-xs font-bold text-slate-700 dark:text-slate-200 uppercase tracking-wider m-0">
                                Daftar Item Aset yang Didistribusikan
                            </h3>
                        </div>
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-lg text-xs font-bold bg-slate-100 dark:bg-[#162032] text-slate-700 dark:text-slate-300 border border-slate-200 dark:border-[#1f293d]">
                            {{ distribusi.total_macam }} Macam • {{ distribusi.total_unit }} Unit
                        </span>
                    </div>

                    <!-- Tabel Item -->
                    <div class="overflow-x-auto">
                        <table class="w-full border-collapse text-left text-xs">
                            <thead>
                                <tr class="bg-slate-50/70 dark:bg-[#162032] border-b border-slate-200 dark:border-[#1f293d] text-slate-500 dark:text-slate-400">
                                    <th class="py-3 px-4 text-center font-bold w-12">NO</th>
                                    <th class="py-3 px-4 font-bold">KODE ASET</th>
                                    <th class="py-3 px-4 font-bold">NAMA BARANG / ASET</th>
                                    <th class="py-3 px-4 font-bold text-center">KONDISI</th>
                                    <th class="py-3 px-4 font-bold text-center">JUMLAH</th>
                                    <th class="py-3 px-4 text-right font-bold w-20">AKSI</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="item in distribusi.items" :key="item.id" 
                                    class="border-b border-slate-100 dark:border-[#1f293d] hover:bg-slate-50/80 dark:hover:bg-[#162032]/60 transition-colors">
                                    <td class="py-3.5 px-4 text-center text-slate-400 dark:text-slate-500 font-mono">
                                        {{ item.no }}
                                    </td>
                                    <td class="py-3.5 px-4 font-mono font-semibold text-slate-700 dark:text-slate-300">
                                        {{ item.kode_aset }}
                                    </td>
                                    <td class="py-3.5 px-4">
                                        <p class="font-bold text-slate-900 dark:text-slate-100 m-0">{{ item.nama_aset }}</p>
                                        <p v-if="item.merek_tipe && item.merek_tipe !== '-'" class="text-[11px] text-slate-400 dark:text-slate-500 m-0 mt-0.5">
                                            {{ item.merek_tipe }}
                                        </p>
                                    </td>
                                    <td class="py-3.5 px-4 text-center">
                                        <span class="inline-flex px-2 py-0.5 rounded-md text-[11px] font-semibold bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-800/50">
                                            {{ item.kondisi_barang }}
                                        </span>
                                    </td>
                                    <td class="py-3.5 px-4 text-center font-extrabold text-slate-900 dark:text-slate-100">
                                        {{ item.jumlah }} unit
                                    </td>
                                    <td class="py-3.5 px-4 text-right">
                                        <Link 
                                            v-if="item.aset_id"
                                            :href="`/inventaris/${item.aset_id}`" 
                                            title="Lihat Data Aset"
                                            class="inline-flex items-center justify-center w-7 h-7 rounded-lg bg-slate-100 dark:bg-[#162032] hover:bg-slate-200 dark:hover:bg-[#1e293b] text-slate-600 dark:text-slate-300 border border-slate-200 dark:border-[#1f293d] transition-colors"
                                        >
                                            <ExternalLink class="w-3.5 h-3.5" />
                                        </Link>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <!-- Footer Total Tabel -->
                    <div class="px-6 py-3 bg-slate-50/50 dark:bg-[#162032]/30 border-t border-slate-100 dark:border-[#1f293d] flex items-center justify-between text-xs">
                        <span class="text-slate-500">Total Keseluruhan Barang</span>
                        <span class="font-extrabold text-slate-900 dark:text-slate-100">
                            {{ distribusi.total_unit }} Unit ({{ distribusi.total_macam }} Macam Item)
                        </span>
                    </div>
                </div>

            </div>

            <!-- Kolom Kanan (1 Kolom): Ringkasan Dokumen BAST & Info Pencatatan -->
            <div class="space-y-6">
                
                <!-- Ringkasan Dokumen BAST -->
                <div class="bg-white dark:bg-[#111827] rounded-2xl border border-slate-200 dark:border-[#1f293d] p-5 shadow-xs space-y-4 transition-colors">
                    <div class="flex items-center gap-2">
                        <FileText class="w-4 h-4 text-[#499a13]" />
                        <h4 class="text-xs font-bold text-slate-700 dark:text-slate-200 uppercase tracking-wider m-0">
                            Dokumen Berita Acara
                        </h4>
                    </div>

                    <div class="space-y-3 text-xs">
                        <div class="flex justify-between items-center py-2 border-b border-slate-100 dark:border-[#1f293d]">
                            <span class="text-slate-400">Nomor BAST</span>
                            <span class="font-mono font-bold text-slate-800 dark:text-slate-100">{{ distribusi.kode_distribusi }}</span>
                        </div>
                        <div class="flex justify-between items-center py-2 border-b border-slate-100 dark:border-[#1f293d]">
                            <span class="text-slate-400">Tanggal Serah Terima</span>
                            <span class="font-semibold text-slate-700 dark:text-slate-300">{{ distribusi.tanggal_distribusi }}</span>
                        </div>
                        <div class="flex justify-between items-center py-2 border-b border-slate-100 dark:border-[#1f293d]">
                            <span class="text-slate-400">Ruangan Tujuan</span>
                            <span class="font-bold text-slate-800 dark:text-slate-200">{{ distribusi.ruangan_tujuan.nama_ruangan }}</span>
                        </div>
                        <div class="flex justify-between items-center py-2 border-b border-slate-100 dark:border-[#1f293d]">
                            <span class="text-slate-400">Dicatat Oleh</span>
                            <span class="font-semibold text-slate-700 dark:text-slate-300">{{ distribusi.dicatat_oleh ? distribusi.dicatat_oleh.name : 'Petugas' }}</span>
                        </div>
                        <div class="flex justify-between items-center py-2">
                            <span class="text-slate-400">Waktu Rekam Sistem</span>
                            <span class="font-mono text-[11px] text-slate-500">{{ distribusi.created_at }}</span>
                        </div>
                    </div>

                    <!-- Shortcut Aksi Dokumen -->
                    <div class="pt-3 border-t border-slate-100 dark:border-[#1f293d]">
                        <button 
                            type="button" 
                            @click="handlePrintPreview"
                            class="w-full py-2.5 px-3 rounded-xl bg-[#499a13] hover:bg-[#3d8210] text-white font-bold text-xs flex items-center justify-center gap-2 shadow-sm transition cursor-pointer"
                        >
                            <Printer class="w-4 h-4" />
                            <span>Cetak BAST (Print Preview)</span>
                        </button>
                    </div>
                </div>

                <!-- Info Tata Kelola -->
                <div class="p-4 rounded-2xl border border-blue-200 dark:border-blue-900/60 bg-blue-50/60 dark:bg-blue-950/20 text-xs flex items-start gap-3">
                    <Info class="w-4 h-4 text-blue-600 dark:text-blue-400 shrink-0 mt-0.5" />
                    <p class="m-0 text-[11px] text-blue-700 dark:text-blue-300 leading-relaxed">
                        Data penempatan aset ini telah disinkronkan ke master inventaris ruangan sekolah. Status dan fisik aset kini sepenuhnya berada di bawah pengawasan penanggung jawab ruangan.
                    </p>
                </div>

            </div>

        </div>

        <!-- MODAL TANDA TANGAN DIGITAL PENERIMA -->
        <Modal :show="showTtdModal" @close="closeTtdModal" max-width="md">
            <div class="p-4 px-6 border-b border-slate-100 dark:border-[#1f293d] flex items-center justify-between bg-white dark:bg-[#111827]">
                <div class="flex items-center gap-2.5">
                    <div class="w-9 h-9 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 flex items-center justify-center text-[#499a13]">
                        <PenTool class="w-4 h-4" />
                    </div>
                    <div>
                        <h3 class="text-sm font-extrabold text-slate-900 dark:text-slate-100 m-0">Tanda Tangan Digital Penerima</h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400 m-0">BAST Distribusi: {{ distribusi.kode_distribusi }}</p>
                    </div>
                </div>
                <button @click="closeTtdModal" class="text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 p-1 rounded-lg transition cursor-pointer">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" /></svg>
                </button>
            </div>

            <div class="p-5 bg-slate-50 dark:bg-[#162032]">
                <div class="mb-3.5 p-3 rounded-xl bg-white dark:bg-[#111827] border border-slate-200 dark:border-[#1f293d] text-xs text-slate-700 dark:text-slate-300 space-y-1.5 shadow-2xs">
                    <div class="flex items-center justify-between">
                        <span class="text-slate-400">Penerima (Pihak Kedua):</span>
                        <strong class="text-slate-900 dark:text-slate-100 text-[13px]">{{ distribusi.nama_pihak_kedua }}</strong>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-slate-400">Jabatan:</span>
                        <span>{{ distribusi.jabatan_pihak_kedua }}</span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-slate-400">Ruangan Tujuan:</span>
                        <span class="font-semibold text-emerald-700 dark:text-emerald-400">{{ distribusi.ruangan_tujuan ? distribusi.ruangan_tujuan.nama_ruangan : '' }}</span>
                    </div>
                </div>

                <SignaturePad
                    v-model="ttdValue"
                    :height="160"
                    placeholder="Tanda tangani di sini (Layar Sentuh / Stylus / Mouse)..."
                />
            </div>

            <div class="p-4 px-6 bg-white dark:bg-[#111827] border-t border-slate-100 dark:border-[#1f293d] flex justify-end items-center gap-2.5">
                <button
                    type="button"
                    @click="closeTtdModal"
                    class="px-4 py-2 rounded-xl border border-slate-200 dark:border-[#1f293d] text-xs font-bold text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-[#1e293b] transition cursor-pointer"
                >
                    Batal
                </button>
                <button
                    type="button"
                    @click="submitTtd"
                    :disabled="isSavingTtd"
                    class="px-5 py-2 rounded-xl bg-[#499a13] hover:bg-[#3d8210] text-xs font-bold text-white shadow-sm transition disabled:opacity-50 cursor-pointer flex items-center gap-2"
                >
                    <span v-if="isSavingTtd">Menyimpan...</span>
                    <span v-else>Simpan TTD Digital</span>
                </button>
            </div>
        </Modal>

    </AuthenticatedLayout>
</template>

