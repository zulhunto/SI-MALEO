<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import KopSurat from '@/Components/KopSurat.vue';
import { Head, Link } from '@inertiajs/vue3';
import { ref, computed } from 'vue';

const props = defineProps({
    kibDataProp: {
        type: Array,
        default: () => []
    },
    kategoris: {
        type: Array,
        default: () => []
    },
    ruangans: {
        type: Array,
        default: () => []
    },
    tahuns: {
        type: Array,
        default: () => []
    },
    ttdWakaUri: {
        type: String,
        default: ''
    }
});

const search = ref('');
const filterKategori = ref('');
const filterRuangan = ref('');
const filterKondisi = ref('');
const filterTahun = ref('');

const kibData = computed(() => {
    return props.kibDataProp.filter(item => {
        const q = search.value.toLowerCase().trim();
        const matchSearch = !q || 
            (item.namaBarang || '').toLowerCase().includes(q) || 
            (item.kodeBarang || '').toLowerCase().includes(q) || 
            (item.kodeAset || '').toLowerCase().includes(q) ||
            (item.merk || '').toLowerCase().includes(q);

        const matchKategori = !filterKategori.value || item.kategori === filterKategori.value;
        const matchRuangan = !filterRuangan.value || item.ruangan === filterRuangan.value;
        const matchKondisi = !filterKondisi.value || item.kondisi.toLowerCase() === filterKondisi.value.toLowerCase();
        const matchTahun = !filterTahun.value || String(item.tahunBeli) === String(filterTahun.value);

        return matchSearch && matchKategori && matchRuangan && matchKondisi && matchTahun;
    });
});

const totalNilaiFiltered = computed(() => {
    return kibData.value.reduce((acc, curr) => acc + (Number(curr.totalNilai) || 0), 0);
});

