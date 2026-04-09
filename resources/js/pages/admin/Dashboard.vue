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
                title: 'Admin dashboard',
                href: adminDashboard(),
            },
        ],
    },
});
</script>

<template>
    <Head title="Admin dashboard" />

    <div class="flex flex-1 flex-col gap-6 p-4">
        <div class="rounded-xl border border-emerald-200 bg-linear-to-br from-emerald-50 via-background to-background p-6 dark:border-emerald-900/70 dark:from-emerald-950/30">
            <Badge class="mb-3 w-fit bg-emerald-600 text-white hover:bg-emerald-600">
                Admin
            </Badge>
            <Heading
                title="Admin dashboard"
                description="Deze pagina is alleen bereikbaar voor gebruikers met de admin-rol."
            />
        </div>

        <div class="grid gap-4 lg:grid-cols-3">
            <Card>
                <CardHeader>
                    <CardTitle>Rolbeveiliging</CardTitle>
                    <CardDescription>
                        De route is afgeschermd met Spatie role middleware.
                    </CardDescription>
                </CardHeader>
            </Card>

            <Card>
                <CardHeader>
                    <CardTitle>Gedeelde layout</CardTitle>
                    <CardDescription>
                        Het admin dashboard draait in exact dezelfde app-layout als het gewone dashboard.
                    </CardDescription>
                </CardHeader>
            </Card>

            <Card>
                <CardHeader>
                    <CardTitle>Zichtbare navigatie</CardTitle>
                    <CardDescription>
                        Alleen admins zien de admin-link terug in de sidebar-navigatie.
                    </CardDescription>
                </CardHeader>
            </Card>
        </div>

        <Card class="border-dashed">
            <CardHeader>
                <CardTitle>Beheerzone</CardTitle>
                <CardDescription>
                    Gebruik deze plek voor beheerfuncties, rapportages en gevoelige applicatie-instellingen.
                </CardDescription>
            </CardHeader>
            <CardContent class="text-sm text-muted-foreground">
                De eerste gebruiker uit de seeder krijgt automatisch de rol <code>admin</code>, zodat je direct
                kunt inloggen en deze omgeving kunt gebruiken.
            </CardContent>
        </Card>
    </div>
</template>
