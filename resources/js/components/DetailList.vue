<script setup lang="ts">
import { provide } from 'vue';

const props = withDefaults(
    defineProps<{
        labelWidth?: string;
    }>(),
    {
        labelWidth: '96px',
    },
);

provide('detailListLabelWidth', props.labelWidth);
</script>

<template>
    <dl class="divide-y divide-border/70 text-sm">
        <slot />
    </dl>
</template>
