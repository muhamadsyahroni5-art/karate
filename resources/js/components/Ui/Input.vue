<script setup>
defineOptions({ inheritAttrs: false });

defineProps({
    label: { type: String, default: '' },
    error: { type: String, default: '' },
    hint: { type: String, default: '' },
});

const model = defineModel({ default: '' });
</script>

<template>
    <label class="block">
        <span v-if="label" class="mb-1.5 block text-sm font-medium text-slate-700 dark:text-slate-300">
            {{ label }}
            <span v-if="$attrs.required" class="text-rose-500">*</span>
        </span>
        <input
            v-model="model"
            v-bind="$attrs"
            class="w-full rounded-xl border-0 bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-sm ring-1 ring-inset transition placeholder:text-slate-400 focus:ring-2 focus:ring-inset focus:ring-teal-600 dark:bg-slate-950 dark:text-white dark:ring-slate-700 dark:placeholder:text-slate-500 dark:focus:ring-teal-400"
            :class="error ? 'ring-rose-500 focus:ring-rose-500' : 'ring-slate-300/80'"
        />
        <span v-if="hint && !error" class="mt-1 block text-xs text-slate-500 dark:text-slate-400">{{ hint }}</span>
        <span v-if="error" class="mt-1 block text-xs font-medium text-rose-600 dark:text-rose-400">{{ error }}</span>
    </label>
</template>
