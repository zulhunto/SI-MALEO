<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import SearchableSelect from '@/Components/SearchableSelect.vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { ref, computed, watch, onMounted } from 'vue';
import { 
    ArrowLeft, 
    Box, 
    Building2, 
    Search, 
    X, 
    Layers, 
    Check, 
    Info, 
    AlertCircle, 
    ChevronDown,
    Clock,
    Calendar,
    CalendarDays,
    Plus,
    Trash2
} from 'lucide-vue-next';
import { useToast } from '@/Composables/useToast';

const props = defineProps({
    gurusProp:    { type: Array, default: () => [] },
    asetsProp:    { type: Array, default: () => [] },
    ruangansProp: { type: Array, default: () => [] },
    initialMode:  { type: String, default: 'pinjam' },
});

const page = usePage();
const { addToast } = useToast();

const userRole = computed(() => page.props.auth?.user?.role);
const isAdminRole = computed(() => ['waka', 'admin', 'operator'].includes(userRole.value));
const isGuru = computed(() => userRole.value === 'guru');

// Opsi Mode Jadwal Ruangan: 'perhari' (1 hari / hari tertentu) | 'beruntun' (rentang s/d berurutan)
const modeJadwalRuangan = ref('perhari');
const jadwalTerpisah = ref([
    { tanggal: '', jam_mulai: '', jam_selesai: '' }
]);

function addSlot() {
    jadwalTerpisah.value.push({ tanggal: '', jam_mulai: '', jam_selesai: '' });
}

function removeSlot(index) {
    if (jadwalTerpisah.value.length > 1) {
        jadwalTerpisah.value.splice(index, 1);
    }
}

// Opsi Data Guru dari Modul Data Master (Admin)
const masterGuruList = computed(() => props.gurusProp || []);

function handlePeminjamChange(val) {
    if (typeof val === 'object' && val !== null) {
        form.nama_peminjam = val.nama || val.name || '';
        if (val.nip && (!form.identitas_peminjam || form.identitas_peminjam === '-')) {
            form.identitas_peminjam = val.nip;
        }
    } else if (typeof val === 'string') {
        form.nama_peminjam = val;
    }
}

function setKategori(kat) {
    if (form.kategori !== kat) {
        form.kategori = kat;
        form.nama_peminjam = '';
        form.identitas_peminjam = '';
    }
}

// Inisialisasi Mode Terpisah: 'pinjam' vs 'booking'
const isBooking = computed(() => {
    if (typeof window !== 'undefined') {
        const urlParams = new URLSearchParams(window.location.search);
        const urlMode = urlParams.get('mode');
        if (urlMode === 'booking') return true;
        if (urlMode === 'pinjam') return false;
    }
    return props.initialMode === 'booking';
});

const form = useForm({
    kategori:                  'internal',
    nama_peminjam:             '',
    identitas_peminjam:        '',
    instansi_nama:             '',
    instansi_alamat:           '',
    instansi_penanggung_jawab: '',
    dokumen_pendukung:         null,
    jenis:                     isGuru.value ? 'ruangan' : 'barang', // Guru dikunci ke 'ruangan'
    items:                     [],       // array of IDs
    is_booking:                props.initialMode === 'booking',
    mode_jadwal:               'perhari',
    jadwal_terpisah:           null,
    tanggal_pinjam:            '',
    tanggal_kembali:           '',
    jam_mulai:                 '',
    jam_selesai:               '',
    keperluan:                 '',
});

watch(isBooking, (val) => {
    form.is_booking = val;
}, { immediate: true });

onMounted(() => {
    if (isGuru.value) {
        form.jenis = 'ruangan';
    }

    if (typeof window !== 'undefined') {
        const urlParams = new URLSearchParams(window.location.search);
        const scanned = urlParams.get('scan');
        if (scanned) {
            const s = scanned.toLowerCase().trim();

            if (isGuru.value) {
                // Guru hanya boleh memilih ruangan
                form.jenis = 'ruangan';
                const matchedRuangan = props.ruangansProp.find(r => 
                    String(r.id) === s || 
                    (r.kode && r.kode.toLowerCase().includes(s)) ||
                    (r.nama && r.nama.toLowerCase().includes(s))
                );
                if (matchedRuangan) {
                    form.items = [matchedRuangan.id];
                    searchRuangan.value = matchedRuangan.nama;
                } else {
                    addToast('Kode yang dipindai bukan ruangan atau Anda tidak memiliki akses meminjam aset modal langsung.', 'warning');
                }
            } else {
                const matchedAset = props.asetsProp.find(a => 
                    String(a.id) === s || 
                    (a.kode_aset && a.kode_aset.toLowerCase().includes(s)) ||
                    (a.kode_barang && a.kode_barang.toLowerCase().includes(s)) ||
                    (a.nama_aset && a.nama_aset.toLowerCase().includes(s))
                );
                if (matchedAset) {
                    form.jenis = 'barang';
                    form.items = [matchedAset.id];
                    searchQuery.value = matchedAset.nama_aset;
                } else {
                    const matchedRuangan = props.ruangansProp.find(r => 
                        String(r.id) === s || 
                        (r.kode && r.kode.toLowerCase().includes(s)) ||
                        (r.nama && r.nama.toLowerCase().includes(s))
                    );
                    if (matchedRuangan) {
                        form.jenis = 'ruangan';
                        form.items = [matchedRuangan.id];
                        searchRuangan.value = matchedRuangan.nama;
                    }
                }
            }
        }
    }
});

// Aset Selector Logic (Grouped Search Bersih)
const searchQuery = ref('');
const expandedGroupKey = ref(null);
const searchRuangan = ref('');

const groupedAsets = computed(() => {
    const q = searchQuery.value.trim().toLowerCase();
    if (!q) return [];

    const matched = props.asetsProp.filter(a => {
        const nama = (a.nama_aset || '').toLowerCase();
        const kodeAset = (a.kode_aset || '').toLowerCase();
        const kodeBarang = (a.kode_barang || '').toLowerCase();
        const reg = (a.nomor_register || '').toLowerCase();
        const ruangan = (a.nama_ruangan || '').toLowerCase();
        return nama.includes(q) || kodeAset.includes(q) || kodeBarang.includes(q) || reg.includes(q) || ruangan.includes(q);
    });

    const groupsMap = {};
    matched.forEach(a => {
        const code = a.kode_barang && a.kode_barang !== '-' 
            ? a.kode_barang 
            : (a.kode_aset ? a.kode_aset.replace(/\.\d{4}$/, '') : '-');
        const key = `${a.nama_aset.toLowerCase()}__${code.toLowerCase()}`;
        if (!groupsMap[key]) {
            groupsMap[key] = {
                key,
                nama_aset: a.nama_aset,
                kode_barang: code,
                merek_tipe: a.merek_tipe,
                items: []
            };
        }
        groupsMap[key].items.push(a);
    });

    return Object.values(groupsMap);
});

watch(groupedAsets, (newGroups) => {
    if (newGroups.length === 1) {
        expandedGroupKey.value = newGroups[0].key;
    }
});

function toggleGroup(key) {
    expandedGroupKey.value = expandedGroupKey.value === key ? null : key;
}

function toggleItem(id) {
    const index = form.items.indexOf(id);
    if (index === -1) {
        form.items.push(id);
    } else {
        form.items.splice(index, 1);
    }
}

function removeItem(id) {
    const index = form.items.indexOf(id);
    if (index !== -1) {
        form.items.splice(index, 1);
    }
}

