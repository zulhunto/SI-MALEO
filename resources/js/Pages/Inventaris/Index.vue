<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { ref, computed, watch } from 'vue';
import FilterDropdown from '@/Components/FilterDropdown.vue';
import ConfirmModal from '@/Components/ConfirmModal.vue';
import RestockBhpModal from '@/Components/RestockBhpModal.vue';
import TambahUnitModal from '@/Components/TambahUnitModal.vue';
import { showSuccess } from '@/Utils/alert';
import QRCode from 'qrcode';
import { 
    Search, Plus, Eye, Edit, Printer, Trash2, Box, FileText, FileSpreadsheet, 
    ChevronLeft, ChevronRight, X, MapPin, Download, Layers, List, ChevronDown, ChevronUp,
    CheckCircle2, AlertTriangle, AlertCircle, XCircle, Package, Coins, PackagePlus
} from 'lucide-vue-next';

const page = usePage();
const role = computed(() => page.props.auth.user?.role ?? 'user');
const isProgramKeahlian = computed(() => role.value === 'kaprog');

const urlParams = typeof window !== 'undefined' ? new URLSearchParams(window.location.search) : null;
const initialTampilan = urlParams?.get('tampilan') || 'nama';
const initialKodeBarang = urlParams?.get('kode_barang') || '';

const search = ref('');
const filterState = ref({
    kategori: urlParams?.get('kategori') || '',
    tahun: urlParams?.get('tahun') || '',
    jenis: '',
    kondisi: urlParams?.get('kondisi') || '',
    kode_barang: initialKodeBarang,
});
const printModalAsset = ref(null);
const printModalQrUrl = ref('');

const showRestockModal = ref(false);
const restockAsset = ref(null);

const openRestockModal = (asset) => {
    restockAsset.value = asset;
    showRestockModal.value = true;
};

const handleRestockSuccess = () => {
    showSuccess('Stok persediaan berhasil ditambahkan dan tercatat dalam riwayat.');
};

const showTambahUnitModal = ref(false);
const tambahUnitAsset = ref(null);

const openTambahUnitModal = (asset) => {
    tambahUnitAsset.value = asset;
    showTambahUnitModal.value = true;
};

const handleTambahUnitSuccess = () => {
    showSuccess('Unit baru berhasil ditambahkan dengan nomor register otomatis.');
};

const props = defineProps({
    assetsProp: {
        type: Array,
        default: () => []
    },
    jenisAset: {
        type: String,
        default: 'Modal'
    },
    ruanganList: {
        type: Array,
        default: () => []
    }
});

const pageTitle = computed(() => props.jenisAset === 'Barang Habis Pakai' ? 'Inventaris Barang Habis Pakai' : 'Inventaris Aset Modal');
const moduleSlug = computed(() => props.jenisAset === 'Barang Habis Pakai' ? 'habis-pakai' : 'modal');
const listUrl = computed(() => `/inventaris/${moduleSlug.value}`);
const createUrl = computed(() => `/inventaris/create?jenis=${moduleSlug.value}`);
const importUrl = computed(() => `/inventaris/import?jenis=${moduleSlug.value}`);

const assets = ref(props.assetsProp);

const isHabisPakai = computed(() => props.jenisAset === 'Barang Habis Pakai');

const canManage = computed(() => {
    if (['admin', 'sarpras'].includes(role.value)) return true;
    if (['kaprog', 'waka'].includes(role.value)) return false;
    if (role.value === 'operator') {
        const perms = page.props.auth?.user?.tipe_user?.permissions || page.props.auth?.user?.tipeUser?.permissions || [];
        if (perms.includes('*')) return true;
        const manageKey = isHabisPakai.value ? 'inventaris_habis_pakai_kelola' : 'inventaris_modal_kelola';
        return perms.includes(manageKey);
    }
    return false;
});

const modeTampilan = ref(initialTampilan);

const setModeTampilan = (val) => {
    modeTampilan.value = val;
    if (typeof window !== 'undefined') {
        const url = new URL(window.location.href);
        if (val === 'register') {
            url.searchParams.set('tampilan', 'register');
        } else {
            url.searchParams.delete('tampilan');
        }
        window.history.replaceState({}, '', url.toString());
    }
};

const formatRupiah = (val) => {
    if (!val && val !== 0) return 'Rp 0';
    return 'Rp ' + Number(val).toLocaleString('id-ID');
};

const formatKemasanInfo = (jumlah, isi, satuanKemasan, satuanTerkecil) => {
    if (!isi || isi <= 1 || !satuanKemasan) return '';
    const j = Number(jumlah) || 0;
    const i = Number(isi) || 1;
    const full = Math.floor(j / i);
    const sisa = j % i;
    if (full > 0 && sisa > 0) {
        return `Setara: ${full} ${satuanKemasan} + ${sisa} ${satuanTerkecil}`;
    } else if (full > 0) {
        return `Setara: ${full} ${satuanKemasan} (@ ${i} ${satuanTerkecil})`;
    } else {
        return `Sisa ${sisa} ${satuanTerkecil} (dari kemasan ${satuanKemasan})`;
    }
};

const kategoriList = ['Elektronik', 'Furnitur', 'Perlengkapan', 'Kendaraan', 'Bangunan', 'Lainnya'];
const kategoriListHp = ['ATK', 'Perlengkapan', 'Perlengkapan Kebersihan', 'Tinta & Toner', 'Konsumsi', 'Lainnya'];
const kondisiList = ['Baik', 'Rusak Ringan', 'Rusak Berat'];
const tahunList = ['2020', '2021', '2022', '2023', '2024', '2025', '2026'];

// Unique kode barang options for FilterDropdown
const kodeBarangOptions = computed(() => {
    const map = new Map();
    assets.value.forEach(a => {
        const kb = a.kode_barang || (a.kode && a.kode.includes('.') ? a.kode.split('.').slice(0, -1).join('.') : a.kode);
        if (kb && !map.has(kb)) {
            map.set(kb, { label: `${kb} (${a.nama})`, value: kb });
        }
    });
    return Array.from(map.values());
});

const filterOptions = computed(() => {
    if (isHabisPakai.value) {
        return [
            { key: 'kategori', label: 'Kategori', items: kategoriListHp },
        ];
    }
    return [
        { 
            key: 'kode_barang', 
            label: 'Kode & Register', 
            items: kodeBarangOptions.value 
        },
        { key: 'kategori', label: 'Kategori', items: kategoriList },
        { key: 'tahun', label: 'Tahun Pengadaan', items: tahunList },
        { key: 'kondisi', label: 'Kondisi Fisik', items: kondisiList },
    ];
});

const kondisiConfig = {
    'Baik':         { bg: '#f0fdf4', color: '#16a34a', dot: '#22c55e' },
    'Rusak Ringan': { bg: '#fef6f0', color: '#a04603', dot: '#ef6905' },
    'Rusak Berat':  { bg: '#fff1f2', color: '#be123c', dot: '#f43f5e' },
};

const filtered = computed(() => assets.value.filter(a => {
    const q = search.value.toLowerCase();
    const matchSearch = (a.nama || '').toLowerCase().includes(q) 
        || (a.kode || '').toLowerCase().includes(q) 
        || (a.kode_barang || '').toLowerCase().includes(q) 
        || (a.nomor_register || '').toLowerCase().includes(q)
        || (a.ruangan || '').toLowerCase().includes(q)
        || (a.merek_tipe || '').toLowerCase().includes(q);
    const matchKategori   = !filterState.value.kategori || a.kategori === filterState.value.kategori;
    const matchKondisi    = isHabisPakai.value || !filterState.value.kondisi  || a.kondisi  === filterState.value.kondisi;
    const matchTahun      = isHabisPakai.value || !filterState.value.tahun    || a.tahun    === filterState.value.tahun;
    const matchKodeBarang = isHabisPakai.value || !filterState.value.kode_barang || (a.kode_barang === filterState.value.kode_barang || a.kode?.startsWith(filterState.value.kode_barang));
    return matchSearch && matchKategori && matchKondisi && matchTahun && matchKodeBarang;
}));

// Modal state removed (now using separate page)

