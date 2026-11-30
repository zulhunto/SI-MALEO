<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { 
    BarChart3, 
    Box, 
    Building2, 
    FileText, 
    Coins, 
    CheckCircle2, 
    FileCheck2, 
    Layers,
    ClipboardList,
    PackagePlus
} from 'lucide-vue-next';

const props = defineProps({
    stats: {
        type: Object,
        default: () => ({
            totalAset: 0,
            totalNilai: 0,
            totalRuangan: 0,
            totalBeritaAcara: 0,
            totalBhpKeluar: 0,
            totalPemeliharaan: 0,
        })
    }
});

function formatRupiah(val) {
    return 'Rp ' + Number(val || 0).toLocaleString('id-ID');
}
</script>

<template>
    <Head title="Pusat Laporan & Dokumen" />
    <AuthenticatedLayout page-title="Laporan">

        <!-- Header -->
        <div style="margin-bottom:24px;">
            <h2 class="text-xl font-extrabold text-slate-900 dark:text-slate-100 mb-0.5">Pusat Laporan & Dokumen</h2>
            <p class="text-[13px] text-slate-500 dark:text-slate-400">Cetak laporan rekapitulasi, kartu inventaris, dan dokumen berita acara.</p>
        </div>

        <!-- Stats Strip (Gaya Standar Sistem MALEO) -->
        <div class="grid grid-cols-2 sm:grid-cols-2 md:grid-cols-4 gap-3 mb-6">
            <div class="bg-white dark:bg-[#111827] rounded-xl p-3.5 sm:p-4 border border-slate-100 dark:border-[#1f293d] shadow-sm transition-colors">
                <div class="flex items-center justify-between mb-2">
                    <p class="text-[11px] text-slate-400 dark:text-slate-500 font-semibold uppercase tracking-wider m-0">Total Nilai Aset</p>
                    <Coins class="w-4 h-4 text-emerald-500" />
                </div>
                <p class="text-lg font-extrabold mb-0.5 text-[#499a13]">{{ formatRupiah(props.stats.totalNilai) }}</p>
                <p class="text-[11px] text-slate-400 dark:text-slate-500 m-0">{{ props.stats.totalAset }} unit terdata</p>
            </div>

            <div class="bg-white dark:bg-[#111827] rounded-xl p-3.5 sm:p-4 border border-slate-100 dark:border-[#1f293d] shadow-sm transition-colors">
                <div class="flex items-center justify-between mb-2">
                    <p class="text-[11px] text-slate-400 dark:text-slate-500 font-semibold uppercase tracking-wider m-0">Ruangan / Lab</p>
                    <Building2 class="w-4 h-4 text-blue-500" />
                </div>
                <p class="text-lg font-extrabold mb-0.5 text-slate-900 dark:text-slate-100">{{ props.stats.totalRuangan }} Lokasi</p>
                <p class="text-[11px] text-slate-400 dark:text-slate-500 m-0">kartu inventaris ruangan</p>
            </div>

            <div class="bg-white dark:bg-[#111827] rounded-xl p-3.5 sm:p-4 border border-slate-100 dark:border-[#1f293d] shadow-sm transition-colors">
                <div class="flex items-center justify-between mb-2">
                    <p class="text-[11px] text-slate-400 dark:text-slate-500 font-semibold uppercase tracking-wider m-0">Berita Acara</p>
                    <FileCheck2 class="w-4 h-4 text-purple-500" />
                </div>
                <p class="text-lg font-extrabold mb-0.5 text-slate-900 dark:text-slate-100">{{ props.stats.totalBeritaAcara }} Dokumen</p>
                <p class="text-[11px] text-slate-400 dark:text-slate-500 m-0">distribusi, mutasi, bhp, pinjam</p>
            </div>

            <div class="bg-white dark:bg-[#111827] rounded-xl p-3.5 sm:p-4 border border-slate-100 dark:border-[#1f293d] shadow-sm transition-colors">
                <div class="flex items-center justify-between mb-2">
                    <p class="text-[11px] text-slate-400 dark:text-slate-500 font-semibold uppercase tracking-wider m-0">Pengeluaran BHP</p>
                    <CheckCircle2 class="w-4 h-4 text-orange-500" />
                </div>
                <p class="text-lg font-extrabold mb-0.5 text-slate-900 dark:text-slate-100">{{ props.stats.totalBhpKeluar }} Transaksi</p>
                <p class="text-[11px] text-slate-400 dark:text-slate-500 m-0">mutasi habis pakai</p>
            </div>
        </div>

        <!-- 6 Kartu Dokumen Utama (Clean & Elegant Sesuai Sistem MALEO) -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
            
            <!-- Rekapitulasi Kondisi Aset -->
            <Link href="/laporan/rekapitulasi" class="bg-white dark:bg-[#111827] rounded-2xl border border-slate-200 dark:border-[#1f293d] p-6 no-underline flex flex-col gap-4 transition-all duration-200 hover:border-[#499a13] dark:hover:border-[#499a13] hover:-translate-y-0.5 hover:shadow-lg shadow-sm">
                <div class="w-12 h-12 rounded-xl bg-[#f3fbee] dark:bg-emerald-950/40 text-[#499a13] dark:text-emerald-400 flex items-center justify-center">
                    <BarChart3 class="w-6 h-6" />
                </div>
                <div>
                    <h3 class="text-[15px] font-bold text-slate-800 dark:text-slate-100 mb-1.5 leading-snug">Rekapitulasi Kondisi Aset</h3>
                    <p class="text-xs text-slate-500 dark:text-slate-400 leading-relaxed m-0">Laporan agregat kondisi barang (Baik/Rusak Ringan/Rusak Berat) beserta total nilai aset.</p>
                </div>
            </Link>

            <!-- KIB (Kartu Inventaris Barang) -->
            <Link href="/laporan/kib" class="bg-white dark:bg-[#111827] rounded-2xl border border-slate-200 dark:border-[#1f293d] p-6 no-underline flex flex-col gap-4 transition-all duration-200 hover:border-[#499a13] dark:hover:border-[#499a13] hover:-translate-y-0.5 hover:shadow-lg shadow-sm">
                <div class="w-12 h-12 rounded-xl bg-[#f3fbee] dark:bg-emerald-950/40 text-[#499a13] dark:text-emerald-400 flex items-center justify-center">
                    <Box class="w-6 h-6" />
                </div>
                <div>
                    <h3 class="text-[15px] font-bold text-slate-800 dark:text-slate-100 mb-1.5 leading-snug">KIB (Kartu Inventaris Barang)</h3>
                    <p class="text-xs text-slate-500 dark:text-slate-400 leading-relaxed m-0">Daftar lengkap rincian inventaris modal sekolah untuk keperluan audit dan pembukuan aset.</p>
                </div>
            </Link>

            <!-- KIR (Kartu Inventaris Ruangan) -->
            <Link href="/laporan/kir" class="bg-white dark:bg-[#111827] rounded-2xl border border-slate-200 dark:border-[#1f293d] p-6 no-underline flex flex-col gap-4 transition-all duration-200 hover:border-[#499a13] dark:hover:border-[#499a13] hover:-translate-y-0.5 hover:shadow-lg shadow-sm">
                <div class="w-12 h-12 rounded-xl bg-[#f3fbee] dark:bg-emerald-950/40 text-[#499a13] dark:text-emerald-400 flex items-center justify-center">
                    <Building2 class="w-6 h-6" />
                </div>
                <div>
                    <h3 class="text-[15px] font-bold text-slate-800 dark:text-slate-100 mb-1.5 leading-snug">KIR (Kartu Inventaris Ruangan)</h3>
                    <p class="text-xs text-slate-500 dark:text-slate-400 leading-relaxed m-0">Daftar aset per ruangan/lab/bengkel untuk dicetak dan ditempel di dinding ruangan.</p>
                </div>
            </Link>

            <!-- Laporan Penerimaan BHP -->
            <Link href="/laporan/penerimaan-bhp" class="bg-white dark:bg-[#111827] rounded-2xl border border-slate-200 dark:border-[#1f293d] p-6 no-underline flex flex-col gap-4 transition-all duration-200 hover:border-[#499a13] dark:hover:border-[#499a13] hover:-translate-y-0.5 hover:shadow-lg shadow-sm">
                <div class="w-12 h-12 rounded-xl bg-[#f3fbee] dark:bg-emerald-950/40 text-[#499a13] dark:text-emerald-400 flex items-center justify-center">
                    <PackagePlus class="w-6 h-6" />
                </div>
                <div>
                    <h3 class="text-[15px] font-bold text-slate-800 dark:text-slate-100 mb-1.5 leading-snug">Laporan Penerimaan BHP</h3>
                    <p class="text-xs text-slate-500 dark:text-slate-400 leading-relaxed m-0">Laporan pengadaan masuk, faktur/BAST, dan rekapitulasi persediaan barang habis pakai.</p>
                </div>
            </Link>

            <!-- Laporan Pengeluaran BHP -->
            <Link href="/laporan/pengeluaran-bhp" class="bg-white dark:bg-[#111827] rounded-2xl border border-slate-200 dark:border-[#1f293d] p-6 no-underline flex flex-col gap-4 transition-all duration-200 hover:border-[#499a13] dark:hover:border-[#499a13] hover:-translate-y-0.5 hover:shadow-lg shadow-sm">
                <div class="w-12 h-12 rounded-xl bg-[#f3fbee] dark:bg-emerald-950/40 text-[#499a13] dark:text-emerald-400 flex items-center justify-center">
                    <ClipboardList class="w-6 h-6" />
                </div>
                <div>
                    <h3 class="text-[15px] font-bold text-slate-800 dark:text-slate-100 mb-1.5 leading-snug">Laporan Pengeluaran BHP</h3>
                    <p class="text-xs text-slate-500 dark:text-slate-400 leading-relaxed m-0">Buku catatan pembukuan dan riwayat distribusi pemakaian barang habis pakai sekolah.</p>
                </div>
            </Link>

            <!-- Berita Acara -->
            <Link href="/laporan/berita-acara" class="bg-white dark:bg-[#111827] rounded-2xl border border-slate-200 dark:border-[#1f293d] p-6 no-underline flex flex-col gap-4 transition-all duration-200 hover:border-[#499a13] dark:hover:border-[#499a13] hover:-translate-y-0.5 hover:shadow-lg shadow-sm">
                <div class="w-12 h-12 rounded-xl bg-[#f3fbee] dark:bg-emerald-950/40 text-[#499a13] dark:text-emerald-400 flex items-center justify-center">
                    <FileText class="w-6 h-6" />
                </div>
                <div>
                    <h3 class="text-[15px] font-bold text-slate-800 dark:text-slate-100 mb-1.5 leading-snug">Berita Acara</h3>
                    <p class="text-xs text-slate-500 dark:text-slate-400 leading-relaxed m-0">Dokumen resmi serah terima barang, pengembalian, dan mutasi inventaris.</p>
                </div>
            </Link>

        </div>

    </AuthenticatedLayout>
</template>
