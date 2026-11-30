<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import KopSurat from '@/Components/KopSurat.vue';
import { Head, Link } from '@inertiajs/vue3';
import { ref, computed } from 'vue';

const props = defineProps({
    rekapProp: {
        type: Array,
        default: () => []
    },
    rekapRuanganProp: {
        type: Array,
        default: () => []
    },
    ttdWakaUri: {
        type: String,
        default: ''
    }
});

const activeTab = ref('kategori'); // 'kategori' | 'ruangan'
const tahun = ref(new Date().getFullYear().toString());

const rekapData = computed(() => {
    return activeTab.value === 'kategori' ? props.rekapProp : props.rekapRuanganProp;
});

const totalBaik = computed(() => {
    return rekapData.value.reduce((acc, curr) => acc + (Number(curr.kondisiBaik) || 0), 0);
});

const totalRusakRingan = computed(() => {
    return rekapData.value.reduce((acc, curr) => acc + (Number(curr.kondisiRusakRingan) || 0), 0);
});

const totalRusakBerat = computed(() => {
    return rekapData.value.reduce((acc, curr) => acc + (Number(curr.kondisiRusakBerat) || 0), 0);
});

const grandTotalItem = computed(() => {
    return rekapData.value.reduce((acc, curr) => acc + (Number(curr.totalItem) || 0), 0);
});

const grandTotalNilai = computed(() => {
    return rekapData.value.reduce((acc, curr) => acc + (Number(curr.totalNilai) || 0), 0);
});

const todayDateFormatted = computed(() => {
    return new Date().toLocaleDateString('id-ID', {
        day: 'numeric',
        month: 'long',
        year: 'numeric'
    });
});

function cetak() {
    window.print();
}
</script>

