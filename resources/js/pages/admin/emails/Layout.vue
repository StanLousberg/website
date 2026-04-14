<script setup lang="ts">
import { Head, Link, usePage, useForm, useHttp } from '@inertiajs/vue3';
import { ArrowLeft, PencilLine, Send } from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';
import { trans } from 'laravel-vue-i18n';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import admin from '@/routes/admin';
import { layout as adminEmailsLayout } from '@/routes/admin/emails';
import { update as layoutUpdate, sendTest as layoutSendTest } from '@/routes/admin/emails/layout';

const props = defineProps<{
    layouts: Record<string, { header_html: string | null; footer_html: string | null }>;
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'pages.admin_emails.breadcrumb',
                href: admin.emails(),
            },
            {
                title: 'pages.admin_email_layout.breadcrumb',
                href: adminEmailsLayout.url(),
            },
        ],
    },
});

const localeLabels: Record<string, string> = {
    en: 'English',
    nl: 'Nederlands',
};

const localeCountryCode: Record<string, string> = {
    nl: 'nl',
    en: 'gb',
};

const page = usePage();
const availableLocales = page.props.locale.available as string[];
const selectedLocale = ref<string>(page.props.locale.current);

const recentlyStatus = ref<string>('');
let statusTimer: ReturnType<typeof setTimeout> | null = null;

function showStatus(message: string) {
    if (statusTimer) {
        clearTimeout(statusTimer);
    }
    recentlyStatus.value = message;
    statusTimer = setTimeout(() => {
        recentlyStatus.value = '';
    }, 2000);
}

const form = useForm({
    locale: selectedLocale.value,
    header_html: props.layouts[selectedLocale.value]?.header_html ?? '',
    footer_html: props.layouts[selectedLocale.value]?.footer_html ?? '',
});

watch(selectedLocale, (locale) => {
    form.locale = locale;
    form.header_html = props.layouts[locale]?.header_html ?? '';
    form.footer_html = props.layouts[locale]?.footer_html ?? '';
});

function submit() {
    form.patch(layoutUpdate.url(), {
        onSuccess: () => showStatus(trans('common.saved')),
    });
}

const sendTestHttp = useHttp({ locale: selectedLocale.value });

watch(selectedLocale, (locale) => {
    sendTestHttp.locale = locale;
});

function sendTestEmail() {
    sendTestHttp.locale = selectedLocale.value;
    sendTestHttp.post(layoutSendTest.url(), {
        onSuccess: () => showStatus(trans('pages.admin_email_layout.test_sent')),
    });
}

const previewOpen = ref(false);

const previewHtml = computed<string>(() => {
    const header = form.header_html || '';
    const footer = form.footer_html || '';
    const placeholder = '<div style="padding:1.5rem;background:#f3f4f6;border-radius:4px;font-family:sans-serif;color:#374151;font-size:14px;">[ Template inhoud verschijnt hier ]</div>';

    return header + placeholder + footer || '<p style="padding:1rem;color:#888">Geen inhoud.</p>';
});
</script>

