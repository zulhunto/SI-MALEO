<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ref, computed } from 'vue';
import { useToast } from '@/Composables/useToast';

const props = defineProps({
    tipeUser: {
        type: Object,
        default: () => ({})
    },
    availablePermissions: {
        type: Array,
        default: () => []
    }
});

const { addToast } = useToast();

const form = useForm({
    role_utama: props.tipeUser.role_utama === 'waka' ? 'guru' : (props.tipeUser.role_utama || 'guru'),
    nama_tipe: props.tipeUser.nama_tipe || '',
    deskripsi: props.tipeUser.deskripsi || '',
    permissions: props.tipeUser.permissions ? [...props.tipeUser.permissions] : [],
});

// All permission keys flat
const allPermissionKeys = computed(() => {
    const keys = [];
    (props.availablePermissions || []).forEach(group => {
        (group.items || []).forEach(item => {
            keys.push(item.key);
        });
    });
    return keys;
});

const isAllSelected = computed(() => {
    return allPermissionKeys.value.length > 0 && 
           allPermissionKeys.value.every(key => form.permissions.includes(key));
});

function toggleSelectAll() {
    if (isAllSelected.value) {
        form.permissions = [];
    } else {
        form.permissions = [...allPermissionKeys.value];
    }
}

function isGroupSelected(group) {
    if (!group.items || group.items.length === 0) return false;
    return group.items.every(item => form.permissions.includes(item.key));
}

function isGroupPartiallySelected(group) {
    if (!group.items) return false;
    const count = group.items.filter(item => form.permissions.includes(item.key)).length;
    return count > 0 && count < group.items.length;
}

function toggleGroup(group) {
    if (isGroupSelected(group)) {
        const groupKeys = group.items.map(i => i.key);
        form.permissions = form.permissions.filter(k => !groupKeys.includes(k));
    } else {
        const toAdd = group.items.map(i => i.key).filter(k => !form.permissions.includes(k));
        form.permissions = [...form.permissions, ...toAdd];
    }
}

function togglePermission(key) {
    const idx = form.permissions.indexOf(key);
    if (idx > -1) {
        form.permissions.splice(idx, 1);
    } else {
        form.permissions.push(key);
    }
}

function submit() {
    form.put(route('tipe-user.update', props.tipeUser.id), {
        onSuccess: () => {
            addToast('Tipe User berhasil diperbarui!', 'success');
        },
    });
}
</script>