const selectedItemsDetail = computed(() => {
    if (form.jenis === 'barang') {
        return props.asetsProp.filter(a => form.items.includes(a.id));
    } else {
        return props.ruangansProp.filter(r => form.items.includes(r.id));
    }
});

// Grouped Search Ruangan (Multi-unit seperti Lab Komputer TKJ digabung, Ruangan Satuan langsung tampil)
const expandedRuanganGroups = ref({});

function getRuanganGroupName(nama) {
    if (!nama) return 'Lainnya';
    const cleaned = nama.replace(/\s+\d+$/, '').replace(/\s+[A-Z]$/, '').trim();
    return cleaned || nama;
}

const groupedRuangans = computed(() => {
    const q = searchRuangan.value.trim().toLowerCase();
    if (!q) return [];

    const matched = props.ruangansProp.filter(r => {
        const nama = (r.nama || '').toLowerCase();
        const kode = (r.kode || '').toLowerCase();
        return nama.includes(q) || kode.includes(q);
    });

    const groupsMap = {};
    matched.forEach(r => {
        const groupName = getRuanganGroupName(r.nama);
        const key = groupName.toLowerCase();
        if (!groupsMap[key]) {
            groupsMap[key] = {
                key,
                nama_grup: groupName,
                items: []
            };
        }
        groupsMap[key].items.push(r);
    });

    return Object.values(groupsMap).map(g => ({
        ...g,
        is_multi: g.items.length > 1
    }));
});

watch(groupedRuangans, (newGroups) => {
    const newExpanded = { ...expandedRuanganGroups.value };
    newGroups.forEach(g => {
        if (g.is_multi && newExpanded[g.key] === undefined) {
            newExpanded[g.key] = true;
        }
    });
    expandedRuanganGroups.value = newExpanded;
}, { immediate: true });

function toggleRuanganGroup(key) {
    expandedRuanganGroups.value[key] = !expandedRuanganGroups.value[key];
}

function switchJenis(newJenis) {
    if (isGuru.value && newJenis !== 'ruangan') {
        addToast('Guru hanya dapat mengajukan peminjaman ruangan langsung. Peminjaman barang harus melalui Operator/Waka Sarpras.', 'warning');
        return;
    }
    form.jenis = newJenis;
    form.items = [];
    searchQuery.value = '';
    searchRuangan.value = '';
    expandedGroupKey.value = null;
    expandedRuanganGroups.value = {};
}

function formatDateIndo(dateStr) {
    if (!dateStr) return '-';
    try {
        const parts = dateStr.split('-');
        if (parts.length === 3) {
            const months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
            const year = parts[0];
            const month = months[parseInt(parts[1], 10) - 1] || parts[1];
            const day = parts[2];
            return `${day} ${month} ${year}`;
        }
        return dateStr;
    } catch (e) {
        return dateStr;
    }
}

// Deteksi bentrok jadwal (overlap) dan agenda lainnya secara reaktif
const conflictInfo = computed(() => {
    if (form.items.length === 0) {
        return { conflicts: [], nonConflicts: [], hasAnySchedule: false };
    }

    const conflicts = [];
    const nonConflicts = [];
    let hasAnySchedule = false;

    const isRuangan = form.jenis === 'ruangan';
    const isPerhari = isRuangan && (modeJadwalRuangan.value === 'perhari' || modeJadwalRuangan.value === 'multi');

    // Buat target slot pemakaian yang akan divalidasi
    const targetSlots = [];
    if (isPerhari) {
        jadwalTerpisah.value.forEach((slot, idx) => {
            if (slot.tanggal) {
                targetSlots.push({
                    slotIndex: idx + 1,
                    start: slot.tanggal,
                    end: slot.tanggal,
                    jamMulai: slot.jam_mulai ? slot.jam_mulai.substring(0, 5) : '',
                    jamSelesai: slot.jam_selesai ? slot.jam_selesai.substring(0, 5) : '',
                    label: jadwalTerpisah.value.length > 1 ? `Hari ke-${idx + 1} (${formatDateIndo(slot.tanggal)})` : formatDateIndo(slot.tanggal)
                });
            }
        });
    } else {
        const reqStart = form.tanggal_pinjam;
        const reqEnd = form.tanggal_kembali || form.tanggal_pinjam;
        if (reqStart) {
            targetSlots.push({
                slotIndex: 1,
                start: reqStart,
                end: reqEnd,
                jamMulai: form.jam_mulai ? form.jam_mulai.substring(0, 5) : '',
                jamSelesai: form.jam_selesai ? form.jam_selesai.substring(0, 5) : '',
                label: reqStart === reqEnd ? formatDateIndo(reqStart) : `${formatDateIndo(reqStart)} s/d ${formatDateIndo(reqEnd)}`
            });
        }
    }

    selectedItemsDetail.value.forEach(item => {
        const itemTitle = item.nama_aset 
            ? `${item.nama_aset} (${item.kode_aset || item.nomor_register || '-'})` 
            : `${item.nama} (${item.kode || '-'})`;
        const schedules = item.jadwal || [];

        if (schedules.length > 0) {
            hasAnySchedule = true;
        }

        schedules.forEach(sched => {
            if (!sched.tanggal_mulai || !sched.tanggal_selesai) return;

            const waktuSuffix = (sched.jam_mulai && sched.jam_selesai) ? ` (Pukul ${sched.jam_mulai} - ${sched.jam_selesai} WITA)` : '';
            const periodeStr = sched.tanggal_mulai === sched.tanggal_selesai 
                ? `${sched.tanggal_mulai_format}${waktuSuffix}`
                : `${sched.tanggal_mulai_format} s/d ${sched.tanggal_selesai_format}${waktuSuffix}`;

            const schedDetail = {
                itemName: itemTitle,
                tipeLabel: sched.tipe_label || 'Jadwal',
                peminjam: sched.peminjam || 'Pengguna',
                periode: periodeStr,
                keperluan: sched.keperluan || '-',
                kode: sched.kode,
            };

            let conflictFoundForThisSched = false;

            targetSlots.forEach(tSlot => {
                let isOverlap = (tSlot.start <= sched.tanggal_selesai) && (tSlot.end >= sched.tanggal_mulai);

                // Jika ruangan pada hari yang sama dan keduanya memiliki jam mulai & jam selesai
                if (isOverlap && isRuangan && tSlot.start === tSlot.end && sched.tanggal_mulai === sched.tanggal_selesai && tSlot.start === sched.tanggal_mulai) {
                    if (tSlot.jamMulai && tSlot.jamSelesai && sched.jam_mulai && sched.jam_selesai) {
                        isOverlap = (tSlot.jamMulai < sched.jam_selesai) && (tSlot.jamSelesai > sched.jam_mulai);
                    }
                }

                if (isOverlap) {
                    conflicts.push({
                        ...schedDetail,
                        conflictNote: `${tSlot.label}`
                    });
                    conflictFoundForThisSched = true;
                }
            });

            if (!conflictFoundForThisSched) {
                nonConflicts.push(schedDetail);
            }
        });
    });

    return { conflicts, nonConflicts, hasAnySchedule };
});

const hasConflict = computed(() => conflictInfo.value.conflicts.length > 0);
const hasOtherSchedules = computed(() => !hasConflict.value && (form.tanggal_pinjam || (form.jenis === 'ruangan' && jadwalTerpisah.value.some(s => s.tanggal))) && conflictInfo.value.nonConflicts.length > 0);

