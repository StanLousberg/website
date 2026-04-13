<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { LayoutTemplate, Search } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import admin from '@/routes/admin';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'pages.admin_emails.breadcrumb',
                href: admin.emails(),
            },
        ],
    },
});

type EmailTemplate = {
    id: number;
    name: string;
    subject: string;
    category: 'account' | 'customer' | 'billing' | 'system';
    enabled: boolean;
    updatedAt: string;
};

const search = ref('');
const selectedCategory = ref<'all' | EmailTemplate['category']>('all');

const templates = ref<EmailTemplate[]>([
    {
        id: 1,
        name: 'Wachtwoord reset link',
        subject: 'Notification: Illuminate\\Auth\\Notifications\\ResetPassword | Trigger: POST /forgot-password (route: password.email)',
        category: 'account',
        enabled: true,
        updatedAt: '13 apr 2026',
    },
    {
        id: 2,
        name: 'E-mail verificatie link',
        subject: 'Notification: Illuminate\\Auth\\Notifications\\VerifyEmail | Trigger: POST /email/verification-notification (route: verification.send)',
        category: 'account',
        enabled: true,
        updatedAt: '13 apr 2026',
    },
]);

const filteredTemplates = computed(() => {
    return templates.value.filter((template) => {
        const q = search.value.toLowerCase();

        const matchesSearch =
            !q ||
            template.name.toLowerCase().includes(q) ||
            template.subject.toLowerCase().includes(q) ||
            template.category.toLowerCase().includes(q);

        const matchesCategory =
            selectedCategory.value === 'all' || template.category === selectedCategory.value;

        return matchesSearch && matchesCategory;
    });
});

const categoryLabelMap: Record<EmailTemplate['category'], string> = {
    account: 'Account',
    customer: 'Klant',
    billing: 'Facturatie',
    system: 'Systeem',
};
</script>

<template>
    <Head :title="$t('pages.admin_emails.meta_title')" />

    <div class="flex flex-1 flex-col gap-6 p-4">
        <div class="rounded-xl border border-border/70 bg-card p-5 shadow-sm">
            <div class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
                <div>
                    <h1 class="text-xl font-semibold text-foreground">
                        E-mailtemplates
                    </h1>
                    <p class="text-sm text-muted-foreground">
                        Beheer de systeemmails van de applicatie.
                    </p>
                </div>

                <Button variant="outline" as-child>
                    <Link href="#">
                        <LayoutTemplate />
                        Algemene e-mailtemplate
                    </Link>
                </Button>
            </div>

            <div class="mt-4 flex flex-col gap-3 md:flex-row md:items-center md:justify-between">
                <div class="relative w-full md:max-w-md">
                    <Search class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
                    <Input
                        v-model="search"
                        placeholder="Zoek op naam, onderwerp of categorie..."
                        class="pl-9"
                    />
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <button
                        type="button"
                        class="rounded-xl px-3 py-2 text-sm font-medium transition"
                        :class="
                            selectedCategory === 'all'
                                ? 'bg-foreground text-background'
                                : 'border border-border/70 text-muted-foreground hover:bg-muted/40 hover:text-foreground'
                        "
                        @click="selectedCategory = 'all'"
                    >
                        Alles
                    </button>

                    <button
                        type="button"
                        class="rounded-xl px-3 py-2 text-sm font-medium transition"
                        :class="
                            selectedCategory === 'account'
                                ? 'bg-foreground text-background'
                                : 'border border-border/70 text-muted-foreground hover:bg-muted/40 hover:text-foreground'
                        "
                        @click="selectedCategory = 'account'"
                    >
                        Account
                    </button>

                    <button
                        type="button"
                        class="rounded-xl px-3 py-2 text-sm font-medium transition"
                        :class="
                            selectedCategory === 'customer'
                                ? 'bg-foreground text-background'
                                : 'border border-border/70 text-muted-foreground hover:bg-muted/40 hover:text-foreground'
                        "
                        @click="selectedCategory = 'customer'"
                    >
                        Klant
                    </button>

                    <button
                        type="button"
                        class="rounded-xl px-3 py-2 text-sm font-medium transition"
                        :class="
                            selectedCategory === 'billing'
                                ? 'bg-foreground text-background'
                                : 'border border-border/70 text-muted-foreground hover:bg-muted/40 hover:text-foreground'
                        "
                        @click="selectedCategory = 'billing'"
                    >
                        Facturatie
                    </button>

                    <button
                        type="button"
                        class="rounded-xl px-3 py-2 text-sm font-medium transition"
                        :class="
                            selectedCategory === 'system'
                                ? 'bg-foreground text-background'
                                : 'border border-border/70 text-muted-foreground hover:bg-muted/40 hover:text-foreground'
                        "
                        @click="selectedCategory = 'system'"
                    >
                        Systeem
                    </button>
                </div>
            </div>
        </div>

        <div class="overflow-hidden rounded-xl border border-border/70 bg-card shadow-sm">
            <div class="border-b border-border/70 px-5 py-4">
                <div class="flex items-center justify-between">
                    <h2 class="text-sm font-semibold text-foreground">
                        Templates
                    </h2>
                    <span class="text-sm text-muted-foreground">
                        {{ filteredTemplates.length }} templates
                    </span>
                </div>
            </div>

            <div v-if="filteredTemplates.length > 0" class="divide-y divide-border/70">
                <div
                    v-for="template in filteredTemplates"
                    :key="template.id"
                    class="flex flex-col gap-4 px-5 py-4 lg:flex-row lg:items-center lg:justify-between transition-colors hover:bg-muted/30"
                >
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <h3 class="text-sm font-semibold text-foreground">
                                {{ template.name }}
                            </h3>

                            <span
                                class="rounded-full px-2.5 py-1 text-xs font-medium"
                                :class="
                                    template.enabled
                                        ? 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400'
                                        : 'bg-muted text-muted-foreground'
                                "
                            >
                                {{ template.enabled ? 'Actief' : 'Inactief' }}
                            </span>

                            <span
                                class="rounded-full bg-muted px-2.5 py-1 text-xs font-medium text-muted-foreground"
                            >
                                {{ categoryLabelMap[template.category] }}
                            </span>
                        </div>

                        <p class="mt-2 text-sm text-foreground">
                            <span class="font-medium">Onderwerp:</span>
                            {{ template.subject }}
                        </p>
                    </div>

                    <div class="flex flex-col items-start gap-3 lg:items-end">
                        <span class="text-xs text-muted-foreground">
                            Laatst gewijzigd op {{ template.updatedAt }}
                        </span>

                        <div class="flex items-center gap-2">
                            <Button variant="outline" as-child>
                                <Link href="#">
                                    Preview
                                </Link>
                            </Button>

                            <Button as-child>
                                <Link href="#">
                                    Bewerken
                                </Link>
                            </Button>
                        </div>
                    </div>
                </div>
            </div>

            <div v-else class="px-5 py-12 text-center">
                <p class="text-sm font-medium text-foreground">
                    Geen templates gevonden
                </p>
                <p class="mt-1 text-sm text-muted-foreground">
                    Pas je zoekopdracht of filters aan.
                </p>
            </div>
        </div>
    </div>
</template>