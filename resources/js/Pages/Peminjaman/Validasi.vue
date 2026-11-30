<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { ref } from 'vue';
import { useToast } from '@/Composables/useToast';

const pengajuan = ref({
    id: 3,
    kode: 'PJM-003',
    peminjam: 'Ahmad Fauzi',
    role: 'Guru',
    email: 'ahmad.fauzi@smkn1gto.sch.id',
    item: 'Proyektor Epson EB-X51',
    kodeAset: 'AST-002',
    jenis: 'Barang',
    kondisi: 'Baik',
    tanggalPinjam: '2026-08-15',
    tanggalKembali: '2026-08-20',
    keperluan: 'Presentasi materi kelas XII untuk mata pelajaran Produktif',
    catatan: '',
    diajukanPada: '2026-08-14 16:45',
});

const alasanTolak = ref('');
const showTolakModal = ref(false);
const diproses = ref(false);
const keputusan = ref('');

const { addToast } = useToast();

function approve() {
    diproses.value = true;
    keputusan.value = 'disetujui';
    addToast('Peminjaman berhasil disetujui.', 'success');
}

function tolak() {
    if (!alasanTolak.value.trim()) { 
        addToast('Harap isi alasan penolakan terlebih dahulu', 'warning');
        return; 
    }
    showTolakModal.value = false;
    diproses.value = true;
    keputusan.value = 'ditolak';
    addToast('Peminjaman ditolak.', 'success');
}
</script>

