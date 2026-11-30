<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { ref, computed } from 'vue';
import { Eye, Edit, Printer, Trash2, Box, ArrowLeft, Search, List, Plus, PackagePlus } from 'lucide-vue-next';
import { router, useForm, usePage } from '@inertiajs/vue3';
import TambahUnitModal from '@/Components/TambahUnitModal.vue';
import { showConfirm, showSuccess } from '@/Utils/alert';

const props = defineProps({
    namaAset: { type: String, required: true },
    kodeBarang: { type: String, default: '-' },
    units: { type: Array, default: () => [] },
    ruanganList: { type: Array, default: () => [] },
    baseAsset: { type: Object, default: null }
});

const totalUnitCount = computed(() => props.units.reduce((acc, u) => acc + (Number(u.jumlah) || 1), 0));

const searchQuery = ref('');

const showTambahUnitModal = ref(false);
const assetForTambahUnit = computed(() => {
    const firstUnit = props.units && props.units.length > 0 ? props.units[0] : {};
    const base = props.baseAsset || firstUnit;
    return {
        id: base.id || firstUnit.id,
        nama: props.namaAset,
        kode_barang: props.kodeBarang,
        kategori: base.kategori || firstUnit.kategori,
        merek_tipe: base.merek_tipe || firstUnit.merek_tipe,
        spesifikasi: base.spesifikasi || firstUnit.spesifikasi,
        harga_satuan_perolehan: base.harga_satuan_perolehan || firstUnit.harga_satuan_perolehan,
        satuan: base.satuan || firstUnit.satuan || 'Unit',
        cara_perolehan: base.cara_perolehan || firstUnit.cara_perolehan,
        ruangan_id: base.ruangan_id || firstUnit.ruangan_id,
        units: props.units
    };
});

const openTambahUnitModal = () => {
    showTambahUnitModal.value = true;
};

const handleTambahUnitSuccess = () => {
    showSuccess('Unit baru berhasil ditambahkan.');
};

const page = usePage();
const role = computed(() => page.props.auth.user?.role ?? 'user');
const isProgramKeahlian = computed(() => role.value === 'kaprog');
const canManage = computed(() => {
    if (['admin', 'sarpras'].includes(role.value)) return true;
    if (['kaprog', 'waka'].includes(role.value)) return false;
    if (role.value === 'operator') {
        const perms = page.props.auth?.user?.tipe_user?.permissions || page.props.auth?.user?.tipeUser?.permissions || [];
        return perms.includes('*') || perms.includes('inventaris_modal_kelola');
    }
    return false;
});

async function hapus(id) {
    const result = await showConfirm({
        title: 'Konfirmasi Hapus',
        text: 'Apakah Anda yakin ingin menghapus unit aset ini? Tindakan ini tidak dapat dibatalkan.',
        icon: 'warning',
        isDanger: true,
        confirmText: 'Ya, Hapus',
        cancelText: 'Batal'
    });

    if (result.isConfirmed) {
        router.delete(`/inventaris/${id}`);
    }
}

const showPenghapusanModal = ref(false);
const asetPenghapusan = ref(null);
const formPenghapusan = useForm({
    aset_id: '',
    alasan: '',
});

const openPenghapusan = (item) => {
    asetPenghapusan.value = item;
    formPenghapusan.aset_id = item.id;
    formPenghapusan.alasan = 'Umur ekonomis telah habis / aset rusak berat.';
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

const formatRupiah = (value) => {
    if (!value && value !== 0) return '-';
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        minimumFractionDigits: 0,
        maximumFractionDigits: 0
    }).format(value);
};
</script>

