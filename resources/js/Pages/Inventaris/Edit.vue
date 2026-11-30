<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import SearchableSelect from '@/Components/SearchableSelect.vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { ref, watch, computed } from 'vue';
import { compressImage } from '@/Utils/imageCompressor';
import { useToast } from '@/Composables/useToast';
import { Calculator, ArrowLeft, Save, Info, Lock, Package, PackagePlus } from 'lucide-vue-next';
import ImageLightboxModal from '@/Components/ImageLightboxModal.vue';
import RestockBhpModal from '@/Components/RestockBhpModal.vue';

const { addToast } = useToast();
const page = usePage();
const showImageModal = ref(false);
const showRestockModal = ref(false);

const handleRestockSuccess = () => {
    addToast('Stok persediaan berhasil ditambahkan ke riwayat penerimaan.', 'success');
};

const props = defineProps({
    id:           { type: Number, required: true },
    aset:         { type: Object, required: true },
    ruangansProp:         { type: Array, default: () => [] },
    gurusProp:            { type: Array, default: () => [] },
    programKeahliansProp: { type: Array, default: () => [] },
});

const initialJenis = props.aset.jenis_aset || props.aset.jenis || 'Modal';

const userRole = computed(() => page.props.auth?.user?.role);
const canChangeJenis = computed(() => {
    if (['admin', 'sarpras'].includes(userRole.value)) return true;
    const perms = page.props.auth?.user?.tipe_user?.permissions || page.props.auth?.user?.tipeUser?.permissions || [];
    if (perms.includes('*')) return true;
    return perms.includes('inventaris_modal_kelola') && perms.includes('inventaris_habis_pakai_kelola');
});

const isHabisPakai = computed(() => form.jenis === 'Barang Habis Pakai');

const kategoriList = computed(() => {
    return form.jenis === 'Barang Habis Pakai' 
        ? ['ATK', 'Perlengkapan Kebersihan', 'Tinta & Toner', 'Konsumsi', 'Lainnya']
        : ['Elektronik', 'Furnitur', 'Perlengkapan', 'Kendaraan', 'Bangunan', 'Lainnya'];
});

const jenisList = ['Modal', 'Barang Habis Pakai'];

const satuanList = computed(() => {
    return form.jenis === 'Barang Habis Pakai'
        ? ['Pcs', 'Buah', 'Lembar', 'Rim', 'Batang', 'Botol', 'Buku', 'Set', 'Pack', 'Roll', 'Lainnya']
        : ['Unit', 'Buah', 'Set', 'Lembar', 'Rim', 'Kg', 'Meter', 'Pasang', 'Paket', 'Lainnya'];
});

const satuanKemasanList = ['Box', 'Rim', 'Dus', 'Pack', 'Lusin', 'Botol', 'Roll', 'Kodi', 'Lainnya'];

const caraPerolehanList = ['APBN', 'APBD', 'Komite Sekolah', 'Hibah', 'Lainnya'];
const kondisiList = ['Baik', 'Rusak Ringan', 'Rusak Berat'];

const form = useForm({
    _method: 'PUT',
    nama_aset: props.aset.nama_aset || '',
    kode_barang: props.aset.kode_barang || '',
    nomor_register: props.aset.nomor_register || '',
    merek_tipe: props.aset.merek_tipe || '',
    spesifikasi: props.aset.spesifikasi || '',
    kategori: props.aset.kategori || (initialJenis === 'Barang Habis Pakai' ? 'Perlengkapan' : 'Elektronik'),
    jenis: initialJenis,
    jumlah: props.aset.jumlah || 1,
    jumlah_kemasan: props.aset.jumlah_kemasan || props.aset.jumlah || 1,
    satuan_kemasan: props.aset.satuan_kemasan || 'Box',
    isi_per_kemasan: props.aset.isi_per_kemasan || 1,
    satuan: props.aset.satuan || (initialJenis === 'Barang Habis Pakai' ? 'Pcs' : 'Unit'),
    harga_kemasan: props.aset.harga_kemasan || '',
    harga_satuan_perolehan: props.aset.harga_satuan_perolehan || '',
    nilai_perolehan: props.aset.nilai_perolehan || 0,
    cara_perolehan: props.aset.cara_perolehan || '',
    tanggal_perolehan: props.aset.tanggal_perolehan || '',
    tahun_pengadaan: props.aset.tahun_pengadaan || '',
    ba: props.aset.ba || '',
    keterangan: props.aset.keterangan || '',
    ruangan_id: props.aset.ruangan_id || '',
    nama_ruangan_manual: '',
    program_keahlian_id: props.aset.program_keahlian_id || '',
    penanggung_jawab: props.aset.penanggung_jawab || '',
    kondisi_barang: props.aset.kondisi_barang || 'Baik',
    catatan_lapangan: props.aset.catatan_lapangan || '',
    dokumentasi: null,
    tanggal_kadaluarsa: props.aset.tanggal_kadaluarsa || '',
    batas_stok_minimum: props.aset.batas_stok_minimum || 0,
});

// Handler Pilihan "Lainnya" agar dapat diisi manual oleh user
const initialKategori = props.aset.kategori || (initialJenis === 'Barang Habis Pakai' ? 'Perlengkapan' : 'Elektronik');
const isKategoriPredefined = kategoriList.value.filter(k => k !== 'Lainnya').includes(initialKategori);
const selectedKategori = ref(isKategoriPredefined ? initialKategori : (initialKategori ? 'Lainnya' : ''));
const customKategori = ref(isKategoriPredefined ? '' : initialKategori);

const initialSatuan = props.aset.satuan || (initialJenis === 'Barang Habis Pakai' ? 'Pcs' : 'Unit');
const isSatuanPredefined = satuanList.value.filter(s => s !== 'Lainnya').includes(initialSatuan);
const selectedSatuan = ref(isSatuanPredefined ? initialSatuan : (initialSatuan ? 'Lainnya' : ''));
const customSatuan = ref(isSatuanPredefined ? '' : initialSatuan);

const initialSatuanKemasan = props.aset.satuan_kemasan || 'Box';
const isSatuanKemasanPredefined = satuanKemasanList.filter(s => s !== 'Lainnya').includes(initialSatuanKemasan);
const selectedSatuanKemasan = ref(isSatuanKemasanPredefined ? initialSatuanKemasan : (initialSatuanKemasan ? 'Lainnya' : ''));
const customSatuanKemasan = ref(isSatuanKemasanPredefined ? '' : initialSatuanKemasan);

const initialCaraPerolehan = props.aset.cara_perolehan || '';
const isCaraPerolehanPredefined = caraPerolehanList.filter(c => c !== 'Lainnya').includes(initialCaraPerolehan);
const selectedCaraPerolehan = ref(isCaraPerolehanPredefined ? initialCaraPerolehan : (initialCaraPerolehan ? 'Lainnya' : ''));
const customCaraPerolehan = ref(isCaraPerolehanPredefined ? '' : initialCaraPerolehan);

watch([selectedKategori, customKategori], ([sel, cust]) => {
    form.kategori = sel === 'Lainnya' ? (cust.trim() || 'Lainnya') : sel;
});

watch([selectedSatuan, customSatuan], ([sel, cust]) => {
    form.satuan = sel === 'Lainnya' ? (cust.trim() || 'Lainnya') : sel;
});

watch([selectedSatuanKemasan, customSatuanKemasan], ([sel, cust]) => {
    form.satuan_kemasan = sel === 'Lainnya' ? (cust.trim() || 'Lainnya') : sel;
});

watch([selectedCaraPerolehan, customCaraPerolehan], ([sel, cust]) => {
    if (!isHabisPakai.value) {
        form.cara_perolehan = sel === 'Lainnya' ? (cust.trim() || 'Lainnya') : sel;
    }
});

// Mode Input Ruangan (Dropdown vs Manual)
const isManualRuangan = ref(false);

