<script setup>
import { ref } from 'vue';
import { Head } from '@inertiajs/vue3';
import {
    PencilSquareIcon,
    ClipboardDocumentCheckIcon,
    BookOpenIcon,
    ChevronDownIcon,
} from '@heroicons/vue/24/outline';
import Navbar from '@/Components/Public/Navbar.vue';
import Footer from '@/Components/Public/Footer.vue';

defineProps({
    canLogin: Boolean,
    canRegister: Boolean,
});

// Alur Layanan Peminjaman (3 Langkah Akurat Sesuai Sistem Saat Ini)
const panduanPeminjaman = [
    { 
        icon: PencilSquareIcon, 
        title: 'Pengajuan & Booking Jadwal', 
        desc: 'Guru & staf (internal) dapat meminjam aset modal atau ruangan, sedangkan pihak eksternal khusus fasilitas ruangan dengan dokumen pendukung. Tersedia opsi Pinjam Langsung atau Booking Terencana dengan proteksi bentrok jadwal otomatis.' 
    },
    { 
        icon: ClipboardDocumentCheckIcon, 
        title: 'Validasi Petugas Sarpras', 
        desc: 'Petugas Sarpras / Waka memverifikasi ketersediaan dan kelaikan fasilitas. Pengajuan yang disetujui otomatis mengunci status aset menjadi "Dipinjam" dan ruangan menjadi "Digunakan", disertai notifikasi ke peminjam.' 
    },
    { 
        icon: BookOpenIcon, 
        title: 'Pengembalian & Pemeriksaan', 
        desc: 'Peminjam mengembalikan fasilitas sesuai batas waktu rencana. Petugas Sarpras memvalidasi kondisi fisik; jika terdapat kendala atau kerusakan fisik, sistem otomatis meneruskannya ke Modul Pemeliharaan Aset.' 
    },
];

// Alur Pengajuan RKA (3 Langkah Akurat Sesuai Sistem Saat Ini)
const panduanRka = [
    { 
        icon: PencilSquareIcon, 
        title: 'Pembukaan & Usulan Program', 
        desc: 'Waka Sarpras membuka periode RKA aktif untuk tahun anggaran baru. Kepala Program Keahlian (Kaprog) dan Koordinator Mapel menyusun program kegiatan serta merincikan item kebutuhan barang/jasa di sistem.' 
    },
    { 
        icon: ClipboardDocumentCheckIcon, 
        title: 'Telaah & Review Waka', 
        desc: 'Waka Sarpras menelaah setiap item belanja yang diajukan di modul Review RKA, memberikan rekomendasi perbaikan/analisis penggunaan, menentukan estimasi anggaran, dan menetapkan status persetujuan.' 
    },
    { 
        icon: BookOpenIcon, 
        title: 'Penetapan & Dokumen Resmi', 
        desc: 'Usulan yang disetujui difinalisasi ke dalam kertas kerja anggaran sekolah. Surat Keputusan (SK) resmi pengesahan RKA berformat PDF berkop sekolah dan rekapitulasi Excel dapat diunduh di menu Histori Pengajuan RKA.' 
    },
];

