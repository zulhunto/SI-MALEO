<script setup>
import { ref, computed } from 'vue';
import { router, usePage, useForm } from '@inertiajs/vue3';
import QRScannerModal from '@/Components/QRScannerModal.vue';
import { useToast } from '@/Composables/useToast';
import { 
    Scan, 
    X, 
    ArrowLeftRight, 
    AlertTriangle, 
    RotateCcw, 
    Check, 
    Building2, 
    Package, 
    CheckCircle2,
    Clock
} from 'lucide-vue-next';

const { addToast } = useToast();
const page = usePage();

const user = computed(() => page.props.auth?.user);
const role = computed(() => user.value?.role || 'user');
const namaTipe = computed(() => user.value?.tipe_user?.nama_tipe || user.value?.tipeUser?.nama_tipe || '');
const isOperatorSarpras = computed(() => {
    if (['admin', 'sarpras', 'waka'].includes(role.value)) return true;
    return role.value === 'operator';
});
const canScan = computed(() => !!user.value);

const showScanner = ref(false);
const showActionMenu = ref(false);
const showReturnModal = ref(false);
const isLookingUp = ref(false);
const scannedCode = ref('');
const lookupResult = ref(null);

const returnForm = useForm({
    kondisi_kembali:        'Baik',
    tanggal_kembali_aktual: new Date().toISOString().split('T')[0],
    catatan_pengembalian:   '',
});

function open() {
    if (!canScan.value) {
        addToast('Silakan login terlebih dahulu untuk menggunakan fitur Pindai QR.', 'warning');
        return;
    }
    showScanner.value = true;
}

function close() {
    showScanner.value = false;
}

defineExpose({
    open,
    close,
    canScan
});

async function handleScan(result) {
    showScanner.value = false;
    scannedCode.value = result;
    isLookingUp.value = true;

    try {
        const response = await fetch(`/scan/lookup?code=${encodeURIComponent(result)}`);
        const data = await response.json();
        isLookingUp.value = false;

        if (!data || !data.success) {
            addToast(data?.message || 'Kode QR tidak dapat diverifikasi di sistem.', 'error');
            return;
        }

        lookupResult.value = data;
        const itemType = data.type; // 'aset' | 'ruangan' | 'ttd_digital'
        const codeParam = data.item?.kode || result;

        if (itemType === 'ttd_digital') {
            addToast(`Tanda tangan digital untuk ${data.item?.penerima || 'BAST'} terdeteksi. Membuka detail verifikasi...`, 'success');
            if (data.url) {
                window.open(data.url, '_blank');
            }
            return;
        }

        // 1. Role GURU
        if (role.value === 'guru') {
            if (itemType === 'aset') {
                // Sesuai instruksi: Guru scan aset langsung diarahkan ke modul lapor kerusakan, data terinput otomatis
                addToast(`Aset ${data.item?.nama || codeParam} terdeteksi. Mengarahkan ke form lapor kerusakan...`, 'info');
                router.visit(`/guru/lapor-kerusakan?scan=${encodeURIComponent(codeParam)}`);
            } else {
                // Guru scan ruangan: Munculkan pilihan (Pinjam Ruangan atau Lapor Kerusakan Ruangan)
                showActionMenu.value = true;
            }
            return;
        }

        // 2. Role KAPROG
        if (role.value === 'kaprog') {
            if (itemType === 'aset') {
                // Kaprog scan aset: langsung diarahkan ke modul lapor kerusakan kaprog
                addToast(`Aset ${data.item?.nama || codeParam} terdeteksi. Mengarahkan ke form lapor kerusakan...`, 'info');
                router.visit(`/program-keahlian/lapor-kerusakan?scan=${encodeURIComponent(codeParam)}`);
            } else {
                // Kaprog scan ruangan: Munculkan pilihan (Pinjam Ruangan atau Lapor Kerusakan Ruangan)
                showActionMenu.value = true;
            }
            return;
        }

        // 3. Role USER UMUM
        if (role.value === 'user') {
            if (itemType === 'aset') {
                router.visit(`/pinjam-aset?scan=${encodeURIComponent(codeParam)}`);
            } else {
                router.visit(`/pinjam-ruangan?scan=${encodeURIComponent(codeParam)}`);
            }
            return;
        }

        // 4. Role OPERATOR, SARPRAS, WAKA, ADMIN (dan role lainnya):
        // Selalu tampilkan Action Menu agar pengguna dapat memilih tindakan
        showActionMenu.value = true;

    } catch (e) {
        isLookingUp.value = false;
        console.error('Scan lookup error:', e);
        addToast('Terjadi kesalahan saat memverifikasi kode QR.', 'error');
    }
}

