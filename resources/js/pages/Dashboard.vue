<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { dashboard } from '@/routes';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'pages.dashboard.breadcrumb',
                href: dashboard(),
            },
        ],
    },
});
</script>

<template>
    <Head :title="$t('pages.dashboard.meta_title')" />

    <div class="flex flex-1 p-4">
        <p>{{ $t('pages.dashboard.title') }}</p>
    </div>
</template>