// Pertanyaan Umum (Disesuaikan Peminjaman & Pengajuan RKA)
const faq = [
    { 
        q: 'Siapa saja yang bisa mengajukan peminjaman?', 
        a: 'Guru dan pegawai sekolah (Internal) dapat mengajukan peminjaman aset barang modal maupun fasilitas ruangan. Pihak luar atau instansi (Eksternal) juga dapat mengajukan peminjaman khusus fasilitas ruangan dengan melampirkan identitas penanggung jawab dan dokumen pendukung (surat permohonan atau proposal).' 
    },
    { 
        q: 'Apa perbedaan antara fitur Pinjam Langsung dan Booking Jadwal?', 
        a: 'Fitur Pinjam Langsung ditujukan untuk pemakaian fasilitas segera pada hari yang sama. Sedangkan fitur Booking Jadwal digunakan untuk reservasi pemakaian terencana di masa mendatang agar fasilitas dapat dipastikan ketersediaannya dan tidak bertabrakan dengan agenda lain.' 
    },
    { 
        q: 'Berapa lama proses validasi peminjaman?', 
        a: 'Validasi dilakukan langsung oleh Operator Sarpras atau Waka Sarpras secara real-time pada hari kerja melalui tab verifikasi Peminjaman/Booking. Notifikasi persetujuan atau penolakan beserta catatannya akan otomatis masuk ke akun peminjam.' 
    },
    { 
        q: 'Bagaimana jika aset yang dipinjam mengalami kendala atau kerusakan?', 
        a: 'Kondisi fisik diperiksa langsung oleh petugas saat pengembalian (kategori: Baik, Rusak Ringan, atau Rusak Berat). Jika teridentifikasi kerusakan, petugas menggunakan fitur integrasi "Teruskan ke Laporan Kerusakan", yang secara otomatis membuat tiket laporan kerusakan baru (LAP-YYYYMMDD-XXXX) dan langsung mengalir ke modul Pemeliharaan Aset untuk penanganan teknisi.' 
    },
    { 
        q: 'Apakah status ketersediaan ruangan dan aset terupdate secara real-time?', 
        a: 'Ya. Begitu peminjaman disetujui, aset otomatis terkunci berstatus "Dipinjam" dan ruangan berstatus "Digunakan". Sistem juga dilengkapi pencegahan bentrok (conflict detection otomatis) sehingga unit tidak dapat diajukan oleh pengguna lain pada rentang tanggal dan jam yang sama.' 
    },
    { 
        q: 'Siapa saja yang berhak menginput pengajuan RKA?', 
        a: 'Modul Pengajuan RKA diakses oleh Kepala Program Keahlian (Kaprog) untuk kebutuhan kejuruan/bengkel dan Koordinator Mata Pelajaran untuk kebutuhan sarana pembelajaran umum pada periode anggaran yang dibuka oleh Waka Sarpras.' 
    },
    { 
        q: 'Kapan pengusul dapat mengajukan draf usulan RKA?', 
        a: 'Pengajuan draf hanya dapat dilakukan selama status Periode RKA berstatus "Buka" dan belum melewati rentang batas waktu pengusulan yang ditetapkan oleh Waka Sarpras. Jika batas waktu telah berakhir, periode otomatis ditutup dan Waka Sarpras dapat menggunakan fitur perpanjangan waktu apabila diperlukan.' 
    },
    { 
        q: 'Apa arti keputusan telaah dan bagaimana jika usulan "Disetujui dengan Catatan"?', 
        a: 'Waka Sarpras memberikan keputusan per item: Disetujui, Disetujui dengan Catatan, atau Ditolak. Jika terdapat catatan (misalnya diminta melampirkan analisis frekuensi penggunaan), pengusul dapat mengisi form analisis penggunaan langsung pada sistem agar dapat disetujui penuh.' 
    },
    { 
        q: 'Di mana pengusul dapat melihat rekapitulasi dan mengunduh Surat Keputusan (SK) resmi RKA?', 
        a: 'Setelah proses telaah tuntas dan dialokasikan oleh Operator ARKAS, pengusul dapat membuka menu Histori Pengajuan RKA untuk melihat rincian anggaran yang disetujui serta mengunduh Surat Keputusan (SK) resmi format PDF berkop sekolah atau rekapitulasi Excel.' 
    },
];

const openFaq = ref(null);
const toggleFaq = (i) => (openFaq.value = openFaq.value === i ? null : i);
</script>

