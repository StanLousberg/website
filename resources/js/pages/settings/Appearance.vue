<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import { ref } from 'vue';
import AppearanceTabs from '@/components/AppearanceTabs.vue';
import Heading from '@/components/Heading.vue';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import AppearanceController from '@/actions/App/Http/Controllers/Settings/AppearanceController';
import { edit } from '@/routes/appearance';

type LocaleOption = {
    value: string;
    label: string;
};

const props = defineProps<{
    currentLocale: string;
    availableLocales: LocaleOption[];
}>();

const selectedLocale = ref(props.currentLocale);

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'settings.appearance',
                href: edit(),
            },
        ],
    },
});
</script>

<template>
    <Head :title="$t('settings.appearance')" />

    <h1 class="sr-only">{{ $t('settings.appearance') }}</h1>

    <div class="space-y-6">
        <Heading
            variant="small"
            :title="$t('settings.appearance')"
            :description="$t('settings.appearance_description')"
        />

        <div class="space-y-3">
            <Label>{{ $t('settings.theme') }}</Label>
            <AppearanceTabs />
        </div>

        <Form
            v-bind="AppearanceController.update.form()"
            :options="{ preserveScroll: true }"
            class="space-y-4 rounded-xl border border-border/70 p-4"
            v-slot="{ processing }"
        >
            <div class="grid gap-2">
                <Label for="locale">{{ $t('settings.language') }}</Label>
                <div class="relative w-full sm:max-w-xs">
                    <select
                        id="locale"
                        v-model="selectedLocale"
                        name="locale"
                        class="border-input bg-background ring-offset-background placeholder:text-muted-foreground focus-visible:border-ring focus-visible:ring-ring/50 flex h-9 w-full rounded-md border px-3 py-2 pr-10 text-sm shadow-xs transition-[color,box-shadow] outline-none focus-visible:ring-[3px]"
                    >
                        <option
                            v-for="locale in availableLocales"
                            :key="locale.value"
                            :value="locale.value"
                        >
                            {{ locale.label }}
                        </option>
                    </select>
                </div>
            </div>

            <Button type="submit" :disabled="processing">
                {{ $t('settings.save_language') }}
            </Button>
        </Form>
    </div>
</template>
