<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { ref, computed } from 'vue';
import { Search, Plus, Edit, Trash2, Users, Shield, Key } from 'lucide-vue-next';
import ConfirmModal from '@/Components/ConfirmModal.vue';
import { useToast } from '@/Composables/useToast';

const props = defineProps({
    tipeUsers: {
        type: Array,
        default: () => []
    },
    availablePermissions: {
        type: Array,
        default: () => []
    }
});

const { addToast } = useToast();
const search = ref('');
const showConfirmModal = ref(false);
const itemToDelete = ref(null);

// Flatten permission lookup key -> label
const permissionMap = computed(() => {
    const map = {};
    (props.availablePermissions || []).forEach(item => {
        map[item.id] = item;
    });
    return map;
});

const totalPermissionsCount = computed(() => Object.keys(permissionMap.value).length);

const filteredTipe = computed(() => {
    if (!search.value) return props.tipeUsers;
    const q = search.value.toLowerCase();
    return props.tipeUsers.filter(t => 
        t.nama_tipe.toLowerCase().includes(q) || 
        (t.role_utama && t.role_utama.toLowerCase().includes(q))
    );
});

const totalUsersCount = computed(() => {
    return props.tipeUsers.reduce((sum, item) => sum + (item.users_count || 0), 0);
});

function confirmDelete(item) {
    if (item.users_count > 0) {
        addToast(`Tipe user "${item.nama_tipe}" masih digunakan oleh ${item.users_count} pengguna.`, 'error');
        return;
    }
    itemToDelete.value = item;
    showConfirmModal.value = true;
}

function processDelete() {
    if (!itemToDelete.value) return;
    router.delete(route('tipe-user.destroy', itemToDelete.value.id), {
        preserveScroll: true,
        onSuccess: () => {
            addToast('Tipe user berhasil dihapus.', 'success');
            showConfirmModal.value = false;
            itemToDelete.value = null;
        }
    });
}
</script>

