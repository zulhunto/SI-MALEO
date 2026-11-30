<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { ref, computed, watch, onMounted, onBeforeUnmount } from 'vue';
import FilterDropdown from '@/Components/FilterDropdown.vue';
import ConfirmModal from '@/Components/ConfirmModal.vue';
import { 
    Search, 
    Plus, 
    FileText, 
    ArrowLeftRight, 
    Clock, 
    RotateCcw, 
    Eye, 
    Check, 
    X, 
    Box, 
    Calendar, 
    CalendarDays,
    CalendarPlus,
    ChevronDown,
    AlertTriangle,
    CheckCircle2,
    Pencil
} from 'lucide-vue-next';
import { useToast } from '@/Composables/useToast';

const props = defineProps({
    peminjamanAktif:  { type: Array, default: () => [] },
    bookingList:      { type: Array, default: () => [] },
    pengembalianList: { type: Array, default: () => [] },
    stats:            { type: Object, default: () => ({}) },
});

const { addToast } = useToast();

// Tab Navigasi: 'aktif' | 'booking' | 'pengembalian'
const activeTab = ref('aktif');
const search = ref('');

// Filter State Terpadu (Kategori, Status, Jenis, dan Jadwal/Waktu)
const filterState = ref({
    status: '',
    jenis: '',
    kondisi: '',
    kategori_peminjam: '',
    tanggal: '',
    bulan: '',
    waktu: ''
});

const dateMode = ref('tanggal'); // 'tanggal' | 'bulan'

// State Filter Waktu & Tanggal (Disinkronkan secara reaktif dengan filterState)
const filterTanggal = computed({
    get: () => filterState.value.tanggal || '',
    set: (val) => {
        filterState.value.tanggal = val;
        if (val) {
            filterState.value.bulan = '';
            dateMode.value = 'tanggal';
        }
    }
});

const filterBulan = computed({
    get: () => filterState.value.bulan || '',
    set: (val) => {
        filterState.value.bulan = val;
        if (val) {
            filterState.value.tanggal = '';
            dateMode.value = 'bulan';
        }
    }
});

const filterWaktu = computed({
    get: () => filterState.value.waktu || '',
    set: (val) => {
        filterState.value.waktu = val;
    }
});

function setDateMode(mode) {
    dateMode.value = mode;
    if (mode === 'tanggal') {
        filterBulan.value = '';
    } else {
        filterTanggal.value = '';
    }
}

const todayStr = computed(() => {
    const now = new Date();
    const y = now.getFullYear();
    const m = String(now.getMonth() + 1).padStart(2, '0');
    const d = String(now.getDate()).padStart(2, '0');
    return `${y}-${m}-${d}`;
});

const tomorrowStr = computed(() => {
    const now = new Date();
    const tom = new Date(now);
    tom.setDate(now.getDate() + 1);
    const y = tom.getFullYear();
    const m = String(tom.getMonth() + 1).padStart(2, '0');
    const d = String(tom.getDate()).padStart(2, '0');
    return `${y}-${m}-${d}`;
});

const thisMonthStr = computed(() => {
    const now = new Date();
    const y = now.getFullYear();
    const m = String(now.getMonth() + 1).padStart(2, '0');
    return `${y}-${m}`;
});

function setQuickTime(val) {
    if (filterWaktu.value === val) {
        filterWaktu.value = '';
    } else {
        filterWaktu.value = val;
    }
}

function setShortcut(type) {
    if (type === 'today') {
        dateMode.value = 'tanggal';
        filterTanggal.value = todayStr.value;
    } else if (type === 'tomorrow') {
        dateMode.value = 'tanggal';
        filterTanggal.value = tomorrowStr.value;
    } else if (type === 'thisMonth') {
        dateMode.value = 'bulan';
        filterBulan.value = thisMonthStr.value;
    }
}

// Reset semua filter waktu & tanggal
function resetDateTimeFilter() {
    filterState.value.tanggal = '';
    filterState.value.bulan = '';
    filterState.value.waktu = '';
}

// Reset seluruh pencarian & filter
function resetAllFilters() {
    search.value = '';
    filterState.value = {
        status: '',
        jenis: '',
        kondisi: '',
        kategori_peminjam: '',
        tanggal: '',
        bulan: '',
        waktu: ''
    };
}

const hasActiveDateTimeFilter = computed(() => {
    return Boolean(filterTanggal.value || filterBulan.value || filterWaktu.value);
});

const dateTimeFilterBadge = computed(() => {
    if (filterTanggal.value) {
        return formatDisplayDate(filterTanggal.value);
    }
    if (filterBulan.value) {
        return formatDisplayMonth(filterBulan.value);
    }
    if (filterWaktu.value) {
        return filterWaktu.value;
    }
    return '';
});

const dateTimeFilterLabel = computed(() => {
    const parts = [];
    if (filterTanggal.value) {
        parts.push(formatDisplayDate(filterTanggal.value));
    } else if (filterBulan.value) {
        parts.push(formatDisplayMonth(filterBulan.value));
    }
    if (filterWaktu.value) {
        parts.push(filterWaktu.value + ' WITA');
    }
    if (parts.length === 0) return 'Jadwal & Waktu';
    return parts.join(' • ');
});

const totalActiveFilterCount = computed(() => {
    let count = 0;
    if (filterState.value.status) count++;
    if (filterState.value.jenis) count++;
    if (filterState.value.kondisi) count++;
    if (filterState.value.kategori_peminjam) count++;
    if (filterTanggal.value || filterBulan.value) count++;
    if (filterWaktu.value) count++;
    return count;
});

const hasActiveCategoryFilter = computed(() => {
    return Boolean(
        filterState.value.status || 
        filterState.value.jenis || 
        filterState.value.kondisi || 
        filterState.value.kategori_peminjam
    );
});

// Format helper untuk display badge
function formatDisplayDate(dateStr) {
    if (!dateStr) return '';
    try {
        const parts = dateStr.split('-');
        if (parts.length === 3) {
            const d = new Date(parts[0], parts[1] - 1, parts[2]);
            return d.toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' });
        }
    } catch (e) {}
    return dateStr;
}

function formatDisplayMonth(monthStr) {
    if (!monthStr) return '';
    try {
        const parts = monthStr.split('-');
        if (parts.length === 2) {
            const d = new Date(parts[0], parts[1] - 1, 1);
            return d.toLocaleDateString('id-ID', { month: 'long', year: 'numeric' });
        }
    } catch (e) {}
    return monthStr;
}

// Reset filter dan search saat tab berpindah
watch(activeTab, () => {
    search.value = '';
    filterState.value = {
        status: '',
        jenis: '',
        kondisi: '',
        kategori_peminjam: '',
        tanggal: '',
        bulan: '',
        waktu: ''
    };
});

// Opsi filter dinamis sesuai tab aktif (semua tab kini menyertakan kategori Jadwal & Waktu)
const currentFilterOptions = computed(() => {
    const jadwalOption = {
        key: 'jadwal',
        label: 'Jadwal & Waktu',
        keys: ['tanggal', 'bulan', 'waktu'],
        badge: dateTimeFilterBadge.value,
        width: 'w-[330px] sm:w-[370px]'
    };

    if (activeTab.value === 'aktif') {
        return [
            {
                key: 'status',
                label: 'Status Peminjaman',
                items: ['Dipinjam', 'Menunggu', 'Terlambat']
            },
            {
                key: 'jenis',
                label: 'Jenis Item',
                items: ['Barang', 'Ruangan']
            },
            {
                key: 'kategori_peminjam',
                label: 'Kategori Peminjam',
                items: ['Internal', 'Eksternal']
            },
            jadwalOption
        ];
    } else if (activeTab.value === 'booking') {
        return [
            {
                key: 'status',
                label: 'Status Reservasi',
                items: ['Menunggu', 'Disetujui', 'Booking', 'Dibatalkan']
            },
            {
                key: 'jenis',
                label: 'Jenis Item',
                items: ['Barang', 'Ruangan']
            },
            {
                key: 'kategori_peminjam',
                label: 'Kategori Peminjam',
                items: ['Internal', 'Eksternal']
            },
            jadwalOption
        ];
    } else {
        return [
            {
                key: 'kondisi',
                label: 'Kondisi Fisik',
                items: ['Baik', 'Rusak Ringan', 'Rusak Berat']
            },
            {
                key: 'jenis',
                label: 'Jenis Item',
                items: ['Barang', 'Ruangan']
            },
            {
                key: 'kategori_peminjam',
                label: 'Kategori Peminjam',
                items: ['Internal', 'Eksternal']
            },
            jadwalOption
        ];
    }
});

