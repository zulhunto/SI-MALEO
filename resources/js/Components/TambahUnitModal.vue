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
    ruanganList: {
        type: Array,
        default: () => [],
    },
});

const emit = defineEmits(['close', 'success']);

const getTodayString = () => new Date().toISOString().substring(0, 10);

const form = useForm({
    jumlah: 1,
    ruangan_id: '',
    tanggal_perolehan: getTodayString(),
    harga_satuan_perolehan: '',
    cara_perolehan: 'BOS Reguler',
    kondisi_barang: 'Baik',
    keterangan: '',
    merek_tipe: '',
    spesifikasi: '',
});

// Hitung nomor register tertinggi saat ini dari data aset
const lastRegisterNumber = computed(() => {
    if (!props.asset) return 0;

    // Jika memiliki daftar units fisik
    if (Array.isArray(props.asset.units) && props.asset.units.length > 0) {
        let max = 0;
        props.asset.units.forEach(u => {
            const regStr = String(u.nomor_register || u.register || '');
            const match = regStr.match(/(\d+)\s*$/);
            if (match) {
                max = Math.max(max, parseInt(match[1], 10));
            } else if (!isNaN(parseInt(regStr, 10))) {
                max = Math.max(max, parseInt(regStr, 10));
            }
        });
        if (max > 0) return max;
    }

    // Jika objek aset satuan dengan nomor_register
    if (props.asset.nomor_register) {
        const match = String(props.asset.nomor_register).match(/(\d+)\s*$/);
        if (match) return parseInt(match[1], 10);
        if (!isNaN(parseInt(props.asset.nomor_register, 10))) return parseInt(props.asset.nomor_register, 10);
    }

    // Jika memiliki regDisplay misal "0001 s/d 0012"
    if (props.asset.regDisplay) {
        const match = String(props.asset.regDisplay).match(/(\d+)\s*$/);
        if (match) return parseInt(match[1], 10);
    }

    return 0;
});

const currentTotalUnits = computed(() => {
    if (!props.asset) return 0;
    if (props.asset.totalUnit) return Number(props.asset.totalUnit);
    if (Array.isArray(props.asset.units)) return props.asset.units.length;
    return Number(props.asset.jumlah) || 1;
});

const startNewRegister = computed(() => lastRegisterNumber.value + 1);
const countNewUnits = computed(() => Math.max(1, parseInt(form.jumlah, 10) || 1));
const endNewRegister = computed(() => lastRegisterNumber.value + countNewUnits.value);

const registerRangeDisplay = computed(() => {
    const startPadded = String(startNewRegister.value).padStart(4, '0');
    const endPadded = String(endNewRegister.value).padStart(4, '0');
    if (countNewUnits.value === 1) {
        return `#${startPadded}`;
    }
    return `#${startPadded} s/d #${endPadded}`;
});

const previewKodeAsetList = computed(() => {
    const kb = props.asset?.kode_barang || '3.05.02.06.012';
    const list = [];
    const limit = Math.min(countNewUnits.value, 3);
    for (let i = 0; i < limit; i++) {
        const reg = String(startNewRegister.value + i).padStart(4, '0');
        list.push(`${kb}.${reg}`);
    }
    return list;
});

const remainingPreviewCount = computed(() => Math.max(0, countNewUnits.value - 3));

const totalNilaiBaru = computed(() => {
    const harga = Number(form.harga_satuan_perolehan) || 0;
    return countNewUnits.value * harga;
});

const formatRupiah = (val) => {
    return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(val || 0);
};

watch(() => props.asset, (newVal) => {
    if (newVal) {
        form.jumlah = 1;
        form.tanggal_perolehan = getTodayString();
        form.ruangan_id = newVal.ruangan_id || (props.ruanganList.length > 0 ? props.ruanganList[0].id : '');
        form.harga_satuan_perolehan = newVal.harga_satuan_perolehan ? Number(newVal.harga_satuan_perolehan) : '';
        form.cara_perolehan = newVal.cara_perolehan || newVal.sumber_dana || 'BOS Reguler';
        form.kondisi_barang = 'Baik';
        form.keterangan = '';
        form.merek_tipe = newVal.merek_tipe || newVal.merk || '';
        form.spesifikasi = newVal.spesifikasi || '';
        form.clearErrors();
    }
}, { immediate: true });

