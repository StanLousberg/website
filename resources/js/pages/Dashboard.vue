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
                title: 'Dashboard',
                href: dashboard(),
            },
        ],
    },
});
</script>

<template>
    <Head title="Dashboard" />

    <div class="flex flex-1 flex-col gap-6 p-4">
        <div class="flex flex-col gap-3 rounded-xl border border-sidebar-border/70 bg-background p-6 dark:border-sidebar-border">
            <Badge variant="outline" class="w-fit">Authenticated</Badge>
            <Heading
                title="User dashboard"
                description="Deze omgeving is beschikbaar voor iedere ingelogde gebruiker."
            />
        </div>

        <div class="grid gap-4 lg:grid-cols-3">
            <Card>
                <CardHeader>
                    <CardTitle>Sessie actief</CardTitle>
                    <CardDescription>
                        Je bent succesvol aangemeld in het authenticated-gedeelte van de app.
                    </CardDescription>
                </CardHeader>
            </Card>

            <Card>
                <CardHeader>
                    <CardTitle>Gedeelde layout</CardTitle>
                    <CardDescription>
                        Dit dashboard gebruikt dezelfde applicatie-layout als het admin dashboard.
                    </CardDescription>
                </CardHeader>
            </Card>

            <Card>
                <CardHeader>
                    <CardTitle>Rolgebaseerde navigatie</CardTitle>
                    <CardDescription>
                        Alleen admins krijgen extra navigatie-items en toegang tot admin-routes.
                    </CardDescription>
                </CardHeader>
            </Card>
        </div>

        <Card class="border-dashed">
            <CardHeader>
                <CardTitle>Toegangsmodel</CardTitle>
                <CardDescription>
                    De applicatie kent nu drie stadia: unauthenticated, authenticated en admin.
                </CardDescription>
            </CardHeader>
            <CardContent class="text-sm text-muted-foreground">
                Bezoekers zonder sessie worden naar login gestuurd. Ingelogde gebruikers zien dit dashboard.
                Gebruikers met de rol <code>admin</code> krijgen daarnaast toegang tot <code>/admin/dashboard</code>.
            </CardContent>
        </Card>
    </div>
</template>
