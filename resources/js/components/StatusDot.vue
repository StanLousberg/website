<script setup lang="ts">
defineProps<{
    active: boolean;
}>();
</script>

<template>
    <span
        class="size-2.5 rounded-full shrink-0"
        :class="active ? 'bg-emerald-500' : 'bg-rose-500'"
        aria-hidden="true"
    />
</template>
