<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, useForm, router, Link } from '@inertiajs/vue3';
import { ref, computed } from 'vue';
import Modal from '@/Components/Modal.vue';
import SearchableSelect from '@/Components/SearchableSelect.vue';
import SignaturePad from '@/Components/SignaturePad.vue';
import {
    Plus,
    Edit,
    Trash2,
    Search,
    ClipboardList,
    Package,
    CalendarDays,
    PackageOpen,
    TrendingDown,
    Calendar,
    Printer,
    UserCheck,
    FileText,
    Layers,
    Info,
    PenLine,
    PenTool,
    CheckCircle2
} from 'lucide-vue-next';
import { showConfirm } from '@/Utils/alert';
import { useToast } from '@/Composables/useToast';

const { addToast } = useToast();

const props = defineProps({
    pengeluaranProp: { type: Array, default: () => [] },
    barangListProp: { type: Array, default: () => [] },
    gurusProp: { type: Array, default: () => [] },
    totalPengeluaran: { type: Number, default: 0 },
    totalBarangKeluar: { type: Number, default: 0 },
    totalBulanIni: { type: Number, default: 0 },
    filterTahun: { type: [String, Number], default: () => new Date().getFullYear() },
    filterBulan: { type: [String, Number], default: '' },
});

const search = ref('');
const tahun = ref(props.filterTahun);
const bulan = ref(props.filterBulan);

const bulanOptions = [
    { value: '', label: 'Semua Bulan' },
    { value: '1', label: 'Januari' },
    { value: '2', label: 'Februari' },
    { value: '3', label: 'Maret' },
    { value: '4', label: 'April' },
    { value: '5', label: 'Mei' },
    { value: '6', label: 'Juni' },
    { value: '7', label: 'Juli' },
    { value: '8', label: 'Agustus' },
    { value: '9', label: 'September' },
    { value: '10', label: 'Oktober' },
    { value: '11', label: 'November' },
    { value: '12', label: 'Desember' },
];

const applyFilter = () => {
    router.get(route('operator.pengeluaran-bhp.index'), {
        tahun: tahun.value,
        bulan: bulan.value || undefined,
    }, { preserveState: true });
};

const filtered = computed(() => {
    if (!search.value) return props.pengeluaranProp;
    const q = search.value.toLowerCase();
    return props.pengeluaranProp.filter(item =>
        (item.nama_barang || '').toLowerCase().includes(q) ||
        (item.penerima || '').toLowerCase().includes(q) ||
        (item.jabatan_penerima || '').toLowerCase().includes(q) ||
        (item.kode_pengeluaran || '').toLowerCase().includes(q) ||
        (item.keterangan || '').toLowerCase().includes(q) ||
        String(item.no_urut).includes(q)
    );
});

// Modal state
const showModal = ref(false);
const isEditing = ref(false);
const editingId = ref(null);

// Quick TTD Modal state
const showTtdModal = ref(false);
const ttdTargetItem = ref(null);
const ttdValue = ref('');
const isSavingTtd = ref(false);

const openTtdModal = (item) => {
    ttdTargetItem.value = item;
    ttdValue.value = item.ttd_penerima || '';
    showTtdModal.value = true;
};

const closeTtdModal = () => {
    showTtdModal.value = false;
    ttdTargetItem.value = null;
    ttdValue.value = '';
};

const saveQuickTtd = () => {
    if (!ttdTargetItem.value) return;
    isSavingTtd.value = true;
    router.post(route('operator.pengeluaran-bhp.ttd', ttdTargetItem.value.id), {
        ttd_penerima: ttdValue.value
    }, {
        preserveScroll: true,
        onSuccess: () => {
            isSavingTtd.value = false;
            closeTtdModal();
            addToast('Tanda tangan digital penerima berhasil disimpan.', 'success');
        },
        onError: () => {
            isSavingTtd.value = false;
            addToast('Gagal menyimpan tanda tangan digital.', 'error');
        }
    });
};

const form = useForm({
    tanggal_keluar: new Date().toISOString().split('T')[0],
    penerima: '',
    jabatan_penerima: '',
    ttd_penerima: '',
    keterangan: '',
    items: [
        { aset_id: '', jumlah: 1 }
    ],
});

const openCreateModal = () => {
    isEditing.value = false;
    editingId.value = null;
    form.reset();
    form.clearErrors();
    form.tanggal_keluar = new Date().toISOString().split('T')[0];
    form.penerima = '';
    form.jabatan_penerima = '';
    form.ttd_penerima = '';
    form.keterangan = '';
    form.items = [
        { aset_id: '', jumlah: 1 }
    ];
    showModal.value = true;
};

const openEditModal = (item) => {
    isEditing.value = true;
    editingId.value = item.id;
    form.clearErrors();
    form.tanggal_keluar = item.tanggal_keluar;
    form.penerima = item.penerima;
    form.jabatan_penerima = item.jabatan_penerima || 'Guru / Pegawai Sekolah';
    form.ttd_penerima = item.ttd_penerima || '';
    form.keterangan = item.keterangan || '';
    if (item.items_detail && item.items_detail.length > 0) {
        form.items = item.items_detail.map(d => ({ aset_id: d.aset_id, jumlah: d.jumlah }));
    } else {
        form.items = [{ aset_id: item.aset_id, jumlah: item.jumlah }];
    }
    showModal.value = true;
};

const closeModal = () => {
    showModal.value = false;
    form.reset();
    form.clearErrors();
};

// Multi-item Helpers
const addItem = () => {
    form.items.push({ aset_id: '', jumlah: 1 });
};

const removeItem = (index) => {
    if (form.items.length > 1) {
        form.items.splice(index, 1);
    }
};

const getAsetInfo = (asetId) => {
    if (!asetId) return null;
    return props.barangListProp.find(b => b.id === Number(asetId)) || null;
};

