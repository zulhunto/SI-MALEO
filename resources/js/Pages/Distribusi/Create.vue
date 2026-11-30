<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import SearchableSelect from '@/Components/SearchableSelect.vue';
import SignaturePad from '@/Components/SignaturePad.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { computed } from 'vue';
import { 
    ArrowLeft, 
    Save, 
    Plus, 
    Trash2, 
    Box, 
    Building2, 
    UserCheck, 
    PenTool,
    Info 
} from 'lucide-vue-next';
import { useToast } from '@/Composables/useToast';

const { addToast } = useToast();

const props = defineProps({
    asetsProp:    { type: Array, default: () => [] },
    ruangansProp: { type: Array, default: () => [] },
    gurusProp:    { type: Array, default: () => [] },
});

const form = useForm({
    items: [
        { aset_id: '', jumlah: 1 }
    ],
    ke_ruangan_id: '',
    tanggal_distribusi: new Date().toISOString().split('T')[0],
    nama_pihak_kedua: '',
    jabatan_pihak_kedua: '',
    ttd_pihak_kedua: '',
});

// Opsi aset per baris (mengecualikan aset yang sudah dipilih pada baris lain)
function getOptionsForRow(currentIndex) {
    const selectedIdsOtherRows = form.items
        .filter((_, idx) => idx !== currentIndex)
        .map(it => it.aset_id)
        .filter(Boolean);

    return (props.asetsProp || [])
        .filter(a => !selectedIdsOtherRows.includes(a.id))
        .map(a => ({
            id: a.id,
            nama: a.nama_aset,
            sublabel: `${a.kode_aset || '-'} • Tersedia: ${a.jumlah ?? 1} unit (${a.kondisi || 'Baik'})`,
            jumlah: a.jumlah ?? 1,
            raw: a
        }));
}

const canAddItem = computed(() => {
    return props.asetsProp.length > 0 && form.items.length < props.asetsProp.length;
});

function addItem() {
    if (!canAddItem.value) {
        addToast('Semua aset yang belum ditempatkan sudah dimasukkan ke daftar item.', 'info');
        return;
    }
    form.items.push({ aset_id: '', jumlah: 1 });
}

function removeItem(index) {
    if (form.items.length > 1) {
        form.items.splice(index, 1);
    }
}

function getAsetJumlah(aset_id) {
    const aset = props.asetsProp.find(a => a.id === aset_id);
    return aset ? (aset.jumlah || 1) : 1;
}

function handleAsetSelect(val, item) {
    if (typeof val === 'object' && val !== null) {
        item.aset_id = val.id;
        const max = val.jumlah || 1;
        if (item.jumlah > max) item.jumlah = max;
    } else {
        item.aset_id = val;
        const found = props.asetsProp.find(a => a.id === val);
        const max = found ? (found.jumlah || 1) : 1;
        if (item.jumlah > max) item.jumlah = max;
    }
}

function submit() {
    if (props.asetsProp.length === 0) {
        addToast('Tidak ada aset yang tersedia untuk didistribusikan.', 'warning');
        return;
    }

    // Validasi baris item
    const selectedAsetIds = new Set();
    for (let i = 0; i < form.items.length; i++) {
        const row = form.items[i];
        if (!row.aset_id) {
            addToast(`Pilih aset pada item baris ke-${i + 1}.`, 'warning');
            return;
        }
        if (selectedAsetIds.has(row.aset_id)) {
            addToast(`Item baris ke-${i + 1} duplikat. Aset yang sama tidak boleh dipilih lebih dari sekali.`, 'warning');
            return;
        }
        selectedAsetIds.add(row.aset_id);

        if (!row.jumlah || row.jumlah < 1) {
            addToast(`Jumlah aset pada baris ke-${i + 1} minimal 1 unit.`, 'warning');
            return;
        }
        const maxStock = getAsetJumlah(row.aset_id);
        if (row.jumlah > maxStock) {
            addToast(`Jumlah distribusi baris ke-${i + 1} melebihi sisa stok (${maxStock} unit).`, 'warning');
            return;
        }
    }

    if (!form.ke_ruangan_id) {
        addToast('Silakan tentukan ruangan tujuan distribusi.', 'warning');
        return;
    }

    if (!form.nama_pihak_kedua || !form.nama_pihak_kedua.trim()) {
        addToast('Nama pihak kedua (penerima BAST) wajib diisi.', 'warning');
        return;
    }

    if (!form.jabatan_pihak_kedua || !form.jabatan_pihak_kedua.trim()) {
        addToast('Jabatan pihak kedua (penerima) wajib diisi.', 'warning');
        return;
    }

    form.post('/distribusi', {
        onError: (errs) => {
            const firstErr = Object.values(errs)[0];
            addToast(firstErr || 'Gagal menyimpan distribusi aset.', 'error');
        }
    });
}
</script>

