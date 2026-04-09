<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import Heading from '@/components/Heading.vue';
import { Badge } from '@/components/ui/badge';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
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

    <div class="flex flex-1 flex-col gap-6 p-4">
        <div class="rounded-xl border border-emerald-200 bg-linear-to-br from-emerald-50 via-background to-background p-6 dark:border-emerald-900/70 dark:from-emerald-950/30">
            <Badge class="mb-3 w-fit bg-emerald-600 text-white hover:bg-emerald-600">
                {{ $t('pages.admin_dashboard.badge') }}
            </Badge>
            <Heading
                :title="$t('pages.admin_dashboard.title')"
                :description="$t('pages.admin_dashboard.description')"
            />
        </div>

        <div class="grid gap-4 lg:grid-cols-3">
            <Card>
                <CardHeader>
                    <CardTitle>{{ $t('pages.admin_dashboard.cards.security.title') }}</CardTitle>
                    <CardDescription>
                        {{ $t('pages.admin_dashboard.cards.security.description') }}
                    </CardDescription>
                </CardHeader>
            </Card>

            <Card>
                <CardHeader>
                    <CardTitle>{{ $t('pages.admin_dashboard.cards.layout.title') }}</CardTitle>
                    <CardDescription>
                        {{ $t('pages.admin_dashboard.cards.layout.description') }}
                    </CardDescription>
                </CardHeader>
            </Card>

            <Card>
                <CardHeader>
                    <CardTitle>{{ $t('pages.admin_dashboard.cards.navigation.title') }}</CardTitle>
                    <CardDescription>
                        {{ $t('pages.admin_dashboard.cards.navigation.description') }}
                    </CardDescription>
                </CardHeader>
            </Card>
        </div>

        <Card class="border-dashed">
            <CardHeader>
                <CardTitle>{{ $t('pages.admin_dashboard.zone.title') }}</CardTitle>
                <CardDescription>
                    {{ $t('pages.admin_dashboard.zone.description') }}
                </CardDescription>
            </CardHeader>
            <CardContent class="text-sm text-muted-foreground">
                {{ $t('pages.admin_dashboard.zone.content') }}
            </CardContent>
        </Card>
    </div>
</template>