function handleActionSelect(action) {
    showActionMenu.value = false;
    const code = lookupResult.value?.item?.kode || scannedCode.value;

    if (action === 'pinjam-aset') {
        router.visit(`/peminjaman/create?scan=${encodeURIComponent(code)}`);
    } else if (action === 'pinjam-ruangan') {
        if (role.value === 'guru') {
            router.visit(`/guru/peminjaman?scan=${encodeURIComponent(code)}`);
        } else if (role.value === 'kaprog') {
            router.visit(`/pinjam-ruangan?scan=${encodeURIComponent(code)}`);
        } else {
            router.visit(`/peminjaman/create?scan=${encodeURIComponent(code)}`);
        }
    } else if (action === 'lapor') {
        if (role.value === 'guru') {
            router.visit(`/guru/lapor-kerusakan?scan=${encodeURIComponent(code)}`);
        } else if (role.value === 'kaprog') {
            router.visit(`/program-keahlian/lapor-kerusakan?scan=${encodeURIComponent(code)}`);
        } else {
            router.visit(`/laporan-kerusakan/create?scan=${encodeURIComponent(code)}`);
        }
    } else if (action === 'kembalikan') {
        if (lookupResult.value?.active_loan) {
            returnForm.kondisi_kembali = 'Baik';
            returnForm.tanggal_kembali_aktual = new Date().toISOString().split('T')[0];
            returnForm.catatan_pengembalian = '';
            showReturnModal.value = true;
        } else {
            addToast(`Aset "${lookupResult.value?.item?.nama || code}" saat ini tidak sedang dalam status dipinjam.`, 'warning');
        }
    }
}

function submitReturn() {
    if (!lookupResult.value?.active_loan) return;
    
    returnForm.post(`/peminjaman/${lookupResult.value.active_loan.id}/pengembalian`, {
        preserveScroll: true,
        onSuccess: () => {
            showReturnModal.value = false;
            addToast('Pengembalian aset berhasil dicatat!', 'success');
        },
        onError: () => {
            addToast('Gagal memproses pengembalian aset. Periksa isian formulir.', 'error');
        }
    });
}
</script>

