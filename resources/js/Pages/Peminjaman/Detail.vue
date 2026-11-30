<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, useForm, router } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import ConfirmModal from '@/Components/ConfirmModal.vue';
import { 
    ArrowLeft, 
    FileText, 
    CheckCircle2, 
    Clock, 
    AlertTriangle, 
    RotateCcw, 
    Building2, 
    Box, 
    User, 
    Calendar, 
    Check, 
    X, 
    ShieldCheck, 
    ExternalLink, 
    MapPin, 
    UserCheck,
    MessageSquare,
    CalendarPlus,
    Eye,
    Download,
    Pencil
} from 'lucide-vue-next';
import { useToast } from '@/Composables/useToast';

const props = defineProps({
    id: [Number, String],
    peminjamanProp: {
        type: Object,
        default: () => null
    },
    relatedItems: {
        type: Array,
        default: () => []
    }
});

const { addToast } = useToast();

// Helper pemformat tanggal yang bersih & rapi
function formatDate(val) {
    if (!val || val === '-') return '-';
    if (typeof val === 'string' && /^\d{2}\/\d{2}\/\d{4}$/.test(val)) return val;
    try {
        const d = new Date(val);
        if (isNaN(d.getTime())) return String(val);
        return new Intl.DateTimeFormat('id-ID', {
            day: '2-digit',
            month: 'short',
            year: 'numeric'
        }).format(d);
    } catch {
        return String(val);
    }
}

function formatDateTime(val) {
    if (!val || val === '-') return '-';
    try {
        const d = new Date(val);
        if (isNaN(d.getTime())) return String(val);
        return new Intl.DateTimeFormat('id-ID', {
            day: '2-digit',
            month: 'short',
            year: 'numeric',
            hour: '2-digit',
            minute: '2-digit'
        }).format(d);
    } catch {
        return String(val);
    }
}

const peminjaman = computed(() => {
    if (!props.peminjamanProp) {
        return {
            id: props.id || 1,
            kode: 'PJM-' + String(props.id || 1).padStart(3, '0'),
            peminjam: '-',
            kategori_peminjam: 'internal',
            identitas_peminjam: '-',
            instansi_nama: '-',
            instansi_alamat: '-',
            instansi_penanggung_jawab: '-',
            dokumen_pendukung: null,
            role: '-',
            email: '-',
            item: '-',
            kodeAset: '-',
            nomorRegister: '-',
            ruanganLokasi: '-',
            jenis: 'Barang',
            jumlah: 1,
            tanggalPinjam: '-',
            tanggalKembali: '-',
            tanggalKembaliAktual: '-',
            keperluan: '-',
            status: 'Menunggu',
            statusRaw: 'menunggu',
            isBooking: false,
            kondisiAwal: 'Baik',
            kondisiKembali: null,
            catatanPengembalian: null,
            diterimaOleh: null,
            catatan: '-',
            disetujuiOleh: '-',
            disetujuiPada: '-',
            createdAt: '-',
        };
    }
    const p = props.peminjamanProp;
    const statusMap = {
        'menunggu': 'Menunggu Validasi',
        'disetujui': 'Disetujui',
        'dipinjam': 'Sedang Dipinjam',
        'dikembalikan': 'Dikembalikan',
        'terlambat': 'Terlambat',
        'ditolak': 'Ditolak',
        'booking': 'Jadwal Booking',
        'dibatalkan': 'Dibatalkan',
    };
    return {
        id: p.id,
        kode: p.kode_peminjaman || ('PJM-' + String(p.id).padStart(3, '0')),
        peminjam: p.nama_peminjam || p.peminjam?.name || '-',
        kategori_peminjam: (p.kategori_peminjam || 'internal').toLowerCase(),
        identitas_peminjam: p.identitas_peminjam || '-',
        instansi_nama: p.instansi_nama || '-',
        instansi_alamat: p.instansi_alamat || '-',
        instansi_penanggung_jawab: p.instansi_penanggung_jawab || '-',
        dokumen_pendukung: p.dokumen_pendukung,
        role: p.peminjam?.role ? p.peminjam.role.toUpperCase() : '-',
        email: p.peminjam?.email || '-',
        item: p.aset?.nama_barang || p.aset?.nama_aset || p.ruangan?.nama_ruangan || '-',
        kodeAset: p.aset?.kode_barang || p.aset?.kode_aset || p.ruangan?.kode_ruangan || '-',
        nomorRegister: p.aset?.nomor_register || '-',
        ruanganLokasi: p.aset?.ruangan?.nama_ruangan || p.ruangan?.nama_ruangan || '-',
        jenis: p.tipe === 'aset' ? 'Barang' : 'Ruangan',
        jumlah: p.jumlah || 1,
        tanggalPinjam: p.tanggal_pinjam || '-',
        tanggalKembali: p.tanggal_kembali_rencana || '-',
        jamMulai: p.jam_mulai ? p.jam_mulai.substring(0, 5) : null,
        jamSelesai: p.jam_selesai ? p.jam_selesai.substring(0, 5) : null,
        waktu: (p.jam_mulai && p.jam_selesai) ? `${p.jam_mulai.substring(0, 5)} - ${p.jam_selesai.substring(0, 5)} WITA` : null,
        tanggalKembaliAktual: p.tanggal_kembali_aktual || '-',
        keperluan: p.keperluan || '-',
        status: statusMap[p.status] || (p.status ? p.status.charAt(0).toUpperCase() + p.status.slice(1) : 'Menunggu Validasi'),
        statusRaw: (p.status || '').toLowerCase(),
        isBooking: Boolean(p.is_booking || p.status === 'booking'),
        kondisiAwal: p.kondisi_awal || 'Baik',
        kondisiKembali: p.kondisi_kembali || null,
        catatanPengembalian: p.catatan_pengembalian || null,
        diterimaOleh: p.diterima_oleh?.name || (typeof p.diterima_oleh === 'string' ? p.diterima_oleh : null),
        catatan: p.catatan || '-',
        disetujuiOleh: p.disetujui_oleh?.name || p.disetujui_oleh || null,
        disetujuiPada: p.disetujui_pada || null,
        laporanKerusakanId: p.laporan_kerusakan_id,
        kodeLaporanKerusakan: p.laporan_kerusakan?.kode_laporan,
        sudahDiteruskan: Boolean(p.laporan_kerusakan_id),
        createdAt: p.created_at || '-',
    };
});

// Hitung durasi peminjaman dalam hari
const durasiHari = computed(() => {
    if (!peminjaman.value.tanggalPinjam || !peminjaman.value.tanggalKembali || peminjaman.value.tanggalPinjam === '-' || peminjaman.value.tanggalKembali === '-') return null;
    try {
        const start = new Date(peminjaman.value.tanggalPinjam);
        const end = new Date(peminjaman.value.tanggalKembali);
        if (isNaN(start.getTime()) || isNaN(end.getTime())) return null;
        const diffMs = end.getTime() - start.getTime();
        const diffDays = Math.ceil(diffMs / (1000 * 60 * 60 * 24)) + 1;
        return diffDays > 0 ? diffDays : 1;
    } catch {
        return null;
    }
});

// Styling status bersih tanpa border (Gaya SI MALEO)
const statusStyle = computed(() => {
    switch (peminjaman.value.statusRaw) {
        case 'dipinjam':
            return {
                text: 'text-blue-600 dark:text-blue-400',
                dot: 'bg-blue-500'
            };
        case 'menunggu':
            return {
                text: 'text-amber-600 dark:text-amber-400',
                dot: 'bg-amber-500'
            };
        case 'disetujui':
            return {
                text: 'text-emerald-600 dark:text-emerald-400',
                dot: 'bg-emerald-500'
            };
        case 'dikembalikan':
            return {
                text: 'text-slate-600 dark:text-slate-400',
                dot: 'bg-slate-400'
            };
        case 'terlambat':
            return {
                text: 'text-rose-600 dark:text-rose-400',
                dot: 'bg-rose-500'
            };
        case 'ditolak':
        case 'dibatalkan':
            return {
                text: 'text-rose-600 dark:text-rose-400',
                dot: 'bg-rose-500'
            };
        case 'booking':
            return {
                text: 'text-purple-600 dark:text-purple-400',
                dot: 'bg-purple-500'
            };
        default:
            return {
                text: 'text-slate-600 dark:text-slate-400',
                dot: 'bg-slate-400'
            };
    }
});

// Form Validasi Pengembalian (Khusus Aset Barang)
const validasiForm = useForm({
    kondisi_kembali: 'Baik',
    tanggal_kembali_aktual: new Date().toISOString().slice(0, 10),
    catatan_pengembalian: ''
});