const submit = () => {
    if (!props.asset?.id) return;
    form.post(route('inventaris.modal.tambah-unit', props.asset.id), {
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
        <div class="p-6 bg-white dark:bg-[#111827] text-slate-800 dark:text-slate-100">
            <!-- Header Modal -->
            <div class="flex items-start justify-between pb-3.5 border-b border-slate-100 dark:border-[#1f293d]">
                <div>
                    <h3 class="text-base font-extrabold text-slate-900 dark:text-slate-100 leading-tight">
                        Tambah Unit Baru
                    </h3>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                        Catat penambahan unit fisik baru dengan nomor register otomatis berurutan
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

            <!-- Kartu Identitas Aset Induk -->
            <div v-if="asset" class="mt-4 p-3.5 px-4 rounded-xl bg-slate-50 dark:bg-[#162032] border border-slate-200/80 dark:border-[#1f293d] flex items-center justify-between flex-wrap gap-2">
                <div>
                    <div class="text-[11px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-wider">Aset Modal</div>
                    <div class="text-sm font-bold text-slate-900 dark:text-slate-100 mt-0.5">
                        {{ asset.nama || asset.nama_aset }}
                    </div>
                    <div class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5 flex items-center gap-1.5 flex-wrap">
                        <span class="font-mono font-semibold text-emerald-600 dark:text-emerald-400">{{ asset.kode_barang || '-' }}</span>
                        <span v-if="asset.kategori">&bull; {{ asset.kategori }}</span>
                        <span v-if="asset.merek_tipe || asset.spesifikasi">&bull; {{ [asset.merek_tipe, asset.spesifikasi].filter(Boolean).join(' - ') }}</span>
                    </div>
                </div>
                <div class="text-right">
                    <div class="text-[11px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-wider">Register Saat Ini</div>
                    <div class="text-xs font-bold text-slate-700 dark:text-slate-300 mt-0.5">
                        Total: <span class="text-slate-900 dark:text-slate-100 font-extrabold">{{ currentTotalUnits }} Unit</span>
                    </div>
                    <div class="text-[11px] font-mono text-emerald-600 dark:text-emerald-400">
                        Terakhir: #{{ String(lastRegisterNumber).padStart(4, '0') }}
                    </div>
                </div>
            </div>

            <form @submit.prevent="submit" class="mt-4 space-y-3.5">
                <!-- Row 1: Jumlah Unit & Ruangan -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">
                            Jumlah Unit Baru <span class="text-rose-500">*</span>
                        </label>
                        <input 
                            v-model.number="form.jumlah" 
                            type="number" 
                            min="1" 
                            max="500"
                            required
                            class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] text-slate-900 dark:text-slate-100 font-semibold focus:outline-none focus:border-[#499a13] transition"
                        />
                        <span v-if="form.errors.jumlah" class="text-[11px] text-rose-500 mt-1 block">{{ form.errors.jumlah }}</span>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">
                            Lokasi Penempatan Ruangan <span class="text-rose-500">*</span>
                        </label>
                        <select 
                            v-model="form.ruangan_id" 
                            required
                            class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] text-slate-800 dark:text-slate-200 focus:outline-none focus:border-[#499a13] transition cursor-pointer"
                        >
                            <option value="" disabled>-- Pilih Ruangan --</option>
                            <option v-for="r in ruanganList" :key="r.id" :value="r.id">
                                {{ r.nama_ruangan }}
                            </option>
                        </select>
                        <span v-if="form.errors.ruangan_id" class="text-[11px] text-rose-500 mt-1 block">{{ form.errors.ruangan_id }}</span>
                    </div>
                </div>

                <!-- Row 2: Tanggal Perolehan & Harga Perolehan Satuan -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">
                            Tanggal Perolehan / Masuk <span class="text-rose-500">*</span>
                        </label>
                        <input 
                            v-model="form.tanggal_perolehan" 
                            type="date" 
                            required
                            class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] text-slate-800 dark:text-slate-200 focus:outline-none focus:border-[#499a13] transition"
                        />
                        <span v-if="form.errors.tanggal_perolehan" class="text-[11px] text-rose-500 mt-1 block">{{ form.errors.tanggal_perolehan }}</span>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5 flex items-center justify-between">
                            <span>Harga Beli per Unit (Rp)</span>
                            <span v-if="form.harga_satuan_perolehan" class="text-[11px] text-emerald-600 dark:text-emerald-400 font-semibold">
                                {{ formatRupiah(form.harga_satuan_perolehan) }}
                            </span>
                        </label>
                        <input 
                            v-model.number="form.harga_satuan_perolehan" 
                            type="number" 
                            min="0"
                            placeholder="Contoh: 8500000"
                            class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] text-slate-800 dark:text-slate-200 focus:outline-none focus:border-[#499a13] transition"
                        />
                        <span v-if="form.errors.harga_satuan_perolehan" class="text-[11px] text-rose-500 mt-1 block">{{ form.errors.harga_satuan_perolehan }}</span>
                    </div>
                </div>

                <!-- Row 3: Sumber Dana & Kondisi Fisik -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">
                            Sumber Dana / Cara Perolehan
                        </label>
                        <input 
                            v-model="form.cara_perolehan" 
                            type="text" 
                            placeholder="Contoh: BOS Reguler, DAK, Hibah..."
                            class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] text-slate-800 dark:text-slate-200 placeholder:text-slate-400 focus:outline-none focus:border-[#499a13] transition"
                        />
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">
                            Kondisi Fisik Saat Masuk
                        </label>
                        <select 
                            v-model="form.kondisi_barang" 
                            class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] text-slate-800 dark:text-slate-200 focus:outline-none focus:border-[#499a13] transition cursor-pointer"
                        >
                            <option value="Baik">Baik (100% Berfungsi Normal)</option>
                            <option value="Rusak Ringan">Rusak Ringan</option>
                            <option value="Rusak Berat">Rusak Berat</option>
                        </select>
                    </div>
                </div>

                <!-- Row 4: Keterangan Tambahan -->
                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">
                        Keterangan Tambahan (Opsional)
                    </label>
                    <input 
                        v-model="form.keterangan" 
                        type="text" 
                        placeholder="Contoh: Pengadaan penambahan lab semester 2"
                        class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] text-slate-800 dark:text-slate-200 placeholder:text-slate-400 focus:outline-none focus:border-[#499a13] transition"
                    />
                </div>

                <!-- Clean Summary & Register Preview Strip (Gaya Asli MALEO) -->
                <div class="p-3.5 px-4 rounded-xl bg-slate-50 dark:bg-[#162032] border border-slate-200/80 dark:border-[#1f293d] space-y-2">
                    <div class="flex items-center justify-between flex-wrap gap-2 text-xs">
                        <div class="flex items-center gap-2">
                            <span class="text-slate-600 dark:text-slate-400">Nomor Register:</span>
                            <span class="font-mono font-bold text-emerald-600 dark:text-emerald-400 bg-emerald-50 dark:bg-emerald-950/60 border border-emerald-200 dark:border-emerald-800/60 px-2 py-0.5 rounded text-[11px]">
                                {{ registerRangeDisplay }}
                            </span>
                            <span class="text-[11px] text-slate-400 font-medium">(+{{ countNewUnits }} unit baru)</span>
                        </div>
                        <div class="text-slate-600 dark:text-slate-400 text-right">
                            <span v-if="totalNilaiBaru > 0">
                                Total: <strong class="text-slate-900 dark:text-slate-100">{{ formatRupiah(totalNilaiBaru) }}</strong>
                            </span>
                            <span v-else class="text-[11px] text-slate-400">
                                Melanjutkan register terakhir #{{ String(lastRegisterNumber).padStart(4, '0') }}
                            </span>
                        </div>
                    </div>

                    <!-- Kode Aset Chips Ringkas -->
                    <div class="flex items-center gap-1.5 flex-wrap pt-2 border-t border-slate-200/60 dark:border-slate-700/50 text-[11px]">
                        <span class="text-slate-400 dark:text-slate-500 text-[10.5px]">Contoh Kode Aset:</span>
                        <span 
                            v-for="kode in previewKodeAsetList" 
                            :key="kode" 
                            class="font-mono text-slate-700 dark:text-slate-300 bg-white dark:bg-[#111827] px-1.5 py-0.5 rounded border border-slate-200 dark:border-slate-700 font-semibold"
                        >
                            {{ kode }}
                        </span>
                        <span v-if="remainingPreviewCount > 0" class="text-slate-400 text-[10.5px]">
                            +{{ remainingPreviewCount }} kode lainnya
                        </span>
                    </div>
                </div>

                <!-- Footer Aksi -->
                <div class="pt-3 border-t border-slate-100 dark:border-[#1f293d] flex items-center justify-end gap-2.5">
                    <button 
                        type="button" 
                        @click="emit('close')" 
                        :disabled="form.processing"
                        class="px-4 py-2 text-xs font-semibold text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-[#162032] rounded-xl transition cursor-pointer"
                    >
                        Batal
                    </button>
                    <button 
                        type="submit" 
                        :disabled="form.processing"
                        class="px-5 py-2 text-xs font-bold text-white bg-[#499a13] hover:bg-[#3d8210] rounded-xl transition flex items-center gap-2 shadow-sm cursor-pointer disabled:opacity-50"
                    >
                        <Loader2 v-if="form.processing" class="w-3.5 h-3.5 animate-spin" />
                        <PackagePlus v-else class="w-3.5 h-3.5" />
                        <span>Simpan {{ countNewUnits }} Unit Baru</span>
                    </button>
                </div>
            </form>
        </div>
    </Modal>
</template>