// Filtered data berdasarkan tab aktif dan filter aktif
const filteredList = computed(() => {
    const q = search.value.trim().toLowerCase();
    let list = [];

    if (activeTab.value === 'aktif') {
        list = props.peminjamanAktif;
    } else if (activeTab.value === 'booking') {
        list = props.bookingList;
    } else {
        list = props.pengembalianList;
    }

    return list.filter(item => {
        // Pencarian teks
        if (q) {
            const peminjam = (item.peminjam || '').toLowerCase();
            const kode = (item.kode || '').toLowerCase();
            const itm = (item.item || '').toLowerCase();
            const itemKode = (item.item_kode || '').toLowerCase();
            const keperluan = (item.keperluan || '').toLowerCase();
            const instansi = (item.instansi || '').toLowerCase();
            const matchItemsList = item.items_list && item.items_list.some(sub => 
                (sub.nama || '').toLowerCase().includes(q) || (sub.kode || '').toLowerCase().includes(q)
            );

            const match = peminjam.includes(q) ||
                kode.includes(q) ||
                itm.includes(q) ||
                itemKode.includes(q) ||
                keperluan.includes(q) ||
                instansi.includes(q) ||
                matchItemsList;

            if (!match) return false;
        }

        // Filter Status
        if (filterState.value.status) {
            const raw = (item.status_raw || '').toLowerCase();
            const formatted = (item.status || '').toLowerCase();
            const target = filterState.value.status.toLowerCase();
            if (!raw.includes(target) && !formatted.includes(target)) {
                return false;
            }
        }

        // Filter Jenis
        if (filterState.value.jenis) {
            const targetJenis = filterState.value.jenis.toLowerCase();
            const itemJenis = (item.jenis || (item.tipe === 'aset' ? 'Barang' : 'Ruangan')).toLowerCase();
            if (itemJenis !== targetJenis) return false;
        }

        // Filter Kategori Peminjam
        if (filterState.value.kategori_peminjam) {
            const targetKat = filterState.value.kategori_peminjam.toLowerCase();
            const itemKat = (item.kategori_peminjam || '').toLowerCase();
            if (itemKat !== targetKat) return false;
        }

        // Filter Kondisi Fisik Kembali
        if (filterState.value.kondisi) {
            const targetKondisi = filterState.value.kondisi.toLowerCase();
            const itemKondisi = (item.kondisi_kembali || '').toLowerCase();
            if (itemKondisi !== targetKondisi) return false;
        }

        // Filter Tanggal Spesifik (YYYY-MM-DD)
        if (filterTanggal.value) {
            const targetTgl = filterTanggal.value;
            let matchTgl = false;

            if (item.sesi_list && item.sesi_list.length > 0) {
                matchTgl = item.sesi_list.some(s => {
                    const start = s.tanggal_raw || '';
                    const end = s.tanggal_kembali_raw || start;
                    return (start <= targetTgl && targetTgl <= end) || start === targetTgl;
                });
            } else {
                const start = item.tanggal_pinjam_raw || '';
                const end = item.tanggal_kembali_raw || start;
                matchTgl = (start <= targetTgl && targetTgl <= end) || start === targetTgl;
            }

            if (!matchTgl) return false;
        }

        // Filter Bulan (YYYY-MM)
        if (filterBulan.value) {
            const targetBln = filterBulan.value;
            let matchBln = false;

            if (item.sesi_list && item.sesi_list.length > 0) {
                matchBln = item.sesi_list.some(s => {
                    const start = (s.tanggal_raw || '').substring(0, 7);
                    const end = (s.tanggal_kembali_raw || s.tanggal_raw || '').substring(0, 7);
                    return (start <= targetBln && targetBln <= end) || start === targetBln;
                });
            } else {
                const start = (item.tanggal_pinjam_raw || '').substring(0, 7);
                const end = (item.tanggal_kembali_raw || item.tanggal_pinjam_raw || '').substring(0, 7);
                matchBln = (start <= targetBln && targetBln <= end) || start === targetBln;
            }

            if (!matchBln) return false;
        }

        // Filter Waktu / Jam Pemakaian (HH:mm)
        // Mengecek apakah jam yang dicari sedang dipakai/dibooking pada jadwal terkait
        if (filterWaktu.value) {
            const targetJam = filterWaktu.value;
            let matchJam = false;

            // Jika filter tanggal spesifik juga aktif, cek jam khusus pada sesi yang cocok dengan tanggal tersebut
            if (filterTanggal.value) {
                const targetTgl = filterTanggal.value;
                const matchingSessions = (item.sesi_list || []).filter(s => {
                    const start = s.tanggal_raw || '';
                    const end = s.tanggal_kembali_raw || start;
                    return (start <= targetTgl && targetTgl <= end) || start === targetTgl;
                });

                if (matchingSessions.length > 0) {
                    matchJam = matchingSessions.some(s => {
                        const jm = s.jam_mulai;
                        const js = s.jam_selesai;
                        if (!jm || !js) return true; // all-day booking
                        return jm <= targetJam && targetJam <= js;
                    });
                } else {
                    const jm = item.jam_mulai;
                    const js = item.jam_selesai;
                    if (!jm || !js) matchJam = true;
                    else matchJam = (jm <= targetJam && targetJam <= js);
                }
            } else {
                // Jika tidak difilter tanggal spesifik (bisa tanpa tanggal atau bersama filter bulan)
                if (item.sesi_list && item.sesi_list.length > 0) {
                    matchJam = item.sesi_list.some(s => {
                        const jm = s.jam_mulai;
                        const js = s.jam_selesai;
                        if (!jm || !js) return true;
                        return jm <= targetJam && targetJam <= js;
                    });
                } else {
                    const jm = item.jam_mulai;
                    const js = item.jam_selesai;
                    if (!jm || !js) matchJam = true;
                    else matchJam = (jm <= targetJam && targetJam <= js);
                }
            }

            if (!matchJam) return false;
        }

        return true;
    });
});

// Modal Pengembalian
const showReturnModal = ref(false);
const selectedPeminjaman = ref(null);

const returnForm = useForm({
    kondisi_kembali: 'Baik',
    tanggal_kembali_aktual: new Date().toISOString().substr(0, 10),
    catatan_pengembalian: '',
});

function openReturnModal(item) {
    if (item.tipe === 'ruangan' || item.jenis === 'Ruangan') {
        addToast('Peminjaman ruangan divalidasi dan dikembalikan secara otomatis oleh sistem saat jadwal selesai.', 'info');
        return;
    }
    selectedPeminjaman.value = item;
    returnForm.kondisi_kembali = 'Baik';
    returnForm.tanggal_kembali_aktual = new Date().toISOString().substr(0, 10);
    returnForm.catatan_pengembalian = '';
    showReturnModal.value = true;
}

function closeReturnModal() {
    showReturnModal.value = false;
    selectedPeminjaman.value = null;
    returnForm.reset();
}

function submitReturn() {
    if (!selectedPeminjaman.value) return;

    returnForm.post(`/peminjaman/${selectedPeminjaman.value.id}/pengembalian`, {
        preserveScroll: true,
        onSuccess: () => {
            closeReturnModal();
            addToast('Pengembalian aset berhasil dicatat!', 'success');
        },
        onError: () => {
            addToast('Gagal mencatat pengembalian aset. Periksa isian form.', 'error');
        }
    });
}

// State Modal Konfirmasi Teruskan Laporan
const showForwardModal = ref(false);
const itemToForward = ref(null);
const forwardLoading = ref(false);

function teruskanKeLaporan(item) {
    itemToForward.value = item;
    showForwardModal.value = true;
}

