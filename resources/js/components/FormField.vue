<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import { Label } from '@/components/ui/label';

defineProps<{
    id: string;
    label: string;
    error?: string;
}>();
</script>

<template>
    <div class="space-y-2">
        <Label :for="id">{{ label }}</Label>
        <slot />
        <InputError v-if="error" :message="error" />
    </div>
</template>
