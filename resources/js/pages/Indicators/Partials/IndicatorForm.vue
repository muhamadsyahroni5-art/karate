<script setup>
import { Link, useForm } from '@inertiajs/vue3';
import { route } from 'ziggy-js';
import Card from '@/components/Ui/Card.vue';
import Input from '@/components/Ui/Input.vue';
import Select from '@/components/Ui/Select.vue';
import Textarea from '@/components/Ui/Textarea.vue';
import Button from '@/components/Ui/Button.vue';
import { buttonClasses } from '@/lib/ui';
import { Plus, Trash2 } from 'lucide-vue-next';

const props = defineProps({
    indicator: { type: Object, default: null },
    categories: { type: Array, default: () => [] },
    options: { type: Object, default: () => ({}) },
    method: { type: String, default: 'post' },
    submitUrl: { type: String, required: true },
});

const defaultNorm = () => ({
    id: null,
    gender: 'ALL',
    age_min: 0,
    age_max: 99,
    weight_class: '',
    worst_value: 0,
    best_value: 100,
});

const form = useForm({
    category_id: props.indicator?.category_id ?? props.categories[0]?.value ?? '',
    code: props.indicator?.code ?? '',
    name: props.indicator?.name ?? '',
    unit: props.indicator?.unit ?? 'skor',
    guidance: props.indicator?.guidance ?? '',
    direction: props.indicator?.direction ?? 'higher_is_better',
    input_type: props.indicator?.input_type ?? 'measured',
    discipline_scope: props.indicator?.discipline_scope ?? 'all',
    default_weight: props.indicator?.default_weight ?? 1,
    is_active: props.indicator?.is_active ?? true,
    norms: props.indicator ? (props.indicator.norms ?? []).map((norm) => ({ ...norm, weight_class: norm.weight_class ?? '' })) : [defaultNorm()],
});

function addNorm() {
    form.norms.push(defaultNorm());
}

function removeNorm(index) {
    form.norms.splice(index, 1);
}

function submit() {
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
        <Card title="Data Indikator" subtitle="Definisi indikator, cara pengukuran, dan bobot skor">
            <div class="grid gap-5 md:grid-cols-2">
                <Select v-model="form.category_id" label="Kategori" required :options="categories" :error="form.errors.category_id" />
                <Input v-model="form.code" label="Kode indikator" required placeholder="contoh: speed" hint="Huruf, angka, tanda hubung, atau garis bawah." :error="form.errors.code" />
                <Input v-model="form.name" label="Nama indikator" required placeholder="contoh: Kecepatan" :error="form.errors.name" />
                <Input v-model="form.unit" label="Satuan" required placeholder="detik / cm / skor / persen" :error="form.errors.unit" />
                <Select v-model="form.direction" label="Arah nilai" required :options="options.directions ?? []" :error="form.errors.direction" />
                <Select v-model="form.input_type" label="Tipe input" required :options="options.inputTypes ?? []" :error="form.errors.input_type" />
                <Select v-model="form.discipline_scope" label="Cakupan disiplin" required :options="options.scopes ?? []" :error="form.errors.discipline_scope" />
                <Input v-model="form.default_weight" type="number" step="0.1" min="0.1" max="10" label="Bobot bawaan" required :error="form.errors.default_weight" />
                <div class="md:col-span-2">
                    <Textarea v-model="form.guidance" label="Panduan pengukuran" rows="3" placeholder="Jelaskan cara mengukur nilai mentah indikator ini..." :error="form.errors.guidance" />
                </div>
                <label class="flex items-center gap-2 text-sm font-medium text-slate-700 dark:text-slate-300">
                    <input v-model="form.is_active" type="checkbox" class="h-4 w-4 rounded border-slate-300 text-teal-700 focus:ring-teal-600" />
                    Indikator aktif digunakan
                </label>
            </div>
        </Card>

        <Card title="Norma Normalisasi" subtitle="Rentang nilai terburuk ke nilai terbaik dipakai untuk mengonversi nilai mentah ke skor 0–100. Rumus bekerja untuk kedua arah indikator.">
            <template #actions>
                <Button type="button" variant="secondary" size="sm" @click="addNorm"><Plus class="h-4 w-4" /> Tambah Norma</Button>
            </template>

            <div v-if="form.norms.length === 0" class="rounded-xl bg-slate-50 p-5 text-center text-sm text-slate-500 dark:bg-slate-800/50 dark:text-slate-400">
                Belum ada norma. Tambahkan minimal satu norma agar indikator dapat dinilai.
            </div>

            <div class="space-y-3">
                <div v-for="(norm, index) in form.norms" :key="index" class="rounded-xl bg-slate-50 p-4 dark:bg-slate-800/50">
                    <div class="grid gap-3 md:grid-cols-3 xl:grid-cols-6">
                        <Select v-model="norm.gender" label="Jenis kelamin" :options="options.genders ?? []" :error="form.errors[`norms.${index}.gender`]" />
                        <Input v-model="norm.age_min" type="number" min="0" max="120" label="Usia min" :error="form.errors[`norms.${index}.age_min`]" />
                        <Input v-model="norm.age_max" type="number" min="0" max="120" label="Usia maks" :error="form.errors[`norms.${index}.age_max`]" />
                        <Input v-model="norm.weight_class" label="Kelas berat (opsional)" placeholder="<=50 / 50-60" :error="form.errors[`norms.${index}.weight_class`]" />
                        <Input v-model="norm.worst_value" type="number" step="any" label="Nilai terburuk" :error="form.errors[`norms.${index}.worst_value`]" />
                        <div class="flex items-end gap-2">
                            <Input v-model="norm.best_value" type="number" step="any" label="Nilai terbaik" class="flex-1" :error="form.errors[`norms.${index}.best_value`]" />
                            <Button type="button" variant="ghost" size="sm" @click="removeNorm(index)"><Trash2 class="h-4 w-4" /></Button>
                        </div>
                    </div>
                </div>
            </div>
        </Card>

        <div class="flex flex-wrap items-center justify-end gap-3">
            <Link :href="route('indicators.index')" :class="buttonClasses('secondary')">Batal</Link>
            <Button type="submit" :disabled="form.processing">
                {{ form.processing ? 'Menyimpan...' : 'Simpan Indikator' }}
            </Button>
        </div>
    </form>
</template>
