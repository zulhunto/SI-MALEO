<script setup>
import { ref, computed } from 'vue';
import { Head, useForm, Link } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { 
    Archive, 
    Trash2, 
    X, 
    Search, 
    FileText, 
    Clock, 
    Check, 
    AlertTriangle, 
    MapPin, 
    Calendar, 
    User, 
    Tag,
    Coins,
    ShieldAlert
} from 'lucide-vue-next';
import { showConfirm, showSuccess, showError } from '@/Utils/alert';

const props = defineProps({
    penghapusan: Array,
    kandidatAset: Array,
});

// State Tab (Default ke 'pengajuan' jika ada data, atau 'kandidat')
const currentTab = ref(
    (props.penghapusan || []).some(item => item.status === 'menunggu') ? 'pengajuan' : 'kandidat'
);

// Pencarian per tab
const searchPengajuan = ref('');
const searchKandidat = ref('');
const searchArsip = ref('');

const arsipList = computed(() => (props.penghapusan || []).filter(item => item.status === 'disetujui' || item.status === 'ditolak'));
const pengajuanList = computed(() => (props.penghapusan || []).filter(item => item.status === 'menunggu'));

// Statistik Ringkas (Stat Cards)
const stats = computed(() => {
    const totalPengajuan = pengajuanList.value.length;
    const totalKandidat = (props.kandidatAset || []).length;
    const disetujuiCount = arsipList.value.filter(i => i.status === 'disetujui').length;
    const totalNilaiArsip = arsipList.value
        .filter(i => i.status === 'disetujui')
        .reduce((sum, item) => sum + (Number(item.aset_nilai) || 0), 0);

    return {
        pengajuan: totalPengajuan,
        kandidat: totalKandidat,
        disetujui: disetujuiCount,
        totalNilai: totalNilaiArsip,
    };
});

function formatRupiah(val) {
    const num = Number(val) || 0;
    if (num === 0) return 'Rp 0';
    return 'Rp ' + num.toLocaleString('id-ID');
}

function formatDate(val) {
    if (!val) return '-';
    try {
        const parts = val.split('-');
        if (parts.length === 3) {
            return `${parts[2]}/${parts[1]}/${parts[0]}`;
        }
        return val;
    } catch {
        return val;
    }
}

// Download Helper PWA-Safe (Menggunakan Hidden Iframe agar tidak membuka tab/jendela PWA baru)
function triggerDownload(url) {
    let iframe = document.getElementById('hidden-download-frame');
    if (!iframe) {
        iframe = document.createElement('iframe');
        iframe.id = 'hidden-download-frame';
        iframe.setAttribute('style', 'position:fixed;right:0;bottom:0;width:10px;height:10px;border:0;opacity:0.01;pointer-events:none;z-index:-9999;');
        document.body.appendChild(iframe);
    }
    iframe.src = url;
}

function handleExportPdf() {
    triggerDownload('/waka/penghapusan-aset/export');
}

function handleBastPdf(id) {
    triggerDownload(`/waka/penghapusan-aset/${id}/bast-pdf`);
}

// Filtered Lists
const filteredPengajuan = computed(() => {
    const query = searchPengajuan.value.toLowerCase().trim();
    if (!query) return pengajuanList.value;
    return pengajuanList.value.filter(item => {
        return (item.aset_nama || '').toLowerCase().includes(query) ||
               (item.aset_kode || '').toLowerCase().includes(query) ||
               (item.aset_lokasi || '').toLowerCase().includes(query) ||
               (item.alasan || '').toLowerCase().includes(query) ||
               (item.diajukan_oleh || '').toLowerCase().includes(query);
    });
});

const filteredKandidat = computed(() => {
    const query = searchKandidat.value.toLowerCase().trim();
    if (!query) return props.kandidatAset || [];
    return (props.kandidatAset || []).filter(item => {
        return (item.nama_aset || '').toLowerCase().includes(query) ||
               (item.kode_aset || '').toLowerCase().includes(query) ||
               (item.lokasi || '').toLowerCase().includes(query) ||
               (item.kategori || '').toLowerCase().includes(query);
    });
});

const filteredArsip = computed(() => {
    const query = searchArsip.value.toLowerCase().trim();
    if (!query) return arsipList.value;
    return arsipList.value.filter(item => {
        return (item.aset_nama || '').toLowerCase().includes(query) ||
               (item.aset_kode || '').toLowerCase().includes(query) ||
               (item.alasan || '').toLowerCase().includes(query) ||
               (item.aset_lokasi || '').toLowerCase().includes(query) ||
               (item.diproses_oleh || '').toLowerCase().includes(query);
    });
});

