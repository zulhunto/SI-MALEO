<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import SearchableSelect from '@/Components/SearchableSelect.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { computed, watch, ref } from 'vue';
import { compressImage } from '@/Utils/imageCompressor';
import { useToast } from '@/Composables/useToast';
import { 
    ArrowLeft, 
    Save, 
    Building2, 
    Users, 
    Layers, 
    Camera, 
    Upload, 
    X, 
    Info, 
    Check,
    Image as ImageIcon
} from 'lucide-vue-next';

const { addToast } = useToast();

const props = defineProps({
    programKeahliansProp: { type: Array, default: () => [] },
    gurusProp: { type: Array, default: () => [] },
});

const form = useForm({
    jenis_ruangan:       '',
    nama:                '',
    program_keahlian_id: '',
    guru_id:             '',
    kapasitas:           '',
    lantai:              '',
    fasilitas:           [], // Dikosongkan sesuai permintaan (fasilitas dihilangkan)
    foto:                null,
});

const previewFoto = ref(null);
const fileName = ref('');
const isCompressing = ref(false);
const fileInputRef = ref(null);

async function handleFileChange(e) {
    const file = e.target.files[0];
    if (file) {
        isCompressing.value = true;
        try {
            const result = await compressImage(file, { targetSizeKB: 200 });
            form.foto = result.file;
            previewFoto.value = result.preview;
            fileName.value = file.name;
        } catch (err) {
            addToast('Gagal mengompresi foto: ' + err.message, 'error');
            e.target.value = '';
            form.foto = null;
            previewFoto.value = null;
            fileName.value = '';
        } finally {
            isCompressing.value = false;
        }
    } else {
        removeFoto();
    }
}

function removeFoto() {
    form.foto = null;
    previewFoto.value = null;
    fileName.value = '';
    if (fileInputRef.value) {
        fileInputRef.value.value = '';
    }
}

const lantaiList = ['Lantai 1', 'Lantai 2'];

const belongsToProgramKeahlian = computed(() => {
    const jenis = form.jenis_ruangan;
    return jenis === 'Kelas' || jenis === 'Lab' || jenis === 'Bengkel';
});

watch(belongsToProgramKeahlian, (newVal) => {
    if (!newVal) {
        form.program_keahlian_id = '';
        form.guru_id = '';
    }
});

function handleSubmit() {
    form.post('/ruangan', {
        onError: (errors) => {
            const firstErr = Object.values(errors)[0] || 'Gagal menyimpan ruangan. Periksa kembali isian form.';
            addToast(firstErr, 'error');
        }
    });
}
</script>

