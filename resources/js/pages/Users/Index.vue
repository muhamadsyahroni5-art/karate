<script setup>
import { reactive, ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { route } from 'ziggy-js';
import AppLayout from '@/components/AppLayout.vue';
import Badge from '@/components/Ui/Badge.vue';
import Button from '@/components/Ui/Button.vue';
import Pagination from '@/components/Ui/Pagination.vue';
import { confirmAction } from '@/lib/confirm';
import { buttonClasses } from '@/lib/ui';
import { Plus, Search, Trash2 } from 'lucide-vue-next';

const props = defineProps({
    users: { type: Object, required: true },
    filters: { type: Object, default: () => ({}) },
    roles: { type: Array, default: () => [] },
});

const filter = reactive({
    search: props.filters.search ?? '',
    role: props.filters.role ?? '',
});

function applyFilters() {
    const params = Object.fromEntries(
        Object.entries(filter).filter(([, value]) => value !== '' && value !== null && value !== undefined),
    );
    router.get(route('users.index'), params, { preserveState: true, replace: true, preserveScroll: true });
}

const deletingId = ref(null);

async function destroy(user) {
    const confirmed = await confirmAction({
        title: 'Hapus Pengguna',
        message: `Hapus pengguna ${user.name}?`,
        detail: 'Akun yang dihapus tidak dapat dipulihkan. Pastikan data terkait sudah dialihkan.',
        confirmLabel: 'Hapus Pengguna',
    });

    if (!confirmed) return;

    deletingId.value = user.id;
    router.delete(route('users.destroy', user.id), {
        preserveScroll: true,
        onFinish: () => {
            deletingId.value = null;
        },
    });
}

const roleTones = { admin: 'violet', coach: 'teal', athlete: 'blue', parent: 'amber' };
</script>

<template>
    <AppLayout>
        <Head title="Pengguna" />

        <div class="mb-6 flex flex-wrap items-end justify-between gap-3">
            <div>
                <h1 class="text-2xl font-extrabold tracking-tight text-slate-900 dark:text-white">Pengguna</h1>
                <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">Kelola akun admin, pelatih, atlet, dan orang tua/wali.</p>
            </div>
            <Link :href="route('users.create')" :class="buttonClasses('primary')">
                <Plus class="h-4 w-4" /> Tambah Pengguna
            </Link>
        </div>

        <div class="mb-5 rounded-2xl bg-white p-4 shadow-sm ring-1 ring-slate-200/70 dark:bg-slate-900 dark:ring-slate-800">
            <form class="flex flex-wrap items-center gap-3" @submit.prevent="applyFilters">
                <div class="relative min-w-56 flex-1">
                    <Search class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                    <input
                        v-model="filter.search"
                        type="search"
                        placeholder="Cari nama, email, atau telepon..."
                        class="w-full rounded-xl border-0 bg-white py-2.5 pl-9 pr-3.5 text-sm text-slate-900 shadow-sm ring-1 ring-inset ring-slate-300/80 focus:ring-2 focus:ring-teal-600 dark:bg-slate-950 dark:text-white dark:ring-slate-700"
                        @keyup.enter="applyFilters"
                    />
                </div>
                <select
                    v-model="filter.role"
                    class="rounded-xl border-0 bg-white py-2.5 pl-3 pr-8 text-sm text-slate-800 shadow-sm ring-1 ring-inset ring-slate-300/80 focus:ring-2 focus:ring-teal-600 dark:bg-slate-950 dark:text-slate-100 dark:ring-slate-700"
                    @change="applyFilters"
                >
                    <option value="">Semua peran</option>
                    <option v-for="role in roles" :key="role.value" :value="role.value">{{ role.label }}</option>
                </select>
                <Button type="submit" size="sm">Cari</Button>
            </form>
        </div>

        <div class="overflow-hidden rounded-2xl bg-white shadow-sm ring-1 ring-slate-200/70 dark:bg-slate-900 dark:ring-slate-800">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-100 text-sm dark:divide-slate-800">
                    <thead class="bg-slate-50/70 dark:bg-slate-800/40">
                        <tr class="text-left text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                            <th class="px-5 py-3.5">Pengguna</th>
                            <th class="px-4 py-3.5">Peran</th>
                            <th class="px-4 py-3.5">Dojo</th>
                            <th class="px-4 py-3.5">Terdaftar</th>
                            <th class="px-5 py-3.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        <tr v-for="user in users.data" :key="user.id" class="hover:bg-slate-50/70 dark:hover:bg-slate-800/30">
                            <td class="px-5 py-3.5">
                                <p class="font-semibold text-slate-900 dark:text-white">
                                    {{ user.name }}
                                    <span v-if="user.is_self" class="ml-1 text-xs font-medium text-slate-400">(Anda)</span>
                                </p>
                                <p class="text-xs text-slate-500 dark:text-slate-400">{{ user.email }}</p>
                                <p v-if="user.phone" class="text-xs text-slate-400">{{ user.phone }}</p>
                            </td>
                            <td class="px-4 py-3.5"><Badge :tone="roleTones[user.role] ?? 'slate'">{{ user.role_label ?? '—' }}</Badge></td>
                            <td class="px-4 py-3.5 text-slate-600 dark:text-slate-300">{{ user.dojo_name ?? '—' }}</td>
                            <td class="px-4 py-3.5 text-slate-600 dark:text-slate-300">{{ user.created_at_label ?? '—' }}</td>
                            <td class="px-5 py-3.5">
                                <div class="flex items-center justify-end gap-2">
                                    <Link :href="route('users.edit', user.id)" :class="buttonClasses('secondary', 'sm')">Ubah</Link>
                                    <Button
                                        v-if="!user.is_self"
                                        variant="danger"
                                        size="sm"
                                        :disabled="deletingId === user.id"
                                        @click="destroy(user)"
                                    >
                                        <Trash2 class="h-3.5 w-3.5" />
                                    </Button>
                                </div>
                            </td>
                        </tr>
                        <tr v-if="users.data.length === 0">
                            <td colspan="5" class="px-5 py-12 text-center text-sm text-slate-500 dark:text-slate-400">Tidak ada pengguna.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div class="px-5 pb-5">
                <Pagination :paginator="users" />
            </div>
        </div>
    </AppLayout>
</template>