function setRuanganMode(manual) {
    isManualRuangan.value = manual;
    if (manual) {
        if (form.ruangan_id) {
            const found = props.ruangansProp.find(r => String(r.id) === String(form.ruangan_id));
            if (found) {
                form.nama_ruangan_manual = found.nama_ruangan;
            } else if (typeof form.ruangan_id === 'string') {
                form.nama_ruangan_manual = form.ruangan_id;
            }
        }
        form.ruangan_id = '';
    } else {
        if (form.nama_ruangan_manual) {
            const found = props.ruangansProp.find(r => r.nama_ruangan.toLowerCase() === form.nama_ruangan_manual.toLowerCase());
            if (found) {
                form.ruangan_id = found.id;
            }
        }
        form.nama_ruangan_manual = '';
    }
}



// Hitung otomatis Nilai Perolehan (Read-only)
watch([() => form.harga_satuan_perolehan, () => form.jumlah], ([harga, jml]) => {
    const h = Number(harga) || 0;
    const j = Number(jml) || 0;
    form.nilai_perolehan = h * j;
}, { immediate: true });

// Sinkronisasi otomatis Tahun Pengadaan jika belum terisi
watch(() => form.tanggal_perolehan, (val) => {
    if (val && val.includes('-')) {
        const yr = val.split('-')[0];
        if (yr && yr.length === 4 && !form.tahun_pengadaan) {
            form.tahun_pengadaan = yr;
        }
    }
});

// Format Rupiah Input Helper
const initialHarga = props.aset.harga_satuan_perolehan ? new Intl.NumberFormat('id-ID').format(props.aset.harga_satuan_perolehan) : '';
const formattedHargaSatuan = ref(initialHarga);

const initialHargaKemasan = props.aset.harga_kemasan ? new Intl.NumberFormat('id-ID').format(props.aset.harga_kemasan) : '';
const formattedHargaKemasan = ref(initialHargaKemasan);

function onHargaInput(e) {
    const raw = e.target.value.replace(/\D/g, '');
    form.harga_satuan_perolehan = raw ? Number(raw) : '';
    formattedHargaSatuan.value = raw ? new Intl.NumberFormat('id-ID').format(raw) : '';
}

function onHargaKemasanInput(e) {
    const raw = e.target.value.replace(/\D/g, '');
    form.harga_kemasan = raw ? Number(raw) : '';
    formattedHargaKemasan.value = raw ? new Intl.NumberFormat('id-ID').format(raw) : '';
    recalculateBhpPrices();
}

function formatRupiah(val) {
    if (!val || isNaN(val)) return 'Rp 0';
    return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(val);
}

// File Upload Handling
const filePreview = ref(props.aset.dokumentasi_url || null);
const fileName = ref('');
const isImage = ref(props.aset.dokumentasi_url ? (/\.(jpg|jpeg|png|webp)$/i).test(props.aset.dokumentasi_url) : false);
const isCompressing = ref(false);

async function handleFileChange(e) {
    const file = e.target.files[0];
    if (!file) return;

    if (!file.type.startsWith('image/')) {
        addToast('Hanya berkas gambar (JPG, JPEG, PNG, WebP) yang diperbolehkan.', 'warning');
        e.target.value = '';
        return;
    }

    try {
        isCompressing.value = true;
        const result = await compressImage(file, { targetSizeKB: 200 });
        form.dokumentasi = result.file;
        fileName.value = `${result.file.name} (${(result.size / 1024).toFixed(0)} KB)`;
        isImage.value = true;
        filePreview.value = result.preview;
    } catch (err) {
        addToast('Gagal mengompresi gambar: ' + err.message, 'error');
        e.target.value = '';
    } finally {
        isCompressing.value = false;
    }
}

function removeNewFile() {
    form.dokumentasi = null;
    fileName.value = '';
    filePreview.value = props.aset.dokumentasi_url || null;
    isImage.value = props.aset.dokumentasi_url ? (/\.(jpg|jpeg|png|webp)$/i).test(props.aset.dokumentasi_url) : false;
}

function handleSubmit() {
    // Karena form mengirim file upload multipart via method PUT, kirim via router.post dengan _method: PUT
    form.post(`/inventaris/${props.id}`, {
        forceFormData: true,
        onError: (errors) => {
            const firstErr = Object.values(errors)[0] || 'Gagal memperbarui aset. Periksa kembali kelengkapan form.';
            addToast(firstErr, 'error');
        }
    });
}

// Webcam Handling
const showWebcam = ref(false);
const videoRef = ref(null);
const streamRef = ref(null);

async function openWebcam() {
    showWebcam.value = true;
    try {
        const stream = await navigator.mediaDevices.getUserMedia({ 
            video: { 
                facingMode: { ideal: 'environment' },
                width: { ideal: 1280 },
                height: { ideal: 720 }
            } 
        });
        streamRef.value = stream;
        // Wait for video element to render in Teleport
        setTimeout(() => {
            if (videoRef.value) {
                videoRef.value.srcObject = stream;
            }
        }, 100);
    } catch (err) {
        addToast('Tidak dapat mengakses kamera. Pastikan izin kamera telah diberikan atau perangkat Anda memiliki kamera.', 'error');
        closeWebcam();
    }
}

function closeWebcam() {
    if (streamRef.value) {
        streamRef.value.getTracks().forEach(track => track.stop());
        streamRef.value = null;
    }
    showWebcam.value = false;
}

async function captureWebcam() {
    if (!videoRef.value) return;
    const canvas = document.createElement('canvas');
    canvas.width = videoRef.value.videoWidth || 1280;
    canvas.height = videoRef.value.videoHeight || 720;
    const ctx = canvas.getContext('2d');
    ctx.drawImage(videoRef.value, 0, 0, canvas.width, canvas.height);
    
    canvas.toBlob(async (blob) => {
        if (!blob) return;
        const rawFile = new File([blob], `Kamera_${Date.now()}.jpg`, { type: 'image/jpeg' });
        closeWebcam();

        try {
            isCompressing.value = true;
            const result = await compressImage(rawFile, { targetSizeKB: 200 });
            form.dokumentasi = result.file;
            fileName.value = `${result.file.name} (${(result.size / 1024).toFixed(0)} KB)`;
            isImage.value = true;
            filePreview.value = result.preview;
        } catch (err) {
            addToast('Gagal memproses foto kamera: ' + err.message, 'error');
        } finally {
            isCompressing.value = false;
        }
    }, 'image/jpeg', 0.95);
}
</script>