function submit() {
    if (isGuru.value && form.jenis !== 'ruangan') {
        addToast('Guru hanya dapat mengajukan peminjaman ruangan langsung. Peminjaman barang harus melalui Operator Sarpras atau Waka Sarpras.', 'error');
        return;
    }

    if (isAdminRole.value) {
        if (!form.nama_peminjam || !form.nama_peminjam.trim()) {
            addToast('Nama lengkap peminjam wajib diisi.', 'warning');
            const el = document.getElementById('input_nama_peminjam');
            if (el) {
                el.scrollIntoView({ behavior: 'smooth', block: 'center' });
                el.focus();
            }
            return;
        }
        if (form.kategori === 'eksternal' && (!form.instansi_nama || !form.instansi_nama.trim())) {
            addToast('Nama instansi atau organisasi peminjam wajib diisi.', 'warning');
            const el = document.getElementById('input_instansi_nama');
            if (el) {
                el.scrollIntoView({ behavior: 'smooth', block: 'center' });
                el.focus();
            }
            return;
        }
    }

    if (!form.items || form.items.length === 0) {
        addToast(`Silakan pilih minimal 1 ${form.jenis === 'barang' ? 'aset/barang' : 'ruangan'}.`, 'warning');
        return;
    }

    // Validasi Tanggal & Waktu berdasarkan Mode
    if (form.jenis === 'ruangan' && (modeJadwalRuangan.value === 'perhari' || modeJadwalRuangan.value === 'multi')) {
        if (jadwalTerpisah.value.length === 0) {
            addToast('Silakan tentukan minimal 1 hari pemakaian.', 'warning');
            return;
        }
        for (let i = 0; i < jadwalTerpisah.value.length; i++) {
            const slot = jadwalTerpisah.value[i];
            const labelHari = jadwalTerpisah.value.length > 1 ? `Hari ke-${i + 1}` : 'jadwal pemakaian';
            if (!slot.tanggal) {
                addToast(`Tanggal pada ${labelHari} wajib diisi.`, 'warning');
                return;
            }
            if (!slot.jam_mulai) {
                addToast(`Jam mulai pada ${labelHari} wajib diisi.`, 'warning');
                return;
            }
            if (!slot.jam_selesai) {
                addToast(`Jam selesai pada ${labelHari} wajib diisi.`, 'warning');
                return;
            }
            if (slot.jam_selesai <= slot.jam_mulai) {
                addToast(`Pada ${labelHari}, jam selesai harus lebih akhir dari jam mulai.`, 'warning');
                return;
            }
        }

        const sorted = [...jadwalTerpisah.value].sort((a, b) => a.tanggal.localeCompare(b.tanggal));
        form.mode_jadwal = 'perhari';
        form.jadwal_terpisah = sorted;
        form.tanggal_pinjam = sorted[0].tanggal;
        form.tanggal_kembali = sorted[sorted.length - 1].tanggal;
        form.jam_mulai = sorted[0].jam_mulai;
        form.jam_selesai = sorted[sorted.length - 1].jam_selesai;
    } else {
        const isBeruntun = form.jenis === 'ruangan' && (modeJadwalRuangan.value === 'beruntun' || modeJadwalRuangan.value === 'rentang');
        form.mode_jadwal = isBeruntun ? 'beruntun' : 'rentang';
        form.jadwal_terpisah = null;

        if (!form.tanggal_pinjam) {
            addToast(isBooking.value ? 'Tanggal mulai pemakaian wajib diisi.' : 'Tanggal pinjam wajib diisi.', 'warning');
            return;
        }

        if (isBeruntun) {
            if (!form.tanggal_kembali) {
                addToast('Tanggal selesai pemakaian wajib diisi untuk peminjaman beruntun.', 'warning');
                return;
            }
            if (form.tanggal_kembali < form.tanggal_pinjam) {
                addToast('Tanggal selesai pemakaian tidak boleh lebih awal dari tanggal mulai.', 'warning');
                return;
            }
        } else {
            // Untuk barang, jika tanggal kembali kosong, default sama dengan tanggal pinjam
            if (!form.tanggal_kembali) {
                form.tanggal_kembali = form.tanggal_pinjam;
            }
        }

        // Khusus ruangan: waktu (jam mulai & jam selesai) wajib diisi
        if (form.jenis === 'ruangan') {
            if (!form.jam_mulai) {
                addToast('Waktu / Jam mulai peminjaman ruangan wajib diisi.', 'warning');
                return;
            }
            if (!form.jam_selesai) {
                addToast('Waktu / Jam selesai peminjaman ruangan wajib diisi.', 'warning');
                return;
            }
            if (form.tanggal_pinjam === form.tanggal_kembali && form.jam_selesai <= form.jam_mulai) {
                addToast('Jam selesai harus lebih akhir dari jam mulai.', 'warning');
                return;
            }
        }
    }

    if (!form.keperluan || !form.keperluan.trim()) {
        addToast('Keperluan kegiatan wajib diisi.', 'warning');
        return;
    }

    if (hasConflict.value) {
        const c = conflictInfo.value.conflicts[0];
        const note = c.conflictNote ? ` pada ${c.conflictNote}` : '';
        addToast(`Jadwal bertabrakan${note}! ${c.itemName} sedang ${c.tipeLabel} (${c.periode}). Silakan tentukan tanggal atau jam lain.`, 'error');
        return;
    }

    form.post('/peminjaman', {
        onSuccess: () => {
            form.reset();
            addToast(isBooking.value ? 'Catatan booking berhasil dibuat.' : 'Peminjaman berhasil diajukan.', 'success');
        },
        onError: (errors) => {
            const firstErr = Object.values(errors || {})[0];
            addToast(firstErr || 'Gagal menyimpan data. Periksa kembali form isian.', 'error');
        }
    });
}
</script>

