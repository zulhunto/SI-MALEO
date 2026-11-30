<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, useForm, router } from '@inertiajs/vue3';
import { ref } from 'vue';
import { useToast } from '@/Composables/useToast';

const props = defineProps({
    pengaturan: Object,
    storageStatus: Object,
});

const isFixingStorage = ref(false);
const handleFixStorage = () => {
    isFixingStorage.value = true;
    router.post(route('pengaturan.sistem.fix-storage'), {}, {
        preserveScroll: true,
        onFinish: () => {
            isFixingStorage.value = false;
        }
    });
};

const form = useForm({
    nama_sistem: props.pengaturan?.nama_sistem || 'MALEO',
    deskripsi: props.pengaturan?.deskripsi || 'Sistem Informasi Manajemen Aset, Layanan, dan Evaluasi Operasional',
    logo: null,
    logo_sidebar: null,
});

const logoPreview = ref(props.pengaturan?.logo ? `/storage/${props.pengaturan.logo}` : '/logo aplikasi/MALEO_LOGO_CLEAN.png');
const logoSidebarPreview = ref(props.pengaturan?.logo_sidebar ? `/storage/${props.pengaturan.logo_sidebar}` : '/logo aplikasi/SIDEBAR_LOGO_CROPPED.png');

const handleMainLogoChange = (e) => {
    const file = e.target.files[0];
    if (file) {
        form.logo = file;
        logoPreview.value = URL.createObjectURL(file);
    }
};

const handleSidebarLogoChange = (e) => {
    const file = e.target.files[0];
    if (file) {
        form.logo_sidebar = file;
        logoSidebarPreview.value = URL.createObjectURL(file);
    }
};

const { addToast } = useToast();

const submit = () => {
    form.post(route('pengaturan.sistem.update'), {
        preserveScroll: true,
        onSuccess: () => {
            addToast('Pengaturan sistem dan logo berhasil diperbarui!', 'success');
        }
    });
};
</script>

