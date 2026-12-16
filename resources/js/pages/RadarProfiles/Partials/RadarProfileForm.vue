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
    profile: { type: Object, default: null },
    options: { type: Object, default: () => ({}) },
    method: { type: String, default: 'post' },
    submitUrl: { type: String, required: true },
});

function emptyAxis() {
    return { indicator_id: '', axis_label: '' };
}

const initialAxes = props.profile?.axes?.length
    ? props.profile.axes.map((axis) => ({
          indicator_id: axis.indicator_id,
          axis_label: axis.axis_label ?? '',
      }))
    : Array.from({ length: 6 }, () => emptyAxis());

const form = useForm({
    name: props.profile?.name ?? '',
    discipline: props.profile?.discipline ?? 'both',
    is_default: props.profile?.is_default ?? false,
    dojo_id: props.profile?.dojo_id ?? props.options?.default_dojo_id ?? '',
    axes: initialAxes,
});

const usedIds = computed(() => form.axes.map((axis) => String(axis.indicator_id)).filter(Boolean));

function indicatorOptions(axis, index) {
    const current = String(form.axes[index].indicator_id ?? '');
    const takenElsewhere = usedIds.value.filter((id, i) => id !== current && i !== index);

    return (props.options?.indicators ?? []).filter(
        (indicator) => String(indicator.value) === current || !takenElsewhere.includes(String(indicator.value)),
    );
}

function addAxis() {
    if (form.axes.length >= 8) return;
    form.axes.push(emptyAxis());
}

function removeAxis(index) {
    if (form.axes.length <= 6) return;
    form.axes.splice(index, 1);
}

function submit() {
    const payload = {
        ...form.data(),
        axes: form.axes.map((axis) => ({
            indicator_id: axis.indicator_id,
            axis_label: axis.axis_label || null,
        })),
    };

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
        <Card title="Data Profil Radar" subtitle="Profil menentukan sumbu indikator yang ditampilkan pada radar atlet">
            <div class="grid gap-5 md:grid-cols-2">
                <div class="md:col-span-2">
                    <Input v-model="form.name" label="Nama profil" required placeholder="contoh: Profil Kumite Senior" :error="form.errors.name" />
                </div>
                <Select v-model="form.discipline" label="Disiplin" required :options="options.disciplines ?? []" :error="form.errors.discipline" />
                <Select
                    v-if="options.requires_dojo"
                    v-model="form.dojo_id"
                    label="Dojo"
                    required
                    :options="options.dojos ?? []"
                    :error="form.errors.dojo_id"
                />
                <label class="flex items-center gap-2 text-sm font-medium text-slate-700 dark:text-slate-300 md:col-span-2">
                    <input v-model="form.is_default" type="checkbox" class="h-4 w-4 rounded border-slate-300 text-teal-700 focus:ring-teal-600" />
                    Jadikan profil default untuk disiplin ini
                </label>
            </div>
        </Card>

        <Card title="Sumbu Radar" subtitle="Profil radar wajib memiliki 6 sampai 8 sumbu indikator unik">
            <template #actions>
                <Button type="button" variant="secondary" size="sm" :disabled="form.axes.length >= 8" @click="addAxis">
                    <Plus class="h-4 w-4" /> Tambah Sumbu
                </Button>
            </template>

            <p v-if="form.errors.axes" class="mb-3 rounded-xl bg-rose-50 p-3 text-xs font-medium text-rose-700 dark:bg-rose-950/40 dark:text-rose-300">
                {{ form.errors.axes }}
            </p>

            <div class="space-y-3">
                <div
                    v-for="(axis, index) in form.axes"
                    :key="index"
                    class="grid gap-3 rounded-xl bg-slate-50 p-3 dark:bg-slate-800/50 sm:grid-cols-[auto_1fr_1fr_auto]"
                >
                    <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-teal-100 text-sm font-bold text-teal-700 dark:bg-teal-900/60 dark:text-teal-300">
                        {{ index + 1 }}
                    </span>
                    <Select
                        v-model="axis.indicator_id"
                        label="Indikator"
                        :options="indicatorOptions(axis, index)"
                        placeholder="— Pilih indikator —"
                        :error="form.errors[`axes.${index}.indicator_id`]"
                    />
                    <Input
                        v-model="axis.axis_label"
                        label="Label sumbu (opsional)"
                        placeholder="Default: nama indikator"
                        :error="form.errors[`axes.${index}.axis_label`]"
                    />
                    <div class="flex items-end">
                        <Button
                            type="button"
                            variant="ghost"
                            size="sm"
                            :disabled="form.axes.length <= 6"
                            @click="removeAxis(index)"
                        >
                            <Trash2 class="h-4 w-4" />
                        </Button>
                    </div>
                </div>
            </div>
        </Card>

        <div class="flex flex-wrap items-center justify-end gap-3">
            <Link :href="route('radar-profiles.index')" :class="buttonClasses('secondary')">Batal</Link>
            <Button type="submit" :disabled="form.processing">
                {{ form.processing ? 'Menyimpan...' : 'Simpan Profil Radar' }}
            </Button>
        </div>
    </form>
</template>
