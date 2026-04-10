<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import DeleteUser from '@/components/DeleteUser.vue';
import Heading from '@/components/Heading.vue';
import { edit } from '@/routes/account';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'pages.account_settings.breadcrumb',
                href: edit(),
            },
        ],
    },
});
</script>

<template>
    <Head :title="$t('pages.account_settings.meta_title')" />

    <h1 class="sr-only">{{ $t('pages.account_settings.meta_title') }}</h1>

    <div class="space-y-6">
        <Heading
            variant="small"
            :title="$t('pages.account_settings.heading_title')"
            :description="$t('pages.account_settings.heading_description')"
        />

        <DeleteUser />
    </div>
</template>
