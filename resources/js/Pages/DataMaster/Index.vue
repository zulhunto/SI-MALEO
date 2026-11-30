<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import Modal from '@/Components/Modal.vue';
import ConfirmModal from '@/Components/ConfirmModal.vue';
import SearchableSelect from '@/Components/SearchableSelect.vue';
import { Head, Link, useForm, router } from '@inertiajs/vue3';
import { ref, computed } from 'vue';
import { 
    Users, BookOpen, Building2, Plus, Search, Edit2, Trash2, 
    X, Check, AlertCircle, ArrowUpDown, ChevronRight, Layers,
    Upload, Download, FileSpreadsheet, Box, MapPin, Lock
} from 'lucide-vue-next';

const props = defineProps({
    activeTab: { type: String, default: 'guru' },
    gurus: { type: Array, default: () => [] },
    programKeahlians: { type: Array, default: () => [] },
    ruangans: { type: Array, default: () => [] },
});

const currentTab = ref(props.activeTab || 'guru');
const searchQuery = ref('');

function switchTab(tab) {
    currentTab.value = tab;
    searchQuery.value = '';
    const url = new URL(window.location);
    url.searchParams.set('tab', tab);
    window.history.replaceState({}, '', url);
}

// ================= GURU MODALS & FORMS =================
const showGuruModal = ref(false);
const isEditGuru = ref(false);
const editingGuruId = ref(null);

const guruForm = useForm({
    nama: '',
});

function openAddGuru() {
    isEditGuru.value = false;
    editingGuruId.value = null;
    guruForm.reset();
    guruForm.clearErrors();
    showGuruModal.value = true;
}

function openEditGuru(item) {
    isEditGuru.value = true;
    editingGuruId.value = item.id;
    guruForm.nama = item.nama;
    guruForm.clearErrors();
    showGuruModal.value = true;
}

function submitGuru() {
    if (isEditGuru.value) {
        guruForm.put(route('master.guru.update', editingGuruId.value), {
            onSuccess: () => {
                showGuruModal.value = false;
            }
        });
    } else {
        guruForm.post(route('master.guru.store'), {
            onSuccess: () => {
                showGuruModal.value = false;
            }
        });
    }
}

// ================= GURU IMPORT MODAL =================
const showImportModal = ref(false);
const importForm = useForm({
    file: null,
});

function openImportGuru() {
    importForm.reset();
    importForm.clearErrors();
    showImportModal.value = true;
}

function handleFileUpload(e) {
    importForm.file = e.target.files[0];
}

function submitImport() {
    importForm.post(route('master.guru.import'), {
        onSuccess: () => {
            showImportModal.value = false;
            importForm.reset();
        }
    });
}

// Delete Confirmation
const showDeleteConfirm = ref(false);
const deleteType = ref(''); // 'guru', 'pk', 'ruangan'
const deleteTarget = ref(null);

function confirmDelete(type, item) {
    deleteType.value = type;
    deleteTarget.value = item;
    showDeleteConfirm.value = true;
}

function executeDelete() {
    if (!deleteTarget.value) return;
    if (deleteType.value === 'guru') {
        router.delete(route('master.guru.destroy', deleteTarget.value.id), {
            onSuccess: () => { showDeleteConfirm.value = false; }
        });
    } else if (deleteType.value === 'pk') {
        router.delete(route('master.program-keahlian.destroy', deleteTarget.value.id), {
            onSuccess: () => { showDeleteConfirm.value = false; }
        });
    } else if (deleteType.value === 'ruangan') {
        router.delete(route('master.ruangan.destroy', deleteTarget.value.id), {
            onSuccess: () => { showDeleteConfirm.value = false; }
        });
    }
}

// ================= PROGRAM KEAHLIAN MODALS & FORMS =================
const showPkModal = ref(false);
const isEditPk = ref(false);
const editingPkId = ref(null);

const pkForm = useForm({
    nama_program_keahlian: '',
    kode_program_keahlian: '',
});

function openAddPk() {
    isEditPk.value = false;
    editingPkId.value = null;
    pkForm.reset();
    pkForm.clearErrors();
    showPkModal.value = true;
}

function openEditPk(item) {
    isEditPk.value = true;
    editingPkId.value = item.id;
    pkForm.nama_program_keahlian = item.nama_program_keahlian;
    pkForm.kode_program_keahlian = item.kode_program_keahlian;
    pkForm.clearErrors();
    showPkModal.value = true;
}

function submitPk() {
    if (isEditPk.value) {
        pkForm.put(route('master.program-keahlian.update', editingPkId.value), {
            onSuccess: () => { showPkModal.value = false; }
        });
    } else {
        pkForm.post(route('master.program-keahlian.store'), {
            onSuccess: () => { showPkModal.value = false; }
        });
    }
}

// ================= RUANGAN & LOKASI MODALS & FORMS =================
const showRuanganModal = ref(false);
const isEditRuangan = ref(false);
const editingRuanganId = ref(null);

const ruanganForm = useForm({
    nama_ruangan: '',
    kode_ruangan: '',
    program_keahlian_id: '',
    kapasitas: '',
    lantai: '',
    status: 'tersedia',
    jenis_ruangan: 'penempatan',
    bisa_dipinjam: false,
});

function openAddRuangan() {
    isEditRuangan.value = false;
    editingRuanganId.value = null;
    ruanganForm.reset();
    ruanganForm.clearErrors();
    ruanganForm.status = 'tersedia';
    ruanganForm.jenis_ruangan = 'penempatan';
    ruanganForm.bisa_dipinjam = false;
    showRuanganModal.value = true;
}

