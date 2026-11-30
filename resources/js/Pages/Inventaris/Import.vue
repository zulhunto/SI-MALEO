<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { ref, computed, onUnmounted } from 'vue';
import axios from 'axios';

const props = defineProps({
    recentLogs: { type: Array, default: () => [] },
    jenis: { type: String, default: 'modal' },
});

const currentJenis = computed(() => {
    if (typeof window !== 'undefined') {
        const urlParams = new URLSearchParams(window.location.search);
        const qJenis = urlParams.get('jenis');
        if (qJenis) return qJenis;
    }
    return props.jenis || 'modal';
});

const isHabisPakai = computed(() => currentJenis.value === 'habis-pakai' || currentJenis.value === 'Barang Habis Pakai');
const backUrl = computed(() => isHabisPakai.value ? '/inventaris/habis-pakai' : '/inventaris/modal');
const pageTitle = computed(() => isHabisPakai.value ? 'Import Barang Habis Pakai' : 'Import Aset Modal');
const pageSubtitle = computed(() => isHabisPakai.value 
    ? 'Unggah berkas Excel logistik persediaan yang telah diisi sesuai template standar.'
    : 'Unggah berkas Excel (KIB) yang telah diisi sesuai template standar.'
);

// State
const file = ref(null);
const fileName = ref('');
const fileSize = ref('');
const isDragging = ref(false);
const uploadError = ref('');

// Progress state
const isImporting = ref(false);
const activeLogId = ref(null);
const importStatus = ref(null);
let pollTimer = null;

// Helpers
function formatSize(bytes) {
    if (bytes === 0) return '0 B';
    const k = 1024, sizes = ['B', 'KB', 'MB', 'GB'];
    const i = Math.floor(Math.log(bytes) / Math.log(k));
    return parseFloat((bytes / Math.pow(k, i)).toFixed(1)) + ' ' + sizes[i];
}

// File Handlers
function handleFileSelect(e) {
    const selected = e.target.files[0];
    if (selected) setFile(selected);
}
function handleDrop(e) {
    isDragging.value = false;
    const dropped = e.dataTransfer.files[0];
    if (dropped) setFile(dropped);
}
function setFile(f) {
    const ext = f.name.split('.').pop().toLowerCase();
    if (!['xlsx', 'xls', 'csv'].includes(ext)) {
        uploadError.value = 'Format file tidak didukung. Harap pilih file .xlsx, .xls, atau .csv.';
        file.value = null;
        fileName.value = '';
        fileSize.value = '';
        return;
    }
    if (f.size > 50 * 1024 * 1024) {
        uploadError.value = 'Ukuran file melebihi batas maksimal 50 MB.';
        file.value = null;
        return;
    }
    uploadError.value = '';
    file.value = f;
    fileName.value = f.name;
    fileSize.value = formatSize(f.size);
}
function removeFile() {
    file.value = null;
    fileName.value = '';
    fileSize.value = '';
    uploadError.value = '';
}

// Upload & Import Action
async function processImport() {
    if (!file.value) return;

    isImporting.value = true;
    importStatus.value = { status: 'uploading' };
    uploadError.value = '';

    try {
        const formData = new FormData();
        formData.append('file', file.value);
        formData.append('jenis', isHabisPakai.value ? 'habis-pakai' : 'modal');
        formData.append('default_values', JSON.stringify({ jenis_aset: isHabisPakai.value ? 'Barang Habis Pakai' : 'Modal' }));
        
        // Using axios to match the controller's JSON response
        const { data } = await axios.post(`/inventaris/import?jenis=${isHabisPakai.value ? 'habis-pakai' : 'modal'}`, formData, {
            headers: { 'Content-Type': 'multipart/form-data' }
        });

        if (data.success && data.importLogId) {
            activeLogId.value = data.importLogId;
            startPolling();
        } else {
            throw new Error(data.message || 'Gagal memulai proses import.');
        }
    } catch (err) {
        uploadError.value = err.response?.data?.message || err.message || 'Terjadi kesalahan sistem.';
        isImporting.value = false;
        importStatus.value = null;
    }
}

// Polling
function startPolling() {
    importStatus.value = { status: 'pending', total_rows: 0, success_rows: 0, failed_rows: 0 };
    pollTimer = setInterval(async () => {
        try {
            const { data } = await axios.get(`/inventaris/import/status/${activeLogId.value}`);
            importStatus.value = data;

            if (['completed', 'failed', 'partial'].includes(data.status)) {
                clearInterval(pollTimer);
                isImporting.value = false;
            }
        } catch (error) {
            console.error('Polling error', error);
        }
    }, 1500);
}

