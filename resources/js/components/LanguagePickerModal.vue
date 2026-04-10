<script setup lang="ts">
import { Form, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { store } from '@/routes/locale';

const page = usePage();

const isOpen = computed(() => page.props.locale.showPicker === true);

const localeCountryCode: Record<string, string> = {
    nl: 'nl',
    en: 'gb',
};

function localeLabel(locale: string): string {
    const labels: Record<string, string> = {
        nl: 'Nederlands',
        en: 'English',
    };
    return labels[locale] ?? locale.toUpperCase();
}
</script>

<template>
    <Dialog :open="isOpen">
        <DialogContent
            class="sm:max-w-md"
            :show-close-button="false"
            @interact-outside.prevent
            @escape-key-down.prevent
        >
            <DialogHeader>
                <DialogTitle>{{ $t('language_picker.title') }}</DialogTitle>
                <DialogDescription>{{ $t('language_picker.description') }}</DialogDescription>
            </DialogHeader>

            <div class="mt-2 flex flex-col gap-2">
                <Form
                    v-for="locale in page.props.locale.available"
                    :key="locale"
                    v-bind="store.form()"
                    :options="{ preserveScroll: true }"
                >
                    <input type="hidden" name="locale" :value="locale" />
                    <button
                        type="submit"
                        class="flex w-full cursor-pointer items-center gap-3 rounded-lg border border-border bg-background px-4 py-3 text-sm text-foreground transition-colors hover:border-primary/50 hover:bg-primary/5"
                    >
                        <span class="fi text-base" :class="`fi-${localeCountryCode[locale] ?? locale}`" />
                        <span class="font-medium">{{ localeLabel(locale) }}</span>
                    </button>
                </Form>
            </div>
        </DialogContent>
    </Dialog>
</template>
