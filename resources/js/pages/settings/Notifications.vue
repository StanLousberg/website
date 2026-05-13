<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { Bell } from 'lucide-vue-next';
import SaveButton from '@/components/SaveButton.vue';
import { edit as editNotifications, update } from '@/routes/notifications';

type NotificationEvent = {
    key: string;
    label: string;
    description: string;
    category: string;
    frequency: string;
};

type FrequencyOption = {
    value: string;
    label: string;
};

const props = defineProps<{
    events: NotificationEvent[];
    frequencies: FrequencyOption[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'pages.admin_notifications.breadcrumb',
                href: editNotifications(),
            },
        ],
    },
});

const form = useForm({
    preferences: Object.fromEntries(props.events.map((event) => [event.key, event.frequency])),
});

function submit() {
    form.patch(update.url(), {
        preserveScroll: true,
    });
}
</script>

<template>
    <Head :title="$t('pages.admin_notifications.meta_title')" />

    <div class="flex flex-1 flex-col gap-4 p-4">
        <form @submit.prevent="submit">
            <section class="@container rounded-xl border border-border/70 bg-card shadow-sm">
                <div class="flex items-start gap-3 border-b border-border/70 p-4">
                    <Bell class="mt-0.5 size-4 shrink-0 text-muted-foreground" />
                    <div class="space-y-1">
                        <h2 class="text-sm font-semibold text-foreground">
                            {{ $t('pages.admin_notifications.title') }}
                        </h2>
                        <p class="text-sm text-muted-foreground">
                            {{ $t('pages.admin_notifications.description') }}
                        </p>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="border-b border-border/70 bg-muted/40 text-left text-xs font-medium uppercase text-muted-foreground">
                            <tr>
                                <th class="px-4 py-3">{{ $t('pages.admin_notifications.table.notification') }}</th>
                                <th class="px-4 py-3">{{ $t('pages.admin_notifications.table.description') }}</th>
                                <th class="w-52 px-4 py-3">{{ $t('pages.admin_notifications.table.frequency') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border/70">
                            <tr v-for="event in events" :key="event.key">
                                <td class="px-4 py-3 align-top">
                                    <div class="space-y-1">
                                        <p class="font-medium text-foreground">{{ event.label }}</p>
                                        <p class="text-xs text-muted-foreground">{{ event.category }}</p>
                                    </div>
                                </td>
                                <td class="px-4 py-3 align-top text-muted-foreground">
                                    {{ event.description }}
                                </td>
                                <td class="px-4 py-3 align-top">
                                    <select
                                        v-model="form.preferences[event.key]"
                                        class="flex h-10 w-full rounded-md border border-input bg-background px-3 py-2 text-sm text-foreground ring-offset-background transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2"
                                    >
                                        <option v-for="frequency in frequencies" :key="frequency.value" :value="frequency.value">
                                            {{ frequency.label }}
                                        </option>
                                    </select>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="flex items-center justify-end border-t border-border/70 p-4">
                    <SaveButton :processing="form.processing" :recently-successful="form.recentlySuccessful" />
                </div>
            </section>
        </form>
    </div>
</template>