<template>
    <Head title="Tambah Ruangan" />
    <AuthenticatedLayout page-title="Tambah Ruangan">

        <div class="max-w-4xl mx-auto space-y-6">

            <!-- Header Navigasi -->
            <div class="flex items-center gap-3">
                <Link href="/ruangan" 
                    class="w-9 h-9 rounded-xl border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] hover:bg-slate-50 dark:hover:bg-[#1f293d] flex items-center justify-center text-slate-600 dark:text-slate-300 no-underline transition-colors shadow-2xs shrink-0 cursor-pointer"
                    title="Kembali ke Daftar Ruangan">
                    <ArrowLeft class="w-4 h-4" />
                </Link>
                <div>
                    <h2 class="text-lg sm:text-xl font-extrabold text-slate-900 dark:text-slate-100 m-0">
                        Tambah Ruangan Baru
                    </h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5 mb-0">
                        Daftarkan ruangan atau lokasi baru ke dalam sistem inventaris SI MALEO
                    </p>
                </div>
            </div>

            <!-- Form Utama (Clean, Single-Column Sesuai Standar SI MALEO) -->
            <form @submit.prevent="handleSubmit" class="space-y-6">
                
                <div class="bg-white dark:bg-[#111827] rounded-2xl border border-slate-200 dark:border-[#1f293d] p-6 sm:p-7 shadow-xs space-y-6 transition-colors">
                    
                    <!-- Section Header -->
                    <div class="flex items-center gap-3 pb-4 border-b border-slate-100 dark:border-[#1f293d]">
                        <div class="w-9 h-9 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-100 dark:border-emerald-800/40 flex items-center justify-center text-[#499a13] shrink-0">
                            <Building2 class="w-4 h-4" />
                        </div>
                        <div>
                            <h3 class="text-sm font-bold text-slate-800 dark:text-slate-200 m-0">Informasi Ruangan</h3>
                            <p class="text-xs text-slate-400 dark:text-slate-500 m-0">Data identitas, peruntukan, dan kapasitas fisik ruangan</p>
                        </div>
                    </div>

                    <!-- Grid Form Fields -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                        
                        <!-- Jenis Ruangan -->
                        <div class="md:col-span-2">
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-2">
                                Jenis Ruangan <span class="text-rose-500">*</span>
                            </label>
                            <select v-model="form.jenis_ruangan" required
                                class="w-full py-2.5 px-3.5 rounded-xl border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] text-xs text-slate-800 dark:text-slate-100 outline-none focus:border-[#499a13] dark:focus:border-[#499a13] focus:ring-1 focus:ring-[#499a13] transition-colors cursor-pointer"
                                :class="{'border-rose-400 dark:border-rose-500': form.errors.jenis_ruangan}">
                                <option value="" disabled>Pilih Jenis Ruangan</option>
                                <option value="Kelas">Kelas</option>
                                <option value="Lab">Lab (Laboratorium)</option>
                                <option value="Bengkel">Bengkel / Ruang Praktek</option>
                                <option value="Umum">Umum / Lainnya (Ruang Guru, Ruang Rapat, TU, Perpustakaan, dll)</option>
                            </select>
                            <p v-if="form.errors.jenis_ruangan" class="text-xs text-rose-500 mt-1.5">{{ form.errors.jenis_ruangan }}</p>
                        </div>

                        <!-- Nama Ruangan -->
                        <div class="md:col-span-2">
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-2">
                                Nama Ruangan <span class="text-rose-500">*</span>
                            </label>
                            <input v-model="form.nama" type="text" placeholder="Contoh: Lab Komputer 1, Ruang Guru, Kelas X RPL 1" required
                                class="w-full py-2.5 px-3.5 rounded-xl border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] text-xs text-slate-800 dark:text-slate-100 outline-none focus:border-[#499a13] dark:focus:border-[#499a13] focus:ring-1 focus:ring-[#499a13] transition-colors placeholder:text-slate-400"
                                :class="{'border-rose-400 dark:border-rose-500': form.errors.nama}" />
                            <p v-if="form.errors.nama" class="text-xs text-rose-500 mt-1.5">{{ form.errors.nama }}</p>
                        </div>

                        <!-- Program Keahlian (Kondisional: Kelas/Lab/Bengkel) -->
                        <div v-if="belongsToProgramKeahlian">
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-2">
                                Program Keahlian <span class="text-rose-500">*</span>
                            </label>
                            <SearchableSelect
                                v-model="form.program_keahlian_id"
                                :options="programKeahliansProp"
                                label-key="nama_program_keahlian"
                                value-key="id"
                                placeholder="Pilih program keahlian..."
                                search-placeholder="Ketik nama program keahlian..."
                                :error="form.errors.program_keahlian_id"
                            />
                            <p v-if="form.errors.program_keahlian_id" class="text-xs text-rose-500 mt-1.5">{{ form.errors.program_keahlian_id }}</p>
                        </div>

                        <!-- Penanggung Jawab / Guru (Kondisional) -->
                        <div v-if="belongsToProgramKeahlian">
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-2">
                                Penanggung Jawab (Guru / Pembina)
                            </label>
                            <SearchableSelect
                                v-model="form.guru_id"
                                :options="gurusProp"
                                label-key="nama"
                                value-key="id"
                                placeholder="Pilih penanggung jawab ruangan..."
                                search-placeholder="Ketik nama guru..."
                                :error="form.errors.guru_id"
                            />
                            <p v-if="form.errors.guru_id" class="text-xs text-rose-500 mt-1.5">{{ form.errors.guru_id }}</p>
                        </div>

                        <!-- Kapasitas Ruangan -->
                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-2">
                                Kapasitas Ruangan <span class="text-slate-400 font-normal">(Orang)</span>
                            </label>
                            <input v-model="form.kapasitas" type="number" min="1" placeholder="Contoh: 36"
                                class="w-full py-2.5 px-3.5 rounded-xl border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] text-xs text-slate-800 dark:text-slate-100 outline-none focus:border-[#499a13] dark:focus:border-[#499a13] focus:ring-1 focus:ring-[#499a13] transition-colors placeholder:text-slate-400"
                                :class="{'border-rose-400 dark:border-rose-500': form.errors.kapasitas}" />
                            <p v-if="form.errors.kapasitas" class="text-xs text-rose-500 mt-1.5">{{ form.errors.kapasitas }}</p>
                        </div>

                        <!-- Lantai -->
                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-2">
                                Lantai / Tingkat
                            </label>
                            <select v-model="form.lantai"
                                class="w-full py-2.5 px-3.5 rounded-xl border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] text-xs text-slate-800 dark:text-slate-100 outline-none focus:border-[#499a13] dark:focus:border-[#499a13] focus:ring-1 focus:ring-[#499a13] transition-colors cursor-pointer">
                                <option value="">Pilih Lantai</option>
                                <option v-for="l in lantaiList" :key="l" :value="l">{{ l }}</option>
                            </select>
                            <p v-if="form.errors.lantai" class="text-xs text-rose-500 mt-1.5">{{ form.errors.lantai }}</p>
                        </div>

                        <!-- Foto Ruangan (Upload & Kompresi Otomatis) -->
                        <div class="md:col-span-2 pt-2 border-t border-slate-100 dark:border-[#1f293d]">
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">
                                Foto Ruangan <span class="text-slate-400 font-normal">(Opsional &bull; Otomatis dikompres ke ~200KB)</span>
                            </label>
                            
                            <div class="flex items-center gap-4 p-3.5 rounded-xl border border-slate-200 dark:border-[#1f293d] bg-slate-50/50 dark:bg-[#162032]/40">
                                <!-- Thumbnail Preview -->
                                <div class="w-16 h-16 rounded-xl overflow-hidden bg-slate-100 dark:bg-slate-800 border border-slate-200 dark:border-[#1f293d] flex items-center justify-center shrink-0">
                                    <img v-if="previewFoto" :src="previewFoto" alt="Preview Ruangan" class="w-full h-full object-cover" />
                                    <ImageIcon v-else class="w-6 h-6 text-slate-400" />
                                </div>

                                <!-- Konten Upload -->
                                <div class="flex-1 min-w-0">
                                    <div v-if="isCompressing" class="flex items-center gap-2 text-xs text-emerald-600 dark:text-emerald-400 font-medium">
                                        <div class="w-4 h-4 border-2 border-emerald-600 border-t-transparent rounded-full animate-spin"></div>
                                        <span>Mengompresi foto ruangan...</span>
                                    </div>

                                    <div v-else-if="fileName" class="flex items-center justify-between gap-2">
                                        <div class="min-w-0">
                                            <p class="text-xs font-bold text-slate-800 dark:text-slate-200 truncate m-0">{{ fileName }}</p>
                                            <span class="text-[11px] text-emerald-600 dark:text-emerald-400 font-semibold block mt-0.5">
                                                Foto terkompresi (~200 KB) & siap diunggah
                                            </span>
                                        </div>
                                        <button type="button" @click="removeFoto" 
                                            class="p-1.5 rounded-lg text-rose-500 hover:bg-rose-50 dark:hover:bg-rose-950/40 transition-colors cursor-pointer"
                                            title="Hapus foto">
                                            <X class="w-4 h-4" />
                                        </button>
                                    </div>

                                    <div v-else class="flex items-center gap-3">
                                        <input ref="fileInputRef" type="file" @change="handleFileChange" accept="image/jpeg,image/png,image/jpg" class="hidden" id="ruangan-foto-input" />
                                        <label for="ruangan-foto-input" 
                                            class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] hover:bg-slate-50 dark:hover:bg-[#1e293b] text-slate-700 dark:text-slate-200 text-xs font-semibold cursor-pointer transition-colors shadow-2xs">
                                            <Upload class="w-3.5 h-3.5 text-slate-500" />
                                            <span>Pilih Foto</span>
                                        </label>
                                        <span class="text-xs text-slate-400">JPG, PNG atau JPEG (Maks. 200KB setelah kompres)</span>
                                    </div>
                                </div>
                            </div>
                            <p v-if="form.errors.foto" class="text-xs text-rose-500 mt-1.5">{{ form.errors.foto }}</p>
                        </div>

                    </div>

                </div>

                <!-- Footer Aksi (Clean & Terpadu Standar SI MALEO) -->
                <div class="p-4 sm:p-5 bg-white dark:bg-[#111827] rounded-2xl border border-slate-200 dark:border-[#1f293d] shadow-xs flex items-center justify-between gap-4 flex-wrap transition-colors">
                    <div class="flex items-center gap-2.5 text-xs text-slate-500 dark:text-slate-400">
                        <div class="w-8 h-8 rounded-lg bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-100 dark:border-emerald-800/40 flex items-center justify-center shrink-0">
                            <Info class="w-4 h-4 text-[#499a13]" />
                        </div>
                        <span>Kode ruangan unik akan digenerate otomatis oleh sistem saat disimpan.</span>
                    </div>
                    <div class="flex items-center gap-3 ml-auto">
                        <Link href="/ruangan"
                            class="px-5 py-2.5 rounded-xl border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] text-slate-700 dark:text-slate-300 text-xs font-bold hover:bg-slate-50 dark:hover:bg-[#1e293b] transition-colors no-underline">
                            Batal
                        </Link>
                        <button type="submit" :disabled="form.processing"
                            class="px-6 py-2.5 rounded-xl text-white text-xs font-bold shadow-md transition-colors cursor-pointer flex items-center gap-2 bg-[#499a13] hover:bg-[#3d8210] shadow-emerald-900/10 disabled:opacity-50">
                            <Save class="w-3.5 h-3.5" v-if="!form.processing" />
                            <span>{{ form.processing ? 'Menyimpan...' : 'Simpan Ruangan' }}</span>
                        </button>
                    </div>
                </div>

            </form>

        </div>

    </AuthenticatedLayout>
</template>
