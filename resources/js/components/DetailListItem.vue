<script setup lang="ts">
import { inject } from 'vue';

const props = withDefaults(
    defineProps<{
        label: string;
        labelWidth?: string;
        align?: 'left' | 'right';
    }>(),
    {
        align: 'right',
    },
);

const inheritedLabelWidth = inject<string>('detailListLabelWidth', '96px');
const resolvedLabelWidth = props.labelWidth ?? inheritedLabelWidth;
</script>

<template>
    <div
        class="grid items-center gap-3 p-4"
        :style="{ gridTemplateColumns: `${resolvedLabelWidth} minmax(0, 1fr)` }"
    >
        <dt class="text-muted-foreground">{{ label }}</dt>
        <dd
            class="min-w-0 font-medium text-foreground"
            :class="align === 'right' ? 'text-right' : ''"
        >
            <slot />
        </dd>
    </div>
</template>
