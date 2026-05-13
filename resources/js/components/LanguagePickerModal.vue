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
import type { LocaleOption } from '@/types/locale';

const page = usePage();

const isOpen = computed(() => page.props.locale.showPicker === true);
const availableLocales = computed<LocaleOption[]>(() => page.props.locale.options);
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
                    v-for="locale in availableLocales"
                    :key="locale.value"
                    v-bind="store.form()"
                    :options="{ preserveScroll: true }"
                >
                    <input type="hidden" name="locale" :value="locale.value" />
                    <button
                        type="submit"
                        class="flex w-full cursor-pointer items-center gap-3 rounded-lg border border-border bg-background px-4 py-3 text-sm text-foreground transition-colors hover:border-primary/50 hover:bg-primary/5"
                    >
                        <span class="fi text-base" :class="`fi-${locale.flag}`" />
                        <span class="font-medium">{{ locale.nativeLabel }}</span>
                    </button>
                </Form>
            </div>
        </DialogContent>
    </Dialog>
</template>