// Modal Penghapusan Langsung (dari tab Kandidat)
const showModal = ref(false);
const activeKandidat = ref(null);

const form = useForm({
    aset_id: '',
    alasan: '',
});

function openModal(aset) {
    activeKandidat.value = aset;
    form.aset_id = aset.id;
    form.alasan = 'Kondisi fisik telah rusak berat dan tidak ekonomis lagi untuk diperbaiki.';
    showModal.value = true;
}

function closeModal() {
    showModal.value = false;
    activeKandidat.value = null;
    form.reset();
}

function submitPenghapusan() {
    form.post('/waka/penghapusan-aset', {
        onSuccess: () => {
            closeModal();
            showSuccess('Berhasil', 'Aset berhasil dihapus dan diarsipkan.');
        },
        onError: () => {
            showError('Gagal', 'Terjadi kesalahan saat memproses penghapusan.');
        }
    });
}

async function processPengajuan(id, action) {
    const url = `/waka/penghapusan-aset/${id}/${action}`; // action = 'approve' atau 'reject'
    const text = action === 'approve' ? 'menyetujui' : 'menolak';
    
    const result = await showConfirm({
        title: 'Konfirmasi Penghapusan',
        text: `Apakah Anda yakin ingin ${text} pengajuan penghapusan aset ini?`,
        icon: 'warning',
        confirmText: `Ya, ${text}`,
        cancelText: 'Batal',
        confirmButtonColor: action === 'approve' ? '#499a13' : '#ef4444',
        isDanger: action !== 'approve',
    });

    if (result.isConfirmed) {
        useForm({}).post(url, {
            onSuccess: () => {
                showSuccess('Berhasil', `Pengajuan berhasil di${action === 'approve' ? 'setujui dan aset dipindahkan ke arsip final' : 'tolak'}.`);
            }
        });
    }
}
</script>

