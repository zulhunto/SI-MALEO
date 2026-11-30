<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { ref, computed } from 'vue';
import { useToast } from '@/Composables/useToast';
import { 
    Database, HardDrive, Download, RotateCcw, Trash2, 
    Upload, AlertTriangle, ShieldCheck, CheckCircle2, Clock, 
    FileText, Server, RefreshCw, Search,
    Lock, Archive, Image, Sparkles, Check, Info, FileArchive
} from 'lucide-vue-next';

const props = defineProps({
    dbStats: {
        type: Object,
        default: () => ({
            database: 'simaleo',
            tableCount: 0,
            sizeMb: 0,
            mysqlVersion: '-',
            mediaFileCount: 0,
            mediaSizeMb: 0,
            totalBackups: 0,
            latestBackup: '-',
        }),
    },
    backupsProp: {
        type: Array,
        default: () => [],
    },
    operationalSummary: {
        type: Object,
        default: () => ({
            asetCount: 0,
            bhpCount: 0,
            transaksiCount: 0,
            rkaCount: 0,
            userCount: 0,
            ruanganCount: 0,
            guruCount: 0,
            jurusanCount: 0,
        }),
    },
});

const { addToast } = useToast();

// State
const searchQuery = ref('');
const isProcessing = ref(false);
const processingMessage = ref('');
const processingType = ref('backup'); // 'backup' | 'reset' | 'restore'
const processingTitle = ref('Memproses Database...');

// Backup Form
const backupForm = useForm({
    type: 'full', // 'full' | 'database'
});

// Restore Upload Form
const uploadForm = useForm({
    backup_file: null,
});
const uploadedFileName = ref('');
const fileInputRef = ref(null);

// Modals
const showRestoreModal = ref(false);
const selectedBackupItem = ref(null);
const selectedBackupToRestore = ref(null);
const isFromUpload = ref(false);

const showDeleteModal = ref(false);
const selectedBackupToDelete = ref(null);

// Filter Backups
const filteredBackups = computed(() => {
    if (!searchQuery.value.trim()) return props.backupsProp;
    const q = searchQuery.value.toLowerCase().trim();
    return props.backupsProp.filter(b => b.filename.toLowerCase().includes(q));
});

// Handler: Buat Backup Baru (Full ZIP atau SQL Saja)
const handleCreateBackup = (type = 'full') => {
    backupForm.type = type;
    processingType.value = 'backup';
    
    if (type === 'full') {
        processingTitle.value = 'Membuat Cadangan Lengkap (.ZIP)...';
        processingMessage.value = 'Sedang mengekspor basis data SQL dan mengemas seluruh berkas foto fisik (dokumentasi aset & laporan). Mohon tunggu sejenak...';
    } else {
        processingTitle.value = 'Mencadangkan Database Saja (.SQL)...';
        processingMessage.value = 'Sedang mengekspor seluruh tabel, relasi, dan skema data ke berkas .sql. Mohon tunggu sejenak...';
    }
    
    isProcessing.value = true;

    backupForm.post(route('backup.store'), {
        preserveScroll: true,
        onSuccess: () => {
            backupForm.reset();
            isProcessing.value = false;
        },
        onError: () => {
            isProcessing.value = false;
        },
        onFinish: () => {
            isProcessing.value = false;
        }
    });
};

// Handler: Pilih File Upload Restore
const handleFileSelected = (e) => {
    const file = e.target.files[0];
    if (file) {
        const name = file.name.toLowerCase();
        if (!name.endsWith('.sql') && !name.endsWith('.zip')) {
            addToast('Hanya berkas berekstensi .zip (Cadangan Lengkap) atau .sql (Database Saja) yang didukung.', 'error');
            e.target.value = '';
            uploadForm.backup_file = null;
            uploadedFileName.value = '';
            return;
        }
        uploadForm.backup_file = file;
        uploadedFileName.value = file.name;
    }
};

const triggerFileInput = () => {
    if (fileInputRef.value) {
        fileInputRef.value.click();
    }
};

// Buka Modal Restore untuk File dari Daftar
const openRestoreModalFromList = (backup) => {
    selectedBackupItem.value = backup;
    selectedBackupToRestore.value = backup.filename;
    isFromUpload.value = false;
    showRestoreModal.value = true;
};

// Buka Modal Restore untuk File Upload
const openRestoreModalFromUpload = () => {
    if (!uploadForm.backup_file) {
        addToast('Silakan pilih berkas cadangan (.zip atau .sql) terlebih dahulu.', 'error');
        return;
    }
    const isZip = uploadedFileName.value.toLowerCase().endsWith('.zip');
    selectedBackupItem.value = {
        filename: uploadedFileName.value,
        is_full_backup: isZip,
        type_label: isZip ? 'Cadangan Lengkap (.zip)' : 'Database Saja (.sql)',
    };
    selectedBackupToRestore.value = uploadedFileName.value;
    isFromUpload.value = true;
    showRestoreModal.value = true;
};

// Eksekusi Restore
const confirmRestore = () => {
    showRestoreModal.value = false;
    processingType.value = 'restore';
    
    const isZip = selectedBackupItem.value?.is_full_backup;
    if (isZip) {
        processingTitle.value = 'Memulihkan Basis Data & Berkas Foto...';
        processingMessage.value = 'Sedang memulihkan data database SQL dan merekonstruksi seluruh foto fisik aset ke server. Mohon jangan tutup peramban...';
    } else {
        processingTitle.value = 'Memulihkan Basis Data SQL...';
        processingMessage.value = 'Sedang mengeksekusi pemulihan data dari berkas .sql ke sistem. Mohon jangan tutup peramban...';
    }
    
    isProcessing.value = true;

    if (isFromUpload.value) {
        uploadForm.post(route('backup.restore'), {
            preserveScroll: true,
            onSuccess: () => {
                uploadForm.reset();
                uploadedFileName.value = '';
                if (fileInputRef.value) fileInputRef.value.value = '';
                isProcessing.value = false;
            },
            onError: () => {
                isProcessing.value = false;
            },
            onFinish: () => {
                isProcessing.value = false;
            }
        });
    } else {
        router.post(route('backup.restore'), {
            filename: selectedBackupToRestore.value,
        }, {
            preserveScroll: true,
            onSuccess: () => {
                isProcessing.value = false;
            },
            onError: () => {
                isProcessing.value = false;
            },
            onFinish: () => {
                isProcessing.value = false;
            }
        });
    }
};

