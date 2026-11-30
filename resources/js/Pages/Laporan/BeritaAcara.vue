<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import KopSurat from '@/Components/KopSurat.vue';
import { Head, Link } from '@inertiajs/vue3';
import { ref, computed, watch } from 'vue';

const props = defineProps({
    documentsProp: {
        type: Array,
        default: () => []
    },
    ttdWakaUri: {
        type: String,
        default: ''
    }
});

const filterTipe = ref('all');
const selectedDocId = ref('');

// Filter daftar dokumen berdasarkan tipe
const filteredDocs = computed(() => {
    if (filterTipe.value === 'all') return props.documentsProp;
    return props.documentsProp.filter(d => d.tipe === filterTipe.value);
});

// Watch perubahan filter untuk memilih dokumen pertama secara otomatis
watch(filteredDocs, (newDocs) => {
    if (newDocs && newDocs.length > 0) {
        if (!newDocs.find(d => d.id === selectedDocId.value)) {
            selectedDocId.value = newDocs[0].id;
        }
    } else {
        selectedDocId.value = '';
    }
}, { immediate: true });

// Dokumen yang sedang aktif ditampilkan
const currentDoc = computed(() => {
    return props.documentsProp.find(d => d.id === selectedDocId.value) || filteredDocs.value[0] || null;
});

function cetak() {
    window.print();
}

function bukaPrintPreview() {
    if (currentDoc.value) {
        window.open('/laporan/berita-acara/cetak?doc_id=' + encodeURIComponent(currentDoc.value.id), '_blank');
    }
}

function isWakaSigner(party) {
    if (!party) return false;
    const nama = (party.nama || '').toLowerCase();
    const sigSub = (party.sig_sub || '').toLowerCase();
    const sigRole = (party.sig_role || '').toLowerCase();
    return nama.includes('sendy') || sigSub.includes('sarpras') || sigSub.includes('sarana') || sigRole.includes('sarpras');
}

function getSignerQr(party) {
    if (!party) return '';
    if (isWakaSigner(party)) {
        return currentDoc.value?.ttd_waka_uri || props.ttdWakaUri || '';
    }
    const uri = party.ttd_penerima_uri || '';
    if (typeof uri === 'string' && (uri.trim().startsWith('<svg') || uri.trim().startsWith('<?xml'))) {
        try {
            return 'data:image/svg+xml;base64,' + btoa(unescape(encodeURIComponent(uri)));
        } catch (e) {
            return '';
        }
    }
    return uri;
}
</script>

