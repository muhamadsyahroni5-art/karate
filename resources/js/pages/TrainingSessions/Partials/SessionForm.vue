<script setup>
import { Link, useForm } from '@inertiajs/vue3';
import Card from '@/components/Ui/Card.vue';
import Input from '@/components/Ui/Input.vue';
import Select from '@/components/Ui/Select.vue';
import Textarea from '@/components/Ui/Textarea.vue';
import Button from '@/components/Ui/Button.vue';
import { buttonClasses } from '@/lib/ui';

const props = defineProps({
    session: { type: Object, default: null },
    options: { type: Object, default: () => ({}) },
    defaultDate: { type: String, default: '' },
    method: { type: String, default: 'post' },
    submitUrl: { type: String, required: true },
    cancelUrl: { type: String, required: true },
});

const form = useForm({
    session_date: props.session?.session_date ?? props.defaultDate ?? new Date().toISOString().slice(0, 10),
    start_time: props.session?.start_time ?? '',
    session_type: props.session?.session_type ?? 'kihon',
    duration_min: props.session?.duration_min ?? 90,
    notes: props.session?.notes ?? '',
    coach_id: props.session?.coach_id ?? props.options?.current_user_id ?? '',
    dojo_id: props.session?.dojo_id ?? props.options?.default_dojo_id ?? '',
});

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
        <Card title="Detail Sesi Latihan" subtitle="Isi informasi sesi, setelah itu Anda dapat mengisi kehadiran dan RPE atlet">
            <div class="grid gap-5 md:grid-cols-2">
                <Input v-model="form.session_date" type="date" label="Tanggal sesi" required :error="form.errors.session_date" />
                <Input
                    v-model="form.start_time"
                    type="time"
                    label="Jam mulai (opsional)"
                    hint="Dipakai untuk membuka pengisian RPE atlet 30 menit setelah sesi selesai."
                    :error="form.errors.start_time"
                />
                <Select v-model="form.session_type" label="Jenis latihan" required :options="options.sessionTypes ?? []" :error="form.errors.session_type" />
                <Input
                    v-model="form.duration_min"
                    type="number"
                    min="15"
                    max="600"
                    label="Durasi latihan (menit)"
                    required
                    hint="Dipakai untuk menghitung beban sRPE = durasi × RPE."
                    :error="form.errors.duration_min"
                />
                <Select
                    v-model="form.coach_id"
                    label="Pelatih penanggung jawab"
                    :options="options.coaches ?? []"
                    placeholder="— Saya sendiri —"
                    :error="form.errors.coach_id"
                />
                <Select
                    v-if="options.requires_dojo"
                    v-model="form.dojo_id"
                    label="Dojo"
                    required
                    :options="options.dojos ?? []"
                    :error="form.errors.dojo_id"
                />
                <div class="md:col-span-2">
                    <Textarea v-model="form.notes" label="Catatan sesi (opsional)" rows="3" placeholder="Materi latihan, fokus, atau catatan lain..." :error="form.errors.notes" />
                </div>
            </div>
        </Card>

        <div class="flex flex-wrap items-center justify-end gap-3">
            <Link :href="cancelUrl" :class="buttonClasses('secondary')">Batal</Link>
            <Button type="submit" :disabled="form.processing">
                {{ form.processing ? 'Menyimpan...' : 'Simpan Sesi' }}
            </Button>
        </div>
    </form>
</template>
