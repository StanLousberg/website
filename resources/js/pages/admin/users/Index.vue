<script setup lang="ts">
import { Form, Head, Link, router } from '@inertiajs/vue3';
import { BadgeCheck, BadgeX, Eye, UserPlus, X } from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';
import AdminUserController from '@/actions/App/Http/Controllers/Admin/UserController';
import FormField from '@/components/FormField.vue';
import LinkButton from '@/components/LinkButton.vue';
import PageSection from '@/components/PageSection.vue';
import Pagination from '@/components/Pagination.vue';
import SearchInput from '@/components/SearchInput.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { users as adminUsers } from '@/routes/admin';
import { show as adminUserShow } from '@/routes/admin/users';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'pages.admin_users.breadcrumb',
                href: adminUsers.url(),
            },
        ],
    },
});

type UserRow = {
    id: number;
    firstName: string;
    lastName: string | null;
    username: string;
    displayName: string;
    email: string;
    role: string;
    roleKey: string;
    lastSeen: string | null;
    lastSeenState: 'never' | 'recent' | null;
    isSuspended: boolean;
    suspendedAt: string | null;
    suspendedUntil: string | null;
    suspendedReason: string | null;
    suspendedByName: string | null;
    twoFactorEnabled: boolean;
};

type PaginationLink = {
    url: string | null;
    label: string;
    active: boolean;
};

type PaginatedUsers = {
    data: UserRow[];
    current_page: number;
    last_page: number;
    per_page: number;
    from: number | null;
    to: number | null;
    total: number;
    links: PaginationLink[];
};

type RoleOption = {
    key: string;
    label: string;
};

const props = defineProps<{
    users: PaginatedUsers;
    roles: RoleOption[];
    filters: {
        search: string;
        role: string;
        status: string;
        twoFactor: string;
    };
}>();

const roleTranslationKeys: Record<string, string> = {
    admin: 'pages.admin_users.table.roles.admin',
    gebruiker: 'pages.admin_users.table.roles.gebruiker',
};

const search = ref(props.filters.search);
const selectedRole = ref<string | undefined>(props.filters.role || undefined);
const selectedStatus = ref<string | undefined>(props.filters.status || undefined);
const selectedTwoFactor = ref<string | undefined>(props.filters.twoFactor || undefined);

const hasActiveFilters = computed(
    () => search.value !== '' || !!selectedRole.value || !!selectedStatus.value || !!selectedTwoFactor.value,
);

function navigate(): void {
    router.get(
        adminUsers.url(),
        {
            ...(search.value && { search: search.value }),
            ...(selectedRole.value && { role: selectedRole.value }),
            ...(selectedStatus.value && { status: selectedStatus.value }),
            ...(selectedTwoFactor.value && { twoFactor: selectedTwoFactor.value }),
        },
        { preserveState: true, replace: true },
    );
}

function clearFilters(): void {
    search.value = '';
    selectedRole.value = undefined;
    selectedStatus.value = undefined;
    selectedTwoFactor.value = undefined;
    navigate();
}

let searchTimeout: ReturnType<typeof setTimeout>;

watch(search, () => {
    clearTimeout(searchTimeout);
    searchTimeout = setTimeout(navigate, 300);
});

watch([selectedRole, selectedStatus, selectedTwoFactor], () => {
    navigate();
});
</script>