// Filter pilihan barang di setiap baris agar tidak duplikat
const getAvailableBarangOptions = (currentIndex) => {
    const selectedIds = form.items
        .map((it, idx) => idx !== currentIndex ? Number(it.aset_id) : null)
        .filter(Boolean);
    const available = props.barangListProp.filter(b => !selectedIds.includes(b.id));
    return available.length > 0 ? available : props.barangListProp;
};

// Tidak membatasi jumlah item/barang yang dapat dikeluarkan dalam satu transaksi
const canAddItem = computed(() => true);

const totalUnitsPlanned = computed(() => {
    return form.items.reduce((sum, item) => sum + (Number(item.jumlah) || 0), 0);
});

// Event ketika nama penerima diubah/dipilih dari Guru
const handlePenerimaChange = (val) => {
    if (val && !form.jabatan_penerima) {
        const foundGuru = props.gurusProp.find(g => g.nama === val);
        if (foundGuru) {
            form.jabatan_penerima = 'Guru / Tenaga Pendidik';
        }
    }
};

const submit = () => {
    if (isEditing.value) {
        form.put(route('operator.pengeluaran-bhp.update', editingId.value), {
            onSuccess: () => {
                closeModal();
                addToast('Data pengeluaran BHP berhasil diperbarui.', 'success');
            },
            onError: (errors) => {
                const firstErr = Object.values(errors)[0] || 'Gagal memperbarui catatan pengeluaran.';
                addToast(firstErr, 'error');
            }
        });
    } else {
        if (!form.penerima || !form.penerima.trim()) {
            addToast('Nama penerima barang (Pihak Kedua) wajib diisi.', 'error');
            return;
        }

        // Validasi duplikat item
        const assetIds = form.items.map(it => it.aset_id).filter(Boolean);
        if (new Set(assetIds).size !== assetIds.length) {
            addToast('Terdapat barang duplikat pada daftar pilihan barang yang dikeluarkan.', 'error');
            return;
        }

        // Validasi form baris barang sebelum kirim
        for (let i = 0; i < form.items.length; i++) {
            const it = form.items[i];
            if (!it.aset_id) {
                addToast(`Silakan pilih barang pada baris ke-${i + 1}.`, 'error');
                return;
            }
            const info = getAsetInfo(it.aset_id);
            if (info && it.jumlah > info.jumlah) {
                addToast(`Jumlah untuk '${info.nama_aset}' melebihi stok yang tersedia (${info.jumlah} ${info.satuan}).`, 'error');
                return;
            }
        }

        form.post(route('operator.pengeluaran-bhp.store'), {
            onSuccess: () => {
                closeModal();
                addToast('Catatan pengeluaran BHP & Berita Acara berhasil disimpan.', 'success');
            },
            onError: (errors) => {
                const firstErr = Object.values(errors)[0] || 'Gagal mencatat pengeluaran. Periksa isian form.';
                addToast(firstErr, 'error');
            }
        });
    }
};

const printingId = ref(null);

const printBast = (id) => {
    printingId.value = id;

    let iframe = document.getElementById('print-bast-frame');
    if (!iframe) {
        iframe = document.createElement('iframe');
        iframe.id = 'print-bast-frame';
        iframe.setAttribute('style', 'position: fixed; right: 0; bottom: 0; width: 210mm; height: 297mm; border: 0; opacity: 0.01; pointer-events: none; z-index: -9999;');
        document.body.appendChild(iframe);
    }

    iframe.onload = () => {
        setTimeout(() => {
            try {
                iframe.contentWindow.focus();
                iframe.contentWindow.print();
            } catch (err) {
                console.error('Gagal mencetak BAST:', err);
            } finally {
                printingId.value = null;
            }
        }, 150);
    };

    iframe.src = `/operator/pengeluaran-bhp/${id}/print?t=${Date.now()}`;
};

const deleteItem = async (id) => {
    const result = await showConfirm({
        title: 'Hapus Catatan Pengeluaran?',
        text: 'Apakah Anda yakin ingin menghapus catatan transaksi ini? Seluruh stok barang dalam transaksi ini akan dikembalikan otomatis.',
        icon: 'warning',
        isDanger: true,
        confirmText: 'Ya, Hapus',
        cancelText: 'Batal'
    });

    if (result.isConfirmed) {
        router.delete(`/operator/pengeluaran-bhp/${id}`, {
            preserveScroll: true,
            onSuccess: () => {
                addToast('Catatan pengeluaran berhasil dihapus dan stok dikembalikan.', 'success');
            },
            onError: (errors) => {
                const firstErr = Object.values(errors)[0] || 'Gagal menghapus catatan pengeluaran.';
                addToast(firstErr, 'error');
            }
        });
    }
};

const formatTanggal = (dateStr) => {
    if (!dateStr) return '-';
    const d = new Date(dateStr);
    return d.toLocaleDateString('id-ID', { day: '2-digit', month: 'long', year: 'numeric' });
};
</script>