function konfirmasiTeruskanLaporan() {
    if (!itemToForward.value) return;
    forwardLoading.value = true;
    router.post(`/peminjaman/${itemToForward.value.id}/teruskan-laporan`, {}, {
        preserveScroll: true,
        onSuccess: () => {
            showForwardModal.value = false;
            itemToForward.value = null;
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

// State Modal Konfirmasi Booking
const bookingConfirm = ref({
    show: false,
    type: 'primary',
    title: '',
    message: '',
    confirmText: '',
    id: null,
    action: null
});

function aktifkanBooking(id) {
    bookingConfirm.value = {
        show: true,
        type: 'primary',
        title: 'Aktifkan Peminjaman',
        message: 'Aktifkan jadwal booking/reservasi ini menjadi peminjaman resmi yang sedang aktif?',
        confirmText: 'Ya, Aktifkan',
        id,
        action: 'aktifkan'
    };
}

function batalkanBooking(id) {
    bookingConfirm.value = {
        show: true,
        type: 'danger',
        title: 'Hapus Jadwal Booking',
        message: 'Apakah Anda yakin ingin menghapus jadwal booking ini? Jadwal yang salah akan dihapus dan aset/ruangan akan kembali berstatus tersedia.',
        confirmText: 'Ya, Hapus',
        id,
        action: 'batalkan'
    };
}

function handleBookingConfirm() {
    const { id, action } = bookingConfirm.value;
    if (!id) return;
    if (action === 'aktifkan') {
        router.post(`/peminjaman/${id}/aktifkan-booking`, {}, {
            preserveScroll: true,
            onSuccess: () => {
                bookingConfirm.value.show = false;
                addToast('Booking berhasil diaktifkan menjadi peminjaman aktif.', 'success');
            }
        });
    } else if (action === 'batalkan') {
        router.post(`/peminjaman/${id}/batalkan-booking`, {}, {
            preserveScroll: true,
            onSuccess: () => {
                bookingConfirm.value.show = false;
                addToast('Jadwal booking berhasil dibatalkan dan dihapus.', 'info');
            }
        });
    }
}

// State Modal Edit Booking
const showEditBookingModal = ref(false);
const selectedBookingForEdit = ref(null);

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

function openEditBookingModal(item) {
    selectedBookingForEdit.value = item;
    
    const isMulti = Boolean(item.is_multi_sesi && item.sesi_list && item.sesi_list.length > 1);
    
    editBookingForm.reset();
    editBookingForm.clearErrors();
    
    editBookingForm.nama_peminjam = item.peminjam || '';
    editBookingForm.kategori_peminjam = (item.kategori_peminjam || 'internal').toLowerCase();
    editBookingForm.identitas_peminjam = (item.identitas_peminjam && item.identitas_peminjam !== '-') ? item.identitas_peminjam : '';
    editBookingForm.instansi_nama = item.instansi || '';
    editBookingForm.instansi_penanggung_jawab = item.penanggung_jawab || '';
    editBookingForm.keperluan = item.keperluan || '';
    editBookingForm.is_multi_sesi = isMulti;
    editBookingForm.tanggal_pinjam = item.tanggal_pinjam_raw || '';
    editBookingForm.tanggal_kembali_rencana = item.tanggal_kembali_raw || item.tanggal_pinjam_raw || '';
    editBookingForm.jam_mulai = item.jam_mulai || '';
    editBookingForm.jam_selesai = item.jam_selesai || '';
    editBookingForm.dokumen_pendukung = null;
    
    if (isMulti) {
        editBookingForm.sesi_list = item.sesi_list.map((s, idx) => ({
            kode: s.kode,
            sesi: s.sesi || (idx + 1),
            label: s.label || `Sesi ${idx + 1}`,
            tanggal_pinjam: s.tanggal_raw || '',
            tanggal_kembali_rencana: s.tanggal_kembali_raw || s.tanggal_raw || '',
            jam_mulai: s.jam_mulai || '',
            jam_selesai: s.jam_selesai || ''
        }));
    } else {
        editBookingForm.sesi_list = [];
    }
    
    showEditBookingModal.value = true;
}

function closeEditBookingModal() {
    showEditBookingModal.value = false;
    selectedBookingForEdit.value = null;
    editBookingForm.reset();
    editBookingForm.clearErrors();
}

function submitEditBooking() {
    if (!selectedBookingForEdit.value) return;
    
    const isBooking = Boolean(selectedBookingForEdit.value.is_booking || selectedBookingForEdit.value.status_raw === 'booking');
    const successMsg = isBooking ? 'Jadwal booking berhasil diperbarui.' : 'Data peminjaman berhasil diperbarui.';

    editBookingForm.post(`/peminjaman/${selectedBookingForEdit.value.id}/update-booking`, {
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

function isKondisiRusak(kondisi) {
    if (!kondisi) return false;
    const k = kondisi.toLowerCase();
    return k === 'rusak' || k === 'rusak ringan' || k === 'rusak berat';
}

// Export PDF per Data Tabel dengan filter aktif
function handleExportPdf() {
    const params = new URLSearchParams();
    params.append('tipe', activeTab.value);
    if (search.value) params.append('search', search.value);
    if (filterState.value.status) params.append('status', filterState.value.status);
    if (filterState.value.kondisi) params.append('kondisi', filterState.value.kondisi);
    if (filterState.value.jenis) params.append('jenis', filterState.value.jenis.toLowerCase() === 'barang' ? 'aset' : 'ruangan');
    if (filterState.value.kategori_peminjam) params.append('kategori_peminjam', filterState.value.kategori_peminjam);
    if (filterTanggal.value) params.append('tanggal', filterTanggal.value);
    if (filterBulan.value) params.append('bulan', filterBulan.value);
    if (filterWaktu.value) params.append('waktu', filterWaktu.value);

    window.open(`/peminjaman/export-pdf?${params.toString()}`, '_blank');
}
</script>

<template>
    <Head title="Peminjaman Aset" />
    <AuthenticatedLayout page-title="Peminjaman">

        <!-- Header -->
        <div class="flex items-center justify-between mb-6 flex-wrap gap-3">
            <div>
                <h2 class="text-xl font-extrabold text-slate-900 dark:text-slate-100 mb-0.5">
                    Peminjaman Aset
                </h2>
                <p class="text-[13px] text-slate-500 dark:text-slate-400 m-0">
                    Kelola sirkulasi peminjaman, booking aset, dan histori peminjaman.
                </p>
            </div>

            <!-- Tombol Aksi Header (Bersih & Sesuai Desain Sistem) -->
            <div class="flex items-center gap-2">
                <Link href="/peminjaman/create?mode=booking" 
                    class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] hover:bg-slate-50 dark:hover:bg-[#1f293d] text-[13px] font-bold text-slate-700 dark:text-slate-200 no-underline shadow-2xs transition-colors">
                    <CalendarPlus class="w-4 h-4 text-[#499a13]" />
                    <span>Catat Booking</span>
                </Link>
                <Link href="/peminjaman/create?mode=pinjam" 
                    class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-[#499a13] hover:bg-[#3d8210] text-[13px] font-bold text-white no-underline shadow-md shadow-emerald-900/10 transition-colors">
                    <Plus class="w-4 h-4" stroke-width="2.5" />
                    <span>Tambah Peminjaman</span>
                </Link>
            </div>
        </div>

        <!-- Custom Tabs Navigasi (Gaya Asli SI MALEO) -->
        <div class="flex gap-8 border-b border-slate-200 dark:border-[#1f293d] mb-6">
            <button
                type="button"
                @click="activeTab = 'aktif'; search = '';"
                class="pb-3 text-sm font-bold no-underline transition-all border-b-2 cursor-pointer flex items-center gap-2"
                :class="activeTab === 'aktif' 
                    ? 'text-slate-900 dark:text-slate-100 border-[#499a13]' 
                    : 'text-slate-500 dark:text-slate-400 border-transparent hover:text-slate-700 dark:hover:text-slate-300'">
                <span>Peminjaman Aktif</span>
                <span class="text-xs px-2 py-0.5 rounded-full font-semibold"
                    :class="activeTab === 'aktif' 
                        ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-400' 
                        : 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-400'">
                    {{ peminjamanAktif.length }}
                </span>
            </button>

            <button
                type="button"
                @click="activeTab = 'booking'; search = '';"
                class="pb-3 text-sm font-bold no-underline transition-all border-b-2 cursor-pointer flex items-center gap-2"
                :class="activeTab === 'booking' 
                    ? 'text-slate-900 dark:text-slate-100 border-[#499a13]' 
                    : 'text-slate-500 dark:text-slate-400 border-transparent hover:text-slate-700 dark:hover:text-slate-300'">
                <span>Jadwal Booking</span>
                <span class="text-xs px-2 py-0.5 rounded-full font-semibold"
                    :class="activeTab === 'booking' 
                        ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-400' 
                        : 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-400'">
                    {{ bookingList.length }}
                </span>
            </button>

            <button
                type="button"
                @click="activeTab = 'pengembalian'; search = '';"
                class="pb-3 text-sm font-bold no-underline transition-all border-b-2 cursor-pointer flex items-center gap-2"
                :class="activeTab === 'pengembalian' 
                    ? 'text-slate-900 dark:text-slate-100 border-[#499a13]' 
                    : 'text-slate-500 dark:text-slate-400 border-transparent hover:text-slate-700 dark:hover:text-slate-300'">
                <span>Histori Peminjaman</span>
                <span class="text-xs px-2 py-0.5 rounded-full font-semibold"
                    :class="activeTab === 'pengembalian' 
                        ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-400' 
                        : 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-400'">
                    {{ pengembalianList.length }}
                </span>
            </button>
        </div>

        <!-- Metric Stat Cards (Berwarna Sesuai Standar Modul Lain) -->
        <div class="grid grid-cols-2 sm:grid-cols-2 md:grid-cols-4 gap-3 mb-6">
            <div v-for="stat in [
                { label: 'Peminjaman Aktif',   value: stats.total_aktif || 0,   sub: 'Total sedang dipinjam', color: '#2563eb', icon: ArrowLeftRight, iconColor: 'text-blue-500' },
                { label: 'Menunggu Validasi',  value: stats.menunggu || 0,      sub: 'Perlu persetujuan',     color: '#d97706', icon: Clock,          iconColor: 'text-amber-500' },
                { label: 'Jadwal Booking',     value: stats.total_booking || 0,  sub: 'Reservasi terdaftar',   color: '#499a13', icon: Calendar,       iconColor: 'text-emerald-500' },
                { label: 'Histori Peminjaman', value: stats.total_kembali || 0, sub: 'Total selesai dipinjam', color: '#16a34a', icon: RotateCcw,      iconColor: 'text-green-500' },
            ]" :key="stat.label"
                class="bg-white dark:bg-[#111827] rounded-xl p-3.5 sm:p-4 border border-slate-100 dark:border-[#1f293d] shadow-sm transition-colors">
                <div class="flex items-center justify-between mb-2">
                    <p class="text-[11px] text-slate-400 dark:text-slate-500 font-semibold uppercase tracking-wider m-0">{{ stat.label }}</p>
                    <component :is="stat.icon" class="w-4 h-4" :class="stat.iconColor" />
                </div>
                <p class="text-xl font-extrabold mb-0.5" :style="`color:${stat.color};`">{{ stat.value }}</p>
                <p class="text-[11px] text-slate-400 dark:text-slate-500 m-0">{{ stat.sub }}</p>
            </div>
        </div>

        <!-- Table Container Card -->
        <div class="bg-white dark:bg-[#111827] rounded-2xl border border-slate-200 dark:border-[#1f293d] shadow-sm relative transition-colors">
            
            <!-- Toolbar Pencarian & Filter & Export per Data Tabel -->
            <div class="p-4 sm:px-5 border-b border-slate-100 dark:border-[#1f293d] flex items-center justify-between gap-3 flex-wrap">
                <div class="flex items-center gap-2.5 flex-wrap flex-1">
                    <div class="flex-1 min-w-[180px] max-w-[280px] relative">
                        <Search class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" />
                        <input 
                            v-model="search" 
                            type="text" 
                            :placeholder="activeTab === 'booking' ? 'Cari pemesan, aset, ruang...' : 'Cari peminjam, kode, aset...'" 
                            class="w-full py-2 pl-9 pr-3 rounded-lg border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] text-[13px] text-slate-800 dark:text-slate-100 placeholder-slate-400 dark:placeholder-slate-500 outline-none focus:border-[#499a13] dark:focus:border-[#499a13] transition-colors"
                        />
                    </div>

                    <!-- Unified FilterDropdown (Kategori, Status, Jenis, dan Jadwal/Waktu) -->
                    <FilterDropdown 
                        v-model="filterState" 
                        :options="currentFilterOptions" 
                        :count="totalActiveFilterCount"
                        @reset="resetAllFilters"
                    >
                        <!-- Custom Slot untuk Kategori Jadwal & Waktu -->
                        <template #category-jadwal="{ goBack, close }">
                            <div class="p-4 space-y-3.5">
                                <!-- Mode Switcher: Per Tanggal vs Per Bulan -->
                                <div class="grid grid-cols-2 p-1 bg-slate-100 dark:bg-[#111827] rounded-xl text-xs font-semibold border border-slate-200/60 dark:border-[#1f293d]">
                                    <button 
                                        type="button"
                                        @click="setDateMode('tanggal')"
                                        class="py-1.5 rounded-lg transition-all text-center flex items-center justify-center cursor-pointer"
                                        :class="dateMode === 'tanggal' 
                                            ? 'bg-white dark:bg-[#1e293b] text-emerald-700 dark:text-emerald-400 font-bold shadow-xs' 
                                            : 'text-slate-500 dark:text-slate-400 hover:text-slate-700 dark:hover:text-slate-200'"
                                    >
                                        <span>Per Tanggal</span>
                                    </button>
                                    <button 
                                        type="button" 
                                        @click="setDateMode('bulan')"
                                        class="py-1.5 rounded-lg transition-all text-center flex items-center justify-center cursor-pointer"
                                        :class="dateMode === 'bulan' 
                                            ? 'bg-white dark:bg-[#1e293b] text-blue-700 dark:text-blue-400 font-bold shadow-xs' 
                                            : 'text-slate-500 dark:text-slate-400 hover:text-slate-700 dark:hover:text-slate-200'"
                                    >
                                        <span>Per Bulan</span>
                                    </button>
                                </div>

                                <!-- Input Section Tanggal / Bulan -->
                                <div class="space-y-2">
                                    <!-- Mode Per Tanggal -->
                                    <div v-if="dateMode === 'tanggal'" class="space-y-1.5">
                                        <div class="flex items-center justify-between">
                                            <label class="block text-[11px] font-bold text-slate-700 dark:text-slate-300">
                                                Pilih Tanggal:
                                            </label>
                                            <span v-if="filterTanggal" class="text-[10px] font-medium text-emerald-600 dark:text-emerald-400">
                                                {{ formatDisplayDate(filterTanggal) }}
                                            </span>
                                        </div>
                                        <div class="relative flex items-center">
                                            <Calendar class="w-4 h-4 text-slate-400 absolute left-3 pointer-events-none" />
                                            <input 
                                                v-model="filterTanggal"
                                                type="date"
                                                class="w-full py-2 pl-9 pr-8 rounded-xl border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#111827] text-xs font-semibold text-slate-800 dark:text-slate-100 outline-none focus:border-[#499a13] focus:ring-1 focus:ring-[#499a13] transition-colors"
                                            />
                                            <button v-if="filterTanggal" @click="filterTanggal = ''" type="button" title="Hapus Tanggal" class="absolute right-2.5 p-1 text-slate-400 hover:text-rose-500 cursor-pointer rounded">
                                                <X class="w-3.5 h-3.5" />
                                            </button>
                                        </div>
                                        <!-- Shortcut Hari Ini / Besok -->
                                        <div class="flex items-center gap-1.5 pt-0.5">
                                            <span class="text-[11px] text-slate-400 font-medium">Shortcut:</span>
                                            <button 
                                                type="button" 
                                                @click="setShortcut('today')"
                                                :class="filterTanggal === todayStr ? 'bg-emerald-50 dark:bg-emerald-950/50 text-emerald-700 dark:text-emerald-300 border-emerald-300 dark:border-emerald-700 font-bold shadow-xs' : 'bg-slate-100 hover:bg-slate-200 dark:bg-[#111827] text-slate-700 dark:text-slate-300 border-slate-200 dark:border-[#1f293d]'"
                                                class="px-2.5 py-1 rounded-lg text-[11px] font-semibold border transition-all cursor-pointer"
                                            >
                                                Hari Ini
                                            </button>
                                            <button 
                                                type="button" 
                                                @click="setShortcut('tomorrow')"
                                                :class="filterTanggal === tomorrowStr ? 'bg-emerald-50 dark:bg-emerald-950/50 text-emerald-700 dark:text-emerald-300 border-emerald-300 dark:border-emerald-700 font-bold shadow-xs' : 'bg-slate-100 hover:bg-slate-200 dark:bg-[#111827] text-slate-700 dark:text-slate-300 border-slate-200 dark:border-[#1f293d]'"
                                                class="px-2.5 py-1 rounded-lg text-[11px] font-semibold border transition-all cursor-pointer"
                                            >
                                                Besok
                                            </button>
                                        </div>
                                    </div>

                                    <!-- Mode Per Bulan -->
                                    <div v-else class="space-y-1.5">
                                        <div class="flex items-center justify-between">
                                            <label class="block text-[11px] font-bold text-slate-700 dark:text-slate-300">
                                                Pilih Bulan:
                                            </label>
                                            <span v-if="filterBulan" class="text-[10px] font-medium text-blue-600 dark:text-blue-400">
                                                {{ formatDisplayMonth(filterBulan) }}
                                            </span>
                                        </div>
                                        <div class="relative flex items-center">
                                            <CalendarDays class="w-4 h-4 text-slate-400 absolute left-3 pointer-events-none" />
                                            <input 
                                                v-model="filterBulan"
                                                type="month"
                                                class="w-full py-2 pl-9 pr-8 rounded-xl border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#111827] text-xs font-semibold text-slate-800 dark:text-slate-100 outline-none focus:border-[#499a13] focus:ring-1 focus:ring-[#499a13] transition-colors"
                                            />
                                            <button v-if="filterBulan" @click="filterBulan = ''" type="button" title="Hapus Bulan" class="absolute right-2.5 p-1 text-slate-400 hover:text-rose-500 cursor-pointer rounded">
                                                <X class="w-3.5 h-3.5" />
                                            </button>
                                        </div>
                                        <!-- Shortcut Bulan Ini -->
                                        <div class="flex items-center gap-1.5 pt-0.5">
                                            <span class="text-[11px] text-slate-400 font-medium">Shortcut:</span>
                                            <button 
                                                type="button" 
                                                @click="setShortcut('thisMonth')"
                                                :class="filterBulan === thisMonthStr ? 'bg-blue-50 dark:bg-blue-950/50 text-blue-700 dark:text-blue-300 border-blue-300 dark:border-blue-700 font-bold shadow-xs' : 'bg-slate-100 hover:bg-slate-200 dark:bg-[#111827] text-slate-700 dark:text-slate-300 border-slate-200 dark:border-[#1f293d]'"
                                                class="px-2.5 py-1 rounded-lg text-[11px] font-semibold border transition-all cursor-pointer"
                                            >
                                                Bulan Ini
                                            </button>
                                        </div>
                                    </div>
                                </div>

                                <div class="border-t border-slate-100 dark:border-[#1f293d]"></div>

                                <!-- Filter Jam / Waktu -->
                                <div class="space-y-1.5 pt-0.5">
                                    <div class="flex items-center justify-between">
                                        <label class="block text-[11px] font-bold text-slate-700 dark:text-slate-300">
                                            Jam Pemakaian:
                                        </label>
                                        <button 
                                            v-if="filterWaktu" 
                                            type="button" 
                                            @click="filterWaktu = ''"
                                            class="text-[10px] text-rose-500 hover:underline font-semibold cursor-pointer"
                                        >
                                            Hapus Jam
                                        </button>
                                    </div>
                                    <div class="relative flex items-center">
                                        <Clock class="w-4 h-4 text-slate-400 absolute left-3 pointer-events-none" />
                                        <input 
                                            v-model="filterWaktu"
                                            type="time"
                                            class="w-full py-2 pl-9 pr-8 rounded-xl border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#111827] text-xs font-semibold text-slate-800 dark:text-slate-100 outline-none focus:border-[#499a13] focus:ring-1 focus:ring-[#499a13] transition-colors"
                                        />
                                        <button v-if="filterWaktu" @click="filterWaktu = ''" type="button" title="Hapus Jam" class="absolute right-2.5 p-1 text-slate-400 hover:text-rose-500 cursor-pointer rounded">
                                            <X class="w-3.5 h-3.5" />
                                        </button>
                                    </div>
                                    <!-- Preset Jam Cepat -->
                                    <div class="flex items-center gap-1.5 pt-0.5 flex-wrap">
                                        <span class="text-[11px] text-slate-400 font-medium">Jam:</span>
                                        <button 
                                            v-for="t in ['08:00', '10:00', '13:00', '15:00']" 
                                            :key="t"
                                            type="button"
                                            @click="setQuickTime(t)"
                                            :class="filterWaktu === t ? 'bg-purple-50 dark:bg-purple-950/50 text-purple-700 dark:text-purple-300 border-purple-300 dark:border-purple-700 font-bold shadow-xs' : 'bg-slate-100 hover:bg-slate-200 dark:bg-[#111827] text-slate-700 dark:text-slate-300 border-slate-200 dark:border-[#1f293d]'"
                                            class="px-2 py-0.5 rounded-lg text-[10px] font-semibold border transition-all cursor-pointer font-mono"
                                        >
                                            {{ t }}
                                        </button>
                                    </div>
                                    <p class="text-[10px] text-slate-400 dark:text-slate-500 mt-1 mb-0 leading-tight">
                                        Menampilkan jadwal yang sedang berlangsung pada jam ini.
                                    </p>
                                </div>

                                <!-- Popover Footer Action -->
                                <div class="pt-3 border-t border-slate-100 dark:border-[#1f293d] flex items-center justify-between gap-2">
                                    <button 
                                        type="button"
                                        @click="resetDateTimeFilter"
                                        class="text-xs text-rose-600 dark:text-rose-400 hover:underline font-semibold cursor-pointer"
                                        :class="{'opacity-40 pointer-events-none': !hasActiveDateTimeFilter}"
                                    >
                                        Reset Jadwal
                                    </button>
                                    <div class="flex items-center gap-2">
                                        <button 
                                            type="button"
                                            @click="goBack"
                                            class="px-3 py-1.5 rounded-xl border border-slate-200 dark:border-[#1f293d] hover:bg-slate-100 dark:hover:bg-[#1e293b] text-slate-700 dark:text-slate-300 text-xs font-semibold cursor-pointer transition-colors"
                                        >
                                            Kembali
                                        </button>
                                        <button 
                                            type="button"
                                            @click="close"
                                            class="px-4 py-1.5 rounded-xl bg-[#499a13] hover:bg-[#3d8310] text-white text-xs font-bold shadow-xs transition-colors cursor-pointer"
                                        >
                                            Terapkan
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </template>
                    </FilterDropdown>

                    <span class="text-xs text-slate-400 dark:text-slate-500 whitespace-nowrap pl-1">
                        {{ filteredList.length }} data
                    </span>
                </div>

                <!-- Sisi Kanan: Tombol Export PDF untuk data tabel aktif -->
                <div class="flex items-center gap-2">
                    <button @click="handleExportPdf"
                        type="button"
                        class="flex items-center gap-2 px-3 py-2 rounded-lg border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] hover:bg-slate-50 dark:hover:bg-[#1e293b] text-slate-700 dark:text-slate-200 font-semibold text-[13px] transition-colors cursor-pointer shadow-2xs">
                        <FileText class="w-4 h-4 text-rose-500" />
                        <span>Export PDF</span>
                    </button>
                </div>
            </div>

            <!-- Active Filters Bar (Pills & Indicator) -->
            <div v-if="hasActiveDateTimeFilter || hasActiveCategoryFilter || search" 
                class="px-4 sm:px-5 py-2.5 bg-slate-50/80 dark:bg-[#162032]/60 border-b border-slate-100 dark:border-[#1f293d] flex items-center justify-between gap-3 flex-wrap transition-colors">
                <div class="flex items-center gap-2 flex-wrap">
                    <span class="text-xs text-slate-400 dark:text-slate-500 font-medium">Filter aktif:</span>

                    <!-- Tanggal -->
                    <span v-if="filterTanggal" 
                        class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-emerald-50 dark:bg-emerald-950/50 border border-emerald-200 dark:border-emerald-800 text-emerald-700 dark:text-emerald-300 font-semibold text-[11px]">
                        <Calendar class="w-3 h-3" />
                        <span>Tanggal: {{ formatDisplayDate(filterTanggal) }}</span>
                        <button @click="filterTanggal = ''" type="button" class="hover:text-rose-500 ml-0.5 cursor-pointer">✕</button>
                    </span>

                    <!-- Bulan -->
                    <span v-if="filterBulan" 
                        class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-blue-50 dark:bg-blue-950/50 border border-blue-200 dark:border-blue-800 text-blue-700 dark:text-blue-300 font-semibold text-[11px]">
                        <CalendarDays class="w-3 h-3" />
                        <span>Bulan: {{ formatDisplayMonth(filterBulan) }}</span>
                        <button @click="filterBulan = ''" type="button" class="hover:text-rose-500 ml-0.5 cursor-pointer">✕</button>
                    </span>

                    <!-- Jam / Waktu -->
                    <span v-if="filterWaktu" 
                        class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-purple-50 dark:bg-purple-950/50 border border-purple-200 dark:border-purple-800 text-purple-700 dark:text-purple-300 font-semibold text-[11px]">
                        <Clock class="w-3 h-3" />
                        <span>Jam: {{ filterWaktu }} WITA</span>
                        <button @click="filterWaktu = ''" type="button" class="hover:text-rose-500 ml-0.5 cursor-pointer">✕</button>
                    </span>

                    <!-- Status -->
                    <span v-if="filterState.status" 
                        class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 font-semibold text-[11px]">
                        <span>Status: {{ filterState.status }}</span>
                        <button @click="filterState.status = ''" type="button" class="hover:text-rose-500 ml-0.5 cursor-pointer">✕</button>
                    </span>

                    <!-- Jenis -->
                    <span v-if="filterState.jenis" 
                        class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 font-semibold text-[11px]">
                        <span>Jenis: {{ filterState.jenis }}</span>
                        <button @click="filterState.jenis = ''" type="button" class="hover:text-rose-500 ml-0.5 cursor-pointer">✕</button>
                    </span>

                    <!-- Kategori Peminjam -->
                    <span v-if="filterState.kategori_peminjam" 
                        class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 font-semibold text-[11px]">
                        <span>Kategori: {{ filterState.kategori_peminjam }}</span>
                        <button @click="filterState.kategori_peminjam = ''" type="button" class="hover:text-rose-500 ml-0.5 cursor-pointer">✕</button>
                    </span>

                    <!-- Kondisi -->
                    <span v-if="filterState.kondisi" 
                        class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 font-semibold text-[11px]">
                        <span>Kondisi: {{ filterState.kondisi }}</span>
                        <button @click="filterState.kondisi = ''" type="button" class="hover:text-rose-500 ml-0.5 cursor-pointer">✕</button>
                    </span>
                </div>

                <button @click="resetAllFilters" type="button" class="text-rose-600 dark:text-rose-400 hover:text-rose-700 font-bold text-xs hover:underline cursor-pointer whitespace-nowrap">
                    Hapus Semua Filter
                </button>
            </div>

            <!-- ========================================== -->
            <!-- TABEL 1: PEMINJAMAN AKTIF                  -->
            <!-- ========================================== -->
            <div v-if="activeTab === 'aktif'" class="overflow-x-auto rounded-b-2xl">
                <table class="w-full border-collapse text-[13px]">
                    <thead>
                        <tr class="bg-slate-50 dark:bg-[#162032] border-b border-slate-200 dark:border-[#1f293d] text-slate-500 dark:text-slate-400">
                            <th class="p-3 px-4 text-left text-[11px] font-bold tracking-wider">KODE</th>
                            <th class="p-3 px-4 text-left text-[11px] font-bold tracking-wider">PEMINJAM</th>
                            <th class="p-3 px-4 text-left text-[11px] font-bold tracking-wider">JADWAL PEMAKAIAN</th>
                            <th class="p-3 px-4 text-left text-[11px] font-bold tracking-wider">ASET RUANGAN</th>
                            <th class="p-3 px-4 text-left text-[11px] font-bold tracking-wider">KEPERLUAN</th>
                            <th class="p-3 px-4 text-left text-[11px] font-bold tracking-wider">STATUS</th>
                            <th class="p-3 px-4 text-center text-[11px] font-bold tracking-wider">AKSI</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="item in filteredList" :key="item.id"
                            class="border-b border-slate-100 dark:border-[#1f293d] hover:bg-slate-50 dark:hover:bg-[#162032]/70 transition-colors">
                            <td class="p-3 px-4 align-top">
                                <span class="font-mono text-xs font-bold text-blue-600 dark:text-blue-400 bg-blue-50 dark:bg-blue-950/40 border border-blue-200 dark:border-blue-800/50 px-2 py-0.5 rounded-md inline-block">
                                    {{ item.kode }}
                                </span>
                            </td>

                            <td class="p-3 px-4 align-top">
                                <p class="font-bold text-slate-900 dark:text-slate-100 m-0 mb-0.5">{{ item.peminjam }}</p>
                                <p class="text-[11px] text-slate-400 m-0 capitalize">{{ item.instansi || item.kategori_peminjam }}</p>
                            </td>

                            <td class="p-3 px-4 align-top">
                                <template v-if="item.sesi_list && item.sesi_list.length > 1">
                                    <div class="space-y-1.5">
                                        <div class="flex items-center gap-1.5 flex-wrap">
                                            <span class="font-bold text-slate-900 dark:text-slate-100 text-xs">{{ item.jadwal_pemakaian }}</span>
                                        </div>
                                        <div class="space-y-1 mt-1 pl-0.5">
                                            <div v-for="(sesi, sIdx) in item.sesi_list" :key="sIdx" class="flex items-center gap-1.5 text-[11px] text-slate-600 dark:text-slate-300 leading-tight">
                                                <span class="w-1.5 h-1.5 rounded-full bg-slate-400 shrink-0"></span>
                                                <span class="font-medium">{{ sesi.tanggal }}</span>
                                                <span v-if="sesi.jam" class="text-emerald-600 dark:text-emerald-400 text-[10px] font-semibold shrink-0">({{ sesi.jam }})</span>
                                            </div>
                                        </div>
                                    </div>
                                </template>
                                <template v-else>
                                    <div class="flex items-center gap-1.5 flex-wrap">
                                        <span class="font-medium text-slate-800 dark:text-slate-200 text-xs">{{ item.jadwal_pemakaian || (item.tanggal_pinjam === item.tanggal_kembali ? item.tanggal_pinjam : (item.tanggal_pinjam + ' s/d ' + item.tanggal_kembali)) }}</span>
                                    </div>
                                    <div v-if="item.waktu_rentang" class="flex items-center gap-1 mt-1 text-emerald-600 dark:text-emerald-400 font-semibold text-[11px]">
                                        <Clock class="w-3.5 h-3.5" />
                                        <span>{{ item.waktu_rentang }}</span>
                                    </div>
                                </template>
                            </td>

                            <td class="p-3 px-4 align-top">
                                <div v-if="item.items_list && item.items_list.length > 1">
                                    <ol class="list-decimal pl-4 space-y-1 my-0 text-slate-800 dark:text-slate-200 font-medium">
                                        <li v-for="(sub, sIdx) in item.items_list" :key="sIdx" class="leading-snug">
                                            <span class="font-semibold">{{ sub.nama }}</span>
                                            <span class="text-[11px] font-mono text-slate-400 block">{{ sub.kode }}</span>
                                        </li>
                                    </ol>
                                </div>
                                <div v-else>
                                    <p class="font-semibold text-slate-800 dark:text-slate-200 m-0 mb-0.5">{{ item.item }}</p>
                                    <p class="text-[11px] font-mono text-slate-400 m-0">{{ item.item_kode }}</p>
                                </div>
                            </td>

                            <td class="p-3 px-4 text-slate-600 dark:text-slate-300 max-w-[240px] align-top">
                                {{ item.keperluan }}
                            </td>

                            <td class="p-3 px-4 align-top">
                                <span class="text-xs font-semibold whitespace-nowrap"
                                    :class="{
                                        'text-blue-600 dark:text-blue-400': item.status_raw === 'dipinjam',
                                        'text-amber-600 dark:text-amber-400': item.status_raw === 'menunggu',
                                        'text-rose-600 dark:text-rose-400': item.status_raw === 'terlambat',
                                        'text-emerald-600 dark:text-emerald-400': item.status_raw === 'disetujui'
                                    }">
                                    {{ item.status }}
                                </span>
                            </td>

                            <td class="p-3 px-4 align-top text-center">
                                <div class="inline-flex items-center gap-1.5 justify-center">
                                    <!-- Validasi Manual HANYA untuk Peminjaman Aset Barang -->
                                    <button 
                                        v-if="item.tipe === 'aset' || item.jenis === 'Barang'"
                                        type="button"
                                        @click="openReturnModal(item)"
                                        title="Proses Pengembalian Fisik Barang"
                                        class="w-8 h-8 rounded-lg bg-emerald-50 dark:bg-emerald-950/40 hover:bg-emerald-100 dark:hover:bg-emerald-900/60 text-emerald-600 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-800/60 inline-flex items-center justify-center transition-colors cursor-pointer"
                                    >
                                        <RotateCcw class="w-4 h-4" />
                                    </button>

                                    <!-- Tombol Edit Peminjaman -->
                                    <button 
                                        type="button" 
                                        @click="openEditBookingModal(item)" 
                                        title="Edit Peminjaman"
                                        class="w-8 h-8 rounded-lg bg-amber-50 dark:bg-amber-950/40 hover:bg-amber-100 dark:hover:bg-amber-900/60 text-amber-600 dark:text-amber-400 border border-amber-200 dark:border-amber-900/50 inline-flex items-center justify-center transition-colors cursor-pointer"
                                    >
                                        <Pencil class="w-4 h-4" />
                                    </button>

                                    <Link :href="`/peminjaman/${item.id}`" title="Lihat Detail"
                                        class="w-8 h-8 rounded-lg bg-slate-100 dark:bg-[#162032] hover:bg-slate-200 text-slate-600 dark:text-slate-300 border border-slate-200 dark:border-[#1f293d] inline-flex items-center justify-center transition-colors">
                                        <Eye class="w-4 h-4" />
                                    </Link>
                                </div>
                            </td>
                        </tr>

                        <tr v-if="filteredList.length === 0">
                            <td colspan="7" class="p-12 text-center text-slate-400 dark:text-slate-500">
                                <div v-if="hasActiveDateTimeFilter" class="max-w-md mx-auto">
                                    <div class="w-12 h-12 rounded-full bg-emerald-50 dark:bg-emerald-950/50 border border-emerald-200 dark:border-emerald-800/60 flex items-center justify-center mx-auto mb-3 text-emerald-600 dark:text-emerald-400">
                                        <CheckCircle2 class="w-6 h-6" />
                                    </div>
                                    <p class="font-bold text-slate-800 dark:text-slate-100 text-sm mb-1">
                                        Tidak Ada Peminjaman Pada Waktu Tersebut
                                    </p>
                                    <p class="text-xs text-slate-500 dark:text-slate-400 m-0 leading-relaxed">
                                        Aset dan ruangan tersedia / kosong
                                        <span v-if="filterTanggal"> pada tanggal <strong class="text-slate-700 dark:text-slate-200">{{ formatDisplayDate(filterTanggal) }}</strong></span>
                                        <span v-if="filterBulan"> pada bulan <strong class="text-slate-700 dark:text-slate-200">{{ formatDisplayMonth(filterBulan) }}</strong></span>
                                        <span v-if="filterWaktu"> sekitar pukul <strong class="text-slate-700 dark:text-slate-200">{{ filterWaktu }} WITA</strong></span>.
                                    </p>
                                    <button @click="resetDateTimeFilter" type="button" class="mt-3.5 px-3.5 py-1.5 rounded-lg border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] text-xs font-semibold text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-[#1e293b] transition-colors cursor-pointer shadow-2xs">
                                        Tampilkan Semua Peminjaman
                                    </button>
                                </div>
                                <div v-else>
                                    <Box class="w-10 h-10 text-slate-300 dark:text-slate-600 mx-auto mb-3" />
                                    <p class="font-semibold text-sm text-slate-600 dark:text-slate-300 mb-0">Tidak ada peminjaman aktif saat ini</p>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- ========================================== -->
            <!-- TABEL 2: JADWAL BOOKING / RESERVASI        -->
            <!-- ========================================== -->
            <div v-else-if="activeTab === 'booking'" class="overflow-x-auto rounded-b-2xl">
                <table class="w-full border-collapse text-[13px]">
                    <thead>
                        <tr class="bg-slate-50 dark:bg-[#162032] border-b border-slate-200 dark:border-[#1f293d] text-slate-500 dark:text-slate-400">
                            <th class="p-3 px-4 text-left text-[11px] font-bold tracking-wider">KODE</th>
                            <th class="p-3 px-4 text-left text-[11px] font-bold tracking-wider">PEMINJAM</th>
                            <th class="p-3 px-4 text-left text-[11px] font-bold tracking-wider">JADWAL PEMAKAIAN</th>
                            <th class="p-3 px-4 text-left text-[11px] font-bold tracking-wider">ASET RUANGAN</th>
                            <th class="p-3 px-4 text-left text-[11px] font-bold tracking-wider">KEPERLUAN</th>
                            <th class="p-3 px-4 text-center text-[11px] font-bold tracking-wider">AKSI</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="item in filteredList" :key="item.id"
                            class="border-b border-slate-100 dark:border-[#1f293d] hover:bg-slate-50 dark:hover:bg-[#162032]/70 transition-colors">
                            <td class="p-3 px-4 align-top">
                                <span class="font-mono text-xs font-bold text-purple-600 dark:text-purple-400 bg-purple-50 dark:bg-purple-950/40 border border-purple-200 dark:border-purple-800/50 px-2 py-0.5 rounded-md inline-block">
                                    {{ item.kode }}
                                </span>
                            </td>

                            <td class="p-3 px-4 align-top">
                                <p class="font-bold text-slate-900 dark:text-slate-100 m-0 mb-0.5">{{ item.peminjam }}</p>
                                <p class="text-[11px] text-slate-400 m-0 capitalize">{{ item.instansi || item.kategori_peminjam }}</p>
                            </td>

                            <td class="p-3 px-4 text-slate-700 dark:text-slate-300 font-medium align-top">
                                <template v-if="item.sesi_list && item.sesi_list.length > 1">
                                    <div class="space-y-1.5">
                                        <div class="flex items-center gap-1.5 flex-wrap">
                                            <span class="font-bold text-slate-900 dark:text-slate-100 text-xs">{{ item.jadwal_pemakaian }}</span>
                                        </div>
                                        <div class="space-y-1 mt-1 pl-0.5">
                                            <div v-for="(sesi, sIdx) in item.sesi_list" :key="sIdx" class="flex items-center gap-1.5 text-[11px] text-slate-600 dark:text-slate-300 leading-tight">
                                                <span class="w-1.5 h-1.5 rounded-full bg-purple-400 shrink-0"></span>
                                                <span class="font-medium">{{ sesi.tanggal }}</span>
                                                <span v-if="sesi.jam" class="text-emerald-600 dark:text-emerald-400 text-[10px] font-semibold shrink-0">({{ sesi.jam }})</span>
                                            </div>
                                        </div>
                                    </div>
                                </template>
                                <template v-else>
                                    <div class="flex items-center gap-1.5 flex-wrap">
                                        <span>{{ item.jadwal_pemakaian || (item.tanggal_pinjam === item.tanggal_kembali ? item.tanggal_pinjam : (item.tanggal_pinjam + ' s/d ' + item.tanggal_kembali)) }}</span>
                                    </div>
                                    <div v-if="item.waktu_rentang" class="flex items-center gap-1 mt-0.5 text-emerald-600 dark:text-emerald-400 font-semibold text-[10px]">
                                        <Clock class="w-3 h-3" />
                                        <span>{{ item.waktu_rentang }}</span>
                                    </div>
                                </template>
                            </td>

                            <td class="p-3 px-4 align-top">
                                <template v-if="item.items_list && item.items_list.length > 1">
                                    <ol class="m-0 pl-4 space-y-0.5 text-xs list-decimal text-slate-800 dark:text-slate-200 font-medium">
                                        <li v-for="(it, idx) in item.items_list" :key="idx">
                                            <span>{{ it.nama }}</span>
                                            <span v-if="it.kode && it.kode !== '-'" class="text-[10px] text-slate-400 font-mono ml-1">({{ it.kode }})</span>
                                        </li>
                                    </ol>
                                </template>
                                <template v-else>
                                    <p class="font-semibold text-slate-800 dark:text-slate-200 m-0 mb-0.5">{{ item.item }}</p>
                                    <p class="text-[11px] font-mono text-slate-400 m-0">{{ item.item_kode }}</p>
                                </template>
                            </td>

                            <td class="p-3 px-4 text-slate-600 dark:text-slate-300 max-w-[240px] align-top">
                                {{ item.keperluan }}
                            </td>

                            <td class="p-3 px-4 text-center align-top">
                                <div class="inline-flex items-center gap-1.5 justify-center">
                                    <button 
                                        type="button" 
                                        @click="openEditBookingModal(item)" 
                                        title="Edit Jadwal Booking"
                                        class="w-8 h-8 rounded-lg bg-amber-50 dark:bg-amber-950/40 hover:bg-amber-100 dark:hover:bg-amber-900/60 text-amber-600 dark:text-amber-400 border border-amber-200 dark:border-amber-900/50 inline-flex items-center justify-center transition-colors cursor-pointer"
                                    >
                                        <Pencil class="w-4 h-4" />
                                    </button>

                                    <button 
                                        type="button" 
                                        @click="batalkanBooking(item.id)" 
                                        title="Batalkan Booking"
                                        class="w-8 h-8 rounded-lg bg-rose-50 dark:bg-rose-950/40 hover:bg-rose-100 dark:hover:bg-rose-900/60 text-rose-500 dark:text-rose-400 border border-rose-200 dark:border-rose-900/50 inline-flex items-center justify-center transition-colors cursor-pointer"
                                    >
                                        <X class="w-4 h-4" />
                                    </button>

                                    <Link :href="`/peminjaman/${item.id}`" title="Lihat Detail"
                                        class="w-8 h-8 rounded-lg bg-slate-100 dark:bg-[#162032] hover:bg-slate-200 text-slate-600 dark:text-slate-300 border border-slate-200 dark:border-[#1f293d] inline-flex items-center justify-center transition-colors">
                                        <Eye class="w-4 h-4" />
                                    </Link>
                                </div>
                            </td>
                        </tr>

                        <tr v-if="filteredList.length === 0">
                            <td colspan="6" class="p-12 text-center text-slate-400 dark:text-slate-500">
                                <div v-if="hasActiveDateTimeFilter" class="max-w-md mx-auto">
                                    <div class="w-12 h-12 rounded-full bg-emerald-50 dark:bg-emerald-950/50 border border-emerald-200 dark:border-emerald-800/60 flex items-center justify-center mx-auto mb-3 text-emerald-600 dark:text-emerald-400">
                                        <CheckCircle2 class="w-6 h-6" />
                                    </div>
                                    <p class="font-bold text-slate-800 dark:text-slate-100 text-sm mb-1">
                                        Tidak Ada Jadwal Booking Pada Waktu Tersebut
                                    </p>
                                    <p class="text-xs text-slate-500 dark:text-slate-400 m-0 leading-relaxed">
                                        Aset dan ruangan tersedia / belum ada reservasi
                                        <span v-if="filterTanggal"> pada tanggal <strong class="text-slate-700 dark:text-slate-200">{{ formatDisplayDate(filterTanggal) }}</strong></span>
                                        <span v-if="filterBulan"> pada bulan <strong class="text-slate-700 dark:text-slate-200">{{ formatDisplayMonth(filterBulan) }}</strong></span>
                                        <span v-if="filterWaktu"> sekitar pukul <strong class="text-slate-700 dark:text-slate-200">{{ filterWaktu }} WITA</strong></span>.
                                    </p>
                                    <button @click="resetDateTimeFilter" type="button" class="mt-3.5 px-3.5 py-1.5 rounded-lg border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] text-xs font-semibold text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-[#1e293b] transition-colors cursor-pointer shadow-2xs">
                                        Tampilkan Semua Booking
                                    </button>
                                </div>
                                <div v-else>
                                    <Box class="w-10 h-10 text-slate-300 dark:text-slate-600 mx-auto mb-3" />
                                    <p class="font-semibold text-sm text-slate-600 dark:text-slate-300 mb-0">Tidak ada jadwal booking terdaftar</p>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- ========================================== -->
            <!-- TABEL 3: HISTORI PEMINJAMAN ASET           -->
            <!-- ========================================== -->
            <div v-else-if="activeTab === 'pengembalian'" class="overflow-x-auto rounded-b-2xl">
                <table class="w-full border-collapse text-[13px]">
                    <thead>
                        <tr class="bg-slate-50 dark:bg-[#162032] border-b border-slate-200 dark:border-[#1f293d] text-slate-500 dark:text-slate-400">
                            <th class="p-3 px-4 text-left text-[11px] font-bold tracking-wider">KODE</th>
                            <th class="p-3 px-4 text-left text-[11px] font-bold tracking-wider">PEMINJAM</th>
                            <th class="p-3 px-4 text-left text-[11px] font-bold tracking-wider">JADWAL PEMAKAIAN</th>
                            <th class="p-3 px-4 text-left text-[11px] font-bold tracking-wider">ASET RUANGAN</th>
                            <th class="p-3 px-4 text-left text-[11px] font-bold tracking-wider">KEPERLUAN</th>
                            <th class="p-3 px-4 text-left text-[11px] font-bold tracking-wider">KONDISI FISIK</th>
                            <th class="p-3 px-4 text-left text-[11px] font-bold tracking-wider">PENERIMA</th>
                            <th class="p-3 px-4 text-center text-[11px] font-bold tracking-wider">AKSI</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="item in filteredList" :key="item.id"
                            class="border-b border-slate-100 dark:border-[#1f293d] hover:bg-slate-50 dark:hover:bg-[#162032]/70 transition-colors">
                            <td class="p-3 px-4 align-top">
                                <span class="font-mono text-xs font-bold text-slate-700 dark:text-slate-300 bg-slate-100 dark:bg-[#162032] border border-slate-200 dark:border-[#1f293d] px-2 py-0.5 rounded-md inline-block">
                                    {{ item.kode }}
                                </span>
                            </td>

                            <td class="p-3 px-4 align-top">
                                <p class="font-bold text-slate-900 dark:text-slate-100 m-0 mb-0.5">{{ item.peminjam }}</p>
                                <p class="text-[11px] text-slate-400 m-0 capitalize">{{ item.instansi || item.kategori_peminjam }}</p>
                            </td>

                            <td class="p-3 px-4 align-top">
                                <template v-if="item.sesi_list && item.sesi_list.length > 1">
                                    <div class="space-y-1.5">
                                        <div class="flex items-center gap-1.5 flex-wrap">
                                            <span class="font-bold text-slate-900 dark:text-slate-100 text-xs">{{ item.jadwal_pemakaian }}</span>
                                        </div>
                                        <div class="space-y-1 mt-1 pl-0.5">
                                            <div v-for="(sesi, sIdx) in item.sesi_list" :key="sIdx" class="flex items-center gap-1.5 text-[11px] text-slate-600 dark:text-slate-300 leading-tight">
                                                <span class="w-1.5 h-1.5 rounded-full bg-slate-400 shrink-0"></span>
                                                <span class="font-medium">{{ sesi.tanggal }}</span>
                                                <span v-if="sesi.jam" class="text-emerald-600 dark:text-emerald-400 text-[10px] font-semibold shrink-0">({{ sesi.jam }})</span>
                                            </div>
                                        </div>
                                    </div>
                                </template>
                                <template v-else>
                                    <div class="flex items-center gap-1.5 flex-wrap">
                                        <span class="font-medium text-slate-800 dark:text-slate-200 text-xs">{{ item.jadwal_pemakaian || (item.tanggal_pinjam === item.tanggal_kembali ? item.tanggal_pinjam : (item.tanggal_pinjam + ' s/d ' + item.tanggal_kembali)) }}</span>
                                    </div>
                                    <div v-if="item.waktu_rentang" class="flex items-center gap-1 mt-1 text-emerald-600 dark:text-emerald-400 font-semibold text-[11px]">
                                        <Clock class="w-3.5 h-3.5" />
                                        <span>{{ item.waktu_rentang }}</span>
                                    </div>
                                </template>
                                <div v-if="item.tanggal_kembali_aktual" class="text-[11px] text-slate-400 mt-1">
                                    Kembali: <span class="font-medium text-slate-600 dark:text-slate-300">{{ item.tanggal_kembali_aktual }}</span>
                                </div>
                            </td>

                            <td class="p-3 px-4 align-top">
                                <div v-if="item.items_list && item.items_list.length > 1">
                                    <ol class="list-decimal pl-4 space-y-1 my-0 text-slate-800 dark:text-slate-200 font-medium">
                                        <li v-for="(sub, sIdx) in item.items_list" :key="sIdx" class="leading-snug">
                                            <span class="font-semibold">{{ sub.nama }}</span>
                                            <span class="text-[11px] font-mono text-slate-400 block">{{ sub.kode }}</span>
                                        </li>
                                    </ol>
                                </div>
                                <div v-else>
                                    <p class="font-semibold text-slate-800 dark:text-slate-200 m-0 mb-0.5">{{ item.item }}</p>
                                    <p class="text-[11px] font-mono text-slate-400 m-0">{{ item.item_kode }}</p>
                                </div>
                            </td>

                            <td class="p-3 px-4 text-slate-600 dark:text-slate-300 max-w-[220px] align-top">
                                {{ item.keperluan || '-' }}
                            </td>

                            <td class="p-3 px-4 align-top">
                                <span class="text-xs font-semibold whitespace-nowrap"
                                    :class="{
                                        'text-emerald-600 dark:text-emerald-400': item.kondisi_kembali === 'Baik',
                                        'text-amber-600 dark:text-amber-400': item.kondisi_kembali === 'Rusak Ringan',
                                        'text-rose-600 dark:text-rose-400': item.kondisi_kembali === 'Rusak Berat' || item.kondisi_kembali === 'Rusak'
                                    }">
                                    {{ item.kondisi_kembali || 'Baik' }}
                                </span>
                                <p v-if="item.catatan_pengembalian" class="text-[11px] text-slate-400 m-0 mt-0.5 max-w-[180px] line-clamp-2" :title="item.catatan_pengembalian">
                                    Catatan: {{ item.catatan_pengembalian }}
                                </p>
                            </td>

                            <td class="p-3 px-4 align-top text-slate-700 dark:text-slate-300 font-medium">
                                <template v-if="item.tipe === 'ruangan' || !item.diterima_oleh || item.diterima_oleh === '-'">
                                    <span class="text-slate-400 font-semibold">-</span>
                                </template>
                                <template v-else>
                                    <p class="m-0 text-xs font-semibold text-slate-800 dark:text-slate-200">{{ item.diterima_oleh }}</p>
                                    <p class="m-0 text-[11px] text-slate-400">Petugas</p>
                                </template>
                            </td>

                            <td class="p-3 px-4 align-top text-center">
                                <div class="inline-flex items-center gap-1.5 justify-center">
                                    <!-- Aksi Teruskan ke Laporan Masuk Kerusakan -->
                                    <button 
                                        v-if="isKondisiRusak(item.kondisi_kembali) && !item.sudah_diteruskan"
                                        type="button"
                                        @click="teruskanKeLaporan(item)"
                                        title="Teruskan ke Data Laporan Masuk Kerusakan"
                                        class="w-8 h-8 rounded-lg bg-amber-50 dark:bg-amber-950/40 hover:bg-amber-100 dark:hover:bg-amber-900/60 text-amber-600 dark:text-amber-400 border border-amber-200 dark:border-amber-800/60 inline-flex items-center justify-center transition-colors cursor-pointer">
                                        <AlertTriangle class="w-4 h-4" />
                                    </button>

                                    <Link 
                                        v-else-if="item.sudah_diteruskan"
                                        :href="'/pemeliharaan?tab=laporan&search=' + (item.kode_laporan_kerusakan || '')"
                                        :title="'Sudah Diteruskan ke Laporan Masuk (' + (item.kode_laporan_kerusakan || '') + ')'"
                                        class="w-8 h-8 rounded-lg bg-emerald-50 dark:bg-emerald-950/40 hover:bg-emerald-100 dark:hover:bg-emerald-900/60 text-emerald-600 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-800/60 inline-flex items-center justify-center transition-colors">
                                        <CheckCircle2 class="w-4 h-4" />
                                    </Link>

                                    <Link :href="`/peminjaman/${item.id}`" title="Lihat Detail"
                                        class="w-8 h-8 rounded-lg bg-slate-100 dark:bg-[#162032] hover:bg-slate-200 text-slate-600 dark:text-slate-300 border border-slate-200 dark:border-[#1f293d] inline-flex items-center justify-center transition-colors">
                                        <Eye class="w-4 h-4" />
                                    </Link>
                                </div>
                            </td>
                        </tr>

                        <tr v-if="filteredList.length === 0">
                            <td colspan="8" class="p-12 text-center text-slate-400 dark:text-slate-500">
                                <div v-if="hasActiveDateTimeFilter" class="max-w-md mx-auto">
                                    <div class="w-12 h-12 rounded-full bg-slate-100 dark:bg-slate-800 border border-slate-200 dark:border-[#1f293d] flex items-center justify-center mx-auto mb-3 text-slate-500 dark:text-slate-400">
                                        <Calendar class="w-6 h-6" />
                                    </div>
                                    <p class="font-bold text-slate-800 dark:text-slate-100 text-sm mb-1">
                                        Tidak Ada Histori Peminjaman Pada Waktu Tersebut
                                    </p>
                                    <p class="text-xs text-slate-500 dark:text-slate-400 m-0 leading-relaxed">
                                        Tidak ditemukan catatan pengembalian
                                        <span v-if="filterTanggal"> pada tanggal <strong class="text-slate-700 dark:text-slate-200">{{ formatDisplayDate(filterTanggal) }}</strong></span>
                                        <span v-if="filterBulan"> pada bulan <strong class="text-slate-700 dark:text-slate-200">{{ formatDisplayMonth(filterBulan) }}</strong></span>
                                        <span v-if="filterWaktu"> sekitar pukul <strong class="text-slate-700 dark:text-slate-200">{{ filterWaktu }} WITA</strong></span>.
                                    </p>
                                    <button @click="resetDateTimeFilter" type="button" class="mt-3.5 px-3.5 py-1.5 rounded-lg border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] text-xs font-semibold text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-[#1e293b] transition-colors cursor-pointer shadow-2xs">
                                        Tampilkan Semua Histori
                                    </button>
                                </div>
                                <div v-else>
                                    <Box class="w-10 h-10 text-slate-300 dark:text-slate-600 mx-auto mb-3" />
                                    <p class="font-semibold text-sm text-slate-600 dark:text-slate-300 mb-0">Tidak ada histori peminjaman</p>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

        </div>

        <!-- ======================================================== -->
        <!-- MODAL PROSES PENGEMBALIAN ASET                           -->
        <!-- ======================================================== -->
        <div v-if="showReturnModal && selectedPeminjaman" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50 backdrop-blur-xs">
            <div class="bg-white dark:bg-[#111827] rounded-2xl border border-slate-200 dark:border-[#1f293d] shadow-2xl max-w-md w-full overflow-hidden transition-all">
                
                <div class="p-5 border-b border-slate-100 dark:border-[#1f293d] flex items-center justify-between">
                    <div>
                        <h3 class="text-sm font-bold text-slate-900 dark:text-slate-100 m-0">
                            Pengembalian Aset
                        </h3>
                        <span class="font-mono text-xs text-slate-400">
                            {{ selectedPeminjaman.kode }}
                        </span>
                    </div>
                    <button type="button" @click="closeReturnModal" class="text-slate-400 hover:text-slate-600 cursor-pointer">
                        <X class="w-5 h-5" />
                    </button>
                </div>

                <form @submit.prevent="submitReturn" class="p-5 space-y-4">
                    
                    <div class="p-3 rounded-xl border border-slate-100 dark:border-[#1f293d] bg-slate-50 dark:bg-[#162032] text-xs space-y-1.5">
                        <div class="flex justify-between">
                            <span class="text-slate-400">Peminjam:</span>
                            <span class="font-bold text-slate-800 dark:text-slate-200">{{ selectedPeminjaman.peminjam }}</span>
                        </div>
                        <div v-if="selectedPeminjaman.items_list && selectedPeminjaman.items_list.length > 1">
                            <span class="text-slate-400 block mb-1">Aset / Ruangan ({{ selectedPeminjaman.items_list.length }} unit):</span>
                            <ol class="list-decimal pl-4 space-y-1 font-semibold text-slate-800 dark:text-slate-200">
                                <li v-for="(it, idx) in selectedPeminjaman.items_list" :key="idx" class="leading-tight">
                                    {{ it.nama }} <span class="text-[10px] text-slate-400 font-mono font-normal">({{ it.kode }})</span>
                                </li>
                            </ol>
                        </div>
                        <div v-else class="flex justify-between">
                            <span class="text-slate-400">Item:</span>
                            <span class="font-bold text-slate-800 dark:text-slate-200">{{ selectedPeminjaman.item }}</span>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">
                            Tanggal Pengembalian <span class="text-rose-500">*</span>
                        </label>
                        <input v-model="returnForm.tanggal_kembali_aktual" type="date" required
                            class="w-full py-2 px-3 rounded-lg border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] text-xs text-slate-800 dark:text-slate-100 outline-none focus:border-[#499a13]" />
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-2">
                            Kondisi Fisik Saat Dikembalikan <span class="text-rose-500">*</span>
                        </label>
                        <div class="grid grid-cols-3 gap-2">
                            <button type="button" @click="returnForm.kondisi_kembali = 'Baik'"
                                class="py-2 px-2.5 rounded-lg border text-center text-xs font-bold transition-all cursor-pointer"
                                :class="returnForm.kondisi_kembali === 'Baik'
                                    ? 'bg-emerald-600 text-white border-emerald-600 shadow-xs'
                                    : 'border-slate-200 text-slate-600 hover:bg-slate-50 dark:border-[#1f293d] dark:text-slate-300'">
                                Baik
                            </button>
                            <button type="button" @click="returnForm.kondisi_kembali = 'Rusak Ringan'"
                                class="py-2 px-2.5 rounded-lg border text-center text-xs font-bold transition-all cursor-pointer"
                                :class="returnForm.kondisi_kembali === 'Rusak Ringan'
                                    ? 'bg-amber-500 text-white border-amber-500 shadow-xs'
                                    : 'border-slate-200 text-slate-600 hover:bg-slate-50 dark:border-[#1f293d] dark:text-slate-300'">
                                Rusak Ringan
                            </button>
                            <button type="button" @click="returnForm.kondisi_kembali = 'Rusak Berat'"
                                class="py-2 px-2.5 rounded-lg border text-center text-xs font-bold transition-all cursor-pointer"
                                :class="returnForm.kondisi_kembali === 'Rusak Berat'
                                    ? 'bg-rose-500 text-white border-rose-500 shadow-xs'
                                    : 'border-slate-200 text-slate-600 hover:bg-slate-50 dark:border-[#1f293d] dark:text-slate-300'">
                                Rusak Berat
                            </button>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">
                            Catatan Pengembalian (Opsional)
                        </label>
                        <textarea v-model="returnForm.catatan_pengembalian" rows="2"
                            placeholder="Catatan fisik jika ada kerusakan atau kelengkapan..."
                            class="w-full py-2 px-3 rounded-lg border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] text-xs text-slate-800 dark:text-slate-100 outline-none focus:border-[#499a13] resize-none"></textarea>
                    </div>

                    <div class="pt-3 border-t border-slate-100 dark:border-[#1f293d] flex items-center justify-end gap-2.5">
                        <button type="button" @click="closeReturnModal"
                            class="px-4 py-2 rounded-lg border border-slate-200 dark:border-[#1f293d] text-xs font-semibold text-slate-600 dark:text-slate-300 hover:bg-slate-50 cursor-pointer">
                            Batal
                        </button>
                        <button type="submit" :disabled="returnForm.processing"
                            class="px-4 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-xs transition-colors cursor-pointer flex items-center gap-1.5">
                            <Check class="w-4 h-4" />
                            <span>{{ returnForm.processing ? 'Menyimpan...' : 'Simpan Pengembalian' }}</span>
                        </button>
                    </div>

                </form>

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
            @close="showForwardModal = false; itemToForward = null"
            @confirm="konfirmasiTeruskanLaporan"
        >
            <div v-if="itemToForward" class="bg-slate-50 dark:bg-[#162032] border border-slate-200 dark:border-[#1f293d] rounded-xl p-3.5 text-left text-xs space-y-2 mb-1">
                <div class="flex justify-between items-center">
                    <span class="text-slate-400">Kode Peminjaman</span>
                    <span class="font-mono font-bold text-slate-700 dark:text-slate-200 bg-white dark:bg-[#111827] px-2 py-0.5 rounded border border-slate-200 dark:border-[#1f293d]">{{ itemToForward.kode }}</span>
                </div>
                <div class="flex justify-between items-center">
                    <span class="text-slate-400">Aset / Ruangan</span>
                    <span class="font-bold text-slate-800 dark:text-slate-100">{{ itemToForward.item }}</span>
                </div>
                <div class="flex justify-between items-center">
                    <span class="text-slate-400">Kondisi Saat Dikembalikan</span>
                    <span class="font-bold text-rose-600 dark:text-rose-400">{{ itemToForward.kondisi_kembali }}</span>
                </div>
            </div>
        </ConfirmModal>

        <!-- Modal Konfirmasi Jadwal Booking (Aktifkan / Batalkan) -->
        <ConfirmModal
            :show="bookingConfirm.show"
            :type="bookingConfirm.type"
            :title="bookingConfirm.title"
            :message="bookingConfirm.message"
            :confirmText="bookingConfirm.confirmText"
            @close="bookingConfirm.show = false"
            @confirm="handleBookingConfirm"
        />

        <!-- ======================================================== -->
        <!-- MODAL EDIT JADWAL BOOKING                                -->
        <!-- ======================================================== -->
        <div v-if="showEditBookingModal && selectedBookingForEdit" 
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
                                {{ (selectedBookingForEdit.is_booking || selectedBookingForEdit.status_raw === 'booking') ? 'Edit Jadwal Booking' : 'Edit Peminjaman' }}
                            </h3>
                            <span class="font-mono text-xs text-slate-400">
                                {{ selectedBookingForEdit.kode }}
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
                            <span class="font-bold text-slate-800 dark:text-slate-200">{{ selectedBookingForEdit.jenis }}</span>
                        </div>
                        <div v-if="selectedBookingForEdit.items_list && selectedBookingForEdit.items_list.length > 1">
                            <span class="text-slate-400 block mb-1">Daftar Unit ({{ selectedBookingForEdit.items_list.length }} unit):</span>
                            <ol class="list-decimal pl-4 space-y-1 font-semibold text-slate-800 dark:text-slate-200">
                                <li v-for="(it, idx) in selectedBookingForEdit.items_list" :key="idx" class="leading-tight">
                                    {{ it.nama }} <span class="text-[10px] text-slate-400 font-mono font-normal">({{ it.kode }})</span>
                                </li>
                            </ol>
                        </div>
                        <div v-else class="flex justify-between items-center">
                            <span class="text-slate-400">Nama Aset / Ruangan:</span>
                            <span class="font-bold text-slate-800 dark:text-slate-200">{{ selectedBookingForEdit.item }}</span>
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

                        <!-- JIKA MULTI SESI -->
                        <div v-if="editBookingForm.is_multi_sesi && editBookingForm.sesi_list && editBookingForm.sesi_list.length > 0" class="space-y-3">
                            <div 
                                v-for="(sesi, sIdx) in editBookingForm.sesi_list" 
                                :key="sIdx"
                                class="p-3 rounded-xl border border-slate-200 dark:border-[#1f293d] bg-slate-50/60 dark:bg-[#162032]/60 space-y-2"
                            >
                                <div class="flex items-center justify-between text-xs font-bold text-slate-700 dark:text-slate-300">
                                    <span>{{ sesi.label || `Sesi ${sIdx + 1}` }}</span>
                                    <span class="font-mono text-[10px] text-slate-400">{{ sesi.kode }}</span>
                                </div>
                                <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                                    <div>
                                        <label class="block text-[11px] text-slate-500 dark:text-slate-400 mb-1">Tanggal</label>
                                        <input 
                                            v-model="sesi.tanggal_pinjam" 
                                            type="date" 
                                            required
                                            class="w-full text-xs rounded-lg border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#111827] text-slate-800 dark:text-slate-100 p-2 focus:border-[#499a13] outline-hidden" 
                                        />
                                    </div>
                                    <div>
                                        <label class="block text-[11px] text-slate-500 dark:text-slate-400 mb-1">Jam Mulai</label>
                                        <input 
                                            v-model="sesi.jam_mulai" 
                                            type="time" 
                                            required
                                            class="w-full text-xs rounded-lg border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#111827] text-slate-800 dark:text-slate-100 p-2 focus:border-[#499a13] outline-hidden" 
                                        />
                                    </div>
                                    <div>
                                        <label class="block text-[11px] text-slate-500 dark:text-slate-400 mb-1">Jam Selesai</label>
                                        <input 
                                            v-model="sesi.jam_selesai" 
                                            type="time" 
                                            required
                                            class="w-full text-xs rounded-lg border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#111827] text-slate-800 dark:text-slate-100 p-2 focus:border-[#499a13] outline-hidden" 
                                        />
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- JIKA SINGLE SESI / RENTANG -->
                        <div v-else class="space-y-2.5">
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

                            <div v-if="selectedBookingForEdit.tipe === 'ruangan' || editBookingForm.jam_mulai" class="grid grid-cols-2 gap-2">
                                <div>
                                    <label class="block text-[11px] font-semibold text-slate-600 dark:text-slate-400 mb-1">Jam Mulai</label>
                                    <input 
                                        v-model="editBookingForm.jam_mulai" 
                                        type="time" 
                                        :required="selectedBookingForEdit.tipe === 'ruangan'"
                                        class="w-full text-xs rounded-xl border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] text-slate-800 dark:text-slate-100 p-2.5 focus:border-[#499a13] outline-hidden" 
                                    />
                                </div>
                                <div>
                                    <label class="block text-[11px] font-semibold text-slate-600 dark:text-slate-400 mb-1">Jam Selesai</label>
                                    <input 
                                        v-model="editBookingForm.jam_selesai" 
                                        type="time" 
                                        :required="selectedBookingForEdit.tipe === 'ruangan'"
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
                        <div v-if="selectedBookingForEdit.dokumen_pendukung" class="mb-2">
                            <a :href="selectedBookingForEdit.dokumen_pendukung" target="_blank" class="inline-flex items-center gap-1.5 text-xs text-[#499a13] hover:underline font-semibold">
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
