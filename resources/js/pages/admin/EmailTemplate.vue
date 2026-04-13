<script setup lang="ts">
import { Head, Link, setLayoutProps } from '@inertiajs/vue3';
import {
    ArrowLeft,
    BadgeCheck,
    BadgeX,
    BellRing,
    CalendarClock,
    Fingerprint,
    Route as RouteIcon,
} from 'lucide-vue-next';
import { computed, watchEffect } from 'vue';
import { Button } from '@/components/ui/button';
import admin from '@/routes/admin';
import { show as adminEmailShow } from '@/routes/admin/emails';

type EmailTemplateDetail = {
    id: number;
    key: string;
    name: string;
    subject: string;
    category: 'account' | 'customer' | 'billing' | 'system';
    notificationClass: string;
    triggerRoute: string;
    enabled: boolean;
    createdAt: string | null;
    createdAtIso: string | null;
    updatedAt: string | null;
    updatedAtIso: string | null;
};

const props = defineProps<{
    template: EmailTemplateDetail;
}>();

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

const statusClasses = computed<string>(() => (
    props.template.enabled
        ? 'border-emerald-500/20 bg-emerald-500/10 text-emerald-700 dark:text-emerald-300'
        : 'border-border/70 bg-muted text-muted-foreground'
));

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

        <div class="grid gap-4 xl:grid-cols-[minmax(0,1.6fr)_minmax(320px,0.8fr)]">
            <section class="overflow-hidden rounded-xl border border-border/70 bg-card shadow-sm">
                <div class="border-b border-border/70 p-5">
                    <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
                        <div class="space-y-2">
                            <p class="text-xs font-medium tracking-[0.18em] text-muted-foreground uppercase">
                                {{ $t('pages.admin_emails.table.title') }}
                            </p>
                            <h1 class="text-2xl font-semibold text-foreground">
                                {{ template.name }}
                            </h1>
                            <p class="max-w-2xl text-sm text-muted-foreground">
                                {{ $t('pages.admin_emails.detail.description') }}
                            </p>
                        </div>

                        <div class="flex flex-wrap gap-2">
                            <span class="rounded-full border border-border/70 bg-muted px-3 py-1.5 text-sm font-medium text-foreground">
                                {{ $t(categoryLabelMap[template.category]) }}
                            </span>

                            <span
                                class="inline-flex items-center gap-2 rounded-full border px-3 py-1.5 text-sm font-medium"
                                :class="statusClasses"
                            >
                                <BadgeCheck v-if="template.enabled" class="size-4 shrink-0" />
                                <BadgeX v-else class="size-4 shrink-0" />
                                {{ $t(statusKey) }}
                            </span>
                        </div>
                    </div>

                    <div class="mt-5 grid gap-3 md:grid-cols-2">
                        <div class="rounded-xl border border-border/70 bg-background/80 p-4">
                            <div class="flex items-center gap-2 text-xs font-medium tracking-[0.16em] text-muted-foreground uppercase">
                                <BellRing class="size-4" />
                                {{ $t('pages.admin_emails.table.subject_label') }}
                            </div>
                            <p class="mt-3 text-base font-medium text-foreground">
                                {{ template.subject }}
                            </p>
                        </div>

                        <div class="rounded-xl border border-border/70 bg-background/80 p-4">
                            <div class="flex items-center gap-2 text-xs font-medium tracking-[0.16em] text-muted-foreground uppercase">
                                <Fingerprint class="size-4" />
                                {{ $t('pages.admin_emails.table.key_label') }}
                            </div>
                            <p class="mt-3 break-all font-mono text-sm text-foreground" :title="template.key">
                                {{ template.key }}
                            </p>
                        </div>
                    </div>
                </div>

                <div class="grid gap-4 p-5 lg:grid-cols-2">
                    <section class="rounded-xl border border-border/70 bg-background/70 p-4">
                        <div class="space-y-1">
                            <h2 class="text-sm font-semibold text-foreground">
                                {{ $t('pages.admin_emails.detail.configuration_title') }}
                            </h2>
                            <p class="text-sm text-muted-foreground">
                                {{ $t('pages.admin_emails.detail.configuration_description') }}
                            </p>
                        </div>

                        <dl class="mt-4 space-y-4 text-sm">
                            <div class="space-y-1.5">
                                <dt class="text-muted-foreground">{{ $t('pages.admin_emails.detail.id_label') }}</dt>
                                <dd class="font-medium text-foreground">#{{ template.id }}</dd>
                            </div>

                            <div class="space-y-1.5">
                                <dt class="text-muted-foreground">{{ $t('pages.admin_emails.detail.name_label') }}</dt>
                                <dd class="font-medium text-foreground">{{ template.name }}</dd>
                            </div>

                            <div class="space-y-1.5">
                                <dt class="text-muted-foreground">{{ $t('pages.admin_emails.detail.category_label') }}</dt>
                                <dd class="font-medium text-foreground">{{ $t(categoryLabelMap[template.category]) }}</dd>
                            </div>

                            <div class="space-y-1.5">
                                <dt class="text-muted-foreground">{{ $t('pages.admin_emails.detail.status_label') }}</dt>
                                <dd class="font-medium text-foreground">{{ $t(statusKey) }}</dd>
                            </div>
                        </dl>
                    </section>

                    <section class="rounded-xl border border-border/70 bg-background/70 p-4">
                        <div class="space-y-1">
                            <h2 class="text-sm font-semibold text-foreground">
                                {{ $t('pages.admin_emails.detail.delivery_title') }}
                            </h2>
                            <p class="text-sm text-muted-foreground">
                                {{ $t('pages.admin_emails.detail.delivery_description') }}
                            </p>
                        </div>

                        <dl class="mt-4 space-y-4 text-sm">
                            <div class="space-y-1.5">
                                <dt class="text-muted-foreground">{{ $t('pages.admin_emails.table.trigger_label') }}</dt>
                                <dd class="inline-flex max-w-full items-center gap-2 rounded-lg border border-border/70 bg-card px-3 py-2 font-mono text-xs text-foreground" :title="template.triggerRoute">
                                    <RouteIcon class="size-4 shrink-0 text-muted-foreground" />
                                    <span class="min-w-0 break-all">{{ template.triggerRoute }}</span>
                                </dd>
                            </div>

                            <div class="space-y-1.5">
                                <dt class="text-muted-foreground">{{ $t('pages.admin_emails.detail.notification_class_label') }}</dt>
                                <dd class="rounded-lg border border-border/70 bg-card px-3 py-2 font-mono text-xs text-foreground" :title="template.notificationClass">
                                    <span class="block break-all">{{ template.notificationClass }}</span>
                                </dd>
                            </div>

                            <div class="space-y-1.5">
                                <dt class="text-muted-foreground">{{ $t('pages.admin_emails.table.subject_label') }}</dt>
                                <dd class="font-medium text-foreground">{{ template.subject }}</dd>
                            </div>
                        </dl>
                    </section>
                </div>
            </section>

            <section class="rounded-xl border border-border/70 bg-card shadow-sm">
                <div class="border-b border-border/70 p-5">
                    <h2 class="text-sm font-semibold text-foreground">
                        {{ $t('pages.admin_emails.detail.audit_title') }}
                    </h2>
                    <p class="mt-1 text-sm text-muted-foreground">
                        {{ $t('pages.admin_emails.detail.audit_description') }}
                    </p>
                </div>

                <dl class="divide-y divide-border/70 text-sm">
                    <div class="space-y-1.5 p-5">
                        <dt class="text-muted-foreground">{{ $t('pages.admin_emails.table.key_label') }}</dt>
                        <dd class="break-all font-mono text-xs text-foreground">{{ template.key }}</dd>
                    </div>

                    <div class="space-y-1.5 p-5">
                        <dt class="text-muted-foreground">{{ $t('pages.admin_emails.detail.created_label') }}</dt>
                        <dd class="flex items-center gap-2 font-medium text-foreground">
                            <CalendarClock class="size-4 shrink-0 text-muted-foreground" />
                            <time v-if="template.createdAt" :datetime="template.createdAtIso ?? undefined">
                                {{ template.createdAt }}
                            </time>
                            <span v-else>-</span>
                        </dd>
                    </div>

                    <div class="space-y-1.5 p-5">
                        <dt class="text-muted-foreground">{{ $t('pages.admin_emails.detail.updated_label') }}</dt>
                        <dd class="flex items-center gap-2 font-medium text-foreground">
                            <CalendarClock class="size-4 shrink-0 text-muted-foreground" />
                            <time v-if="template.updatedAt" :datetime="template.updatedAtIso ?? undefined">
                                {{ template.updatedAt }}
                            </time>
                            <span v-else>-</span>
                        </dd>
                    </div>
                </dl>
            </section>
        </div>
    </div>
</template>
