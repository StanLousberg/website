<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ChevronRight } from 'lucide-vue-next';
import { ref } from 'vue';
import { Collapsible, CollapsibleContent, CollapsibleTrigger } from '@/components/ui/collapsible';
import {
    SidebarGroup,
    SidebarGroupLabel,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
    SidebarMenuSub,
    SidebarMenuSubButton,
    SidebarMenuSubItem,
} from '@/components/ui/sidebar';
import { useCurrentUrl } from '@/composables/useCurrentUrl';
import type { NavItem } from '@/types';

type NavGroupItem = {
    title: string;
    icon?: NavItem['icon'];
    children: NavItem[];
};

const props = defineProps<{
    label?: string;
    flatItems?: NavItem[];
    items: NavGroupItem[];
}>();

const { isCurrentUrl } = useCurrentUrl();

const openGroups = ref<Record<string, boolean>>(
    Object.fromEntries(
        props.items.map((group) => [group.title, false]),
    ),
);
</script>

<template>
    <SidebarGroup class="px-2 py-0">
        <SidebarGroupLabel>{{ $t(label ?? 'navigation.platform') }}</SidebarGroupLabel>
        <SidebarMenu>
            <SidebarMenuItem v-for="item in flatItems" :key="item.title">
                <SidebarMenuButton
                    as-child
                    :is-active="isCurrentUrl(item.href)"
                    :tooltip="$t(item.title)"
                >
                    <Link :href="item.href">
                        <component :is="item.icon" v-if="item.icon" />
                        <span>{{ $t(item.title) }}</span>
                    </Link>
                </SidebarMenuButton>
            </SidebarMenuItem>

            <SidebarMenuItem v-for="group in items" :key="group.title">
                <Collapsible v-model:open="openGroups[group.title]" class="group/collapsible">
                    <CollapsibleTrigger as-child>
                        <SidebarMenuButton :tooltip="$t(group.title)">
                            <component :is="group.icon" v-if="group.icon" />
                            <span>{{ $t(group.title) }}</span>
                            <ChevronRight
                                class="ml-auto size-4 transition-transform duration-200 group-data-[state=open]/collapsible:rotate-90"
                            />
                        </SidebarMenuButton>
                    </CollapsibleTrigger>
                    <CollapsibleContent>
                        <SidebarMenuSub>
                            <SidebarMenuSubItem v-for="child in group.children" :key="child.title">
                                <SidebarMenuSubButton as-child :is-active="isCurrentUrl(child.href)">
                                    <Link :href="child.href">
                                        <component :is="child.icon" v-if="child.icon" />
                                        <span>{{ $t(child.title) }}</span>
                                    </Link>
                                </SidebarMenuSubButton>
                            </SidebarMenuSubItem>
                        </SidebarMenuSub>
                    </CollapsibleContent>
                </Collapsible>
            </SidebarMenuItem>
        </SidebarMenu>
    </SidebarGroup>
</template>
