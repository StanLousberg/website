<script setup lang="ts">
import { Form, Head, setLayoutProps } from '@inertiajs/vue3';
import { computed, watchEffect } from 'vue';
import AdminUserController from '@/actions/App/Http/Controllers/Admin/UserController';
import BackButton from '@/components/BackButton.vue';
import DetailList from '@/components/DetailList.vue';
import DetailListItem from '@/components/DetailListItem.vue';
import FormField from '@/components/FormField.vue';
import PageSection from '@/components/PageSection.vue';
import SaveButton from '@/components/SaveButton.vue';
import StatusDot from '@/components/StatusDot.vue';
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
import { users as adminUsers } from '@/routes/admin';
import { show as adminUserShow } from '@/routes/admin/users';

type UserDetail = {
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
    canDelete: boolean;
    canManageRole: boolean;
    canSuspend: boolean;
};

type RoleOption = {
    key: string;
    label: string;
};

const props = defineProps<{
    user: UserDetail;
    roles: RoleOption[];
}>();

const roleTranslationKeys: Record<string, string> = {
    admin: 'pages.admin_user.roles.admin',
    gebruiker: 'pages.admin_user.roles.gebruiker',
};

const lastSeenText = computed<string>(() => {
    if (props.user.lastSeenState === 'recent') {
        return 'pages.admin_users.table.last_seen_states.recent';
    }

    if (props.user.lastSeenState === 'never') {
        return 'pages.admin_users.table.last_seen_states.never';
    }

    return props.user.lastSeen ?? 'pages.admin_user.overview.not_available';
});

watchEffect(() => {
    setLayoutProps({
        breadcrumbs: [
            {
                title: 'pages.admin_user.breadcrumb_back',
                href: adminUsers.url(),
            },
            {
                title: props.user.displayName,
                href: adminUserShow.url(props.user.id),
            },
        ],
    });
});
</script>

