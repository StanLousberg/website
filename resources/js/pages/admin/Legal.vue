<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { AlertTriangle, FileText, Shield } from 'lucide-vue-next';
import { ref } from 'vue';
import { trans } from 'laravel-vue-i18n';
import SaveButton from '@/components/SaveButton.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import admin from '@/routes/admin';
import { update as updateTerms } from '@/routes/admin/legal/terms';
import { update as updatePrivacy } from '@/routes/admin/legal/privacy';

type LegalEntry = {
    content: string;
    updatedAt: string | null;
    updatedAtIso: string | null;
};

const props = defineProps<{
    availableLocales: string[];
    contents: Record<string, { terms_of_service: LegalEntry; privacy_policy: LegalEntry }>;
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'pages.admin_legal.breadcrumb',
                href: admin.legal.url(),
            },
        ],
    },
});

const localeCountryCode: Record<string, string> = {
    nl: 'nl',
    en: 'gb',
};

const localeLabels: Record<string, string> = {
    en: 'English',
    nl: 'Nederlands',
};

const selectedLocale = ref<string>(props.availableLocales[0] ?? 'en');

// Terms form
const termsForm = useForm({
    content: props.contents[selectedLocale.value]?.terms_of_service?.content ?? '',
});

// Privacy form
const privacyForm = useForm({
    content: props.contents[selectedLocale.value]?.privacy_policy?.content ?? '',
});

function switchLocale(locale: string) {
    selectedLocale.value = locale;
    termsForm.content = props.contents[locale]?.terms_of_service?.content ?? '';
    privacyForm.content = props.contents[locale]?.privacy_policy?.content ?? '';
}

// Confirmation modal state
const confirmDialog = ref<{
    open: boolean;
    type: 'terms' | 'privacy';
}>({ open: false, type: 'terms' });

function askConfirmTerms() {
    confirmDialog.value = { open: true, type: 'terms' };
}

function askConfirmPrivacy() {
    confirmDialog.value = { open: true, type: 'privacy' };
}

function confirmSave() {
    confirmDialog.value.open = false;

    if (confirmDialog.value.type === 'terms') {
        termsForm.patch(updateTerms.url(selectedLocale.value), {
            preserveScroll: true,
            onSuccess: () => {
                termsForm.recentlySuccessful = true;
                setTimeout(() => {
                    termsForm.recentlySuccessful = false;
                }, 2000);
            },
        });
    } else {
        privacyForm.patch(updatePrivacy.url(selectedLocale.value), {
            preserveScroll: true,
            onSuccess: () => {
                privacyForm.recentlySuccessful = true;
                setTimeout(() => {
                    privacyForm.recentlySuccessful = false;
                }, 2000);
            },
        });
    }
}

function cancelSave() {
    confirmDialog.value.open = false;
}

function dialogTitle(): string {
    return confirmDialog.value.type === 'terms'
        ? trans('pages.admin_legal.confirm_terms_title')
        : trans('pages.admin_legal.confirm_privacy_title');
}
</script>

