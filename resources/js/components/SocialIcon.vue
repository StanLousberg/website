<script setup lang="ts">
import {
    Facebook,
    Github,
    Instagram,
    Linkedin,
    Youtube,
} from 'lucide-vue-next';
import { computed } from 'vue';

const props = withDefaults(
    defineProps<{
        platform: string;
        class?: string;
    }>(),
    {
        class: 'size-5',
    },
);

const icons = {
    github: Github,
    facebook: Facebook,
    instagram: Instagram,
    linkedin: Linkedin,
    youtube: Youtube,
} as const;

const icon = computed(() => icons[props.platform as keyof typeof icons] ?? Github);
</script>

<template>
    <component :is="icon" :class="props.class" />
</template>