function submitValidasiPengembalian() {
    if (peminjaman.value.jenis === 'Ruangan') {
        addToast('Peminjaman ruangan divalidasi dan dikembalikan secara otomatis oleh sistem saat jadwal pemakaian selesai.', 'info');
        return;
    }
    validasiForm.post(`/peminjaman/${peminjaman.value.id}/pengembalian`, {
        preserveScroll: true,
        onSuccess: () => {
            validasiForm.reset();
            addToast('Pengembalian barang berhasil dicatat!', 'success');
        },
        onError: () => {
            addToast('Gagal memproses pengembalian.', 'error');
        }
    });
}

// Form Approval
const approveForm = useForm({ status: '' });

function setujui() {
    approveForm.status = 'Disetujui';
    approveForm.put(`/peminjaman/${peminjaman.value.id}`, {
        preserveScroll: true,
        onSuccess: () => addToast('Peminjaman berhasil disetujui!', 'success'),
        onError: () => addToast('Gagal menyetujui peminjaman.', 'error')
    });
}

// State Modal Konfirmasi Universal (Tolak, Aktifkan, Batalkan)
const actionConfirm = ref({
    show: false,
    type: 'primary',
    title: '',
    message: '',
    confirmText: '',
    action: null
});

function tolak() {
    actionConfirm.value = {
        show: true,
        type: 'danger',
        title: 'Tolak Peminjaman',
        message: 'Apakah Anda yakin ingin menolak pengajuan peminjaman ini?',
        confirmText: 'Ya, Tolak',
        action: () => {
            approveForm.status = 'Ditolak';
            approveForm.put(`/peminjaman/${peminjaman.value.id}`, {
                preserveScroll: true,
                onSuccess: () => {
                    actionConfirm.value.show = false;
                    addToast('Pengajuan peminjaman ditolak.', 'info');
                },
                onError: () => addToast('Gagal menolak peminjaman.', 'error')
            });
        }
    };
}

function aktifkanBooking() {
    actionConfirm.value = {
        show: true,
        type: 'primary',
        title: 'Aktifkan Peminjaman',
        message: 'Aktifkan jadwal booking/reservasi ini menjadi peminjaman resmi yang sedang aktif?',
        confirmText: 'Ya, Aktifkan',
        action: () => {
            router.post(`/peminjaman/${peminjaman.value.id}/aktifkan-booking`, {}, {
                preserveScroll: true,
                onSuccess: () => {
                    actionConfirm.value.show = false;
                    addToast('Booking berhasil diaktifkan menjadi peminjaman aktif.', 'success');
                },
                onError: () => addToast('Gagal mengaktifkan booking.', 'error')
            });
        }
    };
}

function batalkanBooking() {
    actionConfirm.value = {
        show: true,
        type: 'danger',
        title: 'Hapus Jadwal Booking',
        message: 'Apakah Anda yakin ingin menghapus jadwal booking ini? Jadwal yang salah akan dihapus dan aset/ruangan akan kembali berstatus tersedia.',
        confirmText: 'Ya, Hapus',
        action: () => {
            router.post(`/peminjaman/${peminjaman.value.id}/batalkan-booking`, {}, {
                preserveScroll: true,
                onSuccess: () => {
                    actionConfirm.value.show = false;
                    addToast('Jadwal booking berhasil dibatalkan dan dihapus.', 'info');
                },
                onError: () => addToast('Gagal membatalkan booking.', 'error')
            });
        }
    };
}

function extractRawDate(val) {
    if (!val) return '';
    if (typeof val === 'string' && /^\d{4}-\d{2}-\d{2}/.test(val)) return val.substring(0, 10);
    try {
        const d = new Date(val);
        if (isNaN(d.getTime())) return '';
        return d.toISOString().split('T')[0];
    } catch {
        return '';
    }
}

// State Modal Edit Booking
const showEditBookingModal = ref(false);
const editBookingForm = useForm({
    nama_peminjam: '',
    kategori_peminjam: 'internal',
    identitas_peminjam: '',
    instansi_nama: '',
    instansi_penanggung_jawab: '',
    keperluan: '',
    is_multi_sesi: false,
    tanggal_pinjam: '',
    tanggal_kembali_rencana: '',
    jam_mulai: '',
    jam_selesai: '',
    sesi_list: [],
    dokumen_pendukung: null
});

function openEditBookingModal() {
    const p = props.peminjamanProp || {};
    editBookingForm.reset();
    editBookingForm.clearErrors();

    editBookingForm.nama_peminjam = peminjaman.value.peminjam !== '-' ? peminjaman.value.peminjam : '';
    editBookingForm.kategori_peminjam = peminjaman.value.kategori_peminjam || 'internal';
    editBookingForm.identitas_peminjam = (peminjaman.value.identitas_peminjam && peminjaman.value.identitas_peminjam !== '-') ? peminjaman.value.identitas_peminjam : '';
    editBookingForm.instansi_nama = (peminjaman.value.instansi_nama && peminjaman.value.instansi_nama !== '-') ? peminjaman.value.instansi_nama : '';
    editBookingForm.instansi_penanggung_jawab = (peminjaman.value.instansi_penanggung_jawab && peminjaman.value.instansi_penanggung_jawab !== '-') ? peminjaman.value.instansi_penanggung_jawab : '';
    editBookingForm.keperluan = peminjaman.value.keperluan !== '-' ? peminjaman.value.keperluan : '';
    editBookingForm.is_multi_sesi = false;
    editBookingForm.tanggal_pinjam = extractRawDate(p.tanggal_pinjam);
    editBookingForm.tanggal_kembali_rencana = extractRawDate(p.tanggal_kembali_rencana) || editBookingForm.tanggal_pinjam;
    editBookingForm.jam_mulai = p.jam_mulai ? p.jam_mulai.substring(0, 5) : '';
    editBookingForm.jam_selesai = p.jam_selesai ? p.jam_selesai.substring(0, 5) : '';
    editBookingForm.dokumen_pendukung = null;

    showEditBookingModal.value = true;
}

function closeEditBookingModal() {
    showEditBookingModal.value = false;
    editBookingForm.reset();
    editBookingForm.clearErrors();
}

function submitEditBooking() {
    const isBooking = Boolean(peminjaman.value.isBooking || peminjaman.value.statusRaw === 'booking');
    const successMsg = isBooking ? 'Jadwal booking berhasil diperbarui.' : 'Data peminjaman berhasil diperbarui.';

    editBookingForm.post(`/peminjaman/${peminjaman.value.id}/update-booking`, {
        preserveScroll: true,
        forceFormData: true,
        onSuccess: () => {
            closeEditBookingModal();
            addToast(successMsg, 'success');
        },
        onError: (err) => {
            const firstErr = Object.values(err)[0];
            if (firstErr) {
                addToast(firstErr, 'error');
            }
        }
    });
}

function handleActionConfirm() {
    if (typeof actionConfirm.value.action === 'function') {
        actionConfirm.value.action();
    }
}

function isKondisiRusak(kondisi) {
    if (!kondisi) return false;
    const k = kondisi.toLowerCase();
    return k === 'rusak' || k === 'rusak ringan' || k === 'rusak berat';
}

// State Modal Konfirmasi Teruskan Laporan
const showForwardModal = ref(false);
const forwardLoading = ref(false);

// State Modal Preview Dokumen Surat
const showDocModal = ref(false);
const dokumenUrl = computed(() => {
    if (!peminjaman.value?.dokumen_pendukung) return null;
    const doc = peminjaman.value.dokumen_pendukung;
    if (doc.startsWith('http://') || doc.startsWith('https://')) return doc;
    if (doc.startsWith('/storage/')) return doc;
    if (doc.startsWith('storage/')) return `/${doc}`;
    return `/storage/${doc}`;
});

const isPdfDoc = computed(() => {
    if (!dokumenUrl.value) return false;
    return dokumenUrl.value.toLowerCase().includes('.pdf');
});

function teruskanKeLaporan() {
    showForwardModal.value = true;
}

function konfirmasiTeruskanLaporan() {
    forwardLoading.value = true;
    router.post(`/peminjaman/${peminjaman.value.id}/teruskan-laporan`, {}, {
        preserveScroll: true,
        onSuccess: () => {
            showForwardModal.value = false;
            addToast('Data kerusakan berhasil diteruskan ke Laporan Masuk!', 'success');
        },
        onError: () => {
            addToast('Gagal meneruskan laporan kerusakan.', 'error');
        },
        onFinish: () => {
            forwardLoading.value = false;
        }
    });
}
</script>

