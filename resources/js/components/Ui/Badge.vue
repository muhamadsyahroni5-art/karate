<script setup>
import { computed } from 'vue';
import { badgeClasses } from '@/lib/ui';

const props = defineProps({
    tone: { type: String, default: 'slate' },
});

const classes = computed(() => badgeClasses(props.tone));
</script>

<template>
    <span :class="classes"><slot /></span>
</template>