<template>
    <Head title="Catat Distribusi Aset" />
    <AuthenticatedLayout page-title="Catat Distribusi Aset">

        <div class="max-w-4xl mx-auto space-y-6">

            <!-- Header Navigasi & Judul Bersih (Sesuai Gaya Peminjaman & Mutasi) -->
            <div class="flex items-center gap-3">
                <Link href="/distribusi" 
                    class="w-9 h-9 rounded-xl border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] hover:bg-slate-50 dark:hover:bg-[#1f293d] flex items-center justify-center text-slate-600 dark:text-slate-300 no-underline transition-colors shadow-2xs shrink-0 cursor-pointer"
                    title="Kembali">
                    <ArrowLeft class="w-4 h-4" />
                </Link>
                <div>
                    <h2 class="text-lg sm:text-xl font-extrabold text-slate-900 dark:text-slate-100 m-0">
                        Catat Distribusi Aset
                    </h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5 mb-0">
                        Distribusikan aset yang belum ditempatkan ke ruangan tujuan beserta Berita Acara Serah Terima (BAST).
                    </p>
                </div>
            </div>

            <!-- Form Utama (Clean, Tegas & Terpadu) -->
            <form @submit.prevent="submit" class="bg-white dark:bg-[#111827] rounded-2xl border border-slate-200 dark:border-[#1f293d] p-6 sm:p-7 shadow-xs space-y-6 transition-colors">

                <!-- 1. DAFTAR ASET YANG DIDISTRIBUSIKAN -->
                <div class="space-y-4">
                    <div class="flex items-center justify-between flex-wrap gap-2">
                        <div class="flex items-center gap-2">
                            <Box class="w-4 h-4 text-[#499a13]" />
                            <h3 class="text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 m-0">
                                Daftar Aset yang Didistribusikan <span class="text-rose-500">*</span>
                            </h3>
                        </div>
                        <button 
                            type="button" 
                            @click="addItem" 
                            :disabled="!canAddItem"
                            :title="!canAddItem ? 'Semua aset yang tersedia sudah dimasukkan ke daftar' : 'Tambah item aset'"
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] hover:bg-emerald-50 dark:hover:bg-emerald-950/40 text-xs font-bold text-[#499a13] transition cursor-pointer shadow-2xs disabled:opacity-40 disabled:cursor-not-allowed"
                        >
                            <Plus class="w-3.5 h-3.5" />
                            <span>Tambah Item Aset</span>
                        </button>
                    </div>

                    <!-- State jika tidak ada aset yang belum ditempatkan -->
                    <div v-if="asetsProp.length === 0" class="py-7 px-4 text-center rounded-xl border border-dashed border-slate-200 dark:border-[#1f293d] bg-slate-50/50 dark:bg-[#162032]/20">
                        <Box class="w-8 h-8 text-slate-400 mx-auto mb-2 opacity-60" />
                        <h5 class="text-xs font-bold text-slate-700 dark:text-slate-300 mb-0.5">
                            Tidak Ada Aset yang Perlu Didistribusikan
                        </h5>
                        <p class="text-[11px] text-slate-400 dark:text-slate-500 m-0 leading-relaxed max-w-sm mx-auto">
                            Semua aset saat ini sudah memiliki penempatan ruangan. Aset baru yang belum ditentukan lokasinya akan otomatis muncul di sini.
                        </p>
                    </div>

                    <!-- List Baris Item Distribusi -->
                    <div v-else class="space-y-3">
                        <div 
                            v-for="(item, index) in form.items" 
                            :key="index"
                            class="p-3.5 rounded-xl border border-slate-200/90 dark:border-[#1f293d] bg-slate-50/70 dark:bg-[#162032]/40 shadow-2xs space-y-3 sm:space-y-0 sm:flex sm:items-end sm:gap-3"
                        >
                            <!-- Nomor Urut -->
                            <div class="hidden sm:flex items-center justify-center w-7 h-9 rounded-lg bg-white dark:bg-[#111827] border border-slate-200 dark:border-slate-800 text-xs font-bold text-slate-500 dark:text-slate-400 shrink-0">
                                {{ index + 1 }}
                            </div>

                            <!-- Pilih Aset -->
                            <div class="flex-1 min-w-0">
                                <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">
                                    Unit Aset (Belum Ditempatkan) <span class="text-rose-500">*</span>
                                </label>
                                <SearchableSelect
                                    v-model="item.aset_id"
                                    :options="getOptionsForRow(index)"
                                    label-key="nama"
                                    value-key="id"
                                    sublabel-key="sublabel"
                                    placeholder="-- Pilih Aset yang Akan Didistribusikan --"
                                    search-placeholder="Ketik nama atau kode aset..."
                                    @change="(val) => handleAsetSelect(val, item)"
                                />
                            </div>

                            <!-- Jumlah Distribusi -->
                            <div class="w-full sm:w-36 shrink-0">
                                <div class="flex items-center justify-between mb-1.5">
                                    <label class="text-xs font-bold text-slate-700 dark:text-slate-300">
                                        Jumlah <span class="text-rose-500">*</span>
                                    </label>
                                    <span v-if="item.aset_id" class="text-[10px] text-slate-400 dark:text-slate-500">
                                        Maks: {{ getAsetJumlah(item.aset_id) }}
                                    </span>
                                </div>
                                <input 
                                    v-model.number="item.jumlah" 
                                    type="number" 
                                    min="1" 
                                    :max="getAsetJumlah(item.aset_id)" 
                                    required 
                                    class="w-full py-2.5 px-3.5 rounded-xl border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] text-xs text-slate-800 dark:text-slate-100 outline-none focus:border-[#499a13]"
                                />
                            </div>

                            <!-- Tombol Hapus Baris -->
                            <div class="flex justify-end sm:block shrink-0">
                                <button 
                                    type="button" 
                                    @click="removeItem(index)" 
                                    :disabled="form.items.length === 1"
                                    title="Hapus baris item"
                                    class="w-9 h-9 rounded-xl border border-rose-200 dark:border-rose-900/60 bg-white dark:bg-[#162032] hover:bg-rose-50 dark:hover:bg-rose-950/40 text-rose-500 flex items-center justify-center transition cursor-pointer disabled:opacity-40 disabled:cursor-not-allowed shadow-2xs"
                                >
                                    <Trash2 class="w-4 h-4" />
                                </button>
                            </div>
                        </div>

                        <p v-if="form.errors.items" class="text-[11px] text-rose-500 mt-1 m-0">{{ form.errors.items }}</p>
                    </div>
                </div>

                <div class="border-t border-slate-100 dark:border-[#1f293d]"></div>

                <!-- 2. RUANGAN TUJUAN & TANGGAL DISTRIBUSI -->
                <div class="space-y-4">
                    <div class="flex items-center gap-2">
                        <Building2 class="w-4 h-4 text-[#499a13]" />
                        <h3 class="text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 m-0">
                            Ruangan Tujuan & Tanggal
                        </h3>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">
                                Ruangan Tujuan Distribusi <span class="text-rose-500">*</span>
                            </label>
                            <SearchableSelect
                                v-model="form.ke_ruangan_id"
                                :options="ruangansProp"
                                label-key="nama_ruangan"
                                value-key="id"
                                placeholder="Pilih atau cari ruangan tujuan..."
                                search-placeholder="Ketik nama ruangan..."
                                :error="form.errors.ke_ruangan_id"
                            />
                            <p v-if="form.errors.ke_ruangan_id" class="text-[11px] text-rose-500 mt-1 m-0">{{ form.errors.ke_ruangan_id }}</p>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">
                                Tanggal Distribusi <span class="text-rose-500">*</span>
                            </label>
                            <input 
                                v-model="form.tanggal_distribusi" 
                                type="date" 
                                required
                                class="w-full py-2.5 px-3.5 rounded-xl border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] text-xs text-slate-800 dark:text-slate-100 outline-none focus:border-[#499a13]"
                                :class="{'border-rose-400': form.errors.tanggal_distribusi}"
                            />
                            <p v-if="form.errors.tanggal_distribusi" class="text-[11px] text-rose-500 mt-1 m-0">{{ form.errors.tanggal_distribusi }}</p>
                        </div>
                    </div>
                </div>

                <div class="border-t border-slate-100 dark:border-[#1f293d]"></div>

                <!-- 3. PIHAK KEDUA (PENERIMA BAST) -->
                <div class="space-y-4">
                    <div class="flex items-center gap-2">
                        <UserCheck class="w-4 h-4 text-[#499a13]" />
                        <h3 class="text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 m-0">
                            Pihak Kedua (Penerima Aset / BAST)
                        </h3>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">
                                Nama Lengkap Pihak Kedua <span class="text-rose-500">*</span>
                            </label>
                            <SearchableSelect
                                v-model="form.nama_pihak_kedua"
                                :options="gurusProp"
                                label-key="nama"
                                value-key="nama"
                                placeholder="Pilih nama guru dari Data Master atau ketik nama..."
                                search-placeholder="Ketik untuk mencari nama guru atau tulis nama baru..."
                                :allow-custom="true"
                                :error="form.errors.nama_pihak_kedua"
                            />
                            <p v-if="form.errors.nama_pihak_kedua" class="text-[11px] text-rose-500 mt-1 m-0">{{ form.errors.nama_pihak_kedua }}</p>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">
                                Jabatan Pihak Kedua <span class="text-rose-500">*</span>
                            </label>
                            <input 
                                v-model="form.jabatan_pihak_kedua" 
                                type="text" 
                                required
                                placeholder="Contoh: Kepala Lab / Guru / Pengelola Ruangan"
                                class="w-full py-2.5 px-3.5 rounded-xl border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] text-xs text-slate-800 dark:text-slate-100 outline-none focus:border-[#499a13]"
                                :class="{'border-rose-400': form.errors.jabatan_pihak_kedua}"
                            />
                            <p v-if="form.errors.jabatan_pihak_kedua" class="text-[11px] text-rose-500 mt-1 m-0">{{ form.errors.jabatan_pihak_kedua }}</p>
                        </div>
                    </div>
                </div>

                <div class="border-t border-slate-100 dark:border-[#1f293d]"></div>

                <!-- 4. TANDA TANGAN PENERIMA (LANGSUNG / OPSIONAL) -->
                <div class="space-y-3">
                    <div class="flex items-center gap-2">
                        <PenTool class="w-4 h-4 text-[#499a13]" />
                        <h3 class="text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 m-0">
                            Tanda Tangan Penerima / Pihak Kedua <span class="text-slate-400 font-normal">(Opsional)</span>
                        </h3>
                    </div>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400 m-0">
                        Penerima ({{ form.nama_pihak_kedua || 'Pihak Kedua' }}) dapat langsung menandatangani di sini. Tanda tangan ini otomatis dikonversi menjadi QR Code tanda tangan digital pada Berita Acara.
                    </p>
                    <div class="bg-white dark:bg-[#162032] p-3 rounded-2xl border border-slate-200 dark:border-[#1f293d]">
                        <SignaturePad
                            v-model="form.ttd_pihak_kedua"
                            :height="135"
                            placeholder="Tanda tangani di sini menggunakan layar sentuh, stylus, atau kursor mouse..."
                        />
                    </div>
                </div>

                <div class="border-t border-slate-100 dark:border-[#1f293d]"></div>

                <!-- 5. INFORMASI BAST -->
                <div class="space-y-3">
                    <!-- Informasi BAST (Ringkas & Subtil) -->
                    <div class="p-3.5 rounded-xl border border-blue-200 dark:border-blue-900/60 bg-blue-50/70 dark:bg-blue-950/20 text-xs flex items-start gap-2.5">
                        <Info class="w-4 h-4 text-blue-600 dark:text-blue-400 shrink-0 mt-0.5" />
                        <p class="m-0 text-[11px] text-blue-700 dark:text-blue-300 leading-relaxed">
                            Setelah distribusi tersimpan, dokumen <strong>Berita Acara Serah Terima (BAST)</strong> resmi dapat dicetak langsung dari menu Riwayat Distribusi.
                        </p>
                    </div>
                </div>

                <!-- 5. FOOTER ACTIONS (Sama Persis seperti Form Peminjaman & Mutasi) -->
                <div class="pt-4 border-t border-slate-100 dark:border-[#1f293d] flex items-center justify-end gap-3">
                    <Link href="/distribusi"
                        class="px-5 py-2.5 rounded-xl border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] text-slate-700 dark:text-slate-300 text-xs font-bold hover:bg-slate-50 dark:hover:bg-[#1e293b] transition-colors no-underline">
                        Batal
                    </Link>
                    <button type="submit" :disabled="form.processing || asetsProp.length === 0"
                        class="px-6 py-2.5 rounded-xl text-white text-xs font-bold shadow-md transition-colors cursor-pointer flex items-center gap-2 bg-[#499a13] hover:bg-[#3d8210] shadow-emerald-900/10 disabled:opacity-50">
                        <Save class="w-3.5 h-3.5" v-if="!form.processing" />
                        <span>{{ form.processing ? 'Menyimpan...' : 'Simpan Distribusi Aset' }}</span>
                    </button>
                </div>

            </form>

        </div>

    </AuthenticatedLayout>
</template>
