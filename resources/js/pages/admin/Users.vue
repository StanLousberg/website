<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { BadgeCheck, BadgeX, Filter, MoreHorizontal, Search, UserPlus } from 'lucide-vue-next';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { users as adminUsers } from '@/routes/admin';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'pages.admin_users.breadcrumb',
                href: adminUsers(),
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

defineProps<{
    users: UserRow[];
}>();

const roleTranslationKeys: Record<string, string> = {
    admin: 'pages.admin_users.table.roles.admin',
    gebruiker: 'pages.admin_users.table.roles.gebruiker',
};

</script>

<template>
    <Head :title="$t('pages.admin_users.meta_title')" />

    <div class="flex flex-1 flex-col gap-4 p-4">
        <section class="rounded-xl border border-border/70 bg-card shadow-sm">
            <div class="space-y-1 border-b border-border/70 p-4">
                <div class="space-y-1">
                    <h2 class="text-sm font-semibold text-foreground">
                        {{ $t('pages.admin_users.table.title') }}
                    </h2>
                    <p class="text-sm text-muted-foreground">
                        {{ $t('pages.admin_users.table.description') }}
                    </p>
                </div>
            </div>

            <div class="flex flex-col gap-3 border-b border-border/70 p-4 sm:flex-row sm:items-center sm:justify-between">
                <div class="relative min-w-0 sm:w-72">
                    <Search class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
                    <Input
                        :placeholder="$t('pages.admin_users.table.search_placeholder')"
                        class="pl-9"
                    />
                </div>

                <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
                    <Button>
                        <UserPlus />
                        {{ $t('pages.admin_users.table.add_user') }}
                    </Button>

                    <Button variant="outline">
                        <Filter />
                        {{ $t('pages.admin_users.table.filters') }}
                    </Button>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full min-w-[760px] text-left text-sm">
                    <thead class="bg-muted/40 text-xs uppercase tracking-wide text-muted-foreground">
                        <tr>
                            <th class="px-4 py-3 font-medium">{{ $t('pages.admin_users.table.columns.id') }}</th>
                            <th class="px-4 py-3 font-medium">{{ $t('pages.admin_users.table.columns.user') }}</th>
                            <th class="px-4 py-3 font-medium">{{ $t('pages.admin_users.table.columns.role') }}</th>
                            <th class="w-16 px-4 py-3 text-center font-medium">{{ $t('pages.admin_users.table.columns.two_factor') }}</th>
                            <th class="px-4 py-3 font-medium">{{ $t('pages.admin_users.table.columns.last_seen') }}</th>
                            <th class="px-4 py-3 text-right font-medium">{{ $t('pages.admin_users.table.columns.actions') }}</th>
                        </tr>
                    </thead>

                    <tbody>
                        <tr
                            v-for="user in users"
                            :key="user.id"
                            class="border-t border-border/70 transition-colors hover:bg-muted/30"
                        >
                            <td class="px-4 py-4 align-middle font-mono text-xs text-muted-foreground">
                                #{{ user.id }}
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
                            <td class="px-4 py-4 align-middle text-muted-foreground">
                                {{
                                    user.lastSeenState
                                        ? $t(`pages.admin_users.table.last_seen_states.${user.lastSeenState}`)
                                        : (user.lastSeen ?? $t('pages.admin_users.table.not_available'))
                                }}
                            </td>
                            <td class="px-4 py-4 align-middle text-right">
                                <Button variant="ghost" size="icon-sm" :aria-label="$t('pages.admin_users.table.row_actions')">
                                    <MoreHorizontal />
                                </Button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</template>
