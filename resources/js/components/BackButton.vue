<script setup lang="ts">
import { ArrowLeft } from 'lucide-vue-next';
import LinkButton from '@/components/LinkButton.vue';

defineProps<{
    href: string;
}>();
</script>

<template>
    <LinkButton :href="href">
        <ArrowLeft class="size-4" />
        <slot />
    </LinkButton>
</template>
