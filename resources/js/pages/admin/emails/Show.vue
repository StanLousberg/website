<script setup lang="ts">
import { Head, Link, setLayoutProps, useForm, useHttp, usePage } from '@inertiajs/vue3';
import {
    ArrowLeft,
    BadgeCheck,
    BadgeX,
    Eye,
    PencilLine,
    Send,
} from 'lucide-vue-next';
import { computed, ref, watch, watchEffect } from 'vue';
import { trans } from 'laravel-vue-i18n';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';

import admin from '@/routes/admin';
import { show as adminEmailShow } from '@/routes/admin/emails';
import AdminEmailsController from '@/actions/App/Http/Controllers/Admin/AdminEmailsController';

type EmailTemplateDetail = {
    id: number;
    key: string;
    name: string;
    subject: string;
    category: 'account' | 'customer' | 'billing' | 'system';
    notificationClass: string;
    enabled: boolean;
    createdAt: string | null;
    createdAtIso: string | null;
    updatedAt: string | null;
    updatedAtIso: string | null;
    html?: string | null;
    translations: Record<string, { subject: string; html: string | null }>;
};

const props = defineProps<{
    template: EmailTemplateDetail;
}>();

const localeCountryCode: Record<string, string> = {
    nl: 'nl',
    en: 'gb',
};

const localeLabels: Record<string, string> = {
    en: 'English',
    nl: 'Nederlands',
};

const page = usePage();
const availableLocales = page.props.locale.available as string[];
const selectedLocale = ref<string>(page.props.locale.current);

const categoryLabelMap: Record<EmailTemplateDetail['category'], string> = {
    account: 'pages.admin_emails.category.account',
    customer: 'pages.admin_emails.category.customer',
    billing: 'pages.admin_emails.category.billing',
    system: 'pages.admin_emails.category.system',
};

const statusKey = computed<string>(() => (
    props.template.enabled
        ? 'pages.admin_emails.table.status_active'
        : 'pages.admin_emails.table.status_inactive'
));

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
    subject: props.template.translations[selectedLocale.value]?.subject ?? props.template.subject,
    html: props.template.translations[selectedLocale.value]?.html ?? props.template.html ?? '',
});

watch(selectedLocale, (locale) => {
    form.locale = locale;
    form.subject = props.template.translations[locale]?.subject ?? props.template.subject;
    form.html = props.template.translations[locale]?.html ?? props.template.html ?? '';
});

function submit() {
    form.patch(AdminEmailsController.update.url(props.template.id), {
        onSuccess: () => showStatus(trans('common.saved')),
    });
}

const previewOpen = ref(false);

const previewHtml = computed<string>(() => form.html || '<p style="padding:1rem;color:#888">Geen HTML inhoud.</p>');

const sendTestHttp = useHttp({
    subject: props.template.subject,
    html: props.template.html ?? '',
    locale: page.props.locale.current,
});

function sendTestEmail() {
    sendTestHttp.subject = form.subject;
    sendTestHttp.html = form.html;
    sendTestHttp.locale = selectedLocale.value;
    sendTestHttp.post(AdminEmailsController.sendTest.url(props.template.id), {
        onSuccess: () => showStatus(trans('pages.admin_emails.detail.test_sent')),
    });
}

watchEffect(() => {
    setLayoutProps({
        breadcrumbs: [
            {
                title: 'pages.admin_emails.breadcrumb',
                href: admin.emails(),
            },
            {
                title: props.template.name,
                href: adminEmailShow.url(props.template.id),
            },
        ],
    });
});
</script>

