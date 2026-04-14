<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { Pencil, Search, Settings2 } from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';
import Pagination from '@/components/Pagination.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import admin from '@/routes/admin';
import { show as adminEmailShow, layout as adminEmailsLayout } from '@/routes/admin/emails';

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
    availableCategories: EmailTemplate['category'][];
    filters: {
        search: string;
        category: string;
    };
}>();

const templates = computed(() => props.templates);

const search = ref(props.filters.search);
const selectedCategory = ref<'all' | EmailTemplate['category']>(
    (props.filters.category || 'all') as 'all' | EmailTemplate['category'],
);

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

const filteredTemplates = computed(() => templates.value.data);

const categoryLabelMap: Record<EmailTemplate['category'], string> = {
    account: 'pages.admin_emails.category.account',
    customer: 'pages.admin_emails.category.customer',
    billing: 'pages.admin_emails.category.billing',
    system: 'pages.admin_emails.category.system',
};

const availableCategories = computed(() => props.availableCategories);
</script>

<template>
    <Head :title="$t('pages.admin_emails.meta_title')" />

    <div class="flex flex-1 flex-col gap-4 p-4">
        <section class="@container rounded-xl border border-border/70 bg-card shadow-sm">
            <div class="flex flex-col gap-2 border-b border-border/70 p-4 @[860px]:flex-row @[860px]:items-center @[860px]:justify-between">
                <div class="min-w-0">
                    <h2 class="text-sm font-semibold text-foreground">
                        {{ $t('pages.admin_emails.table.title') }}
                    </h2>
                    <p class="text-sm text-muted-foreground">
                        {{ $t('pages.admin_emails.table.description') }}
                    </p>
                </div>

                <span class="self-start rounded-full border border-border/70 bg-background px-3 py-1 text-xs font-medium text-muted-foreground @[860px]:self-auto">
                    {{ templates.total }} {{ $t('pages.admin_emails.table.count_label') }}
                </span>

                <Button variant="outline" size="sm" as-child class="self-start @[860px]:self-auto">
                    <Link :href="adminEmailsLayout.url()" class="inline-flex items-center gap-1.5">
                        <Settings2 class="size-4" />
                        {{ $t('pages.admin_email_layout.manage_button') }}
                    </Link>
                </Button>
            </div>

            <div class="flex flex-col gap-3 border-b border-border/70 p-4 @[900px]:flex-row @[900px]:items-center @[900px]:justify-between">
                <div class="relative min-w-0 @[900px]:w-80 @[900px]:shrink-0">
                    <Search class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
                    <Input
                        v-model="search"
                        :placeholder="$t('pages.admin_emails.table.search_placeholder')"
                        class="pl-9"
                    />
                </div>

                <div class="flex flex-wrap gap-2">
                    <button
                        type="button"
                        class="inline-flex h-9 items-center rounded-md border px-3 text-sm font-medium transition-colors"
                        :class="
                            selectedCategory === 'all'
                                ? 'border-foreground bg-foreground text-background'
                                : 'border-border/70 bg-background text-muted-foreground hover:bg-muted/40 hover:text-foreground'
                        "
                        @click="selectedCategory = 'all'"
                    >
                        {{ $t('pages.admin_emails.filter.all') }}
                    </button>

                    <button
                        v-for="category in availableCategories"
                        :key="category"
                        type="button"
                        class="inline-flex h-9 items-center rounded-md border px-3 text-sm font-medium transition-colors"
                        :class="
                            selectedCategory === category
                                ? 'border-foreground bg-foreground text-background'
                                : 'border-border/70 bg-background text-muted-foreground hover:bg-muted/40 hover:text-foreground'
                        "
                        @click="selectedCategory = category"
                    >
                        {{ $t(categoryLabelMap[category]) }}
                    </button>
                </div>
            </div>

            <div v-if="filteredTemplates.length > 0" class="divide-y divide-border/70">
                <div
                    v-for="template in filteredTemplates"
                    :key="template.id"
                    class="flex items-start justify-between gap-3 px-4 py-4 transition-colors hover:bg-muted/10 @[900px]:gap-4 @[900px]:px-5 @[900px]:py-5"
                >
                    <div class="min-w-0 flex-1 space-y-2">
                        <div class="flex items-center gap-2">
                            <span
                                class="size-2.5 rounded-full"
                                :class="template.enabled ? 'bg-emerald-500' : 'bg-rose-500'"
                                aria-hidden="true"
                            />

                            <h3 class="truncate text-sm font-semibold text-foreground @[900px]:text-base">
                                {{ template.name }}
                            </h3>

                            <span class="inline-flex items-center rounded-full border border-border/70 bg-background px-2.5 py-1 text-xs font-medium text-muted-foreground">
                                {{ $t(categoryLabelMap[template.category]) }}
                            </span>
                        </div>

                        <p class="line-clamp-2 text-sm text-muted-foreground">
                            {{ template.subject }}
                        </p>
                    </div>

                    <div class="flex shrink-0 flex-col items-end gap-2">
                        <Button variant="ghost" size="sm" as-child>
                            <Link :href="adminEmailShow.url(template.id)" class="inline-flex items-center gap-1.5 px-1.5">
                                <Pencil class="size-4" />
                                <span>{{ $t('pages.admin_emails.table.edit') }}</span>
                            </Link>
                        </Button>

                        <span class="text-right text-xs text-muted-foreground">
                            <span class="font-medium text-foreground/80">{{ $t('pages.admin_emails.table.updated_label') }}</span>
                            {{ template.updatedAt ?? '-' }}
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