<script setup lang="ts">
withDefaults(
    defineProps<{
        title?: string;
        description?: string;
        container?: boolean;
    }>(),
    {
        container: false,
    },
);
</script>

<template>
    <section
        class="overflow-hidden rounded-xl border border-border/70 bg-card shadow-sm"
        :class="{ '@container': container }"
    >
        <div v-if="title || $slots.header" class="border-b border-border/70 p-4">
            <slot name="header">
                <h2 class="text-sm font-semibold text-foreground">{{ title }}</h2>
                <p v-if="description" class="text-sm text-muted-foreground">{{ description }}</p>
            </slot>
        </div>

        <slot />
    </section>
</template>
