<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import SearchableSelect from '@/Components/SearchableSelect.vue';
import SignaturePad from '@/Components/SignaturePad.vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { ref, computed, watch } from 'vue';
import { 
    ArrowLeft, 
    Save, 
    Search, 
    ChevronDown, 
    Box, 
    RotateCcw, 
    X, 
    Layers, 
    Check, 
    Building2, 
    MapPin, 
    User,
    Info,
    CheckSquare,
    Square,
    Plus,
    Minus,
    PenTool
} from 'lucide-vue-next';
import { useToast } from '@/Composables/useToast';

const { addToast } = useToast();
const page = usePage();

const props = defineProps({
    asets:            { type: Array, default: () => [] },
    ruangans:         { type: Array, default: () => [] },
    programKeahlians: { type: Array, default: () => [] },
    gurus:            { type: Array, default: () => [] },
});

const form = useForm({
    aset_ids: [],
    quantities: {},
    ke_ruangan_id: '',
    ke_program_keahlian_id: '',
    penanggung_jawab_baru: '',
    tanggal_mutasi: new Date().toISOString().substr(0, 10),
    alasan: '',
    ttd_penanggung_jawab_sebelumnya: '',
    ttd_penanggung_jawab_baru: '',
});

const activeSignerTab = ref('sebelumnya'); // 'sebelumnya' | 'baru'

const userRole = computed(() => page.props.auth?.user?.role);
const isAutoApproved = computed(() => ['waka', 'admin', 'sarpras'].includes(userRole.value));

// Filter & Pencarian
const filterRuanganAsal = ref('');
const searchQuery = ref('');
const expandedGroupKey = ref(null);

// Filter aset berdasarkan Ruangan Asal jika dipilih
const filteredAsetsByRoom = computed(() => {
    if (!filterRuanganAsal.value) return props.asets;
    return props.asets.filter(a => String(a.ruangan_id) === String(filterRuanganAsal.value));
});