<template>
    <Head title="Validasi Peminjaman" />
    <AuthenticatedLayout page-title="Peminjaman">

        <!-- Sukses Banner -->
        <div v-if="diproses" 
            class="mb-5 p-4 sm:p-5 rounded-2xl border flex items-center gap-3 transition-colors"
            :class="keputusan === 'disetujui' 
                ? 'bg-emerald-50 dark:bg-emerald-950/40 border-emerald-200 dark:border-emerald-800/60' 
                : 'bg-rose-50 dark:bg-rose-950/40 border-rose-200 dark:border-rose-800/60'">
            <div class="w-9 h-9 rounded-full flex items-center justify-center shrink-0"
                :class="keputusan === 'disetujui' 
                    ? 'bg-emerald-100 dark:bg-emerald-900/60 text-emerald-600 dark:text-emerald-400' 
                    : 'bg-rose-100 dark:bg-rose-900/60 text-rose-600 dark:text-rose-400'">
                <svg v-if="keputusan === 'disetujui'" xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                <svg v-else xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
            </div>
            <div>
                <p class="text-sm font-bold mb-0.5"
                    :class="keputusan === 'disetujui' ? 'text-emerald-800 dark:text-emerald-300' : 'text-rose-800 dark:text-rose-300'">
                    Peminjaman berhasil {{ keputusan === 'disetujui' ? 'disetujui' : 'ditolak' }}!
                </p>
                <p class="text-xs text-slate-500 dark:text-slate-400 m-0">Notifikasi telah dikirim ke peminjam dan Waka Sarpras.</p>
            </div>
            <Link href="/peminjaman" class="ml-auto text-xs font-semibold text-[#499a13] hover:underline no-underline whitespace-nowrap">
                &larr; Kembali ke Daftar
            </Link>
        </div>

        <!-- Header -->
        <div class="flex items-center gap-3 mb-6">
            <Link href="/peminjaman" class="w-9 h-9 rounded-xl bg-white dark:bg-[#111827] border border-slate-200/80 dark:border-[#1f293d] inline-flex items-center justify-center text-slate-600 dark:text-slate-300 hover:border-slate-300 dark:hover:border-slate-700 transition-colors no-underline">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
            </Link>
            <div>
                <div class="flex items-center gap-2">
                    <h2 class="text-xl font-extrabold text-slate-800 dark:text-slate-100 m-0">Validasi Peminjaman</h2>
                    <span class="font-mono text-xs font-bold text-amber-700 dark:text-amber-400 bg-amber-50 dark:bg-amber-950/50 border border-amber-200/60 dark:border-amber-800/40 px-2.5 py-0.5 rounded-lg">
                        {{ pengajuan.kode }}
                    </span>
                </div>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5 mb-0">Diajukan pada {{ pengajuan.diajukanPada }}</p>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-[minmax(0,1fr)_320px] gap-6 items-start">
            <div class="flex flex-col gap-5">

                <!-- Info Peminjam -->
                <div class="bg-white dark:bg-[#111827] rounded-2xl border border-slate-200/80 dark:border-[#1f293d] shadow-xs p-5 sm:p-6 transition-colors">
                    <h3 class="text-sm font-bold text-slate-800 dark:text-slate-100 mb-4 pb-3 border-b border-slate-100 dark:border-[#1f293d] m-0">
                        Informasi Peminjam
                    </h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <p class="text-[11px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-wider mb-1">NAMA</p>
                            <p class="text-sm font-semibold text-slate-800 dark:text-slate-200 m-0">{{ pengajuan.peminjam }}</p>
                        </div>
                        <div>
                            <p class="text-[11px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-wider mb-1">ROLE</p>
                            <p class="text-sm font-semibold text-slate-800 dark:text-slate-200 m-0">{{ pengajuan.role }}</p>
                        </div>
                        <div class="md:col-span-2">
                            <p class="text-[11px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-wider mb-1">EMAIL</p>
                            <p class="text-sm text-slate-600 dark:text-slate-300 m-0">{{ pengajuan.email }}</p>
                        </div>
                    </div>
                </div>

                <!-- Info Aset -->
                <div class="bg-white dark:bg-[#111827] rounded-2xl border border-slate-200/80 dark:border-[#1f293d] shadow-xs p-5 sm:p-6 transition-colors">
                    <h3 class="text-sm font-bold text-slate-800 dark:text-slate-100 mb-4 pb-3 border-b border-slate-100 dark:border-[#1f293d] m-0">
                        Item yang Diminta
                    </h3>
                    <div class="bg-slate-50/80 dark:bg-[#162032] border border-slate-200/80 dark:border-[#1f293d] rounded-xl p-4 flex items-center gap-4 transition-colors">
                        <div class="w-12 h-12 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-100/80 dark:border-emerald-800/40 text-[#499a13] dark:text-emerald-400 flex items-center justify-center shrink-0">
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                        </div>
                        <div class="flex-1 min-w-0">
                            <p class="text-sm sm:text-base font-bold text-slate-800 dark:text-slate-100 mb-1 truncate">{{ pengajuan.item }}</p>
                            <div class="flex flex-wrap gap-2 items-center">
                                <span class="font-mono text-xs font-bold text-[#499a13] dark:text-emerald-400 bg-emerald-50 dark:bg-emerald-950/50 border border-emerald-200/60 dark:border-emerald-800/40 px-2 py-0.5 rounded-md">
                                    {{ pengajuan.kodeAset }}
                                </span>
                                <span class="text-[11px] font-semibold px-2 py-0.5 rounded-full bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-800/60">
                                    {{ pengajuan.kondisi }}
                                </span>
                                <span class="text-xs text-slate-400 dark:text-slate-500">{{ pengajuan.jenis }}</span>
                            </div>
                        </div>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mt-4">
                        <div>
                            <p class="text-[11px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-wider mb-1">TANGGAL PINJAM</p>
                            <p class="text-sm font-semibold text-slate-800 dark:text-slate-200 m-0">{{ pengajuan.tanggalPinjam }}</p>
                        </div>
                        <div>
                            <p class="text-[11px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-wider mb-1">TANGGAL SELESAI</p>
                            <p class="text-sm font-semibold text-slate-800 dark:text-slate-200 m-0">{{ pengajuan.tanggalKembali }}</p>
                        </div>
                        <div class="md:col-span-2">
                            <p class="text-[11px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-wider mb-1">KEPERLUAN</p>
                            <p class="text-sm text-slate-700 dark:text-slate-300 leading-relaxed bg-slate-50/50 dark:bg-[#162032]/60 border border-slate-200/60 dark:border-[#1f293d] p-3 rounded-xl m-0">
                                {{ pengajuan.keperluan }}
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Sidebar Keputusan -->
            <div class="flex flex-col gap-4">
                <div v-if="!diproses" class="bg-white dark:bg-[#111827] rounded-2xl border border-slate-200/80 dark:border-[#1f293d] shadow-xs p-5 transition-colors">
                    <h3 class="text-sm font-bold text-slate-800 dark:text-slate-100 mb-3 m-0">Keputusan Validasi</h3>
                    <div class="bg-amber-50/80 dark:bg-amber-950/30 rounded-xl p-3 mb-4 border border-amber-200/70 dark:border-amber-800/40">
                        <p class="text-xs font-bold text-amber-800 dark:text-amber-300 mb-1 flex items-center gap-1.5 m-0">
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 text-amber-600 dark:text-amber-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                            Menunggu Validasi
                        </p>
                        <p class="text-xs text-amber-700/90 dark:text-amber-400/80 m-0">Pengajuan ini belum diproses. Harap tinjau dan berikan keputusan.</p>
                    </div>
                    <div class="flex flex-col gap-2.5">
                        <button @click="approve" class="w-full py-2.5 px-4 rounded-xl bg-gradient-to-r from-emerald-600 to-[#499a13] hover:from-emerald-500 hover:to-[#55b316] text-white text-[13px] font-bold border-none cursor-pointer flex items-center justify-center gap-2 shadow-xs transition-colors">
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                            Setujui Peminjaman
                        </button>
                        <button @click="showTolakModal=true" class="w-full py-2.5 px-4 rounded-xl bg-rose-50 dark:bg-rose-950/40 text-rose-600 dark:text-rose-400 text-[13px] font-bold border border-rose-200 dark:border-rose-800/60 hover:bg-rose-100 dark:hover:bg-rose-950/60 cursor-pointer flex items-center justify-center gap-2 transition-colors">
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                            Tolak Peminjaman
                        </button>
                    </div>
                </div>

                <div class="bg-white dark:bg-[#111827] rounded-2xl border border-slate-200/80 dark:border-[#1f293d] shadow-xs p-5 transition-colors">
                    <h3 class="text-xs font-bold text-slate-800 dark:text-slate-100 mb-3 m-0">Kebijakan Peminjaman</h3>
                    <div class="flex flex-col gap-2.5">
                        <div class="flex items-start gap-2.5">
                            <span class="w-4 h-4 rounded-full bg-emerald-50 dark:bg-emerald-950/50 border border-emerald-200/60 dark:border-emerald-800/40 text-[#499a13] dark:text-emerald-400 flex items-center justify-center shrink-0 mt-0.5">
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-2.5 h-2.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" /></svg>
                            </span>
                            <p class="text-xs text-slate-500 dark:text-slate-400 m-0 leading-relaxed">Periksa ketersediaan dan kondisi aset sebelum menyetujui</p>
                        </div>
                        <div class="flex items-start gap-2.5">
                            <span class="w-4 h-4 rounded-full bg-emerald-50 dark:bg-emerald-950/50 border border-emerald-200/60 dark:border-emerald-800/40 text-[#499a13] dark:text-emerald-400 flex items-center justify-center shrink-0 mt-0.5">
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-2.5 h-2.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" /></svg>
                            </span>
                            <p class="text-xs text-slate-500 dark:text-slate-400 m-0 leading-relaxed">Pastikan keperluan peminjaman sesuai dan valid</p>
                        </div>
                        <div class="flex items-start gap-2.5">
                            <span class="w-4 h-4 rounded-full bg-emerald-50 dark:bg-emerald-950/50 border border-emerald-200/60 dark:border-emerald-800/40 text-[#499a13] dark:text-emerald-400 flex items-center justify-center shrink-0 mt-0.5">
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-2.5 h-2.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" /></svg>
                            </span>
                            <p class="text-xs text-slate-500 dark:text-slate-400 m-0 leading-relaxed">Notifikasi otomatis dikirim ke peminjam dan Waka Sarpras</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal Tolak -->
        <div v-if="showTolakModal" class="fixed inset-0 bg-slate-950/60 backdrop-blur-xs flex items-center justify-center z-50 p-4">
            <div class="bg-white dark:bg-[#111827] border border-slate-200/80 dark:border-[#1f293d] rounded-2xl w-full max-w-md p-6 shadow-2xl transition-colors">
                <div class="w-12 h-12 rounded-xl bg-rose-50 dark:bg-rose-950/50 border border-rose-200/60 dark:border-rose-800/40 text-rose-600 dark:text-rose-400 flex items-center justify-center mb-4">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                </div>
                <h3 class="text-base font-extrabold text-slate-800 dark:text-slate-100 mb-1 m-0">Tolak Peminjaman</h3>
                <p class="text-xs text-slate-500 dark:text-slate-400 mb-4 m-0">Berikan alasan penolakan yang jelas untuk dikirimkan ke peminjam.</p>
                <label class="block text-[13px] font-semibold text-slate-700 dark:text-slate-200 mb-1.5">Alasan Penolakan <span class="text-rose-500">*</span></label>
                <textarea v-model="alasanTolak" rows="4" placeholder="Contoh: Aset sedang dalam pemeliharaan/tidak tersedia pada tanggal yang diminta..." 
                    class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 dark:border-[#1f293d] text-[13px] text-slate-800 dark:text-slate-200 bg-white dark:bg-[#162032] outline-none focus:border-rose-500 resize-none font-sans mb-4 transition-colors"></textarea>
                <div class="flex gap-2.5 justify-end">
                    <button @click="showTolakModal=false" class="px-4 py-2 rounded-xl border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] text-[13px] font-semibold text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-[#1f293d] cursor-pointer transition-colors">Batal</button>
                    <button @click="tolak" class="px-5 py-2 rounded-xl bg-rose-600 hover:bg-rose-500 text-white text-[13px] font-bold border-none cursor-pointer transition-colors shadow-xs">Konfirmasi Penolakan</button>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
