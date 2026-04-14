<script setup lang="ts">
import { Form, Head, Link, router } from '@inertiajs/vue3';
import { BadgeCheck, BadgeX, Eye, Search, UserPlus, X } from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';
import AdminUserController from '@/actions/App/Http/Controllers/Admin/UserController';
import InputError from '@/components/InputError.vue';
import Pagination from '@/components/Pagination.vue';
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
    name: string;
    email: string;
    role: string;
    roleKey: string;
    lastSeen: string | null;
    lastSeenState: 'never' | 'recent' | null;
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
        twoFactor: string;
    };
}>();

const roleTranslationKeys: Record<string, string> = {
    admin: 'pages.admin_users.table.roles.admin',
    gebruiker: 'pages.admin_users.table.roles.gebruiker',
};

const search = ref(props.filters.search);
const selectedRole = ref<string | undefined>(props.filters.role || undefined);
const selectedTwoFactor = ref<string | undefined>(props.filters.twoFactor || undefined);

const hasActiveFilters = computed(
    () => search.value !== '' || !!selectedRole.value || !!selectedTwoFactor.value,
);

function navigate(): void {
    router.get(
        adminUsers.url(),
        {
            ...(search.value && { search: search.value }),
            ...(selectedRole.value && { role: selectedRole.value }),
            ...(selectedTwoFactor.value && { twoFactor: selectedTwoFactor.value }),
        },
        { preserveState: true, replace: true },
    );
}

function clearFilters(): void {
    search.value = '';
    selectedRole.value = undefined;
    selectedTwoFactor.value = undefined;
    navigate();
}

let searchTimeout: ReturnType<typeof setTimeout>;

watch(search, () => {
    clearTimeout(searchTimeout);
    searchTimeout = setTimeout(navigate, 300);
});

watch([selectedRole, selectedTwoFactor], () => {
    navigate();
});
</script>

<template>
    <Head :title="$t('pages.admin_users.meta_title')" />

    <div class="flex flex-1 flex-col gap-4 p-4">
        <section class="@container rounded-xl border border-border/70 bg-card shadow-sm">
            <div class="space-y-1 border-b border-border/70 p-4">
                <h2 class="text-sm font-semibold text-foreground">
                    {{ $t('pages.admin_users.table.title') }}
                </h2>
                <p class="text-sm text-muted-foreground">
                    {{ $t('pages.admin_users.table.description') }}
                </p>
            </div>

            <div class="flex flex-col gap-4 border-b border-border/70 p-4 @[860px]:flex-row @[860px]:items-start @[860px]:justify-between">
                <div class="flex flex-col gap-3 @[640px]:flex-row @[640px]:flex-wrap @[640px]:items-center">
                    <div class="relative min-w-0 @[640px]:w-64">
                        <Search class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
                        <Input
                            v-model="search"
                            :placeholder="$t('pages.admin_users.table.search_placeholder')"
                            class="pl-9"
                        />
                    </div>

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
                                <div class="space-y-2">
                                    <label for="add-name" class="text-sm font-medium text-foreground">
                                        {{ $t('forms.name') }}
                                    </label>
                                    <Input id="add-name" name="name" autocomplete="off" />
                                    <InputError :message="errors.name" />
                                </div>

                                <div class="space-y-2">
                                    <label for="add-email" class="text-sm font-medium text-foreground">
                                        {{ $t('forms.email_address') }}
                                    </label>
                                    <Input id="add-email" name="email" type="email" autocomplete="off" />
                                    <InputError :message="errors.email" />
                                </div>

                                <div class="space-y-2">
                                    <label for="add-role" class="text-sm font-medium text-foreground">
                                        {{ $t('pages.admin_user.form.role') }}
                                    </label>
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
                                    <InputError :message="errors.role" />
                                </div>

                                <div class="space-y-2">
                                    <label for="add-password" class="text-sm font-medium text-foreground">
                                        {{ $t('forms.password') }}
                                    </label>
                                    <Input id="add-password" name="password" type="password" autocomplete="new-password" />
                                    <InputError :message="errors.password" />
                                </div>

                                <div class="space-y-2">
                                    <label for="add-password-confirmation" class="text-sm font-medium text-foreground">
                                        {{ $t('forms.confirm_password') }}
                                    </label>
                                    <Input id="add-password-confirmation" name="password_confirmation" type="password" autocomplete="new-password" />
                                </div>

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
                                <span class="font-medium text-foreground">{{ user.name }}</span>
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

                    <div class="grid grid-cols-3 gap-3 text-sm">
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
                            <th class="w-16 px-4 py-3 text-center font-medium">{{ $t('pages.admin_users.table.columns.two_factor') }}</th>
                            <th class="w-36 px-3 py-3 font-medium">{{ $t('pages.admin_users.table.columns.last_seen') }}</th>
                            <th class="w-28 px-2 py-3 text-right font-medium">{{ $t('pages.admin_users.table.columns.actions') }}</th>
                        </tr>
                    </thead>

                    <tbody>
                        <tr v-if="users.data.length === 0">
                            <td colspan="6" class="px-4 py-8 text-center text-sm text-muted-foreground">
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
                                    <span class="font-medium text-foreground">{{ user.name }}</span>
                                    <span class="text-sm text-muted-foreground">{{ user.email }}</span>
                                </div>
                            </td>
                            <td class="px-4 py-4 align-middle text-foreground">
                                {{ roleTranslationKeys[user.roleKey] ? $t(roleTranslationKeys[user.roleKey]) : user.role }}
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
                                <Button variant="outline" size="sm" as-child>
                                    <Link :href="adminUserShow.url(user.id)">
                                        <Eye class="size-4" />
                                        Bekijken
                                    </Link>
                                </Button>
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
        </section>
    </div>
</template>