// Grouped search results
const groupedAsets = computed(() => {
    const q = searchQuery.value.trim().toLowerCase();
    const sourceList = filteredAsetsByRoom.value;

    const matched = sourceList.filter(a => {
        if (!q && !filterRuanganAsal.value) return false;
        if (!q && filterRuanganAsal.value) return true; // tampilkan semua isi ruangan jika ruangan dipilih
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

// Auto-expand jika hanya ada 1 grup
watch(groupedAsets, (newGroups) => {
    if (newGroups.length === 1) {
        expandedGroupKey.value = newGroups[0].key;
    }
});

function toggleGroup(key) {
    expandedGroupKey.value = expandedGroupKey.value === key ? null : key;
}

function toggleItem(id) {
    const idx = form.aset_ids.indexOf(id);
    if (idx === -1) {
        form.aset_ids.push(id);
        const a = props.asets.find(x => x.id === id);
        if (a) form.quantities[id] = a.jumlah || 1;
    } else {
        form.aset_ids.splice(idx, 1);
        delete form.quantities[id];
    }
}

function decrementQty(id) {
    const cur = Number(form.quantities[id]) || 1;
    if (cur > 1) {
        form.quantities[id] = cur - 1;
    }
}

function incrementQty(id, max) {
    const cur = Number(form.quantities[id]) || 1;
    if (cur < max) {
        form.quantities[id] = cur + 1;
    }
}

function validateQty(id, max) {
    let val = Number(form.quantities[id]);
    if (isNaN(val) || val < 1) val = 1;
    if (val > max) val = max;
    form.quantities[id] = val;
}

const totalSelectedUnits = computed(() => {
    return form.aset_ids.reduce((sum, id) => {
        return sum + (Number(form.quantities[id]) || 1);
    }, 0);
});

function removeItem(id) {
    const idx = form.aset_ids.indexOf(id);
    if (idx !== -1) {
        form.aset_ids.splice(idx, 1);
        delete form.quantities[id];
    }
}

function selectAllInGroup(group) {
    group.items.forEach(it => {
        if (!form.aset_ids.includes(it.id)) {
            form.aset_ids.push(it.id);
            form.quantities[it.id] = it.jumlah || 1;
        }
    });
}

function deselectAllInGroup(group) {
    const ids = group.items.map(it => it.id);
    form.aset_ids = form.aset_ids.filter(id => !ids.includes(id));
    ids.forEach(id => delete form.quantities[id]);
}

function isGroupAllSelected(group) {
    if (!group.items.length) return false;
    return group.items.every(it => form.aset_ids.includes(it.id));
}

function clearSelection() {
    form.aset_ids = [];
    form.quantities = {};
}

const selectedAsetsDetail = computed(() => {
    return props.asets.filter(a => form.aset_ids.includes(a.id));
});

function submit() {
    if (form.aset_ids.length === 0) {
        addToast('Silakan pilih minimal 1 unit aset modal yang akan dimutasi.', 'warning');
        return;
    }
    if (!form.ke_ruangan_id) {
        addToast('Silakan tentukan ruangan tujuan mutasi.', 'warning');
        return;
    }
    if (!form.penanggung_jawab_baru || !form.penanggung_jawab_baru.trim()) {
        addToast('Nama penanggung jawab baru wajib diisi.', 'warning');
        return;
    }
    if (!form.alasan || !form.alasan.trim()) {
        addToast('Alasan mutasi aset wajib diisi.', 'warning');
        return;
    }

    form.post('/mutasi');
}
</script>

<template>
    <Head title="Catat Mutasi Aset" />
    <AuthenticatedLayout page-title="Catat Mutasi Aset">
        
        <div class="max-w-4xl mx-auto space-y-6">

            <!-- Header Navigasi & Judul Bersih -->
            <div class="flex items-center gap-3">
                <Link href="/mutasi" 
                    class="w-9 h-9 rounded-xl border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] hover:bg-slate-50 dark:hover:bg-[#1f293d] flex items-center justify-center text-slate-600 dark:text-slate-300 no-underline transition-colors shadow-2xs shrink-0 cursor-pointer"
                    title="Kembali">
                    <ArrowLeft class="w-4 h-4" />
                </Link>
                <div>
                    <h2 class="text-lg sm:text-xl font-extrabold text-slate-900 dark:text-slate-100 m-0">
                        Catat Mutasi Aset
                    </h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5 mb-0">
                        Pindahkan satu atau beberapa unit aset modal ke ruangan tujuan dalam 1 transaksi mutasi.
                    </p>
                </div>
            </div>

            <!-- Form Utama -->
            <form @submit.prevent="submit" class="bg-white dark:bg-[#111827] rounded-2xl border border-slate-200 dark:border-[#1f293d] p-6 sm:p-7 shadow-xs space-y-6 transition-colors">
                
                <!-- 1. PILIH ASET MODAL (MENDUKUNG MULTI-ASET) -->
                <div class="space-y-4">
                    <div class="flex items-center justify-between flex-wrap gap-2">
                        <div class="flex items-center gap-2">
                            <Box class="w-4 h-4 text-[#499a13]" />
                            <h3 class="text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 m-0">
                                Pilih Aset Modal yang Dimutasi <span class="text-rose-500">*</span>
                            </h3>
                        </div>
                        <span class="text-[11px] text-slate-400 dark:text-slate-500">
                            Bisa memilih lebih dari 1 aset sekaligus
                        </span>
                    </div>

                    <!-- Filter Ruangan Asal & Search Bar -->
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div class="sm:col-span-1">
                            <select 
                                v-model="filterRuanganAsal"
                                class="w-full py-2.5 px-3 rounded-xl border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] text-xs text-slate-800 dark:text-slate-100 outline-none focus:border-[#499a13] cursor-pointer"
                            >
                                <option value="">Semua Ruangan Asal</option>
                                <option v-for="r in ruangans" :key="r.id" :value="r.id">
                                    {{ r.nama_ruangan }}
                                </option>
                            </select>
                        </div>
                        <div class="sm:col-span-2 relative">
                            <Search class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" />
                            <input
                                v-model="searchQuery"
                                type="text"
                                placeholder="Cari nama aset, kode barang, no. register, atau ruangan..."
                                class="w-full py-2.5 pl-9 pr-9 rounded-xl border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] text-xs text-slate-800 dark:text-slate-100 placeholder-slate-400 dark:placeholder-slate-500 outline-none focus:border-[#499a13] dark:focus:border-[#499a13] transition-colors"
                            />
                            <button
                                v-if="searchQuery"
                                type="button"
                                @click="searchQuery = '';"
                                class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 cursor-pointer p-0.5"
                            >
                                <X class="w-3.5 h-3.5" />
                            </button>
                        </div>
                    </div>

                    <!-- Panel Ringkasan Aset Terpilih -->
                    <div v-if="form.aset_ids.length > 0" class="p-4 rounded-xl border border-emerald-200 dark:border-emerald-800/60 bg-emerald-50/50 dark:bg-emerald-950/20 space-y-3">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-bold text-emerald-800 dark:text-emerald-300 flex items-center gap-1.5">
                                <CheckSquare class="w-4 h-4 text-[#499a13]" />
                                <strong>{{ totalSelectedUnits }}</strong> Unit Aset Terpilih untuk Dimutasi
                                <span v-if="form.aset_ids.length !== totalSelectedUnits" class="font-normal text-slate-500 text-[11px]">
                                    ({{ form.aset_ids.length }} baris kelompok)
                                </span>
                            </span>
                            <button 
                                type="button" 
                                @click="clearSelection" 
                                class="text-[11px] font-semibold text-rose-600 dark:text-rose-400 hover:underline cursor-pointer bg-transparent border-none p-0"
                            >
                                Kosongkan Semua
                            </button>
                        </div>

                        <!-- Chips Aset Terpilih -->
                        <div class="flex flex-wrap gap-2 max-h-36 overflow-y-auto pr-1">
                            <div 
                                v-for="item in selectedAsetsDetail" 
                                :key="item.id"
                                class="inline-flex items-center gap-1.5 pl-2.5 pr-1.5 py-1 rounded-lg bg-white dark:bg-[#111827] border border-emerald-200 dark:border-emerald-800/80 text-xs shadow-2xs"
                            >
                                <span class="font-bold text-slate-800 dark:text-slate-100 truncate max-w-[180px]">{{ item.nama_aset }}</span>
                                <span v-if="item.jumlah > 1" class="font-bold text-[10.5px] text-[#499a13] bg-emerald-100/70 dark:bg-emerald-950/60 px-1.5 py-0.5 rounded">
                                    {{ form.quantities[item.id] || 1 }} {{ item.satuan || 'Unit' }}
                                </span>
                                <span class="font-mono text-[10px] text-emerald-700 dark:text-emerald-400 bg-emerald-50 dark:bg-emerald-950/40 px-1.5 py-0.5 rounded">
                                    {{ item.kode_aset }}
                                </span>
                                <button 
                                    type="button" 
                                    @click="removeItem(item.id)" 
                                    class="text-slate-400 hover:text-rose-500 cursor-pointer p-0.5 rounded-full"
                                    title="Hapus dari daftar mutasi"
                                >
                                    <X class="w-3 h-3" />
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Daftar Hasil Pencarian / Kelompok Aset -->
                    <div class="space-y-2">
                        <!-- State Kosong / Belum Ketik -->
                        <div v-if="!searchQuery && !filterRuanganAsal && form.aset_ids.length === 0" class="py-6 px-4 text-center rounded-xl border border-dashed border-slate-200 dark:border-[#1f293d] bg-slate-50/50 dark:bg-[#162032]/20">
                            <Search class="w-6 h-6 text-slate-400 mx-auto mb-1.5" />
                            <p class="text-xs text-slate-500 dark:text-slate-400 m-0 font-medium">
                                Pilih Ruangan Asal atau ketik nama/kode aset di atas untuk memilih aset yang akan dimutasi.
                            </p>
                        </div>

                        <!-- Tidak Ditemukan -->
                        <div v-else-if="groupedAsets.length === 0" class="py-5 px-4 text-center rounded-xl border border-dashed border-slate-200 dark:border-[#1f293d] bg-slate-50/50 dark:bg-[#162032]/20">
                            <p class="text-xs text-slate-500 dark:text-slate-400 m-0">
                                Tidak ada aset modal yang cocok dengan filter atau kata kunci pencarian.
                            </p>
                        </div>

                        <!-- Hasil Pencarian Berkelompok -->
                        <div v-else class="rounded-xl border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#111827] overflow-hidden divide-y divide-slate-100 dark:divide-[#1f293d] shadow-2xs">
                            <div class="px-3.5 py-2 bg-slate-50 dark:bg-[#162032] border-b border-slate-100 dark:border-[#1f293d] flex items-center justify-between text-[11px] text-slate-500 dark:text-slate-400 font-medium">
                                <span>Hasil: <strong>{{ groupedAsets.length }}</strong> Kelompok Aset Modal</span>
                                <span>Centang aset yang ingin dipindahkan</span>
                            </div>

                            <div v-for="group in groupedAsets" :key="group.key" class="group">
                                <!-- Header Kelompok -->
                                <div class="w-full px-3.5 py-2.5 flex items-center justify-between bg-slate-50/40 dark:bg-[#162032]/40 hover:bg-slate-50/80 dark:hover:bg-[#162032]/70 transition">
                                    <button
                                        type="button"
                                        @click="toggleGroup(group.key)"
                                        class="flex items-center gap-2.5 min-w-0 pr-2 text-left bg-transparent border-none cursor-pointer p-0"
                                    >
                                        <div class="w-7 h-7 rounded-lg bg-emerald-50 dark:bg-emerald-950/60 text-[#499a13] flex items-center justify-center shrink-0">
                                            <Layers class="w-3.5 h-3.5" />
                                        </div>
                                        <div class="min-w-0">
                                            <div class="text-xs font-bold text-slate-900 dark:text-slate-100 truncate">
                                                {{ group.nama_aset }}
                                                <span v-if="group.merek_tipe && group.merek_tipe !== '-'" class="font-normal text-slate-400 text-[11px]">
                                                    ({{ group.merek_tipe }})
                                                </span>
                                            </div>
                                            <div class="text-[10.5px] font-mono text-slate-500 dark:text-slate-400">
                                                Kode: {{ group.kode_barang }}
                                            </div>
                                        </div>
                                    </button>

                                    <div class="flex items-center gap-2 shrink-0">
                                        <!-- Tombol Pilih Semua dalam grup -->
                                        <button
                                            type="button"
                                            @click="isGroupAllSelected(group) ? deselectAllInGroup(group) : selectAllInGroup(group)"
                                            class="px-2.5 py-1 rounded-md text-[11px] font-semibold transition cursor-pointer border"
                                            :class="isGroupAllSelected(group) 
                                                ? 'bg-rose-50 dark:bg-rose-950/40 border-rose-200 text-rose-600' 
                                                : 'bg-white dark:bg-[#111827] border-slate-200 dark:border-slate-800 text-[#499a13] hover:bg-emerald-50'"
                                        >
                                            {{ isGroupAllSelected(group) ? 'Batalkan Semua' : `Pilih Semua (${group.items.length})` }}
                                        </button>
                                        
                                        <button 
                                            type="button"
                                            @click="toggleGroup(group.key)"
                                            class="w-7 h-7 flex items-center justify-center text-slate-400 hover:text-slate-600 bg-transparent border-none cursor-pointer"
                                        >
                                            <ChevronDown
                                                class="w-4 h-4 transition-transform duration-200"
                                                :class="{ 'rotate-180 text-[#499a13]': expandedGroupKey === group.key }"
                                            />
                                        </button>
                                    </div>
                                </div>

                                <!-- Sub-list Item Unit Ber-register -->
                                <div 
                                    v-if="expandedGroupKey === group.key" 
                                    class="bg-white dark:bg-[#111827] border-t border-slate-100 dark:border-[#1f293d] p-2 space-y-1"
                                >
                                    <div
                                        v-for="item in group.items"
                                        :key="item.id"
                                        @click="toggleItem(item.id)"
                                        class="p-2.5 rounded-lg border transition cursor-pointer flex flex-col sm:flex-row sm:items-center justify-between gap-2.5"
                                        :class="form.aset_ids.includes(item.id) 
                                            ? 'border-[#499a13] bg-emerald-50/40 dark:bg-emerald-950/20' 
                                            : 'border-slate-200/90 dark:border-[#1f293d] bg-white dark:bg-[#162032] hover:border-slate-300'"
                                    >
                                        <div class="flex items-center gap-2.5 min-w-0">
                                            <input 
                                                type="checkbox" 
                                                :checked="form.aset_ids.includes(item.id)"
                                                class="w-4 h-4 rounded text-[#499a13] focus:ring-[#499a13] cursor-pointer shrink-0"
                                                @click.stop="toggleItem(item.id)"
                                            />
                                            <div class="min-w-0">
                                                <div class="flex items-center gap-2 flex-wrap">
                                                    <span class="text-xs font-mono font-bold text-slate-900 dark:text-slate-100">
                                                        {{ item.kode_aset }}
                                                    </span>
                                                    <span v-if="item.nomor_register" class="text-[10px] font-semibold text-slate-600 dark:text-slate-300 bg-slate-100 dark:bg-slate-800 px-1.5 py-0.5 rounded">
                                                        Reg: {{ item.nomor_register }}
                                                    </span>
                                                    <span v-if="item.jumlah > 1" class="text-[10px] font-semibold text-emerald-700 dark:text-emerald-400 bg-emerald-50 dark:bg-emerald-950/50 px-1.5 py-0.5 rounded">
                                                        Stok: {{ item.jumlah }} {{ item.satuan || 'Unit' }}
                                                    </span>
                                                    <span v-if="item.kondisi_barang" class="text-[10px] font-medium text-slate-500">
                                                        ({{ item.kondisi_barang }})
                                                    </span>
                                                </div>
                                                <p class="text-[11px] text-slate-500 dark:text-slate-400 m-0 mt-0.5 truncate">
                                                    Ruang Asal: <strong class="text-slate-700 dark:text-slate-300">{{ item.nama_ruangan }}</strong>
                                                    <span v-if="item.penanggung_jawab && item.penanggung_jawab !== '-'"> • PJ: {{ item.penanggung_jawab }}</span>
                                                </p>
                                            </div>
                                        </div>

                                        <div class="flex items-center gap-2 shrink-0 self-end sm:self-center" @click.stop>
                                            <!-- Mutasi sebagian untuk aset kolektif -->
                                            <div v-if="form.aset_ids.includes(item.id) && item.jumlah > 1" class="flex items-center gap-1 bg-white dark:bg-[#111827] px-2 py-0.5 rounded-lg border border-emerald-300 dark:border-emerald-800 shadow-2xs">
                                                <span class="text-[10.5px] text-slate-500 dark:text-slate-400 font-medium">Mutasi:</span>
                                                <button
                                                    type="button"
                                                    @click="decrementQty(item.id)"
                                                    class="w-5 h-5 rounded flex items-center justify-center bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 text-slate-600 dark:text-slate-300 border-none cursor-pointer p-0"
                                                    title="Kurangi unit"
                                                >
                                                    <Minus class="w-3 h-3" />
                                                </button>
                                                <input
                                                    type="number"
                                                    v-model.number="form.quantities[item.id]"
                                                    @input="validateQty(item.id, item.jumlah)"
                                                    min="1"
                                                    :max="item.jumlah"
                                                    class="w-11 text-center text-xs font-bold text-slate-900 dark:text-slate-100 py-0.5 px-0.5 border border-slate-200 dark:border-slate-700 rounded bg-white dark:bg-[#162032] outline-none"
                                                />
                                                <button
                                                    type="button"
                                                    @click="incrementQty(item.id, item.jumlah)"
                                                    class="w-5 h-5 rounded flex items-center justify-center bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 text-slate-600 dark:text-slate-300 border-none cursor-pointer p-0"
                                                    title="Tambah unit"
                                                >
                                                    <Plus class="w-3 h-3" />
                                                </button>
                                                <span class="text-[10px] text-slate-400">/ {{ item.jumlah }}</span>
                                            </div>

                                            <span 
                                                class="text-[11px] font-semibold px-2 py-0.5 rounded-md cursor-pointer"
                                                :class="form.aset_ids.includes(item.id) ? 'text-[#499a13] bg-emerald-100/60 dark:bg-emerald-900/40' : 'text-slate-400'"
                                                @click="toggleItem(item.id)"
                                            >
                                                {{ form.aset_ids.includes(item.id) ? 'Terpilih' : 'Pilih' }}
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <p v-if="form.errors.aset_ids" class="text-[11px] text-rose-500 mt-1 m-0">{{ form.errors.aset_ids }}</p>
                </div>

                <div class="border-t border-slate-100 dark:border-[#1f293d]"></div>

                <!-- 2. TUJUAN MUTASI (LOKASI & PENANGGUNG JAWAB BARU) -->
                <div class="space-y-4">
                    <div class="flex items-center gap-2">
                        <Building2 class="w-4 h-4 text-[#499a13]" />
                        <h3 class="text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 m-0">
                            Tujuan Mutasi
                        </h3>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">
                                Ruangan Tujuan <span class="text-rose-500">*</span>
                            </label>
                            <SearchableSelect
                                v-model="form.ke_ruangan_id"
                                :options="ruangans"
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
                                Program Keahlian Tujuan <span class="text-slate-400 font-normal">(Opsional)</span>
                            </label>
                            <SearchableSelect
                                v-model="form.ke_program_keahlian_id"
                                :options="programKeahlians"
                                label-key="nama"
                                value-key="id"
                                placeholder="Pilih program keahlian tujuan..."
                                search-placeholder="Ketik nama program..."
                            />
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">
                                Penanggung Jawab Baru <span class="text-rose-500">*</span>
                            </label>
                            <SearchableSelect
                                v-model="form.penanggung_jawab_baru"
                                :options="gurus"
                                label-key="nama"
                                value-key="nama"
                                placeholder="Pilih nama guru atau ketik..."
                                search-placeholder="Ketik nama guru PJ baru..."
                                :allow-custom="true"
                                :error="form.errors.penanggung_jawab_baru"
                            />
                            <p v-if="form.errors.penanggung_jawab_baru" class="text-[11px] text-rose-500 mt-1 m-0">{{ form.errors.penanggung_jawab_baru }}</p>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">
                                Tanggal Mutasi <span class="text-rose-500">*</span>
                            </label>
                            <input 
                                v-model="form.tanggal_mutasi" 
                                type="date"
                                class="w-full py-2.5 px-3.5 rounded-xl border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] text-xs text-slate-800 dark:text-slate-100 outline-none focus:border-[#499a13]"
                                :class="{'border-rose-400': form.errors.tanggal_mutasi}" 
                            />
                            <p v-if="form.errors.tanggal_mutasi" class="text-[11px] text-rose-500 mt-1 m-0">{{ form.errors.tanggal_mutasi }}</p>
                        </div>
                    </div>
                </div>

                <div class="border-t border-slate-100 dark:border-[#1f293d]"></div>

                <!-- 3. TANDA TANGAN DIGITAL BAST MUTASI (OPSIONAL) -->
                <div class="space-y-3">
                    <div class="flex items-center justify-between flex-wrap gap-2">
                        <div class="flex items-center gap-2">
                            <PenTool class="w-4 h-4 text-[#499a13]" />
                            <h3 class="text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 m-0">
                                Tanda Tangan Digital Berita Acara <span class="text-slate-400 font-normal">(Opsional)</span>
                            </h3>
                        </div>
                        
                        <!-- Toggle PJ Asal / PJ Baru -->
                        <div class="flex rounded-xl bg-slate-100 dark:bg-[#162032] p-1 border border-slate-200 dark:border-[#1f293d] text-xs">
                            <button type="button" @click="activeSignerTab = 'sebelumnya'"
                                class="px-3 py-1 rounded-lg font-bold transition cursor-pointer flex items-center gap-1.5"
                                :class="activeSignerTab === 'sebelumnya' ? 'bg-[#499a13] text-white shadow-2xs' : 'text-slate-600 dark:text-slate-400 hover:text-slate-900'">
                                <span>PJ Sebelumnya</span>
                                <span v-if="form.ttd_penanggung_jawab_sebelumnya" class="w-2 h-2 rounded-full bg-emerald-300 inline-block"></span>
                            </button>
                            <button type="button" @click="activeSignerTab = 'baru'"
                                class="px-3 py-1 rounded-lg font-bold transition cursor-pointer flex items-center gap-1.5"
                                :class="activeSignerTab === 'baru' ? 'bg-[#499a13] text-white shadow-2xs' : 'text-slate-600 dark:text-slate-400 hover:text-slate-900'">
                                <span>PJ Baru</span>
                                <span v-if="form.ttd_penanggung_jawab_baru" class="w-2 h-2 rounded-full bg-emerald-300 inline-block"></span>
                            </button>
                        </div>
                    </div>

                    <p class="text-[11px] text-slate-500 dark:text-slate-400 m-0">
                        {{ activeSignerTab === 'sebelumnya' 
                            ? 'Penanggung jawab ruangan asal (yang menyerahkan) dapat langsung membubuhkan tanda tangan digital di sini.' 
                            : 'Penanggung jawab ruangan baru (' + (form.penanggung_jawab_baru || 'yang menerima') + ') dapat langsung membubuhkan tanda tangan digital di sini.' }}
                        Tanda tangan ini otomatis dikonversi menjadi QR Code tanda tangan digital pada Berita Acara.
                    </p>

                    <div class="bg-white dark:bg-[#162032] p-3 rounded-2xl border border-slate-200 dark:border-[#1f293d]">
                        <div v-show="activeSignerTab === 'sebelumnya'">
                            <div class="flex items-center justify-between mb-2 px-1">
                                <span class="text-[11px] font-bold text-slate-600 dark:text-slate-300">Goreskan TTD PJ Sebelumnya:</span>
                                <span v-if="form.ttd_penanggung_jawab_sebelumnya" class="text-[10px] font-semibold text-emerald-600 dark:text-emerald-400 flex items-center gap-1">
                                    <Check class="w-3 h-3" /> Sudah Terisi
                                </span>
                            </div>
                            <SignaturePad
                                v-model="form.ttd_penanggung_jawab_sebelumnya"
                                :height="135"
                                placeholder="Tanda tangani di sini untuk Penanggung Jawab Ruangan Asal..."
                            />
                        </div>

                        <div v-show="activeSignerTab === 'baru'">
                            <div class="flex items-center justify-between mb-2 px-1">
                                <span class="text-[11px] font-bold text-slate-600 dark:text-slate-300">Goreskan TTD PJ Baru ({{ form.penanggung_jawab_baru || 'Penerima' }}):</span>
                                <span v-if="form.ttd_penanggung_jawab_baru" class="text-[10px] font-semibold text-emerald-600 dark:text-emerald-400 flex items-center gap-1">
                                    <Check class="w-3 h-3" /> Sudah Terisi
                                </span>
                            </div>
                            <SignaturePad
                                v-model="form.ttd_penanggung_jawab_baru"
                                :height="135"
                                placeholder="Tanda tangani di sini untuk Penanggung Jawab Ruangan Baru..."
                            />
                        </div>
                    </div>
                </div>

                <div class="border-t border-slate-100 dark:border-[#1f293d]"></div>

                <!-- 4. ALASAN & CATATAN -->
                <div class="space-y-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">
                            Alasan Mutasi <span class="text-rose-500">*</span>
                        </label>
                        <textarea 
                            v-model="form.alasan" 
                            rows="2" 
                            required
                            placeholder="Jelaskan alasan perpindahan atau mutasi aset modal..."
                            class="w-full py-2.5 px-3.5 rounded-xl border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] text-xs text-slate-800 dark:text-slate-100 outline-none focus:border-[#499a13] resize-y placeholder:text-slate-400"
                            :class="{'border-rose-400': form.errors.alasan}"></textarea>
                        <p v-if="form.errors.alasan" class="text-[11px] text-rose-500 mt-1 m-0">{{ form.errors.alasan }}</p>
                    </div>
                </div>

                <!-- 4. FOOTER ACTIONS -->
                <div class="pt-4 border-t border-slate-100 dark:border-[#1f293d] flex items-center justify-between gap-4 flex-wrap">
                    <div class="flex items-center gap-2 text-xs text-slate-500 dark:text-slate-400">
                        <Info class="w-4 h-4 text-[#499a13] shrink-0" />
                        <span>
                            {{ isAutoApproved 
                                ? 'Mutasi akan langsung disetujui dan lokasi aset resmi dipindahkan.' 
                                : 'Pengajuan mutasi akan masuk status antrean menunggu persetujuan Waka Sarpras.' 
                            }}
                        </span>
                    </div>

                    <div class="flex items-center gap-3 ml-auto">
                        <Link href="/mutasi"
                            class="px-5 py-2.5 rounded-xl border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] text-slate-700 dark:text-slate-300 text-xs font-bold hover:bg-slate-50 dark:hover:bg-[#1e293b] transition-colors no-underline">
                            Batal
                        </Link>
                        <button type="submit" :disabled="form.processing || form.aset_ids.length === 0"
                            class="px-6 py-2.5 rounded-xl text-white text-xs font-bold shadow-md transition-colors cursor-pointer flex items-center gap-2 bg-[#499a13] hover:bg-[#3d8210] shadow-emerald-900/10 disabled:opacity-50">
                            <Save class="w-3.5 h-3.5" v-if="!form.processing" />
                            <span>{{ form.processing ? 'Menyimpan...' : (isAutoApproved ? 'Simpan & Eksekusi Mutasi' : 'Ajukan Permohonan Mutasi') }}</span>
                        </button>
                    </div>
                </div>

            </form>

        </div>

    </AuthenticatedLayout>
</template>