<template>
    <Head title="Panduan Penggunaan" />

    <div class="relative min-h-screen overflow-hidden bg-slate-50">
        <!-- Soft background decorations -->
        <div class="hidden md:block pointer-events-none select-none">
            <div class="absolute -top-40 -right-40 h-[480px] w-[480px] rounded-full bg-gradient-to-br from-slate-200/40 to-indigo-100/30 blur-3xl"></div>
            <div class="absolute top-1/3 -left-32 h-80 w-80 rounded-full bg-gradient-to-br from-slate-100/50 to-sky-100/30 blur-3xl"></div>
            <div class="absolute bottom-20 right-1/4 h-64 w-64 rounded-full bg-gradient-to-br from-indigo-50/40 to-slate-100/30 blur-2xl"></div>
            <svg class="absolute top-24 left-10 opacity-[0.07]" width="120" height="120" viewBox="0 0 120 120">
                <defs><pattern id="dots-tl" x="0" y="0" width="12" height="12" patternUnits="userSpaceOnUse"><circle cx="2" cy="2" r="1.5" fill="#64748b"/></pattern></defs>
                <rect width="120" height="120" fill="url(#dots-tl)"/>
            </svg>
            <svg class="absolute bottom-32 right-12 opacity-[0.07]" width="100" height="100" viewBox="0 0 100 100">
                <defs><pattern id="dots-br" x="0" y="0" width="12" height="12" patternUnits="userSpaceOnUse"><circle cx="2" cy="2" r="1.5" fill="#64748b"/></pattern></defs>
                <rect width="100" height="100" fill="url(#dots-br)"/>
            </svg>
            <svg class="absolute top-1/2 right-16 opacity-[0.06]" width="200" height="200" viewBox="0 0 200 200">
                <circle cx="100" cy="100" r="90" stroke="#94a3b8" stroke-width="1.5" fill="none"/>
                <circle cx="100" cy="100" r="60" stroke="#94a3b8" stroke-width="1" fill="none"/>
            </svg>
        </div>

        <Navbar :canLogin="canLogin" :canRegister="canRegister" />

        <main class="relative z-10 mx-auto max-w-5xl px-6 pb-20 pt-32 lg:pt-36">
            
            <!-- 1. Alur Layanan Peminjaman -->
            <div class="mx-auto max-w-2xl text-center">
                <h1 class="mt-2 text-3xl font-extrabold text-emerald-900 sm:text-4xl">Bagaimana MALEO Bekerja?</h1>
                <p class="mt-3 text-sm leading-relaxed text-slate-500">
                    Alur sederhana pengajuan, validasi, hingga penggunaan aset dan ruangan sekolah secara digital.
                </p>
            </div>

            <div class="mt-14 flex flex-col items-center gap-12 sm:flex-row sm:items-start sm:justify-center sm:gap-2">
                <template v-for="(item, index) in panduanPeminjaman" :key="item.title">
                    <div class="flex w-full max-w-[220px] flex-col items-center text-center">
                        <div class="flex h-14 w-14 items-center justify-center rounded-full bg-emerald-50">
                            <component :is="item.icon" class="h-7 w-7 text-emerald-600" />
                        </div>
                        <p class="mt-5 text-base font-bold text-slate-800">{{ item.title }}</p>
                        <p class="mt-2 text-sm leading-relaxed text-slate-500">{{ item.desc }}</p>
                    </div>
                    <div v-if="index < panduanPeminjaman.length - 1" class="hidden shrink-0 items-start pt-6 sm:flex">
                        <svg class="h-8 w-16 text-slate-300 lg:w-24" viewBox="0 0 100 40" fill="none">
                            <path d="M2 32C30 6 70 6 98 32" stroke="currentColor" stroke-width="2" stroke-dasharray="5 5" />
                            <path d="M90 24L98 32L88 36" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                    </div>
                </template>
            </div>

            <!-- 2. Alur Pengajuan RKA -->
            <div class="mx-auto mt-24 max-w-2xl text-center">
                <h2 class="text-3xl font-extrabold text-emerald-900 sm:text-4xl">Alur Pengajuan RKA</h2>
                <p class="mt-3 text-sm leading-relaxed text-slate-500">
                    Alur terstruktur penyusunan usulan program, telaah review Waka Sarpras, hingga penetapan RKA sekolah.
                </p>
            </div>

            <div class="mt-14 flex flex-col items-center gap-12 sm:flex-row sm:items-start sm:justify-center sm:gap-2">
                <template v-for="(item, index) in panduanRka" :key="item.title">
                    <div class="flex w-full max-w-[220px] flex-col items-center text-center">
                        <div class="flex h-14 w-14 items-center justify-center rounded-full bg-emerald-50">
                            <component :is="item.icon" class="h-7 w-7 text-emerald-600" />
                        </div>
                        <p class="mt-5 text-base font-bold text-slate-800">{{ item.title }}</p>
                        <p class="mt-2 text-sm leading-relaxed text-slate-500">{{ item.desc }}</p>
                    </div>
                    <div v-if="index < panduanRka.length - 1" class="hidden shrink-0 items-start pt-6 sm:flex">
                        <svg class="h-8 w-16 text-slate-300 lg:w-24" viewBox="0 0 100 40" fill="none">
                            <path d="M2 32C30 6 70 6 98 32" stroke="currentColor" stroke-width="2" stroke-dasharray="5 5" />
                            <path d="M90 24L98 32L88 36" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                    </div>
                </template>
            </div>

            <!-- 3. FAQ (Gaya Bersih Asli Sebelumnya) -->
            <div class="mt-24">
                <h2 class="text-center text-xl font-extrabold text-emerald-900">Pertanyaan Umum</h2>

                <div class="mx-auto mt-6 max-w-2xl space-y-3">
                    <div v-for="(item, i) in faq" :key="item.q" class="overflow-hidden rounded-xl bg-white shadow-sm">
                        <button @click="toggleFaq(i)" class="flex w-full items-center justify-between px-5 py-4 text-left text-sm font-semibold text-slate-800 cursor-pointer">
                            {{ item.q }}
                            <ChevronDownIcon class="h-4 w-4 shrink-0 transition" :class="openFaq === i ? 'rotate-180' : ''" />
                        </button>
                        <p v-if="openFaq === i" class="px-5 pb-4 text-sm leading-relaxed text-slate-500">
                            {{ item.a }}
                        </p>
                    </div>
                </div>
            </div>
        </main>

        <Footer :canLogin="canLogin" :canRegister="canRegister" />
    </div>
</template>