<template>
    <Head title="Modul Penghapusan Aset" />
    <AuthenticatedLayout page-title="Penghapusan Aset">
        
        <!-- Header Halaman (Standar MALEO) -->
        <div class="flex items-center justify-between mb-6 flex-wrap gap-3">
            <div>
                <h2 class="text-xl font-extrabold text-slate-900 dark:text-slate-100 mb-0.5">Penghapusan &amp; Arsip Aset</h2>
                <p class="text-[13px] text-slate-500 dark:text-slate-400">Kelola verifikasi usulan penghapusan, inventaris rusak berat, dan riwayat arsip final.</p>
            </div>
            
            <div class="flex items-center gap-2.5 flex-wrap">
                <!-- Tombol Export PDF Aman PWA -->
                <button 
                    type="button"
                    @click="handleExportPdf"
                    title="Export Laporan Rekapitulasi Arsip Penghapusan Aset ke PDF"
                    class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] hover:bg-slate-50 dark:hover:bg-[#1e293b] text-slate-700 dark:text-slate-200 font-semibold text-[13px] transition-colors shadow-2xs cursor-pointer"
                >
                    <FileText class="w-4 h-4 text-rose-500" />
                    <span>Export PDF Arsip</span>
                </button>
            </div>
        </div>

        <!-- 4 Kartu Statistik Ringkas -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3.5 mb-6">
            <div class="bg-white dark:bg-[#111827] rounded-xl p-4 border border-slate-100 dark:border-[#1f293d] shadow-sm transition-colors">
                <div class="flex items-center justify-between mb-2">
                    <p class="text-[11px] text-slate-400 dark:text-slate-500 font-semibold uppercase tracking-wider m-0">Pengajuan Masuk</p>
                    <div class="w-7 h-7 rounded-lg bg-amber-50 dark:bg-amber-950/40 flex items-center justify-center">
                        <Clock class="w-4 h-4 text-amber-600 dark:text-amber-400" />
                    </div>
                </div>
                <h3 class="text-xl font-black text-slate-900 dark:text-slate-100 m-0">{{ stats.pengajuan }}</h3>
                <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1 mb-0">Menunggu persetujuan waka</p>
            </div>

            <div class="bg-white dark:bg-[#111827] rounded-xl p-4 border border-slate-100 dark:border-[#1f293d] shadow-sm transition-colors">
                <div class="flex items-center justify-between mb-2">
                    <p class="text-[11px] text-slate-400 dark:text-slate-500 font-semibold uppercase tracking-wider m-0">Kandidat Rusak</p>
                    <div class="w-7 h-7 rounded-lg bg-rose-50 dark:bg-rose-950/40 flex items-center justify-center">
                        <ShieldAlert class="w-4 h-4 text-rose-600 dark:text-rose-400" />
                    </div>
                </div>
                <h3 class="text-xl font-black text-slate-900 dark:text-slate-100 m-0">{{ stats.kandidat }}</h3>
                <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1 mb-0">Kondisi fisik rusak berat</p>
            </div>

            <div class="bg-white dark:bg-[#111827] rounded-xl p-4 border border-slate-100 dark:border-[#1f293d] shadow-sm transition-colors">
                <div class="flex items-center justify-between mb-2">
                    <p class="text-[11px] text-slate-400 dark:text-slate-500 font-semibold uppercase tracking-wider m-0">Aset Dihapuskan</p>
                    <div class="w-7 h-7 rounded-lg bg-emerald-50 dark:bg-emerald-950/40 flex items-center justify-center">
                        <Archive class="w-4 h-4 text-[#499a13]" />
                    </div>
                </div>
                <h3 class="text-xl font-black text-slate-900 dark:text-slate-100 m-0">{{ stats.disetujui }}</h3>
                <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1 mb-0">Arsip resmi disetujui</p>
            </div>

            <div class="bg-white dark:bg-[#111827] rounded-xl p-4 border border-slate-100 dark:border-[#1f293d] shadow-sm transition-colors">
                <div class="flex items-center justify-between mb-2">
                    <p class="text-[11px] text-slate-400 dark:text-slate-500 font-semibold uppercase tracking-wider m-0">Total Nilai Hapus</p>
                    <div class="w-7 h-7 rounded-lg bg-blue-50 dark:bg-blue-950/40 flex items-center justify-center">
                        <Coins class="w-4 h-4 text-blue-600 dark:text-blue-400" />
                    </div>
                </div>
                <h3 class="text-xl font-black text-slate-900 dark:text-slate-100 m-0 truncate" :title="formatRupiah(stats.totalNilai)">
                    {{ formatRupiah(stats.totalNilai) }}
                </h3>
                <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1 mb-0">Akumulasi nilai perolehan</p>
            </div>
        </div>

        <!-- Navigasi Tab Modern (Pill Switcher) -->
        <div class="flex gap-1.5 p-1.5 bg-slate-100 dark:bg-[#162032] rounded-2xl w-fit mb-5 border border-slate-200/70 dark:border-[#1f293d] overflow-x-auto max-w-full">
            <!-- Tab 1: Pengajuan -->
            <button
                type="button"
                @click="currentTab = 'pengajuan'"
                :class="currentTab === 'pengajuan' 
                    ? 'bg-white dark:bg-[#111827] text-slate-900 dark:text-white shadow-xs font-bold' 
                    : 'text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-slate-200 font-semibold'"
                class="flex items-center gap-2 px-4 py-2 rounded-xl text-xs transition cursor-pointer border-0 whitespace-nowrap"
            >
                <Clock class="w-3.5 h-3.5" :class="currentTab === 'pengajuan' ? 'text-amber-500' : 'text-slate-400'" />
                <span>Pengajuan Masuk</span>
                <span :class="currentTab === 'pengajuan' ? 'bg-amber-100 dark:bg-amber-950/60 text-amber-700 dark:text-amber-400' : 'bg-slate-200 dark:bg-slate-800 text-slate-600 dark:text-slate-400'"
                    class="px-2 py-0.5 rounded-full text-[10px] font-extrabold">
                    {{ pengajuanList.length }}
                </span>
            </button>

            <!-- Tab 2: Kandidat Penghapusan -->
            <button
                type="button"
                @click="currentTab = 'kandidat'"
                :class="currentTab === 'kandidat' 
                    ? 'bg-white dark:bg-[#111827] text-slate-900 dark:text-white shadow-xs font-bold' 
                    : 'text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-slate-200 font-semibold'"
                class="flex items-center gap-2 px-4 py-2 rounded-xl text-xs transition cursor-pointer border-0 whitespace-nowrap"
            >
                <Trash2 class="w-3.5 h-3.5" :class="currentTab === 'kandidat' ? 'text-rose-500' : 'text-slate-400'" />
                <span>Kandidat Rusak Berat</span>
                <span :class="currentTab === 'kandidat' ? 'bg-rose-100 dark:bg-rose-950/60 text-rose-700 dark:text-rose-400' : 'bg-slate-200 dark:bg-slate-800 text-slate-600 dark:text-slate-400'"
                    class="px-2 py-0.5 rounded-full text-[10px] font-extrabold">
                    {{ (props.kandidatAset || []).length }}
                </span>
            </button>

            <!-- Tab 3: Arsip Final -->
            <button
                type="button"
                @click="currentTab = 'arsip'"
                :class="currentTab === 'arsip' 
                    ? 'bg-white dark:bg-[#111827] text-slate-900 dark:text-white shadow-xs font-bold' 
                    : 'text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-slate-200 font-semibold'"
                class="flex items-center gap-2 px-4 py-2 rounded-xl text-xs transition cursor-pointer border-0 whitespace-nowrap"
            >
                <Archive class="w-3.5 h-3.5" :class="currentTab === 'arsip' ? 'text-[#499a13]' : 'text-slate-400'" />
                <span>Arsip Final</span>
                <span :class="currentTab === 'arsip' ? 'bg-emerald-100 dark:bg-emerald-950/60 text-[#499a13]' : 'bg-slate-200 dark:bg-slate-800 text-slate-600 dark:text-slate-400'"
                    class="px-2 py-0.5 rounded-full text-[10px] font-extrabold">
                    {{ arsipList.length }}
                </span>
            </button>
        </div>

        <!-- =================== TAB 1: PENGAJUAN (Menunggu Persetujuan) =================== -->
        <div v-if="currentTab === 'pengajuan'" class="bg-white dark:bg-[#111827] rounded-2xl border border-slate-200 dark:border-[#1f293d] shadow-sm overflow-hidden transition-colors">
            <!-- Filter Bar -->
            <div class="p-4 sm:px-5 border-b border-slate-100 dark:border-[#1f293d] flex items-center justify-between flex-wrap gap-3">
                <div class="flex-1 max-w-[340px] relative">
                    <Search class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" />
                    <input 
                        v-model="searchPengajuan" 
                        type="text" 
                        placeholder="Cari nama aset, kode, pengusul..."
                        class="w-full py-2.5 pl-10 pr-3.5 rounded-lg border border-slate-200 dark:border-[#1f293d] bg-slate-50 dark:bg-[#162032] text-[13px] text-slate-800 dark:text-slate-100 placeholder-slate-400 dark:placeholder-slate-500 outline-none focus:border-[#499a13] dark:focus:border-[#499a13] transition-colors" 
                    />
                </div>
                <div class="text-xs text-slate-500 dark:text-slate-400 font-medium">
                    Menampilkan <span class="font-bold text-slate-900 dark:text-slate-200">{{ filteredPengajuan.length }}</span> usulan
                </div>
            </div>

            <!-- Data Table -->
            <div class="overflow-x-auto">
                <table class="w-full border-collapse text-left text-[13px]">
                    <thead>
                        <tr class="bg-slate-50 dark:bg-[#162032] border-b border-slate-200 dark:border-[#1f293d] text-slate-500 dark:text-slate-400">
                            <th class="p-3.5 px-5 text-xs font-bold tracking-wider uppercase whitespace-nowrap">KODE &amp; NAMA ASET</th>
                            <th class="p-3.5 px-5 text-xs font-bold tracking-wider uppercase whitespace-nowrap">LOKASI RUANGAN</th>
                            <th class="p-3.5 px-5 text-xs font-bold tracking-wider uppercase whitespace-nowrap">PENGUSUL &amp; TANGGAL</th>
                            <th class="p-3.5 px-5 text-xs font-bold tracking-wider uppercase">ALASAN PENGHAPUSAN</th>
                            <th class="p-3.5 px-5 text-xs font-bold tracking-wider uppercase whitespace-nowrap text-right">AKSI</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-[#1f293d]">
                        <tr v-for="item in filteredPengajuan" :key="item.id" class="hover:bg-slate-50 dark:hover:bg-[#162032]/70 transition-colors">
                            <td class="p-3.5 px-5 whitespace-nowrap">
                                <p class="font-bold text-slate-900 dark:text-slate-100 mb-0.5">{{ item.aset_nama }}</p>
                                <span class="font-mono text-[11px] text-slate-600 dark:text-slate-300 bg-slate-100 dark:bg-[#162032] px-2 py-0.5 rounded font-semibold border border-slate-200/60 dark:border-[#1f293d]">
                                    {{ item.aset_kode }}
                                </span>
                            </td>
                            <td class="p-3.5 px-5 whitespace-nowrap">
                                <div class="flex items-center gap-1.5 text-slate-700 dark:text-slate-300 font-medium">
                                    <MapPin class="w-3.5 h-3.5 text-slate-400 shrink-0" />
                                    <span>{{ item.aset_lokasi }}</span>
                                </div>
                            </td>
                            <td class="p-3.5 px-5 whitespace-nowrap">
                                <p class="text-xs font-semibold text-slate-900 dark:text-slate-100 mb-0.5">{{ item.diajukan_oleh }}</p>
                                <p class="text-[11px] text-slate-400 dark:text-slate-500 m-0 flex items-center gap-1">
                                    <Calendar class="w-3 h-3" />
                                    <span>{{ formatDate(item.tanggal_pengajuan) }}</span>
                                </p>
                            </td>
                            <td class="p-3.5 px-5">
                                <p class="text-xs text-slate-600 dark:text-slate-400 m-0 max-w-[280px] line-clamp-2" :title="item.alasan">
                                    "{{ item.alasan }}"
                                </p>
                            </td>
                            <td class="p-3.5 px-5 text-right whitespace-nowrap">
                                <div class="inline-flex items-center justify-end gap-2">
                                    <button 
                                        type="button"
                                        @click="processPengajuan(item.id, 'approve')"
                                        class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-[#499a13] hover:bg-[#3d8210] text-white text-xs font-bold border-0 cursor-pointer transition-colors shadow-2xs"
                                        title="Setujui dan hapus aset dari buku inventaris"
                                    >
                                        <Check class="w-3.5 h-3.5" />
                                        <span>Setujui</span>
                                    </button>
                                    <button 
                                        type="button"
                                        @click="processPengajuan(item.id, 'reject')"
                                        class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-white dark:bg-[#162032] hover:bg-slate-100 dark:hover:bg-[#1f293d] text-rose-600 dark:text-rose-400 border border-slate-200 dark:border-[#1f293d] text-xs font-semibold cursor-pointer transition-colors"
                                        title="Tolak usulan penghapusan"
                                    >
                                        <X class="w-3.5 h-3.5" />
                                        <span>Tolak</span>
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <tr v-if="filteredPengajuan.length === 0">
                            <td colspan="5" class="p-8 text-center text-slate-400 dark:text-slate-500 text-xs">
                                <Clock class="w-8 h-8 text-slate-300 dark:text-slate-600 mx-auto mb-2 stroke-[1.5]" />
                                Tidak ada pengajuan penghapusan yang sedang menunggu persetujuan.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- =================== TAB 2: KANDIDAT PENGHAPUSAN (Aset Rusak Berat) =================== -->
        <div v-if="currentTab === 'kandidat'" class="bg-white dark:bg-[#111827] rounded-2xl border border-slate-200 dark:border-[#1f293d] shadow-sm overflow-hidden transition-colors">
            <!-- Filter Bar -->
            <div class="p-4 sm:px-5 border-b border-slate-100 dark:border-[#1f293d] flex items-center justify-between flex-wrap gap-3">
                <div class="flex-1 max-w-[340px] relative">
                    <Search class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" />
                    <input 
                        v-model="searchKandidat" 
                        type="text" 
                        placeholder="Cari nama aset, kode, lokasi..."
                        class="w-full py-2.5 pl-10 pr-3.5 rounded-lg border border-slate-200 dark:border-[#1f293d] bg-slate-50 dark:bg-[#162032] text-[13px] text-slate-800 dark:text-slate-100 placeholder-slate-400 dark:placeholder-slate-500 outline-none focus:border-[#499a13] dark:focus:border-[#499a13] transition-colors" 
                    />
                </div>
                <div class="text-xs text-slate-500 dark:text-slate-400 font-medium">
                    Menampilkan <span class="font-bold text-slate-900 dark:text-slate-200">{{ filteredKandidat.length }}</span> kandidat
                </div>
            </div>

            <!-- Data Table -->
            <div class="overflow-x-auto">
                <table class="w-full border-collapse text-left text-[13px]">
                    <thead>
                        <tr class="bg-slate-50 dark:bg-[#162032] border-b border-slate-200 dark:border-[#1f293d] text-slate-500 dark:text-slate-400">
                            <th class="p-3.5 px-5 text-xs font-bold tracking-wider uppercase whitespace-nowrap">KODE &amp; NAMA ASET</th>
                            <th class="p-3.5 px-5 text-xs font-bold tracking-wider uppercase whitespace-nowrap">KATEGORI</th>
                            <th class="p-3.5 px-5 text-xs font-bold tracking-wider uppercase whitespace-nowrap">LOKASI RUANGAN</th>
                            <th class="p-3.5 px-5 text-xs font-bold tracking-wider uppercase whitespace-nowrap">KONDISI</th>
                            <th class="p-3.5 px-5 text-xs font-bold tracking-wider uppercase whitespace-nowrap text-right">NILAI PEROLEHAN</th>
                            <th class="p-3.5 px-5 text-xs font-bold tracking-wider uppercase whitespace-nowrap text-right">AKSI</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-[#1f293d]">
                        <tr v-for="item in filteredKandidat" :key="item.id" class="hover:bg-slate-50 dark:hover:bg-[#162032]/70 transition-colors">
                            <td class="p-3.5 px-5 whitespace-nowrap">
                                <p class="font-bold text-slate-900 dark:text-slate-100 mb-0.5">{{ item.nama_aset }}</p>
                                <span class="font-mono text-[11px] text-slate-600 dark:text-slate-300 bg-slate-100 dark:bg-[#162032] px-2 py-0.5 rounded font-semibold border border-slate-200/60 dark:border-[#1f293d]">
                                    {{ item.kode_aset }}
                                </span>
                            </td>
                            <td class="p-3.5 px-5 whitespace-nowrap">
                                <span class="text-xs text-slate-700 dark:text-slate-300 font-medium">{{ item.kategori || '-' }}</span>
                            </td>
                            <td class="p-3.5 px-5 whitespace-nowrap">
                                <div class="flex items-center gap-1.5 text-slate-700 dark:text-slate-300 font-medium">
                                    <MapPin class="w-3.5 h-3.5 text-slate-400 shrink-0" />
                                    <span>{{ item.lokasi || '-' }}</span>
                                </div>
                            </td>
                            <td class="p-3.5 px-5 whitespace-nowrap">
                                <span class="inline-flex items-center gap-1 text-[11px] font-bold px-2.5 py-0.5 rounded-full bg-rose-50 dark:bg-rose-950/40 text-rose-700 dark:text-rose-400 border border-rose-200/70 dark:border-rose-900/50">
                                    <AlertTriangle class="w-3 h-3 text-rose-500" />
                                    {{ item.kondisi || 'Rusak Berat' }}
                                </span>
                            </td>
                            <td class="p-3.5 px-5 text-right font-mono text-xs font-semibold text-slate-800 dark:text-slate-200 whitespace-nowrap">
                                {{ formatRupiah(item.nilai) }}
                            </td>
                            <td class="p-3.5 px-5 text-right whitespace-nowrap">
                                <button 
                                    type="button"
                                    @click="openModal(item)"
                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-rose-600 hover:bg-rose-700 text-white border-0 text-xs font-bold cursor-pointer transition-colors shadow-2xs"
                                    title="Proses penghapusan langsung untuk aset rusak berat ini"
                                >
                                    <Trash2 class="w-3.5 h-3.5" />
                                    <span>Proses Hapus</span>
                                </button>
                            </td>
                        </tr>
                        <tr v-if="filteredKandidat.length === 0">
                            <td colspan="6" class="p-8 text-center text-slate-400 dark:text-slate-500 text-xs">
                                <ShieldAlert class="w-8 h-8 text-slate-300 dark:text-slate-600 mx-auto mb-2 stroke-[1.5]" />
                                Tidak ada aset rusak berat dalam daftar kandidat penghapusan.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- =================== TAB 3: ARSIP FINAL =================== -->
        <div v-if="currentTab === 'arsip'" class="bg-white dark:bg-[#111827] rounded-2xl border border-slate-200 dark:border-[#1f293d] shadow-sm overflow-hidden transition-colors">
            <!-- Filter Bar -->
            <div class="p-4 sm:px-5 border-b border-slate-100 dark:border-[#1f293d] flex items-center justify-between flex-wrap gap-3">
                <div class="flex-1 max-w-[340px] relative">
                    <Search class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" />
                    <input 
                        v-model="searchArsip" 
                        type="text" 
                        placeholder="Cari arsip aset, kode, alasan..."
                        class="w-full py-2.5 pl-10 pr-3.5 rounded-lg border border-slate-200 dark:border-[#1f293d] bg-slate-50 dark:bg-[#162032] text-[13px] text-slate-800 dark:text-slate-100 placeholder-slate-400 dark:placeholder-slate-500 outline-none focus:border-[#499a13] dark:focus:border-[#499a13] transition-colors" 
                    />
                </div>
                
                <div class="text-xs text-slate-500 dark:text-slate-400 font-medium">
                    Total <span class="font-bold text-slate-900 dark:text-slate-200">{{ filteredArsip.length }}</span> arsip
                </div>
            </div>

            <!-- Data Table -->
            <div class="overflow-x-auto">
                <table class="w-full border-collapse text-left text-[13px]">
                    <thead>
                        <tr class="bg-slate-50 dark:bg-[#162032] border-b border-slate-200 dark:border-[#1f293d] text-slate-500 dark:text-slate-400">
                            <th class="p-3.5 px-5 text-xs font-bold tracking-wider uppercase whitespace-nowrap">KODE &amp; NAMA ASET</th>
                            <th class="p-3.5 px-5 text-xs font-bold tracking-wider uppercase whitespace-nowrap">TANGGAL HAPUS</th>
                            <th class="p-3.5 px-5 text-xs font-bold tracking-wider uppercase whitespace-nowrap">LOKASI TERAKHIR</th>
                            <th class="p-3.5 px-5 text-xs font-bold tracking-wider uppercase whitespace-nowrap">DIPROSES OLEH</th>
                            <th class="p-3.5 px-5 text-xs font-bold tracking-wider uppercase">ALASAN PENGHAPUSAN</th>
                            <th class="p-3.5 px-5 text-xs font-bold tracking-wider uppercase whitespace-nowrap text-center">STATUS</th>
                            <th class="p-3.5 px-5 text-xs font-bold tracking-wider uppercase whitespace-nowrap text-right">AKSI</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-[#1f293d]">
                        <tr v-for="item in filteredArsip" :key="item.id" class="hover:bg-slate-50 dark:hover:bg-[#162032]/70 transition-colors">
                            <td class="p-3.5 px-5 whitespace-nowrap">
                                <p class="font-bold text-slate-900 dark:text-slate-100 mb-0.5 line-through decoration-slate-400 decoration-1">{{ item.aset_nama }}</p>
                                <span class="font-mono text-[11px] text-slate-600 dark:text-slate-300 bg-slate-100 dark:bg-[#162032] px-2 py-0.5 rounded font-semibold border border-slate-200/60 dark:border-[#1f293d]">
                                    {{ item.aset_kode }}
                                </span>
                            </td>
                            <td class="p-3.5 px-5 whitespace-nowrap">
                                <div class="flex items-center gap-1.5 text-slate-600 dark:text-slate-400 font-medium">
                                    <Calendar class="w-3.5 h-3.5 text-slate-400 shrink-0" />
                                    <span>{{ formatDate(item.tanggal_persetujuan) }}</span>
                                </div>
                            </td>
                            <td class="p-3.5 px-5 whitespace-nowrap">
                                <div class="flex items-center gap-1.5 text-slate-700 dark:text-slate-300 font-medium">
                                    <MapPin class="w-3.5 h-3.5 text-slate-400 shrink-0" />
                                    <span>{{ item.aset_lokasi || '-' }}</span>
                                </div>
                            </td>
                            <td class="p-3.5 px-5 whitespace-nowrap">
                                <p class="font-semibold text-slate-900 dark:text-slate-100 mb-0.5">{{ item.diproses_oleh }}</p>
                                <p v-if="item.diajukan_oleh && item.diajukan_oleh !== item.diproses_oleh" class="text-[11px] text-slate-400 dark:text-slate-500 m-0">
                                    Pengusul: {{ item.diajukan_oleh }}
                                </p>
                            </td>
                            <td class="p-3.5 px-5">
                                <p class="text-xs text-slate-600 dark:text-slate-400 m-0 max-w-[260px] line-clamp-2" :title="item.alasan">
                                    {{ item.alasan }}
                                </p>
                                <p v-if="item.keterangan_waka && !['Disetujui', 'Penghapusan diproses langsung oleh Waka Sarpras.'].includes(item.keterangan_waka)"
                                    class="text-[11px] text-slate-400 italic mt-0.5 mb-0">
                                    Catatan: {{ item.keterangan_waka }}
                                </p>
                            </td>
                            <td class="p-3.5 px-5 text-center whitespace-nowrap">
                                <span v-if="item.status === 'disetujui'" class="inline-flex items-center gap-1 text-[11px] font-bold px-2.5 py-0.5 rounded-full bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-800">
                                    <Check class="w-3 h-3 text-emerald-600" />
                                    Disetujui
                                </span>
                                <span v-else class="inline-flex items-center gap-1 text-[11px] font-bold px-2.5 py-0.5 rounded-full bg-rose-50 dark:bg-rose-950/40 text-rose-700 dark:text-rose-400 border border-rose-200 dark:border-rose-800">
                                    <X class="w-3 h-3 text-rose-600" />
                                    Ditolak
                                </span>
                            </td>
                            <td class="p-3.5 px-5 text-right whitespace-nowrap">
                                <button 
                                    v-if="item.status === 'disetujui'"
                                    type="button"
                                    @click="handleBastPdf(item.id)"
                                    class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg bg-emerald-50 dark:bg-emerald-950/40 hover:bg-emerald-100 dark:hover:bg-emerald-900/60 text-[#499a13] text-xs font-bold border border-emerald-200 dark:border-emerald-800 transition-colors cursor-pointer"
                                    title="Unduh Berita Acara Penetapan Penghapusan Aset (BAST) per item"
                                >
                                    <FileText class="w-3.5 h-3.5" />
                                    <span>Cetak BAST</span>
                                </button>
                                <span v-else class="text-xs text-slate-400 italic">-</span>
                            </td>
                        </tr>
                        <tr v-if="filteredArsip.length === 0">
                            <td colspan="7" class="p-8 text-center text-slate-400 dark:text-slate-500 text-xs">
                                <Archive class="w-8 h-8 text-slate-300 dark:text-slate-600 mx-auto mb-2 stroke-[1.5]" />
                                Tidak ada riwayat arsip penghapusan aset.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Modal Penghapusan Langsung (Dari Kandidat Rusak Berat) -->
        <div v-if="showModal" class="fixed inset-0 bg-slate-900/50 backdrop-blur-xs z-50 flex items-center justify-center p-4">
            <div class="bg-white dark:bg-[#111827] rounded-2xl w-full max-w-[500px] border border-slate-200 dark:border-[#1f293d] shadow-2xl overflow-hidden transition-all">
                <div class="p-5 px-6 border-b border-slate-100 dark:border-[#1f293d] flex items-center justify-between">
                    <div class="flex items-center gap-2.5">
                        <div class="w-9 h-9 rounded-xl bg-rose-50 dark:bg-rose-950/40 flex items-center justify-center">
                            <Trash2 class="w-5 h-5 text-rose-600" />
                        </div>
                        <h3 class="text-base font-extrabold text-slate-900 dark:text-white m-0">Proses Penghapusan Aset</h3>
                    </div>
                    <button type="button" @click="closeModal" class="bg-transparent border-0 cursor-pointer text-slate-400 hover:text-rose-500 transition-colors p-1">
                        <X class="w-5 h-5" />
                    </button>
                </div>

                <form @submit.prevent="submitPenghapusan">
                    <div class="p-6 flex flex-col gap-4">
                        <!-- Detail Aset -->
                        <div class="bg-slate-50 dark:bg-[#162032] border border-slate-200 dark:border-[#1f293d] rounded-xl p-4">
                            <p class="text-xs text-slate-500 dark:text-slate-400 font-semibold mb-1">Aset yang akan dihapus:</p>
                            <p class="text-sm font-extrabold text-slate-900 dark:text-white m-0">{{ activeKandidat?.nama_aset }}</p>
                            <p class="font-mono text-xs text-[#499a13] font-bold mt-1 mb-0">{{ activeKandidat?.kode_aset }}</p>
                        </div>

                        <div>
                            <label class="block text-[13px] font-bold text-slate-700 dark:text-slate-300 mb-2">
                                Alasan Penghapusan &amp; Arsip <span class="text-rose-500">*</span>
                            </label>
                            <textarea 
                                v-model="form.alasan" 
                                required 
                                rows="3" 
                                placeholder="Contoh: Kondisi fisik telah rusak berat dan tidak ekonomis lagi untuk diperbaiki..."
                                class="w-full p-3 rounded-xl border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] text-[13px] text-slate-800 dark:text-slate-200 outline-none focus:border-[#499a13] resize-y"
                            ></textarea>
                        </div>
                        
                        <div class="bg-amber-50 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-900/50 rounded-xl p-3 flex gap-2.5">
                            <FileText class="w-5 h-5 text-amber-600 dark:text-amber-500 shrink-0 mt-0.5" />
                            <p class="text-xs text-amber-900 dark:text-amber-300 leading-relaxed m-0">
                                <strong>Perhatian:</strong> Aset yang dihapus akan ditandai dengan status <em>"dihapus"</em> dan tidak akan lagi muncul dalam inventaris aktif. Rekam jejak aset tetap tersimpan pada Buku Induk &amp; Arsip KIB.
                            </p>
                        </div>
                    </div>

                    <div class="p-4 px-6 border-t border-slate-100 dark:border-[#1f293d] flex justify-end gap-2.5 bg-slate-50 dark:bg-[#162032]">
                        <button 
                            type="button" 
                            @click="closeModal" 
                            class="px-4 py-2 rounded-xl bg-white dark:bg-[#111827] border border-slate-200 dark:border-[#1f293d] text-[13px] font-bold text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-[#1f293d] cursor-pointer transition-colors"
                        >
                            Batal
                        </button>
                        <button 
                            type="submit" 
                            :disabled="form.processing" 
                            class="px-4 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 border-0 text-[13px] font-bold text-white cursor-pointer flex items-center gap-2 transition-colors shadow-md disabled:opacity-70 disabled:cursor-not-allowed"
                        >
                            {{ form.processing ? 'Memproses...' : 'Ya, Hapus & Arsipkan' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>

    </AuthenticatedLayout>
</template>
