<script setup>
import { Award } from 'lucide-vue-next';
</script>

<template>
    <div class="flex min-h-screen items-center justify-center bg-gradient-to-br from-slate-100 via-white to-teal-50 px-4 py-10 dark:from-slate-950 dark:via-slate-950 dark:to-teal-950">
        <div class="w-full max-w-md">
            <div class="mb-6 flex flex-col items-center text-center">
                <span class="mb-3 flex h-14 w-14 items-center justify-center rounded-2xl bg-teal-700 text-white shadow-lg shadow-teal-900/20 dark:bg-teal-600">
                    <Award class="h-7 w-7" />
                </span>
                <h1 class="text-xl font-extrabold tracking-tight text-slate-900 dark:text-white">Karate Statistik</h1>
                <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">Sistem pemantauan performa atlet karate</p>
            </div>

            <div class="rounded-2xl bg-white p-6 shadow-xl shadow-slate-900/5 ring-1 ring-slate-200/70 dark:bg-slate-900 dark:ring-slate-800 sm:p-8">
                <slot />
            </div>

            <p class="mt-6 text-center text-xs text-slate-400 dark:text-slate-500">
                &copy; {{ new Date().getFullYear() }} Karate Statistik
            </p>
        </div>
    </div>
</template>
