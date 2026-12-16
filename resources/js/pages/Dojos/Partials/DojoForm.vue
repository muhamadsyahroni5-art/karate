<script setup>
import { Link, useForm } from '@inertiajs/vue3';
import Card from '@/components/Ui/Card.vue';
import Input from '@/components/Ui/Input.vue';
import Button from '@/components/Ui/Button.vue';
import { buttonClasses } from '@/lib/ui';

const props = defineProps({
    dojo: { type: Object, default: null },
    method: { type: String, default: 'post' },
    submitUrl: { type: String, required: true },
});

const form = useForm({
    name: props.dojo?.name ?? '',
    city: props.dojo?.city ?? '',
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
        <Card title="Data Dojo">
            <div class="grid gap-5 md:grid-cols-2">
                <Input v-model="form.name" label="Nama dojo" required placeholder="contoh: Dojo Karate Bandung" :error="form.errors.name" />
                <Input v-model="form.city" label="Kota (opsional)" placeholder="Bandung" :error="form.errors.city" />
            </div>
        </Card>

        <div class="flex flex-wrap items-center justify-end gap-3">
            <Link :href="route('dojos.index')" :class="buttonClasses('secondary')">Batal</Link>
            <Button type="submit" :disabled="form.processing">
                {{ form.processing ? 'Menyimpan...' : 'Simpan Dojo' }}
            </Button>
        </div>
    </form>
</template>
