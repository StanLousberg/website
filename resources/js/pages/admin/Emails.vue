<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { Search } from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';
import Pagination from '@/components/Pagination.vue';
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
    key: string;
    name: string;
    subject: string;
    category: 'account' | 'customer' | 'billing' | 'system';
    triggerRoute: string;
    enabled: boolean;
    updatedAt: string | null;
};

type PaginationLink = {
    url: string | null;
    label: string;
    active: boolean;
};

type PaginatedTemplates = {
    data: EmailTemplate[];
    current_page: number;
    last_page: number;
    from: number | null;
    to: number | null;
    total: number;
    links: PaginationLink[];
};

const props = defineProps<{
    templates: PaginatedTemplates;
    filters: {
        search: string;
        category: string;
    };
}>();

const templates = computed(() => props.templates);

const search = ref(props.filters.search);
const selectedCategory = ref<'all' | EmailTemplate['category']>((props.filters.category || 'all') as 'all' | EmailTemplate['category']);

function navigate(): void {
    router.get(
        admin.emails.url(),
        {
            ...(search.value && { search: search.value }),
            ...(selectedCategory.value !== 'all' && { category: selectedCategory.value }),
        },
        { preserveState: true, replace: true },
    );
}

let searchTimeout: ReturnType<typeof setTimeout>;

watch(search, () => {
    clearTimeout(searchTimeout);
    searchTimeout = setTimeout(navigate, 300);
});

watch(selectedCategory, () => {
    navigate();
});

const filteredTemplates = computed(() => {
    return templates.value.data;
});

const categoryLabelMap: Record<EmailTemplate['category'], string> = {
    account: 'pages.admin_emails.category.account',
    customer: 'pages.admin_emails.category.customer',
    billing: 'pages.admin_emails.category.billing',
    system: 'pages.admin_emails.category.system',
};
</script>

<template>
    <Head :title="$t('pages.admin_emails.meta_title')" />

    <div class="flex flex-1 flex-col gap-4 p-4">
        <section class="@container rounded-xl border border-border/70 bg-card shadow-sm">
            <div class="space-y-1 border-b border-border/70 p-4">
                <h2 class="text-sm font-semibold text-foreground">
                    {{ $t('pages.admin_emails.table.title') }}
                </h2>
                <p class="text-sm text-muted-foreground">
                    {{ $t('pages.admin_emails.table.description') }}
                </p>
            </div>

            <div class="flex flex-col gap-3 border-b border-border/70 p-4 @[860px]:flex-row @[860px]:items-center @[860px]:justify-between">
                <div class="relative min-w-0 @[640px]:w-80">
                    <Search class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
                    <Input
                        v-model="search"
                        :placeholder="$t('pages.admin_emails.table.search_placeholder')"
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
                        {{ $t('pages.admin_emails.filter.all') }}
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
                        {{ $t('pages.admin_emails.category.account') }}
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
                        {{ $t('pages.admin_emails.category.customer') }}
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
                        {{ $t('pages.admin_emails.category.billing') }}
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
                        {{ $t('pages.admin_emails.category.system') }}
                    </button>
                </div>
            </div>

            <div class="border-b border-border/70 px-5 py-4">
                <div class="flex items-center justify-between">
                    <h2 class="text-sm font-semibold text-foreground">
                        {{ $t('pages.admin_emails.table.overview_title') }}
                    </h2>
                    <span class="text-sm text-muted-foreground">
                        {{ templates.total }} {{ $t('pages.admin_emails.table.count_label') }}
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
                                {{ template.enabled ? $t('pages.admin_emails.table.status_active') : $t('pages.admin_emails.table.status_inactive') }}
                            </span>

                            <span
                                class="rounded-full bg-muted px-2.5 py-1 text-xs font-medium text-muted-foreground"
                            >
                                {{ $t(categoryLabelMap[template.category]) }}
                            </span>
                        </div>

                        <p class="mt-2 text-sm text-foreground">
                            <span class="font-medium">{{ $t('pages.admin_emails.table.subject_label') }}:</span>
                            {{ template.subject }}
                        </p>
                        <p class="mt-1 text-xs text-muted-foreground">
                            <span class="font-medium">{{ $t('pages.admin_emails.table.key_label') }}:</span>
                            {{ template.key }}
                            ·
                            <span class="font-medium">{{ $t('pages.admin_emails.table.trigger_label') }}:</span>
                            {{ template.triggerRoute }}
                        </p>
                    </div>

                    <div class="flex flex-col items-start gap-3 lg:items-end">
                        <span class="text-xs text-muted-foreground">
                            {{ $t('pages.admin_emails.table.updated_label') }} {{ template.updatedAt ?? '-' }}
                        </span>
                    </div>
                </div>
            </div>

            <div v-else class="px-5 py-12 text-center">
                <p class="text-sm font-medium text-foreground">
                    {{ $t('pages.admin_emails.table.empty_title') }}
                </p>
                <p class="mt-1 text-sm text-muted-foreground">
                    {{ $t('pages.admin_emails.table.empty_description') }}
                </p>
            </div>

            <Pagination
                :current-page="templates.current_page"
                :last-page="templates.last_page"
                :from="templates.from"
                :to="templates.to"
                :total="templates.total"
                :links="templates.links"
            />
        </section>
    </div>
</template>