function resetAll() {
    removeFile();
    isImporting.value = false;
    importStatus.value = null;
    activeLogId.value = null;
    if (pollTimer) clearInterval(pollTimer);
}

onUnmounted(() => {
    if (pollTimer) clearInterval(pollTimer);
});
</script>

<template>
    <Head :title="pageTitle" />

    <AuthenticatedLayout>
        <!-- Header -->
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:28px;">
            <div style="display:flex;align-items:center;gap:16px;">
                <Link
                    :href="backUrl"
                    style="width:46px;height:46px;display:flex;align-items:center;justify-content:center;border-radius:14px;background:#fff;border:1.5px solid #e2e8f0;color:#475569;cursor:pointer;transition:all 0.2s;box-shadow:0 1px 3px rgba(0,0,0,0.02);"
                    @mouseover="$event.currentTarget.style.borderColor='#cbd5e1'; $event.currentTarget.style.color='#0f172a'"
                    @mouseleave="$event.currentTarget.style.borderColor='#e2e8f0'; $event.currentTarget.style.color='#475569'"
                    title="Kembali"
                >
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
                </Link>
                <div>
                    <h1 style="font-size:22px;font-weight:800;color:#0f172a;letter-spacing:-0.3px;margin:0 0 6px;">{{ pageTitle }}</h1>
                    <p style="font-size:13px;color:#64748b;margin:0;">{{ pageSubtitle }}</p>
                </div>
            </div>

            <div style="display:flex;align-items:center;gap:12px;">
                <!-- Template khusus Aset Modal -->
                <a
                    v-if="!isHabisPakai"
                    href="/inventaris/import/template?type=modal"
                    style="display:inline-flex;align-items:center;gap:8px;padding:10px 18px;border-radius:10px;background:#fff;border:1.5px solid #cbd5e1;font-size:13px;font-weight:700;color:#334155;text-decoration:none;box-shadow:0 1px 3px rgba(0,0,0,0.05);transition:all 0.15s;"
                    @mouseover="$event.currentTarget.style.borderColor='#0ea5e9'; $event.currentTarget.style.color='#0284c7'"
                    @mouseleave="$event.currentTarget.style.borderColor='#cbd5e1'; $event.currentTarget.style.color='#334155'"
                >
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="#0ea5e9" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                    Template Aset Modal
                </a>

                <!-- Template khusus Barang Habis Pakai -->
                <a
                    v-else
                    href="/inventaris/import/template?type=habis-pakai"
                    style="display:inline-flex;align-items:center;gap:8px;padding:10px 18px;border-radius:10px;background:#fff;border:1.5px solid #cbd5e1;font-size:13px;font-weight:700;color:#334155;text-decoration:none;box-shadow:0 1px 3px rgba(0,0,0,0.05);transition:all 0.15s;"
                    @mouseover="$event.currentTarget.style.borderColor='#f59e0b'; $event.currentTarget.style.color='#d97706'"
                    @mouseleave="$event.currentTarget.style.borderColor='#cbd5e1'; $event.currentTarget.style.color='#334155'"
                >
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="#f59e0b" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                    Template Habis Pakai
                </a>
            </div>
        </div>

        <div style="display:grid;grid-template-columns:1fr 340px;gap:20px;align-items:start;">

            <!-- MAIN WORK AREA -->
            <div style="display:flex;flex-direction:column;gap:20px;">

                <!-- UPLOAD SECTION -->
                <div v-if="!importStatus || importStatus.status === 'uploading'" style="background:#fff;border-radius:16px;border:1px solid #e8ecf0;padding:26px;box-shadow:0 1px 4px rgba(0,0,0,0.04);">
                    <div style="margin-bottom:18px;">
                        <h3 style="font-size:16px;font-weight:700;color:#0f172a;margin:0 0 4px;">Unggah Berkas Excel Anda</h3>
                        <p style="font-size:12px;color:#64748b;margin:0;">Berkas harus mengikuti format template standar yang telah disediakan.</p>
                    </div>

                    <div
                        @dragover.prevent="isDragging = true"
                        @dragleave.prevent="isDragging = false"
                        @drop.prevent="handleDrop"
                        style="border:2px dashed;border-radius:14px;padding:42px 24px;text-align:center;transition:all 0.15s;cursor:pointer;"
                        :style="isDragging ? 'border-color:#499a13;background:#f3fbee;' : (file ? 'border-color:#16a34a;background:#f0fdf4;' : 'border-color:#cbd5e1;background:#f8fafc;')"
                        @click="!isImporting && $refs.fileInput.click()"
                    >
                        <input
                            type="file"
                            ref="fileInput"
                            accept=".xlsx,.xls,.csv"
                            @change="handleFileSelect"
                            style="display:none;"
                        />

                        <div style="width:58px;height:58px;border-radius:16px;margin:0 auto 16px;display:flex;align-items:center;justify-content:center;"
                            :style="file ? 'background:#dcfce7;color:#16a34a;' : 'background:#e2e8f0;color:#64748b;'">
                            <svg v-if="!file" xmlns="http://www.w3.org/2000/svg" width="28" height="28" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"/></svg>
                            <svg v-else xmlns="http://www.w3.org/2000/svg" width="28" height="28" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        </div>

                        <div v-if="!file">
                            <h4 style="font-size:15px;font-weight:700;color:#0f172a;margin:0 0 6px;">Tarik & lepaskan file Excel atau CSV ke sini</h4>
                            <p style="font-size:12px;color:#64748b;margin:0;">Mendukung format .XLSX, .XLS, atau .CSV (Maksimal 50 MB)</p>
                        </div>
                        <div v-else>
                            <h4 style="font-size:15px;font-weight:700;color:#16a34a;margin:0 0 6px;">File siap diunggah</h4>
                            <p style="font-size:13px;color:#334155;margin:0;font-weight:600;">{{ fileName }} <span style="color:#94a3b8;font-weight:500;">({{ fileSize }})</span></p>
                        </div>
                    </div>

                    <!-- Upload Error -->
                    <div v-if="uploadError" style="margin-top:16px;padding:12px 16px;background:#fef2f2;border:1px solid #fecaca;border-radius:10px;display:flex;align-items:flex-start;gap:12px;">
                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="#dc2626" stroke-width="2" style="flex-shrink:0;margin-top:1px;"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                        <div>
                            <p style="font-size:13px;font-weight:600;color:#991b1b;margin:0 0 2px;">Gagal mengunggah file</p>
                            <p style="font-size:12px;color:#b91c1c;margin:0;">{{ uploadError }}</p>
                        </div>
                    </div>

                    <!-- Actions -->
                    <div v-if="file" style="margin-top:20px;display:flex;justify-content:flex-end;gap:12px;">
                        <button
                            @click="removeFile"
                            :disabled="isImporting"
                            style="padding:10px 18px;border-radius:10px;background:#fff;border:1.5px solid #cbd5e1;font-size:13px;font-weight:700;color:#475569;cursor:pointer;"
                        >
                            Batal
                        </button>
                        <button
                            @click="processImport"
                            :disabled="isImporting"
                            style="display:inline-flex;align-items:center;gap:8px;padding:10px 24px;border-radius:10px;background:#499a13;border:none;font-size:13px;font-weight:700;color:#fff;cursor:pointer;box-shadow:0 2px 6px rgba(73,154,19,0.3);"
                        >
                            <span v-if="isImporting" class="spinner" style="width:16px;height:16px;border:2px solid rgba(255,255,255,0.4);border-top-color:#fff;border-radius:50%;animation:spin 0.8s linear infinite;"></span>
                            <span v-else>Import Sekarang →</span>
                        </button>
                    </div>
                </div>

                <!-- PROGRESS & RESULT SECTION -->
                <div v-if="importStatus && importStatus.status !== 'uploading'" style="background:#fff;border-radius:16px;border:1px solid #e8ecf0;padding:26px;box-shadow:0 1px 4px rgba(0,0,0,0.04);">
                    <div style="text-align:center;margin-bottom:24px;">
                        
                        <div v-if="['pending', 'processing'].includes(importStatus.status)">
                            <div style="width:64px;height:64px;background:#f0fdf4;border-radius:50%;display:flex;align-items:center;justify-content:center;margin:0 auto 16px;">
                                <div class="spinner" style="width:32px;height:32px;border:3px solid #dcfce7;border-top-color:#16a34a;border-radius:50%;animation:spin 1s linear infinite;"></div>
                            </div>
                            <h3 style="font-size:18px;font-weight:800;color:#0f172a;margin:0 0 6px;">Sedang Memproses Data...</h3>
                            <p style="font-size:13px;color:#64748b;margin:0;">Sistem sedang membaca dan menyimpan data Anda. Jangan tutup halaman ini.</p>
                        </div>
                        
                        <div v-else-if="importStatus.status === 'completed'">
                            <div style="width:64px;height:64px;background:#dcfce7;border-radius:50%;display:flex;align-items:center;justify-content:center;margin:0 auto 16px;">
                                <svg xmlns="http://www.w3.org/2000/svg" width="36" height="36" fill="none" viewBox="0 0 24 24" stroke="#16a34a" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                            </div>
                            <h3 style="font-size:18px;font-weight:800;color:#16a34a;margin:0 0 6px;">Import Berhasil Diselesaikan!</h3>
                            <p style="font-size:13px;color:#64748b;margin:0;">Seluruh data aset berhasil masuk ke dalam database MALEO.</p>
                        </div>

                        <div v-else-if="importStatus.status === 'partial'">
                            <div style="width:64px;height:64px;background:#fef3c7;border-radius:50%;display:flex;align-items:center;justify-content:center;margin:0 auto 16px;">
                                <svg xmlns="http://www.w3.org/2000/svg" width="36" height="36" fill="none" viewBox="0 0 24 24" stroke="#d97706" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                            </div>
                            <h3 style="font-size:18px;font-weight:800;color:#d97706;margin:0 0 6px;">Import Selesai dengan Beberapa Kendala</h3>
                            <p style="font-size:13px;color:#64748b;margin:0;">Sebagian data gagal dimasukkan. Unduh log untuk memperbaiki baris yang error.</p>
                        </div>

                        <div v-else-if="importStatus.status === 'failed'">
                            <div style="width:64px;height:64px;background:#fef2f2;border-radius:50%;display:flex;align-items:center;justify-content:center;margin:0 auto 16px;">
                                <svg xmlns="http://www.w3.org/2000/svg" width="36" height="36" fill="none" viewBox="0 0 24 24" stroke="#dc2626" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                            </div>
                            <h3 style="font-size:18px;font-weight:800;color:#dc2626;margin:0 0 6px;">Proses Import Gagal Total</h3>
                            <p style="font-size:13px;color:#64748b;margin:0;">Terjadi kesalahan sistem atau format berkas benar-benar rusak.</p>
                        </div>

                    </div>

                    <!-- Progress Stats -->
                    <div style="display:flex;gap:12px;margin-bottom:24px;">
                        <div style="flex:1;background:#f8fafc;border-radius:12px;padding:16px;text-align:center;border:1px solid #e2e8f0;">
                            <p style="font-size:11px;font-weight:700;color:#64748b;text-transform:uppercase;letter-spacing:0.5px;margin:0 0 4px;">Total Dibaca</p>
                            <p style="font-size:24px;font-weight:800;color:#0f172a;margin:0;">{{ importStatus.total_rows }}</p>
                        </div>
                        <div style="flex:1;background:#f0fdf4;border-radius:12px;padding:16px;text-align:center;border:1px solid #bbf7d0;">
                            <p style="font-size:11px;font-weight:700;color:#15803d;text-transform:uppercase;letter-spacing:0.5px;margin:0 0 4px;">Berhasil Masuk</p>
                            <p style="font-size:24px;font-weight:800;color:#16a34a;margin:0;">{{ importStatus.success_rows }}</p>
                        </div>
                        <div style="flex:1;background:#fef2f2;border-radius:12px;padding:16px;text-align:center;border:1px solid #fecaca;">
                            <p style="font-size:11px;font-weight:700;color:#b91c1c;text-transform:uppercase;letter-spacing:0.5px;margin:0 0 4px;">Gagal Masuk</p>
                            <p style="font-size:24px;font-weight:800;color:#dc2626;margin:0;">{{ importStatus.failed_rows }}</p>
                        </div>
                    </div>

                    <!-- ProgressBar -->
                    <div style="height:6px;background:#e2e8f0;border-radius:4px;overflow:hidden;margin-bottom:24px;">
                        <div 
                            style="height:100%;background:#499a13;transition:width 0.5s ease-out;"
                            :style="{ width: importStatus.total_rows > 0 ? Math.min(100, Math.round(((importStatus.success_rows + importStatus.failed_rows) / importStatus.total_rows) * 100)) + '%' : '0%' }"
                        ></div>
                    </div>

                    <!-- Actions -->
                    <div v-if="['completed', 'partial', 'failed'].includes(importStatus.status)" style="display:flex;justify-content:center;gap:12px;">
                        <a 
                            v-if="importStatus.failed_rows > 0"
                            :href="`/inventaris/import/log/${activeLogId}`"
                            style="display:inline-flex;align-items:center;gap:8px;padding:12px 20px;border-radius:10px;background:#fff;border:1.5px solid #cbd5e1;font-size:13px;font-weight:700;color:#475569;text-decoration:none;"
                        >
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                            Unduh Log Gagal (.xlsx)
                        </a>
                        
                        <Link
                            :href="backUrl"
                            style="display:inline-flex;align-items:center;gap:8px;padding:12px 20px;border-radius:10px;background:#fff;border:1.5px solid #cbd5e1;font-size:13px;font-weight:700;color:#334155;text-decoration:none;"
                        >
                            Kembali ke Inventaris
                        </Link>

                        <button
                            @click="resetAll"
                            style="display:inline-flex;align-items:center;gap:8px;padding:12px 24px;border-radius:10px;background:#499a13;border:none;font-size:13px;font-weight:700;color:#fff;cursor:pointer;box-shadow:0 2px 6px rgba(73,154,19,0.3);"
                        >
                            Selesai & Import Baru
                        </button>
                    </div>
                </div>

            </div>

            <!-- SIDEBAR INFO -->
            <div style="display:flex;flex-direction:column;gap:16px;">
                <div style="background:#fff;border-radius:16px;border:1px solid #e8ecf0;padding:20px;box-shadow:0 1px 3px rgba(0,0,0,0.03);">
                    <div style="display:flex;align-items:center;gap:10px;margin-bottom:12px;">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="#499a13" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        <h3 style="font-size:14px;font-weight:800;color:#0f172a;margin:0;">Ketentuan Import</h3>
                    </div>
                    <ul style="margin:0;padding:0 0 0 18px;font-size:12.5px;color:#475569;line-height:1.6;display:flex;flex-direction:column;gap:8px;">
                        <li>Gunakan template Excel KIB standar yang telah disediakan.</li>
                        <li>Pastikan kolom <b>Nama Barang</b> selalu diisi (Wajib).</li>
                        <li>Baris yang kosong atau tidak memiliki nama barang akan dilewati.</li>
                        <li>Anda dapat mengunduh log jika ada baris yang gagal di-import.</li>
                    </ul>
                </div>

                <!-- Recent Logs (Optional) -->
                <div v-if="recentLogs && recentLogs.length > 0" style="background:#fff;border-radius:16px;border:1px solid #e8ecf0;padding:20px;box-shadow:0 1px 3px rgba(0,0,0,0.03);">
                    <h3 style="font-size:14px;font-weight:800;color:#0f172a;margin:0 0 12px;">Riwayat Import Terakhir</h3>
                    <div style="display:flex;flex-direction:column;gap:10px;">
                        <div v-for="log in recentLogs" :key="log.id" style="padding:10px;border-radius:10px;background:#f8fafc;border:1px solid #e2e8f0;display:flex;align-items:center;justify-content:space-between;">
                            <div>
                                <p style="font-size:12px;font-weight:700;color:#334155;margin:0 0 2px;">{{ log.file_name }}</p>
                                <p style="font-size:11px;color:#64748b;margin:0;">
                                    <span v-if="log.status === 'completed'" style="color:#16a34a;font-weight:600;">Selesai</span>
                                    <span v-else-if="log.status === 'partial'" style="color:#d97706;font-weight:600;">Parsial</span>
                                    <span v-else-if="log.status === 'failed'" style="color:#dc2626;font-weight:600;">Gagal</span>
                                    <span v-else style="color:#0284c7;font-weight:600;">Diproses</span>
                                    • {{ log.total_rows }} baris
                                </p>
                            </div>
                            <a v-if="log.failed_rows > 0" :href="`/inventaris/import/log/${log.id}`" title="Unduh Log Gagal" style="padding:6px;background:#fff;border:1px solid #cbd5e1;border-radius:6px;color:#475569;">
                                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                            </a>
                        </div>
                    </div>
                </div>
            </div>

        </div>

    </AuthenticatedLayout>
</template>

<style>
    @keyframes spin { 100% { transform:rotate(360deg); } }
</style>