<template>
    <Head :title="isBooking ? 'Catat Booking Jadwal' : (isAdminRole ? 'Tambah Peminjaman Aset' : (isGuru ? 'Pinjam Ruangan' : 'Pinjam Aset & Ruangan'))" />
    <AuthenticatedLayout :page-title="isBooking ? 'Booking Jadwal' : (isAdminRole ? 'Peminjaman' : (isGuru ? 'Pinjam Ruangan' : 'Pinjam Aset & Ruangan'))">

        <div class="max-w-4xl mx-auto space-y-6">

            <!-- Header Navigasi & Judul Bersih -->
            <div class="flex items-center gap-3">
                <Link v-if="isAdminRole" href="/peminjaman" 
                    class="w-9 h-9 rounded-xl border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] hover:bg-slate-50 dark:hover:bg-[#1f293d] flex items-center justify-center text-slate-600 dark:text-slate-300 no-underline transition-colors shadow-2xs shrink-0"
                    title="Kembali">
                    <ArrowLeft class="w-4 h-4" />
                </Link>
                <div>
                    <h2 class="text-lg sm:text-xl font-extrabold text-slate-900 dark:text-slate-100 m-0">
                        {{ isBooking ? 'Catat Booking Jadwal' : (isAdminRole ? 'Tambah Peminjaman' : (isGuru ? 'Pinjam Ruangan Sekolah' : 'Pinjam Aset & Ruangan')) }}
                    </h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5 mb-0">
                        {{ isBooking 
                            ? 'Jadwalkan pemakaian unit aset modal atau ruangan sekolah untuk agenda mendatang.' 
                            : (isAdminRole ? 'Kelola peminjaman langsung unit aset modal atau ruangan sekolah.' : (isGuru ? 'Formulir pengajuan peminjaman pemakaian ruangan sekolah secara langsung.' : 'Formulir pengajuan peminjaman unit aset modal atau pemakaian ruangan sekolah.')) }}
                    </p>
                </div>
            </div>

            <!-- Form Card Utama (Clean & Minimal) -->
            <form @submit.prevent="submit" class="bg-white dark:bg-[#111827] rounded-2xl border border-slate-200 dark:border-[#1f293d] p-6 sm:p-7 shadow-xs space-y-6 transition-colors">
                
                <!-- 1. KATEGORI PEMINJAM (Untuk Admin/Waka) -->
                <div v-if="isAdminRole" class="space-y-4">
                    <div class="flex items-center justify-between flex-wrap gap-2">
                        <label class="text-xs font-bold text-slate-700 dark:text-slate-300">
                            Kategori Peminjam <span class="text-rose-500">*</span>
                        </label>
                        <!-- Segment Control Bersih -->
                        <div class="inline-flex p-1 bg-slate-100 dark:bg-[#162032] rounded-xl border border-slate-200/80 dark:border-slate-800">
                            <button type="button" @click="setKategori('internal')"
                                class="px-3.5 py-1.5 rounded-lg text-xs font-bold transition-all cursor-pointer"
                                :class="form.kategori === 'internal' 
                                    ? 'bg-white dark:bg-[#111827] text-slate-900 dark:text-slate-100 shadow-2xs' 
                                    : 'text-slate-500 hover:text-slate-700 dark:text-slate-400'">
                                Internal Sekolah
                            </button>
                            <button type="button" @click="setKategori('eksternal')"
                                class="px-3.5 py-1.5 rounded-lg text-xs font-bold transition-all cursor-pointer"
                                :class="form.kategori === 'eksternal' 
                                    ? 'bg-white dark:bg-[#111827] text-slate-900 dark:text-slate-100 shadow-2xs' 
                                    : 'text-slate-500 hover:text-slate-700 dark:text-slate-400'">
                                Lembaga Eksternal
                            </button>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">
                                Nama Lengkap Peminjam <span class="text-rose-500">*</span>
                            </label>

                            <!-- Internal: SearchableSelect dari Data Guru Master -->
                            <div v-if="form.kategori === 'internal'" id="input_nama_peminjam">
                                <SearchableSelect
                                    v-model="form.nama_peminjam"
                                    :options="masterGuruList"
                                    label-key="nama"
                                    value-key="nama"
                                    sublabel-key="nip"
                                    placeholder="Pilih nama guru dari Data Master atau ketik nama..."
                                    search-placeholder="Ketik untuk mencari nama guru atau tulis nama baru..."
                                    :allow-custom="true"
                                    :error="form.errors.nama_peminjam"
                                    @change="handlePeminjamChange"
                                />
                            </div>

                            <!-- Eksternal: Input Teks Mandiri (Ketik Sendiri Tanpa Dropdown Guru) -->
                            <div v-else>
                                <input
                                    id="input_nama_peminjam"
                                    v-model="form.nama_peminjam"
                                    type="text"
                                    placeholder="Ketik nama lengkap peminjam..."
                                    class="w-full py-2.5 px-3.5 rounded-xl border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] text-xs text-slate-800 dark:text-slate-100 outline-none focus:border-[#499a13]"
                                    :class="{'border-rose-400': form.errors.nama_peminjam}"
                                />
                            </div>

                            <p v-if="form.errors.nama_peminjam" class="text-[11px] text-rose-500 mt-1 m-0">{{ form.errors.nama_peminjam }}</p>
                        </div>

                        <div v-if="form.kategori === 'internal'">
                            <div class="flex items-center justify-between mb-1.5">
                                <label class="text-xs font-bold text-slate-700 dark:text-slate-300">
                                    Identitas (NIP / NISN)
                                </label>
                                <span class="text-[11px] text-slate-400 font-normal">Opsional</span>
                            </div>
                            <input 
                                v-model="form.identitas_peminjam" 
                                type="text" 
                                placeholder="Opsional (boleh dikosongkan)"
                                class="w-full py-2.5 px-3.5 rounded-xl border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] text-xs text-slate-800 dark:text-slate-100 outline-none focus:border-[#499a13]" 
                            />
                        </div>

                        <div v-if="form.kategori === 'eksternal'">
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">
                                Nama Instansi / Organisasi <span class="text-rose-500">*</span>
                            </label>
                            <input 
                                id="input_instansi_nama"
                                v-model="form.instansi_nama" 
                                type="text" 
                                placeholder="Nama instansi peminjam"
                                class="w-full py-2.5 px-3.5 rounded-xl border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] text-xs text-slate-800 dark:text-slate-100 outline-none focus:border-[#499a13]" 
                                :class="{'border-rose-400': form.errors.instansi_nama}"
                            />
                            <p v-if="form.errors.instansi_nama" class="text-[11px] text-rose-500 mt-1 m-0">{{ form.errors.instansi_nama }}</p>
                        </div>
                    </div>

                    <!-- Tambahan untuk Eksternal -->
                    <div v-if="form.kategori === 'eksternal'" class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">
                                Penanggung Jawab Peminjaman
                            </label>
                            <input v-model="form.instansi_penanggung_jawab" type="text" placeholder="Nama ketua/pimpinan penanggung jawab"
                                class="w-full py-2.5 px-3.5 rounded-xl border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] text-xs text-slate-800 dark:text-slate-100 outline-none focus:border-[#499a13]" />
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">
                                Dokumen Permohonan (Opsional)
                            </label>
                            <input type="file" @change="e => form.dokumen_pendukung = e.target.files[0]" accept=".pdf,.jpg,.jpeg,.png"
                                class="w-full py-2 px-3 rounded-xl border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] text-xs text-slate-700 dark:text-slate-200" />
                        </div>
                    </div>
                </div>

                <div v-if="isAdminRole" class="border-t border-slate-100 dark:border-[#1f293d]"></div>

                <!-- 2. PILIHAN JENIS ITEM: BARANG / RUANGAN -->
                <div class="space-y-3">
                    <div class="flex items-center justify-between flex-wrap gap-2">
                        <label class="text-xs font-bold text-slate-700 dark:text-slate-300">
                            Pilih Jenis Item <span class="text-rose-500">*</span>
                        </label>
                        <!-- Segment Control Bersih (Hanya untuk Non-Guru) -->
                        <div v-if="!isGuru" class="inline-flex p-1 bg-slate-100 dark:bg-[#162032] rounded-xl border border-slate-200/80 dark:border-slate-800">
                            <button type="button" @click="switchJenis('barang')"
                                class="px-3.5 py-1.5 rounded-lg text-xs font-bold flex items-center gap-1.5 transition-all cursor-pointer"
                                :class="form.jenis === 'barang' 
                                    ? 'bg-white dark:bg-[#111827] text-slate-900 dark:text-slate-100 shadow-2xs' 
                                    : 'text-slate-500 hover:text-slate-700 dark:text-slate-400'">
                                <Box class="w-3.5 h-3.5" />
                                <span>Aset Modal</span>
                            </button>
                            <button type="button" @click="switchJenis('ruangan')"
                                class="px-3.5 py-1.5 rounded-lg text-xs font-bold flex items-center gap-1.5 transition-all cursor-pointer"
                                :class="form.jenis === 'ruangan' 
                                    ? 'bg-white dark:bg-[#111827] text-slate-900 dark:text-slate-100 shadow-2xs' 
                                    : 'text-slate-500 hover:text-slate-700 dark:text-slate-400'">
                                <Building2 class="w-3.5 h-3.5" />
                                <span>Ruangan Sekolah</span>
                            </button>
                        </div>
                        <!-- Badge Khusus Guru -->
                        <div v-else class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800 text-emerald-700 dark:text-emerald-400 text-xs font-bold rounded-xl">
                            <Building2 class="w-3.5 h-3.5" />
                            <span>Peminjaman Ruangan</span>
                        </div>
                    </div>

                    <!-- Notifikasi Kebijakan Peminjaman Guru -->
                    <div v-if="isGuru" class="p-3 bg-blue-50/80 dark:bg-blue-950/30 border border-blue-200/80 dark:border-blue-900/40 rounded-xl flex items-start gap-2.5">
                        <Info class="w-4 h-4 text-blue-600 dark:text-blue-400 shrink-0 mt-0.5" />
                        <p class="text-xs text-blue-700 dark:text-blue-300 leading-relaxed m-0">
                            <strong>Kebijakan Peminjaman:</strong> Guru hanya dapat mengajukan peminjaman <strong>ruangan</strong> secara langsung. Untuk peminjaman unit aset (barang), silakan mengajukan melalui <strong>Operator Sarpras</strong> atau <strong>Waka Sarpras</strong>.
                        </p>
                    </div>

                    <!-- SELECTOR ASET MODAL (Grouped Search Bersih) -->
                    <div v-if="form.jenis === 'barang'" class="space-y-2.5">
                        <div class="relative">
                            <Search class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" />
                            <input
                                v-model="searchQuery"
                                type="text"
                                placeholder="Ketik nama aset untuk mencari unit register..."
                                class="w-full pl-10 pr-10 py-2.5 rounded-xl border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] text-xs text-slate-800 dark:text-slate-100 placeholder:text-slate-400 outline-none focus:border-[#499a13]"
                            />
                            <button 
                                v-if="searchQuery" 
                                type="button" 
                                @click="searchQuery = ''; expandedGroupKey = null;"
                                class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 cursor-pointer p-0.5">
                                <X class="w-4 h-4" />
                            </button>
                        </div>

                        <!-- Dropdown / Hasil Pencarian -->
                        <div class="rounded-xl border border-slate-200 dark:border-[#1f293d] overflow-hidden bg-white dark:bg-[#111827]">
                            <div v-if="!searchQuery.trim()" class="py-6 px-4 text-center">
                                <p class="text-xs text-slate-400 m-0">Ketik nama aset (misal: <em>Laptop, Proyektor, Kamera</em>) untuk memilih unit register.</p>
                            </div>
                            <div v-else-if="groupedAsets.length === 0" class="py-6 px-4 text-center">
                                <p class="text-xs text-slate-400 m-0">Tidak ada aset yang cocok dengan "{{ searchQuery }}".</p>
                            </div>
                            <div v-else class="divide-y divide-slate-100 dark:divide-[#1f293d]">
                                <div v-for="group in groupedAsets" :key="group.key">
                                    <button
                                        type="button"
                                        @click="toggleGroup(group.key)"
                                        class="w-full text-left px-4 py-2.5 flex items-center justify-between hover:bg-slate-50 dark:hover:bg-[#162032]/40 transition cursor-pointer">
                                        <div class="flex items-center gap-2.5 min-w-0 pr-2">
                                            <div class="w-7 h-7 rounded-lg bg-emerald-50 dark:bg-emerald-950 text-emerald-700 dark:text-emerald-400 flex items-center justify-center shrink-0">
                                                <Layers class="w-3.5 h-3.5" />
                                            </div>
                                            <div class="min-w-0">
                                                <span class="text-xs font-bold text-slate-800 dark:text-slate-100 block truncate">{{ group.nama_aset }}</span>
                                                <span class="text-[11px] font-mono text-slate-400 block">{{ group.kode_barang }}</span>
                                            </div>
                                        </div>
                                        <div class="flex items-center gap-2 shrink-0">
                                            <span class="text-[11px] font-semibold text-slate-600 dark:text-slate-300 bg-slate-100 dark:bg-slate-800 px-2 py-0.5 rounded-full">
                                                {{ group.items.length }} unit
                                            </span>
                                            <ChevronDown class="w-4 h-4 text-slate-400 transition-transform duration-200" :class="{'rotate-180': expandedGroupKey === group.key}" />
                                        </div>
                                    </button>

                                    <!-- Sub-list Unit Register -->
                                    <div v-if="expandedGroupKey === group.key" class="bg-slate-50/60 dark:bg-[#162032]/40 border-t border-slate-100 dark:border-[#1f293d] p-2.5 space-y-1.5">
                                        <div v-for="item in group.items" :key="item.id"
                                            @click="toggleItem(item.id)"
                                            class="p-2.5 rounded-lg border transition cursor-pointer flex items-center justify-between gap-3"
                                            :class="form.items.includes(item.id) 
                                                ? 'bg-emerald-50/70 dark:bg-emerald-950/40 border-emerald-300 dark:border-emerald-700' 
                                                : 'bg-white dark:bg-[#111827] border-slate-200/90 dark:border-[#1f293d] hover:border-slate-300'">
                                            <div class="min-w-0">
                                                <div class="flex items-center gap-2 flex-wrap">
                                                    <span class="text-xs font-mono font-bold text-slate-900 dark:text-slate-100">{{ item.kode_aset }}</span>
                                                    <span v-if="item.nomor_register" class="text-[10px] text-slate-500 bg-slate-100 dark:bg-slate-800 px-1.5 py-0.5 rounded">Reg: {{ item.nomor_register }}</span>
                                                    <span v-if="item.jadwal && item.jadwal.length > 0" class="text-[11px] font-semibold text-amber-600 dark:text-amber-400">
                                                        {{ item.status === 'Dipinjam' ? 'Sedang Dipinjam' : 'Ada Booking' }}
                                                    </span>
                                                    <span v-else class="text-[11px] font-semibold text-emerald-600 dark:text-emerald-400">
                                                        Tersedia
                                                    </span>
                                                </div>
                                                <span class="text-[11px] text-slate-400 block mt-0.5">Lokasi: {{ item.nama_ruangan }}</span>
                                            </div>
                                            <div class="w-5 h-5 rounded-md border flex items-center justify-center shrink-0"
                                                :class="form.items.includes(item.id) ? 'bg-[#499a13] border-[#499a13] text-white' : 'border-slate-300 dark:border-slate-600'">
                                                <Check v-if="form.items.includes(item.id)" class="w-3.5 h-3.5" stroke-width="2.5" />
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- SELECTOR RUANGAN -->
                    <div v-else-if="form.jenis === 'ruangan'" class="space-y-2.5">
                        <div class="relative">
                            <Search class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" />
                            <input
                                v-model="searchRuangan"
                                type="text"
                                placeholder="Cari nama atau kode ruangan..."
                                class="w-full pl-10 pr-10 py-2.5 rounded-xl border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] text-xs text-slate-800 dark:text-slate-100 placeholder:text-slate-400 outline-none focus:border-[#499a13]"
                            />
                            <button 
                                v-if="searchRuangan" 
                                type="button" 
                                @click="searchRuangan = ''; expandedRuanganGroups = {};"
                                class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 cursor-pointer p-0.5">
                                <X class="w-4 h-4" />
                            </button>
                        </div>

                        <!-- Daftar / Hasil Pencarian Ruangan -->
                        <div class="rounded-xl border border-slate-200 dark:border-[#1f293d] overflow-hidden bg-white dark:bg-[#111827]">
                            <div v-if="!searchRuangan.trim()" class="py-6 px-4 text-center">
                                <p class="text-xs text-slate-400 m-0">Ketik nama ruangan (misal: <em>Lab, Ruang Teori, Guru</em>) untuk mencari ruangan sekolah.</p>
                            </div>
                            <div v-else-if="groupedRuangans.length === 0" class="py-6 px-4 text-center">
                                <p class="text-xs text-slate-400 m-0">Tidak ada ruangan yang cocok dengan "{{ searchRuangan }}".</p>
                            </div>
                            <div v-else class="divide-y divide-slate-100 dark:divide-[#1f293d]">
                                <div v-for="group in groupedRuangans" :key="group.key">
                                    <!-- 1. Grup Multi-Unit (Misal: Lab Komputer TKJ 1 & 2) -->
                                    <div v-if="group.is_multi">
                                        <button
                                            type="button"
                                            @click="toggleRuanganGroup(group.key)"
                                            class="w-full text-left px-4 py-2.5 flex items-center justify-between hover:bg-slate-50 dark:hover:bg-[#162032]/40 transition cursor-pointer">
                                            <div class="flex items-center gap-2.5 min-w-0 pr-2">
                                                <div class="w-7 h-7 rounded-lg bg-emerald-50 dark:bg-emerald-950 text-emerald-700 dark:text-emerald-400 flex items-center justify-center shrink-0">
                                                    <Building2 class="w-3.5 h-3.5" />
                                                </div>
                                                <div class="min-w-0">
                                                    <span class="text-xs font-bold text-slate-800 dark:text-slate-100 block truncate">{{ group.nama_grup }}</span>
                                                    <span class="text-[11px] text-slate-400 block">{{ group.items.length }} Unit Ruangan</span>
                                                </div>
                                            </div>
                                            <div class="flex items-center gap-2 shrink-0">
                                                <span class="text-[11px] font-semibold text-slate-600 dark:text-slate-300 bg-slate-100 dark:bg-slate-800 px-2 py-0.5 rounded-full">
                                                    {{ group.items.length }} ruangan
                                                </span>
                                                <ChevronDown class="w-4 h-4 text-slate-400 transition-transform duration-200" :class="{'rotate-180': expandedRuanganGroups[group.key]}" />
                                            </div>
                                        </button>

                                        <!-- Sub-list Unit Ruangan -->
                                        <div v-if="expandedRuanganGroups[group.key]" class="bg-slate-50/60 dark:bg-[#162032]/40 border-t border-slate-100 dark:border-[#1f293d] p-2.5 space-y-1.5">
                                            <div v-for="r in group.items" :key="r.id"
                                                @click="toggleItem(r.id)"
                                                class="p-2.5 rounded-lg border transition cursor-pointer flex items-center justify-between gap-3"
                                                :class="form.items.includes(r.id) 
                                                    ? 'bg-emerald-50/70 dark:bg-emerald-950/40 border-emerald-300 dark:border-emerald-700' 
                                                    : 'bg-white dark:bg-[#111827] border-slate-200/90 dark:border-[#1f293d] hover:border-slate-300'">
                                                <div class="min-w-0">
                                                    <div class="flex items-center gap-2 flex-wrap">
                                                        <span class="text-xs font-bold text-slate-900 dark:text-slate-100">{{ r.nama }}</span>
                                                        <span class="text-[10px] font-mono text-slate-400 bg-slate-100 dark:bg-slate-800 px-1.5 py-0.5 rounded">{{ r.kode }}</span>
                                                        <span v-if="r.jadwal && r.jadwal.length > 0" 
                                                            class="text-[11px] font-semibold"
                                                            :class="r.status === 'Digunakan' 
                                                                ? 'text-amber-600 dark:text-amber-400' 
                                                                : 'text-sky-600 dark:text-sky-400'">
                                                            {{ r.status === 'Digunakan' ? 'Sedang Dipinjam' : 'Ada Booking' }}
                                                        </span>
                                                        <span v-else class="text-[11px] font-semibold text-emerald-600 dark:text-emerald-400">
                                                            Tersedia
                                                        </span>
                                                    </div>
                                                    <span class="text-[11px] text-slate-400 block mt-0.5">
                                                        Kapasitas: {{ r.kapasitas || '-' }} orang
                                                        <span v-if="r.jadwal && r.jadwal.length > 0" class="ml-1.5 text-slate-400">
                                                            • {{ r.jadwal[0].tipe_label }}: {{ r.jadwal[0].tanggal_mulai_format }}<span v-if="r.jadwal[0].waktu_label"> ({{ r.jadwal[0].waktu_label }})</span><span v-else-if="r.jadwal[0].tanggal_mulai_format !== r.jadwal[0].tanggal_selesai_format"> - {{ r.jadwal[0].tanggal_selesai_format }}</span> ({{ r.jadwal[0].peminjam }})
                                                        </span>
                                                    </span>
                                                </div>
                                                <div class="w-5 h-5 rounded-md border flex items-center justify-center shrink-0"
                                                    :class="form.items.includes(r.id) ? 'bg-[#499a13] border-[#499a13] text-white' : 'border-slate-300 dark:border-slate-600'">
                                                    <Check v-if="form.items.includes(r.id)" class="w-3.5 h-3.5" stroke-width="2.5" />
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- 2. Ruangan Satuan (Ruang Guru Utama, Server, Teori) Langsung Tampil -->
                                    <div v-else
                                        @click="toggleItem(group.items[0].id)"
                                        class="px-4 py-3 hover:bg-slate-50 dark:hover:bg-[#162032]/40 transition cursor-pointer flex items-center justify-between gap-3"
                                        :class="form.items.includes(group.items[0].id) ? 'bg-emerald-50/70 dark:bg-emerald-950/40' : 'bg-white dark:bg-[#111827]'">
                                        <div class="flex items-center gap-3 min-w-0">
                                            <div class="w-7 h-7 rounded-lg bg-emerald-50 dark:bg-emerald-950 text-emerald-700 dark:text-emerald-400 flex items-center justify-center shrink-0">
                                                <Building2 class="w-3.5 h-3.5" />
                                            </div>
                                            <div class="min-w-0">
                                                <div class="flex items-center gap-2 flex-wrap">
                                                    <span class="text-xs font-bold text-slate-900 dark:text-slate-100">{{ group.items[0].nama }}</span>
                                                    <span class="text-[10px] font-mono text-slate-400 bg-slate-100 dark:bg-slate-800 px-1.5 py-0.5 rounded">{{ group.items[0].kode }}</span>
                                                    <span v-if="group.items[0].jadwal && group.items[0].jadwal.length > 0" 
                                                        class="text-[11px] font-semibold"
                                                        :class="group.items[0].status === 'Digunakan' 
                                                            ? 'text-amber-600 dark:text-amber-400' 
                                                            : 'text-sky-600 dark:text-sky-400'">
                                                        {{ group.items[0].status === 'Digunakan' ? 'Sedang Dipinjam' : 'Ada Booking' }}
                                                    </span>
                                                    <span v-else class="text-[11px] font-semibold text-emerald-600 dark:text-emerald-400">
                                                        Tersedia
                                                    </span>
                                                </div>
                                                <span class="text-[11px] text-slate-400 block mt-0.5">
                                                    Kapasitas: {{ group.items[0].kapasitas || '-' }} orang
                                                    <span v-if="group.items[0].jadwal && group.items[0].jadwal.length > 0" class="ml-1.5 text-slate-400">
                                                        • {{ group.items[0].jadwal[0].tipe_label }}: {{ group.items[0].jadwal[0].tanggal_mulai_format }}<span v-if="group.items[0].jadwal[0].waktu_label"> ({{ group.items[0].jadwal[0].waktu_label }})</span><span v-else-if="group.items[0].jadwal[0].tanggal_mulai_format !== group.items[0].jadwal[0].tanggal_selesai_format"> - {{ group.items[0].jadwal[0].tanggal_selesai_format }}</span> ({{ group.items[0].jadwal[0].peminjam }})
                                                    </span>
                                                </span>
                                            </div>
                                        </div>
                                        <div class="w-5 h-5 rounded-md border flex items-center justify-center shrink-0"
                                            :class="form.items.includes(group.items[0].id) ? 'bg-[#499a13] border-[#499a13] text-white' : 'border-slate-300 dark:border-slate-600'">
                                            <Check v-if="form.items.includes(group.items[0].id)" class="w-3.5 h-3.5" stroke-width="2.5" />
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- DAFTAR ITEM TERPILIH (Chips Ringkas) -->
                <div v-if="form.items.length > 0" class="p-3.5 rounded-xl border border-slate-200 dark:border-[#1f293d] bg-slate-50/70 dark:bg-[#162032]/40">
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-xs font-bold text-slate-700 dark:text-slate-300">
                            {{ form.items.length }} {{ form.jenis === 'barang' ? 'Unit Aset' : 'Ruangan' }} Terpilih
                        </span>
                        <button type="button" @click="form.items = []" class="text-[11px] text-rose-500 hover:underline cursor-pointer">
                            Hapus Semua
                        </button>
                    </div>
                    <div class="flex flex-wrap gap-1.5">
                        <div v-for="item in selectedItemsDetail" :key="item.id"
                            class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-white dark:bg-[#111827] border border-slate-200 dark:border-[#1f293d] text-xs text-slate-800 dark:text-slate-200 shadow-2xs">
                            <span class="font-bold">{{ item.nama_aset || item.nama }}</span>
                            <span class="font-mono text-[10px] text-slate-400">({{ item.kode_aset || item.kode }})</span>
                            <button type="button" @click.stop="removeItem(item.id)" class="text-slate-400 hover:text-rose-500 cursor-pointer ml-0.5">
                                <X class="w-3.5 h-3.5" />
                            </button>
                        </div>
                    </div>
                </div>

                <!-- 3. RENTANG TANGGAL & WAKTU -->
                <div class="space-y-4">
                    <!-- Segmented Toggle Pilihan Tipe Jadwal (Khusus Ruangan) -->
                    <div v-if="form.jenis === 'ruangan'" class="flex items-center justify-between flex-wrap gap-2.5 pb-2 border-b border-slate-100 dark:border-[#1f293d]">
                        <div>
                            <label class="block text-xs font-bold text-slate-800 dark:text-slate-100 mb-0.5">
                                Mode Jadwal Pemakaian Ruangan
                            </label>
                            <p class="text-[11px] text-slate-400 dark:text-slate-500 m-0">
                                Pilih peminjaman perhari (1 hari atau beberapa hari) atau peminjaman beruntun (rentang hari berurutan)
                            </p>
                        </div>
                        <div class="flex items-center p-1 bg-slate-100 dark:bg-[#162032] rounded-xl border border-slate-200/80 dark:border-[#1f293d]">
                            <button
                                type="button"
                                @click="modeJadwalRuangan = 'perhari'"
                                class="px-3.5 py-1.5 rounded-lg text-xs font-bold transition-all cursor-pointer flex items-center gap-1.5"
                                :class="(modeJadwalRuangan === 'perhari' || modeJadwalRuangan === 'multi')
                                    ? 'bg-white dark:bg-[#111827] text-slate-900 dark:text-slate-100 shadow-2xs' 
                                    : 'text-slate-500 dark:text-slate-400 hover:text-slate-800 dark:hover:text-slate-200'">
                                <CalendarDays class="w-3.5 h-3.5 text-[#499a13]" />
                                <span>Peminjaman Perhari</span>
                            </button>
                            <button
                                type="button"
                                @click="modeJadwalRuangan = 'beruntun'"
                                class="px-3.5 py-1.5 rounded-lg text-xs font-bold transition-all cursor-pointer flex items-center gap-1.5"
                                :class="(modeJadwalRuangan === 'beruntun' || modeJadwalRuangan === 'rentang')
                                    ? 'bg-white dark:bg-[#111827] text-slate-900 dark:text-slate-100 shadow-2xs' 
                                    : 'text-slate-500 dark:text-slate-400 hover:text-slate-800 dark:hover:text-slate-200'">
                                <Calendar class="w-3.5 h-3.5 text-[#499a13]" />
                                <span>Peminjaman Beruntun</span>
                            </button>
                        </div>
                    </div>

                    <!-- MODE 1 (DEFAULT RUANGAN): PEMINJAMAN PERHARI (1 hari atau beberapa hari terpisah) -->
                    <template v-if="form.jenis === 'ruangan' && (modeJadwalRuangan === 'perhari' || modeJadwalRuangan === 'multi')">
                        <div class="space-y-3">
                            <div v-for="(slot, idx) in jadwalTerpisah" :key="idx"
                                class="p-4 rounded-xl border border-slate-200 dark:border-[#1f293d] bg-slate-50/70 dark:bg-[#162032]/40 transition-all">
                                <div class="flex items-center justify-between mb-3">
                                    <div class="flex items-center gap-2">
                                        <span class="w-6 h-6 rounded-lg bg-emerald-100 dark:bg-emerald-950/60 text-[#499a13] dark:text-[#a3e635] flex items-center justify-center text-xs font-bold">
                                            {{ idx + 1 }}
                                        </span>
                                        <span class="text-xs font-bold text-slate-800 dark:text-slate-200">
                                            <template v-if="jadwalTerpisah.length === 1">
                                                Jadwal Pemakaian Ruangan
                                            </template>
                                            <template v-else>
                                                Hari ke-{{ idx + 1 }} <span v-if="idx > 0" class="text-emerald-600 dark:text-emerald-400 font-bold">(dan)</span>
                                            </template>
                                        </span>
                                    </div>
                                    <button 
                                        v-if="jadwalTerpisah.length > 1"
                                        type="button" 
                                        @click="removeSlot(idx)"
                                        class="text-xs text-rose-500 hover:text-rose-700 dark:hover:text-rose-400 flex items-center gap-1 cursor-pointer">
                                        <Trash2 class="w-3.5 h-3.5" />
                                        <span>Hapus Hari</span>
                                    </button>
                                </div>

                                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                    <div>
                                        <label class="block text-[11px] font-semibold text-slate-600 dark:text-slate-400 mb-1">
                                            Tanggal Pemakaian <span class="text-rose-500">*</span>
                                        </label>
                                        <input v-model="slot.tanggal" type="date" required
                                            class="w-full py-2 px-3 rounded-lg border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#111827] text-xs text-slate-800 dark:text-slate-100 outline-none focus:border-[#499a13]" />
                                    </div>
                                    <div>
                                        <label class="block text-[11px] font-semibold text-slate-600 dark:text-slate-400 mb-1">
                                            Jam Mulai <span class="text-rose-500">*</span>
                                        </label>
                                        <input v-model="slot.jam_mulai" type="time" required
                                            class="w-full py-2 px-3 rounded-lg border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#111827] text-xs text-slate-800 dark:text-slate-100 outline-none focus:border-[#499a13]" />
                                    </div>
                                    <div>
                                        <label class="block text-[11px] font-semibold text-slate-600 dark:text-slate-400 mb-1">
                                            Jam Selesai <span class="text-rose-500">*</span>
                                        </label>
                                        <input v-model="slot.jam_selesai" type="time" required
                                            class="w-full py-2 px-3 rounded-lg border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#111827] text-xs text-slate-800 dark:text-slate-100 outline-none focus:border-[#499a13]" />
                                    </div>
                                </div>
                            </div>

                            <!-- Tombol Tambah Hari Pemakaian (dan) -->
                            <button
                                type="button"
                                @click="addSlot"
                                class="w-full py-2.5 px-4 rounded-xl border border-dashed border-emerald-300 dark:border-emerald-700/60 bg-emerald-50/50 dark:bg-emerald-950/20 hover:bg-emerald-50 dark:hover:bg-emerald-950/40 text-[#499a13] dark:text-[#a3e635] text-xs font-bold flex items-center justify-center gap-2 transition cursor-pointer">
                                <Plus class="w-4 h-4" />
                                <span>Tambah Hari Pemakaian (dan)</span>
                            </button>
                        </div>
                    </template>

                    <!-- MODE 2 (RUANGAN BERUNTUN) ATAU PEMINJAMAN BARANG -->
                    <template v-else>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">
                                    {{ isBooking ? 'Tanggal Mulai Pemakaian' : 'Tanggal Pinjam' }} <span class="text-rose-500">*</span>
                                </label>
                                <input v-model="form.tanggal_pinjam" type="date"
                                    class="w-full py-2.5 px-3.5 rounded-xl border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] text-xs text-slate-800 dark:text-slate-100 outline-none focus:border-[#499a13]"
                                    :class="{'border-rose-400': hasConflict}" />
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">
                                    Tanggal Selesai
                                    <template v-if="form.jenis === 'ruangan'">
                                        <span class="text-rose-500">*</span>
                                    </template>
                                    <template v-else>
                                        <span class="text-[11px] font-normal text-slate-400 dark:text-slate-500 ml-1">(Opsional)</span>
                                    </template>
                                </label>
                                <input v-model="form.tanggal_kembali" type="date" :min="form.tanggal_pinjam"
                                    class="w-full py-2.5 px-3.5 rounded-xl border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] text-xs text-slate-800 dark:text-slate-100 outline-none focus:border-[#499a13]"
                                    :class="{'border-rose-400': hasConflict}" />
                                <p v-if="form.jenis === 'ruangan'" class="text-[11px] text-amber-600 dark:text-amber-400 mt-1 font-medium">
                                    Wajib diisi untuk peminjaman beruntun. Jika hanya 1 hari, gunakan mode <strong>Peminjaman Perhari</strong>.
                                </p>
                                <p v-else class="text-[11px] text-slate-400 dark:text-slate-500 mt-1">
                                    Kosongkan jika hanya 1 hari (otomatis sama dengan tanggal pinjam)
                                </p>
                            </div>
                        </div>

                        <!-- WAKTU / JAM (Ruangan - Beruntun) -->
                        <div v-if="form.jenis === 'ruangan'" class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">
                                    Jam Mulai <span class="text-rose-500">*</span>
                                </label>
                                <input v-model="form.jam_mulai" type="time" required
                                    class="w-full py-2.5 px-3.5 rounded-xl border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] text-xs text-slate-800 dark:text-slate-100 outline-none focus:border-[#499a13]"
                                    :class="{'border-rose-400': hasConflict}" />
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">
                                    Jam Selesai <span class="text-rose-500">*</span>
                                </label>
                                <input v-model="form.jam_selesai" type="time" required
                                    class="w-full py-2.5 px-3.5 rounded-xl border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] text-xs text-slate-800 dark:text-slate-100 outline-none focus:border-[#499a13]"
                                    :class="{'border-rose-400': hasConflict}" />
                            </div>
                        </div>
                    </template>
                </div>

                <!-- ALERT BENTROK JADWAL (Clean & Tegas) -->
                <div v-if="hasConflict" class="p-3.5 rounded-xl border border-rose-200 dark:border-rose-900/60 bg-rose-50/80 dark:bg-rose-950/20 text-xs">
                    <div class="flex items-center gap-2 font-bold text-rose-700 dark:text-rose-300 mb-1">
                        <AlertCircle class="w-4 h-4 shrink-0" />
                        <span>Peringatan: Jadwal Bertabrakan</span>
                    </div>
                    <p class="m-0 text-[11px] text-rose-600 dark:text-rose-300 leading-relaxed">
                        {{ conflictInfo.conflicts[0].itemName }} sedang {{ conflictInfo.conflicts[0].tipeLabel }} oleh <strong>{{ conflictInfo.conflicts[0].peminjam }}</strong> pada rentang tanggal <strong>{{ conflictInfo.conflicts[0].periode }}</strong><span v-if="conflictInfo.conflicts[0].conflictNote"> (bertabrakan dengan {{ conflictInfo.conflicts[0].conflictNote }})</span>. Silakan tentukan tanggal atau jam lain.
                    </p>
                </div>

                <!-- CATATAN SISTEM (Aman & Tidak Bentrok) -->
                <div v-else-if="hasOtherSchedules" class="p-3.5 rounded-xl border border-slate-200 dark:border-[#1f293d] bg-slate-50/80 dark:bg-[#162032]/40 text-xs">
                    <div class="flex items-center gap-2 font-bold text-slate-800 dark:text-slate-200 mb-1">
                        <Info class="w-4 h-4 text-[#499a13] shrink-0" />
                        <span>Catatan Sistem</span>
                    </div>
                    <p class="m-0 text-[11px] text-slate-600 dark:text-slate-400 leading-relaxed">
                        Tanggal pilihan Anda aman. Unit ini juga memiliki jadwal lain: <strong>{{ conflictInfo.nonConflicts[0].tipeLabel }} ({{ conflictInfo.nonConflicts[0].periode }})</strong> oleh {{ conflictInfo.nonConflicts[0].peminjam }}.
                    </p>
                </div>

                <!-- 4. KEPERLUAN -->
                <div>
                    <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">
                        Keperluan {{ isBooking ? 'Booking / Kegiatan' : 'Peminjaman / Kegiatan' }} <span class="text-rose-500">*</span>
                    </label>
                    <input v-model="form.keperluan" type="text" placeholder="Masukkan keperluan kegiatan..."
                        class="w-full py-2.5 px-3.5 rounded-xl border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] text-xs text-slate-800 dark:text-slate-100 outline-none focus:border-[#499a13]" />
                </div>

                <!-- 5. FOOTER ACTIONS -->
                <div class="pt-4 border-t border-slate-100 dark:border-[#1f293d] flex items-center justify-end gap-3">
                    <Link :href="isAdminRole ? '/peminjaman' : (userRole === 'guru' ? '/guru/riwayat-peminjaman' : '/riwayat-peminjaman')"
                        class="px-5 py-2.5 rounded-xl border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] text-slate-700 dark:text-slate-300 text-xs font-bold hover:bg-slate-50 dark:hover:bg-[#1e293b] transition-colors no-underline">
                        Batal
                    </Link>
                    <button type="submit" :disabled="form.processing || hasConflict"
                        class="px-6 py-2.5 rounded-xl text-white text-xs font-bold shadow-md transition-colors cursor-pointer flex items-center gap-2"
                        :class="hasConflict 
                            ? 'bg-rose-500 hover:bg-rose-600 opacity-90 cursor-not-allowed' 
                            : 'bg-[#499a13] hover:bg-[#3d8210] shadow-emerald-900/10 disabled:opacity-50'">
                        <span v-if="hasConflict">Jadwal Bertabrakan</span>
                        <span v-else>{{ form.processing ? 'Menyimpan...' : (isBooking ? 'Simpan Booking Jadwal' : (isAdminRole ? 'Proses Peminjaman' : 'Ajukan Peminjaman')) }}</span>
                    </button>
                </div>

            </form>
        </div>

    </AuthenticatedLayout>
</template>
