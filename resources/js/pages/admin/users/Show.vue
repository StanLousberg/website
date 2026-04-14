<script setup lang="ts">
import { Form, Head, Link, setLayoutProps } from '@inertiajs/vue3';
import { ArrowLeft, BadgeCheck, BadgeX } from 'lucide-vue-next';
import { computed, watchEffect } from 'vue';
import AdminUserController from '@/actions/App/Http/Controllers/Admin/UserController';
import InputError from '@/components/InputError.vue';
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
    name: string;
    email: string;
    role: string;
    roleKey: string;
    lastSeen: string | null;
    lastSeenState: 'never' | 'recent' | null;
    twoFactorEnabled: boolean;
    canDelete: boolean;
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
                title: props.user.name,
                href: adminUserShow.url(props.user.id),
            },
        ],
    });
});
</script>

<template>
    <Head :title="user.name" />

    <div class="flex flex-1 flex-col gap-4 p-4">
        <div class="flex flex-col gap-3">
            <div>
                <Button variant="outline" as-child>
                    <Link :href="adminUsers()">
                        <ArrowLeft class="size-4" />
                        {{ $t('pages.admin_user.back_to_overview') }}
                    </Link>
                </Button>
            </div>
        </div>

        <div class="grid gap-4 xl:grid-cols-[320px_minmax(0,1fr)]">
            <section class="rounded-xl border border-border/70 bg-card shadow-sm">
                <div class="border-b border-border/70 p-4">
                    <h2 class="text-sm font-semibold text-foreground">
                        {{ $t('pages.admin_user.overview.title') }}
                    </h2>
                </div>

                <dl class="divide-y divide-border/70 text-sm">
                    <div class="grid grid-cols-[96px_minmax(0,1fr)] items-center gap-3 p-4">
                        <dt class="text-muted-foreground">{{ $t('pages.admin_user.overview.id') }}</dt>
                        <dd class="min-w-0 text-right font-medium text-foreground">
                            #{{ user.id }}
                        </dd>
                    </div>

                    <div class="grid grid-cols-[96px_minmax(0,1fr)] items-center gap-3 p-4">
                        <dt class="text-muted-foreground">{{ $t('pages.admin_user.overview.name') }}</dt>
                        <dd class="min-w-0 text-right font-medium text-foreground">
                            {{ user.name }}
                        </dd>
                    </div>

                    <div class="grid grid-cols-[96px_minmax(0,1fr)] items-center gap-3 p-4">
                        <dt class="text-muted-foreground">{{ $t('pages.admin_user.overview.email') }}</dt>
                        <dd
                            class="min-w-0 truncate text-right font-medium text-foreground"
                            :title="user.email"
                        >
                            {{ user.email }}
                        </dd>
                    </div>

                    <div class="grid grid-cols-[96px_minmax(0,1fr)] items-center gap-3 p-4">
                        <dt class="text-muted-foreground">{{ $t('pages.admin_user.overview.role') }}</dt>
                        <dd class="min-w-0 text-right font-medium text-foreground">
                            {{ roleTranslationKeys[user.roleKey] ? $t(roleTranslationKeys[user.roleKey]) : user.role }}
                        </dd>
                    </div>

                    <div class="grid grid-cols-[96px_minmax(0,1fr)] items-center gap-3 p-4">
                        <dt class="text-muted-foreground">{{ $t('pages.admin_user.overview.two_factor') }}</dt>
                        <dd class="min-w-0 flex items-center justify-end gap-2 font-medium text-foreground">
                            <BadgeCheck
                                v-if="user.twoFactorEnabled"
                                class="size-4 shrink-0 text-emerald-500"
                                aria-hidden="true"
                            />
                            <BadgeX
                                v-else
                                class="size-4 shrink-0 text-rose-500"
                                aria-hidden="true"
                            />
                            <span class="truncate">
                                {{ user.twoFactorEnabled ? $t('pages.admin_user.overview.two_factor_enabled') : $t('pages.admin_user.overview.two_factor_disabled') }}
                            </span>
                        </dd>
                    </div>

                    <div class="grid grid-cols-[96px_minmax(0,1fr)] items-center gap-3 p-4">
                        <dt class="text-muted-foreground">{{ $t('pages.admin_user.overview.last_login') }}</dt>
                        <dd class="min-w-0 truncate text-right font-medium text-foreground">
                            {{ user.lastSeenState ? $t(lastSeenText) : lastSeenText }}
                        </dd>
                    </div>
                </dl>
            </section>

            <div class="space-y-4">
                <section class="rounded-xl border border-border/70 bg-card shadow-sm">
                    <div class="border-b border-border/70 p-4">
                        <h2 class="text-sm font-semibold text-foreground">
                            {{ $t('pages.admin_user.form.title') }}
                        </h2>
                    </div>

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
                            <div class="space-y-2">
                                <label for="name" class="text-sm font-medium text-foreground">
                                    {{ $t('forms.name') }}
                                </label>
                                <Input id="name" name="name" :default-value="user.name" />
                                <InputError :message="errors.name" />
                            </div>

                            <div class="space-y-2">
                                <label for="email" class="text-sm font-medium text-foreground">
                                    {{ $t('forms.email_address') }}
                                </label>
                                <Input id="email" name="email" type="email" :default-value="user.email" />
                                <InputError :message="errors.email" />
                            </div>
                        </div>

                        <div class="grid gap-4 md:grid-cols-2">
                            <div class="space-y-2">
                                <label for="role" class="text-sm font-medium text-foreground">
                                    {{ $t('pages.admin_user.form.role') }}
                                </label>
                                <select
                                    id="role"
                                    name="role"
                                    :value="user.roleKey"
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
                        </div>

                        <div class="grid gap-4 md:grid-cols-2">
                            <div class="space-y-2">
                                <label for="password" class="text-sm font-medium text-foreground">
                                    {{ $t('pages.admin_user.form.new_password') }}
                                </label>
                                <Input
                                    id="password"
                                    name="password"
                                    type="password"
                                    :placeholder="$t('pages.admin_user.form.new_password_placeholder')"
                                />
                                <InputError :message="errors.password" />
                            </div>

                            <div class="space-y-2">
                                <label
                                    for="password_confirmation"
                                    class="text-sm font-medium text-foreground"
                                >
                                    {{ $t('pages.admin_user.form.confirm_password') }}
                                </label>
                                <Input
                                    id="password_confirmation"
                                    name="password_confirmation"
                                    type="password"
                                    :placeholder="$t('pages.admin_user.form.confirm_password_placeholder')"
                                />
                            </div>
                        </div>

                        <div class="flex items-center gap-4 border-t border-border/70 pt-4">
                            <Button type="submit" :disabled="processing">
                                {{ $t('pages.admin_user.form.save') }}
                            </Button>

                            <Transition
                                enter-active-class="transition ease-in-out"
                                enter-from-class="opacity-0"
                                leave-active-class="transition ease-in-out"
                                leave-to-class="opacity-0"
                            >
                                <p v-show="recentlySuccessful" class="text-sm text-muted-foreground">
                                    {{ $t('common.saved') }}
                                </p>
                            </Transition>
                        </div>
                    </Form>
                </section>

                <section class="rounded-xl border border-destructive/20 bg-card shadow-sm">
                    <div class="border-b border-destructive/20 p-4">
                        <h2 class="text-sm font-semibold text-foreground">
                            {{ $t('pages.admin_user.danger.title') }}
                        </h2>
                    </div>

                    <div class="flex flex-wrap gap-3 p-4">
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