const groupedAssets = computed(() => {
    const map = new Map();

    filtered.value.forEach(item => {
        const key = item.kode_barang ? `${item.kode_barang}__${item.nama}` : item.nama;

        if (!map.has(key)) {
            map.set(key, {
                key,
                id: item.id,
                nama: item.nama,
                kode_barang: item.kode_barang || (item.kode && item.kode.includes('.') ? item.kode.split('.').slice(0, -1).join('.') : item.kode) || '-',
                kode: item.kode,
                kategori: item.kategori,
                merek_tipe: item.merek_tipe,
                spesifikasi: item.spesifikasi,
                tahunSet: new Set(),
                sumberSet: new Set(),
                harga_satuan_perolehan: item.harga_satuan_perolehan,
                totalNilai: 0,
                units: [],
                ruanganSet: new Set(),
                kondisiCount: { 'Baik': 0, 'Rusak Ringan': 0, 'Rusak Berat': 0 },
                registers: [],
            });
        }

        const group = map.get(key);
        group.units.push(item);
        if (item.tahun) group.tahunSet.add(item.tahun);
        if (item.cara_perolehan) group.sumberSet.add(item.cara_perolehan);
        group.totalNilai += (Number(item.nilai_perolehan) || ((Number(item.harga_satuan_perolehan) || 0) * (Number(item.jumlah) || 1)));
        if (item.ruangan && item.ruangan !== 'Tidak ada') {
            group.ruanganSet.add(item.ruangan);
        }
        const itemJml = Number(item.jumlah) || 1;
        if (item.kondisi && group.kondisiCount[item.kondisi] !== undefined) {
            group.kondisiCount[item.kondisi] += itemJml;
        } else if (item.kondisi) {
            group.kondisiCount[item.kondisi] = (group.kondisiCount[item.kondisi] || 0) + itemJml;
        }
        if (item.nomor_register) {
            group.registers.push(item.nomor_register);
        }
    });

    return Array.from(map.values()).map(g => {
        let regDisplay = '-';
        if (g.registers.length > 0) {
            const allNums = [];
            g.registers.forEach(r => {
                const nums = String(r).match(/\d+/g);
                if (nums) {
                    nums.forEach(n => allNums.push(Number(n)));
                }
            });
            if (allNums.length > 0) {
                const minN = Math.min(...allNums);
                const maxN = Math.max(...allNums);
                regDisplay = minN === maxN 
                    ? String(minN).padStart(4, '0') 
                    : `${String(minN).padStart(4, '0')} - ${String(maxN).padStart(4, '0')}`;
            } else {
                regDisplay = g.registers[0];
            }
        }

        const ruanganList = Array.from(g.ruanganSet);
        const ruanganDisplay = ruanganList.length === 0 
            ? 'Tidak ada' 
            : ruanganList.length === 1 
                ? ruanganList[0] 
                : `${ruanganList[0]} (+${ruanganList.length - 1} lainnya)`;

        const tahunList = Array.from(g.tahunSet).sort();
        const tahunDisplay = tahunList.length === 0 
            ? '-' 
            : tahunList.length === 1 
                ? tahunList[0] 
                : `${tahunList[0]} - ${tahunList[tahunList.length - 1]}`;

        const sumberList = Array.from(g.sumberSet).filter(Boolean);
        const sumberDisplay = sumberList.length === 0 
            ? null 
            : sumberList.length === 1 
                ? sumberList[0] 
                : 'Bervariasi';

        const totalUnit = g.units.reduce((acc, u) => acc + (Number(u.jumlah) || 1), 0);

        return {
            ...g,
            totalUnit,
            regDisplay,
            ruanganDisplay,
            ruanganList,
            tahunDisplay,
            sumberDisplay,
        };
    });
});

// Sync filter to URL
watch(filterState, (newVal) => {
    const params = {};
    if (modeTampilan.value === 'register') params.tampilan = 'register';
    Object.keys(newVal).forEach(k => {
        if (newVal[k]) {
            params[k] = newVal[k];
        }
    });
    router.get(listUrl.value, params, { preserveState: true, replace: true, preserveScroll: true });
}, { deep: true });

const getQueryString = () => {
    const params = new URLSearchParams();
    if (search.value) params.append('search', search.value);
    if (modeTampilan.value === 'register') params.append('tampilan', 'register');
    Object.keys(filterState.value).forEach(key => {
        if (filterState.value[key]) {
            params.append(key, filterState.value[key]);
        }
    });
    return params.toString();
};

const handleExportPdf = () => {
    window.location.href = `/inventaris/export?type=pdf&jenis=${moduleSlug.value}&${getQueryString()}`;
};

const handleExportExcel = () => {
    window.location.href = `/inventaris/export?type=excel&jenis=${moduleSlug.value}&${getQueryString()}`;
};

const showExportModal = ref(false);
const exportType = ref('pdf');
const exportFormat = ref('nama');

const openExportModal = (type) => {
    if (isHabisPakai.value) {
        if (type === 'pdf') handleExportPdf();
        else handleExportExcel();
    } else {
        exportType.value = type;
        exportFormat.value = 'nama';
        showExportModal.value = true;
    }
};

const executeExport = () => {
    const params = new URLSearchParams(getQueryString());
    params.set('tampilan', exportFormat.value);
    
    if (exportType.value === 'pdf') {
        window.location.href = `/inventaris/export?type=pdf&jenis=${moduleSlug.value}&${params.toString()}`;
    } else {
        window.location.href = `/inventaris/export?type=excel&jenis=${moduleSlug.value}&${params.toString()}`;
    }
    showExportModal.value = false;
};

const stats = computed(() => {
    const data = assets.value;
    if (isHabisPakai.value) {
        const totalStok = data.reduce((sum, a) => sum + (parseInt(a.jumlah) || 0), 0);
        const menipis = data.filter(a => (parseInt(a.jumlah) || 0) <= (parseInt(a.batas_stok_minimum) || 0) && (parseInt(a.batas_stok_minimum) || 0) > 0).length;
        const totalNilai = data.reduce((sum, a) => sum + (parseFloat(a.nilai_perolehan) || 0), 0);

        return [
            { label: 'Total Item Barang', value: data.length, sub: 'jenis barang persediaan', color: '#f59e0b', icon: Package, iconColor: 'text-amber-500' },
            { label: 'Total Stok Fisik', value: totalStok.toLocaleString('id-ID'), sub: 'unit fisik tersimpan', color: '#2563eb', icon: Layers, iconColor: 'text-blue-500' },
            { label: 'Stok Menipis (Restok)', value: menipis, sub: 'perlu segera pengadaan', color: '#dc2626', icon: AlertTriangle, iconColor: 'text-rose-500' },
            { label: 'Total Nilai Persediaan', value: formatRupiah(totalNilai), sub: 'estimasi total valuasi', color: '#16a34a', icon: Coins, iconColor: 'text-emerald-500' },
        ];
    }

    return [
        { label: 'Total Aset Modal', value: data.length, sub: 'seluruh aset tercatat', color: '#499a13', icon: Box, iconColor: 'text-emerald-500' },
        { label: 'Kondisi Baik', value: data.filter(a => a.kondisi === 'Baik').length, sub: 'siap dan layak pakai', color: '#16a34a', icon: CheckCircle2, iconColor: 'text-green-500' },
        { label: 'Rusak Ringan', value: data.filter(a => a.kondisi === 'Rusak Ringan').length, sub: 'perlu perbaikan berkala', color: '#d97706', icon: AlertCircle, iconColor: 'text-amber-500' },
        { label: 'Rusak Berat', value: data.filter(a => a.kondisi === 'Rusak Berat').length, sub: 'tidak dapat difungsikan', color: '#dc2626', icon: XCircle, iconColor: 'text-rose-500' },
    ];
});

const showConfirmModal = ref(false);
const itemToDelete = ref(null);

import { useForm } from '@inertiajs/vue3';
import Swal from 'sweetalert2';

const showPenghapusanModal = ref(false);
const asetPenghapusan = ref(null);
const formPenghapusan = useForm({
    aset_id: '',
    alasan: '',
});

const openPenghapusan = (item) => {
    asetPenghapusan.value = item;
    formPenghapusan.aset_id = item.id;
    formPenghapusan.alasan = '';
    showPenghapusanModal.value = true;
};

const submitPenghapusan = () => {
    formPenghapusan.post(route('inventaris.penghapusan.ajukan'), {
        onSuccess: () => {
            showPenghapusanModal.value = false;
            asetPenghapusan.value = null;
            formPenghapusan.reset();
            showSuccess('Berhasil', 'Aset berhasil diproses untuk penghapusan.');
        }
    });
};

function hapus(id) {
    itemToDelete.value = id;
    showConfirmModal.value = true;
}

function processHapus() {
    if (itemToDelete.value) {
        assets.value = assets.value.filter(a => a.id !== itemToDelete.value);
        itemToDelete.value = null;
        showConfirmModal.value = false;
    }
}

async function openPrintModal(asset) {
    printModalAsset.value = asset;
    printModalQrUrl.value = '';
    const qrValue = asset.qr_code || asset.kode || String(asset.id);
    try {
        printModalQrUrl.value = await QRCode.toDataURL(qrValue, {
            width: 400,
            margin: 2,
            color: {
                dark: '#0f172a',
                light: '#ffffff'
            }
        });
    } catch (err) {
        console.error('Error generating QR code:', err);
    }
}

function closePrintModal() {
    printModalAsset.value = null;
    printModalQrUrl.value = '';
}

function printQr() {
    window.print();
}

function downloadQr(asset) {
    if (!printModalQrUrl.value) return;
    const link = document.createElement('a');
    link.href = printModalQrUrl.value;
    link.download = `${asset.kode || asset.id}-qr.png`;
    link.click();
}
</script>

