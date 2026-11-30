<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import KopSurat from '@/Components/KopSurat.vue';
import { Head, Link } from '@inertiajs/vue3';
import { ref, computed, watch, onMounted } from 'vue';

const props = defineProps({
    ruangansProp: {
        type: Array,
        default: () => []
    },
    ttdWakaUri: {
        type: String,
        default: ''
    }
});

const selectRuangan = ref(props.ruangansProp[0]?.id || '');

onMounted(() => {
    const params = new URLSearchParams(window.location.search);
    const rId = params.get('ruangan');
    if (rId) {
        selectRuangan.value = Number(rId) || rId;
    }
});

watch(() => props.ruangansProp, (newVal) => {
    if (!selectRuangan.value && newVal.length > 0) {
        selectRuangan.value = newVal[0].id;
    }
}, { immediate: true });

const currentRuangan = computed(() => {
    return props.ruangansProp.find(r => r.id === Number(selectRuangan.value) || r.id === selectRuangan.value) || props.ruangansProp[0] || null;
});

const kirData = computed(() => {
    return currentRuangan.value?.items || [];
});

const totalItemCount = computed(() => {
    return kirData.value.reduce((acc, curr) => acc + (Number(curr.jumlah) || 1), 0);
});

const totalNilaiRuangan = computed(() => {
    return kirData.value.reduce((acc, curr) => acc + (Number(curr.totalNilai) || 0), 0);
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
    <Head title="KIR (Kartu Inventaris Ruangan)" />
    <AuthenticatedLayout page-title="Laporan">

        <!-- Top Actions Screen Only -->
        <div class="print-hide flex items-center justify-between mb-5 flex-wrap gap-3">
            <div class="flex items-center gap-3">
                <Link href="/laporan" class="w-9 h-9 rounded-xl bg-white dark:bg-[#162032] border border-slate-200 dark:border-[#1f293d] inline-flex items-center justify-center text-slate-600 dark:text-slate-300 hover:border-slate-300 dark:hover:border-slate-600 transition-colors">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
                </Link>
                <div>
                    <h2 class="text-xl font-extrabold text-slate-900 dark:text-white mb-0.5">Kartu Inventaris Ruangan (KIR)</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400">Lembar inventaris per ruangan/lab untuk dicetak dan dipajang di dinding ruangan.</p>
                </div>
            </div>
            <div class="flex gap-2.5">
                <button @click="cetak" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-[#499a13] hover:bg-[#3d8210] text-xs font-bold text-white border-0 cursor-pointer shadow-md transition-colors">
                    <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                    Cetak Lembar KIR Tempel
                </button>
            </div>
        </div>

        <!-- Ruangan Selector Screen Only -->
        <div class="print-hide bg-white dark:bg-[#111827] rounded-xl border border-slate-200 dark:border-[#1f293d] p-4 mb-6 flex gap-3 items-center flex-wrap shadow-xs">
            <label class="text-[13px] font-bold text-slate-800 dark:text-slate-200">Pilih Lokasi Ruangan:</label>
            <select v-model="selectRuangan" class="px-3.5 py-2 rounded-lg border border-slate-200 dark:border-[#1f293d] text-[13px] font-semibold text-slate-700 dark:text-slate-200 outline-none bg-white dark:bg-[#162032] min-w-[320px]">
                <option v-if="props.ruangansProp.length === 0" value="">Belum ada data ruangan</option>
                <option v-for="r in props.ruangansProp" :key="r.id" :value="r.id">
                    {{ r.nama }} ({{ r.kode }}) - {{ r.items.length }} Barang Terdata
                </option>
            </select>
            <span class="text-xs text-slate-500 dark:text-slate-400 sm:ml-auto">
                Total: <strong class="text-slate-800 dark:text-slate-200">{{ currentRuangan?.items?.length || 0 }} jenis aset</strong> ({{ totalItemCount }} unit) | Nilai: <strong class="text-slate-800 dark:text-slate-200">Rp {{ totalNilaiRuangan.toLocaleString('id-ID') }}</strong>
            </span>
        </div>

        <!-- Area Cetak KIR -->
        <div id="print-area" class="bg-white dark:bg-[#111827] p-7 md:p-9 border border-slate-200 dark:border-[#1f293d] rounded-2xl overflow-x-auto shadow-xs">
            <!-- Kop Surat Resmi -->
            <KopSurat :landscape="true" />

            <!-- Judul Dokumen -->
            <div style="text-align:center;margin-bottom:24px;">
                <h3 style="font-size:16px;font-weight:800;color:#000;margin-bottom:2px;text-transform:uppercase;letter-spacing:0.5px;">KARTU INVENTARIS RUANGAN (K.I.R)</h3>
                <p style="font-size:12px;color:#000;font-weight:600;margin:0;">LEMBAR KENDALI INVENTARIS FISIK RUANGAN</p>
            </div>

            <!-- Identitas Ruangan Nyata -->
            <div style="display:flex;justify-content:space-between;margin-bottom:18px;font-size:11px;color:#000;">
                <table style="width:48%;border-collapse:collapse;">
                    <tr>
                        <td style="width:130px;padding:3px 0;">PROVINSI</td>
                        <td style="width:10px;">:</td>
                        <td style="font-weight:700;">GORONTALO</td>
                    </tr>
                    <tr>
                        <td style="padding:3px 0;">KOTA / KABUPATEN</td>
                        <td>:</td>
                        <td style="font-weight:700;">KOTA GORONTALO</td>
                    </tr>
                    <tr>
                        <td style="padding:3px 0;">UNIT KERJA</td>
                        <td>:</td>
                        <td style="font-weight:700;">SMK NEGERI 1 GORONTALO</td>
                    </tr>
                </table>

                <table style="width:48%;border-collapse:collapse;">
                    <tr>
                        <td style="width:130px;padding:3px 0;">RUANGAN / LAB</td>
                        <td style="width:10px;">:</td>
                        <td style="font-weight:700;text-transform:uppercase;">{{ currentRuangan?.nama || '-' }}</td>
                    </tr>
                    <tr>
                        <td style="padding:3px 0;">KODE RUANGAN</td>
                        <td>:</td>
                        <td style="font-weight:700;">{{ currentRuangan?.kode || '-' }}</td>
                    </tr>
                    <tr>
                        <td style="padding:3px 0;">PROGRAM KEAHLIAN</td>
                        <td>:</td>
                        <td style="font-weight:700;">{{ currentRuangan?.programKeahlian || '-' }}</td>
                    </tr>
                </table>
            </div>

            <!-- Tabel Barang Nyata di Ruangan -->
            <table class="report-table" style="width:100%;border-collapse:collapse;font-size:10px;color:#000;border:1px solid #000;">
                <thead>
                    <tr style="background:#f8fafc;">
                        <th style="border:1px solid #000;padding:6px 4px;text-align:center;width:30px;">NO</th>
                        <th style="border:1px solid #000;padding:6px 4px;text-align:center;">KODE BARANG</th>
                        <th style="border:1px solid #000;padding:6px 4px;text-align:center;">REGISTER</th>
                        <th style="border:1px solid #000;padding:6px 6px;text-align:left;">JENIS / NAMA BARANG</th>
                        <th style="border:1px solid #000;padding:6px 4px;text-align:left;">MEREK / TIPE</th>
                        <th style="border:1px solid #000;padding:6px 4px;text-align:left;">SPESIFIKASI</th>
                        <th style="border:1px solid #000;padding:6px 4px;text-align:center;">KATEGORI</th>
                        <th style="border:1px solid #000;padding:6px 4px;text-align:center;">TAHUN</th>
                        <th style="border:1px solid #000;padding:6px 4px;text-align:center;">JUMLAH</th>
                        <th style="border:1px solid #000;padding:6px 4px;text-align:center;">KONDISI</th>
                        <th style="border:1px solid #000;padding:6px 6px;text-align:right;">HARGA (Rp)</th>
                        <th style="border:1px solid #000;padding:6px 6px;text-align:right;">TOTAL NILAI (Rp)</th>
                        <th style="border:1px solid #000;padding:6px 4px;text-align:left;">KETERANGAN</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-if="kirData.length === 0">
                        <td colspan="13" style="border:1px solid #000;padding:24px;text-align:center;color:#64748b;font-style:italic;">
                            Belum ada aset modal yang ditempatkan di ruangan ini.
                        </td>
                    </tr>
                    <tr v-for="item in kirData" :key="item.id">
                        <td style="border:1px solid #000;padding:5px 4px;text-align:center;">{{ item.nomorUrut }}</td>
                        <td style="border:1px solid #000;padding:5px 4px;text-align:center;font-family:monospace;">{{ item.kodeBarang }}</td>
                        <td style="border:1px solid #000;padding:5px 4px;text-align:center;font-family:monospace;">{{ item.nomorRegister }}</td>
                        <td style="border:1px solid #000;padding:5px 6px;font-weight:600;">{{ item.namaBarang }}</td>
                        <td style="border:1px solid #000;padding:5px 4px;">{{ item.merk }}</td>
                        <td style="border:1px solid #000;padding:5px 4px;">{{ item.spesifikasi }}</td>
                        <td style="border:1px solid #000;padding:5px 4px;text-align:center;">{{ item.kategori }}</td>
                        <td style="border:1px solid #000;padding:5px 4px;text-align:center;">{{ item.tahun }}</td>
                        <td style="border:1px solid #000;padding:5px 4px;text-align:center;white-space:nowrap;">{{ item.jumlah }} {{ item.satuan }}</td>
                        <td style="border:1px solid #000;padding:5px 4px;text-align:center;font-weight:600;">{{ item.kondisi }}</td>
                        <td style="border:1px solid #000;padding:5px 6px;text-align:right;">{{ item.harga.toLocaleString('id-ID') }}</td>
                        <td style="border:1px solid #000;padding:5px 6px;text-align:right;font-weight:600;">{{ item.totalNilai.toLocaleString('id-ID') }}</td>
                        <td style="border:1px solid #000;padding:5px 4px;">{{ item.keterangan }}</td>
                    </tr>
                    <!-- Total Ruangan -->
                    <tr style="background:#f8fafc;font-weight:700;">
                        <td colspan="8" style="border:1px solid #000;padding:6px;text-align:right;">TOTAL INVENTARIS RUANGAN:</td>
                        <td style="border:1px solid #000;padding:6px;text-align:center;">{{ totalItemCount }}</td>
                        <td colspan="2" style="border:1px solid #000;padding:6px;"></td>
                        <td style="border:1px solid #000;padding:6px;text-align:right;color:#000;">{{ totalNilaiRuangan.toLocaleString('id-ID') }}</td>
                        <td style="border:1px solid #000;padding:6px;"></td>
                    </tr>
                </tbody>
            </table>

            <!-- Tanda Tangan Sesuai Struktur Sekolah -->
            <div style="display:flex;justify-content:flex-end;margin-top:40px;padding:0 20px;font-size:11px;color:#000;page-break-inside:avoid;">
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
/* Format Cetak KIR: A4 Landscape */
@media print {
    @page {
        size: A4 landscape;
        margin: 8mm 10mm;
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