<template>
    <Head :title="`Detail Peminjaman - ${peminjaman.kode}`" />
    <AuthenticatedLayout page-title="Peminjaman">

        <!-- Header Navigasi & Aksi -->
        <div class="flex items-center justify-between mb-6 flex-wrap gap-4">
            <div class="flex items-center gap-3.5">
                <Link href="/peminjaman" 
                    class="w-10 h-10 rounded-xl bg-white dark:bg-[#162032] border border-slate-200 dark:border-[#1f293d] shadow-2xs flex items-center justify-center text-slate-600 dark:text-slate-300 hover:text-[#499a13] hover:border-[#499a13] dark:hover:border-[#499a13] transition-colors cursor-pointer">
                    <ArrowLeft class="w-4 h-4" />
                </Link>
                <div>
                    <div class="flex items-center gap-2.5 flex-wrap">
                        <h2 class="text-xl font-extrabold text-slate-900 dark:text-slate-100 tracking-tight m-0">
                            Detail Peminjaman
                        </h2>
                        <span class="font-mono text-xs font-bold text-slate-700 dark:text-slate-200 bg-slate-100 dark:bg-[#162032] border border-slate-200 dark:border-[#1f293d] px-2.5 py-0.5 rounded-md">
                            {{ peminjaman.kode }}
                        </span>
                        <span v-if="/-[0-9]+$/.test(peminjaman.kode)" class="font-mono text-xs font-bold text-purple-600 dark:text-purple-400 bg-purple-50 dark:bg-purple-950/40 border border-purple-200 dark:border-purple-800/50 px-2 py-0.5 rounded-md">
                            Sesi {{ peminjaman.kode.split('-').pop() }} (Multi-Hari)
                        </span>
                        <span v-if="peminjaman.isBooking" class="text-xs font-semibold text-purple-600 dark:text-purple-400">
                            Jadwal Booking
                        </span>
                    </div>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5 mb-0">
                        Dicatat pada {{ formatDateTime(peminjaman.createdAt) }}
                    </p>
                </div>
            </div>

            <div class="flex items-center gap-3">
                <button 
                    v-if="peminjaman.statusRaw !== 'dikembalikan' && peminjaman.statusRaw !== 'dibatalkan'"
                    type="button"
                    @click="openEditBookingModal" 
                    class="py-2 px-3.5 rounded-xl text-xs font-bold text-amber-700 dark:text-amber-300 bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-900/50 hover:bg-amber-100 dark:hover:bg-amber-900/60 shadow-2xs transition-colors flex items-center gap-1.5 cursor-pointer">
                    <Pencil class="w-3.5 h-3.5" />
                    <span>{{ peminjaman.isBooking ? 'Edit Jadwal Booking' : 'Edit Peminjaman' }}</span>
                </button>

                <span class="inline-flex items-center gap-2 text-xs font-bold px-2 py-1"
                    :class="statusStyle.text">
                    <span class="w-2 h-2 rounded-full" :class="statusStyle.dot"></span>
                    {{ peminjaman.status }}
                </span>
            </div>
        </div>

        <!-- Konten 2 Kolom -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
            
            <!-- Kolom Kiri: Informasi Utama (2 Kolom) -->
            <div class="lg:col-span-2 space-y-6">

                <!-- 1. Banner Catatan Kondisi Pengembalian (Jika Sudah Dikembalikan) -->
                <div v-if="peminjaman.statusRaw === 'dikembalikan' || peminjaman.kondisiKembali" 
                    class="bg-white dark:bg-[#111827] rounded-2xl border border-slate-200 dark:border-[#1f293d] p-5 sm:p-6 shadow-sm transition-colors">
                    <div class="flex items-center justify-between border-b border-slate-100 dark:border-[#1f293d] pb-4 mb-5">
                        <div class="flex items-center gap-2.5">
                            <span class="w-8 h-8 rounded-xl bg-emerald-50 dark:bg-emerald-950/50 text-[#499a13] dark:text-[#a3e635] flex items-center justify-center">
                                <CheckCircle2 class="w-4 h-4" />
                            </span>
                            <div>
                                <h3 class="text-sm font-bold text-slate-900 dark:text-slate-100 m-0">Catatan Pengembalian Aset</h3>
                                <p class="text-xs text-slate-500 dark:text-slate-400 m-0">Verifikasi fisik aset saat diterima kembali oleh sarpras</p>
                            </div>
                        </div>
                        <span class="text-xs font-bold text-emerald-600 dark:text-emerald-400">
                            Selesai Dikembalikan
                        </span>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <!-- Kondisi Awal -->
                        <div class="p-3.5 rounded-xl bg-slate-50 dark:bg-[#162032] border border-slate-100 dark:border-[#1f293d]">
                            <span class="text-[11px] font-semibold text-slate-400 dark:text-slate-500 block mb-1">Kondisi Awal (Pinjam)</span>
                            <span class="text-xs font-bold text-emerald-600 dark:text-emerald-400">
                                {{ peminjaman.kondisiAwal || 'Baik' }}
                            </span>
                        </div>

                        <!-- Kondisi Saat Kembali -->
                        <div class="p-3.5 rounded-xl bg-slate-50 dark:bg-[#162032] border border-slate-100 dark:border-[#1f293d]">
                            <span class="text-[11px] font-semibold text-slate-400 dark:text-slate-500 block mb-1">Kondisi Saat Kembali</span>
                            <span class="text-xs font-bold"
                                :class="{
                                    'text-emerald-600 dark:text-emerald-400': peminjaman.kondisiKembali === 'Baik',
                                    'text-amber-600 dark:text-amber-400': peminjaman.kondisiKembali === 'Rusak Ringan',
                                    'text-rose-600 dark:text-rose-400': peminjaman.kondisiKembali === 'Rusak Berat' || peminjaman.kondisiKembali === 'Rusak'
                                }">
                                {{ peminjaman.kondisiKembali || 'Baik' }}
                            </span>
                        </div>

                        <!-- Tanggal Kembali Aktual -->
                        <div class="p-3.5 rounded-xl bg-slate-50 dark:bg-[#162032] border border-slate-100 dark:border-[#1f293d]">
                            <span class="text-[11px] font-semibold text-slate-400 dark:text-slate-500 block mb-1">Tanggal Kembali Aktual</span>
                            <span class="text-xs font-bold text-slate-800 dark:text-slate-200">
                                {{ formatDate(peminjaman.tanggalKembaliAktual) }}
                            </span>
                        </div>
                    </div>

                    <!-- Catatan Fisik & Petugas Penerima -->
                    <div v-if="peminjaman.catatanPengembalian || peminjaman.diterimaOleh" class="mt-4 grid grid-cols-1 md:grid-cols-2 gap-3.5">
                        <div v-if="peminjaman.catatanPengembalian" class="bg-amber-50/60 dark:bg-amber-950/20 border border-amber-200/50 dark:border-amber-900/30 rounded-xl p-3.5">
                            <span class="text-[11px] font-bold text-amber-800 dark:text-amber-300 flex items-center gap-1.5 mb-1">
                                <MessageSquare class="w-3.5 h-3.5 text-amber-600 dark:text-amber-400" />
                                Catatan Fisik Pengembalian:
                            </span>
                            <p class="text-xs text-slate-700 dark:text-slate-300 leading-relaxed m-0">{{ peminjaman.catatanPengembalian }}</p>
                        </div>
                        <div v-if="peminjaman.diterimaOleh" class="bg-slate-50 dark:bg-[#162032] border border-slate-100 dark:border-[#1f293d] rounded-xl p-3.5 flex items-center gap-3">
                            <div class="w-8 h-8 rounded-lg bg-emerald-100/60 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 flex items-center justify-center shrink-0">
                                <ShieldCheck class="w-4 h-4" />
                            </div>
                            <div>
                                <span class="text-[11px] font-semibold text-slate-400 dark:text-slate-500 block">Diterima Kembali Oleh</span>
                                <p class="text-xs font-bold text-slate-800 dark:text-slate-200 m-0">{{ peminjaman.diterimaOleh }}</p>
                            </div>
                        </div>
                    </div>

                    <!-- Aksi Teruskan ke Laporan Kerusakan jika kondisi fisik rusak -->
                    <div v-if="isKondisiRusak(peminjaman.kondisiKembali)" class="mt-4 pt-4 border-t border-slate-100 dark:border-[#1f293d] flex items-center justify-between flex-wrap gap-3">
                        <div class="flex items-center gap-2">
                            <AlertTriangle class="w-4 h-4 text-amber-500" />
                            <span class="text-xs text-slate-600 dark:text-slate-300">
                                Item dilaporkan mengalami kerusakan fisik saat pengembalian.
                            </span>
                        </div>

                        <div>
                            <button 
                                v-if="!peminjaman.sudahDiteruskan"
                                type="button"
                                @click="teruskanKeLaporan"
                                class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-amber-500 hover:bg-amber-600 text-white text-xs font-bold shadow-2xs transition-colors cursor-pointer">
                                <AlertTriangle class="w-3.5 h-3.5" />
                                <span>Teruskan ke Data Laporan Masuk</span>
                            </button>

                            <Link 
                                v-else
                                :href="'/pemeliharaan?tab=laporan&search=' + (peminjaman.kodeLaporanKerusakan || '')"
                                class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-xl text-xs font-bold text-amber-600 dark:text-amber-400 bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-900/40 no-underline hover:bg-amber-100 transition-colors">
                                <CheckCircle2 class="w-3.5 h-3.5" />
                                <span>Telah Diteruskan ke Laporan Masuk ({{ peminjaman.kodeLaporanKerusakan }})</span>
                            </Link>
                        </div>
                    </div>
                </div>

                <!-- 2. Detail Item yang Dipinjam -->
                <div class="bg-white dark:bg-[#111827] rounded-2xl border border-slate-200 dark:border-[#1f293d] p-5 sm:p-6 shadow-sm transition-colors">
                    <div class="flex items-center justify-between border-b border-slate-100 dark:border-[#1f293d] pb-4 mb-5">
                        <div class="flex items-center gap-2.5">
                            <span class="w-8 h-8 rounded-xl bg-emerald-50 dark:bg-emerald-950/50 text-[#499a13] dark:text-[#a3e635] flex items-center justify-center">
                                <component :is="peminjaman.jenis === 'Ruangan' ? Building2 : Box" class="w-4 h-4" />
                            </span>
                            <h3 class="text-sm font-bold text-slate-900 dark:text-slate-100 m-0">Detail Item yang Dipinjam</h3>
                        </div>
                        <span class="text-xs font-semibold text-slate-500 dark:text-slate-400">
                            {{ peminjaman.jenis === 'Ruangan' ? 'Ruangan Sekolah' : 'Barang / Aset Modal' }}
                        </span>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-y-4 gap-x-6">
                        <div>
                            <span class="text-[11px] font-semibold text-slate-400 dark:text-slate-500 block mb-0.5">Nama Item / Ruangan</span>
                            <p class="text-sm font-bold text-slate-900 dark:text-slate-100 m-0">{{ peminjaman.item }}</p>
                        </div>

                        <div>
                            <span class="text-[11px] font-semibold text-slate-400 dark:text-slate-500 block mb-0.5">Kode Barang / Register</span>
                            <div class="flex items-center gap-1.5 flex-wrap">
                                <span class="font-mono text-xs font-semibold text-slate-700 dark:text-slate-300 bg-slate-100 dark:bg-[#162032] border border-slate-200 dark:border-[#1f293d] px-2 py-0.5 rounded-md">
                                    {{ peminjaman.kodeAset }}
                                </span>
                                <span v-if="peminjaman.nomorRegister && peminjaman.nomorRegister !== '-'" class="font-mono text-xs text-slate-500 dark:text-slate-400 bg-slate-50 dark:bg-[#162032] border border-slate-200 dark:border-[#1f293d] px-1.5 py-0.5 rounded-md">
                                    Reg: {{ peminjaman.nomorRegister }}
                                </span>
                            </div>
                        </div>

                        <div>
                            <span class="text-[11px] font-semibold text-slate-400 dark:text-slate-500 block mb-0.5">Lokasi Ruangan Asal</span>
                            <div class="flex items-center gap-1 text-xs font-semibold text-slate-700 dark:text-slate-300">
                                <MapPin class="w-3.5 h-3.5 text-slate-400" />
                                <span>{{ peminjaman.ruanganLokasi || '-' }}</span>
                            </div>
                        </div>

                        <div>
                            <span class="text-[11px] font-semibold text-slate-400 dark:text-slate-500 block mb-0.5">Jumlah Unit</span>
                            <p class="text-xs font-bold text-slate-800 dark:text-slate-200 m-0">{{ peminjaman.jumlah }} Unit</p>
                        </div>
                    </div>

                    <!-- Unit Terkait Lainnya dalam Booking Ini -->
                    <div v-if="relatedItems && relatedItems.length > 0" class="mt-4 pt-4 border-t border-slate-100 dark:border-[#1f293d]">
                        <span class="text-[11px] font-bold text-slate-700 dark:text-slate-300 block mb-2">
                            Unit Lain yang Dipinjam Bersamaan (Kode: {{ peminjaman.kode }}):
                        </span>
                        <div class="space-y-1.5">
                            <div v-for="rel in relatedItems" :key="rel.id" class="p-2.5 rounded-xl bg-slate-50 dark:bg-[#162032] border border-slate-100 dark:border-[#1f293d] flex items-center justify-between text-xs">
                                <div>
                                    <span class="font-bold text-slate-800 dark:text-slate-200">
                                        {{ rel.tipe === 'aset' ? (rel.aset?.nama_aset ?? '-') : (rel.ruangan?.nama_ruangan ?? '-') }}
                                    </span>
                                    <span class="text-[11px] font-mono text-slate-400 ml-1.5">
                                        ({{ rel.tipe === 'aset' ? (rel.aset?.kode_aset ?? '-') : (rel.ruangan?.kode_ruangan ?? '-') }})
                                    </span>
                                </div>
                                <Link :href="`/peminjaman/${rel.id}`" class="text-[11px] font-bold text-[#499a13] hover:underline flex items-center gap-1">
                                    <span>Lihat</span>
                                    <ExternalLink class="w-3 h-3" />
                                </Link>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 3. Informasi Peminjam -->
                <div class="bg-white dark:bg-[#111827] rounded-2xl border border-slate-200 dark:border-[#1f293d] p-5 sm:p-6 shadow-sm transition-colors">
                    <div class="flex items-center justify-between border-b border-slate-100 dark:border-[#1f293d] pb-4 mb-5">
                        <div class="flex items-center gap-2.5">
                            <span class="w-8 h-8 rounded-xl bg-blue-50 dark:bg-blue-950/50 text-blue-600 dark:text-blue-400 flex items-center justify-center">
                                <User class="w-4 h-4" />
                            </span>
                            <h3 class="text-sm font-bold text-slate-900 dark:text-slate-100 m-0">Informasi Peminjam</h3>
                        </div>
                        <span class="text-xs font-bold"
                            :class="peminjaman.kategori_peminjam === 'internal' ? 'text-blue-600 dark:text-blue-400' : 'text-amber-600 dark:text-amber-400'">
                            {{ peminjaman.kategori_peminjam === 'internal' ? 'Internal Sekolah' : 'Pihak Eksternal' }}
                        </span>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-y-4 gap-x-6">
                        <div>
                            <span class="text-[11px] font-semibold text-slate-400 dark:text-slate-500 block mb-0.5">Nama Peminjam</span>
                            <p class="text-sm font-bold text-slate-900 dark:text-slate-100 m-0">{{ peminjaman.peminjam }}</p>
                        </div>

                        <div>
                            <span class="text-[11px] font-semibold text-slate-400 dark:text-slate-500 block mb-0.5">Nomor Identitas (NIP / NISN)</span>
                            <p class="text-xs font-mono font-semibold text-slate-800 dark:text-slate-200 m-0">{{ peminjaman.identitas_peminjam || '-' }}</p>
                        </div>

                        <template v-if="peminjaman.kategori_peminjam === 'internal'">
                            <div v-if="peminjaman.role && peminjaman.role !== '-'">
                                <span class="text-[11px] font-semibold text-slate-400 dark:text-slate-500 block mb-0.5">Peran / Posisi Akun</span>
                                <p class="text-xs font-semibold text-slate-700 dark:text-slate-300 m-0">{{ peminjaman.role }}</p>
                            </div>
                            <div v-if="peminjaman.email && peminjaman.email !== '-'">
                                <span class="text-[11px] font-semibold text-slate-400 dark:text-slate-500 block mb-0.5">Email</span>
                                <p class="text-xs font-medium text-slate-600 dark:text-slate-400 m-0">{{ peminjaman.email }}</p>
                            </div>
                        </template>

                        <template v-if="peminjaman.kategori_peminjam === 'eksternal'">
                            <div>
                                <span class="text-[11px] font-semibold text-slate-400 dark:text-slate-500 block mb-0.5">Instansi / Lembaga</span>
                                <p class="text-xs font-bold text-slate-800 dark:text-slate-200 m-0">{{ peminjaman.instansi_nama }}</p>
                            </div>
                            <div>
                                <span class="text-[11px] font-semibold text-slate-400 dark:text-slate-500 block mb-0.5">Penanggung Jawab</span>
                                <p class="text-xs font-semibold text-slate-700 dark:text-slate-300 m-0">{{ peminjaman.instansi_penanggung_jawab }}</p>
                            </div>
                            <div class="sm:col-span-2" v-if="peminjaman.instansi_alamat && peminjaman.instansi_alamat !== '-'">
                                <span class="text-[11px] font-semibold text-slate-400 dark:text-slate-500 block mb-0.5">Alamat Instansi</span>
                                <p class="text-xs text-slate-600 dark:text-slate-400 m-0 leading-relaxed">{{ peminjaman.instansi_alamat }}</p>
                            </div>
                        </template>

                        <!-- Indikator Surat / Dokumen Pendukung -->
                        <div class="sm:col-span-2 pt-2 border-t border-slate-100 dark:border-[#1f293d]" v-if="dokumenUrl">
                            <span class="text-[11px] font-semibold text-slate-400 dark:text-slate-500 block mb-1.5">Surat Permohonan / Dokumen Pendukung</span>
                            <div class="flex items-center gap-2 flex-wrap">
                                <button type="button" @click="showDocModal = true"
                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800/60 text-emerald-700 dark:text-emerald-300 font-semibold text-xs hover:bg-emerald-100 dark:hover:bg-emerald-900/40 transition-colors cursor-pointer shadow-2xs">
                                    <Eye class="w-3.5 h-3.5" />
                                    <span>Lihat Dokumen Surat</span>
                                </button>
                                <a :href="dokumenUrl" download
                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] hover:bg-slate-50 dark:hover:bg-[#1e293b] text-slate-700 dark:text-slate-200 font-semibold text-xs transition-colors shadow-2xs no-underline">
                                    <Download class="w-3.5 h-3.5" />
                                    <span>Unduh File</span>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 3b. Dedicated Section: Surat Permohonan / Dokumen Pendukung -->
                <div v-if="dokumenUrl" class="bg-white dark:bg-[#111827] rounded-2xl border border-slate-200 dark:border-[#1f293d] p-5 sm:p-6 shadow-sm transition-colors">
                    <div class="flex items-center justify-between border-b border-slate-100 dark:border-[#1f293d] pb-4 mb-4 flex-wrap gap-2">
                        <div class="flex items-center gap-2.5">
                            <span class="w-8 h-8 rounded-xl bg-emerald-50 dark:bg-emerald-950/50 text-[#499a13] flex items-center justify-center">
                                <FileText class="w-4 h-4" />
                            </span>
                            <div>
                                <h3 class="text-sm font-bold text-slate-900 dark:text-slate-100 m-0">Surat Permohonan / Dokumen Pendukung</h3>
                                <p class="text-[11px] text-slate-400 dark:text-slate-500 m-0">Lampiran resmi berkas surat peminjaman aset / ruangan</p>
                            </div>
                        </div>
                        <div class="flex items-center gap-2">
                            <button type="button" @click="showDocModal = true"
                                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800/60 text-emerald-700 dark:text-emerald-300 font-semibold text-xs hover:bg-emerald-100 dark:hover:bg-emerald-900/40 transition-colors cursor-pointer shadow-2xs">
                                <Eye class="w-3.5 h-3.5" />
                                <span>Lihat Layar Penuh</span>
                            </button>
                            <a :href="dokumenUrl" download
                                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] hover:bg-slate-50 dark:hover:bg-[#1e293b] text-slate-700 dark:text-slate-200 font-semibold text-xs transition-colors shadow-2xs no-underline">
                                <Download class="w-3.5 h-3.5" />
                                <span>Unduh File</span>
                            </a>
                        </div>
                    </div>

                    <!-- Dokumen Preview -->
                    <div class="rounded-xl border border-slate-200 dark:border-[#1f293d] bg-slate-50 dark:bg-[#0b0f17] overflow-hidden">
                        <div v-if="isPdfDoc" class="w-full h-[500px]">
                            <iframe :src="dokumenUrl" class="w-full h-full border-0 bg-white"></iframe>
                        </div>
                        <div v-else class="p-4 flex items-center justify-center min-h-[300px]">
                            <img :src="dokumenUrl" class="max-h-[500px] max-w-full rounded-lg object-contain shadow-xs" alt="Dokumen Surat" />
                        </div>
                    </div>
                </div>

                <!-- 4. Jadwal & Tujuan Pemakaian -->
                <div class="bg-white dark:bg-[#111827] rounded-2xl border border-slate-200 dark:border-[#1f293d] p-5 sm:p-6 shadow-sm transition-colors">
                    <div class="flex items-center justify-between border-b border-slate-100 dark:border-[#1f293d] pb-4 mb-5">
                        <div class="flex items-center gap-2.5">
                            <span class="w-8 h-8 rounded-xl bg-purple-50 dark:bg-purple-950/50 text-purple-600 dark:text-purple-400 flex items-center justify-center">
                                <Calendar class="w-4 h-4" />
                            </span>
                            <h3 class="text-sm font-bold text-slate-900 dark:text-slate-100 m-0">Jadwal & Tujuan Pemakaian</h3>
                        </div>
                        <span v-if="durasiHari" class="text-xs font-semibold text-slate-500 dark:text-slate-400">
                            Durasi: {{ durasiHari }} Hari
                        </span>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-4">
                        <div class="p-3.5 rounded-xl bg-slate-50 dark:bg-[#162032] border border-slate-100 dark:border-[#1f293d]">
                            <span class="text-[11px] font-semibold text-slate-400 dark:text-slate-500 block mb-1">Mulai Pinjam / Pemakaian</span>
                            <span class="text-xs font-bold text-slate-900 dark:text-slate-100">
                                {{ formatDate(peminjaman.tanggalPinjam) }}
                            </span>
                        </div>

                        <div class="p-3.5 rounded-xl bg-slate-50 dark:bg-[#162032] border border-slate-100 dark:border-[#1f293d]">
                            <span class="text-[11px] font-semibold text-slate-400 dark:text-slate-500 block mb-1">Tanggal Selesai / Batas</span>
                            <span class="text-xs font-bold text-slate-900 dark:text-slate-100">
                                {{ formatDate(peminjaman.tanggalKembali) }}
                            </span>
                        </div>

                        <div v-if="peminjaman.waktu" class="p-3.5 rounded-xl bg-emerald-50/50 dark:bg-emerald-950/20 border border-emerald-100 dark:border-emerald-900/40 sm:col-span-2">
                            <span class="text-[11px] font-semibold text-emerald-700 dark:text-emerald-400 block mb-1">Waktu / Jam Penggunaan Ruangan</span>
                            <span class="text-xs font-bold text-emerald-900 dark:text-emerald-200">
                                {{ peminjaman.waktu }}
                            </span>
                        </div>
                    </div>

                    <div>
                        <span class="text-[11px] font-semibold text-slate-400 dark:text-slate-500 block mb-1.5">Keperluan / Acara</span>
                        <div class="p-3.5 rounded-xl bg-slate-50 dark:bg-[#162032] border border-slate-100 dark:border-[#1f293d]">
                            <p class="text-xs text-slate-700 dark:text-slate-300 leading-relaxed m-0 whitespace-pre-line">{{ peminjaman.keperluan }}</p>
                        </div>
                    </div>
                </div>

            </div>

            <!-- Kolom Kanan: Aksi & Informasi Otorisasi (1 Kolom) -->
            <div class="space-y-6">

                <!-- 1. Form Aksi Berdasarkan Status -->
                <!-- Validasi Persetujuan (Menunggu) -->
                <div v-if="peminjaman.statusRaw === 'menunggu'" 
                    class="bg-white dark:bg-[#111827] rounded-2xl border border-amber-200 dark:border-amber-800/60 p-5 shadow-sm transition-colors">
                    <div class="flex items-center gap-2 mb-2">
                        <span class="w-7 h-7 rounded-lg bg-amber-50 dark:bg-amber-950/60 text-amber-600 dark:text-amber-400 flex items-center justify-center font-bold">
                            <Clock class="w-4 h-4" />
                        </span>
                        <h3 class="text-sm font-bold text-slate-900 dark:text-slate-100 m-0">Validasi Pengajuan</h3>
                    </div>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mb-4 leading-relaxed">
                        Tinjau permohonan peminjaman sebelum fisik aset atau kunci ruangan diserahkan.
                    </p>
                    <div class="flex flex-col gap-2.5">
                        <button @click="setujui" :disabled="approveForm.processing" 
                            class="w-full py-2.5 px-4 rounded-xl text-xs font-bold text-white bg-[#499a13] hover:bg-[#3d8210] transition-colors shadow-2xs flex items-center justify-center gap-2 cursor-pointer disabled:opacity-50">
                            <Check class="w-4 h-4" />
                            <span>{{ approveForm.processing ? 'Memproses...' : 'Setujui Peminjaman' }}</span>
                        </button>
                        <button @click="tolak" :disabled="approveForm.processing" 
                            class="w-full py-2 px-4 rounded-xl text-xs font-semibold text-rose-600 dark:text-rose-400 bg-white dark:bg-[#162032] border border-rose-200 dark:border-rose-900/50 hover:bg-rose-50 dark:hover:bg-rose-950/30 transition-colors cursor-pointer disabled:opacity-50">
                            Tolak Peminjaman
                        </button>
                    </div>
                </div>

                <!-- Form Pengembalian Manual Khusus Aset Barang (Sedang Dipinjam / Terlambat) -->
                <div v-if="(peminjaman.statusRaw === 'dipinjam' || peminjaman.statusRaw === 'terlambat') && peminjaman.jenis !== 'Ruangan'" 
                    class="bg-white dark:bg-[#111827] rounded-2xl border border-slate-200 dark:border-[#1f293d] p-5 shadow-sm transition-colors">
                    <div class="flex items-center gap-2 mb-2">
                        <span class="w-7 h-7 rounded-lg bg-emerald-50 dark:bg-emerald-950/60 text-[#499a13] dark:text-[#a3e635] flex items-center justify-center font-bold">
                            <RotateCcw class="w-4 h-4" />
                        </span>
                        <h3 class="text-sm font-bold text-slate-900 dark:text-slate-100 m-0">Proses Pengembalian Barang</h3>
                    </div>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mb-4 leading-relaxed">
                        Catat kondisi fisik barang saat dikembalikan ke sarpras.
                    </p>
                    <form @submit.prevent="submitValidasiPengembalian" class="space-y-3.5">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Kondisi Fisik Saat Kembali *</label>
                            <select v-model="validasiForm.kondisi_kembali" 
                                class="w-full px-3 py-2 rounded-xl border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] text-xs text-slate-800 dark:text-slate-200 focus:outline-none focus:border-[#499a13] cursor-pointer">
                                <option value="Baik">Baik (Sesuai Semula)</option>
                                <option value="Rusak Ringan">Rusak Ringan</option>
                                <option value="Rusak Berat">Rusak Berat</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Tanggal Pengembalian *</label>
                            <input v-model="validasiForm.tanggal_kembali_aktual" type="date" 
                                class="w-full px-3 py-2 rounded-xl border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] text-xs text-slate-800 dark:text-slate-200 focus:outline-none focus:border-[#499a13]" required />
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Catatan Fisik Pengembalian</label>
                            <textarea v-model="validasiForm.catatan_pengembalian" rows="2" placeholder="Kondisi kelengkapan, ada baret/lecet, dsb..." 
                                class="w-full px-3 py-2 rounded-xl border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] text-xs text-slate-800 dark:text-slate-200 focus:outline-none focus:border-[#499a13] resize-none"></textarea>
                        </div>
                        <button type="submit" :disabled="validasiForm.processing" 
                            class="w-full py-2.5 px-4 rounded-xl text-xs font-bold text-white bg-[#499a13] hover:bg-[#3d8210] shadow-2xs transition-colors flex items-center justify-center gap-2 cursor-pointer disabled:opacity-50">
                            <RotateCcw class="w-4 h-4" />
                            <span>{{ validasiForm.processing ? 'Menyimpan...' : 'Simpan Pengembalian' }}</span>
                        </button>
                    </form>
                </div>

                <!-- Informasi Validasi Pengembalian Otomatis Ruangan (Sedang Dipinjam) -->
                <div v-if="peminjaman.statusRaw === 'dipinjam' && peminjaman.jenis === 'Ruangan'" 
                    class="bg-white dark:bg-[#111827] rounded-2xl border border-blue-200 dark:border-blue-900/50 p-5 shadow-sm transition-colors">
                    <div class="flex items-center gap-2 mb-2">
                        <span class="w-7 h-7 rounded-lg bg-blue-50 dark:bg-blue-950/60 text-blue-600 dark:text-blue-400 flex items-center justify-center font-bold">
                            <Clock class="w-4 h-4" />
                        </span>
                        <h3 class="text-sm font-bold text-slate-900 dark:text-slate-100 m-0">Pengembalian Otomatis Sistem</h3>
                    </div>
                    <p class="text-xs text-slate-600 dark:text-slate-400 mb-4 leading-relaxed">
                        Peminjaman ruangan tidak memerlukan validasi manual. Sistem akan secara otomatis menyelesaikan peminjaman dan mengembalikan status ruangan menjadi <strong>Tersedia</strong> setelah jadwal pemakaian selesai.
                    </p>
                    <div class="p-3 rounded-xl bg-slate-50 dark:bg-[#162032] border border-slate-100 dark:border-[#1f293d] text-xs space-y-2">
                        <div class="flex items-center justify-between">
                            <span class="text-slate-400">Jadwal Selesai</span>
                            <span class="font-bold text-slate-800 dark:text-slate-200">{{ formatDate(peminjaman.tanggalKembali) }}</span>
                        </div>
                        <div v-if="peminjaman.waktu" class="flex items-center justify-between">
                            <span class="text-slate-400">Jam Selesai</span>
                            <span class="font-semibold text-emerald-600 dark:text-emerald-400">{{ peminjaman.jamSelesai || peminjaman.waktu }} WITA</span>
                        </div>
                    </div>
                </div>

                <!-- Aksi Khusus Booking (Booking) -->
                <div v-if="peminjaman.isBooking && peminjaman.statusRaw === 'booking'" 
                    class="bg-white dark:bg-[#111827] rounded-2xl border border-purple-200 dark:border-purple-900/50 p-5 shadow-sm transition-colors">
                    <div class="flex items-center gap-2 mb-2">
                        <span class="w-7 h-7 rounded-lg bg-purple-50 dark:bg-purple-950/60 text-purple-600 dark:text-purple-400 flex items-center justify-center font-bold">
                            <CalendarPlus class="w-4 h-4" />
                        </span>
                        <h3 class="text-sm font-bold text-purple-900 dark:text-purple-300 m-0">Jadwal Reservasi Aset</h3>
                    </div>
                    <p class="text-xs text-slate-600 dark:text-slate-400 mb-4 leading-relaxed">
                        Aset telah dipesan untuk rentang waktu tertentu. Anda dapat mengaktifkannya jika peminjam telah mengambil fisik aset.
                    </p>
                    <div class="flex flex-col gap-2.5">
                        <button @click="openEditBookingModal" 
                            class="w-full py-2.5 px-4 rounded-xl text-xs font-bold text-amber-700 dark:text-amber-300 bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-900/50 hover:bg-amber-100 dark:hover:bg-amber-900/60 shadow-2xs transition-colors flex items-center justify-center gap-2 cursor-pointer">
                            <Pencil class="w-4 h-4" />
                            <span>Edit Jadwal Booking</span>
                        </button>
                        <button @click="aktifkanBooking" 
                            class="w-full py-2 px-4 rounded-xl text-xs font-bold text-white bg-[#499a13] hover:bg-[#3d8210] shadow-2xs transition-colors flex items-center justify-center gap-2 cursor-pointer">
                            <Check class="w-4 h-4" />
                            <span>Aktifkan Peminjaman</span>
                        </button>
                        <button @click="batalkanBooking" 
                            class="w-full py-2 px-4 rounded-xl text-xs font-semibold text-rose-600 dark:text-rose-400 bg-white dark:bg-[#162032] border border-rose-200 dark:border-rose-900/50 hover:bg-rose-50 dark:hover:bg-rose-950/30 transition-colors cursor-pointer">
                            Batalkan & Hapus Booking
                        </button>
                    </div>
                </div>

                <!-- 2. Informasi Otorisasi & Audit -->
                <div class="bg-white dark:bg-[#111827] rounded-2xl border border-slate-200 dark:border-[#1f293d] p-5 shadow-sm transition-colors">
                    <h3 class="text-xs font-bold text-slate-400 dark:text-slate-500 uppercase tracking-wider mb-4 pb-3 border-b border-slate-100 dark:border-[#1f293d]">
                        Informasi Otorisasi
                    </h3>
                    <div class="space-y-3.5">
                        <div class="flex items-start gap-3">
                            <UserCheck class="w-4 h-4 text-slate-400 mt-0.5 shrink-0" />
                            <div>
                                <span class="text-[11px] font-semibold text-slate-400 dark:text-slate-500 block">Disetujui Oleh</span>
                                <p class="text-xs font-bold text-slate-800 dark:text-slate-200 m-0">{{ peminjaman.disetujuiOleh || '-' }}</p>
                                <span v-if="peminjaman.disetujuiPada && peminjaman.disetujuiPada !== '-'" class="text-[10px] text-slate-400 block mt-0.5">
                                    {{ formatDateTime(peminjaman.disetujuiPada) }}
                                </span>
                            </div>
                        </div>

                        <div v-if="peminjaman.diterimaOleh" class="flex items-start gap-3 pt-3 border-t border-slate-100 dark:border-[#1f293d]">
                            <ShieldCheck class="w-4 h-4 text-[#499a13] mt-0.5 shrink-0" />
                            <div>
                                <span class="text-[11px] font-semibold text-slate-400 dark:text-slate-500 block">Diterima Kembali Oleh</span>
                                <p class="text-xs font-bold text-slate-800 dark:text-slate-200 m-0">{{ peminjaman.diterimaOleh }}</p>
                            </div>
                        </div>

                        <div class="flex items-start gap-3 pt-3 border-t border-slate-100 dark:border-[#1f293d]">
                            <Clock class="w-4 h-4 text-slate-400 mt-0.5 shrink-0" />
                            <div>
                                <span class="text-[11px] font-semibold text-slate-400 dark:text-slate-500 block">Waktu Pencatatan</span>
                                <p class="text-xs font-semibold text-slate-700 dark:text-slate-300 m-0">{{ formatDateTime(peminjaman.createdAt) }}</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 3. Tombol Kembali ke Manajemen Peminjaman -->
                <div>
                    <Link href="/peminjaman" 
                        class="flex items-center justify-center gap-2 w-full py-2.5 px-4 rounded-xl text-xs font-semibold text-slate-600 dark:text-slate-300 bg-white dark:bg-[#111827] border border-slate-200 dark:border-[#1f293d] hover:bg-slate-50 dark:hover:bg-[#162032] transition-colors shadow-2xs no-underline cursor-pointer">
                        <ArrowLeft class="w-4 h-4" />
                        <span>Kembali ke Manajemen Peminjaman</span>
                    </Link>
                </div>

            </div>
        </div>
        <!-- Modal Konfirmasi Teruskan Laporan Masuk -->
        <ConfirmModal
            :show="showForwardModal"
            type="warning"
            title="Teruskan ke Laporan Masuk"
            message="Data pengembalian rusak ini akan diteruskan ke Laporan Masuk Kerusakan untuk segera ditindaklanjuti. Kondisi fisik aset di inventaris akan otomatis disinkronkan."
            confirmText="Teruskan Laporan"
            :loading="forwardLoading"
            @close="showForwardModal = false"
            @confirm="konfirmasiTeruskanLaporan"
        >
            <div class="bg-slate-50 dark:bg-[#162032] border border-slate-200 dark:border-[#1f293d] rounded-xl p-3.5 text-left text-xs space-y-2 mb-1">
                <div class="flex justify-between items-center">
                    <span class="text-slate-400">Kode Peminjaman</span>
                    <span class="font-mono font-bold text-slate-700 dark:text-slate-200 bg-white dark:bg-[#111827] px-2 py-0.5 rounded border border-slate-200 dark:border-[#1f293d]">{{ peminjaman.kode }}</span>
                </div>
                <div class="flex justify-between items-center">
                    <span class="text-slate-400">Aset / Ruangan</span>
                    <span class="font-bold text-slate-800 dark:text-slate-100">{{ peminjaman.item }}</span>
                </div>
                <div class="flex justify-between items-center">
                    <span class="text-slate-400">Kondisi Saat Dikembalikan</span>
                    <span class="font-bold text-rose-600 dark:text-rose-400">{{ peminjaman.kondisiKembali || 'Rusak' }}</span>
                </div>
            </div>
        </ConfirmModal>

        <!-- Modal Konfirmasi Aksi (Tolak, Booking, dll.) -->
        <ConfirmModal
            :show="actionConfirm.show"
            :type="actionConfirm.type"
            :title="actionConfirm.title"
            :message="actionConfirm.message"
            :confirmText="actionConfirm.confirmText"
            @close="actionConfirm.show = false"
            @confirm="handleActionConfirm"
        />

        <!-- Modal Preview Dokumen Surat Permohonan -->
        <div v-if="showDocModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs" @click.self="showDocModal = false">
            <div class="bg-white dark:bg-[#111827] rounded-2xl border border-slate-200 dark:border-[#1f293d] shadow-2xl w-full max-w-4xl max-h-[90vh] flex flex-col overflow-hidden animate-in fade-in zoom-in-95 duration-200">
                <!-- Header Modal -->
                <div class="px-5 py-4 border-b border-slate-100 dark:border-[#1f293d] flex items-center justify-between">
                    <div class="flex items-center gap-2.5">
                        <div class="w-8 h-8 rounded-lg bg-emerald-50 dark:bg-emerald-950/50 text-[#499a13] flex items-center justify-center">
                            <FileText class="w-4 h-4" />
                        </div>
                        <div>
                            <h3 class="text-sm font-bold text-slate-800 dark:text-slate-100 m-0">Surat Permohonan / Dokumen Pendukung</h3>
                            <p class="text-[11px] text-slate-400 dark:text-slate-500 m-0">Peminjaman {{ peminjaman.kode }}</p>
                        </div>
                    </div>
                    <div class="flex items-center gap-2">
                        <a :href="dokumenUrl" download
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] text-xs font-semibold text-slate-700 dark:text-slate-200 hover:bg-slate-50 no-underline shadow-2xs">
                            <Download class="w-3.5 h-3.5" />
                            <span>Unduh File</span>
                        </a>
                        <button type="button" @click="showDocModal = false" class="p-1.5 text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 rounded-lg cursor-pointer">
                            <X class="w-5 h-5" />
                        </button>
                    </div>
                </div>

                <!-- Body Modal -->
                <div class="p-4 flex-1 overflow-auto bg-slate-100 dark:bg-[#0b0f17] flex items-center justify-center min-h-[400px]">
                    <iframe v-if="isPdfDoc" :src="dokumenUrl" class="w-full h-[65vh] rounded-xl border border-slate-200 dark:border-[#1f293d] bg-white"></iframe>
                    <img v-else :src="dokumenUrl" class="max-h-[65vh] max-w-full rounded-xl object-contain shadow-xs" alt="Dokumen Surat" />
                </div>

                <!-- Footer Modal -->
                <div class="px-5 py-3 border-t border-slate-100 dark:border-[#1f293d] bg-slate-50 dark:bg-[#162032]/50 flex justify-end">
                    <button type="button" @click="showDocModal = false" class="px-4 py-2 rounded-xl border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] text-xs font-semibold text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-[#1e293b] cursor-pointer">
                        Tutup
                    </button>
                </div>
            </div>
        </div>

        <!-- ======================================================== -->
        <!-- MODAL EDIT JADWAL BOOKING                                -->
        <!-- ======================================================== -->
        <div v-if="showEditBookingModal" 
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50 backdrop-blur-xs overflow-y-auto"
        >
            <div class="bg-white dark:bg-[#111827] rounded-2xl border border-slate-200 dark:border-[#1f293d] shadow-2xl max-w-lg w-full overflow-hidden transition-all my-8 max-h-[90vh] flex flex-col">
                
                <!-- Modal Header -->
                <div class="p-5 border-b border-slate-100 dark:border-[#1f293d] flex items-center justify-between shrink-0">
                    <div class="flex items-center gap-3">
                        <div class="w-9 h-9 rounded-xl bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-900/50 flex items-center justify-center text-amber-600 dark:text-amber-400">
                            <Pencil class="w-4 h-4" />
                        </div>
                        <div>
                            <h3 class="text-sm font-bold text-slate-900 dark:text-slate-100 m-0">
                                {{ peminjaman.isBooking ? 'Edit Jadwal Booking' : 'Edit Peminjaman' }}
                            </h3>
                            <span class="font-mono text-xs text-slate-400">
                                {{ peminjaman.kode }}
                            </span>
                        </div>
                    </div>
                    <button type="button" @click="closeEditBookingModal" class="text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 cursor-pointer">
                        <X class="w-5 h-5" />
                    </button>
                </div>

                <!-- Modal Form Body -->
                <form @submit.prevent="submitEditBooking" class="p-5 space-y-4 overflow-y-auto flex-1">
                    
                    <!-- Ringkasan Unit / Ruangan -->
                    <div class="p-3 rounded-xl border border-slate-100 dark:border-[#1f293d] bg-slate-50 dark:bg-[#162032] text-xs space-y-1.5">
                        <div class="flex justify-between items-center">
                            <span class="text-slate-400">Tipe / Objek:</span>
                            <span class="font-bold text-slate-800 dark:text-slate-200">{{ peminjaman.jenis }}</span>
                        </div>
                        <div class="flex justify-between items-center">
                            <span class="text-slate-400">Nama Aset / Ruangan:</span>
                            <span class="font-bold text-slate-800 dark:text-slate-200">{{ peminjaman.item }}</span>
                        </div>
                    </div>

                    <!-- Kategori Peminjam (Internal / Eksternal) -->
                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">
                            Kategori Peminjam <span class="text-rose-500">*</span>
                        </label>
                        <div class="grid grid-cols-2 gap-2">
                            <button 
                                type="button"
                                @click="editBookingForm.kategori_peminjam = 'internal'"
                                :class="[
                                    'py-2 px-3 text-xs font-semibold rounded-xl border transition-all text-center cursor-pointer',
                                    editBookingForm.kategori_peminjam === 'internal'
                                        ? 'bg-emerald-50 dark:bg-emerald-950/40 border-emerald-500 text-emerald-600 dark:text-emerald-400 shadow-xs'
                                        : 'bg-white dark:bg-[#162032] border-slate-200 dark:border-[#1f293d] text-slate-600 dark:text-slate-400 hover:bg-slate-50'
                                ]"
                            >
                                Internal (Guru / Siswa)
                            </button>
                            <button 
                                type="button"
                                @click="editBookingForm.kategori_peminjam = 'eksternal'"
                                :class="[
                                    'py-2 px-3 text-xs font-semibold rounded-xl border transition-all text-center cursor-pointer',
                                    editBookingForm.kategori_peminjam === 'eksternal'
                                        ? 'bg-blue-50 dark:bg-blue-950/40 border-blue-500 text-blue-600 dark:text-blue-400 shadow-xs'
                                        : 'bg-white dark:bg-[#162032] border-slate-200 dark:border-[#1f293d] text-slate-600 dark:text-slate-400 hover:bg-slate-50'
                                ]"
                            >
                                Eksternal (Lembaga Luar)
                            </button>
                        </div>
                    </div>

                    <!-- Nama Lengkap Peminjam -->
                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">
                            Nama Peminjam <span class="text-rose-500">*</span>
                        </label>
                        <input 
                            v-model="editBookingForm.nama_peminjam" 
                            type="text" 
                            required
                            placeholder="Masukkan nama peminjam..."
                            class="w-full text-xs rounded-xl border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] text-slate-800 dark:text-slate-100 p-2.5 focus:border-[#499a13] focus:ring-1 focus:ring-[#499a13] outline-hidden" 
                        />
                        <p v-if="editBookingForm.errors.nama_peminjam" class="text-rose-500 text-[11px] mt-1">{{ editBookingForm.errors.nama_peminjam }}</p>
                    </div>

                    <!-- Identitas / NIP / NISN (Internal) -->
                    <div v-if="editBookingForm.kategori_peminjam === 'internal'">
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">
                            NIP / NISN / No. Identitas <span class="text-slate-400 font-normal">(Opsional)</span>
                        </label>
                        <input 
                            v-model="editBookingForm.identitas_peminjam" 
                            type="text" 
                            placeholder="Nomor identitas / NIP..."
                            class="w-full text-xs rounded-xl border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] text-slate-800 dark:text-slate-100 p-2.5 focus:border-[#499a13] focus:ring-1 focus:ring-[#499a13] outline-hidden" 
                        />
                    </div>

                    <!-- Nama Instansi & Penanggung Jawab (Eksternal) -->
                    <template v-if="editBookingForm.kategori_peminjam === 'eksternal'">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">
                                Nama Instansi / Organisasi <span class="text-rose-500">*</span>
                            </label>
                            <input 
                                v-model="editBookingForm.instansi_nama" 
                                type="text" 
                                required
                                placeholder="Contoh: PT. Telekomunikasi Indonesia, Komunitas..."
                                class="w-full text-xs rounded-xl border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] text-slate-800 dark:text-slate-100 p-2.5 focus:border-[#499a13] focus:ring-1 focus:ring-[#499a13] outline-hidden" 
                            />
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">
                                Penanggung Jawab Instansi
                            </label>
                            <input 
                                v-model="editBookingForm.instansi_penanggung_jawab" 
                                type="text" 
                                placeholder="Nama penanggung jawab lembaga..."
                                class="w-full text-xs rounded-xl border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] text-slate-800 dark:text-slate-100 p-2.5 focus:border-[#499a13] focus:ring-1 focus:ring-[#499a13] outline-hidden" 
                            />
                        </div>
                    </template>

                    <!-- Keperluan Pemakaian -->
                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">
                            Keperluan / Acara Kegiatan <span class="text-rose-500">*</span>
                        </label>
                        <textarea 
                            v-model="editBookingForm.keperluan" 
                            rows="2" 
                            required
                            placeholder="Keperluan peminjaman / acara..."
                            class="w-full text-xs rounded-xl border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] text-slate-800 dark:text-slate-100 p-2.5 focus:border-[#499a13] focus:ring-1 focus:ring-[#499a13] outline-hidden"
                        ></textarea>
                        <p v-if="editBookingForm.errors.keperluan" class="text-rose-500 text-[11px] mt-1">{{ editBookingForm.errors.keperluan }}</p>
                    </div>

                    <!-- Pengaturan Jadwal & Waktu -->
                    <div class="border-t border-slate-100 dark:border-[#1f293d] pt-3">
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-2">
                            Pengaturan Waktu Pelaksanaan <span class="text-rose-500">*</span>
                        </label>

                        <!-- Error Bentrok Jadwal jika ada -->
                        <div v-if="editBookingForm.errors.jadwal" class="mb-3 p-3 rounded-xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-900/50 text-rose-600 dark:text-rose-400 text-xs flex items-start gap-2">
                            <AlertTriangle class="w-4 h-4 shrink-0 mt-0.5" />
                            <span>{{ editBookingForm.errors.jadwal }}</span>
                        </div>

                        <div class="space-y-2.5">
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                <div>
                                    <label class="block text-[11px] font-semibold text-slate-600 dark:text-slate-400 mb-1">Tanggal Mulai</label>
                                    <input 
                                        v-model="editBookingForm.tanggal_pinjam" 
                                        type="date" 
                                        required
                                        class="w-full text-xs rounded-xl border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] text-slate-800 dark:text-slate-100 p-2.5 focus:border-[#499a13] outline-hidden" 
                                    />
                                    <p v-if="editBookingForm.errors.tanggal_pinjam" class="text-rose-500 text-[11px] mt-1">{{ editBookingForm.errors.tanggal_pinjam }}</p>
                                </div>
                                <div>
                                    <label class="block text-[11px] font-semibold text-slate-600 dark:text-slate-400 mb-1">Tanggal Selesai</label>
                                    <input 
                                        v-model="editBookingForm.tanggal_kembali_rencana" 
                                        type="date" 
                                        :min="editBookingForm.tanggal_pinjam"
                                        class="w-full text-xs rounded-xl border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] text-slate-800 dark:text-slate-100 p-2.5 focus:border-[#499a13] outline-hidden" 
                                    />
                                </div>
                            </div>

                            <div v-if="peminjaman.jenis === 'Ruangan' || editBookingForm.jam_mulai" class="grid grid-cols-2 gap-2">
                                <div>
                                    <label class="block text-[11px] font-semibold text-slate-600 dark:text-slate-400 mb-1">Jam Mulai</label>
                                    <input 
                                        v-model="editBookingForm.jam_mulai" 
                                        type="time" 
                                        :required="peminjaman.jenis === 'Ruangan'"
                                        class="w-full text-xs rounded-xl border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] text-slate-800 dark:text-slate-100 p-2.5 focus:border-[#499a13] outline-hidden" 
                                    />
                                </div>
                                <div>
                                    <label class="block text-[11px] font-semibold text-slate-600 dark:text-slate-400 mb-1">Jam Selesai</label>
                                    <input 
                                        v-model="editBookingForm.jam_selesai" 
                                        type="time" 
                                        :required="peminjaman.jenis === 'Ruangan'"
                                        class="w-full text-xs rounded-xl border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] text-slate-800 dark:text-slate-100 p-2.5 focus:border-[#499a13] outline-hidden" 
                                    />
                                    <p v-if="editBookingForm.errors.jam_selesai" class="text-rose-500 text-[11px] mt-1">{{ editBookingForm.errors.jam_selesai }}</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Dokumen Pendukung Baru (Opsional) -->
                    <div class="border-t border-slate-100 dark:border-[#1f293d] pt-3">
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">
                            Dokumen Pendukung / Surat Permohonan <span class="text-slate-400 font-normal">(Opsional)</span>
                        </label>
                        <div v-if="peminjaman.dokumen_pendukung" class="mb-2">
                            <a :href="'/storage/' + peminjaman.dokumen_pendukung" target="_blank" class="inline-flex items-center gap-1.5 text-xs text-[#499a13] hover:underline font-semibold">
                                <FileText class="w-3.5 h-3.5" />
                                Lihat Berkas Saat Ini
                            </a>
                        </div>
                        <input 
                            type="file" 
                            accept=".pdf,.jpg,.jpeg,.png"
                            @change="e => editBookingForm.dokumen_pendukung = e.target.files[0]"
                            class="w-full text-xs file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-slate-100 dark:file:bg-[#162032] file:text-slate-700 dark:file:text-slate-200 hover:file:bg-slate-200 text-slate-500 cursor-pointer"
                        />
                        <p class="text-[10px] text-slate-400 mt-1">Format: PDF, JPG, PNG (Maks 8 MB). Kosongkan jika tidak ingin mengganti berkas.</p>
                    </div>

                    <!-- Modal Actions -->
                    <div class="pt-3 border-t border-slate-100 dark:border-[#1f293d] flex items-center justify-end gap-2 shrink-0">
                        <button 
                            type="button" 
                            @click="closeEditBookingModal" 
                            class="px-4 py-2 text-xs font-semibold rounded-xl border border-slate-200 dark:border-[#1f293d] text-slate-600 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-[#162032] transition-colors cursor-pointer"
                        >
                            Batal
                        </button>
                        <button 
                            type="submit" 
                            :disabled="editBookingForm.processing"
                            class="px-5 py-2 text-xs font-bold rounded-xl bg-[#499a13] hover:bg-[#3d8210] text-white transition-colors cursor-pointer flex items-center gap-1.5 shadow-sm disabled:opacity-50"
                        >
                            <span v-if="editBookingForm.processing">Menyimpan...</span>
                            <span v-else>Simpan Perubahan</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>

    </AuthenticatedLayout>
</template>