<template>
    <Head :title="`Rincian - ${namaAset}`" />
    <AuthenticatedLayout page-title="Inventaris Aset Modal">

        <!-- Header -->
        <div class="flex items-center justify-between flex-wrap gap-4 mb-6">
            <div class="flex items-center gap-3">
                <Link href="/inventaris/modal" class="w-9 h-9 rounded-xl bg-white dark:bg-[#162032] border border-slate-200 dark:border-[#1f293d] inline-flex items-center justify-center text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-[#1f293d] transition-colors no-underline">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
                </Link>
                <div>
                    <div class="flex items-center gap-2 mb-1 flex-wrap">
                        <span v-if="kodeBarang && kodeBarang !== '-'" class="font-mono text-xs font-bold text-slate-700 dark:text-slate-200 bg-slate-100 dark:bg-[#162032] border border-slate-200 dark:border-[#1f293d] px-2.5 py-0.5 rounded-md">
                            Kode: {{ kodeBarang }}
                        </span>
                        <h2 class="text-xl font-extrabold text-slate-900 dark:text-slate-100 m-0 leading-tight">{{ namaAset }}</h2>
                    </div>
                    <p class="text-xs text-slate-500 dark:text-slate-400 m-0">
                        Menampilkan <strong class="text-slate-700 dark:text-slate-200">{{ totalUnitCount }}</strong> unit fisik terdaftar (dalam <strong class="text-slate-700 dark:text-slate-200">{{ units.length }}</strong> entri registrasi).
                    </p>
                </div>
            </div>

            <!-- Tombol Tambah Unit Baru -->
            <button 
                v-if="canManage" 
                @click="openTambahUnitModal" 
                type="button"
                class="px-4 py-2 rounded-xl bg-[#499a13] hover:bg-[#3d8210] text-white font-bold text-xs inline-flex items-center gap-2 shadow-sm transition-colors cursor-pointer"
            >
                <Plus class="w-4 h-4" />
                <span>+ Tambah Unit Baru</span>
            </button>
        </div>

        <!-- Tabel List Register -->
        <div class="bg-white dark:bg-[#111827] rounded-2xl border border-slate-200 dark:border-[#1f293d] shadow-sm overflow-hidden transition-colors">
            <div class="p-4 px-6 border-b border-slate-100 dark:border-[#1f293d] flex items-center justify-between bg-slate-50/50 dark:bg-[#162032]/40">
                <h3 class="m-0 text-sm font-bold text-slate-900 dark:text-slate-100 flex items-center gap-2">
                    <List class="w-4 h-4 text-emerald-600 dark:text-emerald-400" />
                    Daftar Unit Register Fisik
                </h3>
            </div>
            
            <div class="overflow-x-auto">
                <table class="w-full border-collapse text-[13px]">
                    <thead>
                        <tr class="bg-slate-50 dark:bg-[#162032] border-b border-slate-200 dark:border-[#1f293d] text-slate-500 dark:text-slate-400 text-[11px] text-left">
                            <th class="py-3.5 px-6 font-bold whitespace-nowrap">REGISTER & KODE UNIT</th>
                            <th class="py-3.5 px-6 font-bold whitespace-nowrap">MEREK / SPESIFIKASI</th>
                            <th class="py-3.5 px-6 font-bold whitespace-nowrap">TAHUN & ASAL</th>
                            <th class="py-3.5 px-6 font-bold whitespace-nowrap">HARGA / NILAI</th>
                            <th class="py-3.5 px-6 font-bold whitespace-nowrap">LOKASI RUANGAN</th>
                            <th class="py-3.5 px-6 font-bold whitespace-nowrap">KONDISI FISIK</th>
                            <th class="py-3.5 px-6 font-bold text-center whitespace-nowrap">AKSI</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="unit in units" :key="unit.id" class="border-b border-slate-100 dark:border-[#1f293d] hover:bg-slate-50 dark:hover:bg-[#162032]/70 transition-colors">
                            <td class="py-3.5 px-6">
                                <div class="flex items-center gap-2 mb-1 flex-wrap">
                                    <span class="inline-block px-2.5 py-0.5 rounded bg-emerald-50 dark:bg-emerald-950/50 text-emerald-700 dark:text-emerald-400 font-mono text-xs font-bold border border-emerald-100 dark:border-emerald-900/40">
                                        Reg. {{ unit.nomor_register || '-' }}
                                    </span>
                                    <span v-if="unit.jumlah > 1" class="inline-block px-2 py-0.5 rounded bg-sky-50 dark:bg-sky-950/50 text-sky-700 dark:text-sky-300 text-[11px] font-bold border border-sky-100 dark:border-sky-900/40">
                                        {{ unit.jumlah }} {{ unit.satuan || 'Unit' }} (Kolektif)
                                    </span>
                                </div>
                                <div class="font-mono text-[11px] text-slate-500 dark:text-slate-400">
                                    {{ unit.kode || ((unit.kode_barang || kodeBarang) + '.' + unit.nomor_register) }}
                                </div>
                            </td>
                            <td class="py-3.5 px-6 max-w-[200px]">
                                <div class="font-semibold text-slate-800 dark:text-slate-200 mb-0.5">{{ unit.merek_tipe || '-' }}</div>
                                <div class="text-xs text-slate-400 dark:text-slate-500 truncate" :title="unit.spesifikasi">{{ unit.spesifikasi || '-' }}</div>
                            </td>
                            <td class="py-3.5 px-6">
                                <div class="font-semibold text-slate-800 dark:text-slate-200 mb-0.5">{{ unit.tahun_pengadaan || '-' }}</div>
                                <div class="text-xs text-slate-400 dark:text-slate-500">{{ unit.cara_perolehan || '-' }}</div>
                            </td>
                            <td class="py-3.5 px-6 font-bold text-emerald-600 dark:text-emerald-400">
                                <div>{{ formatRupiah(unit.nilai_perolehan || (unit.harga_satuan_perolehan * (unit.jumlah || 1))) }}</div>
                                <div v-if="unit.jumlah > 1" class="text-[11px] font-normal text-slate-400 dark:text-slate-500">
                                    @ {{ formatRupiah(unit.harga_satuan_perolehan) }} / {{ unit.satuan || 'Unit' }}
                                </div>
                            </td>
                            <td class="py-3.5 px-6 text-slate-600 dark:text-slate-300">
                                <div class="flex items-center gap-1.5 text-xs">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" class="text-slate-400"><path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                    {{ unit.ruangan }}
                                </div>
                            </td>
                            <td class="py-3.5 px-6">
                                <span class="text-xs font-semibold whitespace-nowrap"
                                    :class="unit.kondisi.toLowerCase().includes('rusak berat') ? 'text-rose-600 dark:text-rose-400' : (unit.kondisi.toLowerCase().includes('rusak ringan') ? 'text-amber-600 dark:text-amber-400' : 'text-emerald-600 dark:text-emerald-400')">
                                    {{ unit.kondisi }}
                                </span>
                            </td>
                            <td class="py-3.5 px-6">
                                <div class="flex items-center justify-center gap-1.5">
                                    <Link :href="`/inventaris/${unit.id}`" class="flex items-center justify-center w-8 h-8 rounded-lg bg-slate-100 dark:bg-[#162032] border border-slate-200 dark:border-[#1f293d] text-emerald-600 dark:text-emerald-400 hover:bg-emerald-50 dark:hover:bg-emerald-950/40 transition-colors" title="Detail Unit">
                                        <Eye class="w-4 h-4" />
                                    </Link>
                                    <Link v-if="canManage" :href="`/inventaris/${unit.id}/edit`" class="flex items-center justify-center w-8 h-8 rounded-lg bg-slate-100 dark:bg-[#162032] border border-slate-200 dark:border-[#1f293d] text-amber-600 dark:text-amber-400 hover:bg-amber-50 dark:hover:bg-amber-950/40 transition-colors" title="Edit Unit">
                                        <Edit class="w-4 h-4" />
                                    </Link>
                                    <button v-if="canManage" @click="hapus(unit.id)" class="flex items-center justify-center w-8 h-8 rounded-lg bg-slate-100 dark:bg-[#162032] border border-slate-200 dark:border-[#1f293d] text-rose-500 dark:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-950/40 transition-colors cursor-pointer" title="Hapus Data (Kesalahan Input)">
                                        <Trash2 class="w-4 h-4" />
                                    </button>
                                    <button v-if="canManage" @click="openPenghapusan(unit)" class="flex items-center justify-center w-8 h-8 rounded-lg bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800/60 text-amber-600 dark:text-amber-400 hover:bg-amber-100 dark:hover:bg-amber-900/50 transition-colors cursor-pointer" title="Tindak Lanjut Penghapusan / Arsipkan">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4"/></svg>
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <tr v-if="units.length === 0">
                            <td colspan="7" class="p-12 text-center text-slate-400 dark:text-slate-500">
                                <Box class="w-12 h-12 text-slate-300 dark:text-slate-600 mx-auto mb-4" />
                                <p class="font-semibold text-slate-600 dark:text-slate-300 m-0">Tidak ada unit untuk aset ini.</p>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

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
                            <p class="text-sm font-bold text-slate-900 dark:text-slate-100 m-0">{{ asetPenghapusan?.nama || asetPenghapusan?.nama_aset }}</p>
                            <p class="font-mono text-xs text-[#499a13] font-bold mt-1 m-0">{{ asetPenghapusan?.kode || asetPenghapusan?.kode_barang }} - {{ asetPenghapusan?.nomor_register }}</p>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-200 mb-2">Alasan Penghapusan & Arsip <span class="text-rose-500">*</span></label>
                            <textarea v-model="formPenghapusan.alasan" required rows="4" placeholder="Misal: Umur ekonomis telah habis / Barang rusak berat..."
                                class="w-full p-3 rounded-xl border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] text-xs text-slate-800 dark:text-slate-100 placeholder-slate-400 outline-none focus:border-[#499a13] dark:focus:border-[#499a13] transition-colors resize-vertical"></textarea>
                        </div>
                        
                        <div class="bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800/60 rounded-xl p-3 flex gap-2.5">
                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" class="text-amber-600 dark:text-amber-400 shrink-0"><path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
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

        <!-- Modal Tambah Unit Baru (Aset Modal) -->
        <TambahUnitModal 
            :show="showTambahUnitModal" 
            :asset="assetForTambahUnit" 
            :ruangan-list="ruanganList"
            @close="showTambahUnitModal = false" 
            @success="handleTambahUnitSuccess" 
        />
    </AuthenticatedLayout>
</template>
