<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import AppearanceController from '@/actions/App/Http/Controllers/Settings/AppearanceController';
import AppearanceTabs from '@/components/AppearanceTabs.vue';
import Heading from '@/components/Heading.vue';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { edit } from '@/routes/appearance';
import type { LocaleOption } from '@/types/locale';

const props = defineProps<{
    currentLocale: string;
    availableLocales: LocaleOption[];
}>();

const selectedLocale = ref(props.currentLocale);

const selectedOption = computed(() => props.availableLocales.find((locale) => locale.value === selectedLocale.value));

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

        <div class="rounded-xl border border-border/70 p-6 space-y-4">
            <Label>{{ $t('settings.theme') }}</Label>
            <AppearanceTabs />
        </div>

        <Form
            v-bind="AppearanceController.update.form()"
            :options="{ preserveScroll: true }"
            class="rounded-xl border border-border/70 p-6 space-y-4"
            v-slot="{ processing }"
        >
            <div class="grid gap-2">
                <Label for="locale">{{ $t('settings.language') }}</Label>
                <Select v-model="selectedLocale" class="w-full sm:max-w-xs">
                    <SelectTrigger id="locale" class="w-full sm:max-w-xs">
                        <span class="flex items-center gap-2">
                            <span v-if="selectedOption" class="fi shrink-0 text-base" :class="`fi-${selectedOption.flag}`" />
                            <SelectValue :placeholder="$t('settings.language_placeholder')" />
                        </span>
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem
                            v-for="locale in availableLocales"
                            :key="locale.value"
                            :value="locale.value"
                        >
                            <span class="fi shrink-0 text-base" :class="`fi-${locale.flag}`" />
                            {{ locale.nativeLabel }}
                        </SelectItem>
                    </SelectContent>
                </Select>
                <input type="hidden" name="locale" :value="selectedLocale" />
            </div>

            <Button type="submit" :disabled="processing">
                {{ $t('settings.save_language') }}
            </Button>
        </Form>
    </div>
</template>
