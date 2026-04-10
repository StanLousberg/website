<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { ref } from 'vue';
import { Button } from '@/components/ui/button';
import { settings as adminSettings } from '@/routes/admin';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'pages.admin_settings.breadcrumb',
                href: adminSettings.url(),
            },
        ],
    },
});

const defaultLanguage = ref('nl');
const registrationEnabled = ref(true);

const languages = [
    { key: 'nl', label: 'Nederlands', flag: '🇳🇱' },
    { key: 'en', label: 'English', flag: '🇬🇧' },
];

function saveSettings() {
    console.log({
        language: defaultLanguage.value,
        registration: registrationEnabled.value,
    });
}
</script>

<template>
    <Head :title="$t('pages.admin_settings.meta_title')" />

    <div class="flex flex-1 flex-col gap-4 p-4">
        <section class="@container rounded-xl border border-border/70 bg-card shadow-sm">
            <div class="space-y-1 border-b border-border/70 p-4">
                <h2 class="text-sm font-semibold text-foreground">
                    Instellingen
                </h2>
                <p class="text-sm text-muted-foreground">
                    Beheer hier de algemene instellingen van de applicatie.
                </p>
            </div>

            <div class="divide-y divide-border/70">
                <!-- Default language -->
                <div class="flex flex-col gap-4 p-4 @[640px]:flex-row @[640px]:items-center @[640px]:justify-between">
                    <div class="space-y-1">
                        <h3 class="text-sm font-medium text-foreground">
                            Standaard taal
                        </h3>
                        <p class="text-sm text-muted-foreground">
                            Kies welke taal standaard gebruikt wordt in de applicatie.
                        </p>
                    </div>

                    <div class="w-full @[640px]:w-56">
                        <select
                            v-model="defaultLanguage"
                            class="flex h-10 w-full rounded-md border border-input bg-background px-3 py-2 text-sm text-foreground ring-offset-background transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2"
                        >
                            <option
                                v-for="language in languages"
                                :key="language.key"
                                :value="language.key"
                            >
                                {{ language.flag }} {{ language.label }}
                            </option>
                        </select>
                    </div>
                </div>

                <!-- Registration toggle -->
                <div class="flex flex-col gap-4 p-4 @[640px]:flex-row @[640px]:items-center @[640px]:justify-between">
                    <div class="space-y-1">
                        <h3 class="text-sm font-medium text-foreground">
                            Registratie toestaan
                        </h3>
                        <p class="text-sm text-muted-foreground">
                            Bepaal of nieuwe gebruikers zichzelf kunnen registreren.
                        </p>
                    </div>

                    <button
                        type="button"
                        :aria-pressed="registrationEnabled"
                        :class="[
                            'relative inline-flex h-6 w-11 shrink-0 items-center rounded-full transition-colors',
                            registrationEnabled ? 'bg-emerald-500' : 'bg-rose-500',
                        ]"
                        @click="registrationEnabled = !registrationEnabled"
                    >
                        <span
                            :class="[
                                'inline-block h-5 w-5 transform rounded-full bg-white shadow-sm transition-transform',
                                registrationEnabled ? 'translate-x-5' : 'translate-x-1',
                            ]"
                        />
                    </button>
                </div>
            </div>

            <!-- Footer -->
            <div class="flex justify-end border-t border-border/70 p-4">
                <Button @click="saveSettings">
                    Opslaan
                </Button>
            </div>
        </section>
    </div>
</template>