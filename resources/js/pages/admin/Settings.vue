<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import { ref } from 'vue';
import { Button } from '@/components/ui/button';
import { update } from '@/routes/admin/settings';
import { settings as adminSettings } from '@/routes/admin';

const props = defineProps<{
    availableLocales: string[];
    currentDefaultLocale: string | null;
    registrationEnabled: boolean;
}>();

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

const selectedLocale = ref<string | null>(props.currentDefaultLocale);
const registration = ref(props.registrationEnabled);

const localeCountryCode: Record<string, string> = {
    nl: 'nl',
    en: 'gb',
};

function localeLabel(locale: string): string {
    const labels: Record<string, string> = {
        nl: 'Nederlands',
        en: 'English',
    };
    return labels[locale] ?? locale.toUpperCase();
}
</script>

<template>
    <Head :title="$t('pages.admin_settings.meta_title')" />

    <div class="flex flex-1 flex-col gap-4 p-4">
        <Form
            v-bind="update.form()"
            :options="{ preserveScroll: true }"
            v-slot="{ processing, recentlySuccessful }"
        >
            <input
                v-if="selectedLocale !== null"
                type="hidden"
                name="default_locale"
                :value="selectedLocale"
            />
            <input v-else type="hidden" name="default_locale" value="" />
            <input
                type="hidden"
                name="registration_enabled"
                :value="registration ? '1' : '0'"
            />

            <section class="@container rounded-xl border border-border/70 bg-card shadow-sm">
                <div class="space-y-1 border-b border-border/70 p-4">
                    <h2 class="text-sm font-semibold text-foreground">
                        {{ $t('pages.admin_settings.section_title') }}
                    </h2>
                    <p class="text-sm text-muted-foreground">
                        {{ $t('pages.admin_settings.section_description') }}
                    </p>
                </div>

                <div class="divide-y divide-border/70">
                    <!-- Default language -->
                    <div class="flex flex-col gap-4 p-4 @[640px]:flex-row @[640px]:items-start @[640px]:justify-between">
                        <div class="space-y-1">
                            <p class="text-sm font-medium text-foreground">
                                {{ $t('pages.admin_settings.default_language_title') }}
                            </p>
                            <p class="text-sm text-muted-foreground">
                                {{ $t('pages.admin_settings.default_language_description') }}
                            </p>
                        </div>

                        <div class="flex flex-wrap gap-2">
                            <button
                                type="button"
                                class="flex cursor-pointer items-center gap-2 rounded-lg border px-3 py-2 text-sm transition-colors"
                                :class="selectedLocale === null ? 'border-primary bg-primary/5 text-primary font-medium' : 'border-border bg-background text-foreground hover:border-border/80 hover:bg-muted/50'"
                                @click="selectedLocale = null"
                            >
                                <span class="text-base">&#127760;</span>
                                {{ $t('pages.admin_settings.no_default_language') }}
                            </button>

                            <button
                                v-for="locale in availableLocales"
                                :key="locale"
                                type="button"
                                class="flex cursor-pointer items-center gap-2 rounded-lg border px-3 py-2 text-sm transition-colors"
                                :class="selectedLocale === locale ? 'border-primary bg-primary/5 text-primary font-medium' : 'border-border bg-background text-foreground hover:border-border/80 hover:bg-muted/50'"
                                @click="selectedLocale = locale"
                            >
                                <span class="fi" :class="`fi-${localeCountryCode[locale] ?? locale}`" />
                                {{ localeLabel(locale) }}
                            </button>
                        </div>
                    </div>

                    <!-- Registration toggle -->
                    <div class="flex flex-col gap-4 p-4 @[640px]:flex-row @[640px]:items-center @[640px]:justify-between">
                        <div class="space-y-1">
                            <p class="text-sm font-medium text-foreground">
                                {{ $t('pages.admin_settings.registration_title') }}
                            </p>
                            <p class="text-sm text-muted-foreground">
                                {{ $t('pages.admin_settings.registration_description') }}
                            </p>
                        </div>

                        <button
                            type="button"
                            role="switch"
                            :aria-checked="registration"
                            class="relative inline-flex h-6 w-11 shrink-0 cursor-pointer items-center rounded-full border-2 border-transparent transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 focus-visible:ring-offset-background"
                            :class="registration ? 'bg-green-500' : 'bg-red-500'"
                            @click="registration = !registration"
                        >
                            <span
                                class="pointer-events-none block size-5 rounded-full bg-background shadow-lg ring-0 transition-transform"
                                :class="registration ? 'translate-x-5' : 'translate-x-0'"
                            />
                        </button>
                    </div>
                </div>

                <!-- Footer -->
                <div class="flex items-center justify-end gap-4 border-t border-border/70 p-4">
                    <Transition
                        enter-active-class="transition ease-in-out"
                        enter-from-class="opacity-0"
                        leave-active-class="transition ease-in-out"
                        leave-to-class="opacity-0"
                    >
                        <p v-show="recentlySuccessful" class="text-sm text-muted-foreground">
                            {{ $t('common.saved') }}
                        </p>
                    </Transition>
                    <Button type="submit" :disabled="processing">
                        {{ $t('pages.admin_settings.save') }}
                    </Button>
                </div>
            </section>
        </Form>
    </div>
</template>
