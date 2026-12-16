<script setup>
defineProps({
    title: { type: String, default: '' },
    subtitle: { type: String, default: '' },
    padding: { type: String, default: 'p-5 sm:p-6' },
    noBorder: { type: Boolean, default: false },
});
</script>

<template>
    <section
        class="rounded-2xl bg-white shadow-sm ring-1 ring-slate-200/70 dark:bg-slate-900 dark:ring-slate-800"
        :class="[padding, noBorder ? 'ring-0 shadow-none' : '']"
    >
        <header v-if="title || $slots.header || $slots.actions" class="mb-4 flex flex-wrap items-start justify-between gap-3">
            <div>
                <slot name="header">
                    <h2 class="text-base font-bold text-slate-900 dark:text-white">{{ title }}</h2>
                    <p v-if="subtitle" class="mt-1 text-sm text-slate-500 dark:text-slate-400">{{ subtitle }}</p>
                </slot>
            </div>
            <div v-if="$slots.actions" class="flex flex-wrap items-center gap-2">
                <slot name="actions" />
            </div>
        </header>
        <slot />
    </section>
</template>
