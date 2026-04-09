<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { users as adminUsers } from '@/routes/admin';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'pages.admin_users.breadcrumb',
                href: adminUsers(),
            },
        ],
    },
});
</script>

<template>
    <Head :title="$t('pages.admin_users.meta_title')" />

    <div class="flex flex-1 p-4">
        <p>{{ $t('pages.admin_users.title') }}</p>
    </div>
</template>
