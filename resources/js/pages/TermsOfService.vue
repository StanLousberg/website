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

    <div class="mx-auto max-w-4xl space-y-6">
        <div class="space-y-2">
            <h1 class="text-3xl font-semibold tracking-tight text-foreground">
                {{ $t('navigation.terms_of_service') }}
            </h1>
        </div>

        <section class="rounded-2xl border border-border/70 bg-card shadow-sm">
            <div class="flex flex-col gap-2 border-b border-border/70 p-6 sm:flex-row sm:items-start sm:justify-between">
                <h2 class="text-sm font-medium text-muted-foreground">
                    {{ $t('navigation.terms_of_service') }}
                </h2>

                <time
                    v-if="document.updatedAt"
                    :datetime="document.updatedAtIso ?? undefined"
                    class="text-sm text-muted-foreground"
                >
                    {{ $t('pages.admin_legal.last_updated') }} {{ document.updatedAt }}
                </time>
            </div>

            <div class="p-6">
                <div class="whitespace-pre-wrap text-sm leading-7 text-foreground">
                    {{ document.content }}
                </div>
            </div>
        </section>
    </div>
</template>
