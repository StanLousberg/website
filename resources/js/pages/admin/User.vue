<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { users as adminUsers } from '@/routes/admin';

type UserDetail = {
    id: number;
    name: string;
    email: string;
    role: string;
    roleKey: string;
    lastSeen: string | null;
    lastSeenState: 'never' | 'recent' | null;
    twoFactorEnabled: boolean;
};

defineProps<{
    user: UserDetail;
}>();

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
    <Head :title="$t('pages.admin_user.meta_title')" />

    <div class="flex flex-1 flex-col gap-4 p-4">
        <p>{{ user.name }}</p>
    </div>
</template>