<template>
    <Head :title="pageTitle" />
    <AuthenticatedLayout :page-title="pageTitle">

        <!-- Header -->
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:24px;flex-wrap:wrap;gap:12px;" class="no-print">
            <div>
                <h2 style="font-size:20px;font-weight:800;color:#0f172a;margin-bottom:2px;">{{ pageTitle }}</h2>
                <p style="font-size:13px;color:#64748b;">
                    <span v-if="role === 'kaprog'">Menampilkan seluruh {{ isHabisPakai ? 'barang habis pakai' : 'aset' }} pada Program Keahlian Anda.</span>
                    <span v-else-if="role === 'waka'">Menampilkan daftar inventarisasi {{ isHabisPakai ? 'barang habis pakai' : 'aset modal' }} sekolah (Mode Lihat / Read-Only).</span>
                    <span v-else>{{ isHabisPakai ? 'Kelola stok, persediaan, dan pergerakan barang habis pakai.' : 'Kelola inventarisasi, kondisi fisik, dan nilai aset modal sekolah.' }}</span>
                </p>
            </div>
            <div style="display:flex;align-items:center;gap:10px;">
                <Link v-if="canManage" :href="importUrl"
                    class="flex items-center gap-2 px-3 py-2 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 transition-colors text-slate-700 font-semibold text-[13px]">
                    <FileSpreadsheet class="w-4 h-4 text-emerald-600" />
                    Import Excel
                </Link>
                <Link v-if="canManage" :href="createUrl"
                    style="display:inline-flex;align-items:center;gap:6px;padding:9px 18px;border-radius:10px;background:#499a13;font-size:13px;font-weight:700;color:#fff;text-decoration:none;box-shadow:0 4px 12px rgba(73,154,19,0.25);">
                    <Plus class="w-4 h-4" stroke-width="2.5" />
                    {{ isHabisPakai ? 'Tambah Barang' : 'Tambah Aset' }}
                </Link>
            </div>
        </div>

        <!-- Stats Strip -->
        <div class="grid grid-cols-2 sm:grid-cols-2 md:grid-cols-4 no-print gap-3 mb-5">
            <div v-for="stat in stats" :key="stat.label"
                class="bg-white dark:bg-[#111827] border border-slate-100 dark:border-[#1f293d] rounded-xl p-3.5 sm:p-4 shadow-sm transition-colors">
                <div class="flex items-center justify-between mb-2">
                    <p class="text-[11px] text-slate-400 dark:text-slate-500 font-semibold uppercase tracking-wider m-0">{{ stat.label }}</p>
                    <component :is="stat.icon" class="w-4 h-4" :class="stat.iconColor" />
                </div>
                <p class="text-xl font-extrabold mb-0.5" :style="`color:${stat.color};`">{{ stat.value }}</p>
                <p class="text-[11px] text-slate-400 dark:text-slate-500 m-0">{{ stat.sub }}</p>
            </div>
        </div>

        <!-- Table Card -->
        <div class="bg-white dark:bg-[#111827] rounded-2xl border border-slate-200 dark:border-[#1f293d] shadow-sm overflow-hidden no-print transition-colors">

            <!-- Filters & Actions -->
            <div class="p-4 sm:px-5 border-b border-slate-100 dark:border-[#1f293d] flex items-center justify-between gap-3 flex-wrap bg-white dark:bg-[#111827] transition-colors">
                
                <!-- Left side: Search & Filter & Mode Toggle -->
                <div class="flex items-center gap-2.5 flex-wrap flex-1">
                    <!-- Search -->
                    <div class="flex-1 min-w-[240px] max-w-[360px] relative">
                        <Search class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" />
                        <input v-model="search" type="text" :placeholder="isHabisPakai ? 'Cari nama barang, SKU, atau ruangan...' : 'Cari nama aset, kode, atau register...'"
                            class="w-full py-2 pl-9 pr-3 rounded-lg border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] text-[13px] text-slate-800 dark:text-slate-100 placeholder-slate-400 dark:placeholder-slate-500 outline-none focus:border-[#499a13] dark:focus:border-[#499a13] transition-colors" />
                    </div>
                    
                    <!-- Reusable FilterDropdown -->
                    <FilterDropdown v-model="filterState" :options="filterOptions" />

                    <!-- Counter Info -->
                    <span class="text-xs text-slate-400 dark:text-slate-500 whitespace-nowrap" v-if="filtered.length > 0">
                        {{ modeTampilan === 'nama' && !isHabisPakai 
                            ? `${groupedAssets.length} nama aset (${filtered.length} unit)` 
                            : `${filtered.length} ${isHabisPakai ? 'barang' : 'aset'} ditemukan` 
                        }}
                    </span>
                </div>

                <!-- Right side: Exports -->
                <div class="flex items-center gap-2">
                    <button @click="openExportModal('pdf')"
                        class="flex items-center gap-2 px-3 py-2 rounded-lg border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] hover:bg-slate-50 dark:hover:bg-[#1e293b] text-slate-700 dark:text-slate-200 font-semibold text-[13px] transition-colors cursor-pointer">
                        <FileText class="w-4 h-4 text-rose-500" />
                        Export PDF
                    </button>
                    <button @click="openExportModal('excel')"
                        class="flex items-center gap-2 px-3 py-2 rounded-lg border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] hover:bg-slate-50 dark:hover:bg-[#1e293b] text-slate-700 dark:text-slate-200 font-semibold text-[13px] transition-colors cursor-pointer">
                        <FileSpreadsheet class="w-4 h-4 text-emerald-600" />
                        Export Excel
                    </button>
                </div>

            </div>

            <!-- Desktop View -->
            <div class="hidden md:block overflow-x-auto">
                <table class="w-full border-collapse text-[13px]">
                    <!-- Header Tabel Barang Habis Pakai -->
                    <thead v-if="isHabisPakai">
                        <tr class="bg-slate-50 dark:bg-[#162032] border-b border-slate-200 dark:border-[#1f293d] text-slate-500 dark:text-slate-400">
                            <th class="p-3 px-4 text-left text-[11px] font-bold tracking-wider">NAMA BARANG</th>
                            <th class="p-3 px-4 text-left text-[11px] font-bold tracking-wider">KATEGORI</th>
                            <th class="p-3 px-4 text-left text-[11px] font-bold tracking-wider">SISA STOK</th>
                            <th class="p-3 px-4 text-left text-[11px] font-bold tracking-wider">HARGA SATUAN</th>
                            <th class="p-3 px-4 text-left text-[11px] font-bold tracking-wider">TOTAL NILAI</th>
                            <th class="p-3 px-4 text-left text-[11px] font-bold tracking-wider">LOKASI GUDANG/RUANG</th>
                            <th class="p-3 px-4 text-left text-[11px] font-bold tracking-wider">KEDALUWARSA</th>
                            <th class="p-3 px-4 text-center text-[11px] font-bold tracking-wider">AKSI</th>
                        </tr>
                    </thead>
                    <!-- Header Tabel Aset Modal -->
                    <thead v-else>
                        <tr class="bg-slate-50 dark:bg-[#162032] border-b border-slate-200 dark:border-[#1f293d] text-slate-500 dark:text-slate-400">
                            <th class="p-3 px-4 text-left text-[11px] font-bold tracking-wider">
                                {{ modeTampilan === 'nama' ? 'KODE BARANG / ASET' : 'KODE & REGISTER' }}
                            </th>
                            <th class="p-3 px-4 text-left text-[11px] font-bold tracking-wider">NAMA ASET & SPESIFIKASI</th>
                            <th class="p-3 px-4 text-left text-[11px] font-bold tracking-wider">KATEGORI</th>
                            <th class="p-3 px-4 text-left text-[11px] font-bold tracking-wider">JUMLAH</th>
                            <th class="p-3 px-4 text-left text-[11px] font-bold tracking-wider">LOKASI RUANGAN</th>
                            <th class="p-3 px-4 text-left text-[11px] font-bold tracking-wider">KONDISI FISIK</th>
                            <th class="p-3 px-4 text-left text-[11px] font-bold tracking-wider">TAHUN & SUMBER</th>
                            <th class="p-3 px-4 text-left text-[11px] font-bold tracking-wider">NILAI PEROLEHAN</th>
                            <th class="p-3 px-4 text-center text-[11px] font-bold tracking-wider">AKSI</th>
                        </tr>
                    </thead>

                    <!-- Body Tabel Barang Habis Pakai -->
                    <tbody v-if="isHabisPakai">
                        <tr v-for="a in filtered" :key="a.id"
                            class="border-b border-slate-100 dark:border-[#1f293d] hover:bg-slate-50 dark:hover:bg-[#162032]/70 transition-colors">

                            <!-- Nama Barang & Merek -->
                            <td class="p-3 px-4">
                                <p class="font-bold text-slate-900 dark:text-slate-100 m-0 mb-0.5">{{ a.nama }}</p>
                                <p v-if="a.merek_tipe" class="text-[11px] text-slate-400 dark:text-slate-500 m-0">Merek: {{ a.merek_tipe }}</p>
                            </td>

                            <!-- Kategori -->
                            <td class="p-3 px-4">
                                <span class="text-xs font-medium text-slate-600 dark:text-slate-300">
                                    {{ a.kategori || '-' }}
                                </span>
                            </td>

                            <!-- Sisa Stok -->
                            <td class="p-3 px-4">
                                <div class="flex items-center gap-1.5">
                                    <span class="text-sm font-extrabold text-slate-900 dark:text-slate-100">{{ a.jumlah }}</span>
                                    <span class="text-[11px] text-slate-500 dark:text-slate-400 font-bold">{{ a.satuan }}</span>
                                </div>
                                <div v-if="a.satuan_kemasan && a.isi_per_kemasan > 1" class="text-[11px] text-emerald-600 dark:text-emerald-400 font-medium mt-0.5">
                                    {{ formatKemasanInfo(a.jumlah, a.isi_per_kemasan, a.satuan_kemasan, a.satuan) }}
                                </div>
                                <span v-if="a.batas_stok_minimum > 0 && a.jumlah <= a.batas_stok_minimum"
                                    class="inline-block text-[10px] font-bold text-rose-600 dark:text-rose-400 bg-rose-50 dark:bg-rose-950/40 border border-rose-100 dark:border-rose-900/50 px-1.5 py-0.5 rounded mt-0.5">
                                    Stok Menipis (Min: {{ a.batas_stok_minimum }})
                                </span>
                            </td>

                            <!-- Harga Satuan -->
                            <td class="p-3 px-4 text-slate-700 dark:text-slate-300 font-medium">
                                <span class="font-bold text-[13px]">{{ formatRupiah(a.harga_satuan_perolehan) }}</span>
                                <span class="text-[10.5px] text-slate-400 block font-normal">/ {{ a.satuan }}</span>
                                <span v-if="a.harga_kemasan && a.isi_per_kemasan > 1" class="text-[10px] text-slate-400 block">
                                    ({{ formatRupiah(a.harga_kemasan) }} / {{ a.satuan_kemasan }})
                                </span>
                            </td>

                            <!-- Total Nilai -->
                            <td class="p-3 px-4">
                                <span class="font-bold text-emerald-600 dark:text-emerald-400">{{ formatRupiah(a.nilai_perolehan) }}</span>
                            </td>

                            <!-- Lokasi Gudang/Ruang -->
                            <td class="p-3 px-4 text-slate-600 dark:text-slate-300">
                                <span class="inline-flex items-center gap-1 text-xs">
                                    <MapPin class="w-3.5 h-3.5 text-slate-400" />
                                    {{ a.ruangan }}
                                </span>
                            </td>

                            <!-- Kedaluwarsa -->
                            <td class="p-3 px-4 text-slate-500 dark:text-slate-400 text-xs">
                                {{ a.tanggal_kadaluarsa || '-' }}
                            </td>

                            <!-- Aksi -->
                            <td class="p-3 px-4 text-center">
                                <div class="flex items-center justify-center gap-1.5">
                                    <button v-if="canManage" @click="openRestockModal(a)" title="Tambah Stok Masuk (Restock)"
                                        class="w-8 h-8 rounded-lg bg-emerald-50 dark:bg-emerald-950/40 hover:bg-emerald-100 dark:hover:bg-emerald-900/50 text-emerald-600 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-800/60 inline-flex items-center justify-center transition-colors cursor-pointer">
                                        <PackagePlus class="w-4 h-4" />
                                    </button>
                                    <Link :href="`/inventaris/${a.id}`" title="Detail"
                                        class="w-8 h-8 rounded-lg bg-slate-100 dark:bg-[#162032] hover:bg-emerald-50 dark:hover:bg-emerald-950/40 text-emerald-600 dark:text-emerald-400 border border-slate-200 dark:border-[#1f293d] inline-flex items-center justify-center transition-colors">
                                        <Eye class="w-4 h-4" />
                                    </Link>
                                    <Link v-if="canManage" :href="`/inventaris/${a.id}/edit`" title="Edit"
                                        class="w-8 h-8 rounded-lg bg-slate-100 dark:bg-[#162032] hover:bg-yellow-50 dark:hover:bg-yellow-950/40 text-yellow-600 dark:text-yellow-400 border border-slate-200 dark:border-[#1f293d] inline-flex items-center justify-center transition-colors">
                                        <Edit class="w-4 h-4" />
                                    </Link>
                                    <button v-if="canManage" @click="hapus(a.id)" title="Hapus Data (Kesalahan Input)"
                                        class="w-8 h-8 rounded-lg bg-slate-100 dark:bg-[#162032] hover:bg-rose-50 dark:hover:bg-rose-950/40 text-rose-500 dark:text-rose-400 border border-slate-200 dark:border-[#1f293d] inline-flex items-center justify-center transition-colors cursor-pointer">
                                        <Trash2 class="w-4 h-4" />
                                    </button>
                                </div>
                            </td>
                        </tr>

                        <!-- Empty state -->
                        <tr v-if="filtered.length === 0">
                            <td colspan="8" class="p-14 text-center text-slate-400 dark:text-slate-500">
                                <Box class="w-10 h-10 text-slate-300 dark:text-slate-600 mx-auto mb-3" />
                                <p class="font-semibold text-sm text-slate-600 dark:text-slate-300 mb-1">Barang habis pakai tidak ditemukan</p>
                                <p class="text-xs">Coba ubah filter atau kata kunci pencarian</p>
                                <button @click="search='';filterState={kategori:'',tahun:'',jenis:'',kondisi:''}"
                                    class="mt-4 px-4 py-2 rounded-lg border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] hover:bg-slate-50 dark:hover:bg-[#1f293d] text-[13px] font-semibold text-slate-600 dark:text-slate-300 transition-colors cursor-pointer">
                                    Reset Filter
                                </button>
                            </td>
                        </tr>
                    </tbody>

                    <!-- Body Tabel Aset Modal -->
                    <tbody v-else>
                        <!-- 1. TAMPILAN DEFAULT: PER NAMA ASET (Mencegah Double Nama Aset) -->
                        <template v-if="modeTampilan === 'nama'">
                            <template v-for="g in groupedAssets" :key="g.key">
                                <tr class="border-b border-slate-100 dark:border-[#1f293d] hover:bg-slate-50 dark:hover:bg-[#162032]/70 transition-colors">

                                    <!-- Kolom 1: Kode Barang / Aset -->
                                    <td class="p-3 px-4">
                                        <span class="font-mono text-xs font-semibold text-slate-700 dark:text-slate-200 bg-slate-100 dark:bg-[#162032] border border-slate-200 dark:border-[#1f293d] px-2 py-0.5 rounded-md inline-block mb-1 tracking-wide">
                                            {{ g.kode_barang || '-' }}
                                        </span>
                                        <div v-if="g.regDisplay && g.regDisplay !== '-'" class="flex items-center gap-1 text-[11px] text-slate-400 dark:text-slate-500 font-mono">
                                            <span>Reg: {{ g.regDisplay }}</span>
                                        </div>
                                    </td>

                                    <!-- Kolom 2: Nama Aset & Spesifikasi -->
                                    <td class="p-3 px-4 max-w-[260px]">
                                        <p class="font-bold text-slate-900 dark:text-slate-100 m-0 mb-0.5">{{ g.nama }}</p>
                                        <p v-if="g.merek_tipe || g.spesifikasi" class="text-[11px] text-slate-400 dark:text-slate-500 m-0 leading-tight">
                                            {{ [g.merek_tipe, g.spesifikasi].filter(Boolean).join(' — ') }}
                                        </p>
                                    </td>

                                    <!-- Kolom 3: Kategori -->
                                    <td class="p-3 px-4">
                                        <span class="inline-block px-2 py-0.5 rounded-md bg-slate-100 dark:bg-[#1f293d] text-[11px] font-semibold text-slate-600 dark:text-slate-300">
                                            {{ g.kategori || '-' }}
                                        </span>
                                    </td>

                                    <!-- Kolom 4: Jumlah Unit -->
                                    <td class="p-3 px-4">
                                        <span class="font-semibold text-slate-700 dark:text-slate-200 text-[13px]">
                                            {{ g.totalUnit }} Unit
                                        </span>
                                    </td>

                                    <!-- Kolom 5: Ruangan -->
                                    <td class="p-3 px-4 text-slate-600 dark:text-slate-300">
                                        <span class="inline-flex items-center gap-1 text-xs">
                                            <MapPin class="w-3.5 h-3.5 text-slate-400" />
                                            {{ g.ruanganDisplay }}
                                        </span>
                                    </td>

                                    <!-- Kolom 6: Kondisi Fisik Rangkuman -->
                                    <td class="p-3 px-4">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span v-if="g.kondisiCount['Baik']" class="text-xs font-semibold text-emerald-600 dark:text-emerald-400">
                                                {{ g.kondisiCount['Baik'] }} Baik
                                            </span>
                                            <span v-if="g.kondisiCount['Rusak Ringan']" class="text-xs font-semibold text-amber-600 dark:text-amber-400">
                                                {{ g.kondisiCount['Rusak Ringan'] }} R. Ringan
                                            </span>
                                            <span v-if="g.kondisiCount['Rusak Berat']" class="text-xs font-semibold text-rose-600 dark:text-rose-400">
                                                {{ g.kondisiCount['Rusak Berat'] }} R. Berat
                                            </span>
                                        </div>
                                    </td>

                                    <!-- Kolom 7: Tahun & Sumber -->
                                    <td class="p-3 px-4 text-xs text-slate-500 dark:text-slate-400">
                                        <p class="m-0 font-semibold text-slate-700 dark:text-slate-200">{{ g.tahunDisplay }}</p>
                                        <p v-if="g.sumberDisplay" class="m-0 text-[11px] text-slate-400 dark:text-slate-500">{{ g.sumberDisplay }}</p>
                                    </td>

                                    <!-- Kolom 8: Nilai Perolehan -->
                                    <td class="p-3 px-4">
                                        <span class="font-bold text-emerald-600 dark:text-emerald-400 text-[13px]">{{ formatRupiah(g.harga_satuan_perolehan) }}</span>
                                        <p v-if="g.totalUnit > 1" class="text-[11px] text-slate-400 dark:text-slate-500 m-0 mt-0.5">
                                            Total: {{ formatRupiah(g.totalNilai) }}
                                        </p>
                                    </td>

                                    <!-- Kolom 9: Aksi -->
                                    <td class="p-3 px-4 text-center">
                                        <div class="flex items-center justify-center gap-1.5">
                                            <!-- Tombol Tambah Unit Baru -->
                                            <button v-if="canManage" @click="openTambahUnitModal(g)" title="Tambah Unit Baru (Nomor Register Otomatis)"
                                                class="px-2.5 py-1.5 rounded-lg bg-emerald-50 dark:bg-emerald-950/40 hover:bg-emerald-100 dark:hover:bg-emerald-900/50 text-emerald-700 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-800/60 inline-flex items-center gap-1.5 text-[11px] font-bold transition-colors cursor-pointer">
                                                <Plus class="w-3.5 h-3.5" />
                                                <span>Tambah Unit</span>
                                            </button>
                                            <!-- Tombol Buka Rincian Modal -->
                                            <Link :href="`/inventaris/modal/rincian?kode_barang=${encodeURIComponent(g.kode_barang || '')}&nama=${encodeURIComponent(g.nama)}`" 
                                                title="Lihat Rincian Unit Fisik"
                                                class="px-2.5 py-1.5 rounded-lg border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] hover:bg-slate-50 dark:hover:bg-[#1f293d] inline-flex items-center gap-1 text-[11px] font-bold text-slate-700 dark:text-slate-200 transition-colors no-underline cursor-pointer">
                                                <span>Lihat {{ g.totalUnit }} Unit</span>
                                                <List class="w-3.5 h-3.5 text-emerald-600 dark:text-emerald-400" />
                                            </Link>
                                        </div>
                                    </td>
                                </tr>
                            </template>

                            <!-- Empty state grouped -->
                            <tr v-if="groupedAssets.length === 0">
                                <td colspan="9" class="p-14 text-center text-slate-400 dark:text-slate-500">
                                    <Box class="w-10 h-10 text-slate-300 dark:text-slate-600 mx-auto mb-3" />
                                    <p class="font-semibold text-sm text-slate-600 dark:text-slate-300 mb-1">Aset modal tidak ditemukan</p>
                                    <p class="text-xs">Coba ubah filter atau kata kunci pencarian</p>
                                    <button @click="search='';filterState={kategori:'',tahun:'',jenis:'',kondisi:'',kode_barang:''}"
                                        class="mt-4 px-4 py-2 rounded-lg border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] hover:bg-slate-50 dark:hover:bg-[#1f293d] text-[13px] font-semibold text-slate-600 dark:text-slate-300 transition-colors cursor-pointer">
                                        Reset Filter
                                    </button>
                                </td>
                            </tr>
                        </template>

                        <!-- 2. TAMPILAN RINCI: PER KODE & REGISTER (Semua Unit Fisik Individual) -->
                        <template v-else>
                            <tr v-for="a in filtered" :key="a.id"
                                class="border-b border-slate-100 dark:border-[#1f293d] hover:bg-slate-50 dark:hover:bg-[#162032]/70 transition-colors">

                                <!-- Kolom 1: Kode & Register -->
                                <td class="p-3 px-4">
                                    <span class="font-mono text-xs font-semibold text-slate-700 dark:text-slate-200 bg-slate-100 dark:bg-[#162032] border border-slate-200 dark:border-[#1f293d] px-2 py-0.5 rounded-md inline-block mb-1">
                                        {{ a.kode }}
                                    </span>
                                    <div class="flex items-center gap-1.5 text-[11px] text-slate-400 dark:text-slate-500">
                                        <span v-if="a.nomor_register" class="font-mono bg-slate-100 dark:bg-[#162032] text-slate-700 dark:text-slate-300 px-1.5 py-0.5 rounded text-[11px] font-semibold border border-slate-200 dark:border-[#1f293d]">
                                            Reg: {{ a.nomor_register }}
                                        </span>
                                        <span v-if="a.kode_barang" class="font-mono">
                                            {{ a.kode_barang }}
                                        </span>
                                    </div>
                                </td>

                                <!-- Kolom 2: Nama Aset & Spesifikasi -->
                                <td class="p-3 px-4 max-w-[260px]">
                                    <p class="font-bold text-slate-900 dark:text-slate-100 m-0 mb-0.5">{{ a.nama }}</p>
                                    <p v-if="a.merek_tipe || a.spesifikasi" class="text-[11px] text-slate-400 dark:text-slate-500 m-0 leading-tight">
                                        {{ [a.merek_tipe, a.spesifikasi].filter(Boolean).join(' — ') }}
                                    </p>
                                </td>

                                <!-- Kolom 3: Kategori -->
                                <td class="p-3 px-4">
                                    <span class="inline-block px-2 py-0.5 rounded-md bg-slate-100 dark:bg-[#1f293d] text-[11px] font-semibold text-slate-600 dark:text-slate-300">
                                        {{ a.kategori || '-' }}
                                    </span>
                                </td>

                                <!-- Kolom 4: Jumlah Unit -->
                                <td class="p-3 px-4">
                                    <span class="font-semibold text-slate-700 dark:text-slate-200 text-[13px]">
                                        1 Unit
                                    </span>
                                </td>

                                <!-- Kolom 5: Ruangan -->
                                <td class="p-3 px-4 text-slate-600 dark:text-slate-300">
                                    <span class="inline-flex items-center gap-1 text-xs">
                                        <MapPin class="w-3.5 h-3.5 text-slate-400" />
                                        {{ a.ruangan }}
                                    </span>
                                </td>

                                <!-- Kolom 6: Kondisi Fisik -->
                                <td class="p-3 px-4">
                                    <span class="text-xs font-semibold whitespace-nowrap" :style="`color:${kondisiConfig[a.kondisi]?.color || '#64748b'};`">{{ a.kondisi }}</span>
                                </td>

                                <!-- Kolom 7: Tahun & Sumber -->
                                <td class="p-3 px-4 text-xs text-slate-500 dark:text-slate-400">
                                    <p class="m-0 font-semibold text-slate-700 dark:text-slate-200">{{ a.tahun || '-' }}</p>
                                    <p v-if="a.cara_perolehan" class="m-0 text-[11px] text-slate-400 dark:text-slate-500">{{ a.cara_perolehan }}</p>
                                </td>

                                <!-- Kolom 8: Nilai Perolehan -->
                                <td class="p-3 px-4">
                                    <span class="font-bold text-emerald-600 dark:text-emerald-400 text-[13px]">{{ formatRupiah(a.harga_satuan_perolehan) }}</span>
                                </td>

                                <!-- Kolom 9: Aksi -->
                                <td class="p-3 px-4 text-center">
                                    <div class="flex items-center justify-center gap-1.5">
                                        <Link :href="`/inventaris/${a.id}`" title="Detail"
                                            class="w-8 h-8 rounded-lg bg-slate-100 dark:bg-[#162032] hover:bg-emerald-50 dark:hover:bg-emerald-950/40 text-emerald-600 dark:text-emerald-400 border border-slate-200 dark:border-[#1f293d] inline-flex items-center justify-center transition-colors">
                                            <Eye class="w-4 h-4" />
                                        </Link>
                                        <button v-if="canManage && !isHabisPakai" @click="openTambahUnitModal(a)" title="Tambah Unit Baru untuk Aset Ini"
                                            class="w-8 h-8 rounded-lg bg-emerald-50 dark:bg-emerald-950/40 hover:bg-emerald-100 dark:hover:bg-emerald-900/50 text-emerald-600 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-800/60 inline-flex items-center justify-center transition-colors cursor-pointer">
                                            <PackagePlus class="w-4 h-4" />
                                        </button>
                                        <Link v-if="canManage" :href="`/inventaris/${a.id}/edit`" title="Edit"
                                            class="w-8 h-8 rounded-lg bg-slate-100 dark:bg-[#162032] hover:bg-yellow-50 dark:hover:bg-yellow-950/40 text-yellow-600 dark:text-yellow-400 border border-slate-200 dark:border-[#1f293d] inline-flex items-center justify-center transition-colors">
                                            <Edit class="w-4 h-4" />
                                        </Link>
                                        <button @click="openPrintModal(a)" title="Cetak QR"
                                            class="w-8 h-8 rounded-lg bg-slate-100 dark:bg-[#162032] hover:bg-violet-50 dark:hover:bg-violet-950/40 text-violet-600 dark:text-violet-400 border border-slate-200 dark:border-[#1f293d] inline-flex items-center justify-center transition-colors cursor-pointer">
                                            <Printer class="w-4 h-4" />
                                        </button>
                                        <button v-if="canManage" @click="hapus(a.id)" title="Hapus Data (Kesalahan Input)"
                                            class="w-8 h-8 rounded-lg bg-slate-100 dark:bg-[#162032] hover:bg-rose-50 dark:hover:bg-rose-950/40 text-rose-500 dark:text-rose-400 border border-slate-200 dark:border-[#1f293d] inline-flex items-center justify-center transition-colors cursor-pointer">
                                            <Trash2 class="w-4 h-4" />
                                        </button>
                                        <button v-if="canManage" @click="openPenghapusan(a)" title="Tindak Lanjut Penghapusan / Arsipkan"
                                            class="w-8 h-8 rounded-lg bg-amber-50 dark:bg-amber-950/40 hover:bg-amber-100 dark:hover:bg-amber-900/50 text-amber-600 dark:text-amber-400 border border-amber-200 dark:border-amber-800/60 inline-flex items-center justify-center transition-colors cursor-pointer">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4"/></svg>
                                        </button>
                                    </div>
                                </td>
                            </tr>

                            <!-- Empty state flat -->
                            <tr v-if="filtered.length === 0">
                                <td colspan="9" class="p-14 text-center text-slate-400 dark:text-slate-500">
                                    <Box class="w-10 h-10 text-slate-300 dark:text-slate-600 mx-auto mb-3" />
                                    <p class="font-semibold text-sm text-slate-600 dark:text-slate-300 mb-1">Aset modal tidak ditemukan</p>
                                    <p class="text-xs">Coba ubah filter atau kata kunci pencarian</p>
                                    <button @click="search='';filterState={kategori:'',tahun:'',jenis:'',kondisi:'',kode_barang:''}"
                                        class="mt-4 px-4 py-2 rounded-lg border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] hover:bg-slate-50 dark:hover:bg-[#1f293d] text-[13px] font-semibold text-slate-600 dark:text-slate-300 transition-colors cursor-pointer">
                                        Reset Filter
                                    </button>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>

            <!-- Mobile View -->
            <div class="block md:hidden bg-slate-50 dark:bg-[#0b0f19] p-4 transition-colors">
                <div class="flex flex-col gap-3">
                    <!-- Mobile Grouped View (Per Nama Aset) -->
                    <template v-if="modeTampilan === 'nama' && !isHabisPakai">
                        <div v-for="g in groupedAssets" :key="g.key" class="bg-white dark:bg-[#111827] rounded-xl border border-slate-200 dark:border-[#1f293d] p-4 shadow-sm flex flex-col gap-3 transition-colors">
                            <div class="flex justify-between items-start gap-2">
                                <div>
                                    <div class="flex items-center gap-2 mb-1.5 flex-wrap">
                                        <span class="font-mono text-xs font-semibold px-2 py-0.5 rounded bg-slate-100 dark:bg-[#162032] border border-slate-200 dark:border-[#1f293d] text-slate-700 dark:text-slate-200">
                                            {{ g.kode_barang || '-' }}
                                        </span>
                                        <span class="text-[11px] text-slate-700 dark:text-slate-300 font-semibold">{{ g.totalUnit }} Unit</span>
                                        <span v-if="g.regDisplay && g.regDisplay !== '-'" class="font-mono text-[10px] text-slate-400">Reg: {{ g.regDisplay }}</span>
                                    </div>
                                    <h4 class="font-bold text-slate-800 dark:text-slate-100 text-sm leading-tight mb-1">{{ g.nama }}</h4>
                                    <div class="flex items-center gap-2">
                                        <span class="text-[10px] text-slate-400 dark:text-slate-500">{{ g.kategori }}</span>
                                        <span v-if="g.merek_tipe" class="text-[10px] text-slate-400 dark:text-slate-500">• {{ g.merek_tipe }}</span>
                                    </div>
                                </div>
                            </div>

                            <div class="pt-3 border-t border-slate-100 dark:border-[#1f293d] grid grid-cols-2 gap-3">
                                <div>
                                    <span class="block text-[10px] text-slate-400 dark:text-slate-500 font-medium mb-0.5">Kondisi Fisik</span>
                                    <div class="flex flex-wrap gap-1">
                                        <span v-if="g.kondisiCount['Baik']" class="text-[9px] font-bold px-1.5 py-0.5 rounded bg-emerald-50 dark:bg-emerald-950/50 text-emerald-700 dark:text-emerald-400">
                                            {{ g.kondisiCount['Baik'] }} Baik
                                        </span>
                                        <span v-if="g.kondisiCount['Rusak Ringan']" class="text-[9px] font-bold px-1.5 py-0.5 rounded bg-amber-50 dark:bg-amber-950/50 text-amber-700 dark:text-amber-400">
                                            {{ g.kondisiCount['Rusak Ringan'] }} R. Ringan
                                        </span>
                                        <span v-if="g.kondisiCount['Rusak Berat']" class="text-[9px] font-bold px-1.5 py-0.5 rounded bg-rose-50 dark:bg-rose-950/50 text-rose-700 dark:text-rose-400">
                                            {{ g.kondisiCount['Rusak Berat'] }} R. Berat
                                        </span>
                                    </div>
                                </div>
                                <div>
                                    <span class="block text-[10px] text-slate-400 dark:text-slate-500 font-medium mb-0.5">Total Nilai</span>
                                    <span class="text-xs text-emerald-700 dark:text-emerald-400 font-bold">{{ formatRupiah(g.totalNilai) }}</span>
                                </div>
                                <div class="col-span-2">
                                    <span class="block text-[10px] text-slate-400 dark:text-slate-500 font-medium mb-0.5">Lokasi Ruangan</span>
                                    <span class="text-xs text-slate-800 dark:text-slate-200 font-bold">{{ g.ruanganDisplay }}</span>
                                </div>
                            </div>

                            <div class="pt-3 flex items-center justify-between mt-1 border-t border-slate-100 dark:border-[#1f293d]">
                                <Link :href="`/inventaris/modal/rincian?kode_barang=${encodeURIComponent(g.kode_barang || '')}&nama=${encodeURIComponent(g.nama)}`"
                                    class="text-xs font-bold text-emerald-600 dark:text-emerald-400 flex items-center gap-1 hover:underline">
                                    Lihat {{ g.totalUnit }} Unit
                                    <List class="w-3.5 h-3.5" />
                                </Link>
                                <div class="flex items-center gap-1.5">
                                    <button v-if="canManage" @click="openTambahUnitModal(g)" title="Tambah Unit Baru"
                                        class="px-2.5 py-1.5 rounded-lg bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-800/60 inline-flex items-center gap-1.5 text-xs font-bold cursor-pointer">
                                        <Plus class="w-3.5 h-3.5" />
                                        <span>Tambah Unit</span>
                                    </button>
                                    <Link :href="`/inventaris/${g.id}`" class="flex items-center justify-center w-8 h-8 rounded-lg bg-slate-100 dark:bg-[#162032] text-emerald-600 dark:text-emerald-400 border border-slate-200 dark:border-[#1f293d]">
                                        <Eye class="w-4 h-4" />
                                    </Link>
                                </div>
                            </div>
                        </div>

                        <div v-if="groupedAssets.length === 0" class="text-center p-8 bg-white dark:bg-[#111827] rounded-xl border border-slate-200 dark:border-[#1f293d]">
                            <Box class="w-10 h-10 text-slate-300 dark:text-slate-600 mx-auto mb-3" />
                            <p class="font-semibold text-sm text-slate-600 dark:text-slate-300 mb-1">Aset modal tidak ditemukan</p>
                        </div>
                    </template>

                    <!-- Mobile Flat View (Habis Pakai atau Mode Register) -->
                    <template v-else>
                        <div v-for="a in filtered" :key="a.id" class="bg-white dark:bg-[#111827] rounded-xl border border-slate-200 dark:border-[#1f293d] p-4 shadow-sm flex flex-col gap-3 transition-colors">
                            <div class="flex justify-between items-start gap-2">
                                <div>
                                    <div class="flex items-center gap-2 mb-1.5 flex-wrap">
                                        <span v-if="!isHabisPakai" class="font-mono font-bold text-emerald-600 dark:text-emerald-400 text-[10px] bg-emerald-50 dark:bg-emerald-950/50 px-2 py-1 rounded-md">{{ a.kode }}</span>
                                        <span v-if="!isHabisPakai && a.nomor_register" class="text-[10px] text-slate-600 dark:text-slate-300 font-semibold bg-slate-100 dark:bg-[#162032] border border-slate-200 dark:border-[#1f293d] px-2 py-0.5 rounded-md">Reg: {{ a.nomor_register }}</span>
                                        <span v-if="isHabisPakai && a.tanggal_kadaluarsa" class="text-[10px] text-amber-600 dark:text-amber-400 font-semibold bg-amber-50 dark:bg-amber-950/50 px-2 py-1 rounded-md">Exp: {{ a.tanggal_kadaluarsa }}</span>
                                    </div>
                                    <h4 class="font-bold text-slate-800 dark:text-slate-100 text-sm leading-tight mb-1">{{ a.nama }}</h4>
                                    <div class="flex items-center gap-2">
                                        <span class="text-[10px] text-slate-400 dark:text-slate-500">{{ a.kategori }}</span>
                                        <span v-if="a.merek_tipe" class="text-[10px] text-slate-400 dark:text-slate-500">• {{ a.merek_tipe }}</span>
                                    </div>
                                </div>
                            </div>

                            <!-- Card details for Habis Pakai -->
                            <div v-if="isHabisPakai" class="pt-3 border-t border-slate-100 dark:border-[#1f293d] grid grid-cols-2 gap-3">
                                <div>
                                    <span class="block text-[10px] text-slate-400 dark:text-slate-500 font-medium mb-0.5">Sisa Stok</span>
                                    <span class="text-xs text-slate-800 dark:text-slate-200 font-bold">{{ a.jumlah }} <span class="text-[10px] text-slate-400 dark:text-slate-500 font-normal">{{ a.satuan }}</span></span>
                                    <span v-if="a.satuan_kemasan && a.isi_per_kemasan > 1" class="block text-[9.5px] text-emerald-600 font-medium">
                                        {{ formatKemasanInfo(a.jumlah, a.isi_per_kemasan, a.satuan_kemasan, a.satuan) }}
                                    </span>
                                </div>
                                <div>
                                    <span class="block text-[10px] text-slate-400 dark:text-slate-500 font-medium mb-0.5">Total Nilai</span>
                                    <span class="text-xs text-emerald-700 dark:text-emerald-400 font-bold">{{ formatRupiah(a.nilai_perolehan) }}</span>
                                </div>
                                <div class="col-span-2">
                                    <span class="block text-[10px] text-slate-400 dark:text-slate-500 font-medium mb-0.5">Lokasi Gudang/Ruang</span>
                                    <span class="text-xs text-slate-800 dark:text-slate-200 font-bold">{{ a.ruangan }}</span>
                                </div>
                            </div>

                            <!-- Card details for Modal -->
                            <div v-else class="pt-3 border-t border-slate-100 dark:border-[#1f293d] grid grid-cols-2 gap-3">
                                <div>
                                    <span class="block text-[10px] text-slate-400 dark:text-slate-500 font-medium mb-0.5">Kondisi Fisik</span>
                                    <span class="text-xs font-semibold whitespace-nowrap" :style="`color:${kondisiConfig[a.kondisi]?.color || '#64748b'};`">{{ a.kondisi }}</span>
                                </div>
                                <div>
                                    <span class="block text-[10px] text-slate-400 dark:text-slate-500 font-medium mb-0.5">Nilai Perolehan</span>
                                    <span class="text-xs text-emerald-700 dark:text-emerald-400 font-bold">{{ formatRupiah(a.harga_satuan_perolehan) }}</span>
                                </div>
                                <div class="col-span-2">
                                    <span class="block text-[10px] text-slate-400 dark:text-slate-500 font-medium mb-0.5">Ruangan</span>
                                    <span class="text-xs text-slate-800 dark:text-slate-200 font-bold">{{ a.ruangan }}</span>
                                </div>
                            </div>

                            <div class="pt-3 flex items-center justify-end gap-2 mt-1 border-t border-slate-100 dark:border-[#1f293d]">
                                <button v-if="canManage && isHabisPakai" @click="openRestockModal(a)" title="Tambah Stok Masuk (Restock)"
                                    class="flex items-center justify-center w-9 h-9 rounded-lg bg-emerald-50 dark:bg-emerald-950/40 text-emerald-600 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-800/60 cursor-pointer">
                                    <PackagePlus class="w-4 h-4" />
                                </button>
                                <button v-if="canManage && !isHabisPakai" @click="openTambahUnitModal(a)" title="Tambah Unit Baru"
                                    class="flex items-center justify-center w-9 h-9 rounded-lg bg-emerald-50 dark:bg-emerald-950/40 text-emerald-600 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-800/60 cursor-pointer">
                                    <PackagePlus class="w-4 h-4" />
                                </button>
                                <Link :href="`/inventaris/${a.id}`" class="flex items-center justify-center w-9 h-9 rounded-lg bg-slate-100 dark:bg-[#162032] text-emerald-600 dark:text-emerald-400 border border-slate-200 dark:border-[#1f293d]">
                                    <Eye class="w-4 h-4" />
                                </Link>
                                <Link v-if="canManage" :href="`/inventaris/${a.id}/edit`" class="flex items-center justify-center w-9 h-9 rounded-lg bg-slate-100 dark:bg-[#162032] text-yellow-600 dark:text-yellow-400 border border-slate-200 dark:border-[#1f293d]">
                                    <Edit class="w-4 h-4" />
                                </Link>
                                <button v-if="!isHabisPakai" @click="openPrintModal(a)" class="flex items-center justify-center w-9 h-9 rounded-lg bg-slate-100 dark:bg-[#162032] text-violet-600 dark:text-violet-400 border border-slate-200 dark:border-[#1f293d] cursor-pointer">
                                    <Printer class="w-4 h-4" />
                                </button>
                                <button v-if="canManage" @click="hapus(a.id)" class="flex items-center justify-center w-9 h-9 rounded-lg bg-slate-100 dark:bg-[#162032] text-rose-500 dark:text-rose-400 border border-slate-200 dark:border-[#1f293d] cursor-pointer">
                                    <Trash2 class="w-4 h-4" />
                                </button>
                            </div>
                        </div>

                        <div v-if="filtered.length === 0" class="text-center p-8 bg-white dark:bg-[#111827] rounded-xl border border-slate-200 dark:border-[#1f293d]">
                            <Box class="w-10 h-10 text-slate-300 dark:text-slate-600 mx-auto mb-3" />
                            <p class="font-semibold text-sm text-slate-600 dark:text-slate-300 mb-1">Data tidak ditemukan</p>
                        </div>
                    </template>
                </div>
            </div>

            <!-- Pagination bar -->
            <div class="p-3.5 sm:px-5 border-t border-slate-100 dark:border-[#1f293d] flex items-center justify-between flex-wrap gap-2.5 bg-white dark:bg-[#111827] transition-colors">
                <p class="text-xs text-slate-400 dark:text-slate-500 m-0">
                    Menampilkan <strong class="text-slate-700 dark:text-slate-200">{{ modeTampilan === 'nama' && !isHabisPakai ? groupedAssets.length : filtered.length }}</strong> dari <strong class="text-slate-700 dark:text-slate-200">{{ modeTampilan === 'nama' && !isHabisPakai ? groupedAssets.length : assets.length }}</strong> {{ isHabisPakai ? 'barang' : (modeTampilan === 'nama' ? 'nama aset' : 'unit aset') }}
                </p>
                <div class="flex gap-1.5">
                    <button class="px-3 py-1.5 rounded-lg border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] text-xs font-medium text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-[#1f293d] transition-colors cursor-pointer">‹ Sebelumnya</button>
                    <button class="px-3 py-1.5 rounded-lg border-none bg-[#499a13] text-xs font-semibold text-white cursor-pointer">1</button>
                    <button class="px-3 py-1.5 rounded-lg border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] text-xs font-medium text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-[#1f293d] transition-colors cursor-pointer">Berikutnya ›</button>
                </div>
            </div>
        </div>

        <!-- Modal rincian has been moved to Rincian.vue -->

        <!-- Modal: Cetak QR -->
        <div v-if="printModalAsset"
            class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm z-50 flex items-center justify-center p-5 no-print"
            @click.self="closePrintModal">
            <div class="bg-white dark:bg-[#111827] border border-slate-200 dark:border-[#1f293d] rounded-2xl max-w-sm w-full shadow-2xl overflow-hidden transition-colors">

                <!-- Header -->
                <div class="flex items-center justify-between p-4 px-5 border-b border-slate-100 dark:border-[#1f293d]">
                    <p class="text-[15px] font-bold text-slate-900 dark:text-slate-100 m-0">Kode QR Aset</p>
                    <button @click="closePrintModal"
                        class="w-7 h-7 rounded-lg border-none bg-slate-100 dark:bg-[#162032] text-slate-500 dark:text-slate-400 hover:bg-slate-200 dark:hover:bg-[#1f293d] flex items-center justify-center transition-colors cursor-pointer">
                        <X class="w-4 h-4" />
                    </button>
                </div>

                <!-- Body -->
                <div class="p-6 px-5">
                    <!-- QR print area -->
                    <div id="qr-print-area" class="text-center">
                        <div class="w-44 h-44 mx-auto mb-4 bg-white border border-slate-200 dark:border-[#1f293d] rounded-xl shadow-sm flex items-center justify-center p-3 box-border">
                            <img v-if="printModalQrUrl" :src="printModalQrUrl" :alt="`QR ${printModalAsset.kode}`" class="w-full h-full object-contain" />
                            <div v-else class="text-xs text-slate-400">Menyiapkan QR...</div>
                        </div>

                        <!-- Info aset -->
                        <p class="text-[15px] font-bold text-slate-900 dark:text-slate-100 mb-1">{{ printModalAsset.nama }}</p>

                        <div class="inline-flex items-center gap-1.5 bg-slate-100 dark:bg-[#162032] border border-slate-200 dark:border-[#1f293d] px-2.5 py-1 rounded-md mb-2.5">
                            <span class="font-mono text-xs font-bold text-slate-700 dark:text-slate-200">{{ printModalAsset.qr_code || printModalAsset.kode }}</span>
                        </div>

                        <div class="flex items-center justify-center gap-1.5">
                            <MapPin class="w-3.5 h-3.5 text-slate-400" />
                            <span class="text-xs text-slate-500 dark:text-slate-400">{{ printModalAsset.ruangan }}</span>
                        </div>
                    </div>
                </div>

                <!-- Footer: aksi -->
                <div class="flex gap-2 p-4 px-5 border-t border-slate-100 dark:border-[#1f293d]">
                    <button @click="downloadQr(printModalAsset)"
                        :disabled="!printModalQrUrl"
                        class="flex-1 inline-flex items-center justify-center gap-1.5 py-2 px-3 rounded-xl border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] hover:bg-slate-50 dark:hover:bg-[#1e293b] text-[13px] font-semibold text-slate-700 dark:text-slate-200 transition-colors cursor-pointer disabled:opacity-50">
                        <Download class="w-4 h-4 text-slate-600 dark:text-slate-300" />
                        Unduh PNG
                    </button>
                    <button @click="printQr"
                        class="flex-1 inline-flex items-center justify-center gap-1.5 py-2 px-3 rounded-xl border-none bg-slate-800 dark:bg-[#1f293d] hover:bg-slate-900 dark:hover:bg-[#283652] text-[13px] font-semibold text-white transition-colors cursor-pointer">
                        <Printer class="w-4 h-4 text-white" />
                        Cetak
                    </button>
                </div>
            </div>
        </div>

        <!-- Modal: Pilih Format Export -->
        <div v-if="showExportModal"
            class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm z-50 flex items-center justify-center p-5 no-print"
            @click.self="showExportModal = false">
            <div class="bg-white dark:bg-[#111827] border border-slate-200 dark:border-[#1f293d] rounded-2xl max-w-sm w-full shadow-2xl overflow-hidden transition-colors">
                
                <div class="p-5 border-b border-slate-100 dark:border-[#1f293d] flex justify-between items-center">
                    <h3 class="text-base font-bold text-slate-900 dark:text-slate-100 m-0">Format Unduh {{ exportType === 'pdf' ? 'PDF' : 'Excel' }}</h3>
                    <button @click="showExportModal = false"
                        class="w-7 h-7 rounded-lg border-none bg-slate-100 dark:bg-[#162032] text-slate-500 dark:text-slate-400 hover:bg-slate-200 dark:hover:bg-[#1f293d] flex items-center justify-center transition-colors cursor-pointer">
                        <X class="w-4 h-4" />
                    </button>
                </div>

                <div class="p-5">
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0 mb-4">Silakan pilih format laporan yang ingin Anda unduh:</p>
                    
                    <div class="flex bg-slate-100 dark:bg-[#162032] rounded-xl p-1 gap-1 border border-slate-200/50 dark:border-[#1f293d]">
                        <button @click="exportFormat = 'nama'"
                            class="flex-1 py-2 px-3 rounded-lg border-none text-[13px] font-semibold flex items-center justify-center gap-2 transition-all cursor-pointer"
                            :class="exportFormat === 'nama' ? 'bg-white dark:bg-[#111827] text-[#499a13] shadow-sm' : 'bg-transparent text-slate-500 dark:text-slate-400'">
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg>
                            Per Nama Aset
                        </button>
                        
                        <button @click="exportFormat = 'register'"
                            class="flex-1 py-2 px-3 rounded-lg border-none text-[13px] font-semibold flex items-center justify-center gap-2 transition-all cursor-pointer"
                            :class="exportFormat === 'register' ? 'bg-white dark:bg-[#111827] text-[#499a13] shadow-sm' : 'bg-transparent text-slate-500 dark:text-slate-400'">
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 10h16M4 14h16M4 18h16"/></svg>
                            Per Kode & Register
                        </button>
                    </div>

                    <div class="mt-4 p-3 bg-slate-50 dark:bg-[#162032]/60 rounded-xl border border-dashed border-slate-200 dark:border-[#1f293d]">
                        <p v-if="exportFormat === 'nama'" class="text-xs text-slate-500 dark:text-slate-400 m-0 leading-relaxed">Dikelompokkan per nama aset, menampilkan jumlah total unit dan total nilai keseluruhan. Cocok untuk rekapitulasi cepat.</p>
                        <p v-if="exportFormat === 'register'" class="text-xs text-slate-500 dark:text-slate-400 m-0 leading-relaxed">Menampilkan semua unit secara terpisah dengan nomor register dan kode barang yang berbeda-beda. Cocok untuk audit rinci.</p>
                    </div>
                </div>

                <div class="p-4 px-5 bg-slate-50 dark:bg-[#111827] border-t border-slate-100 dark:border-[#1f293d] flex justify-end gap-2.5">
                    <button @click="showExportModal = false"
                        class="px-4 py-2 rounded-lg border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] text-[13px] font-semibold text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-[#1e293b] transition-colors cursor-pointer">
                        Batal
                    </button>
                    <button @click="executeExport"
                        class="px-4 py-2 rounded-lg border-none bg-[#499a13] hover:bg-[#3d820f] text-[13px] font-semibold text-white transition-colors cursor-pointer shadow-sm">
                        Unduh Sekarang
                    </button>
                </div>
            </div>
        </div>

        <!-- Modal Konfirmasi Hapus -->
        <ConfirmModal 
            :show="showConfirmModal" 
            title="Hapus Data Aset (Permanen)" 
            message="Yakin ingin menghapus aset ini? Tombol ini sebaiknya hanya digunakan untuk menghapus kesalahan input data. Untuk aset yang usang, silakan gunakan fitur Tindak Lanjut Penghapusan." 
            @close="showConfirmModal = false; itemToDelete = null" 
            @confirm="processHapus" 
        />

        <!-- Modal Pengajuan Penghapusan Aset -->
        <div v-if="showPenghapusanModal" class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm z-50 flex items-center justify-center p-5 no-print">
            <div class="bg-white dark:bg-[#111827] border border-slate-200 dark:border-[#1f293d] rounded-2xl w-full max-w-lg shadow-2xl overflow-hidden transition-colors">
                <div class="p-5 px-6 border-b border-slate-100 dark:border-[#1f293d] flex items-center justify-between">
                    <div class="flex items-center gap-2.5">
                        <div class="w-9 h-9 rounded-xl bg-amber-50 dark:bg-amber-950/50 flex items-center justify-center text-amber-600 dark:text-amber-400">
                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4"/></svg>
                        </div>
                        <h3 class="text-base font-bold text-slate-900 dark:text-slate-100 m-0">Tindak Lanjut Penghapusan</h3>
                    </div>
                    <button @click="showPenghapusanModal = false" class="text-slate-400 hover:text-rose-500 transition-colors cursor-pointer border-none bg-transparent">
                        <X class="w-5 h-5" />
                    </button>
                </div>

                <form @submit.prevent="submitPenghapusan">
                    <div class="p-6 flex flex-col gap-4">
                        <div class="bg-slate-50 dark:bg-[#162032] border border-slate-200 dark:border-[#1f293d] rounded-xl p-4">
                            <p class="text-xs text-slate-500 dark:text-slate-400 font-semibold mb-1">Aset yang akan ditindak lanjuti:</p>
                            <p class="text-sm font-bold text-slate-900 dark:text-slate-100 m-0">{{ asetPenghapusan?.nama }}</p>
                            <p class="font-mono text-xs text-[#499a13] font-bold mt-1 m-0">{{ asetPenghapusan?.kode || asetPenghapusan?.kode_barang }}</p>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-200 mb-2">Alasan Penghapusan & Arsip <span class="text-rose-500">*</span></label>
                            <textarea v-model="formPenghapusan.alasan" required rows="4" placeholder="Misal: Umur ekonomis telah habis / Barang rusak berat..."
                                class="w-full p-3 rounded-xl border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] text-xs text-slate-800 dark:text-slate-100 placeholder-slate-400 outline-none focus:border-[#499a13] dark:focus:border-[#499a13] transition-colors resize-vertical"></textarea>
                        </div>
                        
                        <div class="bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800/60 rounded-xl p-3 flex gap-2.5">
                            <FileText class="w-5 h-5 text-amber-600 dark:text-amber-400 shrink-0" />
                            <p class="text-xs text-amber-800 dark:text-amber-300 leading-relaxed m-0"><strong>Info:</strong> Fitur ini digunakan untuk aset yang memang sudah habis masa pakai / rusak. Data tidak dihapus permanen, melainkan dipindah ke Arsip Penghapusan Aset.</p>
                        </div>
                    </div>

                    <div class="p-4 px-6 border-t border-slate-100 dark:border-[#1f293d] flex justify-end gap-2.5 bg-slate-50 dark:bg-[#111827]">
                        <button type="button" @click="showPenghapusanModal = false" class="px-4 py-2 rounded-xl bg-white dark:bg-[#162032] border border-slate-200 dark:border-[#1f293d] text-xs font-bold text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-[#1e293b] transition-colors cursor-pointer">
                            Batal
                        </button>
                        <button type="submit" :disabled="formPenghapusan.processing" class="px-4 py-2 rounded-xl bg-amber-600 hover:bg-amber-700 border-none text-xs font-bold text-white cursor-pointer flex items-center gap-1.5 transition-colors disabled:opacity-70 disabled:cursor-not-allowed">
                            <span v-if="formPenghapusan.processing">Memproses...</span>
                            <span v-else>{{ role === 'waka' || role === 'admin' ? 'Proses Arsipkan' : 'Ajukan Penghapusan' }}</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal Restock / Tambah Stok Masuk BHP -->
        <RestockBhpModal 
            :show="showRestockModal" 
            :asset="restockAsset" 
            @close="showRestockModal = false" 
            @success="handleRestockSuccess" 
        />

        <!-- Modal Tambah Unit Baru (Aset Modal) -->
        <TambahUnitModal 
            :show="showTambahUnitModal" 
            :asset="tambahUnitAsset" 
            :ruangan-list="ruanganList"
            @close="showTambahUnitModal = false" 
            @success="handleTambahUnitSuccess" 
        />
        
    </AuthenticatedLayout>
</template>

<style>
@media print {
    body * { visibility: hidden; }
    #qr-print-area, #qr-print-area * { visibility: visible; }
    #qr-print-area {
        position: fixed;
        top: 50%;
        left: 50%;
        transform: translate(-50%, -50%);
    }
}
</style>