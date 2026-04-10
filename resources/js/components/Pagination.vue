<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ChevronLeft, ChevronRight } from 'lucide-vue-next';
import { computed } from 'vue';

type PaginationLink = {
    url: string | null;
    label: string;
    active: boolean;
};

const props = defineProps<{
    currentPage: number;
    lastPage: number;
    from: number | null;
    to: number | null;
    total: number;
    links: PaginationLink[];
}>();

const prevUrl = computed(() => props.links[0]?.url ?? null);
const nextUrl = computed(() => props.links[props.links.length - 1]?.url ?? null);
const pageLinks = computed(() => props.links.slice(1, -1));
</script>

<template>
    <div
        v-if="lastPage > 1"
        class="flex items-center justify-between border-t border-border/70 px-4 py-3 text-sm"
    >
        <p class="hidden text-muted-foreground @[640px]:block">
            {{ from }}–{{ to }} / {{ total }}
        </p>

        <div class="flex items-center gap-1">
            <component
                :is="prevUrl ? Link : 'span'"
                v-bind="prevUrl ? { href: prevUrl, preserveState: true, preserveScroll: true } : {}"
                :class="[
                    'flex size-8 items-center justify-center rounded-md border border-border/70 text-sm transition-colors',
                    prevUrl ? 'hover:bg-muted/50 cursor-pointer' : 'cursor-not-allowed opacity-40',
                ]"
                :aria-disabled="!prevUrl"
            >
                <ChevronLeft class="size-4" />
            </component>

            <template v-for="link in pageLinks" :key="link.label">
                <component
                    :is="link.url && !link.active ? Link : 'span'"
                    v-bind="link.url && !link.active ? { href: link.url, preserveState: true, preserveScroll: true } : {}"
                    :class="[
                        'flex size-8 items-center justify-center rounded-md text-sm transition-colors',
                        link.active
                            ? 'bg-primary text-primary-foreground font-medium'
                            : link.url
                              ? 'hover:bg-muted/50 border border-border/70 cursor-pointer'
                              : 'text-muted-foreground cursor-default',
                    ]"
                >
                    {{ link.label }}
                </component>
            </template>

            <component
                :is="nextUrl ? Link : 'span'"
                v-bind="nextUrl ? { href: nextUrl, preserveState: true, preserveScroll: true } : {}"
                :class="[
                    'flex size-8 items-center justify-center rounded-md border border-border/70 text-sm transition-colors',
                    nextUrl ? 'hover:bg-muted/50 cursor-pointer' : 'cursor-not-allowed opacity-40',
                ]"
                :aria-disabled="!nextUrl"
            >
                <ChevronRight class="size-4" />
            </component>
        </div>
    </div>
</template>
