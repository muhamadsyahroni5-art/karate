<script setup>
import { computed } from 'vue';
import { Link, useForm } from '@inertiajs/vue3';
import { route } from 'ziggy-js';
import Card from '@/components/Ui/Card.vue';
import Input from '@/components/Ui/Input.vue';
import Select from '@/components/Ui/Select.vue';
import Button from '@/components/Ui/Button.vue';
import { buttonClasses } from '@/lib/ui';
import { Plus, Trash2 } from 'lucide-vue-next';

const props = defineProps({
    user: { type: Object, default: null },
    options: { type: Object, default: () => ({}) },
    method: { type: String, default: 'post' },
    submitUrl: { type: String, required: true },
    cancelUrl: { type: String, required: true },
});

const form = useForm({
    name: props.user?.name ?? '',
    email: props.user?.email ?? '',
    phone: props.user?.phone ?? '',
    password: '',
    role: props.user?.role ?? 'coach',
    dojo_id: props.user?.dojo_id ?? props.options?.default_dojo_id ?? '',
    athlete_id: props.user?.athlete_id ?? '',
    guardianships: (props.user?.guardianships ?? []).map((item) => ({
        athlete_id: item.athlete_id,
        relationship: item.relationship ?? 'Wali',
    })),
});

const isParent = computed(() => form.role === 'parent');
const isAthlete = computed(() => form.role === 'athlete');
const isSelf = computed(() => props.user?.is_self === true);

function addGuardianship() {
    form.guardianships.push({ athlete_id: '', relationship: 'Wali' });
}

function removeGuardianship(index) {
    form.guardianships.splice(index, 1);
}

function submit() {
    const payload = {
        name: form.name,
        email: form.email,
        phone: form.phone || null,
        password: form.password || null,
        role: form.role,
        dojo_id: form.dojo_id || null,
        athlete_id: isAthlete.value ? form.athlete_id || null : null,
        guardianships: isParent.value
            ? form.guardianships.filter((item) => item.athlete_id)
            : [],
    };

    if (props.method === 'post' && !payload.password) {
        form.setError('password', 'Kata sandi wajib diisi.');
        return;
    }

    form.transform(() => payload);
    const options = { preserveScroll: true };

    if (props.method === 'put') {
        form.put(props.submitUrl, options);
    } else {
        form.post(props.submitUrl, options);
    }
}
</script>

<template>
    <form class="space-y-6" @submit.prevent="submit">
        <Card title="Data Pengguna" subtitle="Informasi akun, peran, dan kaitan dengan data atlet">
            <div class="grid gap-5 md:grid-cols-2">
                <Input v-model="form.name" label="Nama lengkap" required :error="form.errors.name" />
                <Input v-model="form.email" type="email" label="Email" required :error="form.errors.email" />
                <Input v-model="form.phone" label="Telepon (opsional)" :error="form.errors.phone" />
                <Input
                    v-model="form.password"
                    type="password"
                    :label="method === 'put' ? 'Kata sandi baru (opsional)' : 'Kata sandi'"
                    :required="method !== 'put'"
                    autocomplete="new-password"
                    hint="Minimal 8 karakter."
                    :error="form.errors.password"
                />
                <Select
                    v-model="form.role"
                    label="Peran"
                    required
                    :disabled="isSelf && method === 'put'"
                    :options="options.roles ?? []"
                    :error="form.errors.role"
                />
                <Select
                    v-if="options.requires_dojo"
                    v-model="form.dojo_id"
                    label="Dojo"
                    required
                    :options="options.dojos ?? []"
                    :error="form.errors.dojo_id"
                />
                <Select
                    v-if="isAthlete"
                    v-model="form.athlete_id"
                    label="Hubungkan ke atlet"
                    placeholder="— Tidak dihubungkan —"
                    :options="(options.athletes ?? []).map((a) => ({ value: a.value, label: a.label }))"
                    :error="form.errors.athlete_id"
                />
            </div>

            <div v-if="isParent" class="mt-6 border-t border-slate-100 pt-5 dark:border-slate-800">
                <div class="mb-3 flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h3 class="text-sm font-bold text-slate-900 dark:text-white">Anak / Atlet yang Diwalikan</h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400">Hubungkan akun orang tua dengan satu atau lebih atlet.</p>
                    </div>
                    <Button type="button" variant="secondary" size="sm" @click="addGuardianship">
                        <Plus class="h-4 w-4" /> Tambah
                    </Button>
                </div>

                <div class="space-y-3">
                    <div
                        v-for="(item, index) in form.guardianships"
                        :key="index"
                        class="grid gap-3 rounded-xl bg-slate-50 p-3 dark:bg-slate-800/50 sm:grid-cols-[1fr_1fr_auto]"
                    >
                        <Select
                            v-model="item.athlete_id"
                            label="Atlet"
                            :options="(options.athletes ?? []).map((a) => ({ value: a.value, label: a.label }))"
                            placeholder="— Pilih atlet —"
                            :error="form.errors[`guardianships.${index}.athlete_id`]"
                        />
                        <Input
                            v-model="item.relationship"
                            label="Hubungan"
                            placeholder="Ayah / Ibu / Wali"
                            :error="form.errors[`guardianships.${index}.relationship`]"
                        />
                        <div class="flex items-end">
                            <Button type="button" variant="ghost" size="sm" @click="removeGuardianship(index)">
                                <Trash2 class="h-4 w-4" />
                            </Button>
                        </div>
                    </div>
                    <p v-if="form.guardianships.length === 0" class="text-xs text-slate-500 dark:text-slate-400">
                        Belum ada atlet yang dihubungkan.
                    </p>
                </div>
            </div>
        </Card>

        <div class="flex flex-wrap items-center justify-end gap-3">
            <Link :href="cancelUrl" :class="buttonClasses('secondary')">Batal</Link>
            <Button type="submit" :disabled="form.processing">
                {{ form.processing ? 'Menyimpan...' : 'Simpan Pengguna' }}
            </Button>
        </div>
    </form>
</template>
