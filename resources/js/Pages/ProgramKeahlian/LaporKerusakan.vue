<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import SearchableSelect from '@/Components/SearchableSelect.vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { ref, watch, onMounted, onBeforeUnmount, computed, nextTick } from 'vue';
import { compressImage } from '@/Utils/imageCompressor';
import ImageLightboxModal from '@/Components/ImageLightboxModal.vue';
import { 
    Camera, 
    Upload, 
    CheckCircle2, 
    X, 
    ArrowRight,
    Clock,
    Box, 
    Building2, 
    Send, 
    MapPin, 
    AlertCircle 
} from 'lucide-vue-next';
import { useToast } from '@/Composables/useToast';

const { addToast } = useToast();
const page = usePage();

const userRole = computed(() => page.props.auth?.user?.role);
const riwayatLink = computed(() => {
    if (['guru', 'koordinator_mapel'].includes(userRole.value)) return '/guru/riwayat-laporan';
    if (userRole.value === 'kaprog') return '/program-keahlian/riwayat-laporan';
    return '/riwayat-laporan';
});

const props = defineProps({
    asetsProp: { type: Array, default: () => [] },
    ruangansProp: { type: Array, default: () => [] },
});

// Lightbox state for in-app photo preview
const lightboxState = ref({
    show: false,
    images: [],
    initialIndex: 0,
    title: 'Pratinjau Foto Kerusakan'
});

const openLightbox = (images, initialIndex = 0, title = 'Pratinjau Foto Kerusakan') => {
    lightboxState.value = {
        show: true,
        images: Array.isArray(images) ? images : [images],
        initialIndex,
        title
    };
};

// Form state
const form = ref({
    tipe_laporan: 'Aset', // 'Aset' atau 'Ruangan'
    aset: '',
    jumlah_rusak: 1,
    ruangan: '',
    bagian: '',
    deskripsi: '',
    tingkat: 'Sedang',
    fotos: [],
});

const fotoPreviews = ref([]);
const isSubmitting = ref(false);
const submitted = ref(false);

// Camera & File state
const showCameraModal = ref(false);
const videoRef = ref(null);
const canvasRef = ref(null);
const cameraStream = ref(null);
const cameraError = ref('');
const fileInputRef = ref(null);

// Format opsi Aset untuk SearchableSelect
const formattedAsets = computed(() => {
    return (props.asetsProp || []).map(a => {
        const kode = a.kode_aset || a.kode || '';
        const subParts = [];
        if (kode && kode !== '-') subParts.push(kode);
        if (a.lokasi) subParts.push(a.lokasi);
        if (a.jumlah && a.jumlah > 1) subParts.push(`${a.jumlah} Unit`);
        return {
            id: a.id,
            nama: a.nama_aset || a.nama || 'Aset',
            sublabel: subParts.join(' • '),
            kode: kode,
            lokasi: a.lokasi || '',
            raw: a
        };
    });
});

// Format opsi Ruangan untuk SearchableSelect
const formattedRuangans = computed(() => {
    return (props.ruangansProp || []).map(r => {
        const kode = r.kode || '';
        const subParts = [];
        if (kode && kode !== '-') subParts.push(kode);
        if (r.lokasi) subParts.push(r.lokasi);
        return {
            id: r.id,
            nama: r.nama_ruangan || r.nama || 'Ruangan',
            sublabel: subParts.join(' • '),
            kode: kode,
            lokasi: r.lokasi || '',
            raw: r
        };
    });
});

const selectedAsetDetail = computed(() => {
    if (!form.value.aset) return null;
    return formattedAsets.value.find(a => a.id === form.value.aset) || null;
});

const selectedRuanganDetail = computed(() => {
    if (!form.value.ruangan) return null;
    return formattedRuangans.value.find(r => r.id === form.value.ruangan) || null;
});

const bagianList = [
    'Atap / Plafon',
    'Dinding',
    'Lantai',
    'Pintu / Jendela',
    'Listrik / Stop Kontak',
    'AC / Ventilasi',
    'Saluran Air',
    'Lainnya'
];