<template>
    <Head title="Catatan Pengeluaran Barang Habis Pakai" />

    <AuthenticatedLayout page-title="Catatan Pengeluaran BHP">
        <!-- Header -->
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:24px;flex-wrap:wrap;gap:12px;">
            <div>
                <h2 style="font-size:20px;font-weight:800;color:#0f172a;margin-bottom:2px;">Catatan Pengeluaran Barang Habis Pakai</h2>
                <p style="font-size:13px;color:#64748b;">Kelola pencatatan pengeluaran persediaan BHP, multi-barang, dan cetak Berita Acara (BAST).</p>
            </div>
            <div style="display:flex;align-items:center;gap:10px;">
                <Link href="/operator/pengeluaran-bhp/laporan"
                    style="display:inline-flex;align-items:center;gap:6px;padding:9px 16px;border-radius:10px;background:#fff;border:1.5px solid #e8ecf0;font-size:13px;font-weight:700;color:#334155;text-decoration:none;transition:all 0.15s;"
                    @mouseover="$event.currentTarget.style.borderColor='#499a13';$event.currentTarget.style.color='#499a13'"
                    @mouseleave="$event.currentTarget.style.borderColor='#e8ecf0';$event.currentTarget.style.color='#334155'"
                >
                    <ClipboardList class="w-4 h-4 text-orange-500" stroke-width="2" />
                    Buku Laporan
                </Link>
                <button @click="openCreateModal"
                    style="display:inline-flex;align-items:center;gap:6px;padding:9px 18px;border-radius:10px;background:#499a13;font-size:13px;font-weight:700;color:#fff;text-decoration:none;box-shadow:0 4px 12px rgba(73,154,19,0.25);border:none;cursor:pointer;"
                >
                    <Plus class="w-4 h-4" stroke-width="2.5" />
                    Tambah Catatan
                </button>
            </div>
        </div>

        <!-- Stats Strip -->
        <div class="grid grid-cols-1 md:grid-cols-3" style="gap:12px;margin-bottom:20px;">
            <div style="background:#fff;border-radius:12px;padding:14px 16px;border:1px solid #f1f5f9;box-shadow:0 1px 4px rgba(0,0,0,0.04);">
                <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:8px;">
                    <p style="font-size:11px;color:#94a3b8;font-weight:600;text-transform:uppercase;letter-spacing:0.5px;">Total Transaksi</p>
                    <ClipboardList class="w-4 h-4 text-emerald-500" />
                </div>
                <p style="font-size:20px;font-weight:800;color:#0f172a;margin-bottom:2px;">{{ totalPengeluaran }}</p>
                <p style="font-size:11px;color:#94a3b8;">transaksi pengeluaran</p>
            </div>
            <div style="background:#fff;border-radius:12px;padding:14px 16px;border:1px solid #f1f5f9;box-shadow:0 1px 4px rgba(0,0,0,0.04);">
                <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:8px;">
                    <p style="font-size:11px;color:#94a3b8;font-weight:600;text-transform:uppercase;letter-spacing:0.5px;">Total Barang Keluar</p>
                    <TrendingDown class="w-4 h-4 text-blue-500" />
                </div>
                <p style="font-size:20px;font-weight:800;color:#1d4ed8;margin-bottom:2px;">{{ totalBarangKeluar }}</p>
                <p style="font-size:11px;color:#94a3b8;">unit/item keluar</p>
            </div>
            <div style="background:#fff;border-radius:12px;padding:14px 16px;border:1px solid #f1f5f9;box-shadow:0 1px 4px rgba(0,0,0,0.04);">
                <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:8px;">
                    <p style="font-size:11px;color:#94a3b8;font-weight:600;text-transform:uppercase;letter-spacing:0.5px;">Bulan Ini</p>
                    <CalendarDays class="w-4 h-4 text-orange-500" />
                </div>
                <p style="font-size:20px;font-weight:800;color:#ea580c;margin-bottom:2px;">{{ totalBulanIni }}</p>
                <p style="font-size:11px;color:#94a3b8;">transaksi bulan ini</p>
            </div>
        </div>

        <!-- Table Card -->
        <div style="background:#fff;border-radius:16px;border:1px solid #e8ecf0;box-shadow:0 2px 8px rgba(0,0,0,0.04);overflow:hidden;">
            <!-- Filters -->
            <div style="padding:16px 20px;border-bottom:1px solid #f1f5f9;display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;">
                <div style="position:relative;flex:1;min-width:220px;">
                    <Search style="position:absolute;left:14px;top:50%;transform:translateY(-50%);color:#94a3b8;width:18px;height:18px;" />
                    <input v-model="search" type="text" placeholder="Cari nama barang, penerima, kode BAST, keterangan..."
                        style="width:100%;padding:10px 14px 10px 40px;border-radius:10px;border:1.5px solid #e8ecf0;font-size:13px;color:#334155;outline:none;background:#f8fafc;box-sizing:border-box;"
                    />
                </div>
                <div style="display:flex;align-items:center;gap:10px;">
                    <input
                        type="number"
                        v-model="tahun"
                        placeholder="Tahun..."
                        style="width:100px;padding:9px 12px;border-radius:9px;border:1.5px solid #e8ecf0;font-size:13px;color:#334155;outline:none;box-sizing:border-box;transition:border-color 0.15s;"
                        @change="applyFilter"
                    />
                    <select
                        v-model="bulan"
                        style="padding:9px 12px;border-radius:9px;border:1.5px solid #e8ecf0;font-size:13px;color:#334155;outline:none;background:#fff;cursor:pointer;box-sizing:border-box;transition:border-color 0.15s;"
                        @change="applyFilter"
                    >
                        <option v-for="opt in bulanOptions" :key="opt.value" :value="opt.value">{{ opt.label }}</option>
                    </select>
                </div>
            </div>

            <!-- Table -->
            <div style="overflow-x:auto;">
                <table style="width:100%;border-collapse:collapse;font-size:13px;">
                    <thead>
                        <tr style="background:#f8fafc;border-bottom:1.5px solid #f1f5f9;">
                            <th style="padding:12px 16px;text-align:center;font-size:11px;font-weight:700;color:#64748b;letter-spacing:0.5px;text-transform:uppercase;width:50px;">NO</th>
                            <th style="padding:12px 16px;text-align:left;font-size:11px;font-weight:700;color:#64748b;letter-spacing:0.5px;text-transform:uppercase;white-space:nowrap;">KODE / TGL</th>
                            <th style="padding:12px 16px;text-align:left;font-size:11px;font-weight:700;color:#64748b;letter-spacing:0.5px;text-transform:uppercase;">NAMA BARANG</th>
                            <th style="padding:12px 16px;text-align:center;font-size:11px;font-weight:700;color:#64748b;letter-spacing:0.5px;text-transform:uppercase;white-space:nowrap;">JUMLAH KELUAR</th>
                            <th style="padding:12px 16px;text-align:left;font-size:11px;font-weight:700;color:#64748b;letter-spacing:0.5px;text-transform:uppercase;">PENERIMA (PIHAK KEDUA)</th>
                            <th style="padding:12px 16px;text-align:left;font-size:11px;font-weight:700;color:#64748b;letter-spacing:0.5px;text-transform:uppercase;">KETERANGAN</th>
                            <th style="padding:12px 16px;text-align:center;font-size:11px;font-weight:700;color:#64748b;letter-spacing:0.5px;text-transform:uppercase;width:120px;">AKSI</th>
                        </tr>
                    </thead>
                    <tbody>
                        <template v-if="filtered.length === 0">
                            <tr>
                                <td colspan="7" style="padding:60px 20px;text-align:center;">
                                    <div style="display:flex;flex-direction:column;align-items:center;justify-content:center;color:#94a3b8;">
                                        <PackageOpen class="w-12 h-12 text-slate-300 mb-3" stroke-width="1.5" />
                                        <p style="color:#64748b;font-weight:700;font-size:14px;margin-bottom:4px;">Data tidak ditemukan</p>
                                        <p style="font-size:13px;">Belum ada catatan pengeluaran barang habis pakai.</p>
                                    </div>
                                </td>
                            </tr>
                        </template>
                        <tr v-for="item in filtered" :key="item.id" style="border-bottom:1px solid #f8fafc;transition:background 0.1s;" class="hover:bg-slate-50">
                            <td style="padding:13px 16px;text-align:center;color:#64748b;font-size:12px;font-weight:700;">
                                <span style="display:inline-flex;align-items:center;justify-content:center;width:28px;height:28px;border-radius:7px;background:#f1f5f9;font-size:12px;font-weight:700;color:#475569;">
                                    {{ item.no_urut }}
                                </span>
                            </td>
                            <td style="padding:13px 16px;white-space:nowrap;">
                                <span class="inline-block px-2 py-0.5 rounded text-[11px] font-mono font-bold bg-slate-100 text-slate-700 mb-1">
                                    {{ item.kode_pengeluaran }}
                                </span>
                                <div style="display:flex;align-items:center;gap:6px;color:#475569;font-size:12px;">
                                    <Calendar class="w-3.5 h-3.5 text-slate-400" />
                                    {{ formatTanggal(item.tanggal_keluar) }}
                                </div>
                            </td>
                            <td style="padding:13px 16px;">
                                <div class="flex items-center gap-2">
                                    <p style="font-size:13px;font-weight:700;color:#0f172a;margin:0;">{{ item.nama_barang }}</p>
                                    <span v-if="item.total_item_count > 1" class="inline-flex items-center px-2 py-0.5 rounded-full text-[10.5px] font-bold bg-emerald-50 text-[#499a13] border border-emerald-200">
                                        {{ item.total_item_count }} Jenis Barang
                                    </span>
                                </div>
                                <p style="font-size:11px;color:#64748b;margin:0;">{{ item.kode_barang }}</p>
                                <!-- Detail item kecil jika multi-item -->
                                <div v-if="item.items_detail && item.items_detail.length > 1" class="mt-1 flex flex-wrap gap-1">
                                    <span 
                                        v-for="sub in item.items_detail" 
                                        :key="sub.id"
                                        class="inline-flex items-center text-[10px] bg-slate-50 border border-slate-200/80 rounded px-1.5 py-0.5 text-slate-600"
                                    >
                                        {{ sub.nama_barang }} ({{ sub.jumlah }} {{ sub.satuan }})
                                    </span>
                                </div>
                            </td>
                            <td style="padding:13px 16px;text-align:center;white-space:nowrap;">
                                <span style="font-size:13px;font-weight:700;color:#d97706;" class="text-amber-600 dark:text-amber-400 font-bold text-[13px]">
                                    {{ item.jumlah }} {{ item.satuan }}
                                </span>
                            </td>
                            <td style="padding:13px 16px;">
                                <div class="font-bold text-slate-800 text-[13px]">{{ item.penerima }}</div>
                                <div class="text-[11px] text-slate-500">{{ item.jabatan_penerima || 'Guru / Pegawai Sekolah' }}</div>
                                <!-- Status Tanda Tangan Langsung -->
                                <div class="mt-1.5 flex items-center gap-1.5">
                                    <button
                                        v-if="item.ttd_penerima"
                                        type="button"
                                        @click="openTtdModal(item)"
                                        title="Lihat / Ubah Tanda Tangan Digital"
                                        class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10.5px] font-bold bg-emerald-50 text-emerald-700 hover:bg-emerald-100 border border-emerald-200 transition-colors cursor-pointer"
                                    >
                                        <CheckCircle2 class="w-3 h-3 text-emerald-600" />
                                        <span>Sudah TTD</span>
                                    </button>
                                    <button
                                        v-else
                                        type="button"
                                        @click="openTtdModal(item)"
                                        title="Buka Kanvas TTD Langsung untuk Penerima Ini"
                                        class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10.5px] font-bold bg-amber-50 text-amber-700 hover:bg-amber-100 border border-amber-200 transition-colors cursor-pointer"
                                    >
                                        <PenTool class="w-3 h-3 text-amber-600" />
                                        <span>Belum TTD</span>
                                    </button>
                                </div>
                            </td>
                            <td style="padding:13px 16px;color:#64748b;font-size:12px;max-width:200px;">
                                <span style="display:block;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">{{ item.keterangan || '-' }}</span>
                            </td>
                            <td style="padding:13px 16px;text-align:center;">
                                <div style="display:flex;align-items:center;justify-content:center;gap:6px;">
                                    <!-- Tombol TTD Langsung -->
                                    <button 
                                        type="button"
                                        @click="openTtdModal(item)" 
                                        :title="item.ttd_penerima ? 'Ubah TTD Penerima' : 'Tanda Tangan Langsung'"
                                        class="w-7 h-7 rounded-md flex items-center justify-center cursor-pointer border-0 bg-violet-50 text-violet-600 hover:bg-violet-100 transition-colors"
                                    >
                                        <PenLine class="w-4 h-4" />
                                    </button>
                                    <!-- Tombol Cetak BAST (Langsung Print Preview Tanpa Buka Tab Baru) -->
                                    <button 
                                        type="button"
                                        @click="printBast(item.id)" 
                                        :disabled="printingId === item.id"
                                        title="Cetak Berita Acara (BAST)"
                                        class="w-7 h-7 rounded-md flex items-center justify-center cursor-pointer border-0 bg-emerald-50 text-[#499a13] hover:bg-emerald-100 transition-colors disabled:opacity-50"
                                    >
                                        <svg v-if="printingId === item.id" class="animate-spin w-3.5 h-3.5 text-[#499a13]" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path></svg>
                                        <Printer v-else class="w-4 h-4" />
                                    </button>
                                    <!-- Tombol Edit -->
                                    <button 
                                        @click="openEditModal(item)" 
                                        title="Edit Penerima / Keterangan"
                                        class="w-7 h-7 rounded-md flex items-center justify-center cursor-pointer border-0 bg-blue-50 text-blue-600 hover:bg-blue-100 transition-colors"
                                    >
                                        <Edit class="w-4 h-4" />
                                    </button>
                                    <!-- Tombol Hapus -->
                                    <button 
                                        @click="deleteItem(item.id)" 
                                        title="Hapus Transaksi & Kembalikan Stok"
                                        class="w-7 h-7 rounded-md flex items-center justify-center cursor-pointer border-0 bg-rose-50 text-rose-600 hover:bg-rose-100 transition-colors"
                                    >
                                        <Trash2 class="w-4 h-4" />
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Footer -->
            <div style="padding:16px 20px;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;border-top:1px solid #f1f5f9;">
                <p style="font-size:12px;color:#64748b;">
                    Menampilkan <span style="font-weight:700;color:#0f172a;">{{ filtered.length }}</span> transaksi pengeluaran
                </p>
            </div>
        </div>

        <!-- Form Modal (Support Multi-Item + Dropdown Guru allow-custom + BAST) -->
        <Modal :show="showModal" @close="closeModal" maxWidth="3xl">
            <!-- Modal Header -->
            <div style="padding:20px 24px;border-bottom:1px solid #f1f5f9;display:flex;align-items:center;justify-content:space-between;background:#fff;">
                <div style="display:flex;align-items:center;gap:12px;">
                    <div style="width:38px;height:38px;border-radius:10px;background:#f3fbee;display:flex;align-items:center;justify-content:center;">
                        <Package style="width:20px;height:20px;color:#499a13;" />
                    </div>
                    <div>
                        <h2 style="font-size:17px;font-weight:800;color:#0f172a;margin:0;">
                            {{ isEditing ? 'Edit Catatan Pengeluaran' : 'Tambah Catatan Pengeluaran & BAST' }}
                        </h2>
                        <p style="font-size:12px;color:#64748b;margin:0;">
                            {{ isEditing ? 'Perbarui informasi penerima atau keterangan transaksi' : 'Catat pengeluaran barang habis pakai (bisa lebih dari 1 barang) dan buat Berita Acara' }}
                        </p>
                    </div>
                </div>
                <button
                    type="button"
                    @click="closeModal"
                    style="width:32px;height:32px;border-radius:8px;border:1.5px solid #e8ecf0;background:#fff;display:flex;align-items:center;justify-content:center;color:#64748b;cursor:pointer;transition:all 0.15s;"
                    @mouseover="$event.currentTarget.style.borderColor='#cbd5e1';$event.currentTarget.style.color='#0f172a'"
                    @mouseleave="$event.currentTarget.style.borderColor='#e8ecf0';$event.currentTarget.style.color='#64748b'"
                >
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <!-- Form Content -->
            <form @submit.prevent="submit">
                <div style="padding:24px;max-height:calc(85vh - 145px);overflow-y:auto;display:flex;flex-direction:column;gap:18px;background:#f8fafc;">

                    <!-- SECTION 1: INFORMASI TANGGAL & PENERIMA (PIHAK KEDUA) -->
                    <div style="background:#fff;border-radius:14px;border:1px solid #e8ecf0;padding:18px;box-shadow:0 1px 3px rgba(0,0,0,0.03);">
                        <div style="display:flex;align-items:center;gap:8px;margin-bottom:14px;padding-bottom:10px;border-bottom:1px solid #f1f5f9;">
                            <div style="width:26px;height:26px;border-radius:7px;background:#f3fbee;display:flex;align-items:center;justify-content:center;">
                                <UserCheck class="w-4 h-4 text-[#499a13]" />
                            </div>
                            <div>
                                <h4 style="font-size:13px;font-weight:700;color:#1e293b;margin:0;">Penerima & Waktu Penyerahan (BAST)</h4>
                                <p style="font-size:11px;color:#94a3b8;margin:0;">Informasi Pihak Kedua yang menerima barang habis pakai</p>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-3" style="gap:14px;">
                            <!-- Tanggal Keluar -->
                            <div v-if="!isEditing">
                                <label style="display:block;font-size:12px;font-weight:700;color:#374151;margin-bottom:6px;">
                                    Tanggal Keluar <span style="color:#f43f5e;">*</span>
                                </label>
                                <input
                                    v-model="form.tanggal_keluar"
                                    type="date"
                                    required
                                    style="width:100%;padding:9px 12px;border-radius:10px;border:1.5px solid;font-size:13px;color:#0f172a;outline:none;background:#fff;box-sizing:border-box;transition:all 0.15s;"
                                    :style="`border-color:${form.errors.tanggal_keluar ? '#f43f5e' : '#e8ecf0'};`"
                                />
                                <p v-if="form.errors.tanggal_keluar" style="font-size:11px;color:#f43f5e;margin-top:4px;">{{ form.errors.tanggal_keluar }}</p>
                            </div>

                            <!-- Nama Penerima (SearchableSelect dari Data Guru + Allow Custom) -->
                            <div :class="isEditing ? 'md:col-span-2' : 'md:col-span-1'">
                                <label style="display:block;font-size:12px;font-weight:700;color:#374151;margin-bottom:6px;">
                                    Nama Penerima <span style="color:#f43f5e;">*</span>
                                </label>
                                <SearchableSelect
                                    v-model="form.penerima"
                                    :options="gurusProp"
                                    label-key="nama"
                                    value-key="nama"
                                    sublabel-key="nip"
                                    placeholder="Pilih nama guru atau ketik manual..."
                                    search-placeholder="Ketik nama guru atau input nama baru..."
                                    :allow-custom="true"
                                    :error="form.errors.penerima"
                                    @change="handlePenerimaChange"
                                />
                                <p v-if="form.errors.penerima" style="font-size:11px;color:#f43f5e;margin-top:4px;">{{ form.errors.penerima }}</p>
                            </div>

                            <!-- Jabatan / Status Penerima -->
                            <div>
                                <label style="display:block;font-size:12px;font-weight:700;color:#374151;margin-bottom:6px;">
                                    Jabatan / Status Penerima
                                </label>
                                <input
                                    v-model="form.jabatan_penerima"
                                    type="text"
                                    placeholder="Contoh: Guru / Tenaga Pendidik"
                                    style="width:100%;padding:9px 12px;border-radius:10px;border:1.5px solid;font-size:13px;color:#0f172a;outline:none;background:#fff;box-sizing:border-box;transition:all 0.15s;"
                                    :style="`border-color:${form.errors.jabatan_penerima ? '#f43f5e' : '#e8ecf0'};`"
                                />
                                <p v-if="form.errors.jabatan_penerima" style="font-size:11px;color:#f43f5e;margin-top:4px;">{{ form.errors.jabatan_penerima }}</p>
                            </div>
                        </div>
                    </div>

                    <!-- SECTION 2: DAFTAR BARANG YANG DIKELUARKAN (MULTI-BARANG) -->
                    <div v-if="!isEditing" style="background:#fff;border-radius:14px;border:1px solid #e8ecf0;padding:18px;box-shadow:0 1px 3px rgba(0,0,0,0.03);">
                        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:14px;padding-bottom:10px;border-bottom:1px solid #f1f5f9;flex-wrap:wrap;gap:8px;">
                            <div style="display:flex;align-items:center;gap:8px;">
                                <div style="width:26px;height:26px;border-radius:7px;background:#f3fbee;display:flex;align-items:center;justify-content:center;">
                                    <Layers class="w-4 h-4 text-[#499a13]" />
                                </div>
                                <div>
                                    <h4 style="font-size:13px;font-weight:700;color:#1e293b;margin:0;">
                                        Daftar Barang yang Dikeluarkan
                                    </h4>
                                    <p style="font-size:11px;color:#94a3b8;margin:0;">
                                        Pilih satu atau beberapa jenis barang habis pakai yang diserahkan
                                    </p>
                                </div>
                            </div>
                            <button
                                type="button"
                                @click="addItem"
                                :disabled="!canAddItem"
                                style="display:inline-flex;align-items:center;gap:6px;padding:6px 12px;border-radius:8px;border:1.5px solid #499a13;background:#f3fbee;font-size:12px;font-weight:700;color:#499a13;cursor:pointer;transition:all 0.15s;"
                                :style="!canAddItem ? 'opacity:0.4;cursor:not-allowed;' : ''"
                            >
                                <Plus class="w-3.5 h-3.5" />
                                <span>+ Tambah Barang</span>
                            </button>
                        </div>

                        <!-- Baris-Baris Item Barang -->
                        <div class="space-y-3">
                            <div
                                v-for="(item, index) in form.items"
                                :key="index"
                                class="p-3 rounded-xl border border-slate-200/90 bg-slate-50/70 space-y-3 sm:space-y-0 sm:flex sm:items-end sm:gap-3"
                            >
                                <!-- No Urut Row -->
                                <div class="hidden sm:flex items-center justify-center w-7 h-9 rounded-lg bg-white border border-slate-200 text-xs font-bold text-slate-500 shrink-0">
                                    {{ index + 1 }}
                                </div>

                                <!-- Pilih Barang -->
                                <div class="flex-1 min-w-0">
                                    <div class="flex items-center justify-between mb-1.5">
                                        <label class="block text-xs font-bold text-slate-700">
                                            Nama Barang Persediaan <span class="text-rose-500">*</span>
                                        </label>
                                        <span v-if="getAsetInfo(item.aset_id)" class="text-[11px] font-semibold text-emerald-700 bg-emerald-50 px-2 py-0.5 rounded border border-emerald-200">
                                            Sisa Stok: {{ getAsetInfo(item.aset_id).jumlah }} {{ getAsetInfo(item.aset_id).satuan }}
                                        </span>
                                    </div>
                                    <select
                                        v-model="item.aset_id"
                                        required
                                        style="width:100%;padding:9px 12px;border-radius:10px;border:1.5px solid #e8ecf0;font-size:13px;color:#0f172a;outline:none;background:#fff;cursor:pointer;box-sizing:border-box;"
                                        @change="item.jumlah = 1"
                                    >
                                        <option value="" disabled>-- Pilih Barang Habis Pakai --</option>
                                        <option
                                            v-for="barang in getAvailableBarangOptions(index)"
                                            :key="barang.id"
                                            :value="barang.id"
                                            :disabled="barang.jumlah <= 0"
                                        >
                                            {{ barang.nama_aset }} (Stok: {{ barang.jumlah }} {{ barang.satuan }}{{ barang.jumlah <= 0 ? ' - Habis' : '' }}{{ barang.satuan_kemasan && barang.isi_per_kemasan > 1 ? ` | ${barang.satuan_kemasan} @ ${barang.isi_per_kemasan} ${barang.satuan}` : '' }})
                                        </option>
                                    </select>
                                </div>

                                <!-- Jumlah Dikeluarkan -->
                                <div class="w-full sm:w-36 shrink-0">
                                    <div class="flex items-center justify-between mb-1.5">
                                        <label class="text-xs font-bold text-slate-700">
                                            Jumlah ({{ getAsetInfo(item.aset_id)?.satuan || 'Satuan' }}) <span class="text-rose-500">*</span>
                                        </label>
                                    </div>
                                    <input
                                        v-model.number="item.jumlah"
                                        type="number"
                                        min="1"
                                        :max="getAsetInfo(item.aset_id)?.jumlah || 99999"
                                        required
                                        placeholder="1"
                                        style="width:100%;padding:9px 12px;border-radius:10px;border:1.5px solid #e8ecf0;font-size:13px;color:#0f172a;outline:none;background:#fff;box-sizing:border-box;"
                                    />
                                </div>

                                <!-- Tombol Hapus Baris -->
                                <div class="flex justify-end sm:block shrink-0">
                                    <button
                                        type="button"
                                        @click="removeItem(index)"
                                        :disabled="form.items.length === 1"
                                        title="Hapus baris barang ini"
                                        class="w-9 h-9 rounded-xl border border-rose-200 bg-white hover:bg-rose-50 text-rose-500 flex items-center justify-center transition cursor-pointer disabled:opacity-30 disabled:cursor-not-allowed shadow-2xs"
                                    >
                                        <Trash2 class="w-4 h-4" />
                                    </button>
                                </div>
                            </div>

                            <p v-if="form.errors.items" class="text-[11px] text-rose-500 mt-1 m-0">{{ form.errors.items }}</p>
                        </div>

                        <!-- Ringkasan Item Baris -->
                        <div class="mt-3 p-2.5 rounded-lg bg-emerald-50/60 border border-emerald-100 flex items-center justify-between text-xs text-emerald-800">
                            <span class="font-medium">Total barang dipilih: <strong>{{ form.items.filter(i => i.aset_id).length }} jenis</strong></span>
                            <span class="font-bold">Total kuantitas keluar: {{ totalUnitsPlanned }} unit/item</span>
                        </div>
                    </div>

                    <!-- State saat Mode Edit -->
                    <div v-else style="background:#fff;border-radius:14px;border:1px solid #e8ecf0;padding:18px;box-shadow:0 1px 3px rgba(0,0,0,0.03);">
                        <div class="flex items-center gap-2 text-xs text-slate-600 mb-2">
                            <Info class="w-4 h-4 text-blue-500" />
                            <span>Pada mode edit, Anda dapat memperbarui nama penerima, jabatan, serta catatan keterangan. Untuk perubahan barang atau jumlah, hapus catatan transaksi dan input kembali agar stok persediaan terhitung akurat.</span>
                        </div>
                    </div>

                    <!-- SECTION 3: KETERANGAN / KEPERLUAN -->
                    <div style="background:#fff;border-radius:14px;border:1px solid #e8ecf0;padding:18px;box-shadow:0 1px 3px rgba(0,0,0,0.03);">
                        <div style="display:flex;align-items:center;gap:8px;margin-bottom:12px;padding-bottom:8px;border-bottom:1px solid #f1f5f9;">
                            <div style="width:26px;height:26px;border-radius:7px;background:#f3fbee;display:flex;align-items:center;justify-content:center;">
                                <FileText class="w-4 h-4 text-[#499a13]" />
                            </div>
                            <div>
                                <h4 style="font-size:13px;font-weight:700;color:#1e293b;margin:0;">Keperluan & Catatan BAST</h4>
                                <p style="font-size:11px;color:#94a3b8;margin:0;">Keterangan peruntukan barang yang akan tertera pada Berita Acara</p>
                            </div>
                        </div>

                        <div>
                            <textarea
                                v-model="form.keterangan"
                                rows="3"
                                placeholder="Contoh: Keperluan Penilaian Akhir Semester / Ujian Sekolah / Pembelajaran di Ruang Guru..."
                                style="width:100%;padding:10px 14px;border-radius:10px;border:1.5px solid #e8ecf0;font-size:13px;color:#0f172a;outline:none;background:#fff;box-sizing:border-box;resize:vertical;transition:all 0.15s;font-family:inherit;"
                            ></textarea>
                            <p v-if="form.errors.keterangan" style="font-size:11px;color:#f43f5e;margin-top:4px;">{{ form.errors.keterangan }}</p>
                        </div>
                    </div>
                    <!-- SECTION 4: TANDA TANGAN PENERIMA (LANGSUNG) -->
                    <div style="background:#fff;border-radius:14px;border:1px solid #e8ecf0;padding:18px;box-shadow:0 1px 3px rgba(0,0,0,0.03);">
                        <div style="display:flex;align-items:center;gap:8px;margin-bottom:12px;padding-bottom:10px;border-bottom:1px solid #f1f5f9;">
                            <div style="width:26px;height:26px;border-radius:7px;background:#f3fbee;display:flex;align-items:center;justify-content:center;">
                                <PenTool class="w-4 h-4 text-[#499a13]" />
                            </div>
                            <div>
                                <h4 style="font-size:13px;font-weight:700;color:#1e293b;margin:0;">Tanda Tangan Penerima (Langsung)</h4>
                                <p style="font-size:11px;color:#94a3b8;margin:0;">Penerima ({{ form.penerima || 'Pihak Kedua' }}) dapat langsung menandatangani di layar ini</p>
                            </div>
                        </div>

                        <SignaturePad
                            v-model="form.ttd_penerima"
                            :height="135"
                            placeholder="Tanda tangani di sini menggunakan jari, stylus, atau kursor mouse..."
                        />
                    </div>
                </div>

                <!-- Modal Footer -->
                <div style="padding:16px 24px;background:#fff;border-top:1px solid #f1f5f9;display:flex;justify-content:flex-end;align-items:center;gap:10px;">
                    <button
                        type="button"
                        @click="closeModal"
                        style="padding:10px 20px;border-radius:10px;border:1.5px solid #e8ecf0;background:#fff;font-size:13px;font-weight:600;color:#64748b;cursor:pointer;transition:all 0.15s;"
                        @mouseover="$event.currentTarget.style.borderColor='#cbd5e1'"
                        @mouseleave="$event.currentTarget.style.borderColor='#e8ecf0'"
                    >
                        Batal
                    </button>
                    <button
                        type="submit"
                        :disabled="form.processing"
                        style="padding:10px 24px;border-radius:10px;border:none;background:#499a13;font-size:13px;font-weight:700;color:#fff;cursor:pointer;box-shadow:0 4px 14px rgba(73,154,19,0.25);display:inline-flex;align-items:center;gap:8px;transition:opacity 0.15s;"
                        :style="form.processing ? 'opacity:0.7;cursor:not-allowed;' : ''"
                    >
                        <svg v-if="form.processing" class="animate-spin" xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path></svg>
                        <svg v-else xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" /></svg>
                        {{ isEditing ? 'Perbarui Data' : 'Simpan Data & Terbitkan BAST' }}
                    </button>
                </div>
            </form>
        </Modal>

        <!-- MODAL CEPAT: TANDA TANGAN DIGITAL PENERIMA -->
        <Modal :show="showTtdModal" @close="closeTtdModal" max-width="md">
            <div style="padding:18px 24px;border-bottom:1px solid #f1f5f9;display:flex;align-items:center;justify-content:space-between;background:#fff;">
                <div style="display:flex;align-items:center;gap:10px;">
                    <div style="width:36px;height:36px;border-radius:10px;background:#f3fbee;display:flex;align-items:center;justify-content:center;">
                        <PenTool class="w-5 h-5 text-[#499a13]" />
                    </div>
                    <div>
                        <h3 style="font-size:15px;font-weight:800;color:#0f172a;margin:0;">Tanda Tangan Digital Penerima</h3>
                        <p style="font-size:12px;color:#64748b;margin:0;">Serah Terima Barang Habis Pakai</p>
                    </div>
                </div>
                <button @click="closeTtdModal" style="background:none;border:none;color:#94a3b8;cursor:pointer;padding:4px;border-radius:6px;" class="hover:bg-slate-100 hover:text-slate-600 transition">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" /></svg>
                </button>
            </div>

            <div style="padding:20px 24px;background:#f8fafc;" v-if="ttdTargetItem">
                <!-- Info Ringkas Penerima & Transaksi -->
                <div class="mb-3.5 p-3 rounded-xl bg-white border border-slate-200/90 text-xs text-slate-700 space-y-1.5 shadow-2xs">
                    <div class="flex items-center justify-between">
                        <span class="text-slate-500">Nama Penerima:</span>
                        <strong class="text-slate-900 text-[13px]">{{ ttdTargetItem.penerima }}</strong>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-slate-500">Jabatan / Status:</span>
                        <span>{{ ttdTargetItem.jabatan_penerima || 'Guru / Pegawai Sekolah' }}</span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-slate-500">No. BAST / Kode:</span>
                        <span class="font-mono font-bold text-slate-800">{{ ttdTargetItem.kode_pengeluaran }}</span>
                    </div>
                    <div class="flex items-center justify-between pt-1.5 border-t border-slate-100">
                        <span class="text-slate-500">Barang Diterima:</span>
                        <span class="font-semibold text-emerald-700 truncate max-w-[210px]">{{ ttdTargetItem.nama_barang }} ({{ ttdTargetItem.jumlah }} {{ ttdTargetItem.satuan }})</span>
                    </div>
                </div>

                <!-- Canvas Signature Pad -->
                <SignaturePad
                    v-model="ttdValue"
                    :height="160"
                    placeholder="Tanda tangani di sini (Layar Sentuh / Stylus / Mouse)..."
                />
            </div>

            <div style="padding:14px 24px;background:#fff;border-top:1px solid #f1f5f9;display:flex;justify-content:flex-end;align-items:center;gap:10px;">
                <button
                    type="button"
                    @click="closeTtdModal"
                    style="padding:9px 18px;border-radius:10px;border:1.5px solid #e8ecf0;background:#fff;font-size:13px;font-weight:600;color:#64748b;cursor:pointer;transition:all 0.15s;"
                >
                    Batal
                </button>
                <button
                    type="button"
                    @click="saveQuickTtd"
                    :disabled="isSavingTtd"
                    style="padding:9px 20px;border-radius:10px;border:none;background:#499a13;font-size:13px;font-weight:700;color:#fff;cursor:pointer;box-shadow:0 4px 14px rgba(73,154,19,0.25);display:inline-flex;align-items:center;gap:8px;transition:opacity 0.15s;"
                    :style="isSavingTtd ? 'opacity:0.7;cursor:not-allowed;' : ''"
                >
                    <svg v-if="isSavingTtd" class="animate-spin" xmlns="http://www.w3.org/2000/svg" width="15" height="15" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path></svg>
                    <PenLine v-else class="w-4 h-4" />
                    Simpan Tanda Tangan
                </button>
            </div>
        </Modal>
    </AuthenticatedLayout>
</template>
