<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Button } from '@/components/ui/button';
import type { ButtonVariants } from '@/components/ui/button';

const props = withDefaults(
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
    <Button :variant="props.variant" :size="props.size" :class="props.class" as-child>
        <Link :href="props.href" class="inline-flex items-center gap-1.5">
            <slot />
        </Link>
    </Button>
</template>