<template>
    <Head :title="isHabisPakai ? `Edit Barang Habis Pakai - ${aset.nama_aset}` : `Edit Aset - ${aset.nama_aset}`" />
    <AuthenticatedLayout :page-title="isHabisPakai ? 'Edit Barang Habis Pakai' : 'Edit Aset KIB'">

        <div class="max-w-4xl mx-auto space-y-6">

            <!-- Header Navigasi & Judul Bersih -->
            <div class="flex items-center gap-3">
                <Link :href="isHabisPakai ? '/inventaris/habis-pakai' : `/inventaris/${props.id}`" 
                    class="w-9 h-9 rounded-xl border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] hover:bg-slate-50 dark:hover:bg-[#1f293d] flex items-center justify-center text-slate-600 dark:text-slate-300 no-underline transition-colors shadow-2xs shrink-0 cursor-pointer"
                    title="Kembali">
                    <ArrowLeft class="w-4 h-4" />
                </Link>
                <div>
                    <h2 class="text-lg sm:text-xl font-extrabold text-slate-900 dark:text-slate-100 m-0">
                        {{ isHabisPakai ? 'Edit Barang Habis Pakai: ' + aset.nama_aset : 'Edit Aset: ' + aset.nama_aset }}
                    </h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5 mb-0">
                        {{ isHabisPakai ? 'Perbarui data persediaan stok barang habis pakai' : 'Perbarui data aset pada buku induk inventaris' }}
                    </p>
                </div>
            </div>

            <!-- Info Perubahan -->
            <div class="p-3.5 rounded-xl border border-amber-200 dark:border-amber-900/60 bg-amber-50/70 dark:bg-amber-950/20 text-xs flex items-center gap-2.5">
                <Info class="w-4 h-4 text-amber-600 dark:text-amber-400 shrink-0" />
                <p class="m-0 text-[11.5px] text-amber-800 dark:text-amber-300 leading-relaxed">
                    {{ isHabisPakai ? 'Perubahan data pada form ini akan disinkronkan secara otomatis dengan buku persediaan stok barang.' : 'Perubahan data pada form ini akan disinkronkan secara otomatis dengan buku induk inventaris.' }}
                </p>
            </div>

            <form @submit.prevent="handleSubmit" class="space-y-6">

                    <!-- 1. IDENTITAS BARANG -->
                    <div style="background:#fff;border-radius:16px;border:1px solid #e8ecf0;padding:24px;box-shadow:0 1px 4px rgba(0,0,0,0.04);">
                        <div style="display:flex;align-items:center;gap:10px;margin-bottom:20px;padding-bottom:16px;border-bottom:1px solid #f1f5f9;">
                            <div style="width:36px;height:36px;border-radius:10px;background:#f3fbee;display:flex;align-items:center;justify-content:center;">
                                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="#499a13" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                            </div>
                            <div>
                                <h3 style="font-size:15px;font-weight:700;color:#0f172a;margin:0;">{{ isHabisPakai ? 'Identitas Barang Habis Pakai' : 'Identitas Barang (KIB)' }}</h3>
                                <p style="font-size:12px;color:#94a3b8;margin:0;">{{ isHabisPakai ? 'Nama persediaan, kode SKU, merek, dan kuantitas barang' : 'Klasifikasi pemerintah, registrasi, dan data spesifikasi' }}</p>
                            </div>
                        </div>
                        
                        <div class="grid grid-cols-1 md:grid-cols-2" style="gap:16px;">
                            <!-- Nama Aset -->
                            <div style="grid-column:1/-1;">
                                <label style="display:block;font-size:12px;font-weight:700;color:#374151;margin-bottom:6px;">{{ isHabisPakai ? 'Nama Barang Persediaan' : 'Nama Aset / Barang' }} <span style="color:#f43f5e;">*</span></label>
                                <input
                                    v-model="form.nama_aset"
                                    type="text"
                                    :placeholder="isHabisPakai ? 'Contoh: Kertas HVS A4 80gr Sinar Dunia / Spidol Snowman Hitam' : 'Contoh: Mesin Bor Tangan Maktec 16mm'"
                                    style="width:100%;padding:10px 14px;border-radius:10px;border:1.5px solid #e8ecf0;font-size:13px;color:#0f172a;outline:none;box-sizing:border-box;"
                                    :style="form.errors.nama_aset ? 'border-color:#f43f5e;' : ''"
                                    @blur="$event.target.style.borderColor=form.errors.nama_aset ? '#f43f5e' : '#e8ecf0'"
                                />
                                <p v-if="form.errors.nama_aset" style="font-size:11px;color:#f43f5e;margin-top:4px;">{{ form.errors.nama_aset }}</p>
                            </div>

                            <!-- Kode Unit Lengkap (Read-only Preview - Modal only) -->
                            <div v-if="!isHabisPakai">
                                <label style="display:block;font-size:12px;font-weight:700;color:#374151;margin-bottom:6px;">Kode Aset Unit</label>
                                <input
                                    :value="form.kode_barang ? (form.kode_barang + '.' + (form.nomor_register || '0001')) : aset.kode"
                                    disabled
                                    type="text"
                                    style="width:100%;padding:10px 14px;border-radius:10px;border:1.5px solid #e8ecf0;font-size:13px;font-family:monospace;font-weight:700;color:#499a13;background:#f8fafc;box-sizing:border-box;"
                                />
                                <span style="font-size:10px;color:#94a3b8;margin-top:2px;display:block;">Identitas lengkap fisik: {Kode Barang}.{Register}</span>
                            </div>

                            <!-- Kode Barang (Modal only) -->
                            <div v-if="!isHabisPakai">
                                <label style="display:block;font-size:12px;font-weight:700;color:#374151;margin-bottom:6px;">
                                    Kode Barang (Identitas Nama Aset)
                                </label>
                                <input
                                    v-model="form.kode_barang"
                                    type="text"
                                    placeholder="Contoh: 02.06.01.02.001"
                                    style="width:100%;padding:10px 14px;border-radius:10px;border:1.5px solid #e8ecf0;font-size:13px;color:#0f172a;outline:none;box-sizing:border-box;"
                                />
                                <p style="font-size:10px;color:#64748b;margin-top:2px;">1 Kode mengidentifikasikan 1 nama aset</p>
                                <p v-if="form.errors.kode_barang" style="font-size:11px;color:#f43f5e;margin-top:4px;">{{ form.errors.kode_barang }}</p>
                            </div>

                            <!-- Nomor Register (Modal only) -->
                            <div v-if="!isHabisPakai">
                                <label style="display:block;font-size:12px;font-weight:700;color:#374151;margin-bottom:6px;">Nomor Register (Unit Item Fisik)</label>
                                <input
                                    v-model="form.nomor_register"
                                    type="text"
                                    placeholder="Contoh: 0001"
                                    style="width:100%;padding:10px 14px;border-radius:10px;border:1.5px solid #e8ecf0;font-size:13px;color:#0f172a;outline:none;box-sizing:border-box;"
                                />
                                <p style="font-size:10px;color:#64748b;margin-top:2px;">Penomoran unik fisik item dari nama aset ini</p>
                                <p v-if="form.errors.nomor_register" style="font-size:11px;color:#f43f5e;margin-top:4px;">{{ form.errors.nomor_register }}</p>
                            </div>

                            <!-- Merek / Tipe / Produsen -->
                            <div>
                                <label style="display:block;font-size:12px;font-weight:700;color:#374151;margin-bottom:6px;">{{ isHabisPakai ? 'Merek / Produsen' : 'Merek / Tipe' }}</label>
                                <input
                                    v-model="form.merek_tipe"
                                    type="text"
                                    :placeholder="isHabisPakai ? 'Contoh: Sinar Dunia / Snowman / Kenko' : 'Contoh: Maktec MT60 / ASUS ExpertBook'"
                                    style="width:100%;padding:10px 14px;border-radius:10px;border:1.5px solid #e8ecf0;font-size:13px;color:#0f172a;outline:none;box-sizing:border-box;"
                                />
                                <p v-if="form.errors.merek_tipe" style="font-size:11px;color:#f43f5e;margin-top:4px;">{{ form.errors.merek_tipe }}</p>
                            </div>

                            <!-- FORM KHUSUS BARANG HABIS PAKAI (Multi-Unit Bertingkat - TERKUNCI) -->
                            <template v-if="isHabisPakai">
                                <div style="grid-column: 1 / -1; background: #f8fafc; border: 1.5px solid #e2e8f0; border-radius: 12px; padding: 18px;">
                                    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:14px;flex-wrap:wrap;gap:8px;">
                                        <div style="display:flex;align-items:center;gap:8px;">
                                            <div style="width:28px;height:28px;border-radius:8px;background:#f1f5f9;display:flex;align-items:center;justify-content:center;color:#64748b;">
                                                <Lock class="w-4 h-4 text-slate-500" />
                                            </div>
                                            <div>
                                                <span style="font-size:13px;font-weight:700;color:#1e293b;display:block;">Pengemasan & Kuantitas Stok (Terkunci)</span>
                                                <span style="font-size:11px;color:#64748b;">Kuantitas stok dikelola secara terpusat oleh Kartu Stok & Riwayat Mutasi</span>
                                            </div>
                                        </div>
                                        <button 
                                            type="button" 
                                            @click="showRestockModal = true"
                                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-xs transition cursor-pointer border-0"
                                        >
                                            <PackagePlus class="w-3.5 h-3.5" />
                                            <span>+ Tambah Stok Masuk</span>
                                        </button>
                                    </div>

                                    <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4" style="gap:12px;">
                                        <!-- 1. Sisa Stok Fisik Saat Ini -->
                                        <div>
                                            <label style="display:block;font-size:11.5px;font-weight:700;color:#64748b;margin-bottom:5px;">Sisa Stok Saat Ini</label>
                                            <div style="padding:9px 12px;border-radius:8px;border:1.5px solid #cbd5e1;background:#f1f5f9;font-size:13px;font-weight:800;color:#047857;">
                                                {{ aset.jumlah }} {{ aset.satuan }}
                                            </div>
                                            <p style="font-size:10px;color:#64748b;margin-top:3px;">Stok riil di gudang</p>
                                        </div>

                                        <!-- 2. Satuan Kemasan -->
                                        <div>
                                            <label style="display:block;font-size:11.5px;font-weight:700;color:#64748b;margin-bottom:5px;">Satuan Kemasan (Beli)</label>
                                            <div style="padding:9px 12px;border-radius:8px;border:1.5px solid #cbd5e1;background:#f1f5f9;font-size:13px;font-weight:600;color:#334155;">
                                                {{ aset.satuan_kemasan || aset.satuan || '-' }}
                                            </div>
                                            <p style="font-size:10px;color:#64748b;margin-top:3px;">Unit wadah/pembelian</p>
                                        </div>

                                        <!-- 3. Isi per Kemasan -->
                                        <div>
                                            <label style="display:block;font-size:11.5px;font-weight:700;color:#64748b;margin-bottom:5px;">Isi per Kemasan</label>
                                            <div style="padding:9px 12px;border-radius:8px;border:1.5px solid #cbd5e1;background:#f1f5f9;font-size:13px;font-weight:600;color:#334155;">
                                                {{ aset.isi_per_kemasan || 1 }} {{ aset.satuan }}
                                            </div>
                                            <p style="font-size:10px;color:#64748b;margin-top:3px;">Kapasitas per kemasan</p>
                                        </div>

                                        <!-- 4. Satuan Distribusi / Terkecil -->
                                        <div>
                                            <label style="display:block;font-size:11.5px;font-weight:700;color:#64748b;margin-bottom:5px;">Satuan Distribusi / Pakai</label>
                                            <div style="padding:9px 12px;border-radius:8px;border:1.5px solid #cbd5e1;background:#f1f5f9;font-size:13px;font-weight:700;color:#334155;">
                                                {{ aset.satuan }}
                                            </div>
                                            <p style="font-size:10px;color:#64748b;margin-top:3px;">Unit pemakaian guru/staf</p>
                                        </div>
                                    </div>

                                    <!-- Alert Keterangan -->
                                    <div style="margin-top:12px;padding:10px 14px;background:#f1f5f9;border:1px solid #e2e8f0;border-radius:8px;display:flex;align-items:center;gap:10px;">
                                        <Info class="w-4 h-4 text-slate-500 shrink-0" />
                                        <span style="font-size:11.5px;color:#475569;line-height:1.5;">
                                            <strong>Informasi:</strong> Kuantitas dan konversi stok tidak dapat diedit secara manual di sini. Untuk menambah stok baru, gunakan tombol <strong>"Tambah Stok Masuk"</strong> agar tercatat dalam buku penerimaan dan riwayat mutasi persediaan.
                                        </span>
                                    </div>
                                </div>
                            </template>

                            <!-- FORM MODAL (NON-HABIS PAKAI) -->
                            <template v-else>
                                <!-- Jumlah & Satuan -->
                                <div>
                                    <label style="display:block;font-size:12px;font-weight:700;color:#374151;margin-bottom:6px;">Jumlah <span style="color:#f43f5e;">*</span></label>
                                    <input
                                        v-model.number="form.jumlah"
                                        type="number"
                                        min="1"
                                        style="width:100%;padding:10px 14px;border-radius:10px;border:1.5px solid #e8ecf0;font-size:13px;color:#0f172a;outline:none;box-sizing:border-box;"
                                    />
                                    <p v-if="form.errors.jumlah" style="font-size:11px;color:#f43f5e;margin-top:4px;">{{ form.errors.jumlah }}</p>
                                </div>

                                <div>
                                    <label style="display:block;font-size:12px;font-weight:700;color:#374151;margin-bottom:6px;">Satuan <span style="color:#f43f5e;">*</span></label>
                                    <select
                                        v-model="selectedSatuan"
                                        style="width:100%;padding:10px 14px;border-radius:10px;border:1.5px solid #e8ecf0;font-size:13px;color:#0f172a;outline:none;background:#fff;box-sizing:border-box;cursor:pointer;"
                                    >
                                        <option v-for="s in satuanList" :key="s" :value="s">{{ s }}</option>
                                    </select>
                                    <input
                                        v-if="selectedSatuan === 'Lainnya'"
                                        v-model="customSatuan"
                                        type="text"
                                        placeholder="Ketik satuan manual (misal: Dus, Kodi)..."
                                        style="width:100%;margin-top:8px;padding:10px 14px;border-radius:10px;border:1.5px solid #e8ecf0;font-size:13px;color:#0f172a;outline:none;box-sizing:border-box;"
                                    />
                                    <p v-if="form.errors.satuan" style="font-size:11px;color:#f43f5e;margin-top:4px;">{{ form.errors.satuan }}</p>
                                </div>
                            </template>

                            <!-- Kategori & Jenis -->
                            <div>
                                <label style="display:block;font-size:12px;font-weight:700;color:#374151;margin-bottom:6px;">{{ isHabisPakai ? 'Kategori Barang' : 'Kategori Internal' }} <span style="color:#f43f5e;">*</span></label>
                                <select
                                    v-model="selectedKategori"
                                    style="width:100%;padding:10px 14px;border-radius:10px;border:1.5px solid #e8ecf0;font-size:13px;color:#0f172a;outline:none;background:#fff;box-sizing:border-box;cursor:pointer;"
                                >
                                    <option v-for="k in kategoriList" :key="k" :value="k">{{ k }}</option>
                                </select>
                                <input
                                    v-if="selectedKategori === 'Lainnya'"
                                    v-model="customKategori"
                                    type="text"
                                    placeholder="Ketik nama kategori lainnya..."
                                    style="width:100%;margin-top:8px;padding:10px 14px;border-radius:10px;border:1.5px solid #e8ecf0;font-size:13px;color:#0f172a;outline:none;box-sizing:border-box;"
                                />
                            </div>

                            <div>
                                <label style="display:block;font-size:12px;font-weight:700;color:#374151;margin-bottom:6px;">Jenis Aset</label>
                                <select 
                                    v-model="form.jenis" 
                                    :disabled="!canChangeJenis" 
                                    style="width:100%;padding:10px 14px;border-radius:10px;border:1.5px solid #e8ecf0;font-size:13px;color:#0f172a;outline:none;background:#fff;box-sizing:border-box;cursor:pointer;"
                                    :style="!canChangeJenis ? 'background:#f8fafc;cursor:not-allowed;color:#64748b;' : ''"
                                >
                                    <option v-for="j in jenisList" :key="j" :value="j">{{ j }}</option>
                                </select>
                            </div>

                            <!-- Spesifikasi Teknis (Modal only) -->
                            <div v-if="!isHabisPakai" style="grid-column:1/-1;">
                                <label style="display:block;font-size:12px;font-weight:700;color:#374151;margin-bottom:6px;">Spesifikasi Teknis</label>
                                <textarea
                                    v-model="form.spesifikasi"
                                    rows="2"
                                    placeholder="Contoh: Daya 430 Watt, Chuck 16mm, Kecepatan Variabel"
                                    style="width:100%;padding:10px 14px;border-radius:10px;border:1.5px solid #e8ecf0;font-size:13px;color:#0f172a;outline:none;resize:vertical;font-family:inherit;box-sizing:border-box;"
                                ></textarea>
                                <p v-if="form.errors.spesifikasi" style="font-size:11px;color:#f43f5e;margin-top:4px;">{{ form.errors.spesifikasi }}</p>
                            </div>
                        </div>
                    </div>

                    <!-- 2. PEROLEHAN & NILAI ASET -->
                    <div style="background:#fff;border-radius:16px;border:1px solid #e8ecf0;padding:24px;box-shadow:0 1px 4px rgba(0,0,0,0.04);">
                        <div style="display:flex;align-items:center;gap:10px;margin-bottom:20px;padding-bottom:16px;border-bottom:1px solid #f1f5f9;">
                            <div style="width:36px;height:36px;border-radius:10px;background:#f0fdf4;display:flex;align-items:center;justify-content:center;">
                                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="#16a34a" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            </div>
                            <div>
                                <h3 style="font-size:15px;font-weight:700;color:#0f172a;margin:0;">{{ isHabisPakai ? 'Pembelian & Nilai Persediaan' : 'Perolehan & Nilai (KIB)' }}</h3>
                                <p style="font-size:12px;color:#94a3b8;margin:0;">{{ isHabisPakai ? 'Harga beli satuan, kalkulasi total nilai persediaan, dan data pemasok' : 'Harga satuan, kalkulasi otomatis nilai total, dan sumber perolehan' }}</p>
                            </div>
                        </div>
                        
                        <div v-if="isHabisPakai" style="margin-bottom:16px;padding:12px 14px;background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;display:flex;align-items:center;gap:10px;">
                            <Lock class="w-4 h-4 text-slate-500 shrink-0" />
                            <span style="font-size:12px;color:#475569;line-height:1.4;">
                                <strong>Riwayat Pengadaan Dikunci:</strong> Data tanggal masuk awal, pemasok, dan harga beli perolehan dikunci agar riwayat buku persediaan tetap valid. Pengadaan stok baru di masa mendatang dicatat melalui fitur <strong>Tambah Stok Masuk (Restock)</strong>.
                            </span>
                        </div>
                        
                        <div class="grid grid-cols-1 md:grid-cols-2" style="gap:16px;">
                            <!-- Cara Perolehan / Suplier -->
                            <div v-if="!isHabisPakai">
                                <label style="display:block;font-size:12px;font-weight:700;color:#374151;margin-bottom:6px;">Cara Perolehan</label>
                                <select
                                    v-model="selectedCaraPerolehan"
                                    style="width:100%;padding:10px 14px;border-radius:10px;border:1.5px solid #e8ecf0;font-size:13px;color:#0f172a;outline:none;background:#fff;box-sizing:border-box;cursor:pointer;"
                                >
                                    <option value="">Pilih Cara Perolehan</option>
                                    <option v-for="c in caraPerolehanList" :key="c" :value="c">{{ c }}</option>
                                </select>
                                <input
                                    v-if="selectedCaraPerolehan === 'Lainnya'"
                                    v-model="customCaraPerolehan"
                                    type="text"
                                    placeholder="Ketik cara perolehan lainnya..."
                                    style="width:100%;margin-top:8px;padding:10px 14px;border-radius:10px;border:1.5px solid #e8ecf0;font-size:13px;color:#0f172a;outline:none;box-sizing:border-box;"
                                />
                                <p v-if="form.errors.cara_perolehan" style="font-size:11px;color:#f43f5e;margin-top:4px;">{{ form.errors.cara_perolehan }}</p>
                            </div>
                            <div v-else>
                                <label style="display:block;font-size:12px;font-weight:700;color:#64748b;margin-bottom:6px;">
                                    Pemasok / Suplier / Vendor <span style="font-size:11px;color:#94a3b8;font-weight:400;">(Terkunci)</span>
                                </label>
                                <input
                                    :value="form.cara_perolehan || '-'"
                                    disabled
                                    type="text"
                                    style="width:100%;padding:10px 14px;border-radius:10px;border:1.5px solid #e2e8f0;font-size:13px;color:#475569;outline:none;background:#f8fafc;box-sizing:border-box;cursor:not-allowed;"
                                />
                                <p style="font-size:10px;color:#64748b;margin-top:4px;">Vendor penerimaan awal. Pengadaan baru dari vendor lain dicatat di Tambah Stok Masuk.</p>
                            </div>

                            <!-- Tanggal Perolehan -->
                            <div>
                                <label style="display:block;font-size:12px;font-weight:700;color:#374151;margin-bottom:6px;">
                                    Tanggal Perolehan <span style="color:#f43f5e;">*</span>
                                </label>
                                <input
                                    v-model="form.tanggal_perolehan"
                                    type="date"
                                    style="width:100%;padding:10px 14px;border-radius:10px;border:1.5px solid #e8ecf0;font-size:13px;color:#0f172a;outline:none;box-sizing:border-box;"
                                />
                                <p v-if="isHabisPakai" style="font-size:10px;color:#64748b;margin-top:4px;">Tanggal penerimaan awal aset. Perubahan tanggal akan otomatis memperbarui riwayat penerimaan awal di histori.</p>
                                <p v-if="form.errors.tanggal_perolehan" style="font-size:11px;color:#f43f5e;margin-top:4px;">{{ form.errors.tanggal_perolehan }}</p>
                            </div>

                            <!-- Tahun Pengadaan (Modal only) -->
                            <div v-if="!isHabisPakai">
                                <label style="display:block;font-size:12px;font-weight:700;color:#374151;margin-bottom:6px;">
                                    Tahun Pengadaan <span style="font-size:11px;font-weight:400;color:#94a3b8;">(Tahun Perolehan)</span>
                                </label>
                                <input
                                    v-model="form.tahun_pengadaan"
                                    type="number"
                                    min="1970"
                                    max="2100"
                                    placeholder="Contoh: 2025"
                                    style="width:100%;padding:10px 14px;border-radius:10px;border:1.5px solid #e8ecf0;font-size:13px;color:#0f172a;outline:none;box-sizing:border-box;"
                                />
                                <p v-if="form.errors.tahun_pengadaan" style="font-size:11px;color:#f43f5e;margin-top:4px;">{{ form.errors.tahun_pengadaan }}</p>
                            </div>

                            <!-- Harga & Nilai BHP (Berdasarkan Kemasan & Satuan) -->
                            <template v-if="isHabisPakai">
                                <div>
                                    <label style="display:block;font-size:12px;font-weight:700;color:#64748b;margin-bottom:6px;">
                                        Harga Beli per {{ form.satuan_kemasan || 'Kemasan' }} <span style="font-size:11px;color:#94a3b8;font-weight:400;">(Terkunci)</span>
                                    </label>
                                    <div style="position:relative;">
                                        <span style="position:absolute;left:14px;top:50%;transform:translateY(-50%);font-size:13px;color:#94a3b8;font-weight:600;">Rp</span>
                                        <input
                                            :value="formattedHargaKemasan"
                                            disabled
                                            type="text"
                                            style="width:100%;padding:10px 14px 10px 42px;border-radius:10px;border:1.5px solid #e2e8f0;font-size:13px;color:#475569;outline:none;background:#f8fafc;box-sizing:border-box;cursor:not-allowed;"
                                        />
                                    </div>
                                    <p v-if="form.isi_per_kemasan > 1 && form.harga_satuan_perolehan" style="font-size:11px;color:#64748b;margin-top:4px;">
                                        Setara: {{ formatRupiah(form.harga_satuan_perolehan) }} / {{ form.satuan }}
                                    </p>
                                </div>
                            </template>
                            <template v-else>
                                <!-- Harga Satuan Modal -->
                                <div>
                                    <label style="display:block;font-size:12px;font-weight:700;color:#374151;margin-bottom:6px;">Harga Satuan Perolehan</label>
                                    <div style="position:relative;">
                                        <span style="position:absolute;left:14px;top:50%;transform:translateY(-50%);font-size:13px;color:#94a3b8;font-weight:600;">Rp</span>
                                        <input
                                            :value="formattedHargaSatuan"
                                            @input="onHargaInput"
                                            type="text"
                                            placeholder="0"
                                            style="width:100%;padding:10px 14px 10px 42px;border-radius:10px;border:1.5px solid #e8ecf0;font-size:13px;color:#0f172a;outline:none;box-sizing:border-box;"
                                        />
                                    </div>
                                    <p v-if="form.errors.harga_satuan_perolehan" style="font-size:11px;color:#f43f5e;margin-top:4px;">{{ form.errors.harga_satuan_perolehan }}</p>
                                </div>
                            </template>

                            <!-- Nilai Perolehan Total -->
                            <div>
                                <label style="display:block;font-size:12px;font-weight:700;color:#64748b;margin-bottom:6px;">
                                    {{ isHabisPakai ? 'Total Nilai Persediaan (Terkunci)' : 'Nilai Perolehan Total' }}
                                </label>
                                <div class="flex items-center justify-between px-3.5 py-2.5 rounded-[10px] bg-slate-100 border border-slate-200 min-h-[42px] select-none">
                                    <span class="text-[13px] font-bold text-slate-700 tracking-tight">
                                        {{ formatRupiah(form.nilai_perolehan) }}
                                    </span>
                                    <Lock class="w-4 h-4 text-slate-400 shrink-0" />
                                </div>
                                <p class="text-[11px] text-slate-400 mt-1 mb-0">
                                    {{ isHabisPakai ? 'Akumulasi total nilai persediaan tercatat di kartu stok.' : `Dihitung dari: Harga Satuan × ${form.jumlah} ${form.satuan}` }}
                                </p>
                            </div>

                            <!-- BA (Berita Acara - Modal only) -->
                            <div v-if="!isHabisPakai">
                                <label style="display:block;font-size:12px;font-weight:700;color:#374151;margin-bottom:6px;">Nomor Berita Acara (BA)</label>
                                <input
                                    v-model="form.ba"
                                    type="text"
                                    placeholder="Contoh: BA/01/BOS/2025"
                                    style="width:100%;padding:10px 14px;border-radius:10px;border:1.5px solid #e8ecf0;font-size:13px;color:#0f172a;outline:none;box-sizing:border-box;"
                                />
                                <p v-if="form.errors.ba" style="font-size:11px;color:#f43f5e;margin-top:4px;">{{ form.errors.ba }}</p>
                            </div>

                            <!-- Keterangan Perolehan -->
                            <div style="grid-column:1/-1;">
                                <label style="display:block;font-size:12px;font-weight:700;color:#374151;margin-bottom:6px;">{{ isHabisPakai ? 'Catatan Pengadaan / Pembelian' : 'Keterangan Perolehan' }}</label>
                                <textarea
                                    v-model="form.keterangan"
                                    rows="2"
                                    :placeholder="isHabisPakai ? 'Contoh: Pengadaan persediaan ATK semester ganjil untuk operasional sekolah' : 'Contoh: Pembelian Mesin Bor Tangan Maktec 16mm_Dana BOS Tw1_SMKN 1 Gtlo Thn 2025'"
                                    style="width:100%;padding:10px 14px;border-radius:10px;border:1.5px solid #e8ecf0;font-size:13px;color:#0f172a;outline:none;resize:vertical;font-family:inherit;box-sizing:border-box;"
                                ></textarea>
                                <p v-if="form.errors.keterangan" style="font-size:11px;color:#f43f5e;margin-top:4px;">{{ form.errors.keterangan }}</p>
                            </div>
                        </div>
                    </div>

                    <!-- 3. PENYIMPANAN / PENEMPATAN -->
                    <div style="background:#fff;border-radius:16px;border:1px solid #e8ecf0;padding:24px;box-shadow:0 1px 4px rgba(0,0,0,0.04);">
                        <div style="display:flex;align-items:center;gap:10px;margin-bottom:20px;padding-bottom:16px;border-bottom:1px solid #f1f5f9;">
                            <div style="width:36px;height:36px;border-radius:10px;background:#fef6f0;display:flex;align-items:center;justify-content:center;">
                                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="#ef6905" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                            </div>
                            <div>
                                <h3 style="font-size:15px;font-weight:700;color:#0f172a;margin:0;">{{ isHabisPakai ? 'Penyimpanan & Pengendalian Stok' : 'Penempatan, Fisik & Dokumentasi' }}</h3>
                                <p style="font-size:12px;color:#94a3b8;margin:0;">{{ isHabisPakai ? 'Lokasi gudang penyimpanan, batas restok minimum, kedaluwarsa, dan foto kemasan/nota' : 'Ruangan lokasi, penanggung jawab, cek fisik lapangan, dan upload berkas' }}</p>
                            </div>
                        </div>
                        
                        <div class="grid grid-cols-1 md:grid-cols-2" style="gap:16px;">
                            
                            <!-- Tanggal Kedaluwarsa (Khusus Habis Pakai) -->
                            <div v-if="isHabisPakai">
                                <label style="display:block;font-size:12px;font-weight:700;color:#374151;margin-bottom:6px;">
                                    Tanggal Kedaluwarsa <span style="font-size:11px;font-weight:400;color:#94a3b8;">(Expired Date - Opsional)</span>
                                </label>
                                <input
                                    v-model="form.tanggal_kadaluarsa"
                                    type="date"
                                    style="width:100%;padding:10px 14px;border-radius:10px;border:1.5px solid #e8ecf0;font-size:13px;color:#0f172a;outline:none;box-sizing:border-box;"
                                />
                            </div>

                            <!-- Batas Stok Minimum (Khusus Habis Pakai) -->
                            <div v-if="isHabisPakai">
                                <label style="display:block;font-size:12px;font-weight:700;color:#374151;margin-bottom:6px;">
                                    Batas Stok Minimum <span style="font-size:11px;font-weight:400;color:#94a3b8;">(Reorder Point)</span>
                                </label>
                                <input
                                    v-model.number="form.batas_stok_minimum"
                                    type="number"
                                    min="0"
                                    placeholder="Contoh: 10 (Alert saat stok menipis)"
                                    style="width:100%;padding:10px 14px;border-radius:10px;border:1.5px solid #e8ecf0;font-size:13px;color:#0f172a;outline:none;box-sizing:border-box;"
                                />
                            </div>

                            <!-- Program Keahlian -->
                            <div v-if="$page.props.auth.user.role !== 'kaprog'" :style="isHabisPakai ? 'grid-column:1/-1;' : ''">
                                <div style="display:flex;align-items:center;height:24px;margin-bottom:6px;">
                                    <label style="font-size:12px;font-weight:700;color:#374151;margin:0;">Program Keahlian</label>
                                </div>
                                <SearchableSelect
                                    v-model="form.program_keahlian_id"
                                    :options="programKeahliansProp"
                                    label-key="nama_program_keahlian"
                                    value-key="id"
                                    placeholder="Pilih atau cari program keahlian..."
                                    search-placeholder="Ketik nama program keahlian..."
                                    :error="form.errors.program_keahlian_id"
                                />
                                <p v-if="form.errors.program_keahlian_id" style="font-size:11px;color:#f43f5e;margin-top:4px;">{{ form.errors.program_keahlian_id }}</p>
                            </div>

                            <!-- Ruangan / Lokasi Gudang -->
                            <div :style="isHabisPakai ? 'grid-column:1/-1;' : ''">
                                <div style="display:flex;align-items:center;justify-content:space-between;height:24px;margin-bottom:6px;">
                                    <label style="font-size:12px;font-weight:700;color:#374151;margin:0;">
                                        {{ isHabisPakai ? 'Lokasi Gudang / Ruang Simpan' : 'Lokasi / Ruangan' }}
                                    </label>
                                    <div style="display:inline-flex;background:#f1f5f9;padding:2px;border-radius:6px;gap:2px;">
                                        <button
                                            type="button"
                                            @click="setRuanganMode(false)"
                                            :style="`padding:2px 8px;border-radius:4px;font-size:11px;font-weight:600;border:none;cursor:pointer;transition:all 0.15s;${!isManualRuangan ? 'background:#fff;color:#0f172a;box-shadow:0 1px 2px rgba(0,0,0,0.06);' : 'background:transparent;color:#64748b;'}`"
                                        >
                                            Pilih dari Daftar
                                        </button>
                                        <button
                                            type="button"
                                            @click="setRuanganMode(true)"
                                            :style="`padding:2px 8px;border-radius:4px;font-size:11px;font-weight:600;border:none;cursor:pointer;transition:all 0.15s;${isManualRuangan ? 'background:#fff;color:#0f172a;box-shadow:0 1px 2px rgba(0,0,0,0.06);' : 'background:transparent;color:#64748b;'}`"
                                        >
                                            Ketik Manual
                                        </button>
                                    </div>
                                </div>

                                <!-- Mode Dropdown -->
                                <div v-if="!isManualRuangan">
                                    <SearchableSelect
                                        v-model="form.ruangan_id"
                                        :options="ruangansProp"
                                        label-key="nama_ruangan"
                                        value-key="id"
                                        :placeholder="isHabisPakai ? 'Pilih atau cari gudang...' : 'Pilih atau cari ruangan...'"
                                        search-placeholder="Ketik nama ruangan/gudang..."
                                        :allow-custom="true"
                                        :error="form.errors.ruangan_id"
                                    />
                                </div>

                                <!-- Mode Input Manual -->
                                <div v-else>
                                    <input
                                        v-model="form.nama_ruangan_manual"
                                        type="text"
                                        :placeholder="isHabisPakai ? 'Contoh: Gudang B-02 / Lemari Arsip' : 'Contoh: Lab Komputer Baru / Ruang Praktik'"
                                        style="width:100%;height:42px;padding:10px 14px;border-radius:10px;border:1.5px solid #e8ecf0;font-size:13px;color:#0f172a;outline:none;box-sizing:border-box;background:#fff;"
                                    />
                                </div>

                                <p v-if="form.errors.ruangan_id || form.errors.nama_ruangan_manual" style="font-size:11px;color:#f43f5e;margin-top:4px;">
                                    {{ form.errors.ruangan_id || form.errors.nama_ruangan_manual }}
                                </p>
                            </div>

                            <!-- Penanggung Jawab (Modal only) -->
                            <div v-if="!isHabisPakai">
                                <label style="display:block;font-size:12px;font-weight:700;color:#374151;margin-bottom:6px;">Penanggung Jawab <span style="color:#94a3b8;font-weight:400;">(Pilih Guru atau Ketik Bebas)</span></label>
                                <SearchableSelect
                                    v-model="form.penanggung_jawab"
                                    :options="gurusProp"
                                    label-key="nama"
                                    value-key="nama"
                                    placeholder="Pilih atau cari dari data guru..."
                                    search-placeholder="Ketik nama guru penanggung jawab..."
                                    :allow-custom="true"
                                    :error="form.errors.penanggung_jawab"
                                />
                                <p v-if="form.errors.penanggung_jawab" style="font-size:11px;color:#f43f5e;margin-top:4px;">{{ form.errors.penanggung_jawab }}</p>
                            </div>

                            <!-- Kondisi Barang (Modal only) -->
                            <div v-if="!isHabisPakai">
                                <label style="display:block;font-size:12px;font-weight:700;color:#374151;margin-bottom:6px;">Kondisi Barang <span style="color:#f43f5e;">*</span></label>
                                <select
                                    v-model="form.kondisi_barang"
                                    style="width:100%;padding:10px 14px;border-radius:10px;border:1.5px solid #e8ecf0;font-size:13px;color:#0f172a;outline:none;background:#fff;box-sizing:border-box;cursor:pointer;"
                                >
                                    <option v-for="k in kondisiList" :key="k" :value="k">{{ k }}</option>
                                </select>
                                <p v-if="form.errors.kondisi_barang" style="font-size:11px;color:#f43f5e;margin-top:4px;">{{ form.errors.kondisi_barang }}</p>
                            </div>

                            <!-- Catatan Lapangan (Modal only) -->
                            <div v-if="!isHabisPakai">
                                <label style="display:block;font-size:12px;font-weight:700;color:#374151;margin-bottom:6px;">Catatan Lapangan <span style="color:#94a3b8;font-weight:400;">(Hasil Pengecekan Fisik)</span></label>
                                <input
                                    v-model="form.catatan_lapangan"
                                    type="text"
                                    placeholder="Contoh: Ada / Siap Pakai"
                                    style="width:100%;padding:10px 14px;border-radius:10px;border:1.5px solid #e8ecf0;font-size:13px;color:#0f172a;outline:none;box-sizing:border-box;"
                                />
                                <p v-if="form.errors.catatan_lapangan" style="font-size:11px;color:#f43f5e;margin-top:4px;">{{ form.errors.catatan_lapangan }}</p>
                            </div>

                            <!-- Upload / Update Dokumentasi -->
                            <div style="grid-column:1/-1;">
                                <label style="display:block;font-size:12px;font-weight:700;color:#374151;margin-bottom:6px;">
                                    {{ isHabisPakai ? 'Foto Barang' : 'Foto Aset (Ganti Foto)' }}
                                    <span style="color:#94a3b8;font-weight:400;">
                                        (Khusus Berkas Gambar: JPG, JPEG, PNG, WebP)
                                    </span>
                                </label>
                                
                                <div style="display:flex;align-items:center;gap:14px;border:1.5px dashed #cbd5e1;padding:16px;border-radius:12px;background:#f8fafc;">
                                    <input
                                        type="file"
                                        id="editFileInput"
                                        accept="image/png, image/jpeg, image/jpg, image/webp"
                                        @change="handleFileChange"
                                        style="display:none;"
                                    />
                                    <label for="editFileInput" style="padding:9px 16px;background:#fff;border:1.5px solid #e8ecf0;border-radius:10px;font-size:13px;font-weight:600;color:#499a13;cursor:pointer;display:inline-flex;align-items:center;gap:6px;white-space:nowrap;box-shadow:0 1px 2px rgba(0,0,0,0.05);">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
                                        {{ form.dokumentasi || props.aset.dokumentasi_url ? 'Ganti Foto' : 'Pilih Foto' }}
                                    </label>
                                    
                                    <button type="button" @click="openWebcam" style="padding:9px 16px;background:#f3fbee;border:1.5px solid #dcfce7;border-radius:10px;font-size:13px;font-weight:600;color:#16a34a;cursor:pointer;display:inline-flex;align-items:center;gap:6px;white-space:nowrap;box-shadow:0 1px 2px rgba(0,0,0,0.05);">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                        Buka Kamera
                                    </button>

                                    <div v-if="isCompressing" style="display:flex;align-items:center;gap:10px;flex:1;padding:4px 8px;background:#f0fdf4;border-radius:8px;">
                                        <svg style="animation: spin 1s linear infinite;width:18px;height:18px;color:#16a34a;" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                                        <div>
                                            <p style="font-size:12px;font-weight:700;color:#16a34a;margin:0;">Mengompresi foto otomatis...</p>
                                            <span style="font-size:11px;color:#64748b;">Menyesuaikan ukuran ke ~200 KB</span>
                                        </div>
                                    </div>
                                    <div v-else-if="form.dokumentasi" style="display:flex;align-items:center;gap:8px;flex:1;">
                                        <div v-if="isImage && filePreview" style="width:40px;height:40px;border-radius:8px;overflow:hidden;border:1px solid #e8ecf0;flex-shrink:0;">
                                            <img :src="filePreview" alt="Preview" style="width:100%;height:100%;object-fit:cover;" />
                                        </div>
                                        <div style="flex:1;overflow:hidden;">
                                            <p style="font-size:13px;font-weight:600;color:#0f172a;margin:0;text-overflow:ellipsis;overflow:hidden;white-space:nowrap;">{{ fileName }}</p>
                                            <span style="font-size:11px;color:#16a34a;font-weight:600;">Foto baru berhasil dikompres (~200 KB) & siap disimpan</span>
                                        </div>
                                        <button type="button" @click="removeNewFile" style="background:none;border:none;color:#ef4444;cursor:pointer;padding:4px;" title="Batalkan berkas baru">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                                        </button>
                                    </div>
                                    <div v-else-if="props.aset.dokumentasi_url" style="display:flex;align-items:center;gap:10px;">
                                        <div v-if="isImage" style="width:40px;height:40px;border-radius:8px;overflow:hidden;border:1px solid #e8ecf0;flex-shrink:0;">
                                            <img :src="props.aset.dokumentasi_url" alt="Existing" style="width:100%;height:100%;object-fit:cover;" />
                                        </div>
                                        <span style="font-size:12px;color:#64748b;">Berkas foto saat ini tersimpan</span>
                                        <button type="button" @click="showImageModal = true" style="font-size:12px;color:#499a13;font-weight:600;background:none;border:none;padding:0;cursor:pointer;text-decoration:underline;">Lihat Foto</button>
                                    </div>
                                    <div v-else style="font-size:12px;color:#94a3b8;">
                                        Belum ada foto dokumentasi (foto otomatis dikompres ke ~200 KB)
                                    </div>
                                </div>
                                <p v-if="form.errors.dokumentasi" style="font-size:11px;color:#f43f5e;margin-top:4px;">{{ form.errors.dokumentasi }}</p>
                            </div>
                        </div>
                    </div>

                    <!-- Footer Aksi (Clean & Terpadu Sesuai Standar SI MALEO) -->
                    <div class="p-4 sm:p-5 bg-white dark:bg-[#111827] rounded-2xl border border-slate-200 dark:border-[#1f293d] shadow-xs flex items-center justify-between gap-4 flex-wrap transition-colors">
                        <div class="flex items-center gap-2.5 text-xs text-slate-500 dark:text-slate-400">
                            <div class="w-8 h-8 rounded-lg bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-100 dark:border-emerald-800/40 flex items-center justify-center shrink-0">
                                <Info class="w-4 h-4 text-[#499a13]" />
                            </div>
                            <span>{{ isHabisPakai ? 'Perubahan stok akan diperbarui di kartu inventaris persediaan.' : 'Perubahan data aset akan langsung diperbarui di buku induk.' }}</span>
                        </div>
                        <div class="flex items-center gap-3 ml-auto">
                            <Link :href="isHabisPakai ? '/inventaris/habis-pakai' : `/inventaris/${props.id}`"
                                class="px-5 py-2.5 rounded-xl border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] text-slate-700 dark:text-slate-300 text-xs font-bold hover:bg-slate-50 dark:hover:bg-[#1e293b] transition-colors no-underline">
                                Batal
                            </Link>
                            <button type="submit" :disabled="form.processing"
                                class="px-6 py-2.5 rounded-xl text-white text-xs font-bold shadow-md transition-colors cursor-pointer flex items-center gap-2 bg-[#499a13] hover:bg-[#3d8210] shadow-emerald-900/10 disabled:opacity-50">
                                <Save class="w-3.5 h-3.5" v-if="!form.processing" />
                                <span>{{ form.processing ? 'Memperbarui...' : (isHabisPakai ? 'Simpan Perubahan Stok' : 'Simpan Perubahan Aset') }}</span>
                            </button>
                        </div>
                    </div>

            </form>

        </div>

    </AuthenticatedLayout>

    <!-- Webcam Modal -->
    <Teleport to="body">
        <div v-if="showWebcam" style="position:fixed;top:0;left:0;width:100%;height:100%;background:rgba(15, 23, 42, 0.6);backdrop-filter:blur(6px);z-index:9999;display:flex;align-items:center;justify-content:center;flex-direction:column;padding:24px;box-sizing:border-box;animation: fadeIn 0.2s ease-out;">
            <div style="background:#fff;padding:24px;border-radius:20px;max-width:100%;width:540px;display:flex;flex-direction:column;align-items:center;box-shadow:0 25px 50px -12px rgba(0,0,0,0.25);animation: slideUp 0.3s cubic-bezier(0.16, 1, 0.3, 1);">
                <div style="width:100%;display:flex;justify-content:space-between;align-items:center;margin-bottom:20px;padding-bottom:16px;border-bottom:1px solid #f1f5f9;">
                    <div style="display:flex;align-items:center;gap:12px;">
                        <div style="width:40px;height:40px;border-radius:12px;background:#f3fbee;display:flex;align-items:center;justify-content:center;">
                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="#499a13" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                        </div>
                        <div>
                            <h3 style="margin:0 0 2px;font-size:16px;font-weight:700;color:#0f172a;">Ambil Foto Aset</h3>
                            <p style="margin:0;font-size:12px;color:#64748b;">Arahkan kamera ke aset dan tekan ambil gambar</p>
                        </div>
                    </div>
                    <button @click="closeWebcam" style="background:#f8fafc;border:1px solid #e2e8f0;width:32px;height:32px;border-radius:8px;display:flex;align-items:center;justify-content:center;cursor:pointer;color:#64748b;transition:all 0.2s;" onmouseover="this.style.background='#f1f5f9'" onmouseout="this.style.background='#f8fafc'">
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>
                
                <div style="width:100%;position:relative;background:#0f172a;border-radius:16px;overflow:hidden;box-shadow:inset 0 0 0 1px rgba(255,255,255,0.1);">
                    <video ref="videoRef" autoplay playsinline style="width:100%;display:block;aspect-ratio:4/3;object-fit:cover;"></video>
                    
                    <!-- Guide Overlay -->
                    <div style="position:absolute;inset:0;pointer-events:none;border:2px solid rgba(255,255,255,0.2);margin:24px;border-radius:12px;display:flex;align-items:center;justify-content:center;">
                        <svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" fill="none" viewBox="0 0 24 24" stroke="rgba(255,255,255,0.5)" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                    </div>
                </div>

                <div style="margin-top:24px;display:flex;gap:12px;width:100%;">
                    <button @click="closeWebcam" style="flex:1;padding:12px 16px;border:1.5px solid #e2e8f0;background:#fff;border-radius:12px;font-size:14px;font-weight:600;color:#475569;cursor:pointer;transition:all 0.2s;" onmouseover="this.style.background='#f8fafc'" onmouseout="this.style.background='#fff'">
                        Batal
                    </button>
                    <button @click="captureWebcam" style="flex:2;padding:12px 16px;background:#499a13;color:#fff;border:none;border-radius:12px;font-size:14px;font-weight:700;cursor:pointer;display:flex;align-items:center;justify-content:center;gap:8px;box-shadow:0 4px 12px rgba(73,154,19,0.25);transition:all 0.2s;" onmouseover="this.style.transform='translateY(-1px)';this.style.boxShadow='0 6px 16px rgba(73,154,19,0.3)'" onmouseout="this.style.transform='none';this.style.boxShadow='0 4px 12px rgba(73,154,19,0.25)'">
                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                        Ambil Gambar Sekarang
                    </button>
                </div>
            </div>
        </div>
    </Teleport>

    <!-- Lightbox Pratinjau Foto Fisik Aset -->
    <ImageLightboxModal 
        :show="showImageModal" 
        :images="props.aset.dokumentasi_url" 
        :title="'Foto Fisik Aset: ' + props.aset.nama" 
        @close="showImageModal = false" 
    />

    <!-- Modal Restock BHP -->
    <RestockBhpModal 
        :show="showRestockModal" 
        :asset="props.aset" 
        @close="showRestockModal = false" 
        @success="handleRestockSuccess" 
    />
</template>

<style scoped>
@keyframes spin {
    from { transform: rotate(0deg); }
    to { transform: rotate(360deg); }
}
@keyframes slideUp {
    0% { opacity: 0; transform: translateY(20px) scale(0.98); }
    100% { opacity: 1; transform: translateY(0) scale(1); }
}
@keyframes fadeIn {
    0% { opacity: 0; }
    100% { opacity: 1; }
}
</style>