<template>
    <Head :title="$t('pages.admin_legal.meta_title')" />

    <div class="flex flex-1 flex-col gap-4 p-4">
        <!-- Locale switcher -->
        <div class="flex flex-wrap gap-2">
            <button
                v-for="locale in availableLocales"
                :key="locale"
                type="button"
                class="flex cursor-pointer items-center gap-2 rounded-lg border px-3 py-2 text-sm transition-colors"
                :class="
                    selectedLocale === locale
                        ? 'border-primary bg-primary/5 text-primary font-medium'
                        : 'border-border bg-background text-foreground hover:border-border/80 hover:bg-muted/50'
                "
                @click="switchLocale(locale)"
            >
                <span class="fi" :class="`fi-${localeCountryCode[locale] ?? locale}`" />
                <span>{{ localeLabels[locale] ?? locale.toUpperCase() }}</span>
            </button>
        </div>

        <!-- Terms of Service -->
        <section class="@container rounded-xl border border-border/70 bg-card shadow-sm">
            <div class="flex items-start gap-3 border-b border-border/70 p-4">
                <FileText class="mt-0.5 size-4 shrink-0 text-muted-foreground" />
                <div class="flex-1 space-y-1">
                    <h2 class="text-sm font-semibold text-foreground">
                        {{ $t('pages.admin_legal.terms_title') }}
                    </h2>
                    <p class="text-sm text-muted-foreground">
                        {{ $t('pages.admin_legal.terms_description') }}
                    </p>
                </div>
                <time
                    v-if="contents[selectedLocale]?.terms_of_service?.updatedAt"
                    :datetime="contents[selectedLocale]?.terms_of_service?.updatedAtIso ?? undefined"
                    class="shrink-0 text-xs text-muted-foreground"
                >
                    {{ $t('pages.admin_legal.last_updated') }} {{ contents[selectedLocale].terms_of_service.updatedAt }}
                </time>
            </div>

            <div class="space-y-4 p-4">
                <textarea
                    v-model="termsForm.content"
                    rows="20"
                    class="flex min-h-[320px] w-full rounded-md border border-input bg-background px-3 py-3 text-sm text-foreground ring-offset-background transition-colors placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2"
                    :placeholder="$t('pages.admin_legal.terms_placeholder')"
                />
                <p v-if="termsForm.errors.content" class="text-sm text-destructive">
                    {{ termsForm.errors.content }}
                </p>
            </div>

            <div class="flex items-center justify-end border-t border-border/70 p-4">
                <SaveButton
                    :processing="termsForm.processing"
                    :recently-successful="termsForm.recentlySuccessful"
                    @click.prevent="askConfirmTerms"
                />
            </div>
        </section>

        <!-- Privacy Policy -->
        <section class="@container rounded-xl border border-border/70 bg-card shadow-sm">
            <div class="flex items-start gap-3 border-b border-border/70 p-4">
                <Shield class="mt-0.5 size-4 shrink-0 text-muted-foreground" />
                <div class="flex-1 space-y-1">
                    <h2 class="text-sm font-semibold text-foreground">
                        {{ $t('pages.admin_legal.privacy_title') }}
                    </h2>
                    <p class="text-sm text-muted-foreground">
                        {{ $t('pages.admin_legal.privacy_description') }}
                    </p>
                </div>
                <time
                    v-if="contents[selectedLocale]?.privacy_policy?.updatedAt"
                    :datetime="contents[selectedLocale]?.privacy_policy?.updatedAtIso ?? undefined"
                    class="shrink-0 text-xs text-muted-foreground"
                >
                    {{ $t('pages.admin_legal.last_updated') }} {{ contents[selectedLocale].privacy_policy.updatedAt }}
                </time>
            </div>

            <div class="space-y-4 p-4">
                <textarea
                    v-model="privacyForm.content"
                    rows="20"
                    class="flex min-h-[320px] w-full rounded-md border border-input bg-background px-3 py-3 text-sm text-foreground ring-offset-background transition-colors placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2"
                    :placeholder="$t('pages.admin_legal.privacy_placeholder')"
                />
                <p v-if="privacyForm.errors.content" class="text-sm text-destructive">
                    {{ privacyForm.errors.content }}
                </p>
            </div>

            <div class="flex items-center justify-end border-t border-border/70 p-4">
                <SaveButton
                    :processing="privacyForm.processing"
                    :recently-successful="privacyForm.recentlySuccessful"
                    @click.prevent="askConfirmPrivacy"
                />
            </div>
        </section>
    </div>

    <!-- Confirmation dialog -->
    <Dialog :open="confirmDialog.open" @update:open="(val) => { if (!val) cancelSave() }">
        <DialogContent>
            <DialogHeader>
                <DialogTitle class="flex items-center gap-2">
                    <AlertTriangle class="size-5 text-amber-500" />
                    {{ dialogTitle() }}
                </DialogTitle>
                <DialogDescription class="space-y-3 pt-2 text-left">
                    <p>{{ $t('pages.admin_legal.confirm_updated_at_warning') }}</p>
                    <p class="font-medium text-foreground">{{ $t('pages.admin_legal.confirm_email_warning') }}</p>
                </DialogDescription>
            </DialogHeader>
            <DialogFooter class="mt-2 gap-2">
                <Button variant="outline" @click="cancelSave">
                    {{ $t('common.cancel') }}
                </Button>
                <Button @click="confirmSave">
                    {{ $t('common.save') }}
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
