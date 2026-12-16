<script setup>
import { computed, onBeforeUnmount, onMounted } from 'vue';
import { AlertTriangle, CheckCircle2, HelpCircle } from 'lucide-vue-next';
import Button from './Button.vue';
import Modal from './Modal.vue';
import { confirmState, settleConfirm } from '@/lib/confirm';

const icon = computed(() => {
    if (confirmState.tone === 'primary') {
        return CheckCircle2;
    }

    if (confirmState.tone === 'amber') {
        return HelpCircle;
    }

    return AlertTriangle;
});

const iconClasses = computed(() => {
    if (confirmState.tone === 'primary') {
        return 'bg-teal-50 text-teal-700 dark:bg-teal-950/50 dark:text-teal-300';
    }

    if (confirmState.tone === 'amber') {
        return 'bg-amber-50 text-amber-700 dark:bg-amber-950/50 dark:text-amber-300';
    }

    return 'bg-rose-50 text-rose-700 dark:bg-rose-950/50 dark:text-rose-300';
});

const confirmVariant = computed(() => {
    if (confirmState.tone === 'primary') {
        return 'primary';
    }

    if (confirmState.tone === 'amber') {
        return 'amber';
    }

    return 'danger';
});

function onKeydown(event) {
    if (!confirmState.open) {
        return;
    }

    if (event.key === 'Escape') {
        event.preventDefault();
        settleConfirm(false);
    }
}

onMounted(() => window.addEventListener('keydown', onKeydown));
onBeforeUnmount(() => window.removeEventListener('keydown', onKeydown));
</script>

<template>
    <Modal
        :show="confirmState.open"
        :title="confirmState.title"
        max-width="max-w-md"
        @update:show="(value) => !value && settleConfirm(false)"
    >
        <div class="space-y-5">
            <div class="flex items-start gap-3">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full" :class="iconClasses">
                    <component :is="icon" class="h-5 w-5" />
                </span>
                <div class="min-w-0 space-y-1">
                    <p class="text-sm font-medium text-slate-700 dark:text-slate-200">{{ confirmState.message }}</p>
                    <p v-if="confirmState.detail" class="text-xs leading-relaxed text-slate-500 dark:text-slate-400">
                        {{ confirmState.detail }}
                    </p>
                </div>
            </div>

            <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                <Button type="button" variant="secondary" autofocus @click="settleConfirm(false)">
                    {{ confirmState.cancelLabel }}
                </Button>
                <Button type="button" :variant="confirmVariant" @click="settleConfirm(true)">
                    {{ confirmState.confirmLabel }}
                </Button>
            </div>
        </div>
    </Modal>
</template>
