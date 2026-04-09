<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { dashboard as adminDashboard } from '@/routes/admin';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'pages.admin_dashboard.breadcrumb',
                href: adminDashboard(),
            },
        ],
    },
});
</script>

<template>
    <Head :title="$t('pages.admin_dashboard.meta_title')" />

    <div class="flex flex-1 p-4">
        <p>{{ $t('pages.admin_dashboard.title') }}</p>
    </div>
</template>