<template>
    <Head title="Berita Acara Laporan" />
    <AuthenticatedLayout page-title="Laporan">

        <!-- Top Screen Actions -->
        <div class="print-hide flex items-center justify-between mb-5 flex-wrap gap-3">
            <div class="flex items-center gap-3">
                <Link href="/laporan" class="w-9 h-9 rounded-xl bg-white dark:bg-[#162032] border border-slate-200 dark:border-[#1f293d] inline-flex items-center justify-center text-slate-600 dark:text-slate-300 hover:border-slate-300 dark:hover:border-slate-600 transition-colors shadow-xs">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
                </Link>
                <div>
                    <h2 class="text-xl font-extrabold text-slate-900 dark:text-white mb-0.5">Berita Acara Aset &amp; Fasilitas</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400">Dokumen resmi Berita Acara (BAST) berstandar format A4 resmi, bersih, dan rapi.</p>
                </div>
            </div>
            <div class="flex items-center gap-2 flex-wrap">
                <!-- Tombol Unduh PDF -->
                <a 
                    v-if="currentDoc"
                    :href="'/laporan/berita-acara/pdf?doc_id=' + encodeURIComponent(currentDoc.id)"
                    class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-bold text-slate-700 dark:text-slate-200 bg-white dark:bg-[#162032] border border-slate-200 dark:border-[#1f293d] hover:bg-slate-50 dark:hover:bg-[#1f293d] transition-colors shadow-xs no-underline">
                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                    Unduh PDF
                </a>

                <!-- Tombol Buka Tab Print Preview -->
                <button 
                    :disabled="!currentDoc"
                    @click="bukaPrintPreview"
                    class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-bold transition-colors shadow-xs"
                    :class="currentDoc ? 'text-slate-700 dark:text-slate-200 bg-white dark:bg-[#162032] border border-slate-200 dark:border-[#1f293d] hover:bg-slate-50 dark:hover:bg-[#1f293d] cursor-pointer' : 'text-slate-400 bg-slate-100 border border-slate-200 cursor-not-allowed'">
                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                    Print Preview
                </button>

                <!-- Tombol Cetak Dokumen -->
                <button 
                    :disabled="!currentDoc"
                    @click="cetak" 
                    class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl text-xs font-bold text-white border-0 transition-colors shadow-md"
                    :class="currentDoc ? 'bg-[#499a13] hover:bg-[#3d8210] cursor-pointer' : 'bg-slate-300 dark:bg-slate-700 cursor-not-allowed'">
                    <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                    Cetak Dokumen
                </button>
            </div>
        </div>

        <!-- Filter & Document Picker Screen Only -->
        <div class="print-hide bg-white dark:bg-[#111827] rounded-xl border border-slate-200 dark:border-[#1f293d] p-4 mb-4 flex gap-4 items-center flex-wrap shadow-xs">
            <!-- Filter Tipe -->
            <div class="flex flex-col gap-1">
                <label class="text-xs font-bold text-slate-500 dark:text-slate-400">Kategori Berita Acara:</label>
                <select v-model="filterTipe" class="px-3 py-2 rounded-lg border border-slate-200 dark:border-[#1f293d] text-[13px] text-slate-800 dark:text-slate-200 outline-none bg-white dark:bg-[#162032] min-w-[220px]">
                    <option value="all">Semua Jenis Berita Acara</option>
                    <option value="distribusi">Distribusi Penyaluran Aset</option>
                    <option value="mutasi">Mutasi Antar Ruangan</option>
                    <option value="pengeluaran_bhp">Pengeluaran BHP (Habis Pakai)</option>
                    <option value="peminjaman">Pinjam Pakai Aset</option>
                    <option value="penghapusan">Penghapusan Aset</option>
                </select>
            </div>

            <!-- Pilih Dokumen Riil -->
            <div class="flex flex-col gap-1 flex-1 min-w-[260px]">
                <label class="text-xs font-bold text-slate-500 dark:text-slate-400">Pilih Dokumen Berita Acara dari Sistem:</label>
                <select v-model="selectedDocId" :disabled="filteredDocs.length === 0" class="px-3 py-2 rounded-lg border border-slate-200 dark:border-[#1f293d] text-[13px] font-semibold text-slate-800 dark:text-slate-200 outline-none bg-white dark:bg-[#162032] w-full">
                    <option v-if="filteredDocs.length === 0" value="">Belum ada dokumen tercatat untuk kategori ini</option>
                    <option v-for="doc in filteredDocs" :key="doc.id" :value="doc.id">
                        {{ doc.nomor }} | {{ doc.tipeLabel }} ({{ doc.tanggal }}) - {{ doc.items.length }} Barang
                    </option>
                </select>
            </div>

            <div v-if="currentDoc" class="text-xs text-slate-500 dark:text-slate-400 ml-auto self-end pb-2">
                Status: 
                <span class="font-bold text-emerald-700 dark:text-emerald-400 bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800/40 px-2 py-0.5 rounded-md">
                    {{ currentDoc.kategori_badge }}
                </span>
            </div>
        </div>

        <!-- Indikator Ukuran A4 -->
        <div class="print-hide flex items-center justify-between px-1 mb-2">
            <span class="text-xs text-slate-500 dark:text-slate-400 flex items-center gap-1.5">
                <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                Ukuran Dokumen: <strong class="text-slate-700 dark:text-slate-200">A4 Portrait (210 × 297 mm)</strong>
            </span>
            <span class="text-xs text-slate-400">Format Resmi SMK Negeri 1 Gorontalo</span>
        </div>

        <!-- Jika Belum Ada Dokumen Terdaftar -->
        <div v-if="!currentDoc" class="print-hide bg-white dark:bg-[#111827] rounded-2xl border border-dashed border-slate-300 dark:border-[#1f293d] p-12 text-center shadow-xs">
            <div class="w-12 h-12 rounded-xl bg-slate-100 dark:bg-[#162032] flex items-center justify-center mx-auto mb-4 text-slate-400">
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
            </div>
            <h4 class="text-base font-bold text-slate-900 dark:text-white mb-1.5">Belum Ada Riwayat Dokumen</h4>
            <p class="text-[13px] text-slate-500 dark:text-slate-400 max-w-md mx-auto mb-4">
                Sistem belum mencatat transaksi berita acara untuk kategori yang dipilih.
            </p>
            <div class="flex gap-2.5 justify-center flex-wrap">
                <Link href="/distribusi" class="inline-flex px-4 py-2 rounded-lg bg-[#499a13] hover:bg-[#3d8210] text-white text-xs font-bold no-underline transition-colors">Buka Distribusi</Link>
                <Link href="/mutasi" class="inline-flex px-4 py-2 rounded-lg bg-slate-100 dark:bg-[#162032] border border-slate-200 dark:border-[#1f293d] text-slate-700 dark:text-slate-300 text-xs font-bold no-underline hover:bg-slate-200 dark:hover:bg-[#1f293d] transition-colors">Buka Mutasi Aset</Link>
                <Link href="/pengeluaran-bhp" class="inline-flex px-4 py-2 rounded-lg bg-slate-100 dark:bg-[#162032] border border-slate-200 dark:border-[#1f293d] text-slate-700 dark:text-slate-300 text-xs font-bold no-underline hover:bg-slate-200 dark:hover:bg-[#1f293d] transition-colors">Buka Pengeluaran BHP</Link>
            </div>
        </div>

        <!-- Area Preview Meja Kerja / Canvas Kertas A4 -->
        <div v-else class="preview-desk-wrapper py-6 px-2 sm:px-4 bg-slate-100/90 dark:bg-[#0c1424] rounded-2xl border border-slate-200/80 dark:border-slate-800 flex justify-center overflow-x-auto shadow-inner mb-8">
            <div id="print-area" class="paper-sheet">
                
                <!-- Kop Surat Resmi -->
                <KopSurat />

                <!-- Header Judul Dokumen (Standard Format Sesuai BAST Distribusi, Mutasi & BHP) -->
                <div class="document-title">
                    <h3>{{ currentDoc.judul_utama || 'BERITA ACARA' }}</h3>
                    <p v-if="currentDoc.sub_judul">{{ currentDoc.sub_judul }}</p>
                    <div class="document-no">
                        {{ currentDoc.tipe === 'mutasi' ? 'NOMOR: ' + currentDoc.nomor : 'Nomor: ' + currentDoc.nomor }}
                    </div>
                </div>

                <div class="content">
                    <!-- Kalimat Pembuka Resmi -->
                    <p v-if="currentDoc.tipe === 'mutasi'">
                        Pada hari ini 
                        <strong>{{ currentDoc.hari }}</strong>, 
                        tanggal <strong>{{ currentDoc.tgl_angka }}</strong> 
                        bulan <strong>{{ currentDoc.bulan }}</strong> 
                        tahun <strong>{{ currentDoc.tahun }}</strong>, 
                        bertempat di SMK Negeri 1 Gorontalo, kami yang bertanda tangan di bawah ini:
                    </p>
                    <p v-else>
                        Kami yang bertanda tangan dibawah ini, pada hari ini 
                        <strong>{{ currentDoc.hari }}</strong> 
                        Tanggal <strong>{{ currentDoc.tgl_angka }}</strong> 
                        Bulan <strong>{{ currentDoc.bulan }}</strong> 
                        Tahun <strong>{{ currentDoc.tahun }}</strong> :
                    </p>

                    <!-- Format Isian Para Pihak (Standard Sesuai Distribusi, Mutasi & BHP) -->
                    <div class="party-info">
                        <!-- PIHAK PERTAMA -->
                        <table class="party-table">
                            <tr>
                                <td class="party-label">Nama</td>
                                <td class="party-separator">:</td>
                                <td><strong>{{ currentDoc.pihak_penyerah.nama }}</strong></td>
                            </tr>
                            <tr v-if="currentDoc.pihak_penyerah.nip && currentDoc.pihak_penyerah.nip !== '-'">
                                <td class="party-label">NIP</td>
                                <td class="party-separator">:</td>
                                <td>{{ currentDoc.pihak_penyerah.nip }}</td>
                            </tr>
                            <tr>
                                <td class="party-label">Jabatan</td>
                                <td class="party-separator">:</td>
                                <td>{{ currentDoc.pihak_penyerah.jabatan }}</td>
                            </tr>
                            <tr v-if="currentDoc.pihak_penyerah.unit">
                                <td class="party-label">{{ currentDoc.pihak_penyerah.unit_label || (currentDoc.tipe === 'mutasi' ? 'Ruangan Asal' : 'Unit Kerja') }}</td>
                                <td class="party-separator">:</td>
                                <td>{{ currentDoc.pihak_penyerah.unit }}</td>
                            </tr>
                            <tr>
                                <td colspan="3" style="padding-top: 3px;">
                                    Selanjutnya disebut sebagai <strong>{{ currentDoc.pihak_penyerah.sebutan || 'PIHAK PERTAMA' }}</strong>
                                </td>
                            </tr>
                        </table>

                        <!-- PIHAK KEDUA -->
                        <table class="party-table" style="margin-top: 8px;">
                            <tr>
                                <td class="party-label">Nama {{ currentDoc.tipe === 'pengeluaran_bhp' ? 'Penerima' : '' }}</td>
                                <td class="party-separator">:</td>
                                <td><strong>{{ currentDoc.pihak_penerima.nama }}</strong></td>
                            </tr>
                            <tr v-if="currentDoc.pihak_penerima.nip && currentDoc.pihak_penerima.nip !== '-'">
                                <td class="party-label">NIP / Identitas</td>
                                <td class="party-separator">:</td>
                                <td>{{ currentDoc.pihak_penerima.nip }}</td>
                            </tr>
                            <tr>
                                <td class="party-label">Jabatan {{ currentDoc.tipe === 'pengeluaran_bhp' ? '/ Status' : '' }}</td>
                                <td class="party-separator">:</td>
                                <td>{{ currentDoc.pihak_penerima.jabatan }}</td>
                            </tr>
                            <tr v-if="currentDoc.pihak_penerima.unit">
                                <td class="party-label">{{ currentDoc.pihak_penerima.unit_label || (currentDoc.tipe === 'mutasi' ? 'Ruangan Tujuan' : (currentDoc.tipe === 'pengeluaran_bhp' ? 'Keperluan / Keterangan' : 'Lokasi / Ruangan')) }}</td>
                                <td class="party-separator">:</td>
                                <td>{{ currentDoc.pihak_penerima.unit }}</td>
                            </tr>
                            <tr>
                                <td colspan="3" style="padding-top: 3px;">
                                    Selanjutnya disebut sebagai <strong>{{ currentDoc.pihak_penerima.sebutan || 'PIHAK KEDUA' }}</strong>
                                </td>
                            </tr>
                        </table>
                    </div>

                    <!-- Kalimat Serah Terima Barang / Transisi -->
                    <p class="no-indent" style="text-indent: 40px !important;">
                        {{ currentDoc.transisi || 'PIHAK PERTAMA menyerahkan barang kepada PIHAK KEDUA, dan PIHAK KEDUA menyatakan telah menerima barang dari PIHAK PERTAMA berupa daftar terlampir :' }}
                    </p>

                    <!-- ================= TABEL 1: MUTASI ASET ================= -->
                    <table v-if="currentDoc.tipe === 'mutasi'" class="data-table">
                        <thead>
                            <tr>
                                <th style="width: 5%;">No.</th>
                                <th style="width: 20%;">Kode Aset</th>
                                <th style="width: 32%;">Nama Barang &amp; Spesifikasi</th>
                                <th style="width: 17%;">Ruangan Asal</th>
                                <th style="width: 17%;">Ruangan Tujuan</th>
                                <th style="width: 9%;">Jumlah</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="item in currentDoc.items" :key="item.no">
                                <td class="text-center">{{ item.no }}</td>
                                <td class="text-center" style="font-family: monospace; font-size: 11px;">{{ item.kode }}</td>
                                <td>
                                    <strong>{{ item.nama }}</strong>
                                    <div v-if="item.spesifikasi && item.spesifikasi !== '-'" class="sub-spec">{{ item.spesifikasi }}</div>
                                </td>
                                <td>{{ item.ruangan_asal }}</td>
                                <td>{{ item.ruangan_tujuan }}</td>
                                <td class="text-center font-bold">{{ item.jumlah }} Unit</td>
                            </tr>
                        </tbody>
                    </table>

                    <!-- ================= TABEL 2: DISTRIBUSI ASET ================= -->
                    <table v-else-if="currentDoc.tipe === 'distribusi'" class="data-table">
                        <thead>
                            <tr>
                                <th style="width: 6%;">No.</th>
                                <th style="width: 35%;">Nama Barang</th>
                                <th style="width: 25%;">Ruangan Tujuan</th>
                                <th style="width: 18%;">Kondisi</th>
                                <th style="width: 16%;">Jumlah</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="item in currentDoc.items" :key="item.no">
                                <td class="text-center">{{ item.no }}</td>
                                <td>
                                    <strong>{{ item.nama }}</strong>
                                    <div v-if="item.kode && item.kode !== '-'" style="font-family: monospace; font-size: 10.5px; color: #475569;">
                                        {{ item.kode }}
                                    </div>
                                    <div v-if="item.spesifikasi && item.spesifikasi !== '-'" class="sub-spec">{{ item.spesifikasi }}</div>
                                </td>
                                <td>{{ item.ruangan }}</td>
                                <td class="text-center">{{ item.kondisi }}</td>
                                <td class="text-center font-bold">{{ item.jumlah }} Unit</td>
                            </tr>
                        </tbody>
                    </table>

                    <!-- ================= TABEL 3: PENGELUARAN BHP ================= -->
                    <table v-else-if="currentDoc.tipe === 'pengeluaran_bhp'" class="data-table">
                        <thead>
                            <tr>
                                <th style="width: 6%;">No.</th>
                                <th style="width: 42%;">Nama Barang Persediaan</th>
                                <th style="width: 22%;">Kategori</th>
                                <th style="width: 15%;">Jumlah</th>
                                <th style="width: 15%;">Satuan</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="item in currentDoc.items" :key="item.no">
                                <td class="text-center">{{ item.no }}</td>
                                <td>
                                    <strong>{{ item.nama }}</strong>
                                    <div v-if="item.spesifikasi && item.spesifikasi !== '-'" class="sub-spec">{{ item.spesifikasi }}</div>
                                </td>
                                <td class="text-center">{{ item.kategori }}</td>
                                <td class="text-center font-bold">{{ item.jumlah }}</td>
                                <td class="text-center">{{ item.satuan }}</td>
                            </tr>
                        </tbody>
                    </table>

                    <!-- ================= TABEL 4: PINJAM PAKAI ================= -->
                    <table v-else-if="currentDoc.tipe === 'peminjaman'" class="data-table">
                        <thead>
                            <tr>
                                <th style="width: 5%;">No.</th>
                                <th style="width: 18%;">Kode Aset</th>
                                <th style="width: 32%;">Nama Barang &amp; Spesifikasi</th>
                                <th style="width: 8%;">Jumlah</th>
                                <th style="width: 10%;">Kondisi</th>
                                <th style="width: 13%;">Batas Kembali</th>
                                <th style="width: 14%;">Keperluan</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="item in currentDoc.items" :key="item.no">
                                <td class="text-center">{{ item.no }}</td>
                                <td class="text-center" style="font-family: monospace; font-size: 11px;">{{ item.kode }}</td>
                                <td>
                                    <strong>{{ item.nama }}</strong>
                                    <div v-if="item.spesifikasi && item.spesifikasi !== '-'" class="sub-spec">{{ item.spesifikasi }}</div>
                                </td>
                                <td class="text-center font-bold">{{ item.jumlah }} Unit</td>
                                <td class="text-center">{{ item.kondisi_awal }}</td>
                                <td class="text-center font-bold text-red-700">{{ item.batas_kembali }}</td>
                                <td>{{ item.keperluan }}</td>
                            </tr>
                        </tbody>
                    </table>

                    <!-- ================= TABEL 5: PENGHAPUSAN ================= -->
                    <table v-else class="data-table">
                        <thead>
                            <tr>
                                <th style="width: 5%;">No.</th>
                                <th style="width: 18%;">Kode Aset</th>
                                <th style="width: 30%;">Nama Barang &amp; Spesifikasi</th>
                                <th style="width: 9%;">Tahun</th>
                                <th style="width: 14%;">Kondisi Fisik</th>
                                <th style="width: 11%;">Nilai Buku</th>
                                <th style="width: 13%;">Keterangan</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="item in currentDoc.items" :key="item.no">
                                <td class="text-center">{{ item.no }}</td>
                                <td class="text-center" style="font-family: monospace; font-size: 11px;">{{ item.kode }}</td>
                                <td>
                                    <strong>{{ item.nama }}</strong>
                                    <div v-if="item.spesifikasi && item.spesifikasi !== '-'" class="sub-spec">{{ item.spesifikasi }}</div>
                                </td>
                                <td class="text-center">{{ item.tahun_pengadaan }}</td>
                                <td class="text-center font-bold text-red-700">{{ item.kondisi }}</td>
                                <td class="text-center">{{ item.nilai_perolehan }}</td>
                                <td>{{ item.alasan }}</td>
                            </tr>
                        </tbody>
                    </table>

                    <!-- Alasan Mutasi (Jika Ada) -->
                    <p v-if="currentDoc.alasan && currentDoc.tipe === 'mutasi'" class="no-indent" style="font-size: 11.5px; margin: 4px 0 8px 0; text-indent: 0 !important;">
                        <strong>Alasan Mutasi:</strong> {{ currentDoc.alasan }}
                    </p>

                    <!-- Pernyataan Penutup Resmi -->
                    <p>
                        {{ currentDoc.pernyataan }}
                    </p>
                </div>

                <!-- ================= AREA TANDA TANGAN (TTD MENYESUAIKAN TIPE) ================= -->
                <div class="signatures">
                    <!-- TIPE 1: DISTRIBUSI ASET -->
                    <table v-if="currentDoc.tipe === 'distribusi'">
                        <tr>
                            <td>
                                <p class="no-indent">Yang Menyerahkan :</p>
                                <p class="no-indent font-bold">PIHAK PERTAMA</p>
                                <div class="bast-qr-box">
                                    <img v-if="getSignerQr(currentDoc.pihak_penyerah)" :src="getSignerQr(currentDoc.pihak_penyerah)" alt="QR TTD Waka Sarpras" class="bast-qr-img" />
                                    <div v-else style="height: 48px;"></div>
                                </div>
                                <p class="no-indent sign-name"><u>{{ currentDoc.pihak_penyerah.nama }}</u></p>
                                <p class="no-indent sig-nip">NIP. {{ currentDoc.pihak_penyerah.nip }}</p>
                            </td>
                            <td>
                                <p class="no-indent">Yang Menerima :</p>
                                <p class="no-indent font-bold">PIHAK KEDUA</p>
                                <div class="bast-qr-box">
                                    <img v-if="getSignerQr(currentDoc.pihak_penerima)" :src="getSignerQr(currentDoc.pihak_penerima)" alt="QR TTD Penerima" class="bast-qr-img" />
                                    <div v-else style="height: 48px;"></div>
                                </div>
                                <p class="no-indent sign-name"><u>({{ currentDoc.pihak_penerima.nama }})</u></p>
                                <p class="no-indent sig-nip">{{ currentDoc.pihak_penerima.jabatan || 'Penanggung Jawab Ruangan' }}</p>
                            </td>
                        </tr>
                        <tr>
                            <td style="padding-top: 18px;">
                                <p class="no-indent font-bold">SAKSI I</p>
                                <div style="height: 42px;"></div>
                                <p class="no-indent">(...................................)</p>
                            </td>
                            <td style="padding-top: 18px;">
                                <p class="no-indent font-bold">SAKSI II</p>
                                <div style="height: 42px;"></div>
                                <p class="no-indent">(...................................)</p>
                            </td>
                        </tr>
                    </table>

                    <!-- TIPE 2: MUTASI ASET -->
                    <table v-else-if="currentDoc.tipe === 'mutasi'">
                        <!-- Baris 1: PJ Sebelumnya & PJ Baru -->
                        <tr>
                            <td style="width: 50%; padding: 0 10px;">
                                <p class="no-indent">Yang Menyerahkan :</p>
                                <p class="no-indent font-bold">PENANGGUNG JAWAB SEBELUMNYA</p>
                                <div class="bast-qr-box">
                                    <img v-if="getSignerQr(currentDoc.pihak_penyerah)" :src="getSignerQr(currentDoc.pihak_penyerah)" alt="QR TTD" class="bast-qr-img" />
                                    <div v-else style="height: 44px;"></div>
                                </div>
                                <p class="no-indent sign-name"><u>{{ currentDoc.pihak_penyerah.nama || '(...................................)' }}</u></p>
                                <p class="no-indent sig-nip">{{ currentDoc.pihak_penyerah.sub_info || ('PJ Ruangan ' + (currentDoc.pihak_penyerah.unit || 'Asal')) }}</p>
                            </td>
                            <td style="width: 50%; padding: 0 10px;">
                                <p class="no-indent">Yang Menerima :</p>
                                <p class="no-indent font-bold">PENANGGUNG JAWAB BARU</p>
                                <div class="bast-qr-box">
                                    <img v-if="getSignerQr(currentDoc.pihak_penerima)" :src="getSignerQr(currentDoc.pihak_penerima)" alt="QR TTD" class="bast-qr-img" />
                                    <div v-else style="height: 44px;"></div>
                                </div>
                                <p class="no-indent sign-name"><u>{{ currentDoc.pihak_penerima.nama || '(...................................)' }}</u></p>
                                <p class="no-indent sig-nip">{{ currentDoc.pihak_penyerah.sub_info ? currentDoc.pihak_penerima.sub_info : ('PJ Ruangan ' + (currentDoc.pihak_penerima.unit || 'Baru')) }}</p>
                            </td>
                        </tr>
                        <!-- Baris 2: Mengetahui Waka Sarpras (Di Tengah) -->
                        <tr>
                            <td colspan="2" style="padding-top: 18px; text-align: center;">
                                <p class="no-indent">Mengetahui &amp; Menyetujui :</p>
                                <p class="no-indent font-bold">WAKIL KEPALA SEKOLAH BIDANG SARPRAS</p>
                                <div class="bast-qr-box">
                                    <img v-if="getSignerQr(currentDoc.mengetahui)" :src="getSignerQr(currentDoc.mengetahui)" alt="QR TTD Waka" class="bast-qr-img" />
                                    <div v-else style="height: 48px;"></div>
                                </div>
                                <p class="no-indent sign-name"><u>{{ currentDoc.mengetahui?.nama || 'Sendy Trias Nugraha, S.Kom' }}</u></p>
                                <p class="no-indent sig-nip">NIP. {{ currentDoc.mengetahui?.nip || '198301042015021001' }}</p>
                            </td>
                        </tr>
                    </table>

                    <!-- TIPE 3: PENGELUARAN BHP -->
                    <table v-else-if="currentDoc.tipe === 'pengeluaran_bhp'">
                        <tr>
                            <td>
                                <p class="no-indent">Yang Menyerahkan :</p>
                                <p class="no-indent font-bold">PIHAK PERTAMA</p>
                                <div class="bast-qr-box">
                                    <img v-if="getSignerQr(currentDoc.pihak_penyerah)" :src="getSignerQr(currentDoc.pihak_penyerah)" alt="QR TTD Waka" class="bast-qr-img" />
                                    <div v-else style="height: 48px;"></div>
                                </div>
                                <p class="no-indent sign-name"><u>{{ currentDoc.pihak_penyerah.nama }}</u></p>
                                <p class="no-indent sig-nip">NIP. {{ currentDoc.pihak_penyerah.nip }}</p>
                            </td>
                            <td>
                                <p class="no-indent">Yang Menerima :</p>
                                <p class="no-indent font-bold">PIHAK KEDUA</p>
                                <div class="bast-qr-box">
                                    <img v-if="getSignerQr(currentDoc.pihak_penerima)" :src="getSignerQr(currentDoc.pihak_penerima)" alt="QR TTD Penerima" class="bast-qr-img" />
                                    <div v-else style="height: 48px;"></div>
                                </div>
                                <p class="no-indent sign-name"><u>({{ currentDoc.pihak_penerima.nama }})</u></p>
                                <p class="no-indent sig-nip">{{ currentDoc.pihak_penerima.jabatan || 'Penerima Barang' }}</p>
                            </td>
                        </tr>
                    </table>

                    <!-- TIPE 4: PINJAM PAKAI ASET -->
                    <table v-else-if="currentDoc.tipe === 'peminjaman'">
                        <tr>
                            <td>
                                <p class="no-indent">Yang Menyerahkan :</p>
                                <p class="no-indent font-bold">PENGELOLA SARPRAS</p>
                                <div class="bast-qr-box">
                                    <img v-if="getSignerQr(currentDoc.pihak_penyerah)" :src="getSignerQr(currentDoc.pihak_penyerah)" alt="QR TTD Waka" class="bast-qr-img" />
                                    <div v-else style="height: 48px;"></div>
                                </div>
                                <p class="no-indent sign-name"><u>{{ currentDoc.pihak_penyerah.nama }}</u></p>
                                <p class="no-indent sig-nip">NIP. {{ currentDoc.pihak_penyerah.nip }}</p>
                            </td>
                            <td>
                                <p class="no-indent">Yang Menerima :</p>
                                <p class="no-indent font-bold">PIHAK PEMINJAM</p>
                                <div class="bast-qr-box">
                                    <img v-if="getSignerQr(currentDoc.pihak_penerima)" :src="getSignerQr(currentDoc.pihak_penerima)" alt="QR TTD" class="bast-qr-img" />
                                    <div v-else style="height: 48px;"></div>
                                </div>
                                <p class="no-indent sign-name"><u>({{ currentDoc.pihak_penerima.nama }})</u></p>
                                <p class="no-indent sig-nip">{{ currentDoc.pihak_penerima.nip && currentDoc.pihak_penerima.nip !== '-' ? currentDoc.pihak_penerima.nip : currentDoc.pihak_penerima.jabatan }}</p>
                            </td>
                        </tr>
                    </table>

                    <!-- TIPE 5: PENGHAPUSAN ASET -->
                    <table v-else>
                        <tr>
                            <td>
                                <p class="no-indent">Tim Pemeriksa :</p>
                                <p class="no-indent font-bold">PENGURUS BARANG</p>
                                <div class="bast-qr-box">
                                    <div style="height: 48px;"></div>
                                </div>
                                <p class="no-indent sign-name"><u>{{ currentDoc.pihak_penyerah.nama }}</u></p>
                                <p class="no-indent sig-nip">{{ currentDoc.pihak_penyerah.jabatan }}</p>
                            </td>
                            <td>
                                <p class="no-indent">Ketua Tim Pemeriksa :</p>
                                <p class="no-indent font-bold">WAKA SARANA &amp; PRASARANA</p>
                                <div class="bast-qr-box">
                                    <img v-if="getSignerQr(currentDoc.pihak_penerima)" :src="getSignerQr(currentDoc.pihak_penerima)" alt="QR TTD Waka" class="bast-qr-img" />
                                    <div v-else style="height: 48px;"></div>
                                </div>
                                <p class="no-indent sign-name"><u>{{ currentDoc.pihak_penerima.nama }}</u></p>
                                <p class="no-indent sig-nip">NIP. {{ currentDoc.pihak_penerima.nip }}</p>
                            </td>
                        </tr>
                        <tr v-if="currentDoc.mengesahkan">
                            <td colspan="2" style="padding-top: 18px; text-align: center;">
                                <p class="no-indent">Menyetujui &amp; Mengesahkan :</p>
                                <p class="no-indent font-bold">KEPALA SMK NEGERI 1 GORONTALO</p>
                                <div class="bast-qr-box">
                                    <div style="height: 48px;"></div>
                                </div>
                                <p class="no-indent sign-name"><u>{{ currentDoc.mengesahkan.nama }}</u></p>
                                <p class="no-indent sig-nip">SMK Negeri 1 Gorontalo</p>
                            </td>
                        </tr>
                    </table>
                </div>

            </div>
        </div>

    </AuthenticatedLayout>
</template>

<style scoped>
/* ================= LEMBAR DOKUMEN KERTAS SESUAI BAST DISTRIBUSI, MUTASI & BHP ================= */
.paper-sheet {
    max-width: 210mm;
    width: 210mm;
    min-height: 297mm;
    box-sizing: border-box;
    background: #ffffff;
    margin: 0 auto;
    padding: 14mm 16mm 14mm 16mm;
    box-shadow: 0 4px 16px rgba(0, 0, 0, 0.08);
    border-radius: 4px;
    font-family: 'Times New Roman', Times, serif;
    font-size: 12px;
    color: #000;
    line-height: 1.15;
}

@media screen and (max-width: 840px) {
    .paper-sheet {
        width: 100%;
        min-height: auto;
        padding: 16px 12px;
    }
}

/* Header Judul Dokumen */
.document-title {
    text-align: center;
    margin: 10px 0 10px;
    font-family: 'Times New Roman', Times, serif;
}

.document-title h3 {
    margin: 0;
    font-size: 15px;
    font-weight: bold;
    text-decoration: underline;
    letter-spacing: 0.5px;
    text-transform: uppercase;
    color: #000;
    font-family: 'Times New Roman', Times, serif;
}

.document-title p {
    margin: 2px 0 0;
    font-size: 13px;
    font-weight: bold;
    letter-spacing: 0.5px;
    text-transform: uppercase;
    color: #000;
    font-family: 'Times New Roman', Times, serif;
}

.document-no {
    margin: 2px 0 0;
    font-size: 11.5px;
    font-weight: bold;
    letter-spacing: 0.5px;
    color: #000;
    font-family: 'Times New Roman', Times, serif;
}

/* Isi Dokumen */
.content {
    margin-bottom: 14px;
    text-align: justify;
    font-family: 'Times New Roman', Times, serif;
}

.content p {
    margin: 8px 0;
    text-indent: 40px;
    font-size: 12px;
    line-height: 1.15;
    color: #000;
    font-family: 'Times New Roman', Times, serif;
}

/* Format Isian Para Pihak (Standard Vertikal Table Sesuai Distribusi, Mutasi & BHP) */
.party-info {
    margin: 10px 0;
}

.party-table {
    width: 100%;
    border-collapse: collapse;
    margin-bottom: 4px;
    font-family: 'Times New Roman', Times, serif;
}

.party-table td {
    padding: 2.5px 0;
    vertical-align: top;
    font-size: 12.5px;
    line-height: 1.15;
    color: #000;
}

.party-label {
    width: 140px;
    color: #000;
}

.party-separator {
    width: 15px;
    text-align: center;
    color: #000;
}

/* Tabel Data Rincian Barang */
table.data-table {
    width: 100%;
    border-collapse: collapse;
    margin: 12px 0;
    font-family: 'Times New Roman', Times, serif;
}

table.data-table th,
table.data-table td {
    border: 1px solid #000;
    padding: 6px 8px;
    font-size: 12px;
    vertical-align: middle;
    color: #000;
}

table.data-table th {
    font-weight: bold;
    text-align: center;
    background-color: #f2f2f2;
    text-transform: uppercase;
    font-size: 12px;
}

.sub-spec {
    font-size: 11px;
    color: #475569;
    margin-top: 1px;
}

/* Area Tanda Tangan */
.signatures {
    margin-top: 20px;
    width: 100%;
    page-break-inside: avoid;
    font-family: 'Times New Roman', Times, serif;
}

.signatures table {
    width: 100%;
    text-align: center;
    border-collapse: collapse;
    font-family: 'Times New Roman', Times, serif;
}

.signatures td {
    width: 50%;
    vertical-align: top;
    font-size: 12.5px;
    padding: 0;
    color: #000;
}

.signatures p {
    line-height: 1.15;
    margin: 1px 0;
    color: #000;
}

.sign-name {
    font-weight: bold;
    color: #000;
    font-size: 12.5px;
}

.sig-nip {
    font-size: 11px;
    color: #000;
}

.bast-qr-box {
    height: 48px;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 2px auto;
}

.bast-qr-box img {
    width: 44px !important;
    height: 44px !important;
    max-width: 44px !important;
    max-height: 44px !important;
    display: block !important;
    margin: 0 auto !important;
    object-fit: contain;
}

.text-center {
    text-align: center;
}

.font-bold {
    font-weight: bold;
}

.no-indent {
    text-indent: 0 !important;
    margin: 0 !important;
}

/* ================= STANDAR CETAK A4 PORTRAIT BROWSER ================= */
@media print {
    @page {
        size: A4 portrait;
        margin: 8mm 15mm 8mm 15mm;
    }

    body, html {
        background: #ffffff !important;
        margin: 0 !important;
        padding: 0 !important;
        font-family: 'Times New Roman', Times, serif !important;
        font-size: 12px !important;
        line-height: 1.15 !important;
        color: #000000 !important;
    }

    :deep(aside),
    :deep(header),
    :deep(nav),
    .print-hide {
        display: none !important;
    }

    .preview-desk-wrapper {
        background: transparent !important;
        padding: 0 !important;
        margin: 0 !important;
        border: none !important;
        box-shadow: none !important;
        display: block !important;
    }

    .paper-sheet {
        width: 100% !important;
        min-height: auto !important;
        max-width: 100% !important;
        padding: 0 !important;
        margin: 0 !important;
        box-shadow: none !important;
        border: none !important;
        border-radius: 0 !important;
        display: block !important;
    }

    .signatures {
        page-break-inside: avoid !important;
        margin-top: 20px !important;
    }
}
</style>
