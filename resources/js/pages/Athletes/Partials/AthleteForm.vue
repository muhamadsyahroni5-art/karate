<script setup>
import { computed, ref } from 'vue';
import { Link, useForm } from '@inertiajs/vue3';
import { route } from 'ziggy-js';
import Card from '@/components/Ui/Card.vue';
import Input from '@/components/Ui/Input.vue';
import Select from '@/components/Ui/Select.vue';
import Button from '@/components/Ui/Button.vue';
import { buttonClasses } from '@/lib/ui';
import { Plus, Trash2, Upload } from 'lucide-vue-next';

const props = defineProps({
    athlete: { type: Object, default: null },
    options: { type: Object, default: () => ({}) },
    method: { type: String, default: 'post' },
    submitUrl: { type: String, required: true },
    cancelUrl: { type: String, required: true },
});

const form = useForm({
    full_name: props.athlete?.full_name ?? '',
    birth_date: props.athlete?.birth_date ?? '',
    gender: props.athlete?.gender ?? 'M',
    weight_kg: props.athlete?.weight_kg ?? '',
    belt_rank: props.athlete?.belt_rank ?? 'Putih',
    discipline: props.athlete?.discipline ?? 'both',
    status: props.athlete?.status ?? 'active',
    load_spike_threshold: props.athlete?.load_spike_threshold ?? '',
    load_spike_min_load: props.athlete?.load_spike_min_load ?? '',
    coach_id: props.athlete?.coach_id ?? '',
    user_id: props.athlete?.user_id ?? '',
    dojo_id: props.athlete?.dojo_id ?? props.options?.default_dojo_id ?? '',
    photo: null,
    guardians: (props.athlete?.guardians ?? []).map((guardian) => ({
        user_id: guardian.user_id,
        relationship: guardian.relationship ?? 'Wali',
    })),
});

const photoPreview = ref(props.athlete?.photo_url ?? null);

function onPhotoChange(event) {
    const file = event.target.files?.[0] ?? null;
    form.photo = file;

    if (photoPreview.value?.startsWith('blob:')) {
        URL.revokeObjectURL(photoPreview.value);
    }

    photoPreview.value = file ? URL.createObjectURL(file) : props.athlete?.photo_url ?? null;
}

function addGuardian() {
    form.guardians.push({ user_id: '', relationship: 'Wali' });
}

function removeGuardian(index) {
    form.guardians.splice(index, 1);
}

function submit() {
    const options = { forceFormData: true, preserveScroll: true };

    if (props.method === 'put') {
        form.put(props.submitUrl, options);
    } else {
        form.post(props.submitUrl, options);
    }
}

const parentUsers = computed(() => props.options?.parentUsers ?? []);
</script>

