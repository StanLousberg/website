<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Button } from '@/components/ui/button';
import type { ButtonVariants } from '@/components/ui/button';

withDefaults(
    defineProps<{
        href: string;
        variant?: ButtonVariants['variant'];
        size?: ButtonVariants['size'];
        class?: string;
    }>(),
    {
        variant: 'outline',
        size: 'sm',
    },
);
</script>

<template>
    <Button :variant="variant" :size="size" :class="class" as-child>
        <Link :href="href" class="inline-flex items-center gap-1.5">
            <slot />
        </Link>
    </Button>
</template>