<template>
    <Head title="Rekapitulasi Kondisi & Nilai Aset" />
    <AuthenticatedLayout page-title="Laporan">

        <!-- Top Actions Screen Only -->
        <div class="print-hide flex items-center justify-between mb-5 flex-wrap gap-3">
            <div class="flex items-center gap-3">
                <Link href="/laporan" class="w-9 h-9 rounded-xl bg-white dark:bg-[#162032] border border-slate-200 dark:border-[#1f293d] inline-flex items-center justify-center text-slate-600 dark:text-slate-300 hover:border-slate-300 dark:hover:border-slate-600 transition-colors">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
                </Link>
                <div>
                    <h2 class="text-xl font-extrabold text-slate-900 dark:text-white mb-0.5">Rekapitulasi Kondisi & Nilai Aset</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400">Agregat kondisi fisik (Baik/Rusak) dan rekapitulasi nilai aset sekolah.</p>
                </div>
            </div>
            <div class="flex gap-2.5">
                <button @click="cetak" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-[#499a13] hover:bg-[#3d8210] text-xs font-bold text-white border-0 cursor-pointer shadow-md transition-colors">
                    <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                    Cetak Laporan Rekapitulasi
                </button>
            </div>
        </div>

        <!-- Toolbar Screen Only -->
        <div class="print-hide bg-white dark:bg-[#111827] rounded-xl border border-slate-200 dark:border-[#1f293d] p-3.5 mb-6 flex gap-4 items-center flex-wrap justify-between shadow-xs">
            <div class="flex gap-2">
                <button 
                    @click="activeTab = 'kategori'"
                    class="px-4 py-2 rounded-[9px] border text-[13px] font-bold cursor-pointer transition-colors"
                    :class="activeTab === 'kategori' 
                        ? 'border-[#499a13] bg-[#f3fbee] dark:bg-[#499a13]/20 text-[#35740d] dark:text-[#a3e635]' 
                        : 'border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] text-slate-500 dark:text-slate-400 hover:bg-slate-50 dark:hover:bg-[#1f293d]'">
                    Berdasarkan Kategori Golongan
                </button>
                <button 
                    @click="activeTab = 'ruangan'"
                    class="px-4 py-2 rounded-[9px] border text-[13px] font-bold cursor-pointer transition-colors"
                    :class="activeTab === 'ruangan' 
                        ? 'border-[#499a13] bg-[#f3fbee] dark:bg-[#499a13]/20 text-[#35740d] dark:text-[#a3e635]' 
                        : 'border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] text-slate-500 dark:text-slate-400 hover:bg-slate-50 dark:hover:bg-[#1f293d]'">
                    Berdasarkan Lokasi Ruangan
                </button>
            </div>

            <div class="flex gap-2.5 items-center">
                <label class="text-[13px] font-bold text-slate-800 dark:text-slate-200">Tahun Pelaporan:</label>
                <select v-model="tahun" class="px-3 py-1.5 rounded-lg border border-slate-200 dark:border-[#1f293d] text-[13px] text-slate-700 dark:text-slate-200 outline-none bg-white dark:bg-[#162032] min-w-[110px]">
                    <option value="2026">2026</option>
                    <option value="2025">2025</option>
                    <option value="2024">2024</option>
                </select>
            </div>
        </div>

        <!-- Area Cetak Laporan -->
        <div id="print-area" class="bg-white dark:bg-[#111827] p-8 md:p-10 border border-slate-200 dark:border-[#1f293d] rounded-2xl max-w-[215mm] mx-auto shadow-xs">
            <!-- Kop Surat Resmi -->
            <KopSurat />

            <!-- Judul Dokumen -->
            <div style="text-align:center;margin-bottom:24px;">
                <h3 style="font-size:16px;font-weight:800;color:#000;margin-bottom:2px;text-transform:uppercase;letter-spacing:0.5px;">
                    REKAPITULASI BUKU INVENTARIS ASET
                </h3>
                <p style="font-size:13px;color:#000;font-weight:700;text-transform:uppercase;margin:0;">
                    BERDASARKAN {{ activeTab === 'kategori' ? 'GOLONGAN BARANG' : 'LOKASI RUANGAN' }} - TAHUN {{ tahun }}
                </p>
                <p style="font-size:11px;color:#333;margin-top:4px;">Provinsi: Gorontalo | Satuan Pendidikan: SMK Negeri 1 Gorontalo</p>
            </div>

            <!-- Tabel Rekapitulasi Sesuai Data Riil -->
            <table class="report-table" style="width:100%;border-collapse:collapse;font-size:11px;color:#000;border:1px solid #000;">
                <thead>
                    <tr style="background:#f8fafc;">
                        <th rowspan="2" style="border:1px solid #000;padding:8px 6px;text-align:center;width:40px;">NO</th>
                        <th rowspan="2" style="border:1px solid #000;padding:8px;text-align:left;">
                            {{ activeTab === 'kategori' ? 'GOLONGAN / KATEGORI BARANG' : 'LOKASI RUANGAN / LAB' }}
                        </th>
                        <th colspan="3" style="border:1px solid #000;padding:6px;text-align:center;">RINCIAN KONDISI BARANG</th>
                        <th rowspan="2" style="border:1px solid #000;padding:8px;text-align:center;width:80px;">TOTAL UNIT</th>
                        <th rowspan="2" style="border:1px solid #000;padding:8px;text-align:right;width:150px;">TOTAL NILAI PEROLEHAN (Rp)</th>
                    </tr>
                    <tr style="background:#f1f5f9;font-size:10px;">
                        <th style="border:1px solid #000;padding:6px;text-align:center;width:75px;">BAIK (B)</th>
                        <th style="border:1px solid #000;padding:6px;text-align:center;width:75px;">RUSAK RINGAN</th>
                        <th style="border:1px solid #000;padding:6px;text-align:center;width:75px;">RUSAK BERAT</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-if="rekapData.length === 0">
                        <td colspan="7" style="border:1px solid #000;padding:24px;text-align:center;color:#64748b;font-style:italic;">
                            Belum ada data inventaris yang terdaftar dalam sistem.
                        </td>
                    </tr>
                    <tr v-for="(item, index) in rekapData" :key="item.id">
                        <td style="border:1px solid #000;padding:8px 6px;text-align:center;">{{ index + 1 }}</td>
                        <td style="border:1px solid #000;padding:8px;font-weight:600;">
                            {{ activeTab === 'kategori' ? item.golongan : item.ruangan }}
                            <span v-if="activeTab === 'ruangan'" style="font-size:9.5px;color:#475569;display:block;font-weight:normal;">({{ item.kodeRuangan }})</span>
                        </td>
                        <td style="border:1px solid #000;padding:8px;text-align:center;color:#166534;font-weight:600;">{{ item.kondisiBaik }}</td>
                        <td style="border:1px solid #000;padding:8px;text-align:center;color:#92400e;font-weight:600;">{{ item.kondisiRusakRingan }}</td>
                        <td style="border:1px solid #000;padding:8px;text-align:center;color:#991b1b;font-weight:600;">{{ item.kondisiRusakBerat }}</td>
                        <td style="border:1px solid #000;padding:8px;text-align:center;font-weight:700;">{{ item.totalItem }}</td>
                        <td style="border:1px solid #000;padding:8px;text-align:right;font-weight:600;">{{ item.totalNilai.toLocaleString('id-ID') }}</td>
                    </tr>
                    <!-- Row Total Keseluruhan -->
                    <tr style="background:#f8fafc;font-weight:800;">
                        <td colspan="2" style="border:1px solid #000;padding:10px 8px;text-align:center;">TOTAL KESELURUHAN</td>
                        <td style="border:1px solid #000;padding:10px;text-align:center;color:#166534;">{{ totalBaik }}</td>
                        <td style="border:1px solid #000;padding:10px;text-align:center;color:#92400e;">{{ totalRusakRingan }}</td>
                        <td style="border:1px solid #000;padding:10px;text-align:center;color:#991b1b;">{{ totalRusakBerat }}</td>
                        <td style="border:1px solid #000;padding:10px;text-align:center;color:#0f172a;">{{ grandTotalItem }}</td>
                        <td style="border:1px solid #000;padding:10px;text-align:right;color:#0f172a;">{{ grandTotalNilai.toLocaleString('id-ID') }}</td>
                    </tr>
                </tbody>
            </table>

            <!-- Signatures Resmi Sesuai Sistem -->
            <div style="display:flex;justify-content:flex-end;margin-top:48px;padding:0 30px;font-size:11.5px;color:#000;page-break-inside:avoid;">
                <div style="text-align:center;width:240px;">
                    <p style="margin:0 0 4px 0;line-height:1.4;">Gorontalo, {{ todayDateFormatted }}<br/><strong>Waka Sarana &amp; Prasarana</strong></p>
                    <div style="height: 48px; margin: 4px auto; text-align: center; display: flex; align-items: center; justify-content: center;">
                        <img v-if="props.ttdWakaUri" :src="props.ttdWakaUri" alt="QR Tanda Tangan Digital Waka Sarpras" style="width: 44px; height: 44px; display: inline-block; vertical-align: middle;" />
                        <div v-else style="height: 44px;"></div>
                    </div>
                    <p style="font-weight:700;text-decoration:underline;margin:0;">Sendy Trias Nugraha, S.Kom</p>
                    <p style="margin:2px 0 0 0;">NIP. 198301042015021001</p>
                </div>
            </div>
        </div>

    </AuthenticatedLayout>
</template>

<style>
/* Format Cetak Rekapitulasi: A4 Portrait */
@media print {
    @page {
        size: A4 portrait;
        margin: 10mm;
    }

    aside,
    .sidebar-wrapper,
    .navbar-header,
    nav,
    .print-hide,
    .no-print {
        display: none !important;
        visibility: hidden !important;
        height: 0 !important;
        width: 0 !important;
        overflow: hidden !important;
    }

    #print-area {
        position: static !important;
        left: auto !important;
        top: auto !important;
        width: 100% !important;
        max-width: 100% !important;
        margin: 0 !important;
        padding: 0 !important;
        border: none !important;
        box-shadow: none !important;
        background: #ffffff !important;
        color: #000000 !important;
    }

    #print-area table {
        width: 100% !important;
        border-collapse: collapse !important;
    }

    #print-area th,
    #print-area td {
        border: 1px solid #000000 !important;
        color: #000000 !important;
    }

    #print-area thead th {
        background-color: #f1f5f9 !important;
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
    }
}
</style>
