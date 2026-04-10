<script setup lang="ts">
import { Head } from '@inertiajs/vue3'
import { ref } from 'vue'
import { Button } from '@/components/ui/button'
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select'
import { settings as adminUsersSettings } from '@/routes/admin'

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'pages.admin_settings.breadcrumb',
                href: adminUsersSettings.url(),
            },
        ],
    },
})

const defaultLanguage = ref('nl')
const registrationEnabled = ref(true)

const languages = [
    { key: 'nl', label: 'Nederlands', flag: 'nl' },
    { key: 'en', label: 'English', flag: 'gb' },
]

function saveSettings() {
    console.log({
        language: defaultLanguage.value,
        registration: registrationEnabled.value,
    })
}
</script>

<template>
    <Head :title="$t('pages.admin_users_settings.meta_title')" />

    <div class="flex flex-1 flex-col gap-4 p-4">
        <section class="@container rounded-xl border border-border/70 bg-card shadow-sm">

            <!-- header -->
            <div class="space-y-1 border-b border-border/70 p-4">
                <h2 class="text-sm font-semibold text-foreground">
                    Instellingen
                </h2>
                <p class="text-sm text-muted-foreground">
                    Beheer hier de algemene instellingen van de applicatie.
                </p>
            </div>

            <div class="divide-y divide-border/70">

                <!-- Language -->
                <div class="flex flex-col gap-4 p-4 @[640px]:flex-row @[640px]:items-center @[640px]:justify-between">

                    <div class="space-y-1">
                        <h3 class="text-sm font-medium text-foreground">
                            Standaard taal
                        </h3>
                        <p class="text-sm text-muted-foreground">
                            Kies welke taal standaard gebruikt wordt in de applicatie.
                        </p>
                    </div>

                    <div class="w-full @[640px]:w-64">

                        <Select v-model="defaultLanguage">

                            <SelectTrigger>
                                <SelectValue />
                            </SelectTrigger>

                            <SelectContent>

                                <SelectItem
                                    v-for="language in languages"
                                    :key="language.key"
                                    :value="language.key"
                                >
                                    <div class="flex items-center gap-2">
                                        <span :class="`fi fi-${language.flag}`" />
                                        {{ language.label }}
                                    </div>
                                </SelectItem>

                            </SelectContent>

                        </Select>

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

            <!-- footer -->
            <div class="flex justify-end border-t border-border/70 p-4">
                <Button @click="saveSettings">
                    Opslaan
                </Button>
            </div>

        </section>
    </div>
</template>