<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import AppLogoIcon from '@/components/AppLogoIcon.vue';
import { Button } from '@/components/ui/button';
import { home } from '@/routes';

const props = defineProps<{
    status: number;
}>();

const title = computed(() => {
    switch (props.status) {
        case 403:
            return 'Geen toegang';
        case 404:
            return 'Pagina niet gevonden';
        case 500:
            return 'Er ging iets mis';
        case 503:
            return 'Tijdelijk niet beschikbaar';
        default:
            return 'Onverwachte fout';
    }
});

const description = computed(() => {
    switch (props.status) {
        case 403:
            return 'Je hebt geen toegang tot deze pagina.';
        case 404:
            return 'De pagina die je probeert te openen bestaat niet of is verplaatst.';
        case 500:
            return 'Er is een serverfout opgetreden. Probeer het opnieuw of ga terug naar een veilige plek.';
        case 503:
            return 'De applicatie is tijdelijk niet beschikbaar. Probeer het zo nog eens.';
        default:
            return 'Er is een onbekende fout opgetreden.';
    }
});

const action = {
    label: 'Home',
    href: home(),
};

const goBack = (): void => {
    window.history.back();
};
</script>

<template>
    <Head :title="`${status} ${title}`" />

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
                                {{ title }}
                            </p>
                        </div>
                    </div>
                </div>

                <div class="space-y-6 px-6 py-6 sm:px-8">
                    <div class="space-y-3">
                        <p class="text-sm leading-6 text-muted-foreground">
                            {{ description }}
                        </p>
                    </div>

                    <div class="flex flex-col gap-3 sm:flex-row">
                        <Button as-child>
                            <Link :href="action.href">
                                {{ action.label }}
                            </Link>
                        </Button>

                        <Button variant="outline" type="button" @click="goBack">
                            Vorige pagina
                        </Button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>