// Buka Modal Hapus
const openDeleteModal = (backup) => {
    selectedBackupToDelete.value = backup.filename;
    showDeleteModal.value = true;
};

// Eksekusi Hapus
const confirmDelete = () => {
    if (!selectedBackupToDelete.value) return;
    
    const filename = selectedBackupToDelete.value;
    showDeleteModal.value = false;
    processingType.value = 'reset';
    processingTitle.value = 'Menghapus Berkas Cadangan...';
    processingMessage.value = `Sedang menghapus berkas ${filename} dari server...`;
    isProcessing.value = true;

    router.delete(route('backup.destroy', filename), {
        preserveScroll: true,
        onFinish: () => {
            isProcessing.value = false;
        }
    });
};

// ================= PENGOSONGAN DATABASE FORM & STATE =================
const showResetModal = ref(false);
const isConfirmationReadonly = ref(true);
const resetForm = useForm({
    password: '',
    confirmation: '',
    agreed: false,
});

const openResetModal = () => {
    resetForm.reset();
    resetForm.agreed = false;
    isConfirmationReadonly.value = true;
    showResetModal.value = true;
};

const confirmResetDatabase = () => {
    if (!resetForm.agreed) {
        addToast('Anda wajib mencentang persetujuan terlebih dahulu.', 'error');
        return;
    }
    if (resetForm.confirmation.trim().toUpperCase() !== 'KOSONGKAN DATABASE') {
        addToast('Ketik tepat kalimat: KOSONGKAN DATABASE', 'error');
        return;
    }
    if (!resetForm.password) {
        addToast('Masukkan kata sandi akun Admin Anda.', 'error');
        return;
    }

    showResetModal.value = false;
    processingType.value = 'reset';
    processingTitle.value = 'Mengosongkan Database Operasional...';
    processingMessage.value = 'Sistem sedang membuat cadangan pengaman lengkap (.zip) otomatis, kemudian membersihkan riwayat inventaris dan foto untuk melegakan server...';
    isProcessing.value = true;

    resetForm.post(route('backup.reset'), {
        preserveScroll: true,
        onSuccess: () => {
            resetForm.reset();
            isProcessing.value = false;
        },
        onError: (err) => {
            isProcessing.value = false;
            const msg = Object.values(err)[0] || 'Gagal mengosongkan database.';
            addToast(msg, 'error');
        },
        onFinish: () => {
            isProcessing.value = false;
        }
    });
};
</script>

