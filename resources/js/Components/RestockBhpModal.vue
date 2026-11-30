<script setup>
import { computed, watch } from 'vue';
import { useForm } from '@inertiajs/vue3';
import Modal from '@/Components/Modal.vue';
import { 
    PackagePlus, X, Loader2
} from 'lucide-vue-next';

const props = defineProps({
    show: {
        type: Boolean,
        default: false,
    },
    asset: {
        type: Object,
        default: null,
    },
});

const emit = defineEmits(['close', 'success']);

const getTodayString = () => new Date().toISOString().substring(0, 10);

const form = useForm({
    tanggal_masuk: getTodayString(),
    no_dokumen: '',
    jumlah_kemasan: 1,
    satuan_kemasan: 'Box',
    isi_per_kemasan: 1,
    harga_kemasan: '',
    harga_satuan: '',
    vendor: '',
    sumber_dana: 'BOS Reguler',
    keterangan: '',
});

watch(() => props.asset, (newVal) => {
    if (newVal) {
        form.tanggal_masuk = getTodayString();
        form.no_dokumen = '';
        form.jumlah_kemasan = 1;
        form.satuan_kemasan = newVal.satuan_kemasan || newVal.satuan || 'Box';
        form.isi_per_kemasan = Number(newVal.isi_per_kemasan) > 0 ? Number(newVal.isi_per_kemasan) : 1;
        form.harga_kemasan = newVal.harga_kemasan ? Number(newVal.harga_kemasan) : '';
        form.harga_satuan = newVal.harga_satuan_perolehan ? Number(newVal.harga_satuan_perolehan) : '';
        form.vendor = '';
        form.sumber_dana = newVal.cara_perolehan || 'BOS Reguler';
        form.keterangan = '';
        form.clearErrors();
    }
}, { immediate: true });

// Auto calculate prices
const onHargaKemasanChange = () => {
    const isi = Number(form.isi_per_kemasan) || 1;
    if (form.harga_kemasan !== '' && form.harga_kemasan !== null && isi > 0) {
        form.harga_satuan = Math.round(Number(form.harga_kemasan) / isi);
    }
};

const onHargaSatuanChange = () => {
    const isi = Number(form.isi_per_kemasan) || 1;
    if (form.harga_satuan !== '' && form.harga_satuan !== null && isi > 0) {
        form.harga_kemasan = Math.round(Number(form.harga_satuan) * isi);
    }
};

const onIsiChange = () => {
    const isi = Number(form.isi_per_kemasan) || 1;
    if (form.harga_kemasan !== '' && form.harga_kemasan !== null && isi > 0) {
        form.harga_satuan = Math.round(Number(form.harga_kemasan) / isi);
    } else if (form.harga_satuan !== '' && form.harga_satuan !== null) {
        form.harga_kemasan = Math.round(Number(form.harga_satuan) * isi);
    }
};

const totalSatuanMasuk = computed(() => {
    const jml = Number(form.jumlah_kemasan) || 0;
    const isi = Number(form.isi_per_kemasan) || 1;
    return Math.round(jml * isi);
});

const currentStock = computed(() => Number(props.asset?.jumlah) || 0);
const newTotalStock = computed(() => currentStock.value + totalSatuanMasuk.value);

const totalNilaiMasuk = computed(() => {
    const jml = Number(form.jumlah_kemasan) || 0;
    const hgKemasan = Number(form.harga_kemasan) || 0;
    if (hgKemasan > 0) return jml * hgKemasan;
    const hgSatuan = Number(form.harga_satuan) || 0;
    return totalSatuanMasuk.value * hgSatuan;
});

const formatRupiah = (val) => {
    return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(val || 0);
};

const submit = () => {
    if (!props.asset?.id) return;
    form.post(route('inventaris.habis-pakai.tambah-stok', props.asset.id), {
        preserveScroll: true,
        onSuccess: () => {
            emit('success');
            emit('close');
        },
    });
};
</script>