watch(() => form.value.tipe_laporan, () => {
    form.value.aset = '';
    form.value.jumlah_rusak = 1;
    form.value.ruangan = '';
    form.value.bagian = '';
});

watch(() => form.value.aset, () => {
    form.value.jumlah_rusak = 1;
});

onMounted(() => {
    const params = new URLSearchParams(window.location.search);
    const scanned = params.get('scan');
    if (scanned) {
        const s = scanned.toLowerCase().trim();
        const matchedAset = formattedAsets.value.find(a => 
            String(a.id) === s || 
            (a.kode && a.kode.toLowerCase().includes(s)) ||
            (a.nama && a.nama.toLowerCase().includes(s)) ||
            (a.sublabel && a.sublabel.toLowerCase().includes(s))
        );
        if (matchedAset) {
            form.value.tipe_laporan = 'Aset';
            nextTick(() => {
                form.value.aset = matchedAset.id;
            });
        } else {
            const matchedRuangan = formattedRuangans.value.find(r => 
                String(r.id) === s || 
                (r.kode && r.kode.toLowerCase().includes(s)) ||
                (r.nama && r.nama.toLowerCase().includes(s)) ||
                (r.sublabel && r.sublabel.toLowerCase().includes(s))
            );
            if (matchedRuangan) {
                form.value.tipe_laporan = 'Ruangan';
                nextTick(() => {
                    form.value.ruangan = matchedRuangan.id;
                });
            }
        }
    }
});

onBeforeUnmount(() => {
    stopCamera();
});

// Camera logic
async function openCamera() {
    cameraError.value = '';
    showCameraModal.value = true;

    await new Promise(r => setTimeout(r, 120));

    try {
        const constraints = {
            video: {
                facingMode: { ideal: 'environment' },
                width: { ideal: 1280 },
                height: { ideal: 720 },
            },
            audio: false,
        };
        const stream = await navigator.mediaDevices.getUserMedia(constraints);
        cameraStream.value = stream;
        if (videoRef.value) {
            videoRef.value.srcObject = stream;
            videoRef.value.play();
        }
    } catch (err) {
        cameraError.value = 'Tidak dapat mengakses kamera perangkat. Pastikan izin kamera telah diberikan.';
        addToast('Tidak dapat mengakses kamera perangkat.', 'error');
        console.error('Camera error:', err);
    }
}

function stopCamera() {
    if (cameraStream.value) {
        cameraStream.value.getTracks().forEach(t => t.stop());
        cameraStream.value = null;
    }
    showCameraModal.value = false;
}

async function capturePhoto() {
    if (!videoRef.value || !canvasRef.value) return;

    const video = videoRef.value;
    const canvas = canvasRef.value;
    canvas.width = video.videoWidth || 1280;
    canvas.height = video.videoHeight || 720;
    canvas.getContext('2d').drawImage(video, 0, 0);

    canvas.toBlob(async (blob) => {
        if (!blob) return;
        const file = new File([blob], `foto_${Date.now()}.jpg`, { type: 'image/jpeg' });
        stopCamera();
        await processFiles([file]);
    }, 'image/jpeg', 0.92);
}

async function processFiles(files) {
    if (!files || files.length === 0) return;
    for (const file of files) {
        if (form.value.fotos.length >= 4) {
            addToast('Maksimal 4 foto bukti yang dapat dilampirkan.', 'warning');
            break;
        }
        if (!file.type.startsWith('image/')) {
            addToast('Berkas harus berupa gambar.', 'warning');
            continue;
        }
        try {
            const result = await compressImage(file, { targetSizeKB: 200 });
            form.value.fotos.push(result.file);
            fotoPreviews.value.push({
                url: result.preview,
                size: (result.size / 1024).toFixed(0)
            });
        } catch (err) {
            addToast('Gagal memproses gambar.', 'error');
            console.error('Compress error:', err);
        }
    }
}

