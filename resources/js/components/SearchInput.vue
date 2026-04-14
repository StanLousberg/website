<script setup lang="ts">
import { Search } from 'lucide-vue-next';
import { Input } from '@/components/ui/input';

defineProps<{
    placeholder?: string;
}>();

const model = defineModel<string>({ default: '' });
</script>

<template>
    <div class="relative min-w-0">
        <Search
            class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
            aria-hidden="true"
        />
        <Input v-model="model" :placeholder="placeholder" class="pl-9" />
    </div>
</template>
