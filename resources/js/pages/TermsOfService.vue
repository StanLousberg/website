<script setup lang="ts">
import { Head } from '@inertiajs/vue3';

defineProps<{
    document: {
        content: string;
        updatedAt: string | null;
        updatedAtIso: string | null;
    };
}>();
</script>

<template>
    <Head :title="$t('navigation.terms_of_service')" />

    <div class="mx-auto max-w-3xl">
        <header class="mb-8 space-y-2">
            <h1 class="text-3xl font-semibold tracking-tight text-foreground">
                {{ $t('navigation.terms_of_service') }}
            </h1>

            <p
                v-if="document.updatedAt"
                class="text-sm text-muted-foreground"
            >
                {{ $t('pages.admin_legal.last_updated') }}
                <time :datetime="document.updatedAtIso ?? undefined">
                    {{ document.updatedAt }}
                </time>
            </p>
        </header>

        <article
            class="prose prose-neutral dark:prose-invert max-w-none text-sm leading-7"
        >
            <div class="whitespace-pre-wrap">
                {{ document.content }}
            </div>
        </article>
    </div>
</template>