<template>
    <Head :title="user.displayName" />

    <div class="flex flex-1 flex-col gap-4 p-4">
        <div class="flex flex-col gap-3">
            <div>
                <BackButton :href="adminUsers.url()">
                    {{ $t('pages.admin_user.back_to_overview') }}
                </BackButton>
            </div>
        </div>

        <div class="grid gap-4 xl:grid-cols-[320px_minmax(0,1fr)]">
            <PageSection :title="$t('pages.admin_user.overview.title')">
                <DetailList>
                    <DetailListItem :label="$t('pages.admin_user.overview.id')">
                        #{{ user.id }}
                    </DetailListItem>

                    <DetailListItem :label="$t('pages.admin_user.overview.name')">
                        {{ user.displayName }}
                    </DetailListItem>

                    <DetailListItem :label="$t('forms.username')">
                        {{ user.username }}
                    </DetailListItem>

                    <DetailListItem :label="$t('pages.admin_user.overview.email')">
                        <span class="truncate" :title="user.email">{{ user.email }}</span>
                    </DetailListItem>

                    <DetailListItem :label="$t('pages.admin_user.overview.role')">
                        {{ roleTranslationKeys[user.roleKey] ? $t(roleTranslationKeys[user.roleKey]) : user.role }}
                    </DetailListItem>

                    <DetailListItem :label="$t('pages.admin_user.account_status.current')">
                        <Badge :variant="user.isSuspended ? 'destructive' : 'secondary'">
                            {{ user.isSuspended ? $t('pages.admin_user.account_status.suspended') : $t('pages.admin_user.account_status.active') }}
                        </Badge>
                    </DetailListItem>

                    <DetailListItem v-if="user.suspendedAt" :label="$t('pages.admin_user.account_status.suspended_at')">
                        {{ user.suspendedAt }}
                    </DetailListItem>

                    <DetailListItem v-if="user.suspendedUntil" :label="$t('pages.admin_user.account_status.suspended_until')">
                        {{ user.suspendedUntil }}
                    </DetailListItem>

                    <DetailListItem v-if="user.suspendedByName" :label="$t('pages.admin_user.account_status.suspended_by')">
                        {{ user.suspendedByName }}
                    </DetailListItem>

                    <DetailListItem v-if="user.suspendedReason" :label="$t('pages.admin_user.account_status.reason')">
                        <span class="whitespace-pre-wrap text-right">{{ user.suspendedReason }}</span>
                    </DetailListItem>

                    <DetailListItem :label="$t('pages.admin_user.overview.two_factor')">
                        <div class="flex items-center justify-end gap-2">
                            <StatusDot :active="user.twoFactorEnabled" />
                            <span class="truncate">
                                {{ user.twoFactorEnabled ? $t('pages.admin_user.overview.two_factor_enabled') : $t('pages.admin_user.overview.two_factor_disabled') }}
                            </span>
                        </div>
                    </DetailListItem>

                    <DetailListItem :label="$t('pages.admin_user.overview.last_login')">
                        <span class="truncate">
                            {{ user.lastSeenState ? $t(lastSeenText) : lastSeenText }}
                        </span>
                    </DetailListItem>
                </DetailList>
            </PageSection>

            <div class="space-y-4">
                <PageSection :title="$t('pages.admin_user.form.title')">
                    <Form
                        v-bind="AdminUserController.update.form(user.id)"
                        :options="{
                            preserveScroll: true,
                        }"
                        :reset-on-error="['password', 'password_confirmation']"
                        class="space-y-4 p-4"
                        v-slot="{ errors, processing, recentlySuccessful }"
                    >
                        <div class="grid gap-4 md:grid-cols-2">
                            <FormField id="first_name" :label="$t('forms.first_name')" :error="errors.first_name">
                                <Input id="first_name" name="first_name" :default-value="user.firstName" />
                            </FormField>

                            <FormField id="last_name" :label="$t('forms.last_name')" :error="errors.last_name">
                                <Input id="last_name" name="last_name" :default-value="user.lastName ?? ''" />
                            </FormField>
                        </div>

                        <div class="grid gap-4 md:grid-cols-2">
                            <FormField id="username" :label="$t('forms.username')" :error="errors.username">
                                <Input id="username" name="username" :default-value="user.username" />
                            </FormField>

                            <FormField id="email" :label="$t('forms.email_address')" :error="errors.email">
                                <Input id="email" name="email" type="email" :default-value="user.email" />
                            </FormField>
                        </div>

                        <div class="grid gap-4 md:grid-cols-2">
                            <FormField id="role" :label="$t('pages.admin_user.form.role')" :error="errors.role">
                                <input v-if="!user.canManageRole" type="hidden" name="role" :value="user.roleKey" />
                                <select
                                    id="role"
                                    name="role"
                                    :value="user.roleKey"
                                    :disabled="!user.canManageRole"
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
                        </div>

                        <div class="grid gap-4 md:grid-cols-2">
                            <FormField id="password" :label="$t('pages.admin_user.form.new_password')" :error="errors.password">
                                <Input
                                    id="password"
                                    name="password"
                                    type="password"
                                    :placeholder="$t('pages.admin_user.form.new_password_placeholder')"
                                />
                            </FormField>

                            <FormField id="password_confirmation" :label="$t('pages.admin_user.form.confirm_password')">
                                <Input
                                    id="password_confirmation"
                                    name="password_confirmation"
                                    type="password"
                                    :placeholder="$t('pages.admin_user.form.confirm_password_placeholder')"
                                />
                            </FormField>
                        </div>

                        <div class="flex items-center gap-4 border-t border-border/70 pt-4">
                            <SaveButton :processing="processing" :recently-successful="recentlySuccessful" />
                        </div>
                    </Form>
                </PageSection>

                <section class="rounded-xl border border-destructive/20 bg-card shadow-sm">
                    <div class="border-b border-destructive/20 p-4">
                        <h2 class="text-sm font-semibold text-foreground">
                            {{ $t('pages.admin_user.danger.title') }}
                        </h2>
                    </div>

                    <div class="flex flex-wrap gap-3 p-4">
                        <Dialog v-if="!user.isSuspended">
                            <DialogTrigger as-child>
                                <Button type="button" variant="destructive" :disabled="!user.canSuspend">
                                    {{ $t('pages.admin_user.account_status.suspend_action') }}
                                </Button>
                            </DialogTrigger>
                            <DialogContent>
                                <DialogHeader class="space-y-3">
                                    <DialogTitle>{{ $t('pages.admin_user.account_status.suspend_title') }}</DialogTitle>
                                    <DialogDescription>
                                        {{ $t('pages.admin_user.account_status.suspend_description') }}
                                    </DialogDescription>
                                </DialogHeader>

                                <Form
                                    v-bind="AdminUserController.suspend.form(user.id)"
                                    :options="{ preserveScroll: true }"
                                    class="space-y-4"
                                    #default="{ errors, processing }"
                                >
                                    <FormField id="suspend-reason" :label="$t('pages.admin_user.account_status.reason')" :error="errors.reason">
                                        <textarea
                                            id="suspend-reason"
                                            name="reason"
                                            rows="4"
                                            class="flex min-h-24 w-full rounded-md border border-input bg-background px-3 py-2 text-sm text-foreground ring-offset-background transition-colors placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50"
                                        />
                                    </FormField>

                                    <FormField id="suspended-until" :label="$t('pages.admin_user.account_status.suspended_until')" :error="errors.suspended_until">
                                        <Input id="suspended-until" name="suspended_until" type="datetime-local" />
                                    </FormField>

                                    <DialogFooter class="gap-2">
                                        <DialogClose as-child>
                                            <Button type="button" variant="secondary">
                                                {{ $t('common.cancel') }}
                                            </Button>
                                        </DialogClose>
                                        <Button type="submit" variant="destructive" :disabled="processing">
                                            {{ $t('pages.admin_user.account_status.suspend_action') }}
                                        </Button>
                                    </DialogFooter>
                                </Form>
                            </DialogContent>
                        </Dialog>

                        <Dialog v-else>
                            <DialogTrigger as-child>
                                <Button type="button" variant="outline">
                                    {{ $t('pages.admin_user.account_status.unsuspend_action') }}
                                </Button>
                            </DialogTrigger>
                            <DialogContent>
                                <DialogHeader class="space-y-3">
                                    <DialogTitle>{{ $t('pages.admin_user.account_status.unsuspend_title') }}</DialogTitle>
                                    <DialogDescription>
                                        {{ $t('pages.admin_user.account_status.unsuspend_description') }}
                                    </DialogDescription>
                                </DialogHeader>

                                <DialogFooter class="gap-2">
                                    <DialogClose as-child>
                                        <Button type="button" variant="secondary">
                                            {{ $t('common.cancel') }}
                                        </Button>
                                    </DialogClose>

                                    <Form
                                        v-bind="AdminUserController.unsuspend.form(user.id)"
                                        class="contents"
                                        #default="{ processing }"
                                    >
                                        <Button type="submit" :disabled="processing">
                                            {{ $t('pages.admin_user.account_status.unsuspend_action') }}
                                        </Button>
                                    </Form>
                                </DialogFooter>
                            </DialogContent>
                        </Dialog>

                        <Form
                            v-bind="AdminUserController.destroyTwoFactor.form(user.id)"
                            :options="{
                                preserveScroll: true,
                            }"
                            #default="{ processing }"
                        >
                            <Button
                                type="submit"
                                variant="outline"
                                :disabled="processing || !user.twoFactorEnabled"
                            >
                                {{ $t('pages.admin_user.danger.reset_two_factor') }}
                            </Button>
                        </Form>

                        <Dialog v-if="user.canDelete">
                            <DialogTrigger as-child>
                                <Button type="button" variant="destructive">
                                    {{ $t('pages.admin_user.danger.delete') }}
                                </Button>
                            </DialogTrigger>
                            <DialogContent>
                                <DialogHeader class="space-y-3">
                                    <DialogTitle>{{ $t('pages.admin_user.danger.delete_title') }}</DialogTitle>
                                    <DialogDescription>
                                        {{ $t('pages.admin_user.danger.delete_description') }}
                                    </DialogDescription>
                                </DialogHeader>

                                <DialogFooter class="gap-2">
                                    <DialogClose as-child>
                                        <Button variant="secondary">
                                            {{ $t('common.cancel') }}
                                        </Button>
                                    </DialogClose>

                                    <Form
                                        v-bind="AdminUserController.destroy.form(user.id)"
                                        class="contents"
                                        #default="{ processing }"
                                    >
                                        <Button type="submit" variant="destructive" :disabled="processing">
                                            {{ $t('pages.admin_user.danger.delete') }}
                                        </Button>
                                    </Form>
                                </DialogFooter>
                            </DialogContent>
                        </Dialog>

                        <Button v-else type="button" variant="destructive" disabled>
                            {{ $t('pages.admin_user.danger.delete') }}
                        </Button>
                    </div>
                </section>
            </div>
        </div>
    </div>
</template>