function openEditRuangan(item) {
    if (item.bisa_dipinjam || item.jenis_ruangan === 'fasilitas') {
        return;
    }
    isEditRuangan.value = true;
    editingRuanganId.value = item.id;
    ruanganForm.nama_ruangan = item.nama_ruangan || '';
    ruanganForm.kode_ruangan = item.kode_ruangan || '';
    ruanganForm.program_keahlian_id = item.program_keahlian_id || '';
    ruanganForm.kapasitas = item.kapasitas || '';
    ruanganForm.lantai = item.lantai || '';
    ruanganForm.status = item.status || 'tersedia';
    ruanganForm.jenis_ruangan = 'penempatan';
    ruanganForm.bisa_dipinjam = false;
    ruanganForm.clearErrors();
    showRuanganModal.value = true;
}

function submitRuangan() {
    if (isEditRuangan.value) {
        ruanganForm.put(route('master.ruangan.update', editingRuanganId.value), {
            onSuccess: () => { showRuanganModal.value = false; }
        });
    } else {
        ruanganForm.post(route('master.ruangan.store'), {
            onSuccess: () => { showRuanganModal.value = false; }
        });
    }
}

// ================= FILTERED LISTS =================
const filteredGurus = computed(() => {
    const q = searchQuery.value.trim().toLowerCase();
    if (!q) return props.gurus;
    return props.gurus.filter(g => 
        (g.nama && g.nama.toLowerCase().includes(q))
    );
});

const filteredPks = computed(() => {
    const q = searchQuery.value.trim().toLowerCase();
    if (!q) return props.programKeahlians;
    return props.programKeahlians.filter(p => 
        (p.nama_program_keahlian && p.nama_program_keahlian.toLowerCase().includes(q)) ||
        (p.kode_program_keahlian && p.kode_program_keahlian.toLowerCase().includes(q))
    );
});

const filteredRuangans = computed(() => {
    const q = searchQuery.value.trim().toLowerCase();
    if (!q) return props.ruangans;
    return props.ruangans.filter(r => 
        (r.nama_ruangan && r.nama_ruangan.toLowerCase().includes(q)) ||
        (r.kode_ruangan && r.kode_ruangan.toLowerCase().includes(q)) ||
        (r.lantai && r.lantai.toLowerCase().includes(q)) ||
        (r.program_keahlian && r.program_keahlian.nama_program_keahlian && r.program_keahlian.nama_program_keahlian.toLowerCase().includes(q))
    );
});

</script>