function handleFileInputChange(event) {
    const files = Array.from(event.target.files || []);
    if (files.length > 0) {
        processFiles(files);
    }
    event.target.value = '';
}

function removeFoto(index) {
    if (fotoPreviews.value[index]?.url) {
        URL.revokeObjectURL(fotoPreviews.value[index].url);
    }
    form.value.fotos.splice(index, 1);
    fotoPreviews.value.splice(index, 1);
}

function resetForm() {
    form.value.tipe_laporan = 'Aset';
    form.value.aset = '';
    form.value.ruangan = '';
    form.value.bagian = '';
    form.value.deskripsi = '';
    form.value.tingkat = 'Sedang';
    form.value.fotos = [];
    fotoPreviews.value = [];
    submitted.value = false;
}

function handleSubmit() {
    if (form.value.tipe_laporan === 'Aset' && !form.value.aset) {
        addToast('Silakan pilih aset atau barang yang rusak terlebih dahulu.', 'warning');
        return;
    }
    if (form.value.tipe_laporan === 'Ruangan' && !form.value.ruangan) {
        addToast('Silakan pilih ruangan yang rusak terlebih dahulu.', 'warning');
        return;
    }
    if (!form.value.deskripsi || !form.value.deskripsi.trim()) {
        addToast('Silakan isi deskripsi kerusakan secara detail.', 'warning');
        return;
    }

    isSubmitting.value = true;
    
    const formData = new FormData();
    formData.append('tipe_laporan', form.value.tipe_laporan);
    if (form.value.tipe_laporan === 'Aset') {
        formData.append('aset_id', form.value.aset);
        if (form.value.jumlah_rusak) {
            formData.append('jumlah_rusak', form.value.jumlah_rusak);
        }
    } else {
        formData.append('ruangan_id', form.value.ruangan);
        if (form.value.bagian) formData.append('bagian', form.value.bagian);
    }
    formData.append('deskripsi', form.value.deskripsi.trim());
    formData.append('tingkat', form.value.tingkat);
    
    form.value.fotos.forEach((foto, i) => {
        formData.append(`fotos[${i}]`, foto);
    });

    router.post('/laporan-kerusakan', formData, {
        onSuccess: () => {
            isSubmitting.value = false;
            submitted.value = true;
            addToast('Laporan kerusakan berhasil dikirim ke Tim Sarpras.', 'success');
        },
        onError: (errors) => {
            isSubmitting.value = false;
            const firstErr = Object.values(errors || {})[0];
            addToast(firstErr || 'Gagal mengirim laporan. Periksa kembali isian formulir.', 'error');
        }
    });
}

function goBack() {
    if (typeof window !== 'undefined' && window.history.length > 1) {
        window.history.back();
    } else {
        router.visit('/dashboard');
    }
}
</script>

