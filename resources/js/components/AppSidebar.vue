<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { LayoutDashboard, LayoutGrid, Mail, Scale, Settings, Users } from 'lucide-vue-next';
import { computed } from 'vue';
import AppLogo from '@/components/AppLogo.vue';
import NavGroup from '@/components/NavGroup.vue';
import NavMain from '@/components/NavMain.vue';
import NavUser from '@/components/NavUser.vue';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { dashboard } from '@/routes';
import admin from '@/routes/admin';
import type { NavItem } from '@/types';

const page = usePage();
const mainNavItems: NavItem[] = [
    {
        title: 'navigation.dashboard',
        href: dashboard(),
        icon: LayoutGrid,
    },
];

const adminNavItems = computed<NavItem[]>(() =>
    page.props.auth.can.accessAdmin
        ? [
              {
                  title: 'navigation.admin_dashboard',
                  href: admin.dashboard(),
                  icon: LayoutDashboard,
              },
              {
                  title: 'navigation.admin_users',
                  href: admin.users(),
                  icon: Users,
              },
          ]
        : [],
);

const adminSystemGroup = computed(() =>
    page.props.auth.can.accessAdmin
        ? [
              {
                  title: 'navigation.admin_system',
                  icon: Settings,
                  children: [
                      {
                          title: 'navigation.admin_email_templates',
                          href: admin.emails(),
                          icon: Mail,
                      },
                      {
                          title: 'navigation.admin_settings',
                          href: admin.settings.url(),
                          icon: Settings,
                      },
                      {
                          title: 'navigation.admin_legal',
                          href: admin.legal.url(),
                          icon: Scale,
                      },
                  ],
              },
          ]
        : [],
);
</script>

<template>
    <Sidebar collapsible="icon" variant="inset">
        <SidebarHeader>
            <SidebarMenu>
                <SidebarMenuItem>
                    <SidebarMenuButton size="lg" as-child>
                        <Link :href="dashboard()">
                            <AppLogo />
                        </Link>
                    </SidebarMenuButton>
                </SidebarMenuItem>
            </SidebarMenu>
        </SidebarHeader>

        <SidebarContent>
            <NavMain :items="mainNavItems" label="navigation.platform" />
            <NavGroup
                v-if="adminNavItems.length > 0"
                :flat-items="adminNavItems"
                :items="adminSystemGroup"
                label="navigation.admin"
            />
        </SidebarContent>

        <SidebarFooter>
            <NavUser />
        </SidebarFooter>
    </Sidebar>
    <slot />
</template>
