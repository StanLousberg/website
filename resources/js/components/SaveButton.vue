<script setup lang="ts">
import { Save } from 'lucide-vue-next';
import { Button } from '@/components/ui/button';

withDefaults(
    defineProps<{
        processing?: boolean;
        recentlySuccessful?: boolean;
        savedText?: string;
    }>(),
    {
        processing: false,
        recentlySuccessful: false,
    },
);
</script>

<template>
    <div class="flex items-center gap-4">
        <Transition
            enter-active-class="transition ease-in-out"
            enter-from-class="opacity-0"
            leave-active-class="transition ease-in-out"
            leave-to-class="opacity-0"
        >
            <p v-show="recentlySuccessful" class="text-sm text-muted-foreground">
                {{ savedText ?? $t('common.saved') }}
            </p>
        </Transition>

        <Button type="submit" :disabled="processing">
            <Save class="size-4" />
            <slot>{{ $t('common.save') }}</slot>
        </Button>
    </div>
</template>
