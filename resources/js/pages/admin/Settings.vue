<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { Link2, Mail, Settings2, Share2 } from 'lucide-vue-next';
import { ref } from 'vue';
import SaveButton from '@/components/SaveButton.vue';
import SocialIcon from '@/components/SocialIcon.vue';
import { settings as adminSettings } from '@/routes/admin';
import { update } from '@/routes/admin/settings';
import type { LocaleOption } from '@/types/locale';

type FooterSocialLink = {
    key: string;
    label: string;
    enabled: boolean;
    url: string;
    defaultUrl: string;
};

const props = defineProps<{
    availableLocales: LocaleOption[];
    currentDefaultLocale: string | null;
    registrationEnabled: boolean;
    contactEmail: string;
    footerSocialLinks: FooterSocialLink[];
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

const generalForm = useForm({
    default_locale: props.currentDefaultLocale as string | null,
    registration_enabled: props.registrationEnabled,
    contact_email: props.contactEmail,
});

const socialForm = useForm({
    social_links: props.footerSocialLinks.map((link) => ({
        key: link.key,
        label: link.label,
        enabled: link.enabled,
        url: link.url,
        defaultUrl: link.defaultUrl,
    })),
});

function fieldError(index: number, field: 'url'): string | undefined {
    return socialForm.errors[`social_links.${index}.${field}`];
}

function submitGeneralSettings() {
    generalForm.default_locale = selectedLocale.value;
    generalForm.registration_enabled = registration.value;

    generalForm.patch(update.url(), {
        preserveScroll: true,
    });
}

function submitSocialLinks() {
    socialForm.patch(update.url(), {
        preserveScroll: true,
    });
}
</script>

<template>
    <Head :title="$t('pages.admin_settings.meta_title')" />

    <div class="flex flex-1 flex-col gap-4 p-4">
        <form @submit.prevent="submitGeneralSettings">
            <section class="@container rounded-xl border border-border/70 bg-card shadow-sm">
                <div class="space-y-1 border-b border-border/70 p-4">
                    <div class="flex items-start gap-3">
                        <Settings2 class="mt-0.5 size-4 shrink-0 text-muted-foreground" />
                        <div class="space-y-1">
                            <h2 class="text-sm font-semibold text-foreground">
                                {{ $t('pages.admin_settings.section_title') }}
                            </h2>
                            <p class="text-sm text-muted-foreground">
                                {{ $t('pages.admin_settings.section_description') }}
                            </p>
                        </div>
                    </div>
                </div>

                <div class="divide-y divide-border/70">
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
                                :class="selectedLocale === null ? 'border-primary bg-primary/5 font-medium text-primary' : 'border-border bg-background text-foreground hover:border-border/80 hover:bg-muted/50'"
                                @click="selectedLocale = null"
                            >
                                <span class="text-base">&#127760;</span>
                                {{ $t('pages.admin_settings.no_default_language') }}
                            </button>

                            <button
                                v-for="locale in availableLocales"
                                :key="locale.value"
                                type="button"
                                class="flex cursor-pointer items-center gap-2 rounded-lg border px-3 py-2 text-sm transition-colors"
                                :class="selectedLocale === locale.value ? 'border-primary bg-primary/5 font-medium text-primary' : 'border-border bg-background text-foreground hover:border-border/80 hover:bg-muted/50'"
                                @click="selectedLocale = locale.value"
                            >
                                <span class="fi" :class="`fi-${locale.flag}`" />
                                {{ locale.nativeLabel }}
                            </button>
                        </div>
                    </div>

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

                    <div class="grid gap-3 p-4 @[640px]:grid-cols-[minmax(0,1fr)_minmax(0,1.2fr)] @[640px]:items-start">
                        <div class="space-y-1">
                            <p class="text-sm font-medium text-foreground">
                                {{ $t('pages.admin_settings.contact_email_title') }}
                            </p>
                            <p class="text-sm text-muted-foreground">
                                {{ $t('pages.admin_settings.contact_email_description') }}
                            </p>
                        </div>

                        <div class="space-y-2">
                            <label for="contact_email" class="sr-only">
                                {{ $t('pages.admin_settings.contact_email_title') }}
                            </label>
                            <div class="relative">
                                <Mail class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
                                <input
                                    id="contact_email"
                                    v-model="generalForm.contact_email"
                                    type="email"
                                    class="flex h-10 w-full rounded-md border border-input bg-background pr-3 pl-9 text-sm text-foreground ring-offset-background transition-colors placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2"
                                    :placeholder="$t('forms.email_placeholder')"
                                />
                            </div>
                            <p v-if="generalForm.errors.contact_email" class="text-sm text-destructive">
                                {{ generalForm.errors.contact_email }}
                            </p>
                        </div>
                    </div>
                </div>

                <div class="flex items-center justify-end border-t border-border/70 p-4">
                    <SaveButton :processing="generalForm.processing" :recently-successful="generalForm.recentlySuccessful" />
                </div>
            </section>
        </form>

        <form @submit.prevent="submitSocialLinks">
            <section class="@container rounded-xl border border-border/70 bg-card shadow-sm">
                <div class="flex items-start gap-3 border-b border-border/70 p-4">
                    <Share2 class="mt-0.5 size-4 shrink-0 text-muted-foreground" />
                    <div class="space-y-1">
                        <h2 class="text-sm font-semibold text-foreground">
                            {{ $t('pages.admin_settings.social_links_title') }}
                        </h2>
                        <p class="text-sm text-muted-foreground">
                            {{ $t('pages.admin_settings.social_links_description') }}
                        </p>
                    </div>
                </div>

                <div class="divide-y divide-border/70">
                    <div
                        v-for="(link, index) in socialForm.social_links"
                        :key="link.key"
                        class="grid gap-3 p-4 md:grid-cols-[minmax(0,1fr)_minmax(0,1.4fr)_auto]"
                    >
                        <div class="flex items-center gap-3">
                            <SocialIcon :platform="link.key" class="size-4 text-muted-foreground" />
                            <div class="min-w-0">
                                <p class="truncate text-sm font-medium text-foreground">{{ link.label }}</p>
                            </div>
                        </div>

                        <div class="space-y-2">
                            <label :for="`social-link-${link.key}`" class="sr-only">
                                {{ $t('pages.admin_settings.social_link_url_label') }}
                            </label>
                            <div class="relative">
                                <Link2 class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
                                <input
                                    :id="`social-link-${link.key}`"
                                    v-model="link.url"
                                    type="url"
                                class="flex h-10 w-full rounded-md border border-input bg-background pr-3 pl-9 text-sm text-foreground ring-offset-background transition-colors placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2"
                                :placeholder="link.defaultUrl"
                            />
                            </div>
                            <p v-if="fieldError(index, 'url')" class="text-sm text-destructive">
                                {{ fieldError(index, 'url') }}
                            </p>
                        </div>

                        <div class="flex items-center md:justify-end">
                            <button
                                type="button"
                                role="switch"
                                :aria-checked="link.enabled"
                                class="relative inline-flex h-6 w-11 shrink-0 cursor-pointer items-center rounded-full border-2 border-transparent transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 focus-visible:ring-offset-background"
                                :class="link.enabled ? 'bg-green-500' : 'bg-red-500'"
                                @click="link.enabled = !link.enabled"
                            >
                                <span
                                    class="pointer-events-none block size-5 rounded-full bg-background shadow-lg ring-0 transition-transform"
                                    :class="link.enabled ? 'translate-x-5' : 'translate-x-0'"
                                />
                            </button>
                        </div>
                    </div>
                </div>

                <div class="flex items-center justify-end border-t border-border/70 p-4">
                    <SaveButton :processing="socialForm.processing" :recently-successful="socialForm.recentlySuccessful" />
                </div>
            </section>
        </form>
    </div>
</template>