<template>
    <Modal :show="show" max-width="2xl" @close="emit('close')">
        <div class="p-6 bg-white dark:bg-[#111827] text-slate-800 dark:text-slate-100 max-h-[90vh] overflow-y-auto">
            <!-- Header Modal -->
            <div class="flex items-start justify-between pb-4 border-b border-slate-100 dark:border-[#1f293d]">
                <div>
                    <h3 class="text-base font-extrabold text-slate-900 dark:text-slate-100 leading-tight">
                        Tambah Stok Masuk (Restock)
                    </h3>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                        Catat penambahan stok persediaan barang habis pakai
                    </p>
                </div>
                <button 
                    type="button" 
                    @click="emit('close')" 
                    class="w-7 h-7 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-[#162032] flex items-center justify-center text-slate-400 hover:text-slate-700 dark:hover:text-slate-200 transition-colors cursor-pointer"
                >
                    <X class="w-4 h-4" />
                </button>
            </div>

            <!-- Item Preview Card -->
            <div v-if="asset" class="mt-4 p-3.5 px-4 rounded-xl bg-slate-50 dark:bg-[#162032] border border-slate-200/80 dark:border-[#1f293d] flex items-center justify-between flex-wrap gap-2">
                <div>
                    <div class="text-[11px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-wider">Barang Persediaan</div>
                    <div class="text-sm font-bold text-slate-900 dark:text-slate-100 mt-0.5">{{ asset.nama || asset.nama_aset }}</div>
                    <div class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">
                        <span>{{ asset.kategori || 'BHP' }}</span>
                        <span v-if="asset.merek_tipe"> &bull; {{ asset.merek_tipe }}</span>
                    </div>
                </div>
                <div class="text-right">
                    <div class="text-[11px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-wider">Stok Saat Ini</div>
                    <div class="text-sm font-extrabold text-emerald-600 dark:text-emerald-400 mt-0.5">
                        {{ asset.jumlah }} {{ asset.satuan }}
                    </div>
                    <div v-if="asset.satuan_kemasan && asset.isi_per_kemasan > 1" class="text-[11px] text-slate-400 dark:text-slate-500">
                        ({{ asset.satuan_kemasan }} @ {{ asset.isi_per_kemasan }} {{ asset.satuan }})
                    </div>
                </div>
            </div>

            <form @submit.prevent="submit" class="mt-4 space-y-3.5">
                <!-- Row 1: Tanggal Masuk & No Dokumen -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">
                            Tanggal Penerimaan / Masuk <span class="text-rose-500">*</span>
                        </label>
                        <input 
                            v-model="form.tanggal_masuk" 
                            type="date" 
                            required
                            class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] text-slate-800 dark:text-slate-200 focus:outline-none focus:border-[#499a13] transition"
                        />
                        <span v-if="form.errors.tanggal_masuk" class="text-[11px] text-rose-500 mt-1 block">{{ form.errors.tanggal_masuk }}</span>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">
                            No. Dokumen / BAST / Nota
                        </label>
                        <input 
                            v-model="form.no_dokumen" 
                            type="text" 
                            placeholder="Contoh: BAST/2026/08/001 atau INV-998"
                            class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] text-slate-800 dark:text-slate-200 placeholder:text-slate-400 focus:outline-none focus:border-[#499a13] transition"
                        />
                        <span v-if="form.errors.no_dokumen" class="text-[11px] text-rose-500 mt-1 block">{{ form.errors.no_dokumen }}</span>
                    </div>
                </div>

                <!-- Row 2: Konversi Kemasan & Jumlah Masuk -->
                <div class="p-3.5 rounded-xl bg-slate-50/70 dark:bg-[#162032]/60 border border-slate-200/80 dark:border-[#1f293d] space-y-3">
                    <div class="text-xs font-bold text-slate-800 dark:text-slate-200">
                        Kuantitas & Konversi Satuan Masuk
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-600 dark:text-slate-400 mb-1">
                                Jumlah Kemasan <span class="text-rose-500">*</span>
                            </label>
                            <input 
                                v-model.number="form.jumlah_kemasan" 
                                type="number" 
                                min="0.01" 
                                step="any" 
                                required
                                class="w-full px-3 py-2 text-xs rounded-lg border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] text-slate-900 dark:text-slate-100 font-bold focus:outline-none focus:border-[#499a13]"
                            />
                            <span v-if="form.errors.jumlah_kemasan" class="text-[11px] text-rose-500 mt-1 block">{{ form.errors.jumlah_kemasan }}</span>
                        </div>

                        <div>
                            <label class="block text-[11px] font-semibold text-slate-600 dark:text-slate-400 mb-1">
                                Satuan Kemasan
                            </label>
                            <input 
                                v-model="form.satuan_kemasan" 
                                type="text" 
                                placeholder="Box, Rim, Dus, dll."
                                class="w-full px-3 py-2 text-xs rounded-lg border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] text-slate-800 dark:text-slate-200 focus:outline-none focus:border-[#499a13]"
                            />
                        </div>

                        <div>
                            <label class="block text-[11px] font-semibold text-slate-600 dark:text-slate-400 mb-1">
                                Isi per {{ form.satuan_kemasan || 'Kemasan' }} ({{ asset?.satuan || 'Satuan' }})
                            </label>
                            <input 
                                v-model.number="form.isi_per_kemasan" 
                                type="number" 
                                min="1" 
                                @input="onIsiChange"
                                class="w-full px-3 py-2 text-xs rounded-lg border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] text-slate-800 dark:text-slate-200 font-semibold focus:outline-none focus:border-[#499a13]"
                            />
                        </div>
                    </div>

                    <!-- Clean Conversion Summary Strip -->
                    <div class="pt-2 border-t border-slate-200/70 dark:border-slate-700/60 flex items-center justify-between flex-wrap gap-2 text-xs">
                        <div class="text-slate-600 dark:text-slate-400">
                            Kalkulasi: <strong class="text-slate-800 dark:text-slate-200">{{ form.jumlah_kemasan || 0 }} {{ form.satuan_kemasan }} &times; {{ form.isi_per_kemasan || 1 }} = </strong>
                            <span class="font-extrabold text-emerald-600 dark:text-emerald-400">+{{ totalSatuanMasuk }} {{ asset?.satuan }}</span>
                        </div>
                        <div class="text-slate-600 dark:text-slate-400">
                            Total Stok: {{ currentStock }} &rarr; <span class="font-extrabold text-slate-900 dark:text-slate-100">{{ newTotalStock }} {{ asset?.satuan }}</span>
                        </div>
                    </div>
                </div>

                <!-- Row 3: Harga Kemasan & Satuan -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">
                            Harga Beli per {{ form.satuan_kemasan || 'Kemasan' }} (Rp)
                        </label>
                        <input 
                            v-model.number="form.harga_kemasan" 
                            type="number" 
                            min="0"
                            placeholder="Contoh: 1200000"
                            @input="onHargaKemasanChange"
                            class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] text-slate-800 dark:text-slate-200 placeholder:text-slate-400 focus:outline-none focus:border-[#499a13] transition"
                        />
                        <span v-if="form.harga_kemasan" class="text-[11px] text-slate-500 dark:text-slate-400 mt-1 block">
                            {{ formatRupiah(form.harga_kemasan) }} / {{ form.satuan_kemasan }}
                        </span>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">
                            Harga Beli per {{ asset?.satuan || 'Satuan' }} (Rp)
                        </label>
                        <input 
                            v-model.number="form.harga_satuan" 
                            type="number" 
                            min="0"
                            placeholder="Otomatis terhitung"
                            @input="onHargaSatuanChange"
                            class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] text-slate-800 dark:text-slate-200 placeholder:text-slate-400 focus:outline-none focus:border-[#499a13] transition"
                        />
                        <span v-if="form.harga_satuan" class="text-[11px] text-emerald-600 dark:text-emerald-400 font-semibold mt-1 block">
                            {{ formatRupiah(form.harga_satuan) }} / {{ asset?.satuan }}
                        </span>
                    </div>
                </div>

                <!-- Row 4: Vendor / Suplier & Sumber Dana -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">
                            Pemasok / Toko / Vendor
                        </label>
                        <input 
                            v-model="form.vendor" 
                            type="text" 
                            placeholder="Contoh: CV. Berkah ATK / Toko Salemba"
                            class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] text-slate-800 dark:text-slate-200 placeholder:text-slate-400 focus:outline-none focus:border-[#499a13] transition"
                        />
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">
                            Sumber Anggaran / Dana
                        </label>
                        <input 
                            v-model="form.sumber_dana" 
                            type="text" 
                            placeholder="Contoh: BOS Reguler, BOSDA, Komite"
                            class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] text-slate-800 dark:text-slate-200 placeholder:text-slate-400 focus:outline-none focus:border-[#499a13] transition"
                        />
                    </div>
                </div>

                <!-- Row 5: Keterangan / Catatan -->
                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">
                        Keterangan Tambahan
                    </label>
                    <textarea 
                        v-model="form.keterangan" 
                        rows="2"
                        placeholder="Contoh: Pengadaan persediaan semester ganjil..."
                        class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] text-slate-800 dark:text-slate-200 placeholder:text-slate-400 focus:outline-none focus:border-[#499a13] transition"
                    ></textarea>
                </div>

                <!-- Total Nilai Pembelian Preview (jika ada harga) -->
                <div v-if="totalNilaiMasuk > 0" class="p-3 px-4 rounded-xl bg-slate-50 dark:bg-[#162032] border border-slate-200/80 dark:border-[#1f293d] flex items-center justify-between text-xs">
                    <span class="text-slate-600 dark:text-slate-400 font-medium">Total Nilai Pembelian:</span>
                    <span class="text-sm font-extrabold text-slate-900 dark:text-slate-100">{{ formatRupiah(totalNilaiMasuk) }}</span>
                </div>

                <!-- Footer Buttons -->
                <div class="pt-4 border-t border-slate-100 dark:border-[#1f293d] flex items-center justify-end gap-2.5">
                    <button 
                        type="button" 
                        @click="emit('close')" 
                        :disabled="form.processing"
                        class="px-4 py-2 rounded-xl border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] hover:bg-slate-50 dark:hover:bg-[#1f293d] text-xs font-bold text-slate-600 dark:text-slate-300 transition-colors cursor-pointer"
                    >
                        Batal
                    </button>
                    <button 
                        type="submit" 
                        :disabled="form.processing"
                        class="px-5 py-2 rounded-xl bg-[#499a13] hover:bg-[#3d8210] text-white text-xs font-bold flex items-center gap-2 shadow-sm transition-all cursor-pointer disabled:opacity-50"
                    >
                        <Loader2 v-if="form.processing" class="w-4 h-4 animate-spin" />
                        <PackagePlus v-else class="w-4 h-4" />
                        <span>{{ form.processing ? 'Menyimpan...' : 'Simpan Stok Masuk' }}</span>
                    </button>
                </div>
            </form>
        </div>
    </Modal>
</template>
