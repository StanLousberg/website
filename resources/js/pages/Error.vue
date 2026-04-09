<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import AppLogoIcon from '@/components/AppLogoIcon.vue';
import { Button } from '@/components/ui/button';
import { home } from '@/routes';

const props = defineProps<{
    status: number;
}>();

const titleKey = computed(() => {
    switch (props.status) {
        case 403:
            return 'pages.error.403.title';
        case 404:
            return 'pages.error.404.title';
        case 500:
            return 'pages.error.500.title';
        case 503:
            return 'pages.error.503.title';
        default:
            return 'pages.error.default.title';
    }
});

const descriptionKey = computed(() => {
    switch (props.status) {
        case 403:
            return 'pages.error.403.description';
        case 404:
            return 'pages.error.404.description';
        case 500:
            return 'pages.error.500.description';
        case 503:
            return 'pages.error.503.description';
        default:
            return 'pages.error.default.description';
    }
});

const action = {
    label: 'common.home',
    href: home(),
};

const goBack = (): void => {
    window.history.back();
};
</script>

<template>
    <Head :title="`${status} ${$t(titleKey)}`" />

    <div class="flex min-h-svh items-center justify-center bg-background px-6 py-12">
        <div class="w-full max-w-xl mx-auto">
            <div class="rounded-xl border bg-card shadow-sm">
                <div class="border-b px-6 py-5 sm:px-8">
                    <div class="flex items-center gap-4">
                        <div class="flex h-11 w-11 items-center justify-center rounded-lg border bg-muted text-foreground">
                            <AppLogoIcon class="h-5 w-5 fill-current" />
                        </div>

                        <div class="min-w-0">
                            <h1 class="text-2xl font-semibold tracking-tight text-foreground sm:text-3xl">
                                {{ status }}
                            </h1>
                            <p class="text-sm font-medium text-muted-foreground">
                                {{ $t(titleKey) }}
                            </p>
                        </div>
                    </div>
                </div>

                <div class="space-y-6 px-6 py-6 sm:px-8">
                    <div class="space-y-3">
                        <p class="text-sm leading-6 text-muted-foreground">
                            {{ $t(descriptionKey) }}
                        </p>
                    </div>

                    <div class="flex flex-col gap-3 sm:flex-row">
                        <Button as-child>
                            <Link :href="action.href">
                                {{ $t(action.label) }}
                            </Link>
                        </Button>

                        <Button variant="outline" type="button" @click="goBack">
                            {{ $t('common.back') }}
                        </Button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