<template>
    <Head title="Modul Data Master" />
    <AuthenticatedLayout page-title="Data Master">
        <!-- Header -->
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:24px;flex-wrap:wrap;gap:12px;">
            <div>
                <h2 style="font-size:20px;font-weight:800;color:#0f172a;margin-bottom:2px;">Data Master Sistem</h2>
                <p style="font-size:13px;color:#64748b;">Kelola data referensi induk sekolah: Guru, Program Keahlian, dan Ruangan.</p>
            </div>
            
            <div>
                <div v-if="currentTab === 'guru'" style="display:inline-flex;gap:10px;">
                    <button
                        @click="openImportGuru"
                        style="display:inline-flex;align-items:center;gap:6px;padding:9px 18px;border-radius:10px;background:#f1f5f9;border:1px solid #cbd5e1;font-size:13px;font-weight:700;color:#334155;cursor:pointer;box-shadow:0 1px 3px rgba(0,0,0,0.05);"
                    >
                        <Upload class="w-4 h-4" stroke-width="2.5" />
                        Import Guru
                    </button>
                    <button
                        @click="openAddGuru"
                        style="display:inline-flex;align-items:center;gap:6px;padding:9px 18px;border-radius:10px;background:#499a13;font-size:13px;font-weight:700;color:#fff;text-decoration:none;border:none;cursor:pointer;box-shadow:0 4px 12px rgba(73,154,19,0.25);"
                    >
                        <Plus class="w-4 h-4" stroke-width="2.5" />
                        Tambah Data Guru
                    </button>
                </div>

                <button
                    v-if="currentTab === 'program-keahlian'"
                    @click="openAddPk"
                    style="display:inline-flex;align-items:center;gap:6px;padding:9px 18px;border-radius:10px;background:#499a13;font-size:13px;font-weight:700;color:#fff;text-decoration:none;border:none;cursor:pointer;box-shadow:0 4px 12px rgba(73,154,19,0.25);"
                >
                    <Plus class="w-4 h-4" stroke-width="2.5" />
                    Tambah Program Keahlian
                </button>

                <button
                    v-if="currentTab === 'ruangan'"
                    @click="openAddRuangan"
                    style="display:inline-flex;align-items:center;gap:6px;padding:9px 18px;border-radius:10px;background:#499a13;font-size:13px;font-weight:700;color:#fff;text-decoration:none;border:none;cursor:pointer;box-shadow:0 4px 12px rgba(73,154,19,0.25);"
                >
                    <Plus class="w-4 h-4" stroke-width="2.5" />
                    Tambah Data Ruangan
                </button>
            </div>
        </div>

        <!-- Stats Strip -->
        <div class="grid grid-cols-1 sm:grid-cols-3" style="gap:12px;margin-bottom:20px;">
            <div style="background:#fff;border-radius:12px;padding:14px 16px;border:1px solid #f1f5f9;box-shadow:0 1px 4px rgba(0,0,0,0.04);">
                <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:8px;">
                    <p style="font-size:11px;color:#94a3b8;font-weight:600;text-transform:uppercase;letter-spacing:0.5px;margin:0;">Total Guru</p>
                    <Users class="w-4 h-4 text-emerald-500" />
                </div>
                <p style="font-size:20px;font-weight:800;margin-bottom:2px;color:#499a13;">{{ gurus.length }}</p>
                <p style="font-size:11px;color:#94a3b8;margin:0;">tenaga pendidik terdaftar</p>
            </div>
            <div style="background:#fff;border-radius:12px;padding:14px 16px;border:1px solid #f1f5f9;box-shadow:0 1px 4px rgba(0,0,0,0.04);">
                <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:8px;">
                    <p style="font-size:11px;color:#94a3b8;font-weight:600;text-transform:uppercase;letter-spacing:0.5px;margin:0;">Total Program Keahlian</p>
                    <BookOpen class="w-4 h-4 text-amber-500" />
                </div>
                <p style="font-size:20px;font-weight:800;margin-bottom:2px;color:#d97706;">{{ programKeahlians.length }}</p>
                <p style="font-size:11px;color:#94a3b8;margin:0;">jurusan / konsentrasi keahlian</p>
            </div>
            <div style="background:#fff;border-radius:12px;padding:14px 16px;border:1px solid #f1f5f9;box-shadow:0 1px 4px rgba(0,0,0,0.04);">
                <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:8px;">
                    <p style="font-size:11px;color:#94a3b8;font-weight:600;text-transform:uppercase;letter-spacing:0.5px;margin:0;">Total Ruangan</p>
                    <Building2 class="w-4 h-4 text-blue-500" />
                </div>
                <p style="font-size:20px;font-weight:800;margin-bottom:2px;color:#2563eb;">{{ ruangans.length }}</p>
                <p style="font-size:11px;color:#94a3b8;margin:0;">ruangan sekolah terdaftar</p>
            </div>
        </div>

        <!-- Tab Navigation Bar -->
        <div style="background:#fff;border-radius:16px;border:1px solid #e8ecf0;padding:6px;display:flex;gap:6px;margin-bottom:20px;box-shadow:0 1px 3px rgba(0,0,0,0.02);max-width:max-content;flex-wrap:wrap;">
            <button
                @click="switchTab('guru')"
                :style="`padding:10px 20px;border-radius:12px;font-size:13px;font-weight:700;display:flex;align-items:center;gap:8px;cursor:pointer;border:none;transition:all 0.2s;background:${currentTab==='guru'?'#499a13':'transparent'};color:${currentTab==='guru'?'#fff':'#64748b'};box-shadow:${currentTab==='guru'?'0 4px 12px rgba(73,154,19,0.25)':'none'};`"
            >
                <Users class="w-4 h-4" />
                <span>1. Data Guru</span>
                <span :style="`padding:1px 7px;border-radius:999px;font-size:11px;font-weight:700;background:${currentTab==='guru'?'rgba(255,255,255,0.25)':'#f1f5f9'};color:${currentTab==='guru'?'#fff':'#475569'};`">
                    {{ gurus.length }}
                </span>
            </button>

            <button
                @click="switchTab('program-keahlian')"
                :style="`padding:10px 20px;border-radius:12px;font-size:13px;font-weight:700;display:flex;align-items:center;gap:8px;cursor:pointer;border:none;transition:all 0.2s;background:${currentTab==='program-keahlian'?'#499a13':'transparent'};color:${currentTab==='program-keahlian'?'#fff':'#64748b'};box-shadow:${currentTab==='program-keahlian'?'0 4px 12px rgba(73,154,19,0.25)':'none'};`"
            >
                <BookOpen class="w-4 h-4" />
                <span>2. Data Program Keahlian</span>
                <span :style="`padding:1px 7px;border-radius:999px;font-size:11px;font-weight:700;background:${currentTab==='program-keahlian'?'rgba(255,255,255,0.25)':'#f1f5f9'};color:${currentTab==='program-keahlian'?'#fff':'#475569'};`">
                    {{ programKeahlians.length }}
                </span>
            </button>

            <button
                @click="switchTab('ruangan')"
                :style="`padding:10px 20px;border-radius:12px;font-size:13px;font-weight:700;display:flex;align-items:center;gap:8px;cursor:pointer;border:none;transition:all 0.2s;background:${currentTab==='ruangan'?'#499a13':'transparent'};color:${currentTab==='ruangan'?'#fff':'#64748b'};box-shadow:${currentTab==='ruangan'?'0 4px 12px rgba(73,154,19,0.25)':'none'};`"
            >
                <Building2 class="w-4 h-4" />
                <span>3. Data Ruangan</span>
                <span :style="`padding:1px 7px;border-radius:999px;font-size:11px;font-weight:700;background:${currentTab==='ruangan'?'rgba(255,255,255,0.25)':'#f1f5f9'};color:${currentTab==='ruangan'?'#fff':'#475569'};`">
                    {{ ruangans.length }}
                </span>
            </button>
        </div>

        <!-- Main Content Card -->
        <div style="background:#fff;border-radius:18px;border:1px solid #e8ecf0;box-shadow:0 2px 10px rgba(0,0,0,0.03);overflow:hidden;">
            <!-- Action Toolbar (Search) -->
            <div style="padding:16px 20px;border-bottom:1px solid #f1f5f9;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;">
                <div style="flex:1;min-width:280px;max-width:400px;position:relative;">
                    <Search class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" />
                    <input
                        v-model="searchQuery"
                        type="text"
                        :placeholder="currentTab === 'guru' ? 'Cari nama guru...' : (currentTab === 'program-keahlian' ? 'Cari program keahlian...' : 'Cari ruangan, kode, atau lantai...')"
                        style="width:100%;padding:9px 12px 9px 36px;border-radius:9px;border:1.5px solid #e8ecf0;font-size:13px;color:#334155;outline:none;transition:border-color 0.15s;box-sizing:border-box;"
                    />
                    <button
                        v-if="searchQuery"
                        @click="searchQuery=''"
                        style="position:absolute;right:10px;top:50%;transform:translateY(-50%);background:none;border:none;cursor:pointer;color:#94a3b8;"
                    >
                        <X class="w-3.5 h-3.5" />
                    </button>
                </div>
                <span style="font-size:12px;color:#94a3b8;">
                    {{ currentTab === 'guru' ? filteredGurus.length + ' guru' : (currentTab === 'program-keahlian' ? filteredPks.length + ' program keahlian' : filteredRuangans.length + ' ruangan') }}
                </span>
            </div>

            <!-- TAB 1: DATA GURU TABLE -->
            <div v-if="currentTab === 'guru'" style="overflow-x:auto;">
                <table style="width:100%;border-collapse:collapse;font-size:13px;">
                    <thead>
                        <tr style="background:#f8fafc;border-bottom:1px solid #e8ecf0;color:#64748b;font-size:12px;font-weight:700;text-transform:uppercase;letter-spacing:0.5px;">
                            <th style="padding:14px 20px;text-align:left;width:60px;">No</th>
                            <th style="padding:14px 20px;text-align:left;">Nama Guru</th>
                            <th style="padding:14px 20px;text-align:center;width:120px;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="(g, idx) in filteredGurus"
                            :key="g.id"
                            class="border-b border-slate-100 dark:border-[#1f293d] hover:bg-slate-50 dark:hover:bg-[#162032]/70 transition-colors"
                        >
                            <td class="p-3.5 px-5 text-slate-400 dark:text-slate-500 font-semibold">{{ idx + 1 }}</td>
                            <td class="p-3.5 px-5">
                                <div class="flex items-center gap-2.5">
                                    <div class="w-8 h-8 rounded-full bg-[#f3fbee] dark:bg-emerald-950/50 text-[#499a13] dark:text-emerald-400 flex items-center justify-center font-bold text-xs shrink-0">
                                        {{ g.nama.charAt(0).toUpperCase() }}
                                    </div>
                                    <span class="font-bold text-slate-900 dark:text-slate-100">{{ g.nama }}</span>
                                </div>
                            </td>
                            <td class="p-3.5 px-5 text-center">
                                <div class="inline-flex gap-1.5">
                                    <button
                                        @click="openEditGuru(g)"
                                        title="Edit Guru"
                                        class="w-8 h-8 rounded-lg border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] flex items-center justify-center text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-[#1f293d] transition-colors cursor-pointer"
                                    >
                                        <Edit2 class="w-3.5 h-3.5" />
                                    </button>
                                    <button
                                        @click="confirmDelete('guru', g)"
                                        title="Hapus Guru"
                                        class="w-8 h-8 rounded-lg border border-rose-200 dark:border-rose-900/50 bg-rose-50 dark:bg-rose-950/40 flex items-center justify-center text-rose-500 dark:text-rose-400 hover:bg-rose-100 dark:hover:bg-rose-900/60 transition-colors cursor-pointer"
                                    >
                                        <Trash2 class="w-3.5 h-3.5" />
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <tr v-if="filteredGurus.length === 0">
                            <td colspan="3" class="p-12 text-center text-slate-400 dark:text-slate-500">
                                <Users class="w-10 h-10 mx-auto mb-2 text-slate-300 dark:text-slate-600" />
                                <p class="text-sm font-semibold m-0 text-slate-700 dark:text-slate-300">Belum ada data guru</p>
                                <p class="text-xs mt-1 mb-0">Silakan klik tombol "Tambah Data Guru" di atas</p>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- TAB 2: DATA PROGRAM KEAHLIAN TABLE -->
            <div v-if="currentTab === 'program-keahlian'" class="overflow-x-auto">
                <table class="w-full border-collapse text-[13px]">
                    <thead>
                        <tr class="bg-slate-50 dark:bg-[#162032] border-b border-slate-200 dark:border-[#1f293d] text-slate-500 dark:text-slate-400 text-xs font-bold uppercase tracking-wider">
                            <th class="p-3.5 px-5 text-left w-14">No</th>
                            <th class="p-3.5 px-5 text-left w-28">Kode</th>
                            <th class="p-3.5 px-5 text-left">Nama Program Keahlian</th>
                            <th class="p-3.5 px-5 text-center w-28">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="(p, idx) in filteredPks"
                            :key="p.id"
                            class="border-b border-slate-100 dark:border-[#1f293d] hover:bg-slate-50 dark:hover:bg-[#162032]/70 transition-colors"
                        >
                            <td class="p-3.5 px-5 text-slate-400 dark:text-slate-500 font-semibold">{{ idx + 1 }}</td>
                            <td class="p-3.5 px-5">
                                <span class="font-mono font-bold text-xs bg-slate-100 dark:bg-[#162032] text-slate-700 dark:text-slate-300 px-2 py-0.5 rounded border border-slate-200 dark:border-[#1f293d]">
                                    {{ p.kode_program_keahlian }}
                                </span>
                            </td>
                            <td class="p-3.5 px-5">
                                <p class="font-bold text-slate-900 dark:text-slate-100 m-0">{{ p.nama_program_keahlian }}</p>
                            </td>
                            <td class="p-3.5 px-5 text-center">
                                <div class="inline-flex gap-1.5">
                                    <button
                                        @click="openEditPk(p)"
                                        title="Edit Program Keahlian"
                                        class="w-8 h-8 rounded-lg border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] flex items-center justify-center text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-[#1f293d] transition-colors cursor-pointer"
                                    >
                                        <Edit2 class="w-3.5 h-3.5" />
                                    </button>
                                    <button
                                        @click="confirmDelete('pk', p)"
                                        title="Hapus Program Keahlian"
                                        class="w-8 h-8 rounded-lg border border-rose-200 dark:border-rose-900/50 bg-rose-50 dark:bg-rose-950/40 flex items-center justify-center text-rose-500 dark:text-rose-400 hover:bg-rose-100 dark:hover:bg-rose-900/60 transition-colors cursor-pointer"
                                    >
                                        <Trash2 class="w-3.5 h-3.5" />
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <tr v-if="filteredPks.length === 0">
                            <td colspan="4" class="p-12 text-center text-slate-400 dark:text-slate-500">
                                <BookOpen class="w-10 h-10 mx-auto mb-2 text-slate-300 dark:text-slate-600" />
                                <p class="text-sm font-semibold m-0 text-slate-700 dark:text-slate-300">Belum ada data program keahlian</p>
                                <p class="text-xs mt-1 mb-0">Silakan klik tombol "Tambah Program Keahlian" di atas</p>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- TAB 3: DATA RUANGAN TABLE -->
            <div v-if="currentTab === 'ruangan'" class="overflow-x-auto">
                <table class="w-full border-collapse text-[13px]">
                    <thead>
                        <tr class="bg-slate-50 dark:bg-[#162032] border-b border-slate-200 dark:border-[#1f293d] text-slate-500 dark:text-slate-400 text-xs font-bold uppercase tracking-wider">
                            <th class="p-3.5 px-5 text-left w-12">No</th>
                            <th class="p-3.5 px-5 text-left w-28">Kode</th>
                            <th class="p-3.5 px-5 text-left">Nama Ruangan</th>
                            <th class="p-3.5 px-5 text-left">Program Keahlian</th>
                            <th class="p-3.5 px-5 text-center w-28">Jml Aset</th>
                            <th class="p-3.5 px-5 text-center w-28">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="(r, idx) in filteredRuangans"
                            :key="r.id"
                            class="border-b border-slate-100 dark:border-[#1f293d] hover:bg-slate-50 dark:hover:bg-[#162032]/70 transition-colors"
                        >
                            <td class="p-3.5 px-5 text-slate-400 dark:text-slate-500 font-semibold">{{ idx + 1 }}</td>
                            <td class="p-3.5 px-5">
                                <span class="font-mono font-semibold text-xs text-slate-700 dark:text-slate-300">
                                    {{ r.kode_ruangan }}
                                </span>
                            </td>
                            <td class="p-3.5 px-5">
                                <p class="font-bold text-slate-900 dark:text-slate-100 m-0">{{ r.nama_ruangan }}</p>
                                <div class="flex items-center gap-2 text-[11px] text-slate-400 dark:text-slate-500 mt-0.5">
                                    <span v-if="r.lantai" class="inline-flex items-center gap-1">
                                        <MapPin class="w-3 h-3 text-slate-400" />
                                        {{ r.lantai }}
                                    </span>
                                    <span v-if="r.kapasitas">
                                        • Kapasitas {{ r.kapasitas }} org
                                    </span>
                                    <span v-if="r.bisa_dipinjam || r.jenis_ruangan === 'fasilitas'" class="text-[10px] text-slate-600 dark:text-slate-300 bg-slate-100 dark:bg-[#162032] px-1.5 py-0.5 rounded font-medium border border-slate-200 dark:border-[#1f293d]">
                                        Fasilitas
                                    </span>
                                </div>
                            </td>
                            <td class="p-3.5 px-5">
                                <span v-if="r.program_keahlian" class="text-[13px] text-slate-700 dark:text-slate-200 font-medium">
                                    {{ r.program_keahlian.nama_program_keahlian }}
                                </span>
                                <span v-else class="text-xs text-slate-400 dark:text-slate-500">
                                    Umum / Bersama
                                </span>
                            </td>
                            <td class="p-3.5 px-5 text-center">
                                <span class="text-xs text-slate-600 dark:text-slate-300 font-semibold">
                                    {{ r.asets_count || 0 }} aset
                                </span>
                            </td>
                            <td class="p-3.5 px-5 text-center">
                                <!-- Jika Fasilitas (Bisa Dipinjamkan): CRUD dikelola via Modul Ruangan (Badge Read-only / Tidak bisa ditekan) -->
                                <div v-if="r.bisa_dipinjam || r.jenis_ruangan === 'fasilitas'" class="inline-flex items-center">
                                    <span
                                        title="Ruangan fasilitas dikelola melalui Modul Ruangan"
                                        class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg bg-slate-100/70 dark:bg-[#162032] border border-slate-200/80 dark:border-[#1f293d] text-xs font-medium text-slate-400 dark:text-slate-500 cursor-default select-none"
                                    >
                                        <Lock class="w-3.5 h-3.5 text-slate-400" />
                                        <span>Modul Ruangan</span>
                                    </span>
                                </div>
                                <!-- Jika Ruangan Biasa: Bisa di-edit & di-hapus di sini -->
                                <div v-else class="inline-flex gap-1.5">
                                    <button
                                        @click="openEditRuangan(r)"
                                        title="Edit Ruangan"
                                        class="w-8 h-8 rounded-lg border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] flex items-center justify-center text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-[#1f293d] transition-colors cursor-pointer"
                                    >
                                        <Edit2 class="w-3.5 h-3.5" />
                                    </button>
                                    <button
                                        @click="confirmDelete('ruangan', r)"
                                        title="Hapus Ruangan"
                                        class="w-8 h-8 rounded-lg border border-rose-200 dark:border-rose-900/50 bg-rose-50 dark:bg-rose-950/40 flex items-center justify-center text-rose-500 dark:text-rose-400 hover:bg-rose-100 dark:hover:bg-rose-900/60 transition-colors cursor-pointer"
                                    >
                                        <Trash2 class="w-3.5 h-3.5" />
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <tr v-if="filteredRuangans.length === 0">
                            <td colspan="6" style="padding:48px 20px;text-align:center;color:#94a3b8;">
                                <Building2 class="w-10 h-10 mx-auto mb-2 text-slate-300" />
                                <p style="font-size:14px;font-weight:600;margin:0;">Belum ada data ruangan</p>
                                <p style="font-size:12px;margin:4px 0 0;">Silakan klik tombol "Tambah Data Ruangan" di atas</p>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

        </div>

        <!-- ================= MODAL TAMBAH / EDIT GURU ================= -->
        <Modal :show="showGuruModal" @close="showGuruModal = false" maxWidth="md" center>
            <div style="padding:24px;">
                <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:20px;padding-bottom:14px;border-bottom:1px solid #f1f5f9;">
                    <div style="display:flex;align-items:center;gap:10px;">
                        <div style="width:36px;height:36px;border-radius:10px;background:#f3fbee;color:#499a13;display:flex;align-items:center;justify-content:center;">
                            <Users class="w-5 h-5" />
                        </div>
                        <h3 style="font-size:16px;font-weight:800;color:#0f172a;margin:0;">
                            {{ isEditGuru ? 'Ubah Data Guru' : 'Tambah Guru Baru' }}
                        </h3>
                    </div>
                    <button @click="showGuruModal = false" style="background:none;border:none;color:#94a3b8;cursor:pointer;">
                        <X class="w-5 h-5" />
                    </button>
                </div>

                <form @submit.prevent="submitGuru" style="display:flex;flex-direction:column;gap:16px;">
                    <div>
                        <label style="display:block;font-size:13px;font-weight:700;color:#374151;margin-bottom:6px;">
                            Nama Guru <span style="color:#ef4444;">*</span>
                        </label>
                        <input
                            v-model="guruForm.nama"
                            type="text"
                            placeholder="Contoh: Budi Santoso, S.Pd"
                            style="width:100%;padding:10px 14px;border-radius:10px;border:1.5px solid #e8ecf0;font-size:13px;color:#0f172a;outline:none;box-sizing:border-box;"
                            required
                        />
                        <p v-if="guruForm.errors.nama" style="font-size:11px;color:#ef4444;margin-top:4px;">{{ guruForm.errors.nama }}</p>
                    </div>

                    <div style="display:flex;justify-content:flex-end;gap:10px;margin-top:8px;">
                        <button
                            type="button"
                            @click="showGuruModal = false"
                            style="padding:10px 16px;border-radius:10px;border:1.5px solid #e8ecf0;background:#fff;font-size:13px;font-weight:600;color:#64748b;cursor:pointer;"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            :disabled="guruForm.processing"
                            style="padding:10px 20px;border-radius:10px;background:#499a13;border:none;color:#fff;font-size:13px;font-weight:700;cursor:pointer;box-shadow:0 3px 10px rgba(73,154,19,0.25);"
                        >
                            {{ isEditGuru ? 'Simpan Perubahan' : 'Tambah Guru' }}
                        </button>
                    </div>
                </form>
            </div>
        </Modal>

        <!-- ================= MODAL IMPORT GURU ================= -->
        <Modal :show="showImportModal" @close="showImportModal = false" maxWidth="md" center>
            <div style="padding:24px;">
                <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:20px;padding-bottom:14px;border-bottom:1px solid #f1f5f9;">
                    <div style="display:flex;align-items:center;gap:10px;">
                        <div style="width:36px;height:36px;border-radius:10px;background:#f1f5f9;color:#334155;display:flex;align-items:center;justify-content:center;">
                            <Upload class="w-5 h-5" />
                        </div>
                        <h3 style="font-size:16px;font-weight:800;color:#0f172a;margin:0;">
                            Import Data Guru
                        </h3>
                    </div>
                    <button @click="showImportModal = false" style="background:none;border:none;color:#94a3b8;cursor:pointer;">
                        <X class="w-5 h-5" />
                    </button>
                </div>

                <div style="background:#eff6ff;border:1px dashed #93c5fd;border-radius:12px;padding:16px;margin-bottom:16px;">
                    <div style="display:flex;align-items:flex-start;gap:12px;">
                        <div style="background:#dbeafe;padding:8px;border-radius:8px;color:#2563eb;">
                            <AlertCircle class="w-5 h-5" />
                        </div>
                        <div>
                            <h4 style="font-size:13px;font-weight:700;color:#1e3a8a;margin:0 0 4px 0;">Panduan Import</h4>
                            <p style="font-size:12px;color:#1e40af;margin:0 0 8px 0;line-height:1.5;">
                                Pastikan file yang diunggah berformat .xlsx, .xls, atau .csv dan sesuai dengan format template yang disediakan.
                            </p>
                            <a :href="route('master.guru.template')" target="_blank" style="display:inline-flex;align-items:center;gap:6px;font-size:12px;font-weight:700;color:#2563eb;text-decoration:none;">
                                <Download class="w-4 h-4" />
                                Download Template Excel
                            </a>
                        </div>
                    </div>
                </div>

                <form @submit.prevent="submitImport" style="display:flex;flex-direction:column;gap:16px;">
                    <div>
                        <label style="display:block;font-size:13px;font-weight:700;color:#374151;margin-bottom:6px;">
                            Pilih File <span style="color:#ef4444;">*</span>
                        </label>
                        <input
                            type="file"
                            @change="handleFileUpload"
                            accept=".xlsx,.xls,.csv"
                            style="width:100%;padding:10px 14px;border-radius:10px;border:1.5px solid #e8ecf0;font-size:13px;color:#0f172a;outline:none;box-sizing:border-box;"
                            required
                        />
                        <p v-if="importForm.errors.file" style="font-size:11px;color:#ef4444;margin-top:4px;">{{ importForm.errors.file }}</p>
                    </div>

                    <div style="display:flex;justify-content:flex-end;gap:10px;margin-top:8px;">
                        <button
                            type="button"
                            @click="showImportModal = false"
                            style="padding:10px 16px;border-radius:10px;border:1.5px solid #e8ecf0;background:#fff;font-size:13px;font-weight:600;color:#64748b;cursor:pointer;"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            :disabled="importForm.processing || !importForm.file"
                            :style="`padding:10px 20px;border-radius:10px;background:#2563eb;border:none;color:#fff;font-size:13px;font-weight:700;cursor:pointer;box-shadow:0 3px 10px rgba(37,99,235,0.25);opacity:${(importForm.processing || !importForm.file) ? '0.5' : '1'};`"
                        >
                            <span v-if="importForm.processing">Mengimpor...</span>
                            <span v-else>Import Data</span>
                        </button>
                    </div>
                </form>
            </div>
        </Modal>

        <!-- ================= MODAL TAMBAH / EDIT PROGRAM KEAHLIAN ================= -->
        <Modal :show="showPkModal" @close="showPkModal = false" maxWidth="md" center>
            <div style="padding:24px;">
                <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:20px;padding-bottom:14px;border-bottom:1px solid #f1f5f9;">
                    <div style="display:flex;align-items:center;gap:10px;">
                        <div style="width:36px;height:36px;border-radius:10px;background:#fef3c7;color:#d97706;display:flex;align-items:center;justify-content:center;">
                            <BookOpen class="w-5 h-5" />
                        </div>
                        <h3 style="font-size:16px;font-weight:800;color:#0f172a;margin:0;">
                            {{ isEditPk ? 'Ubah Program Keahlian' : 'Tambah Program Keahlian' }}
                        </h3>
                    </div>
                    <button @click="showPkModal = false" style="background:none;border:none;color:#94a3b8;cursor:pointer;">
                        <X class="w-5 h-5" />
                    </button>
                </div>

                <form @submit.prevent="submitPk" style="display:flex;flex-direction:column;gap:16px;">
                    <div>
                        <label style="display:block;font-size:13px;font-weight:700;color:#374151;margin-bottom:6px;">
                            Nama Program Keahlian <span style="color:#ef4444;">*</span>
                        </label>
                        <input
                            v-model="pkForm.nama_program_keahlian"
                            type="text"
                            placeholder="Contoh: Teknik Komputer dan Jaringan"
                            style="width:100%;padding:10px 14px;border-radius:10px;border:1.5px solid #e8ecf0;font-size:13px;color:#0f172a;outline:none;box-sizing:border-box;"
                            required
                        />
                        <p v-if="pkForm.errors.nama_program_keahlian" style="font-size:11px;color:#ef4444;margin-top:4px;">{{ pkForm.errors.nama_program_keahlian }}</p>
                    </div>

                    <div>
                        <label style="display:block;font-size:13px;font-weight:700;color:#374151;margin-bottom:6px;">
                            Kode Singkatan <span style="font-size:11px;color:#94a3b8;font-weight:400;">(Otomatis bila dikosongkan)</span>
                        </label>
                        <input
                            v-model="pkForm.kode_program_keahlian"
                            type="text"
                            placeholder="Contoh: TKJ / RPL / AKL"
                            style="width:100%;padding:10px 14px;border-radius:10px;border:1.5px solid #e8ecf0;font-size:13px;color:#0f172a;outline:none;font-family:monospace;box-sizing:border-box;"
                        />
                        <p v-if="pkForm.errors.kode_program_keahlian" style="font-size:11px;color:#ef4444;margin-top:4px;">{{ pkForm.errors.kode_program_keahlian }}</p>
                    </div>

                    <div style="display:flex;justify-content:flex-end;gap:10px;margin-top:8px;">
                        <button
                            type="button"
                            @click="showPkModal = false"
                            style="padding:10px 16px;border-radius:10px;border:1.5px solid #e8ecf0;background:#fff;font-size:13px;font-weight:600;color:#64748b;cursor:pointer;"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            :disabled="pkForm.processing"
                            style="padding:10px 20px;border-radius:10px;background:#499a13;border:none;color:#fff;font-size:13px;font-weight:700;cursor:pointer;box-shadow:0 3px 10px rgba(73,154,19,0.25);"
                        >
                            {{ isEditPk ? 'Simpan Perubahan' : 'Tambah Program' }}
                        </button>
                    </div>
                </form>
            </div>
        </Modal>

        <!-- ================= MODAL TAMBAH / EDIT RUANGAN ================= -->
        <Modal :show="showRuanganModal" @close="showRuanganModal = false" maxWidth="md" center>
            <div style="padding:24px;">
                <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:20px;padding-bottom:14px;border-bottom:1px solid #f1f5f9;">
                    <div style="display:flex;align-items:center;gap:10px;">
                        <div style="width:36px;height:36px;border-radius:10px;background:#f3fbee;color:#499a13;display:flex;align-items:center;justify-content:center;">
                            <Building2 class="w-5 h-5" />
                        </div>
                        <h3 style="font-size:16px;font-weight:800;color:#0f172a;margin:0;">
                            {{ isEditRuangan ? 'Ubah Data Ruangan' : 'Tambah Data Ruangan' }}
                        </h3>
                    </div>
                    <button @click="showRuanganModal = false" style="background:none;border:none;color:#94a3b8;cursor:pointer;">
                        <X class="w-5 h-5" />
                    </button>
                </div>

                <form @submit.prevent="submitRuangan" style="display:flex;flex-direction:column;gap:16px;">
                    <div>
                        <label style="display:block;font-size:13px;font-weight:700;color:#374151;margin-bottom:6px;">
                            Nama Ruangan <span style="color:#ef4444;">*</span>
                        </label>
                        <input
                            v-model="ruanganForm.nama_ruangan"
                            type="text"
                            placeholder="Contoh: Ruang Guru, Ruang Server, Gudang ATK"
                            style="width:100%;padding:10px 14px;border-radius:10px;border:1.5px solid #e8ecf0;font-size:13px;color:#0f172a;outline:none;box-sizing:border-box;"
                            required
                        />
                        <p v-if="ruanganForm.errors.nama_ruangan" style="font-size:11px;color:#ef4444;margin-top:4px;">{{ ruanganForm.errors.nama_ruangan }}</p>
                    </div>

                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
                        <div>
                            <label style="display:block;font-size:13px;font-weight:700;color:#374151;margin-bottom:6px;">
                                Kode Ruangan <span style="font-size:11px;color:#94a3b8;font-weight:400;">(Opsional)</span>
                            </label>
                            <input
                                v-model="ruanganForm.kode_ruangan"
                                type="text"
                                placeholder="Otomatis jika kosong"
                                style="width:100%;padding:10px 14px;border-radius:10px;border:1.5px solid #e8ecf0;font-size:13px;color:#0f172a;outline:none;font-family:monospace;box-sizing:border-box;"
                            />
                            <p v-if="ruanganForm.errors.kode_ruangan" style="font-size:11px;color:#ef4444;margin-top:4px;">{{ ruanganForm.errors.kode_ruangan }}</p>
                        </div>

                        <div>
                            <label style="display:block;font-size:13px;font-weight:700;color:#374151;margin-bottom:6px;">
                                Program Keahlian
                            </label>
                            <select
                                v-model="ruanganForm.program_keahlian_id"
                                style="width:100%;padding:10px 14px;border-radius:10px;border:1.5px solid #e8ecf0;font-size:13px;color:#0f172a;outline:none;background:#fff;box-sizing:border-box;"
                            >
                                <option value="">Umum / Seluruh Sekolah</option>
                                <option v-for="pk in programKeahlians" :key="pk.id" :value="pk.id">
                                    {{ pk.nama_program_keahlian }} ({{ pk.kode_program_keahlian }})
                                </option>
                            </select>
                            <p v-if="ruanganForm.errors.program_keahlian_id" style="font-size:11px;color:#ef4444;margin-top:4px;">{{ ruanganForm.errors.program_keahlian_id }}</p>
                        </div>
                    </div>

                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
                        <div>
                            <label style="display:block;font-size:13px;font-weight:700;color:#374151;margin-bottom:6px;">
                                Lantai / Posisi <span style="font-size:11px;color:#94a3b8;font-weight:400;">(Opsional)</span>
                            </label>
                            <select
                                v-model="ruanganForm.lantai"
                                style="width:100%;padding:10px 14px;border-radius:10px;border:1.5px solid #e8ecf0;font-size:13px;color:#0f172a;outline:none;background:#fff;box-sizing:border-box;cursor:pointer;"
                            >
                                <option value="">Pilih Lantai</option>
                                <option value="Lantai 1">Lantai 1</option>
                                <option value="Lantai 2">Lantai 2</option>
                            </select>
                            <p v-if="ruanganForm.errors.lantai" style="font-size:11px;color:#ef4444;margin-top:4px;">{{ ruanganForm.errors.lantai }}</p>
                        </div>

                        <div>
                            <label style="display:block;font-size:13px;font-weight:700;color:#374151;margin-bottom:6px;">
                                Kapasitas (Orang) <span style="font-size:11px;color:#94a3b8;font-weight:400;">(Opsional)</span>
                            </label>
                            <input
                                v-model="ruanganForm.kapasitas"
                                type="number"
                                min="1"
                                placeholder="Contoh: 36"
                                style="width:100%;padding:10px 14px;border-radius:10px;border:1.5px solid #e8ecf0;font-size:13px;color:#0f172a;outline:none;box-sizing:border-box;"
                            />
                            <p v-if="ruanganForm.errors.kapasitas" style="font-size:11px;color:#ef4444;margin-top:4px;">{{ ruanganForm.errors.kapasitas }}</p>
                        </div>
                    </div>

                    <div style="display:flex;justify-content:flex-end;gap:10px;margin-top:8px;">
                        <button
                            type="button"
                            @click="showRuanganModal = false"
                            style="padding:10px 16px;border-radius:10px;border:1.5px solid #e8ecf0;background:#fff;font-size:13px;font-weight:600;color:#64748b;cursor:pointer;"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            :disabled="ruanganForm.processing"
                            style="padding:10px 20px;border-radius:10px;background:#499a13;border:none;color:#fff;font-size:13px;font-weight:700;cursor:pointer;box-shadow:0 3px 10px rgba(73,154,19,0.25);"
                        >
                            {{ isEditRuangan ? 'Simpan Perubahan' : 'Tambah Ruangan' }}
                        </button>
                    </div>
                </form>
            </div>
        </Modal>

        <!-- ================= DELETE CONFIRM MODAL ================= -->
        <ConfirmModal
            :show="showDeleteConfirm"
            :title="`Hapus Data ${deleteType === 'guru' ? 'Guru' : (deleteType === 'pk' ? 'Program Keahlian' : 'Ruangan')}`"
            :message="`Apakah Anda yakin ingin menghapus data '${deleteTarget?.nama || deleteTarget?.nama_program_keahlian || deleteTarget?.nama_ruangan}'? Tindakan ini tidak dapat dibatalkan.`"
            confirm-text="Ya, Hapus Data"
            cancel-text="Batal"
            @close="showDeleteConfirm = false"
            @confirm="executeDelete"
        />
    </AuthenticatedLayout>
</template>