<template>
    <Head :title="`Edit Tipe User - ${props.tipeUser.nama_tipe}`" />
    <AuthenticatedLayout page-title="Edit Tipe User">

        <!-- Header -->
        <div class="flex items-center gap-3 mb-6">
            <Link href="/tipe-user" class="w-9 h-9 rounded-xl bg-white dark:bg-[#111827] border border-slate-200/80 dark:border-[#1f293d] inline-flex items-center justify-center text-slate-600 dark:text-slate-300 hover:border-slate-300 dark:hover:border-slate-700 transition-colors no-underline">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
            </Link>
            <div>
                <h2 class="text-xl font-extrabold text-slate-800 dark:text-slate-100 mb-0.5">Edit Tipe User: {{ props.tipeUser.nama_tipe }}</h2>
                <p class="text-xs text-slate-500 dark:text-slate-400 m-0">Perbarui informasi dan hak akses tambahan menu user</p>
            </div>
        </div>

        <form @submit.prevent="submit">
            <div class="max-w-4xl flex flex-col gap-5">
                
                <!-- Card 1: Data Identitas Tipe User -->
                <div class="bg-white dark:bg-[#111827] rounded-2xl border border-slate-200/80 dark:border-[#1f293d] shadow-xs overflow-hidden transition-colors">
                    <div class="p-4 sm:px-6 border-b border-slate-100 dark:border-[#1f293d] flex items-center justify-between">
                        <h3 class="text-sm sm:text-base font-bold text-slate-800 dark:text-slate-100 m-0">Informasi Tipe User</h3>
                        <span v-if="props.tipeUser.users_count > 0" class="text-xs text-sky-600 dark:text-sky-400 font-semibold bg-sky-50 dark:bg-sky-950/40 border border-sky-200/60 dark:border-sky-800/40 px-2.5 py-0.5 rounded-full">
                            {{ props.tipeUser.users_count }} User Menggunakan Tipe Ini
                        </span>
                    </div>

                    <div class="p-5 sm:p-6 flex flex-col gap-4">
                        <div>
                            <label class="block text-[13px] font-semibold text-slate-700 dark:text-slate-200 mb-1.5">
                                Role Utama <span class="text-rose-500">*</span>
                            </label>
                            <select v-model="form.role_utama" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 dark:border-[#1f293d] text-[13px] text-slate-800 dark:text-slate-200 bg-white dark:bg-[#162032] outline-none focus:border-[#499a13] transition-colors">
                                <option value="guru">Guru</option>
                                <option value="operator">Operator</option>
                            </select>
                            <p v-if="form.errors.role_utama" class="mt-1 text-xs text-rose-500">{{ form.errors.role_utama }}</p>
                        </div>
                        
                        <div>
                            <label class="block text-[13px] font-semibold text-slate-700 dark:text-slate-200 mb-1.5">
                                Nama Tipe / Penugasan <span class="text-rose-500">*</span>
                            </label>
                            <input v-model="form.nama_tipe" type="text" placeholder="Contoh: Operator Inventaris, Koordinator Mapel, dll." 
                                class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 dark:border-[#1f293d] text-[13px] text-slate-800 dark:text-slate-200 bg-white dark:bg-[#162032] outline-none focus:border-[#499a13] transition-colors" />
                            <p v-if="form.errors.nama_tipe" class="mt-1 text-xs text-rose-500">{{ form.errors.nama_tipe }}</p>
                        </div>

                        <div>
                            <label class="block text-[13px] font-semibold text-slate-700 dark:text-slate-200 mb-1.5">
                                Deskripsi Tugas
                            </label>
                            <textarea v-model="form.deskripsi" rows="2" placeholder="Tuliskan keterangan singkat tugas dan wewenang tipe operator ini..."
                                class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 dark:border-[#1f293d] text-[13px] text-slate-800 dark:text-slate-200 bg-white dark:bg-[#162032] outline-none focus:border-[#499a13] resize-y transition-colors"></textarea>
                            <p v-if="form.errors.deskripsi" class="mt-1 text-xs text-rose-500">{{ form.errors.deskripsi }}</p>
                        </div>
                    </div>
                </div>

                <!-- Card 2: Checklist Hak Akses Menu -->
                <div class="bg-white dark:bg-[#111827] rounded-2xl border border-slate-200/80 dark:border-[#1f293d] shadow-xs overflow-hidden transition-colors">
                    <div class="p-4 sm:px-6 border-b border-slate-100 dark:border-[#1f293d] flex items-center justify-between flex-wrap gap-3">
                        <div>
                            <h3 class="text-sm sm:text-base font-bold text-slate-800 dark:text-slate-100 m-0 mb-0.5">Hak Akses Menu AppSidebar</h3>
                            <p class="text-xs text-slate-500 dark:text-slate-400 m-0">Centang halaman dan menu yang boleh dibuka oleh operator tipe ini</p>
                        </div>

                        <div class="flex items-center gap-3">
                            <span class="text-xs text-slate-500 dark:text-slate-400">
                                <strong class="text-slate-800 dark:text-slate-200">{{ form.permissions.length }}</strong> dari {{ allPermissionKeys.length }} menu dipilih
                            </span>
                            <button type="button" @click="toggleSelectAll"
                                class="px-3 py-1.5 rounded-lg border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] text-xs font-semibold text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-[#1f293d] cursor-pointer transition-colors">
                                {{ isAllSelected ? 'Batalkan Semua' : 'Pilih Semua' }}
                            </button>
                        </div>
                    </div>

                    <p v-if="form.errors.permissions" class="p-4 mb-0 text-xs text-rose-600 dark:text-rose-400 font-semibold bg-rose-50 dark:bg-rose-950/40 border-b border-rose-100 dark:border-rose-900/50">
                        {{ form.errors.permissions }}
                    </p>

                    <div class="p-5 sm:p-6 flex flex-col gap-4">
                        <div v-for="group in availablePermissions" :key="group.group"
                            class="border border-slate-200/80 dark:border-[#1f293d] rounded-xl overflow-hidden bg-white dark:bg-[#111827]">
                            
                            <!-- Group Title & Select All Group -->
                            <div class="px-4 py-2.5 bg-slate-50 dark:bg-[#162032] border-b border-slate-200/80 dark:border-[#1f293d] flex items-center justify-between">
                                <label class="flex items-center gap-2 cursor-pointer m-0">
                                    <input type="checkbox" :checked="isGroupSelected(group)" :indeterminate.prop="isGroupPartiallySelected(group)" @change="toggleGroup(group)"
                                        class="w-4 h-4 rounded text-[#499a13] focus:ring-[#499a13] accent-[#499a13] cursor-pointer" />
                                    <span class="text-xs font-bold text-slate-700 dark:text-slate-200 tracking-wide">
                                        {{ group.group }}
                                    </span>
                                </label>
                                <span class="text-[11px] font-semibold text-slate-400 dark:text-slate-500">
                                    {{ (group.items || []).filter(i => form.permissions.includes(i.key)).length }}/{{ (group.items || []).length }}
                                </span>
                            </div>

                            <!-- Group Items List -->
                            <div class="p-2 sm:p-3 grid grid-cols-1 md:grid-cols-2 gap-1.5">
                                <label v-for="item in group.items" :key="item.key"
                                    class="flex items-start gap-2.5 p-2.5 rounded-lg cursor-pointer hover:bg-slate-50 dark:hover:bg-[#162032] transition-colors">
                                    
                                    <input type="checkbox" :value="item.key" v-model="form.permissions"
                                        class="w-4 h-4 rounded text-[#499a13] focus:ring-[#499a13] accent-[#499a13] cursor-pointer mt-0.5 shrink-0" />
                                    
                                    <div class="min-w-0">
                                        <p class="text-[13px] font-semibold text-slate-800 dark:text-slate-200 m-0 mb-0.5 truncate">
                                            {{ item.label }}
                                        </p>
                                        <p class="text-[11px] text-slate-400 dark:text-slate-500 m-0 leading-tight line-clamp-2">
                                            {{ item.description }}
                                        </p>
                                    </div>
                                </label>
                            </div>

                        </div>
                    </div>

                    <!-- Footer Action Buttons -->
                    <div class="p-4 sm:px-6 border-t border-slate-100 dark:border-[#1f293d] flex justify-end gap-2.5 bg-slate-50/50 dark:bg-[#162032]/40">
                        <Link href="/tipe-user" 
                            class="px-5 py-2 rounded-xl border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] text-[13px] font-semibold text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-[#1f293d] no-underline transition-colors">
                            Batal
                        </Link>
                        <button type="submit" :disabled="form.processing"
                            class="px-6 py-2 rounded-xl bg-[#499a13] hover:bg-[#3f8410] text-white text-[13px] font-bold border-none cursor-pointer shadow-xs transition-colors flex items-center gap-2 disabled:opacity-50">
                            <span v-if="form.processing" class="w-3.5 h-3.5 border-2 border-white border-t-transparent rounded-full animate-spin"></span>
                            {{ form.processing ? 'Menyimpan...' : 'Simpan Perubahan' }}
                        </button>
                    </div>

                </div>

            </div>
        </form>

    </AuthenticatedLayout>
</template>
