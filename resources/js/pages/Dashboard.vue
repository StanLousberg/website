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

    <div class="flex flex-1 flex-col gap-6 p-4">
        <div class="flex flex-col gap-3 rounded-xl border border-sidebar-border/70 bg-background p-6 dark:border-sidebar-border">
            <Badge variant="outline" class="w-fit">{{ $t('pages.dashboard.badge') }}</Badge>
            <Heading
                :title="$t('pages.dashboard.title')"
                :description="$t('pages.dashboard.description')"
            />
        </div>

        <div class="grid gap-4 lg:grid-cols-3">
            <Card>
                <CardHeader>
                    <CardTitle>{{ $t('pages.dashboard.cards.session.title') }}</CardTitle>
                    <CardDescription>
                        {{ $t('pages.dashboard.cards.session.description') }}
                    </CardDescription>
                </CardHeader>
            </Card>

            <Card>
                <CardHeader>
                    <CardTitle>{{ $t('pages.dashboard.cards.layout.title') }}</CardTitle>
                    <CardDescription>
                        {{ $t('pages.dashboard.cards.layout.description') }}
                    </CardDescription>
                </CardHeader>
            </Card>

            <Card>
                <CardHeader>
                    <CardTitle>{{ $t('pages.dashboard.cards.navigation.title') }}</CardTitle>
                    <CardDescription>
                        {{ $t('pages.dashboard.cards.navigation.description') }}
                    </CardDescription>
                </CardHeader>
            </Card>
        </div>

        <Card class="border-dashed">
            <CardHeader>
                <CardTitle>{{ $t('pages.dashboard.access.title') }}</CardTitle>
                <CardDescription>
                    {{ $t('pages.dashboard.access.description') }}
                </CardDescription>
            </CardHeader>
            <CardContent class="text-sm text-muted-foreground">
                {{ $t('pages.dashboard.access.content') }}
            </CardContent>
        </Card>
    </div>
</template>