<template>
    <Teleport to="body">
        <!-- 1. Scanner Camera Modal -->
        <QRScannerModal :show="showScanner" title="Pindai QR Code" @close="showScanner = false" @scan="handleScan" />

        <!-- 2. Action Choice Modal -->
        <div v-if="showActionMenu && lookupResult" class="fixed inset-0 z-[9999] flex items-center justify-center p-4">
            <div @click="showActionMenu = false" class="absolute inset-0 bg-slate-900/50 backdrop-blur-xs"></div>
            
            <div class="relative bg-white dark:bg-[#111827] rounded-2xl p-6 sm:p-7 max-w-sm w-full shadow-2xl border border-slate-200 dark:border-[#1f293d] animate-in fade-in zoom-in-95 duration-150">
                <!-- Icon Header -->
                <div class="w-13 h-13 rounded-full bg-emerald-50 dark:bg-emerald-950/60 border border-emerald-200 dark:border-emerald-800 flex items-center justify-center mx-auto mb-3.5">
                    <Scan class="w-6 h-6 text-[#3a7c0e] dark:text-[#52aa15]" />
                </div>

                <h3 class="text-base font-extrabold text-slate-900 dark:text-slate-100 text-center m-0 mb-1">
                    {{ lookupResult.type === 'ruangan' ? 'Pilih Tindakan Ruangan' : 'Pilih Tindakan Aset' }}
                </h3>
                
                <p class="text-xs text-slate-500 dark:text-slate-400 text-center m-0 mb-4 break-words">
                    {{ lookupResult.item?.nama || scannedCode }} 
                    <span v-if="lookupResult.item?.kode" class="font-mono text-slate-400 dark:text-slate-500">({{ lookupResult.item.kode }})</span>
                </p>

                <!-- Status Loan Info -->
                <div v-if="lookupResult.type === 'aset'" class="mb-4 p-2.5 rounded-xl border text-xs"
                    :class="lookupResult.active_loan 
                        ? 'bg-amber-50 dark:bg-amber-950/40 border-amber-200 dark:border-amber-800 text-amber-800 dark:text-amber-300' 
                        : 'bg-slate-50 dark:bg-[#162032] border-slate-200 dark:border-slate-800 text-slate-600 dark:text-slate-400'">
                    <div class="flex items-center gap-1.5 font-bold mb-0.5">
                        <Clock class="w-3.5 h-3.5" />
                        <span>{{ lookupResult.active_loan ? 'Sedang Dipinjam' : 'Tidak Dalam Peminjaman' }}</span>
                    </div>
                    <div v-if="lookupResult.active_loan" class="text-[11px] opacity-90 truncate">
                        Peminjam: {{ lookupResult.active_loan.nama_peminjam }} ({{ lookupResult.active_loan.kode_peminjaman }})
                    </div>
                </div>

                <!-- ACTIONS LIST -->
                <div class="flex flex-col gap-2.5">
                    
                    <!-- A. RUANGAN ACTIONS (Guru, Kaprog, Operator, Admin, Sarpras, Waka) -->
                    <template v-if="lookupResult.type === 'ruangan'">
                        <!-- Pinjam Ruangan -->
                        <button type="button" @click="handleActionSelect('pinjam-ruangan')" 
                            class="w-full p-3.5 rounded-xl bg-blue-50/80 hover:bg-blue-100 dark:bg-blue-950/40 dark:hover:bg-blue-900/50 border border-blue-200 dark:border-blue-800 flex items-center gap-3 cursor-pointer text-left transition-colors">
                            <div class="w-10 h-10 rounded-lg bg-white dark:bg-[#162032] flex items-center justify-center text-blue-600 dark:text-blue-400 shrink-0 shadow-2xs">
                                <Building2 class="w-5 h-5" />
                            </div>
                            <div>
                                <p class="text-xs font-bold text-blue-950 dark:text-blue-200 m-0 mb-0.5">Pinjam Ruangan</p>
                                <p class="text-[11px] text-blue-600 dark:text-blue-400 m-0">Gunakan ruangan untuk pembelajaran/kegiatan</p>
                            </div>
                        </button>

                        <!-- Lapor Kerusakan Ruangan -->
                        <button type="button" @click="handleActionSelect('lapor')" 
                            class="w-full p-3.5 rounded-xl bg-rose-50/80 hover:bg-rose-100 dark:bg-rose-950/40 dark:hover:bg-rose-900/50 border border-rose-200 dark:border-rose-800 flex items-center gap-3 cursor-pointer text-left transition-colors">
                            <div class="w-10 h-10 rounded-lg bg-white dark:bg-[#162032] flex items-center justify-center text-rose-600 dark:text-rose-400 shrink-0 shadow-2xs">
                                <AlertTriangle class="w-5 h-5" />
                            </div>
                            <div>
                                <p class="text-xs font-bold text-rose-950 dark:text-rose-200 m-0 mb-0.5">Lapor Kerusakan Ruangan</p>
                                <p class="text-[11px] text-rose-600 dark:text-rose-400 m-0">Laporkan kendala fasilitas di ruangan ini</p>
                            </div>
                        </button>
                    </template>

                    <!-- B. ASET ACTIONS -->
                    <template v-else-if="lookupResult.type === 'aset'">
                        <!-- Pinjam Aset -->
                        <button type="button" @click="handleActionSelect('pinjam-aset')" 
                            class="w-full p-3 rounded-xl bg-emerald-50/80 hover:bg-emerald-100 dark:bg-emerald-950/40 dark:hover:bg-emerald-900/50 border border-emerald-200 dark:border-emerald-800 flex items-center gap-3 cursor-pointer text-left transition-colors">
                            <div class="w-9 h-9 rounded-lg bg-white dark:bg-[#162032] flex items-center justify-center text-emerald-600 dark:text-emerald-400 shrink-0 shadow-2xs">
                                <Package class="w-4 h-4" />
                            </div>
                            <div>
                                <p class="text-xs font-bold text-emerald-950 dark:text-emerald-200 m-0 mb-0.5">Pinjam Aset</p>
                                <p class="text-[11px] text-emerald-600 dark:text-emerald-400 m-0">Buat formulir peminjaman unit aset ini</p>
                            </div>
                        </button>

                        <!-- Lapor Kerusakan Aset -->
                        <button type="button" @click="handleActionSelect('lapor')" 
                            class="w-full p-3 rounded-xl bg-rose-50/80 hover:bg-rose-100 dark:bg-rose-950/40 dark:hover:bg-rose-900/50 border border-rose-200 dark:border-rose-800 flex items-center gap-3 cursor-pointer text-left transition-colors">
                            <div class="w-9 h-9 rounded-lg bg-white dark:bg-[#162032] flex items-center justify-center text-rose-600 dark:text-rose-400 shrink-0 shadow-2xs">
                                <AlertTriangle class="w-4 h-4" />
                            </div>
                            <div>
                                <p class="text-xs font-bold text-rose-950 dark:text-rose-200 m-0 mb-0.5">Lapor Kerusakan</p>
                                <p class="text-[11px] text-rose-600 dark:text-rose-400 m-0">Laporkan kendala fisik atau kerusakan aset</p>
                            </div>
                        </button>

                        <!-- Kembalikan Aset -->
                        <button type="button" @click="handleActionSelect('kembalikan')" 
                            class="w-full p-3 rounded-xl bg-blue-50/80 hover:bg-blue-100 dark:bg-blue-950/40 dark:hover:bg-blue-900/50 border border-blue-200 dark:border-blue-800 flex items-center gap-3 cursor-pointer text-left transition-colors"
                            :class="{ 'opacity-60': !lookupResult.active_loan }">
                            <div class="w-9 h-9 rounded-lg bg-white dark:bg-[#162032] flex items-center justify-center text-blue-600 dark:text-blue-400 shrink-0 shadow-2xs">
                                <RotateCcw class="w-4 h-4" />
                            </div>
                            <div class="flex-1 min-w-0">
                                <div class="flex items-center justify-between">
                                    <p class="text-xs font-bold text-blue-950 dark:text-blue-200 m-0 mb-0.5">Kembalikan Aset</p>
                                    <span v-if="lookupResult.active_loan" class="text-[9px] font-extrabold uppercase px-1.5 py-0.5 bg-emerald-100 text-emerald-800 dark:bg-emerald-900/60 dark:text-emerald-300 rounded">Dipinjam</span>
                                </div>
                                <p class="text-[11px] text-blue-600 dark:text-blue-400 m-0 truncate">
                                    {{ lookupResult.active_loan ? 'Proses pengembalian unit aset' : 'Tidak ada pinjaman aktif' }}
                                </p>
                            </div>
                        </button>
                    </template>

                </div>

                <!-- Cancel Button -->
                <button type="button" @click="showActionMenu = false" 
                    class="w-full mt-3.5 py-2.5 rounded-xl border border-slate-200 dark:border-slate-800 text-slate-600 dark:text-slate-400 text-xs font-bold hover:bg-slate-50 dark:hover:bg-[#162032] transition-colors cursor-pointer">
                    Batal
                </button>
            </div>
        </div>

        <!-- 3. Pengembalian Aset Modal (Tepat sesuai screenshot media_1794069187976_25e000a6.png) -->
        <div v-if="showReturnModal && lookupResult?.active_loan" class="fixed inset-0 z-[10000] flex items-center justify-center p-4 bg-black/50 backdrop-blur-xs">
            <div class="bg-white dark:bg-[#111827] rounded-2xl border border-slate-200 dark:border-[#1f293d] shadow-2xl max-w-md w-full overflow-hidden transition-all animate-in fade-in zoom-in-95 duration-150">
                
                <div class="p-5 border-b border-slate-100 dark:border-[#1f293d] flex items-center justify-between">
                    <div>
                        <h3 class="text-base font-extrabold text-slate-900 dark:text-slate-100 m-0">
                            Pengembalian Aset
                        </h3>
                        <span class="font-mono text-xs text-slate-400">
                            {{ lookupResult.active_loan.kode_peminjaman }}
                        </span>
                    </div>
                    <button type="button" @click="showReturnModal = false" class="text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 cursor-pointer">
                        <X class="w-5 h-5" />
                    </button>
                </div>

                <form @submit.prevent="submitReturn" class="p-5 space-y-4">
                    
                    <div class="p-3.5 rounded-xl border border-slate-100 dark:border-[#1f293d] bg-slate-50 dark:bg-[#162032] text-xs space-y-2">
                        <div class="flex justify-between items-center">
                            <span class="text-slate-400">Peminjam:</span>
                            <span class="font-bold text-slate-800 dark:text-slate-200 text-sm">{{ lookupResult.active_loan.nama_peminjam }}</span>
                        </div>
                        <div class="flex justify-between items-center">
                            <span class="text-slate-400">Item:</span>
                            <span class="font-bold text-slate-800 dark:text-slate-200 text-sm">{{ lookupResult.active_loan.nama_item }}</span>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">
                            Tanggal Pengembalian <span class="text-rose-500">*</span>
                        </label>
                        <input v-model="returnForm.tanggal_kembali_aktual" type="date" required
                            class="w-full py-2.5 px-3 rounded-lg border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] text-xs text-slate-800 dark:text-slate-100 outline-none focus:border-[#499a13]" />
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-2">
                            Kondisi Fisik Saat Dikembalikan <span class="text-rose-500">*</span>
                        </label>
                        <div class="grid grid-cols-3 gap-2">
                            <button type="button" @click="returnForm.kondisi_kembali = 'Baik'"
                                class="py-2.5 px-2.5 rounded-lg border text-center text-xs font-bold transition-all cursor-pointer"
                                :class="returnForm.kondisi_kembali === 'Baik'
                                    ? 'bg-[#3a7c0e] hover:bg-[#346f0d] text-white border-[#3a7c0e] shadow-xs'
                                    : 'border-slate-200 dark:border-[#1f293d] text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-[#1f293d]'">
                                Baik
                            </button>
                            <button type="button" @click="returnForm.kondisi_kembali = 'Rusak Ringan'"
                                class="py-2.5 px-2.5 rounded-lg border text-center text-xs font-bold transition-all cursor-pointer"
                                :class="returnForm.kondisi_kembali === 'Rusak Ringan'
                                    ? 'bg-amber-600 hover:bg-amber-700 text-white border-amber-600 shadow-xs'
                                    : 'border-slate-200 dark:border-[#1f293d] text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-[#1f293d]'">
                                Rusak Ringan
                            </button>
                            <button type="button" @click="returnForm.kondisi_kembali = 'Rusak Berat'"
                                class="py-2.5 px-2.5 rounded-lg border text-center text-xs font-bold transition-all cursor-pointer"
                                :class="returnForm.kondisi_kembali === 'Rusak Berat'
                                    ? 'bg-rose-600 hover:bg-rose-700 text-white border-rose-600 shadow-xs'
                                    : 'border-slate-200 dark:border-[#1f293d] text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-[#1f293d]'">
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
                        <button type="button" @click="showReturnModal = false"
                            class="px-4 py-2 rounded-lg border border-slate-200 dark:border-[#1f293d] text-xs font-semibold text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-[#1f293d] cursor-pointer">
                            Batal
                        </button>
                        <button type="submit" :disabled="returnForm.processing"
                            class="px-4 py-2 rounded-lg bg-[#3a7c0e] hover:bg-[#346f0d] text-white text-xs font-bold shadow-xs transition-colors cursor-pointer flex items-center gap-1.5">
                            <Check class="w-4 h-4" />
                            <span>{{ returnForm.processing ? 'Menyimpan...' : 'Simpan Pengembalian' }}</span>
                        </button>
                    </div>

                </form>

            </div>
        </div>
    </Teleport>
</template>