<template>
    <Head title="Pengaturan Sistem" />
    <AuthenticatedLayout page-title="Pengaturan Sistem">
        <!-- Header -->
        <div class="bg-white dark:bg-[#111827] rounded-2xl p-6 border border-slate-200 dark:border-[#1f293d] shadow-xs mb-6 transition-colors">
            <div class="flex items-center gap-4">
                <div class="w-12 h-12 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 text-[#499a13] flex items-center justify-center shrink-0 border border-emerald-100 dark:border-emerald-800/40">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                </div>
                <div>
                    <h1 class="text-lg font-bold text-slate-800 dark:text-slate-100 mb-0.5">Manajemen Pengaturan Sistem</h1>
                    <p class="text-xs text-slate-500 dark:text-slate-400 m-0">Sesuaikan identitas aplikasi, logo utama, logo sidebar, dan pengaturan global sistem SI MALEO.</p>
                </div>
            </div>
        </div>

        <!-- Form Section -->
        <div class="bg-white dark:bg-[#111827] rounded-2xl border border-slate-200 dark:border-[#1f293d] shadow-xs max-w-4xl transition-colors overflow-hidden">
            <div class="p-5 sm:px-6 border-b border-slate-100 dark:border-[#1f293d] flex items-center justify-between">
                <div>
                    <h2 class="text-sm font-bold text-slate-800 dark:text-slate-100 m-0">Identitas &amp; Logo Aplikasi</h2>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400 m-0 mt-0.5">Atur nama sistem dan unggah 2 jenis logo sesuai dengan peruntukan tampilan.</p>
                </div>
            </div>
            
            <form @submit.prevent="submit" class="p-6 space-y-6">
                <!-- GRID 2 LOGO UPLOAD -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    
                    <!-- 1. LOGO UTAMA (HORIZONTAL) -->
                    <div class="p-5 rounded-2xl bg-slate-50/70 dark:bg-[#162032] border border-slate-200 dark:border-[#1f293d] flex flex-col justify-between">
                        <div>
                            <div class="mb-2">
                                <h3 class="text-xs font-bold text-slate-800 dark:text-slate-200 uppercase tracking-wider">1. Logo Utama (Horizontal)</h3>
                            </div>
                            <p class="text-[11px] text-slate-500 dark:text-slate-400 mb-3.5 leading-relaxed">
                                Digunakan pada <strong>Navbar Publik</strong>, halaman <strong>Login</strong>, <strong>Pendaftaran</strong>, <strong>Lupa Sandi</strong>, dan <strong>Beranda</strong>.
                            </p>

                            <!-- Preview Box Horizontal -->
                            <div class="h-24 w-full rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-[#0f172a] p-3 flex items-center justify-center mb-3 overflow-hidden shadow-inner">
                                <img 
                                    v-if="logoPreview" 
                                    :src="logoPreview" 
                                    alt="Preview Logo Utama" 
                                    class="max-h-full max-w-full object-contain"
                                />
                                <span v-else class="text-xs text-slate-400">Belum ada logo</span>
                            </div>
                        </div>

                        <!-- Upload Box -->
                        <div class="relative border-2 border-dashed border-slate-300 dark:border-slate-700 hover:border-[#499a13] dark:hover:border-[#499a13] rounded-xl p-3 text-center transition-colors bg-white dark:bg-[#0f172a] cursor-pointer">
                            <input 
                                type="file" 
                                accept="image/png, image/jpeg, image/jpg, image/webp" 
                                @change="handleMainLogoChange" 
                                class="absolute inset-0 w-full h-full opacity-0 cursor-pointer z-10" 
                            />
                            <div class="flex items-center justify-center gap-2 text-xs text-slate-600 dark:text-slate-300">
                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" class="text-slate-400"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
                                <span class="font-semibold text-[11px]">Pilih Logo Utama Baru</span>
                            </div>
                            <p class="text-[10px] text-slate-400 dark:text-slate-500 m-0 mt-0.5">PNG, JPG, atau WEBP (Maks. 2MB)</p>
                        </div>
                    </div>

                    <!-- 2. LOGO KHUSUS SIDEBAR & FAVICON (PERSEGI/ICON) -->
                    <div class="p-5 rounded-2xl bg-slate-50/70 dark:bg-[#162032] border border-slate-200 dark:border-[#1f293d] flex flex-col justify-between">
                        <div>
                            <div class="mb-2">
                                <h3 class="text-xs font-bold text-slate-800 dark:text-slate-200 uppercase tracking-wider">2. Logo Sidebar &amp; Favicon</h3>
                            </div>
                            <p class="text-[11px] text-slate-500 dark:text-slate-400 mb-3.5 leading-relaxed">
                                Digunakan khusus pada <strong>Sidebar Navigasi Samping</strong> (mode buka &amp; ciut) serta <strong>Favicon Tab Peramban</strong>.
                            </p>

                            <!-- Preview Box Square -->
                            <div class="h-24 w-full rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-[#0f172a] p-3 flex items-center justify-center mb-3 overflow-hidden shadow-inner">
                                <div class="w-16 h-16 rounded-xl bg-slate-100 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 flex items-center justify-center p-1.5 shadow-xs">
                                    <img 
                                        v-if="logoSidebarPreview" 
                                        :src="logoSidebarPreview" 
                                        alt="Preview Logo Sidebar" 
                                        class="max-h-full max-w-full object-contain"
                                    />
                                    <span v-else class="text-[10px] text-slate-400">Kosong</span>
                                </div>
                            </div>
                        </div>

                        <!-- Upload Box -->
                        <div class="relative border-2 border-dashed border-slate-300 dark:border-slate-700 hover:border-blue-500 dark:hover:border-blue-500 rounded-xl p-3 text-center transition-colors bg-white dark:bg-[#0f172a] cursor-pointer">
                            <input 
                                type="file" 
                                accept="image/png, image/jpeg, image/jpg, image/webp" 
                                @change="handleSidebarLogoChange" 
                                class="absolute inset-0 w-full h-full opacity-0 cursor-pointer z-10" 
                            />
                            <div class="flex items-center justify-center gap-2 text-xs text-slate-600 dark:text-slate-300">
                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" class="text-slate-400"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
                                <span class="font-semibold text-[11px]">Pilih Logo Sidebar / Favicon</span>
                            </div>
                            <p class="text-[10px] text-slate-400 dark:text-slate-500 m-0 mt-0.5">PNG, JPG, atau WEBP (Maks. 2MB)</p>
                        </div>
                    </div>

                </div>

                <!-- FORM INPUTS (NAMA SISTEM & DESKRIPSI) -->
                <div class="space-y-4 pt-2">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5 uppercase tracking-wider">
                            Nama Sistem
                        </label>
                        <input 
                            type="text" 
                            v-model="form.nama_sistem" 
                            placeholder="Contoh: SI MALEO" 
                            class="w-full px-4 py-2.5 rounded-xl border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] text-slate-900 dark:text-slate-100 text-sm outline-none focus:border-[#499a13] focus:ring-2 focus:ring-[#499a13]/20 transition-all font-medium" 
                        />
                    </div>
                    
                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5 uppercase tracking-wider">
                            Singkatan / Deskripsi Sistem
                        </label>
                        <input 
                            type="text" 
                            v-model="form.deskripsi" 
                            placeholder="Masukkan deskripsi panjang sistem..." 
                            class="w-full px-4 py-2.5 rounded-xl border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] text-slate-900 dark:text-slate-100 text-sm outline-none focus:border-[#499a13] focus:ring-2 focus:ring-[#499a13]/20 transition-all" 
                        />
                        <p class="text-[11px] text-slate-400 dark:text-slate-500 mt-1.5 mb-0">
                            Deskripsi ini akan dimunculkan sebagai sub-judul atau teks keterangan di bawah judul sistem.
                        </p>
                    </div>
                </div>

                <!-- ACTION BUTTONS -->
                <div class="pt-5 border-t border-slate-100 dark:border-[#1f293d] flex items-center justify-end gap-3">
                    <Link 
                        href="/dashboard"
                        class="px-5 py-2.5 rounded-xl border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] text-slate-700 dark:text-slate-300 text-xs font-semibold hover:bg-slate-50 dark:hover:bg-[#1f293d] transition-all cursor-pointer"
                    >
                        Batal
                    </Link>
                    <button 
                        type="submit" 
                        :disabled="form.processing"
                        class="px-6 py-2.5 rounded-xl bg-[#499a13] hover:bg-[#3d8210] active:scale-[0.99] text-white font-bold text-xs shadow-md transition-all cursor-pointer disabled:opacity-60 disabled:cursor-not-allowed flex items-center gap-2 border-0"
                    >
                        <svg v-if="form.processing" class="w-4 h-4 animate-spin text-white" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path></svg>
                        <span>{{ form.processing ? 'Menyimpan Pengaturan...' : 'Simpan Pengaturan Sistem' }}</span>
                    </button>
                </div>
            </form>
        </div>

        <!-- Section Diagnosa & Perbaikan Storage Server -->
        <div v-if="storageStatus" class="bg-white dark:bg-[#111827] rounded-2xl border border-slate-200 dark:border-[#1f293d] shadow-xs max-w-4xl transition-colors overflow-hidden mt-6">
            <div class="p-5 sm:px-6 border-b border-slate-100 dark:border-[#1f293d] flex items-center justify-between flex-wrap gap-3">
                <div>
                    <h2 class="text-sm font-bold text-slate-800 dark:text-slate-100 m-0">Diagnosa &amp; Pemeliharaan Storage Server</h2>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400 m-0 mt-0.5">
                        Status folder penyimpanan foto/berkas dan symlink storage di server.
                    </p>
                </div>
                <button 
                    type="button"
                    @click="handleFixStorage"
                    :disabled="isFixingStorage"
                    class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-900 text-white text-xs font-bold transition-all shadow-xs disabled:opacity-50 cursor-pointer"
                >
                    <svg v-if="isFixingStorage" class="w-3.5 h-3.5 animate-spin text-white" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path></svg>
                    <span>{{ isFixingStorage ? 'Memperbaiki...' : 'Periksa & Perbaiki Storage' }}</span>
                </button>
            </div>

            <div class="p-6">
                <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-4 text-xs">
                    <!-- Status Izin Tulis -->
                    <div class="p-4 rounded-xl border border-slate-100 dark:border-[#1f293d] bg-slate-50/60 dark:bg-[#162032]/40">
                        <span class="text-slate-400 dark:text-slate-500 block mb-1">Izin Tulis Storage</span>
                        <div class="flex items-center gap-1.5 mt-0.5">
                            <span class="w-2 h-2 rounded-full" :class="storageStatus.writable ? 'bg-emerald-500' : 'bg-rose-500'"></span>
                            <span class="font-bold text-[13px]" :class="storageStatus.writable ? 'text-emerald-700 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400'">
                                {{ storageStatus.writable ? 'Writable (Aman)' : 'Terkunci (Read-only)' }}
                            </span>
                        </div>
                    </div>

                    <!-- Status Symlink -->
                    <div class="p-4 rounded-xl border border-slate-100 dark:border-[#1f293d] bg-slate-50/60 dark:bg-[#162032]/40">
                        <span class="text-slate-400 dark:text-slate-500 block mb-1">Symlink (public/storage)</span>
                        <div class="flex items-center gap-1.5 mt-0.5">
                            <span class="w-2 h-2 rounded-full" :class="storageStatus.symlink_exists ? 'bg-emerald-500' : 'bg-amber-500'"></span>
                            <span class="font-bold text-[13px]" :class="storageStatus.symlink_exists ? 'text-emerald-700 dark:text-emerald-400' : 'text-amber-600 dark:text-amber-400'">
                                {{ storageStatus.symlink_exists ? 'Terpasang' : 'Belum Terpasang' }}
                            </span>
                        </div>
                    </div>

                    <!-- Batas PHP Upload -->
                    <div class="p-4 rounded-xl border border-slate-100 dark:border-[#1f293d] bg-slate-50/60 dark:bg-[#162032]/40">
                        <span class="text-slate-400 dark:text-slate-500 block mb-1">upload_max_filesize</span>
                        <span class="font-mono font-bold text-slate-800 dark:text-slate-200 text-[13px] block mt-0.5">
                            {{ storageStatus.upload_max_filesize || '-' }}
                        </span>
                    </div>

                    <!-- Batas POST PHP -->
                    <div class="p-4 rounded-xl border border-slate-100 dark:border-[#1f293d] bg-slate-50/60 dark:bg-[#162032]/40">
                        <span class="text-slate-400 dark:text-slate-500 block mb-1">post_max_size</span>
                        <span class="font-mono font-bold text-slate-800 dark:text-slate-200 text-[13px] block mt-0.5">
                            {{ storageStatus.post_max_size || '-' }}
                        </span>
                    </div>
                </div>

                <div v-if="!storageStatus.writable" class="mt-4 p-3.5 rounded-xl bg-rose-50 dark:bg-rose-950/30 border border-rose-200 dark:border-rose-900/40 text-xs text-rose-800 dark:text-rose-300">
                    <strong>Perhatian:</strong> Folder storage tidak dapat ditulis oleh web server. Mohon jalankan di terminal server:
                    <code class="block mt-1 p-2 bg-white dark:bg-black/40 rounded font-mono text-[11px] select-all">sudo chown -R www-data:www-data storage bootstrap/cache &amp;&amp; sudo chmod -R 775 storage bootstrap/cache</code>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