<template>
    <Head title="Tipe User & Tugas Tambahan" />
    <AuthenticatedLayout page-title="Pengaturan Tipe User">
        
        <!-- Header -->
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:24px;flex-wrap:wrap;gap:12px;">
            <div>
                <h2 style="font-size:20px;font-weight:800;color:#0f172a;margin-bottom:2px;">Tipe User & Tugas Tambahan</h2>
                <p style="font-size:13px;color:#64748b;">Kelola klasifikasi dan hak akses tambahan untuk role Guru dan Operator.</p>
            </div>
            <Link href="/tipe-user/create"
                style="display:inline-flex;align-items:center;gap:6px;padding:9px 18px;border-radius:10px;background:#499a13;font-size:13px;font-weight:700;color:#fff;text-decoration:none;box-shadow:0 4px 12px rgba(73,154,19,0.25);">
                <Plus class="w-4 h-4" stroke-width="2.5" />
                Tambah Tipe User
            </Link>
        </div>

        <!-- Stats Strip -->
        <div class="grid grid-cols-1 sm:grid-cols-3" style="gap:12px;margin-bottom:20px;">
            <div v-for="stat in [
                { label:'Total Tipe User', value: tipeUsers.length, sub: 'konfigurasi tipe peran', color:'#499a13', icon: Shield, iconColor: 'text-emerald-500' },
                { label:'User Terhubung', value: totalUsersCount, sub: 'pengguna aktif terkait', color:'#0284c7', icon: Users, iconColor: 'text-blue-500' },
                { label:'Akses Tersedia', value: totalPermissionsCount, sub: 'hak akses permission modul', color:'#475569', icon: Key, iconColor: 'text-slate-500' },
            ]" :key="stat.label"
                style="background:#fff;border-radius:12px;padding:14px 16px;border:1px solid #f1f5f9;box-shadow:0 1px 4px rgba(0,0,0,0.04);">
                <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:8px;">
                    <p style="font-size:11px;color:#94a3b8;font-weight:600;text-transform:uppercase;letter-spacing:0.5px;margin:0;">{{ stat.label }}</p>
                    <component :is="stat.icon" class="w-4 h-4" :class="stat.iconColor" />
                </div>
                <p style="font-size:20px;font-weight:800;margin-bottom:2px;" :style="`color:${stat.color};`">{{ stat.value }}</p>
                <p style="font-size:11px;color:#94a3b8;margin:0;">{{ stat.sub }}</p>
            </div>
        </div>

        <!-- Table Card -->
        <div class="bg-white dark:bg-[#111827] rounded-2xl border border-slate-200 dark:border-[#1f293d] shadow-xs overflow-hidden">
            
            <!-- Toolbar -->
            <div class="p-4 px-5 border-b border-slate-100 dark:border-[#1f293d] flex items-center justify-between gap-3 flex-wrap">
                <div style="flex:1;min-width:280px;max-width:400px;position:relative;">
                    <Search class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" />
                    <input v-model="search" type="text" placeholder="Cari tipe user atau role utama..."
                        class="w-full pl-9 pr-3 py-2 rounded-lg border border-slate-200 dark:border-[#1f293d] text-[13px] text-slate-800 dark:text-slate-200 bg-white dark:bg-[#162032] outline-none transition-colors" />
                </div>
                <span class="text-xs text-slate-400" v-if="filteredTipe.length > 0">{{ filteredTipe.length }} tipe user</span>
            </div>

            <!-- Table -->
            <div style="overflow-x:auto;">
                <table style="width:100%;border-collapse:collapse;font-size:13px;">
                    <thead>
                        <tr class="bg-slate-50 dark:bg-[#162032] border-b border-slate-100 dark:border-[#1f293d]">
                            <th style="padding:12px 18px;text-align:left;font-size:11px;font-weight:700;letter-spacing:0.5px;width:30%;" class="text-slate-500 dark:text-slate-400">TIPE USER</th>
                            <th style="padding:12px 18px;text-align:left;font-size:11px;font-weight:700;letter-spacing:0.5px;width:15%;" class="text-slate-500 dark:text-slate-400">PENGGUNA</th>
                            <th style="padding:12px 18px;text-align:left;font-size:11px;font-weight:700;letter-spacing:0.5px;" class="text-slate-500 dark:text-slate-400">HAK AKSES TAMBAHAN</th>
                            <th style="padding:12px 18px;text-align:center;font-size:11px;font-weight:700;letter-spacing:0.5px;width:100px;" class="text-slate-500 dark:text-slate-400">AKSI</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-if="filteredTipe.length === 0">
                            <td colspan="4" style="padding:40px 20px;text-align:center;" class="text-slate-400">
                                <p class="m-0 text-[13px] font-medium">Tidak ada data tipe user.</p>
                            </td>
                        </tr>
                        <tr v-for="t in filteredTipe" :key="t.id"
                            class="border-b border-slate-100 dark:border-[#1f293d] hover:bg-slate-50 dark:hover:bg-[#162032]/70 transition-colors">
                            
                            <!-- Nama & Role -->
                            <td style="padding:14px 18px;vertical-align:middle;">
                                <div class="font-bold text-slate-900 dark:text-white text-[13px] mb-0.5">
                                    {{ t.nama_tipe }}
                                </div>
                                <div style="margin-bottom:4px;" v-if="t.deskripsi">
                                    <span class="text-[11px] text-slate-500 dark:text-slate-400 font-medium">{{ t.deskripsi }}</span>
                                </div>
                                <span class="inline-block px-2 py-0.5 rounded-md bg-slate-100 dark:bg-[#162032] border border-slate-200 dark:border-[#1f293d] text-slate-600 dark:text-slate-400 text-[11px] font-semibold">
                                    Role Utama: <span style="text-transform: capitalize;">{{ t.role_utama }}</span>
                                </span>
                            </td>

                            <!-- Jumlah Pengguna -->
                            <td style="padding:14px 18px;vertical-align:middle;white-space:nowrap;">
                                <span style="display:inline-flex;align-items:center;gap:5px;font-size:12px;font-weight:600;color:#334155;">
                                    <Users class="w-3.5 h-3.5 text-slate-400" />
                                    {{ t.users_count || 0 }} User
                                </span>
                            </td>

                            <!-- Hak Akses Tambahan -->
                            <td style="padding:14px 18px;vertical-align:middle;">
                                <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                                    <span v-if="!(t.permissions && t.permissions.length > 0)" style="font-size:12px;color:#94a3b8;font-style:italic;">
                                        Tidak ada hak akses tambahan
                                    </span>
                                    <template v-else>
                                        <span v-for="perm in t.permissions" :key="perm" style="font-size:11px;font-weight:600;padding:2px 8px;border-radius:6px;background:#f0f9ff;color:#0284c7;border:1px solid #bae6fd;">
                                            {{ permissionMap[perm]?.label || perm }}
                                        </span>
                                    </template>
                                </div>
                            </td>

                            <!-- Aksi -->
                            <td style="padding:14px 18px;vertical-align:middle;text-align:center;">
                                <div style="display:flex;align-items:center;justify-content:center;gap:6px;">
                                    <Link :href="route('tipe-user.edit', t.id)" title="Edit"
                                        style="width:32px;height:32px;border-radius:8px;background:#f1f5f9;display:inline-flex;align-items:center;justify-content:center;text-decoration:none;transition:all 0.15s;"
                                        @mouseover="$event.currentTarget.style.background='#fefbeb'"
                                        @mouseleave="$event.currentTarget.style.background='#f1f5f9'">
                                        <Edit class="w-4 h-4 text-yellow-600" />
                                    </Link>
                                    <button @click="confirmDelete(t)" title="Hapus"
                                        style="width:32px;height:32px;border-radius:8px;background:#f1f5f9;border:none;display:inline-flex;align-items:center;justify-content:center;cursor:pointer;transition:all 0.15s;"
                                        @mouseover="$event.currentTarget.style.background='#fef2f2'"
                                        @mouseleave="$event.currentTarget.style.background='#f1f5f9'">
                                        <Trash2 class="w-4 h-4 text-red-500" />
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <ConfirmModal
            :show="showConfirmModal"
            title="Hapus Tipe User"
            :message="`Apakah Anda yakin ingin menghapus tipe user '${itemToDelete?.nama_tipe}'? Tindakan ini tidak dapat dibatalkan.`"
            confirm-text="Hapus"
            cancel-text="Batal"
            @close="showConfirmModal = false"
            @confirm="processDelete"
        />

    </AuthenticatedLayout>
</template>