<template>
    <Head title="Backup & Restore Database" />
    <AuthenticatedLayout page-title="Backup & Restore Database">
        
        <!-- Header -->
        <div class="mb-6">
            <h2 class="text-xl font-extrabold text-slate-900 dark:text-slate-100 mb-1 tracking-tight">
                Pencadangan &amp; Pemulihan Sistem
            </h2>
            <p class="text-xs sm:text-[13px] text-slate-500 dark:text-slate-400 m-0">
                Amankan data inventaris, log transaksi, serta berkas foto fisik ke dalam arsip cadangan terkompresi.
            </p>
        </div>

        <!-- 4 Grid Stat Cards -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
            <!-- Database Name -->
            <div class="bg-white dark:bg-[#111827] rounded-2xl p-4 sm:p-5 border border-slate-200/80 dark:border-[#1f293d] shadow-xs flex items-center gap-3.5 transition-colors">
                <div class="w-11 h-11 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-100 dark:border-emerald-800/40 flex items-center justify-center text-[#499a13] shrink-0">
                    <Database class="w-5 h-5" />
                </div>
                <div class="min-w-0">
                    <p class="text-[11px] font-semibold text-slate-400 dark:text-slate-500 uppercase tracking-wider mb-0.5">Basis Data</p>
                    <p class="text-base sm:text-lg font-bold text-slate-800 dark:text-slate-100 truncate mb-0">{{ dbStats.database }}</p>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400 m-0">MySQL v{{ dbStats.mysqlVersion }}</p>
                </div>
            </div>

            <!-- Table Count -->
            <div class="bg-white dark:bg-[#111827] rounded-2xl p-4 sm:p-5 border border-slate-200/80 dark:border-[#1f293d] shadow-xs flex items-center gap-3.5 transition-colors">
                <div class="w-11 h-11 rounded-xl bg-blue-50 dark:bg-blue-950/40 border border-blue-100 dark:border-blue-800/40 flex items-center justify-center text-blue-600 dark:text-blue-400 shrink-0">
                    <Server class="w-5 h-5" />
                </div>
                <div class="min-w-0">
                    <p class="text-[11px] font-semibold text-slate-400 dark:text-slate-500 uppercase tracking-wider mb-0.5">Struktur Tabel</p>
                    <p class="text-base sm:text-lg font-bold text-slate-800 dark:text-slate-100 truncate mb-0">{{ dbStats.tableCount }} Tabel</p>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400 m-0">{{ dbStats.sizeMb }} MB Ruang SQL</p>
                </div>
            </div>

            <!-- Media / Photos Count (Penting agar user tahu foto terpantau) -->
            <div class="bg-white dark:bg-[#111827] rounded-2xl p-4 sm:p-5 border border-slate-200/80 dark:border-[#1f293d] shadow-xs flex items-center gap-3.5 transition-colors">
                <div class="w-11 h-11 rounded-xl bg-indigo-50 dark:bg-indigo-950/40 border border-indigo-100 dark:border-indigo-800/40 flex items-center justify-center text-indigo-600 dark:text-indigo-400 shrink-0">
                    <Image class="w-5 h-5" />
                </div>
                <div class="min-w-0">
                    <p class="text-[11px] font-semibold text-slate-400 dark:text-slate-500 uppercase tracking-wider mb-0.5">Foto &amp; Media Fisik</p>
                    <p class="text-base sm:text-lg font-bold text-slate-800 dark:text-slate-100 truncate mb-0">{{ dbStats.mediaFileCount || 0 }} Berkas</p>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400 m-0">{{ dbStats.mediaSizeMb || 0 }} MB di Server</p>
                </div>
            </div>

            <!-- Total Backups -->
            <div class="bg-white dark:bg-[#111827] rounded-2xl p-4 sm:p-5 border border-slate-200/80 dark:border-[#1f293d] shadow-xs flex items-center gap-3.5 transition-colors">
                <div class="w-11 h-11 rounded-xl bg-amber-50 dark:bg-amber-950/40 border border-amber-100 dark:border-amber-800/40 flex items-center justify-center text-amber-600 dark:text-amber-400 shrink-0">
                    <Archive class="w-5 h-5" />
                </div>
                <div class="min-w-0">
                    <p class="text-[11px] font-semibold text-slate-400 dark:text-slate-500 uppercase tracking-wider mb-0.5">Berkas Tersimpan</p>
                    <p class="text-base sm:text-lg font-bold text-slate-800 dark:text-slate-100 truncate mb-0">{{ dbStats.totalBackups }} File</p>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400 m-0 truncate" :title="dbStats.latestBackup">Terbaru: {{ dbStats.latestBackup }}</p>
                </div>
            </div>
        </div>

        <!-- 2 Main Action Columns: Cadangan & Pemulihan -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
            
            <!-- Card 1: Buat Cadangan (Clear & Intuitive Choice) -->
            <div class="bg-white dark:bg-[#111827] rounded-2xl border border-slate-200/80 dark:border-[#1f293d] p-5 sm:p-6 shadow-xs flex flex-col justify-between transition-colors">
                <div>
                    <!-- Header -->
                    <div class="flex items-center gap-3 mb-4">
                        <div class="w-10 h-10 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 text-[#499a13] flex items-center justify-center shrink-0 border border-emerald-100 dark:border-emerald-800/40">
                            <Archive class="w-5 h-5" />
                        </div>
                        <div>
                            <h3 class="text-base font-bold text-slate-900 dark:text-slate-100 m-0">Buat Cadangan Sistem</h3>
                            <p class="text-xs text-slate-500 dark:text-slate-400 m-0">Pilih jenis arsip yang ingin dicadangkan ke server.</p>
                        </div>
                    </div>

                    <!-- Pilihan 1: Cadangan Lengkap (.ZIP) -> Direkomendasikan -->
                    <div class="p-4 rounded-xl border-2 border-emerald-500/30 bg-emerald-50/40 dark:bg-emerald-950/20 mb-3.5 transition-all relative overflow-hidden">
                        <div class="flex items-start justify-between gap-2 mb-2">
                            <div class="flex items-center gap-2">
                                <span class="w-6 h-6 rounded-lg bg-emerald-500 text-white flex items-center justify-center shrink-0">
                                    <Archive class="w-3.5 h-3.5" />
                                </span>
                                <h4 class="text-sm font-bold text-slate-900 dark:text-slate-100 m-0">Cadangan Lengkap (.ZIP)</h4>
                            </div>
                            <span class="inline-flex items-center gap-1 text-[10px] font-extrabold uppercase px-2 py-0.5 rounded-full bg-emerald-500 text-white tracking-wider">
                                <Sparkles class="w-3 h-3" /> Rekomendasi
                            </span>
                        </div>

                        <p class="text-xs text-slate-600 dark:text-slate-300 mb-3 leading-relaxed">
                            Mencakup <strong>database SQL</strong> sekaligus <strong>seluruh foto fisik</strong> (foto aset, bukti laporan kerusakan, foto ruangan). Saat dipulihkan, foto tidak akan hilang.
                        </p>

                        <button
                            type="button"
                            @click="handleCreateBackup('full')"
                            :disabled="backupForm.processing || isProcessing"
                            class="w-full py-2.5 px-4 rounded-xl bg-[#499a13] hover:bg-[#3d8210] active:scale-[0.99] text-white font-bold text-xs flex items-center justify-center gap-2 shadow-sm transition-all cursor-pointer disabled:opacity-60 disabled:cursor-not-allowed border-0"
                        >
                            <RefreshCw v-if="backupForm.processing && backupForm.type === 'full'" class="w-4 h-4 animate-spin" />
                            <Archive v-else class="w-4 h-4" />
                            <span>{{ backupForm.processing && backupForm.type === 'full' ? 'Membuat Cadangan Lengkap...' : 'Cadangkan Lengkap (Database + Foto)' }}</span>
                        </button>
                    </div>

                    <!-- Pilihan 2: Database Saja (.SQL) -> Opsi Ringan -->
                    <div class="p-3.5 rounded-xl border border-slate-200 dark:border-[#1f293d] bg-slate-50/60 dark:bg-[#162032]/50 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div class="min-w-0">
                            <div class="flex items-center gap-1.5 mb-0.5">
                                <Database class="w-3.5 h-3.5 text-slate-500" />
                                <span class="text-xs font-bold text-slate-800 dark:text-slate-200">Database Saja (.SQL)</span>
                            </div>
                            <p class="text-[11px] text-slate-500 dark:text-slate-400 m-0">
                                Ekspor data teks &amp; tabel saja. File lebih kecil tanpa menyertakan foto.
                            </p>
                        </div>
                        <button
                            type="button"
                            @click="handleCreateBackup('database')"
                            :disabled="backupForm.processing || isProcessing"
                            class="px-3.5 py-1.5 rounded-lg border border-slate-300 dark:border-slate-700 hover:border-slate-400 dark:hover:border-slate-600 bg-white dark:bg-[#1e293b] text-slate-700 dark:text-slate-200 hover:text-slate-900 font-semibold text-xs flex items-center justify-center gap-1.5 shrink-0 transition-colors cursor-pointer disabled:opacity-60"
                        >
                            <RefreshCw v-if="backupForm.processing && backupForm.type === 'database'" class="w-3.5 h-3.5 animate-spin" />
                            <HardDrive v-else class="w-3.5 h-3.5" />
                            <span>Cadangkan .SQL Saja</span>
                        </button>
                    </div>
                </div>

                <div class="mt-4 pt-3 border-t border-slate-100 dark:border-[#1f293d] flex items-center justify-between text-[11px] text-slate-400">
                    <span>Format Nama Berkas:</span>
                    <span class="font-mono text-slate-600 dark:text-slate-300">simaleo_[waktu].zip / .sql</span>
                </div>
            </div>

            <!-- Card 2: Pulihkan Cadangan (Restore) -->
            <div class="bg-white dark:bg-[#111827] rounded-2xl border border-slate-200/80 dark:border-[#1f293d] p-5 sm:p-6 shadow-xs flex flex-col justify-between transition-colors">
                <div>
                    <!-- Header -->
                    <div class="flex items-center gap-3 mb-4">
                        <div class="w-10 h-10 rounded-xl bg-blue-50 dark:bg-blue-950/40 text-blue-600 dark:text-blue-400 flex items-center justify-center shrink-0 border border-blue-100 dark:border-blue-800/40">
                            <Upload class="w-5 h-5" />
                        </div>
                        <div>
                            <h3 class="text-base font-bold text-slate-900 dark:text-slate-100 m-0">Pulihkan dari Berkas</h3>
                            <p class="text-xs text-slate-500 dark:text-slate-400 m-0">Unggah berkas cadangan dari komputer untuk dipulihkan.</p>
                        </div>
                    </div>

                    <!-- Area Dropzone Bersih -->
                    <div 
                        @click="triggerFileInput"
                        class="border-2 border-dashed rounded-xl p-5 text-center transition-all cursor-pointer mb-3.5 flex flex-col items-center justify-center"
                        :class="uploadedFileName 
                            ? 'border-blue-400 dark:border-blue-600 bg-blue-50/30 dark:bg-blue-950/20' 
                            : 'border-slate-200 dark:border-[#1f293d] hover:border-blue-400 bg-slate-50/50 dark:bg-[#162032]/40'"
                    >
                        <input
                            ref="fileInputRef"
                            type="file"
                            accept=".sql,.zip"
                            @change="handleFileSelected"
                            class="hidden"
                        />

                        <div class="w-10 h-10 rounded-full flex items-center justify-center mb-2"
                            :class="uploadedFileName ? 'bg-blue-100 dark:bg-blue-900/50 text-blue-600' : 'bg-slate-100 dark:bg-[#1e293b] text-slate-400'"
                        >
                            <FileArchive v-if="uploadedFileName?.toLowerCase().endsWith('.zip')" class="w-5 h-5" />
                            <FileText v-else-if="uploadedFileName" class="w-5 h-5" />
                            <Upload v-else class="w-5 h-5" />
                        </div>

                        <div v-if="uploadedFileName" class="space-y-1">
                            <p class="text-xs font-bold text-slate-800 dark:text-slate-200 truncate max-w-xs m-0">
                                {{ uploadedFileName }}
                            </p>
                            <span class="inline-block text-[10px] font-bold px-2 py-0.5 rounded"
                                :class="uploadedFileName.toLowerCase().endsWith('.zip') 
                                    ? 'bg-emerald-100 dark:bg-emerald-950/60 text-[#499a13]' 
                                    : 'bg-blue-100 dark:bg-blue-950/60 text-blue-600'"
                            >
                                {{ uploadedFileName.toLowerCase().endsWith('.zip') ? 'Paket Lengkap (.zip): DB + Foto' : 'Database Saja (.sql)' }}
                            </span>
                            <p class="text-[11px] text-slate-400 m-0 pt-1">Klik untuk mengganti berkas</p>
                        </div>
                        <div v-else>
                            <p class="text-xs font-bold text-slate-700 dark:text-slate-300 m-0 mb-0.5">
                                Klik untuk memilih berkas cadangan
                            </p>
                            <p class="text-[11px] text-slate-400 m-0">
                                Mendukung berkas <strong>.ZIP</strong> (DB + Foto) atau <strong>.SQL</strong> (Database Saja)
                            </p>
                        </div>
                    </div>

                    <!-- Safety Hint -->
                    <div class="p-3 rounded-xl bg-slate-50 dark:bg-[#162032] border border-slate-200/80 dark:border-[#1f293d] text-[11px] text-slate-600 dark:text-slate-400 flex items-start gap-2 mb-4">
                        <ShieldCheck class="w-4 h-4 text-emerald-600 shrink-0 mt-0.5" />
                        <span>
                            Sistem secara otomatis membuat <strong>cadangan pengaman keselamatan</strong> sebelum proses restore dilakukan.
                        </span>
                    </div>
                </div>

                <button
                    type="button"
                    @click="openRestoreModalFromUpload"
                    :disabled="!uploadForm.backup_file || isProcessing"
                    class="w-full py-2.5 px-4 rounded-xl bg-blue-600 hover:bg-blue-700 active:scale-[0.99] text-white font-bold text-xs flex items-center justify-center gap-2 shadow-sm transition-all cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed border-0"
                >
                    <RotateCcw class="w-4 h-4" />
                    <span>Unggah &amp; Pulihkan Cadangan</span>
                </button>
            </div>
        </div>

        <!-- ================= CARD PENGOSONGAN DATABASE (CLEAN & MINIMAL) ================= -->
        <div class="bg-white dark:bg-[#111827] rounded-2xl border border-slate-200/80 dark:border-[#1f293d] p-4 sm:p-5 mb-6 shadow-xs transition-colors">
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                <div class="flex items-start sm:items-center gap-3.5">
                    <div class="w-10 h-10 rounded-xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-900/40 text-rose-600 dark:text-rose-400 flex items-center justify-center shrink-0">
                        <Trash2 class="w-5 h-5" />
                    </div>
                    <div>
                        <h3 class="text-sm sm:text-base font-bold text-slate-900 dark:text-slate-100 m-0">
                            Kosongkan Database (Siklus Baru)
                        </h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400 m-0 mt-0.5 leading-relaxed max-w-2xl">
                            Mengosongkan buku induk aset dan transaksi untuk melegakan server. Akun pengguna, ruangan, guru, dan identitas sekolah tetap aman dipertahankan.
                        </p>
                    </div>
                </div>

                <button
                    type="button"
                    @click="openResetModal"
                    :disabled="isProcessing"
                    style="background-color: #dc2626 !important; color: #ffffff !important;"
                    class="inline-flex items-center justify-center gap-2 px-4 py-2 rounded-xl font-bold text-xs shadow-xs hover:opacity-95 active:scale-95 transition-all cursor-pointer border-0 shrink-0 self-start md:self-auto"
                >
                    <Trash2 class="w-3.5 h-3.5 text-white" />
                    <span class="text-white font-bold">Kosongkan Database</span>
                </button>
            </div>

            <div class="mt-3 pt-3 border-t border-slate-100 dark:border-[#1f293d] flex flex-wrap items-center gap-2.5 text-[11px]">
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md bg-rose-50 dark:bg-rose-950/40 text-rose-700 dark:text-rose-400 border border-rose-200/60 dark:border-rose-900/40 font-medium">
                    <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span>
                    Dikosongkan: Aset KIB, Transaksi &amp; Foto Fisik
                </span>
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-400 border border-emerald-200/60 dark:border-emerald-900/40 font-medium">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                    Tetap Aman: Akun Pengguna, Ruangan, Guru &amp; Pengaturan
                </span>
            </div>
        </div>

        <!-- Tabel Daftar Berkas Backup -->
        <div class="bg-white dark:bg-[#111827] rounded-2xl border border-slate-200/80 dark:border-[#1f293d] shadow-xs overflow-hidden transition-colors">
            
            <div class="p-4 sm:p-5 border-b border-slate-100 dark:border-[#1f293d] flex items-center justify-between flex-wrap gap-3">
                <div>
                    <h3 class="text-base font-bold text-slate-900 dark:text-slate-100 m-0">Riwayat Berkas Cadangan</h3>
                    <p class="text-xs text-slate-500 dark:text-slate-400 m-0">Daftar arsip cadangan yang tersimpan di server.</p>
                </div>
                
                <!-- Search Box -->
                <div class="relative w-full sm:w-64">
                    <Search class="w-4 h-4 absolute left-3 top-1/2 -translate-y-1/2 text-slate-400" />
                    <input
                        type="text"
                        v-model="searchQuery"
                        placeholder="Cari berkas cadangan..."
                        class="w-full pl-9 pr-3.5 py-1.5 rounded-xl border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] text-slate-800 dark:text-slate-100 text-xs outline-none focus:border-[#499a13] transition-colors"
                    />
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full border-collapse text-[13px]">
                    <thead>
                        <tr class="bg-slate-50/70 dark:bg-[#162032]/70 border-b border-slate-200/80 dark:border-[#1f293d] text-slate-500 dark:text-slate-400 text-left">
                            <th class="p-3.5 px-4 text-[11px] font-bold tracking-wider w-12 text-center">NO</th>
                            <th class="p-3.5 px-4 text-[11px] font-bold tracking-wider">NAMA BERKAS</th>
                            <th class="p-3.5 px-4 text-[11px] font-bold tracking-wider">TIPE CADANGAN</th>
                            <th class="p-3.5 px-4 text-[11px] font-bold tracking-wider">UKURAN</th>
                            <th class="p-3.5 px-4 text-[11px] font-bold tracking-wider">WAKTU DIBUAT</th>
                            <th class="p-3.5 px-4 text-[11px] font-bold tracking-wider text-center w-36">AKSI</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr 
                            v-for="(item, idx) in filteredBackups" 
                            :key="item.filename" 
                            class="border-b border-slate-100 dark:border-[#1f293d] hover:bg-slate-50/60 dark:hover:bg-[#162032]/60 transition-colors"
                        >
                            <td class="p-3.5 px-4 text-center font-mono text-xs text-slate-400">{{ idx + 1 }}</td>
                            <td class="p-3.5 px-4">
                                <div class="flex items-center gap-2.5">
                                    <div class="w-7 h-7 rounded-lg flex items-center justify-center shrink-0"
                                        :class="item.is_full_backup 
                                            ? 'bg-emerald-50 dark:bg-emerald-950/40 text-[#499a13]' 
                                            : (item.is_safety_backup ? 'bg-amber-50 dark:bg-amber-950/40 text-amber-600' : 'bg-blue-50 dark:bg-blue-950/40 text-blue-600')"
                                    >
                                        <Archive v-if="item.is_full_backup" class="w-3.5 h-3.5" />
                                        <ShieldCheck v-else-if="item.is_safety_backup" class="w-3.5 h-3.5" />
                                        <FileText v-else class="w-3.5 h-3.5" />
                                    </div>
                                    <span class="font-bold text-slate-800 dark:text-slate-100 font-mono text-xs truncate max-w-xs sm:max-w-md" :title="item.filename">
                                        {{ item.filename }}
                                    </span>
                                </div>
                            </td>
                            <td class="p-3.5 px-4 whitespace-nowrap">
                                <span 
                                    class="inline-flex items-center gap-1 text-[11px] font-bold px-2.5 py-0.5 rounded-md"
                                    :class="item.is_full_backup 
                                        ? 'bg-emerald-50 dark:bg-emerald-950/40 text-[#499a13] border border-emerald-200 dark:border-emerald-800/40' 
                                        : (item.is_safety_backup 
                                            ? 'bg-amber-50 dark:bg-amber-950/40 text-amber-700 dark:text-amber-400 border border-amber-200 dark:border-amber-800/40' 
                                            : 'bg-blue-50 dark:bg-blue-950/40 text-blue-600 dark:text-blue-400 border border-blue-200 dark:border-blue-800/40')"
                                >
                                    <span class="w-1.5 h-1.5 rounded-full"
                                        :class="item.is_full_backup ? 'bg-[#499a13]' : (item.is_safety_backup ? 'bg-amber-500' : 'bg-blue-500')"
                                    ></span>
                                    {{ item.type_label }}
                                </span>
                            </td>
                            <td class="p-3.5 px-4 text-slate-700 dark:text-slate-300 font-semibold text-xs whitespace-nowrap">
                                {{ item.size_formatted }}
                            </td>
                            <td class="p-3.5 px-4 text-slate-500 dark:text-slate-400 text-xs whitespace-nowrap">
                                {{ item.created_at_human }}
                            </td>
                            <td class="p-3.5 px-4">
                                <div class="flex items-center justify-center gap-1.5">
                                    <!-- Unduh -->
                                    <a
                                        :href="route('backup.download', item.filename)"
                                        class="p-1.5 rounded-lg border border-slate-200 dark:border-[#1f293d] hover:border-emerald-500 hover:bg-emerald-50 dark:hover:bg-emerald-950/30 text-slate-600 dark:text-slate-300 hover:text-[#499a13] transition-colors cursor-pointer inline-flex items-center justify-center"
                                        title="Unduh Berkas Cadangan"
                                    >
                                        <Download class="w-4 h-4" />
                                    </a>

                                    <!-- Pulihkan / Restore -->
                                    <button
                                        type="button"
                                        @click="openRestoreModalFromList(item)"
                                        class="p-1.5 rounded-lg border border-slate-200 dark:border-[#1f293d] hover:border-blue-500 hover:bg-blue-50 dark:hover:bg-blue-950/30 text-slate-600 dark:text-slate-300 hover:text-blue-600 transition-colors cursor-pointer inline-flex items-center justify-center"
                                        title="Pulihkan Sistem dari Berkas Ini"
                                    >
                                        <RotateCcw class="w-4 h-4" />
                                    </button>

                                    <!-- Hapus -->
                                    <button
                                        type="button"
                                        @click="openDeleteModal(item)"
                                        class="p-1.5 rounded-lg border border-slate-200 dark:border-[#1f293d] hover:border-rose-500 hover:bg-rose-50 dark:hover:bg-rose-950/30 text-slate-600 dark:text-slate-300 hover:text-rose-600 transition-colors cursor-pointer inline-flex items-center justify-center"
                                        title="Hapus Berkas Cadangan"
                                    >
                                        <Trash2 class="w-4 h-4" />
                                    </button>
                                </div>
                            </td>
                        </tr>

                        <!-- Empty State -->
                        <tr v-if="filteredBackups.length === 0">
                            <td colspan="6" class="p-12 text-center text-slate-400 dark:text-slate-500">
                                <Archive class="w-10 h-10 mx-auto mb-2.5 text-slate-300 dark:text-slate-600 stroke-[1.5]" />
                                <p class="text-sm font-bold text-slate-700 dark:text-slate-300 m-0 mb-1">Belum Ada Berkas Cadangan</p>
                                <p class="text-xs text-slate-400 dark:text-slate-500 m-0">Klik tombol "Cadangkan Lengkap" di atas untuk membuat berkas cadangan pertama Anda.</p>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Footer Stats -->
            <div class="p-3.5 sm:px-5 border-t border-slate-100 dark:border-[#1f293d] flex items-center justify-between bg-white dark:bg-[#111827] text-xs text-slate-500 dark:text-slate-400">
                <span>Total <strong class="text-slate-800 dark:text-slate-200">{{ filteredBackups.length }}</strong> berkas cadangan tersimpan</span>
                <span class="text-[11px] text-slate-400 font-mono">storage/app/backups</span>
            </div>
        </div>
    </AuthenticatedLayout>

    <!-- ================= TELEPORTED FULLSCREEN MODALS ================= -->
    <Teleport to="body">
        <!-- ================= MODAL KONFIRMASI RESTORE ================= -->
        <div 
            v-if="showRestoreModal" 
            style="position: fixed !important; top: 0 !important; left: 0 !important; right: 0 !important; bottom: 0 !important; width: 100vw !important; height: 100vh !important; background-color: rgba(15, 23, 42, 0.75) !important; backdrop-filter: blur(6px) !important; -webkit-backdrop-filter: blur(6px) !important; z-index: 99999999 !important; display: flex !important; align-items: center !important; justify-content: center !important; padding: 16px !important; margin: 0 !important;"
        >
            <div class="bg-white dark:bg-[#111827] rounded-2xl border border-slate-200 dark:border-[#1f293d] shadow-2xl max-w-md w-full p-6 transition-all">
                <div class="w-12 h-12 rounded-full bg-blue-50 dark:bg-blue-950/50 text-blue-600 dark:text-blue-400 flex items-center justify-center mb-3 mx-auto">
                    <RotateCcw class="w-6 h-6" />
                </div>

                <h3 class="text-lg font-extrabold text-slate-900 dark:text-slate-100 text-center mb-1">
                    Konfirmasi Pemulihan Sistem
                </h3>
                
                <p class="text-xs text-slate-500 dark:text-slate-400 text-center mb-3">
                    Anda akan memulihkan data sistem menggunakan berkas cadangan:
                </p>

                <div class="p-3 rounded-xl bg-slate-50 dark:bg-[#162032] border border-slate-200 dark:border-[#1f293d] mb-4 text-center">
                    <p class="font-mono text-xs font-bold text-slate-900 dark:text-white truncate m-0 mb-1">
                        {{ selectedBackupToRestore }}
                    </p>
                    <span 
                        class="inline-block text-[10px] font-bold px-2 py-0.5 rounded"
                        :class="selectedBackupItem?.is_full_backup 
                            ? 'bg-emerald-100 dark:bg-emerald-950/60 text-[#499a13]' 
                            : 'bg-blue-100 dark:bg-blue-950/60 text-blue-600'"
                    >
                        {{ selectedBackupItem?.is_full_backup ? 'Paket Lengkap (.zip): Database SQL + Berkas Foto Fisik' : 'Database Saja (.sql)' }}
                    </span>
                </div>

                <div class="bg-blue-50/60 dark:bg-blue-950/30 p-3 rounded-xl border border-blue-200 dark:border-blue-800/40 text-[11px] text-blue-900 dark:text-blue-300 mb-5 leading-relaxed">
                    <strong>Penting:</strong> Seluruh data akan disinkronkan sesuai berkas cadangan ini. Sistem akan secara otomatis menyimpan <strong>cadangan pengaman keselamatan (auto safety backup)</strong> sebelum pemulihan dijalankan.
                </div>

                <div class="flex items-center justify-end gap-2.5">
                    <button
                        type="button"
                        @click="showRestoreModal = false"
                        class="px-4 py-2 rounded-xl border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-[#1f293d] text-xs font-semibold cursor-pointer transition-colors"
                    >
                        Batal
                    </button>
                    <button
                        type="button"
                        @click="confirmRestore"
                        class="px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 active:scale-95 text-white text-xs font-bold shadow-xs cursor-pointer transition-all border-0 flex items-center gap-1.5"
                    >
                        <RotateCcw class="w-3.5 h-3.5" />
                        <span>Ya, Pulihkan Sekarang</span>
                    </button>
                </div>
            </div>
        </div>

        <!-- ================= MODAL KONFIRMASI HAPUS ================= -->
        <div 
            v-if="showDeleteModal" 
            style="position: fixed !important; top: 0 !important; left: 0 !important; right: 0 !important; bottom: 0 !important; width: 100vw !important; height: 100vh !important; background-color: rgba(15, 23, 42, 0.75) !important; backdrop-filter: blur(6px) !important; -webkit-backdrop-filter: blur(6px) !important; z-index: 99999999 !important; display: flex !important; align-items: center !important; justify-content: center !important; padding: 16px !important; margin: 0 !important;"
        >
            <div class="bg-white dark:bg-[#111827] rounded-2xl border border-slate-200 dark:border-[#1f293d] shadow-2xl max-w-sm w-full p-6 transition-all">
                <div class="w-12 h-12 rounded-full bg-rose-50 dark:bg-rose-950/50 text-rose-600 dark:text-rose-400 flex items-center justify-center mb-3 mx-auto">
                    <Trash2 class="w-6 h-6" />
                </div>

                <h3 class="text-base font-extrabold text-slate-900 dark:text-slate-100 text-center mb-2">
                    Hapus Berkas Cadangan?
                </h3>
                
                <p class="text-xs text-slate-600 dark:text-slate-400 text-center mb-5 leading-relaxed">
                    Berkas <strong class="font-mono text-slate-800 dark:text-slate-200 text-[11px] block mt-1">{{ selectedBackupToDelete }}</strong> akan dihapus permanen dari penyimpanan server. Tindakan ini tidak dapat dibatalkan.
                </p>

                <div class="flex items-center justify-center gap-2.5">
                    <button
                        type="button"
                        @click="showDeleteModal = false"
                        class="px-4 py-2 rounded-xl border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] text-slate-700 dark:text-slate-300 text-xs font-semibold cursor-pointer transition-colors"
                    >
                        Batal
                    </button>
                    <button
                        type="button"
                        @click="confirmDelete"
                        class="px-4 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 active:scale-95 text-white text-xs font-bold shadow-xs cursor-pointer transition-all border-0"
                    >
                        Hapus Permanen
                    </button>
                </div>
            </div>
        </div>

        <!-- ================= MODAL KONFIRMASI PENGOSONGAN DATABASE ================= -->
        <div 
            v-if="showResetModal" 
            style="position: fixed !important; top: 0 !important; left: 0 !important; right: 0 !important; bottom: 0 !important; width: 100vw !important; height: 100vh !important; background-color: rgba(15, 23, 42, 0.75) !important; backdrop-filter: blur(6px) !important; -webkit-backdrop-filter: blur(6px) !important; z-index: 99999999 !important; display: flex !important; align-items: center !important; justify-content: center !important; padding: 16px !important; margin: 0 !important;"
        >
            <div class="bg-white dark:bg-[#111827] rounded-2xl border border-rose-300 dark:border-rose-900/60 shadow-2xl max-w-lg w-full p-6 transition-all max-h-[90vh] overflow-y-auto">
                <div class="w-12 h-12 rounded-full bg-rose-50 dark:bg-rose-950/50 text-rose-600 dark:text-rose-400 flex items-center justify-center mb-3 mx-auto">
                    <Trash2 class="w-6 h-6" />
                </div>

                <h3 class="text-lg font-extrabold text-slate-900 dark:text-slate-100 text-center mb-1">
                    Konfirmasi Pengosongan Database
                </h3>
                
                <p class="text-xs text-slate-500 dark:text-slate-400 text-center mb-4">
                    Tindakan ini akan mengosongkan seluruh data operasional untuk siklus baru.
                </p>

                <!-- Box Peringatan -->
                <div class="bg-rose-50 dark:bg-rose-950/40 p-3.5 rounded-xl border border-rose-200 dark:border-rose-900/50 text-xs text-rose-800 dark:text-rose-300 mb-4 space-y-1.5">
                    <div class="flex items-start gap-2">
                        <AlertTriangle class="w-4 h-4 text-rose-600 shrink-0 mt-0.5" />
                        <div>
                            <strong>Perhatian:</strong> Buku induk aset (KIB), BHP, transaksi harian, dan file foto fisik akan <strong>dikosongkan total</strong> dari database aktif.
                        </div>
                    </div>
                    <div class="flex items-start gap-2 text-emerald-800 dark:text-emerald-300 pt-1">
                        <ShieldCheck class="w-4 h-4 text-emerald-600 shrink-0 mt-0.5" />
                        <div>
                            Data <strong>Akun Pengguna, Ruangan, Guru, Jurusan, dan Identitas Sekolah 100% AMAN</strong> dan dipertahankan.
                        </div>
                    </div>
                </div>

                <!-- Form Konfirmasi -->
                <form @submit.prevent="confirmResetDatabase" class="space-y-3.5" autocomplete="off">
                    <input type="text" name="prevent_autofill_user" style="display:none !important;" tabindex="-1" />
                    <input type="password" name="prevent_autofill_pass" style="display:none !important;" tabindex="-1" />

                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">
                            1. Ketik kalimat <span class="font-mono text-rose-600 dark:text-rose-400 bg-rose-50 dark:bg-rose-950/60 px-1.5 py-0.5 rounded">KOSONGKAN DATABASE</span>:
                        </label>
                        <input
                            type="text"
                            v-model="resetForm.confirmation"
                            placeholder="KOSONGKAN DATABASE"
                            :readonly="isConfirmationReadonly"
                            @focus="isConfirmationReadonly = false"
                            class="w-full px-3.5 py-2 rounded-xl border border-slate-300 dark:border-[#1f293d] bg-white dark:bg-[#162032] text-slate-900 dark:text-slate-100 text-xs outline-none focus:border-rose-500 font-mono"
                        />
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">
                            2. Masukkan Kata Sandi Administrator Anda:
                        </label>
                        <div class="relative">
                            <Lock class="w-4 h-4 absolute left-3 top-1/2 -translate-y-1/2 text-slate-400" />
                            <input
                                type="password"
                                v-model="resetForm.password"
                                placeholder="Kata sandi akun login Anda"
                                autocomplete="current-password"
                                class="w-full pl-9 pr-3.5 py-2 rounded-xl border border-slate-300 dark:border-[#1f293d] bg-white dark:bg-[#162032] text-slate-900 dark:text-slate-100 text-xs outline-none focus:border-rose-500"
                            />
                        </div>
                    </div>

                    <div class="pt-1">
                        <label class="flex items-start gap-2.5 cursor-pointer text-xs text-slate-700 dark:text-slate-300">
                            <input
                                type="checkbox"
                                v-model="resetForm.agreed"
                                class="rounded border-slate-300 text-rose-600 focus:ring-rose-500 mt-0.5"
                            />
                            <span>
                                Saya mengonfirmasi dan menyetujui pengosongan data operasional database ini.
                            </span>
                        </label>
                    </div>

                    <div class="flex items-center justify-end gap-2.5 pt-3 border-t border-slate-100 dark:border-[#1f293d]">
                        <button
                            type="button"
                            @click="showResetModal = false"
                            class="px-4 py-2 rounded-xl border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] text-slate-700 dark:text-slate-300 text-xs font-semibold cursor-pointer transition-colors"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            :disabled="!resetForm.agreed || resetForm.confirmation.trim().toUpperCase() !== 'KOSONGKAN DATABASE' || !resetForm.password || isProcessing"
                            style="background-color: #dc2626 !important; color: #ffffff !important;"
                            class="px-4 py-2 rounded-xl text-white text-xs font-bold shadow-xs cursor-pointer transition-all border-0 flex items-center gap-1.5 disabled:opacity-50 disabled:cursor-not-allowed hover:opacity-90 active:scale-95"
                        >
                            <Trash2 class="w-3.5 h-3.5 text-white" />
                            <span class="text-white">Ya, Kosongkan Database Sekarang</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- ================= FULLSCREEN LOADING OVERLAY SAAT PROSES ================= -->
        <div 
            v-if="isProcessing" 
            style="position: fixed !important; top: 0 !important; left: 0 !important; right: 0 !important; bottom: 0 !important; width: 100vw !important; height: 100vh !important; min-width: 100vw !important; min-height: 100vh !important; background-color: rgba(15, 23, 42, 0.85) !important; backdrop-filter: blur(8px) !important; -webkit-backdrop-filter: blur(8px) !important; z-index: 99999999 !important; display: flex !important; align-items: center !important; justify-content: center !important; padding: 16px !important; margin: 0 !important;"
        >
            <div 
                class="relative w-full max-w-md rounded-3xl p-7 sm:p-8 text-center flex flex-col items-center transition-all bg-white dark:bg-[#111827] border border-slate-200 dark:border-slate-800"
                style="box-shadow: 0 25px 60px -15px rgba(0, 0, 0, 0.6);"
            >
                <!-- Animated Icon Container -->
                <div class="relative w-20 h-20 mb-5 flex items-center justify-center">
                    <div 
                        class="absolute inset-0 rounded-full border-4 border-t-transparent animate-spin"
                        :class="{
                            'border-[#499a13]': processingType === 'backup',
                            'border-[#dc2626]': processingType === 'reset',
                            'border-[#2563eb]': processingType === 'restore',
                        }"
                    ></div>
                    <div 
                        class="w-14 h-14 rounded-2xl flex items-center justify-center shadow-inner"
                        :class="{
                            'bg-emerald-50 dark:bg-emerald-950/60 text-[#499a13] dark:text-emerald-400': processingType === 'backup',
                            'bg-rose-50 dark:bg-rose-950/60 text-[#dc2626] dark:text-rose-400': processingType === 'reset',
                            'bg-blue-50 dark:bg-blue-950/60 text-[#2563eb] dark:text-blue-400': processingType === 'restore',
                        }"
                    >
                        <Archive v-if="processingType === 'backup'" class="w-7 h-7 animate-pulse" />
                        <Trash2 v-else-if="processingType === 'reset'" class="w-7 h-7 animate-pulse" />
                        <RotateCcw v-else class="w-7 h-7 animate-pulse" />
                    </div>
                </div>

                <!-- Title -->
                <h3 
                    class="text-lg sm:text-xl font-extrabold mb-2 tracking-tight"
                    :class="{
                        'text-[#1e3a10] dark:text-emerald-300': processingType === 'backup',
                        'text-[#7f1d1d] dark:text-rose-300': processingType === 'reset',
                        'text-[#1e3a8a] dark:text-blue-300': processingType === 'restore',
                    }"
                >
                    {{ processingTitle }}
                </h3>

                <!-- Message description -->
                <p class="text-xs sm:text-[13px] text-slate-600 dark:text-slate-300 font-medium leading-relaxed max-w-sm mb-6">
                    {{ processingMessage }}
                </p>

                <!-- Animated Progress Track -->
                <div class="w-full bg-slate-100 dark:bg-slate-800 h-2 rounded-full overflow-hidden mb-5 border border-slate-200 dark:border-slate-700 p-0.5 relative">
                    <div 
                        class="h-full rounded-full animate-progress-infinite"
                        :class="{
                            'bg-[#499a13]': processingType === 'backup',
                            'bg-[#dc2626]': processingType === 'reset',
                            'bg-[#2563eb]': processingType === 'restore',
                        }"
                    ></div>
                </div>

                <!-- Safety Warning Badge -->
                <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-slate-100 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-400 text-[11px] font-semibold">
                    <span 
                        class="w-2 h-2 rounded-full animate-ping shrink-0" 
                        :class="{
                            'bg-[#499a13]': processingType === 'backup',
                            'bg-[#dc2626]': processingType === 'reset',
                            'bg-[#2563eb]': processingType === 'restore',
                        }"
                    ></span>
                    <span>Mohon tunggu, proses sedang berlangsung dengan aman...</span>
                </div>
            </div>
        </div>
    </Teleport>
</template>

<style scoped>
@keyframes progressIndeterminate {
    0% {
        width: 15%;
        margin-left: -15%;
    }
    50% {
        width: 60%;
        margin-left: 20%;
    }
    100% {
        width: 25%;
        margin-left: 100%;
    }
}
.animate-progress-infinite {
    animation: progressIndeterminate 1.8s infinite ease-in-out;
}
</style>