const totalJumlahFiltered = computed(() => {
    return kibData.value.reduce((acc, curr) => acc + (Number(curr.jumlah) || 1), 0);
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
    <Head title="Buku Induk Aset (KIB)" />
    <AuthenticatedLayout page-title="Laporan">

        <!-- Header Screen Only -->
        <div class="print-hide flex items-center justify-between mb-5 flex-wrap gap-3">
            <div class="flex items-center gap-3">
                <Link href="/laporan" class="w-9 h-9 rounded-xl bg-white dark:bg-[#162032] border border-slate-200 dark:border-[#1f293d] inline-flex items-center justify-center text-slate-600 dark:text-slate-300 hover:border-slate-300 dark:hover:border-slate-600 transition-colors">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
                </Link>
                <div>
                    <h2 class="text-xl font-extrabold text-slate-900 dark:text-white mb-0.5">Buku Induk Inventaris (KIB)</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400">Laporan resmi buku induk aset modal terdaftar sesuai basis data sekolah.</p>
                </div>
            </div>
            <div class="flex gap-2.5">
                <button @click="cetak" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-[#499a13] hover:bg-[#3d8210] text-xs font-bold text-white border-0 cursor-pointer shadow-md transition-colors">
                    <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                    Cetak / Simpan PDF
                </button>
            </div>
        </div>

        <!-- Filter Bar Screen Only -->
        <div class="print-hide bg-white dark:bg-[#111827] rounded-xl border border-slate-200 dark:border-[#1f293d] p-4 mb-6 flex gap-3 flex-wrap items-center shadow-xs">
            <!-- Cari -->
            <input v-model="search" type="text" placeholder="Cari nama, kode aset, atau merek..." class="px-3 py-2 rounded-lg border border-slate-200 dark:border-[#1f293d] text-[13px] text-slate-800 dark:text-slate-200 outline-none flex-1 min-w-[220px] bg-white dark:bg-[#162032]" />

            <!-- Kategori Nyata -->
            <select v-model="filterKategori" class="px-3 py-2 rounded-lg border border-slate-200 dark:border-[#1f293d] text-[13px] text-slate-800 dark:text-slate-200 outline-none bg-white dark:bg-[#162032] min-w-[160px]">
                <option value="">Semua Kategori</option>
                <option v-for="kat in props.kategoris" :key="kat" :value="kat">{{ kat }}</option>
            </select>

            <!-- Ruangan Nyata -->
            <select v-model="filterRuangan" class="px-3 py-2 rounded-lg border border-slate-200 dark:border-[#1f293d] text-[13px] text-slate-800 dark:text-slate-200 outline-none bg-white dark:bg-[#162032] min-w-[160px]">
                <option value="">Semua Ruangan</option>
                <option v-for="r in props.ruangans" :key="r.id" :value="r.nama_ruangan">{{ r.nama_ruangan }}</option>
            </select>

            <!-- Kondisi -->
            <select v-model="filterKondisi" class="px-3 py-2 rounded-lg border border-slate-200 dark:border-[#1f293d] text-[13px] text-slate-800 dark:text-slate-200 outline-none bg-white dark:bg-[#162032]">
                <option value="">Semua Kondisi</option>
                <option value="baik">Baik</option>
                <option value="rusak ringan">Rusak Ringan</option>
                <option value="rusak berat">Rusak Berat</option>
            </select>

            <!-- Tahun -->
            <select v-model="filterTahun" class="px-3 py-2 rounded-lg border border-slate-200 dark:border-[#1f293d] text-[13px] text-slate-800 dark:text-slate-200 outline-none bg-white dark:bg-[#162032]">
                <option value="">Semua Tahun</option>
                <option v-for="th in props.tahuns" :key="th" :value="th">{{ th }}</option>
            </select>

            <button v-if="search || filterKategori || filterRuangan || filterKondisi || filterTahun" 
                @click="search = ''; filterKategori = ''; filterRuangan = ''; filterKondisi = ''; filterTahun = '';"
                class="px-3 py-2 rounded-lg border border-slate-300 dark:border-[#1f293d] bg-slate-50 dark:bg-[#162032] text-xs text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-[#1f293d] cursor-pointer transition-colors">
                Reset Filter
            </button>
        </div>

        <!-- Area Cetak Laporan -->
        <div id="print-area" class="bg-white dark:bg-[#111827] p-6 md:p-8 border border-slate-200 dark:border-[#1f293d] rounded-2xl overflow-x-auto shadow-xs">
            <!-- Kop Surat Resmi -->
            <KopSurat :landscape="true" />

            <!-- Judul Dokumen -->
            <div style="text-align:center;margin-bottom:20px;">
                <h3 style="font-size:15px;font-weight:800;color:#000;margin-bottom:3px;text-transform:uppercase;letter-spacing:0.5px;">BUKU INDUK INVENTARIS ASET (KIB)</h3>
                <p style="font-size:12px;color:#000;font-weight:600;margin:0;">DAFTAR REKAPITULASI ASET MODAL SMKN 1 GORONTALO</p>
                <p style="font-size:11px;color:#333;margin-top:4px;">Provinsi: Gorontalo | Satuan Pendidikan: SMK Negeri 1 Gorontalo | Filter: {{ filterKategori || 'Semua Golongan' }}</p>
            </div>

            <!-- Tabel Data Nyata -->
            <table class="report-table" style="width:100%;border-collapse:collapse;font-size:10px;color:#000;border:1px solid #000;">
                <thead>
                    <tr style="background:#f8fafc;">
                        <th style="border:1px solid #000;padding:6px 4px;text-align:center;width:30px;">No</th>
                        <th style="border:1px solid #000;padding:6px 4px;text-align:center;">Kode Aset</th>
                        <th style="border:1px solid #000;padding:6px 4px;text-align:center;">Kode Barang</th>
                        <th style="border:1px solid #000;padding:6px 4px;text-align:center;">Register</th>
                        <th style="border:1px solid #000;padding:6px 6px;text-align:left;">Nama Barang / Aset</th>
                        <th style="border:1px solid #000;padding:6px 4px;text-align:left;">Merek / Tipe</th>
                        <th style="border:1px solid #000;padding:6px 4px;text-align:left;">Spesifikasi</th>
                        <th style="border:1px solid #000;padding:6px 4px;text-align:center;">Kategori</th>
                        <th style="border:1px solid #000;padding:6px 4px;text-align:center;">Tahun</th>
                        <th style="border:1px solid #000;padding:6px 4px;text-align:center;">Asal Usul</th>
                        <th style="border:1px solid #000;padding:6px 4px;text-align:center;">Ruangan</th>
                        <th style="border:1px solid #000;padding:6px 4px;text-align:center;">Jumlah</th>
                        <th style="border:1px solid #000;padding:6px 4px;text-align:center;">Kondisi</th>
                        <th style="border:1px solid #000;padding:6px 6px;text-align:right;">Harga Satuan (Rp)</th>
                        <th style="border:1px solid #000;padding:6px 6px;text-align:right;">Total Nilai (Rp)</th>
                        <th style="border:1px solid #000;padding:6px 4px;text-align:left;">Keterangan</th>
                    </tr>
                    <!-- Penomoran Kolom Standar Dokumen Negara -->
                    <tr style="background:#f1f5f9;font-size:9px;">
                        <th v-for="i in 16" :key="i" style="border:1px solid #000;padding:2px;text-align:center;font-weight:normal;">{{ i }}</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-if="kibData.length === 0">
                        <td colspan="16" style="border:1px solid #000;padding:24px;text-align:center;color:#64748b;font-style:italic;">
                            Tidak ada data inventaris yang sesuai dengan filter pencarian.
                        </td>
                    </tr>
                    <tr v-for="(item, index) in kibData" :key="item.id">
                        <td style="border:1px solid #000;padding:5px 4px;text-align:center;">{{ index + 1 }}</td>
                        <td style="border:1px solid #000;padding:5px 4px;text-align:center;font-family:monospace;font-size:9.5px;">{{ item.kodeAset }}</td>
                        <td style="border:1px solid #000;padding:5px 4px;text-align:center;font-family:monospace;font-size:9.5px;">{{ item.kodeBarang }}</td>
                        <td style="border:1px solid #000;padding:5px 4px;text-align:center;font-family:monospace;">{{ item.register }}</td>
                        <td style="border:1px solid #000;padding:5px 6px;font-weight:600;">{{ item.namaBarang }}</td>
                        <td style="border:1px solid #000;padding:5px 4px;">{{ item.merk }}</td>
                        <td style="border:1px solid #000;padding:5px 4px;">{{ item.spesifikasi }}</td>
                        <td style="border:1px solid #000;padding:5px 4px;text-align:center;">{{ item.kategori }}</td>
                        <td style="border:1px solid #000;padding:5px 4px;text-align:center;">{{ item.tahunBeli }}</td>
                        <td style="border:1px solid #000;padding:5px 4px;text-align:center;">{{ item.asalUsul }}</td>
                        <td style="border:1px solid #000;padding:5px 4px;text-align:center;">{{ item.ruangan }}</td>
                        <td style="border:1px solid #000;padding:5px 4px;text-align:center;white-space:nowrap;">{{ item.jumlah }} {{ item.satuan }}</td>
                        <td style="border:1px solid #000;padding:5px 4px;text-align:center;">
                            <span :style="{
                                color: item.kondisi.toLowerCase() === 'baik' ? '#15803d' : item.kondisi.toLowerCase().includes('berat') ? '#b91c1c' : '#b45309',
                                fontWeight: '700'
                            }">
                                {{ item.kondisi }}
                            </span>
                        </td>
                        <td style="border:1px solid #000;padding:5px 6px;text-align:right;">{{ item.hargaSatuan.toLocaleString('id-ID') }}</td>
                        <td style="border:1px solid #000;padding:5px 6px;text-align:right;font-weight:600;">{{ item.totalNilai.toLocaleString('id-ID') }}</td>
                        <td style="border:1px solid #000;padding:5px 4px;">{{ item.keterangan }}</td>
                    </tr>
                    <!-- Total Row -->
                    <tr style="background:#f8fafc;font-weight:700;">
                        <td colspan="11" style="border:1px solid #000;padding:6px;text-align:right;">TOTAL REKAPITULASI:</td>
                        <td style="border:1px solid #000;padding:6px;text-align:center;">{{ totalJumlahFiltered }}</td>
                        <td style="border:1px solid #000;padding:6px;"></td>
                        <td style="border:1px solid #000;padding:6px;"></td>
                        <td style="border:1px solid #000;padding:6px;text-align:right;color:#000;">{{ totalNilaiFiltered.toLocaleString('id-ID') }}</td>
                        <td style="border:1px solid #000;padding:6px;"></td>
                    </tr>
                </tbody>
            </table>

            <!-- Tanda Tangan Resmi Sesuai Sistem -->
            <div style="display:flex;justify-content:flex-end;margin-top:36px;padding:0 30px;font-size:11px;color:#000;page-break-inside:avoid;">
                <div style="text-align:center;width:260px;">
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
/* Format Cetak KIB: A4 Landscape */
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
