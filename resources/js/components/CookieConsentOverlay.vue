<script setup lang="ts">
import { Form, usePage } from '@inertiajs/vue3';
import { computed, onMounted, ref } from 'vue';
import { store } from '@/routes/cookie-consent';

const page = usePage();
const hasMounted = ref(false);

const isOpen = computed(
    () => page.props.showCookieConsent === true && page.props.locale.showPicker === false,
);

const showDetails = ref(false);

onMounted(() => {
    hasMounted.value = true;
});
</script>

<template>
    <Teleport v-if="hasMounted" to="body">
        <div
            v-if="isOpen"
            class="fixed inset-0 z-[100] flex items-end justify-center bg-black/60 backdrop-blur-sm sm:items-center"
        >
            <div class="w-full max-w-lg rounded-t-2xl border border-border bg-background p-6 shadow-2xl sm:rounded-2xl">
                <h2 class="text-lg font-semibold text-foreground">{{ $t('cookie_consent.title') }}</h2>
                <p class="mt-1.5 text-sm text-muted-foreground">{{ $t('cookie_consent.description') }}</p>

                <button
                    type="button"
                    class="mt-3 flex cursor-pointer items-center gap-1 text-xs text-primary hover:underline"
                    @click="showDetails = !showDetails"
                >
                    <svg
                        class="h-3.5 w-3.5 transition-transform"
                        :class="{ 'rotate-90': showDetails }"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="2"
                        viewBox="0 0 24 24"
                    >
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                    </svg>
                    {{ showDetails ? $t('cookie_consent.hide_details') : $t('cookie_consent.show_details') }}
                </button>

                <div v-if="showDetails" class="mt-4 rounded-lg border border-border bg-muted/30 p-4">
                    <p class="mb-3 text-xs font-medium text-foreground">{{ $t('cookie_consent.required_title') }}</p>
                    <p class="mb-3 text-xs text-muted-foreground">{{ $t('cookie_consent.required_description') }}</p>
                    <div class="flex flex-col gap-2.5">
                        <div v-for="item in [
                            { name: $t('cookie_consent.session_name'), desc: $t('cookie_consent.session_description') },
                            { name: $t('cookie_consent.locale_name'), desc: $t('cookie_consent.locale_description') },
                            { name: $t('cookie_consent.sidebar_name'), desc: $t('cookie_consent.sidebar_description') },
                            { name: $t('cookie_consent.appearance_name'), desc: $t('cookie_consent.appearance_description') },
                        ]" :key="item.name" class="flex items-start gap-2">
                            <span class="mt-0.5 flex h-4 w-4 shrink-0 items-center justify-center rounded-full bg-primary/15">
                                <svg class="h-2.5 w-2.5 text-primary" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 12 12">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.5 6l2 2 5-4" />
                                </svg>
                            </span>
                            <div>
                                <p class="text-xs font-medium text-foreground">{{ item.name }}</p>
                                <p class="text-xs text-muted-foreground">{{ item.desc }}</p>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="mt-5 flex flex-col gap-2 sm:flex-row-reverse">
                    <Form v-bind="store.form()" :options="{ preserveScroll: true }" class="flex-1 sm:flex-none">
                        <input type="hidden" name="consent" value="accepted" />
                        <button
                            type="submit"
                            class="w-full cursor-pointer rounded-lg bg-primary px-6 py-2.5 text-sm font-semibold text-primary-foreground transition-colors hover:bg-primary/90"
                        >
                            {{ $t('cookie_consent.accept') }}
                        </button>
                    </Form>
                    <Form v-bind="store.form()" :options="{ preserveScroll: true }" class="flex-1 sm:flex-none">
                        <input type="hidden" name="consent" value="rejected" />
                        <button
                            type="submit"
                            class="w-full cursor-pointer rounded-lg border border-border bg-background px-6 py-2.5 text-sm font-semibold text-foreground transition-colors hover:bg-muted"
                        >
                            {{ $t('cookie_consent.decline') }}
                        </button>
                    </Form>
                </div>
            </div>
        </div>
    </Teleport>
</template>