<template>
    <Head :title="$t('pages.admin_email_layout.meta_title')" />

    <div class="flex flex-1 flex-col gap-4 p-4">
        <div>
            <Button variant="outline" as-child>
                <Link :href="admin.emails()">
                    <ArrowLeft class="size-4" />
                    {{ $t('pages.admin_emails.detail.back_to_overview') }}
                </Link>
            </Button>
        </div>

        <section class="overflow-hidden rounded-xl border border-border/70 bg-card shadow-sm">
            <div class="border-b border-border/70 p-4">
                <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
                    <div class="space-y-1">
                        <h1 class="text-xl font-semibold text-foreground">
                            {{ $t('pages.admin_email_layout.title') }}
                        </h1>
                        <p class="text-sm text-muted-foreground">
                            {{ $t('pages.admin_email_layout.description') }}
                        </p>
                    </div>
                </div>
            </div>

            <form class="space-y-5 p-4" @submit.prevent="submit">
                <!-- Locale selector -->
                <div class="space-y-2">
                    <div class="inline-flex gap-1 rounded-lg bg-neutral-100 p-1 dark:bg-neutral-800">
                        <button
                            v-for="locale in availableLocales"
                            :key="locale"
                            type="button"
                            :class="[
                                'flex items-center rounded-md px-3.5 py-1.5 transition-colors',
                                selectedLocale === locale
                                    ? 'bg-white shadow-xs dark:bg-neutral-700 dark:text-neutral-100'
                                    : 'text-neutral-500 hover:bg-neutral-200/60 hover:text-black dark:text-neutral-400 dark:hover:bg-neutral-700/60',
                            ]"
                            @click="selectedLocale = locale"
                        >
                            <span class="fi shrink-0 text-base" :class="`fi-${localeCountryCode[locale] ?? locale}`" />
                            <span class="ml-1.5 text-sm">{{ localeLabels[locale] ?? locale.toUpperCase() }}</span>
                        </button>
                    </div>
                </div>

                <!-- Header -->
                <div class="space-y-2">
                    <label for="header_html" class="flex items-center gap-2 text-sm font-medium text-foreground">
                        <PencilLine class="size-4" />
                        {{ $t('pages.admin_email_layout.header_label') }}
                    </label>
                    <p class="text-xs text-muted-foreground">
                        {{ $t('pages.admin_email_layout.header_description') }}
                    </p>
                    <textarea
                        id="header_html"
                        v-model="form.header_html"
                        rows="10"
                        class="flex min-h-[240px] w-full rounded-md border border-input bg-background px-3 py-3 font-mono text-sm text-foreground ring-offset-background transition-colors placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2"
                        :placeholder="$t('pages.admin_email_layout.header_placeholder')"
                    />
                </div>

                <!-- Footer -->
                <div class="space-y-2">
                    <label for="footer_html" class="flex items-center gap-2 text-sm font-medium text-foreground">
                        <PencilLine class="size-4" />
                        {{ $t('pages.admin_email_layout.footer_label') }}
                    </label>
                    <p class="text-xs text-muted-foreground">
                        {{ $t('pages.admin_email_layout.footer_description') }}
                    </p>
                    <textarea
                        id="footer_html"
                        v-model="form.footer_html"
                        rows="10"
                        class="flex min-h-[240px] w-full rounded-md border border-input bg-background px-3 py-3 font-mono text-sm text-foreground ring-offset-background transition-colors placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2"
                        :placeholder="$t('pages.admin_email_layout.footer_placeholder')"
                    />
                </div>

                <!-- Actions -->
                <div class="flex items-center gap-4 border-t border-border/70 pt-4">
                    <div class="ml-auto flex items-center gap-4">
                        <Transition
                            enter-active-class="transition ease-in-out"
                            enter-from-class="opacity-0"
                            leave-active-class="transition ease-in-out"
                            leave-to-class="opacity-0"
                        >
                            <p v-show="recentlyStatus" class="text-sm text-muted-foreground">
                                {{ recentlyStatus }}
                            </p>
                        </Transition>

                        <Button type="button" variant="outline" :disabled="sendTestHttp.processing" @click="sendTestEmail">
                            <Send class="size-4" />
                            {{ $t('pages.admin_email_layout.send_test_button') }}
                        </Button>

                        <Button type="button" variant="outline" @click="previewOpen = true">
                            {{ $t('pages.admin_email_layout.preview_button') }}
                        </Button>

                        <Button type="submit" :disabled="form.processing">
                            {{ $t('common.save') }}
                        </Button>
                    </div>
                </div>
            </form>
        </section>
    </div>

    <Dialog v-model:open="previewOpen">
        <DialogContent class="max-w-4xl">
            <DialogHeader>
                <DialogTitle>{{ $t('pages.admin_email_layout.preview_title') }}</DialogTitle>
            </DialogHeader>
            <div class="overflow-hidden rounded-md border border-border/70 bg-white">
                <iframe
                    :srcdoc="previewHtml"
                    sandbox=""
                    class="h-[60vh] w-full bg-white"
                    title="Layout preview"
                />
            </div>
        </DialogContent>
    </Dialog>
</template>