<template>
    <form class="space-y-6" @submit.prevent="submit">
        <Card title="Identitas Atlet" subtitle="Data dasar profil atlet">
            <div class="grid gap-5 md:grid-cols-2">
                <div class="md:col-span-2">
                    <Input v-model="form.full_name" label="Nama lengkap" required :error="form.errors.full_name" placeholder="Nama lengkap atlet" />
                </div>
                <Input v-model="form.birth_date" type="date" label="Tanggal lahir" required :error="form.errors.birth_date" />
                <Select v-model="form.gender" label="Jenis kelamin" required :options="options.genders ?? []" :error="form.errors.gender" />
                <Input v-model="form.weight_kg" type="number" step="0.01" min="10" max="300" label="Berat badan (kg)" required :error="form.errors.weight_kg" />
                <Select v-model="form.belt_rank" label="Sabuk" required :options="(options.belts ?? []).map((b) => ({ value: b, label: b }))" :error="form.errors.belt_rank" />
                <Select v-model="form.discipline" label="Disiplin" required :options="options.disciplines ?? []" :error="form.errors.discipline" />
                <Select v-model="form.status" label="Status atlet" required :options="options.statuses ?? []" :error="form.errors.status" />
                <Select
                    v-if="options.requires_dojo"
                    v-model="form.dojo_id"
                    label="Dojo"
                    required
                    :options="options.dojos ?? []"
                    :error="form.errors.dojo_id"
                />
                <Select
                    v-model="form.coach_id"
                    label="Pelatih"
                    placeholder="— Pilih pelatih —"
                    :options="options.coaches ?? []"
                    :error="form.errors.coach_id"
                />
                <Select
                    v-model="form.user_id"
                    label="Akun atlet"
                    placeholder="— Tidak dihubungkan —"
                    :options="options.athleteUsers ?? []"
                    hint="Hubungkan dengan akun pengguna berperan atlet agar bisa login dan melihat dasbor."
                    :error="form.errors.user_id"
                />

                <div class="md:col-span-2">
                    <p class="mb-1.5 text-sm font-medium text-slate-700 dark:text-slate-300">Foto atlet</p>
                    <div class="flex flex-wrap items-center gap-4">
                        <img v-if="photoPreview" :src="photoPreview" alt="Pratinjau foto" class="h-20 w-20 rounded-2xl object-cover ring-2 ring-slate-200 dark:ring-slate-700" />
                        <span v-else class="flex h-20 w-20 items-center justify-center rounded-2xl bg-slate-100 text-slate-400 dark:bg-slate-800">
                            <Upload class="h-6 w-6" />
                        </span>
                        <label class="cursor-pointer rounded-xl bg-white px-4 py-2 text-sm font-semibold text-slate-700 ring-1 ring-slate-200 transition hover:bg-slate-50 dark:bg-slate-900 dark:text-slate-200 dark:ring-slate-700">
                            Pilih foto
                            <input type="file" accept="image/*" class="sr-only" @change="onPhotoChange" />
                        </label>
                        <p class="text-xs text-slate-500 dark:text-slate-400">Format gambar, maksimal 2 MB.</p>
                    </div>
                    <p v-if="form.errors.photo" class="mt-1 text-xs font-medium text-rose-600">{{ form.errors.photo }}</p>
                </div>
            </div>
        </Card>

        <Card title="Ambang Beban Latihan (Opsional)" subtitle="Sesuaikan peringatan lonjakan beban untuk atlet ini">
            <div class="grid gap-5 md:grid-cols-2">
                <Input
                    v-model="form.load_spike_threshold"
                    type="number"
                    step="0.01"
                    min="0.05"
                    max="1"
                    label="Ambang lonjakan (desimal)"
                    placeholder="0.30"
                    hint="Contoh 0.30 = peringatan bila beban 7 hari naik lebih dari 30% dibanding rata-rata 28 hari. Kosongkan untuk memakai default atau ambang otomatis dari riwayat atlet."
                    :error="form.errors.load_spike_threshold"
                />
                <Input
                    v-model="form.load_spike_min_load"
                    type="number"
                    min="0"
                    max="20000"
                    label="Ambang beban baru (AU)"
                    placeholder="1800"
                    hint="Dipakai saat belum ada baseline 28 hari. Kosongkan untuk memakai default aplikasi."
                    :error="form.errors.load_spike_min_load"
                />
            </div>
        </Card>

        <Card title="Orang Tua / Wali" subtitle="Hubungkan akun orang tua atau wali dengan atlet ini">
            <div class="space-y-3">
                <div v-for="(guardian, index) in form.guardians" :key="index" class="grid gap-3 rounded-xl bg-slate-50 p-3 dark:bg-slate-800/50 sm:grid-cols-[1fr_1fr_auto]">
                    <Select
                        v-model="guardian.user_id"
                        label="Akun orang tua/wali"
                        :options="parentUsers"
                        placeholder="— Pilih akun —"
                        :error="form.errors[`guardians.${index}.user_id`]"
                    />
                    <Input
                        v-model="guardian.relationship"
                        label="Hubungan"
                        placeholder="Ayah / Ibu / Wali"
                        :error="form.errors[`guardians.${index}.relationship`]"
                    />
                    <div class="flex items-end">
                        <Button type="button" variant="ghost" size="sm" @click="removeGuardian(index)">
                            <Trash2 class="h-4 w-4" /> Hapus
                        </Button>
                    </div>
                </div>

                <Button type="button" variant="secondary" size="sm" :disabled="parentUsers.length === 0" @click="addGuardian">
                    <Plus class="h-4 w-4" /> Tambah orang tua/wali
                </Button>
                <p v-if="parentUsers.length === 0" class="text-xs text-slate-500 dark:text-slate-400">
                    Belum ada akun berperan orang tua/wali di dojo ini.
                </p>
            </div>
        </Card>

        <div class="flex flex-wrap items-center justify-end gap-3">
            <Link :href="cancelUrl" :class="buttonClasses('secondary')">Batal</Link>
            <Button type="submit" :disabled="form.processing">
                {{ form.processing ? 'Menyimpan...' : 'Simpan Data Atlet' }}
            </Button>
        </div>
    </form>
</template>