<template>
    <Head :title="$t('pages.admin_users.meta_title')" />

    <div class="flex flex-1 flex-col gap-4 p-4">
        <PageSection
            :title="$t('pages.admin_users.table.title')"
            :description="$t('pages.admin_users.table.description')"
            container
        >

            <div class="flex flex-col gap-4 border-b border-border/70 p-4 @[860px]:flex-row @[860px]:items-start @[860px]:justify-between">
                <div class="flex flex-col gap-3 @[640px]:flex-row @[640px]:flex-wrap @[640px]:items-center">
                    <SearchInput
                        v-model="search"
                        :placeholder="$t('pages.admin_users.table.search_placeholder')"
                        class="min-w-0 @[640px]:w-64"
                    />

                    <Select v-model="selectedRole">
                        <SelectTrigger class="w-full @[640px]:w-40">
                            <SelectValue :placeholder="$t('pages.admin_users.filter.all_roles')" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem v-for="role in roles" :key="role.key" :value="role.key">
                                {{ roleTranslationKeys[role.key] ? $t(roleTranslationKeys[role.key]) : role.label }}
                            </SelectItem>
                        </SelectContent>
                    </Select>

                    <Select v-model="selectedStatus">
                        <SelectTrigger class="w-full @[640px]:w-44">
                            <SelectValue :placeholder="$t('pages.admin_users.filter.all_statuses')" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value="active">
                                {{ $t('pages.admin_users.status.active') }}
                            </SelectItem>
                            <SelectItem value="suspended">
                                {{ $t('pages.admin_users.status.suspended') }}
                            </SelectItem>
                        </SelectContent>
                    </Select>

                    <Select v-model="selectedTwoFactor">
                        <SelectTrigger class="w-full @[640px]:w-40">
                            <SelectValue :placeholder="$t('pages.admin_users.table.columns.two_factor')" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value="enabled">
                                {{ $t('pages.admin_users.filter.two_factor_enabled') }}
                            </SelectItem>
                            <SelectItem value="disabled">
                                {{ $t('pages.admin_users.filter.two_factor_disabled') }}
                            </SelectItem>
                        </SelectContent>
                    </Select>

                    <Button
                        v-if="hasActiveFilters"
                        type="button"
                        variant="ghost"
                        size="sm"
                        class="justify-start @[640px]:justify-center"
                        @click="clearFilters"
                    >
                        <X class="size-4" />
                        {{ $t('pages.admin_users.filter.clear') }}
                    </Button>
                </div>

                <div class="flex @[860px]:shrink-0">
                    <Dialog>
                        <DialogTrigger as-child>
                            <Button class="w-full @[860px]:w-auto">
                                <UserPlus />
                                {{ $t('pages.admin_users.table.add_user') }}
                            </Button>
                        </DialogTrigger>
                        <DialogContent>
                            <DialogHeader class="space-y-3">
                                <DialogTitle>{{ $t('pages.admin_users.table.add_user') }}</DialogTitle>
                                <DialogDescription>
                                    {{ $t('pages.admin_users.add_user.description') }}
                                </DialogDescription>
                            </DialogHeader>

                            <Form
                                v-bind="AdminUserController.store.form()"
                                :options="{ preserveState: true }"
                                :reset-on-error="['password', 'password_confirmation']"
                                class="space-y-4"
                                #default="{ errors, processing }"
                            >
                                <div class="grid gap-4 md:grid-cols-2">
                                    <FormField id="add-first-name" :label="$t('forms.first_name')" :error="errors.first_name">
                                        <Input id="add-first-name" name="first_name" autocomplete="off" />
                                    </FormField>

                                    <FormField id="add-last-name" :label="$t('forms.last_name')" :error="errors.last_name">
                                        <Input id="add-last-name" name="last_name" autocomplete="off" />
                                    </FormField>
                                </div>

                                <FormField id="add-username" :label="$t('forms.username')" :error="errors.username">
                                    <Input id="add-username" name="username" autocomplete="off" />
                                </FormField>

                                <FormField id="add-email" :label="$t('forms.email_address')" :error="errors.email">
                                    <Input id="add-email" name="email" type="email" autocomplete="off" />
                                </FormField>

                                <FormField id="add-role" :label="$t('pages.admin_user.form.role')" :error="errors.role">
                                    <select
                                        id="add-role"
                                        name="role"
                                        class="flex h-10 w-full rounded-md border border-input bg-background px-3 py-2 text-sm text-foreground ring-offset-background transition-colors placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50"
                                    >
                                        <option
                                            v-for="role in roles"
                                            :key="role.key"
                                            :value="role.key"
                                        >
                                            {{ roleTranslationKeys[role.key] ? $t(roleTranslationKeys[role.key]) : role.label }}
                                        </option>
                                    </select>
                                </FormField>

                                <FormField id="add-password" :label="$t('forms.password')" :error="errors.password">
                                    <Input id="add-password" name="password" type="password" autocomplete="new-password" />
                                </FormField>

                                <FormField id="add-password-confirmation" :label="$t('forms.confirm_password')">
                                    <Input id="add-password-confirmation" name="password_confirmation" type="password" autocomplete="new-password" />
                                </FormField>

                                <DialogFooter class="gap-2">
                                    <DialogClose as-child>
                                        <Button type="button" variant="secondary">
                                            {{ $t('common.cancel') }}
                                        </Button>
                                    </DialogClose>
                                    <Button type="submit" :disabled="processing">
                                        {{ $t('pages.admin_users.add_user.submit') }}
                                    </Button>
                                </DialogFooter>
                            </Form>
                        </DialogContent>
                    </Dialog>
                </div>
            </div>

            <div class="divide-y divide-border/70 @[700px]:hidden">
                <div v-if="users.data.length === 0" class="p-8 text-center text-sm text-muted-foreground">
                    {{ $t('pages.admin_users.no_results') }}
                </div>

                <div
                    v-for="user in users.data"
                    :key="`mobile-${user.id}`"
                    class="space-y-4 p-4"
                >
                    <div class="flex items-start justify-between gap-3">
                        <div class="space-y-1">
                            <Link
                                :href="adminUserShow.url(user.id)"
                                class="font-mono text-xs text-muted-foreground underline decoration-border underline-offset-4 transition-colors hover:text-foreground hover:decoration-foreground"
                            >
                                #{{ user.id }}
                            </Link>
                            <div class="flex flex-col gap-1">
                                <span class="font-medium text-foreground">{{ user.displayName }}</span>
                                <span class="text-xs text-muted-foreground">{{ user.username }}</span>
                                <span class="text-sm text-muted-foreground">{{ user.email }}</span>
                            </div>
                        </div>

                        <Button
                            variant="ghost"
                            size="icon-sm"
                            class="shrink-0 rounded-md border border-border/60"
                            as-child
                            :aria-label="$t('pages.admin_users.table.row_actions')"
                        >
                            <Link :href="adminUserShow.url(user.id)">
                                <Eye class="size-4" />
                            </Link>
                        </Button>
                    </div>

                    <div class="grid grid-cols-2 gap-3 text-sm @[520px]:grid-cols-4">
                        <div class="space-y-1">
                            <p class="text-xs uppercase tracking-wide text-muted-foreground">
                                {{ $t('pages.admin_users.table.columns.role') }}
                            </p>
                            <p class="text-foreground">
                                {{ roleTranslationKeys[user.roleKey] ? $t(roleTranslationKeys[user.roleKey]) : user.role }}
                            </p>
                        </div>

                        <div class="space-y-1">
                            <p class="text-xs uppercase tracking-wide text-muted-foreground">
                                {{ $t('pages.admin_users.table.columns.two_factor') }}
                            </p>
                            <div class="flex items-center">
                                <BadgeCheck
                                    v-if="user.twoFactorEnabled"
                                    class="size-4 text-emerald-500"
                                    :aria-label="$t('pages.admin_users.table.two_factor_enabled')"
                                />
                                <BadgeX
                                    v-else
                                    class="size-4 text-rose-500"
                                    :aria-label="$t('pages.admin_users.table.two_factor_disabled')"
                                />
                            </div>
                        </div>

                        <div class="space-y-1">
                            <p class="text-xs uppercase tracking-wide text-muted-foreground">
                                {{ $t('pages.admin_users.table.columns.status') }}
                            </p>
                            <Badge :variant="user.isSuspended ? 'destructive' : 'secondary'">
                                {{ user.isSuspended ? $t('pages.admin_users.status.suspended') : $t('pages.admin_users.status.active') }}
                            </Badge>
                        </div>

                        <div class="space-y-1">
                            <p class="text-xs uppercase tracking-wide text-muted-foreground">
                                {{ $t('pages.admin_users.table.columns.last_seen') }}
                            </p>
                            <p class="text-foreground">
                                {{
                                    user.lastSeenState
                                        ? $t(`pages.admin_users.table.last_seen_states.${user.lastSeenState}`)
                                        : (user.lastSeen ?? $t('pages.admin_users.table.not_available'))
                                }}
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="hidden overflow-x-auto @[700px]:block">
                <table class="w-full min-w-[700px] text-left text-sm">
                    <thead class="bg-muted/40 text-xs uppercase tracking-wide text-muted-foreground">
                        <tr>
                            <th class="px-4 py-3 font-medium">{{ $t('pages.admin_users.table.columns.id') }}</th>
                            <th class="px-4 py-3 font-medium">{{ $t('pages.admin_users.table.columns.user') }}</th>
                            <th class="px-4 py-3 font-medium">{{ $t('pages.admin_users.table.columns.role') }}</th>
                            <th class="w-32 px-4 py-3 font-medium">{{ $t('pages.admin_users.table.columns.status') }}</th>
                            <th class="w-16 px-4 py-3 text-center font-medium">{{ $t('pages.admin_users.table.columns.two_factor') }}</th>
                            <th class="w-36 px-3 py-3 font-medium">{{ $t('pages.admin_users.table.columns.last_seen') }}</th>
                            <th class="w-28 px-2 py-3 text-right font-medium">{{ $t('pages.admin_users.table.columns.actions') }}</th>
                        </tr>
                    </thead>

                    <tbody>
                        <tr v-if="users.data.length === 0">
                            <td colspan="7" class="px-4 py-8 text-center text-sm text-muted-foreground">
                                {{ $t('pages.admin_users.no_results') }}
                            </td>
                        </tr>

                        <tr
                            v-for="user in users.data"
                            :key="user.id"
                            class="border-t border-border/70 transition-colors hover:bg-muted/30"
                        >
                            <td class="px-4 py-4 align-middle font-mono text-xs text-muted-foreground">
                                <Link
                                    :href="adminUserShow.url(user.id)"
                                    class="underline decoration-border underline-offset-4 transition-colors hover:text-foreground hover:decoration-foreground"
                                >
                                    #{{ user.id }}
                                </Link>
                            </td>
                            <td class="px-4 py-4 align-middle">
                                <div class="flex flex-col gap-1">
                                    <span class="font-medium text-foreground">{{ user.displayName }}</span>
                                    <span class="text-xs text-muted-foreground">{{ user.username }}</span>
                                    <span class="text-sm text-muted-foreground">{{ user.email }}</span>
                                </div>
                            </td>
                            <td class="px-4 py-4 align-middle text-foreground">
                                {{ roleTranslationKeys[user.roleKey] ? $t(roleTranslationKeys[user.roleKey]) : user.role }}
                            </td>
                            <td class="px-4 py-4 align-middle">
                                <Badge :variant="user.isSuspended ? 'destructive' : 'secondary'">
                                    {{ user.isSuspended ? $t('pages.admin_users.status.suspended') : $t('pages.admin_users.status.active') }}
                                </Badge>
                            </td>
                            <td class="px-4 py-4 align-middle">
                                <div class="flex justify-center">
                                    <BadgeCheck
                                        v-if="user.twoFactorEnabled"
                                        class="size-4 text-emerald-500"
                                        :aria-label="$t('pages.admin_users.table.two_factor_enabled')"
                                    />
                                    <BadgeX
                                        v-else
                                        class="size-4 text-rose-500"
                                        :aria-label="$t('pages.admin_users.table.two_factor_disabled')"
                                    />
                                </div>
                            </td>
                            <td class="px-3 py-4 align-middle text-muted-foreground">
                                {{
                                    user.lastSeenState
                                        ? $t(`pages.admin_users.table.last_seen_states.${user.lastSeenState}`)
                                        : (user.lastSeen ?? $t('pages.admin_users.table.not_available'))
                                }}
                            </td>
                            <td class="px-2 py-4 align-middle text-right">
                                <LinkButton :href="adminUserShow.url(user.id)">
                                    <Eye class="size-4" />
                                    {{ $t('common.view') }}
                                </LinkButton>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <Pagination
                :current-page="users.current_page"
                :last-page="users.last_page"
                :from="users.from"
                :to="users.to"
                :total="users.total"
                :links="users.links"
            />
        </PageSection>
    </div>
</template>