<template>
    <Head title="Lapor Kerusakan" />
    <AuthenticatedLayout page-title="Lapor Kerusakan">

        <!-- Camera Modal -->
        <div v-if="showCameraModal" class="fixed inset-0 z-50 bg-black/90 backdrop-blur-xs flex flex-col items-center justify-center p-4">
            <div class="w-full max-w-md space-y-4">
                <!-- Error state -->
                <div v-if="cameraError" class="bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-900 rounded-2xl p-5 text-center">
                    <p class="text-xs font-semibold text-rose-600 dark:text-rose-400 mb-3">{{ cameraError }}</p>
                    <button type="button" @click="stopCamera" class="px-4 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold transition cursor-pointer">
                        Tutup
                    </button>
                </div>
                <!-- Video preview -->
                <div v-else class="relative rounded-2xl overflow-hidden bg-black shadow-2xl border border-white/10">
                    <video ref="videoRef" autoplay playsinline muted class="w-full block max-h-[60vh] object-cover"></video>
                    <canvas ref="canvasRef" class="hidden"></canvas>
                    
                    <!-- Controls -->
                    <div class="absolute bottom-5 inset-x-0 flex items-center justify-center gap-6">
                        <button type="button" @click="stopCamera" class="w-11 h-11 rounded-full bg-white/20 border border-white/40 text-white flex items-center justify-center backdrop-blur-md hover:bg-white/30 transition cursor-pointer" title="Batal">
                            <X class="w-5 h-5" />
                        </button>
                        <button type="button" @click="capturePhoto" class="w-16 h-16 rounded-full bg-white border-4 border-white/50 flex items-center justify-center shadow-lg hover:scale-105 active:scale-95 transition cursor-pointer" title="Ambil Foto">
                            <div class="w-12 h-12 rounded-full bg-[#499a13]"></div>
                        </button>
                        <div class="w-11 h-11"></div>
                    </div>
                </div>
                <p class="text-xs text-white/60 text-center m-0">Arahkan kamera ke objek yang rusak, lalu tekan tombol hijau.</p>
            </div>
        </div>

        <div class="max-w-4xl mx-auto space-y-6">

            <!-- Header Navigasi & Judul Bersih -->
            <div class="flex items-center justify-between flex-wrap gap-3">
                <div>
                    <h2 class="text-lg sm:text-xl font-extrabold text-slate-900 dark:text-slate-100 m-0">
                        Lapor Kerusakan Fasilitas
                    </h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5 mb-0">
                        Ajukan pelaporan kerusakan aset modal atau ruangan sekolah untuk segera ditindaklanjuti.
                    </p>
                </div>
                <Link :href="riwayatLink"
                    class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] hover:bg-slate-50 dark:hover:bg-[#1e293b] text-slate-700 dark:text-slate-200 font-semibold text-xs transition-colors shadow-2xs no-underline">
                    <Clock class="w-3.5 h-3.5 text-slate-500" />
                    <span>Riwayat Laporan</span>
                </Link>
            </div>

            <!-- Modal Sukses Pengiriman Laporan (Clean Dialog Modal SI MALEO) -->
            <div v-if="submitted" class="fixed inset-0 z-50 flex items-center justify-center p-4">
                <!-- Backdrop Gelap & Blur -->
                <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs transition-opacity" 
                     @click="submitted = false; resetForm()"></div>

                <!-- Konten Modal -->
                <div class="relative bg-white dark:bg-[#111827] rounded-3xl border border-slate-200 dark:border-[#1f293d] p-6 sm:p-8 max-w-md w-full shadow-2xl text-center space-y-5 z-10 animate-in fade-in zoom-in-95 duration-200">
                    <!-- Tombol Silang (X) -->
                    <button type="button" 
                            @click="submitted = false; resetForm()"
                            class="absolute right-4 top-4 w-8 h-8 rounded-xl bg-slate-100 dark:bg-slate-800 text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 flex items-center justify-center transition cursor-pointer border-none"
                            title="Tutup">
                        <X class="w-4 h-4" />
                    </button>

                    <!-- Icon Sukses Besar -->
                    <div class="w-16 h-16 rounded-2xl bg-emerald-50 dark:bg-emerald-950/60 text-[#499a13] flex items-center justify-center mx-auto shadow-inner">
                        <CheckCircle2 class="w-9 h-9" />
                    </div>

                    <!-- Judul & Keterangan -->
                    <div>
                        <h3 class="text-lg font-extrabold text-slate-900 dark:text-slate-100 m-0">
                            Laporan Berhasil Dikirim
                        </h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-2 mb-0 leading-relaxed">
                            Laporan kerusakan fasilitas Anda telah resmi tercatat di sistem SI MALEO dan segera diverifikasi oleh Tim Sarpras.
                        </p>
                    </div>

                    <!-- Tombol Aksi Rapi Terstruktur (Tidak Teracak) -->
                    <div class="space-y-2.5 pt-2">
                        <Link :href="riwayatLink" 
                              class="w-full py-2.5 px-4 rounded-xl bg-[#499a13] hover:bg-[#3d8210] text-white text-xs font-bold shadow-md shadow-emerald-900/10 flex items-center justify-center gap-2 transition no-underline">
                            <span>Lihat di Riwayat Laporan</span>
                            <ArrowRight class="w-4 h-4" />
                        </Link>
                        <button type="button" 
                                @click="submitted = false; resetForm()" 
                                class="w-full py-2.5 px-4 rounded-xl border border-slate-200 dark:border-[#1f293d] bg-slate-50 dark:bg-[#162032] text-slate-700 dark:text-slate-300 text-xs font-semibold hover:bg-slate-100 dark:hover:bg-[#1f293d] transition cursor-pointer">
                            Buat Laporan Lainnya
                        </button>
                    </div>
                </div>
            </div>

            <!-- Form Utama (Clean, Tegas & Terpadu) -->
            <form @submit.prevent="handleSubmit" class="bg-white dark:bg-[#111827] rounded-2xl border border-slate-200 dark:border-[#1f293d] p-6 sm:p-7 shadow-xs space-y-6 transition-colors">

                <!-- 1. IDENTIFIKASI OBJEK RUSAK -->
                <div class="space-y-4">
                    <div class="flex items-center justify-between flex-wrap gap-2">
                        <label class="text-xs font-bold text-slate-700 dark:text-slate-300">
                            Pilih Jenis Objek <span class="text-rose-500">*</span>
                        </label>
                        <!-- Segment Control Bersih (Sama seperti Form Peminjaman) -->
                        <div class="inline-flex p-1 bg-slate-100 dark:bg-[#162032] rounded-xl border border-slate-200/80 dark:border-slate-800">
                            <button type="button" @click="form.tipe_laporan = 'Aset'"
                                class="px-3.5 py-1.5 rounded-lg text-xs font-bold flex items-center gap-1.5 transition-all cursor-pointer"
                                :class="form.tipe_laporan === 'Aset' 
                                    ? 'bg-white dark:bg-[#111827] text-slate-900 dark:text-slate-100 shadow-2xs' 
                                    : 'text-slate-500 hover:text-slate-700 dark:text-slate-400'">
                                <Box class="w-3.5 h-3.5 text-[#499a13]" />
                                <span>Aset Modal</span>
                            </button>
                            <button type="button" @click="form.tipe_laporan = 'Ruangan'"
                                class="px-3.5 py-1.5 rounded-lg text-xs font-bold flex items-center gap-1.5 transition-all cursor-pointer"
                                :class="form.tipe_laporan === 'Ruangan' 
                                    ? 'bg-white dark:bg-[#111827] text-slate-900 dark:text-slate-100 shadow-2xs' 
                                    : 'text-slate-500 hover:text-slate-700 dark:text-slate-400'">
                                <Building2 class="w-3.5 h-3.5 text-[#499a13]" />
                                <span>Ruangan Sekolah</span>
                            </button>
                        </div>
                    </div>

                    <!-- Pilihan Aset -->
                    <div v-if="form.tipe_laporan === 'Aset'" class="space-y-2">
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300">
                            Pilih Unit Aset / Barang <span class="text-rose-500">*</span>
                        </label>
                        <SearchableSelect
                            v-model="form.aset"
                            :options="formattedAsets"
                            label-key="nama"
                            value-key="id"
                            sublabel-key="sublabel"
                            placeholder="-- Pilih Barang yang Rusak --"
                            search-placeholder="Ketik untuk mencari nama barang, kode register, atau lokasi..."
                        />

                        <!-- Card Preview Aset Terpilih -->
                        <div v-if="selectedAsetDetail" class="p-3 rounded-xl border border-slate-200/90 dark:border-[#1f293d] bg-slate-50/70 dark:bg-[#162032]/40 flex items-center justify-between gap-3">
                            <div class="flex items-center gap-2.5 min-w-0">
                                <div class="w-8 h-8 rounded-lg bg-emerald-50 dark:bg-emerald-950/60 text-[#499a13] flex items-center justify-center shrink-0">
                                    <Box class="w-4 h-4" />
                                </div>
                                <div class="min-w-0">
                                    <div class="flex items-center gap-2 flex-wrap">
                                        <span class="text-xs font-bold text-slate-800 dark:text-slate-100 truncate">{{ selectedAsetDetail.nama }}</span>
                                        <span v-if="selectedAsetDetail.kode && selectedAsetDetail.kode !== '-'" class="text-[10px] font-mono text-slate-500 bg-white dark:bg-[#111827] border border-slate-200 dark:border-slate-800 px-1.5 py-0.5 rounded">{{ selectedAsetDetail.kode }}</span>
                                    </div>
                                    <p v-if="selectedAsetDetail.lokasi" class="text-[11px] text-slate-500 dark:text-slate-400 m-0 mt-0.5 flex items-center gap-1">
                                        <MapPin class="w-3 h-3 text-slate-400 shrink-0" />
                                        <span>{{ selectedAsetDetail.lokasi }}</span>
                                    </p>
                                </div>
                            </div>
                            <button type="button" @click="form.aset = ''" class="text-slate-400 hover:text-rose-500 transition-colors p-1 cursor-pointer shrink-0" title="Ganti pilihan aset">
                                <X class="w-4 h-4" />
                            </button>
                        </div>

                        <!-- Input Jumlah Unit Rusak (Untuk Aset Kolektif) -->
                        <div v-if="selectedAsetDetail && (selectedAsetDetail.raw?.jumlah > 1)" class="p-3.5 rounded-xl border border-emerald-200 dark:border-emerald-800/80 bg-emerald-50/50 dark:bg-emerald-950/20 space-y-2">
                            <div class="flex items-center justify-between">
                                <label class="text-xs font-bold text-slate-700 dark:text-slate-300">
                                    Jumlah Unit yang Rusak <span class="text-rose-500">*</span>
                                </label>
                                <span class="text-[11px] font-semibold text-emerald-700 dark:text-emerald-400">
                                    Total di Ruangan: <strong>{{ selectedAsetDetail.raw.jumlah }} Unit</strong>
                                </span>
                            </div>
                            <div class="flex items-center gap-2">
                                <input 
                                    type="number" 
                                    min="1" 
                                    :max="selectedAsetDetail.raw.jumlah"
                                    v-model.number="form.jumlah_rusak"
                                    class="w-28 py-2 px-3 text-xs font-bold rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-[#111827] text-slate-800 dark:text-slate-100 focus:border-[#499a13] focus:ring-0"
                                />
                                <span class="text-xs text-slate-500 dark:text-slate-400">Unit rusak (unit yang masih baik tetap berada di inventaris)</span>
                            </div>
                        </div>
                    </div>

                    <!-- Pilihan Ruangan -->
                    <div v-if="form.tipe_laporan === 'Ruangan'" class="space-y-4">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">
                                    Pilih Ruangan <span class="text-rose-500">*</span>
                                </label>
                                <SearchableSelect
                                    v-model="form.ruangan"
                                    :options="formattedRuangans"
                                    label-key="nama"
                                    value-key="id"
                                    sublabel-key="sublabel"
                                    placeholder="-- Pilih Ruangan --"
                                    search-placeholder="Ketik untuk mencari nama ruangan atau gedung..."
                                />
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">
                                    Bagian yang Rusak <span class="text-slate-400 font-normal">(Opsional)</span>
                                </label>
                                <select v-model="form.bagian" 
                                    class="w-full py-2.5 px-3.5 rounded-xl border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] text-xs text-slate-800 dark:text-slate-100 outline-none focus:border-[#499a13]">
                                    <option value="">-- Pilih Bagian (Boleh Dikosongkan) --</option>
                                    <option v-for="b in bagianList" :key="b" :value="b">{{ b }}</option>
                                </select>
                            </div>
                        </div>

                        <!-- Card Preview Ruangan Terpilih -->
                        <div v-if="selectedRuanganDetail" class="p-3 rounded-xl border border-slate-200/90 dark:border-[#1f293d] bg-slate-50/70 dark:bg-[#162032]/40 flex items-center justify-between gap-3">
                            <div class="flex items-center gap-2.5 min-w-0">
                                <div class="w-8 h-8 rounded-lg bg-emerald-50 dark:bg-emerald-950/60 text-[#499a13] flex items-center justify-center shrink-0">
                                    <Building2 class="w-4 h-4" />
                                </div>
                                <div class="min-w-0">
                                    <div class="flex items-center gap-2 flex-wrap">
                                        <span class="text-xs font-bold text-slate-800 dark:text-slate-100 truncate">{{ selectedRuanganDetail.nama }}</span>
                                        <span v-if="selectedRuanganDetail.kode && selectedRuanganDetail.kode !== '-'" class="text-[10px] font-mono text-slate-500 bg-white dark:bg-[#111827] border border-slate-200 dark:border-slate-800 px-1.5 py-0.5 rounded">{{ selectedRuanganDetail.kode }}</span>
                                    </div>
                                    <p v-if="selectedRuanganDetail.lokasi" class="text-[11px] text-slate-500 dark:text-slate-400 m-0 mt-0.5 flex items-center gap-1">
                                        <MapPin class="w-3 h-3 text-slate-400 shrink-0" />
                                        <span>{{ selectedRuanganDetail.lokasi }}</span>
                                    </p>
                                </div>
                            </div>
                            <button type="button" @click="form.ruangan = ''" class="text-slate-400 hover:text-rose-500 transition-colors p-1 cursor-pointer shrink-0" title="Ganti pilihan ruangan">
                                <X class="w-4 h-4" />
                            </button>
                        </div>
                    </div>
                </div>

                <div class="border-t border-slate-100 dark:border-[#1f293d]"></div>

                <!-- 2. DESKRIPSI KERUSAKAN -->
                <div class="space-y-1.5">
                    <label class="block text-xs font-bold text-slate-700 dark:text-slate-300">
                        Deskripsi Kerusakan <span class="text-rose-500">*</span>
                    </label>
                    <textarea 
                        v-model="form.deskripsi" 
                        rows="3" 
                        required 
                        placeholder="Jelaskan kondisi atau kendala kerusakan secara detail..."
                        class="w-full py-2.5 px-3.5 rounded-xl border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] text-xs text-slate-800 dark:text-slate-100 outline-none focus:border-[#499a13] resize-y placeholder:text-slate-400"></textarea>
                    <p class="text-[11px] text-slate-400 dark:text-slate-500 m-0">
                        Tingkat keparahan kerusakan akan diverifikasi langsung oleh Tim Sarpras saat penanganan.
                    </p>
                </div>

                <div class="border-t border-slate-100 dark:border-[#1f293d]"></div>

                <!-- 3. DOKUMENTASI FOTO (OPSIONAL) -->
                <div class="space-y-3">
                    <div class="flex items-center justify-between">
                        <label class="text-xs font-bold text-slate-700 dark:text-slate-300">
                            Bukti Foto Kerusakan <span class="text-slate-400 font-normal">(Opsional)</span>
                        </label>
                        <span class="text-[11px] text-slate-500 dark:text-slate-400 font-medium">
                            {{ fotoPreviews.length }} / 4 foto
                        </span>
                    </div>

                    <!-- Pratinjau Foto Grid -->
                    <div v-if="fotoPreviews.length > 0" class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                        <div 
                            v-for="(preview, idx) in fotoPreviews" 
                            :key="idx" 
                            class="relative aspect-video sm:aspect-square rounded-xl overflow-hidden border border-slate-200 dark:border-[#1f293d] bg-slate-100 dark:bg-slate-800 group shadow-2xs">
                            <img 
                                :src="preview.url" 
                                alt="Pratinjau Foto" 
                                class="w-full h-full object-cover cursor-pointer hover:scale-105 transition duration-300" 
                                @click="openLightbox(fotoPreviews.map(p => p.url), idx, 'Foto Kerusakan #' + (idx + 1))"
                                title="Klik untuk memperbesar foto di layar"
                            />
                            <div class="absolute inset-0 bg-black/20 opacity-0 group-hover:opacity-100 transition-opacity pointer-events-none"></div>
                            <button 
                                type="button" 
                                @click="removeFoto(idx)" 
                                title="Hapus foto"
                                class="absolute top-2 right-2 w-6 h-6 rounded-full bg-slate-900/70 hover:bg-rose-600 text-white flex items-center justify-center transition-colors cursor-pointer backdrop-blur-xs z-10">
                                <X class="w-3.5 h-3.5" />
                            </button>
                            <span class="absolute bottom-1.5 left-2 text-[10px] font-mono text-white/90 bg-black/40 px-1.5 py-0.5 rounded backdrop-blur-xs pointer-events-none">
                                {{ preview.size }} KB
                            </span>
                        </div>
                    </div>

                    <!-- Tombol Aksi Upload / Kamera Bersih -->
                    <div v-if="fotoPreviews.length < 4" class="flex items-center gap-3 flex-wrap">
                        <button 
                            type="button" 
                            @click="openCamera"
                            class="px-4 py-2.5 rounded-xl border border-slate-200 dark:border-[#1f293d] bg-slate-50 dark:bg-[#162032] hover:bg-slate-100 dark:hover:bg-[#1f293d] text-xs font-bold text-slate-700 dark:text-slate-200 flex items-center gap-2 transition-colors cursor-pointer">
                            <Camera class="w-4 h-4 text-[#499a13]" />
                            <span>Ambil dari Kamera</span>
                        </button>
                        <button 
                            type="button" 
                            @click="fileInputRef?.click()"
                            class="px-4 py-2.5 rounded-xl border border-slate-200 dark:border-[#1f293d] bg-slate-50 dark:bg-[#162032] hover:bg-slate-100 dark:hover:bg-[#1f293d] text-xs font-bold text-slate-700 dark:text-slate-200 flex items-center gap-2 transition-colors cursor-pointer">
                            <Upload class="w-4 h-4 text-slate-500 dark:text-slate-400" />
                            <span>Pilih Berkas Foto</span>
                        </button>
                    </div>

                    <!-- Input Berkas Tersembunyi -->
                    <input 
                        ref="fileInputRef" 
                        type="file" 
                        accept="image/jpeg,image/png,image/jpg,image/webp" 
                        multiple 
                        class="hidden" 
                        @change="handleFileInputChange" 
                    />
                </div>

                <!-- 4. FOOTER ACTIONS (Sama persis seperti Form Peminjaman) -->
                <div class="pt-4 border-t border-slate-100 dark:border-[#1f293d] flex items-center justify-end gap-3">
                    <button type="button" @click="goBack"
                        class="px-5 py-2.5 rounded-xl border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] text-slate-700 dark:text-slate-300 text-xs font-bold hover:bg-slate-50 dark:hover:bg-[#1e293b] transition-colors cursor-pointer">
                        Batal
                    </button>
                    <button type="submit" :disabled="isSubmitting"
                        class="px-6 py-2.5 rounded-xl text-white text-xs font-bold shadow-md transition-colors cursor-pointer flex items-center gap-2 bg-[#499a13] hover:bg-[#3d8210] shadow-emerald-900/10 disabled:opacity-50">
                        <Send class="w-3.5 h-3.5" v-if="!isSubmitting" />
                        <span>{{ isSubmitting ? 'Mengirim Laporan...' : 'Kirim Laporan Kerusakan' }}</span>
                    </button>
                </div>

            </form>

        </div>

        <!-- Lightbox Pratinjau Foto Layar Penuh -->
        <ImageLightboxModal 
            :show="lightboxState.show" 
            :images="lightboxState.images" 
            :initial-index="lightboxState.initialIndex" 
            :title="lightboxState.title" 
            @close="lightboxState.show = false" 
        />

    </AuthenticatedLayout>
</template>
