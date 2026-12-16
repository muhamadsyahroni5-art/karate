<script setup>
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';

const props = defineProps({
    paginator: { type: Object, required: true },
});

const links = computed(() => props.paginator?.links ?? []);
</script>

<template>
    <div
        v-if="paginator && paginator.last_page > 1"
        class="mt-5 flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 pt-4 text-sm dark:border-slate-800"
    >
        <p class="text-slate-500 dark:text-slate-400">
            Menampilkan {{ paginator.from ?? 0 }}–{{ paginator.to ?? 0 }} dari {{ paginator.total }} data
        </p>
        <nav class="flex flex-wrap items-center gap-1" aria-label="Navigasi halaman">
            <template v-for="(link, index) in links" :key="index">
                <Link
                    v-if="link.url"
                    :href="link.url"
                    preserve-scroll
                    class="min-w-9 rounded-lg px-3 py-1.5 text-center font-medium transition"
                    :class="
                        link.active
                            ? 'bg-teal-700 text-white dark:bg-teal-600'
                            : 'text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800'
                    "
                    v-html="link.label"
                />
                <span
                    v-else
                    class="min-w-9 cursor-not-allowed rounded-lg px-3 py-1.5 text-center text-slate-300 dark:text-slate-600"
                    v-html="link.label"
                />
            </template>
        </nav>
    </div>
</template>