<template>
    <Head :title="template.name" />

    <div class="flex flex-1 flex-col gap-4 p-4">
        <div>
            <Button variant="outline" as-child>
                <Link :href="admin.emails()">
                    <ArrowLeft class="size-4" />
                    {{ $t('pages.admin_emails.detail.back_to_overview') }}
                </Link>
            </Button>
        </div>

        <div class="grid gap-4 xl:grid-cols-[320px_minmax(0,1fr)]">
            <div class="space-y-4">
                <section class="overflow-hidden rounded-xl border border-border/70 bg-card shadow-sm">
                    <div class="border-b border-border/70 p-4">
                        <h2 class="text-sm font-semibold text-foreground">
                            Overzicht
                        </h2>
                    </div>

                    <dl class="divide-y divide-border/70 text-sm">
                        <div class="grid grid-cols-[110px_minmax(0,1fr)] items-center gap-3 p-4">
                            <dt class="text-muted-foreground">{{ $t('pages.admin_emails.detail.id_label') }}</dt>
                            <dd class="min-w-0 text-right font-medium text-foreground">
                                #{{ template.id }}
                            </dd>
                        </div>

                        <div class="grid grid-cols-[110px_minmax(0,1fr)] items-center gap-3 p-4">
                            <dt class="text-muted-foreground">{{ $t('pages.admin_emails.detail.name_label') }}</dt>
                            <dd class="min-w-0 truncate text-right font-medium text-foreground" :title="template.name">
                                {{ template.name }}
                            </dd>
                        </div>

                        <div class="grid grid-cols-[110px_minmax(0,1fr)] items-center gap-3 p-4">
                            <dt class="text-muted-foreground">{{ $t('pages.admin_emails.detail.category_label') }}</dt>
                            <dd class="min-w-0 text-right font-medium text-foreground">
                                {{ $t(categoryLabelMap[template.category]) }}
                            </dd>
                        </div>

                        <div class="grid grid-cols-[110px_minmax(0,1fr)] items-center gap-3 p-4">
                            <dt class="text-muted-foreground">{{ $t('pages.admin_emails.detail.status_label') }}</dt>
                            <dd class="flex min-w-0 items-center justify-end gap-2 text-right font-medium text-foreground">
                                <BadgeCheck
                                    v-if="template.enabled"
                                    class="size-4 shrink-0 text-emerald-500"
                                    aria-hidden="true"
                                />
                                <BadgeX
                                    v-else
                                    class="size-4 shrink-0 text-rose-500"
                                    aria-hidden="true"
                                />
                                <span class="truncate">
                                    {{ $t(statusKey) }}
                                </span>
                            </dd>
                        </div>

                        <div class="grid grid-cols-[110px_minmax(0,1fr)] items-start gap-3 p-4">
                            <dt class="pt-0.5 text-muted-foreground">{{ $t('pages.admin_emails.table.key_label') }}</dt>
                            <dd
                                class="min-w-0 break-all text-right font-mono text-xs text-foreground"
                                :title="template.key"
                            >
                                {{ template.key }}
                            </dd>
                        </div>

                        <div class="grid grid-cols-[110px_minmax(0,1fr)] items-start gap-3 p-4">
                            <dt class="pt-0.5 text-muted-foreground">
                                {{ $t('pages.admin_emails.detail.notification_class_label') }}
                            </dt>
                            <dd
                                class="min-w-0 break-all text-right font-mono text-xs text-foreground"
                                :title="template.notificationClass"
                            >
                                {{ template.notificationClass }}
                            </dd>
                        </div>

                        <div class="grid grid-cols-[110px_minmax(0,1fr)] items-center gap-3 p-4">
                            <dt class="text-muted-foreground">{{ $t('pages.admin_emails.detail.created_label') }}</dt>
                            <dd class="min-w-0 text-right font-medium text-foreground">
                                <time v-if="template.createdAt" :datetime="template.createdAtIso ?? undefined">
                                    {{ template.createdAt }}
                                </time>
                                <span v-else>-</span>
                            </dd>
                        </div>

                        <div class="grid grid-cols-[110px_minmax(0,1fr)] items-center gap-3 p-4">
                            <dt class="text-muted-foreground">{{ $t('pages.admin_emails.detail.updated_label') }}</dt>
                            <dd class="min-w-0 text-right font-medium text-foreground">
                                <time v-if="template.updatedAt" :datetime="template.updatedAtIso ?? undefined">
                                    {{ template.updatedAt }}
                                </time>
                                <span v-else>-</span>
                            </dd>
                        </div>
                    </dl>
                </section>
            </div>

            <div class="space-y-4">
                <section class="overflow-hidden rounded-xl border border-border/70 bg-card shadow-sm">
                    <div class="border-b border-border/70 p-4">
                        <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
                            <div class="space-y-1">
                                <h1 class="text-xl font-semibold text-foreground">
                                    {{ template.name }}
                                </h1>
                                <p class="text-sm text-muted-foreground">
                                    {{ $t('pages.admin_emails.detail.description') }}
                                </p>
                            </div>
                        </div>
                    </div>

                    <form class="space-y-5 p-4" @submit.prevent="submit">
                        <div class="space-y-2">
                            <div class="flex flex-wrap gap-2">
                                <button
                                    v-for="locale in availableLocales"
                                    :key="locale"
                                    type="button"
                                    class="flex cursor-pointer items-center gap-2 rounded-lg border px-3 py-2 text-sm transition-colors"
                                    :class="selectedLocale === locale
                                        ? 'border-primary bg-primary/5 text-primary font-medium'
                                        : 'border-border bg-background text-foreground hover:border-border/80 hover:bg-muted/50'"
                                    @click="selectedLocale = locale"
                                >
                                    <span class="fi" :class="`fi-${localeCountryCode[locale] ?? locale}`" />
                                    <span>{{ localeLabels[locale] ?? locale.toUpperCase() }}</span>
                                </button>
                            </div>
                        </div>

                        <div class="space-y-2">
                            <label for="subject" class="text-sm font-medium text-foreground">
                                {{ $t('pages.admin_emails.table.subject_label') }}
                            </label>
                            <Input
                                id="subject"
                                v-model="form.subject"
                            />
                            <p v-if="form.errors.subject" class="text-sm text-destructive">{{ form.errors.subject }}</p>
                        </div>

                        <div class="space-y-2">
                            <label for="html" class="flex items-center gap-2 text-sm font-medium text-foreground">
                                <PencilLine class="size-4" />
                                HTML template
                            </label>
                            <textarea
                                id="html"
                                v-model="form.html"
                                rows="16"
                                class="flex min-h-[360px] w-full rounded-md border border-input bg-background px-3 py-3 font-mono text-sm text-foreground ring-offset-background transition-colors placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2"
                                placeholder="<table>... jouw HTML emailtemplate ...</table>"
                            />
                        </div>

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

                                <Button type="button" variant="outline" @click="previewOpen = true">
                                    <Eye class="size-4" />
                                    Preview
                                </Button>

                                <Button
                                    type="button"
                                    variant="outline"
                                    :disabled="sendTestHttp.processing"
                                    @click="sendTestEmail"
                                >
                                    <Send class="size-4" />
                                    Voorbeeld verzenden
                                </Button>

                                <Button type="submit" :disabled="form.processing">
                                    {{ $t('common.save') }}
                                </Button>
                            </div>
                        </div>
                    </form>
                </section>
            </div>
        </div>
    </div>

    <Dialog v-model:open="previewOpen">
        <DialogContent class="max-w-4xl">
            <DialogHeader>
                <DialogTitle>Preview — {{ form.subject }}</DialogTitle>
            </DialogHeader>
            <div class="overflow-hidden rounded-md border border-border/70 bg-white">
                <iframe
                    :srcdoc="previewHtml"
                    sandbox=""
                    class="h-[60vh] w-full bg-white"
                    title="Email preview"
                />
            </div>
        </DialogContent>
    </Dialog>
</template>