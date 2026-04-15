<script setup lang="ts">
import { computed, ref } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import AppLogo from '@/components/AppLogo.vue';
import CookieConsentOverlay from '@/components/CookieConsentOverlay.vue';
import LanguagePickerModal from '@/components/LanguagePickerModal.vue';
import SocialIcon from '@/components/SocialIcon.vue';
import { home, login, register, termsOfService, privacyPolicy } from '@/routes';

type FooterSocialLink = {
    key: string;
    label: string;
    enabled: boolean;
    url: string;
};

const mobileMenuOpen = ref(false);

const page = usePage<{
    footer?: {
        socialLinks?: FooterSocialLink[];
    };
}>();

const enabledFooterSocialLinks = computed(() => (
    page.props.footer?.socialLinks?.filter((link) => link.enabled) ?? []
));
</script>

<template>
    <div class="flex min-h-screen flex-col bg-background text-foreground">
        <header class="sticky top-0 z-50 border-b border-border bg-background/95 backdrop-blur">
            <nav class="px-4 py-3 lg:px-6">
                <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-between">
                    <Link :href="home()" class="flex items-center gap-2">
                        <AppLogo />
                    </Link>

                    <div class="flex items-center gap-2 lg:order-2">
                        <Link
                            :href="login()"
                            class="rounded-md px-4 py-2 text-sm font-medium text-foreground hover:bg-accent hover:text-accent-foreground focus:outline-none focus-visible:ring-2 focus-visible:ring-ring lg:px-5 lg:py-2.5"
                        >
                            {{ $t('auth.login') }}
                        </Link>
                        <Link
                            :href="register()"
                            class="rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground hover:bg-primary/90 focus:outline-none focus-visible:ring-2 focus-visible:ring-ring lg:px-5 lg:py-2.5"
                        >
                            {{ $t('auth.register') }}
                        </Link>
                        <button
                            type="button"
                            class="ml-1 inline-flex items-center rounded-md p-2 text-sm text-muted-foreground hover:bg-accent hover:text-accent-foreground focus:outline-none focus-visible:ring-2 focus-visible:ring-ring lg:hidden"
                            :aria-expanded="mobileMenuOpen"
                            @click="mobileMenuOpen = !mobileMenuOpen"
                        >
                            <span class="sr-only">Open main menu</span>
                            <svg v-if="!mobileMenuOpen" class="h-5 w-5" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M3 5a1 1 0 011-1h12a1 1 0 110 2H4a1 1 0 01-1-1zM3 10a1 1 0 011-1h12a1 1 0 110 2H4a1 1 0 01-1-1zM3 15a1 1 0 011-1h12a1 1 0 110 2H4a1 1 0 01-1-1z" clip-rule="evenodd" />
                            </svg>
                            <svg v-else class="h-5 w-5" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd" />
                            </svg>
                        </button>
                    </div>

                    <div
                        class="w-full lg:order-1 lg:flex lg:w-auto lg:items-center"
                        :class="mobileMenuOpen ? 'block' : 'hidden'"
                    >
                        <ul class="mt-4 flex flex-col font-medium lg:mt-0 lg:flex-row lg:gap-6">
                            <li>
                                <Link
                                    :href="home()"
                                    class="block py-2 text-sm font-medium text-foreground hover:text-primary lg:p-0"
                                    aria-current="page"
                                >
                                    {{ $t('navigation.home') }}
                                </Link>
                            </li>
                            <li>
                                <Link
                                    :href="termsOfService()"
                                    class="block border-b border-border py-2 text-sm text-muted-foreground hover:text-foreground lg:border-0 lg:p-0"
                                >
                                    {{ $t('navigation.terms_of_service') }}
                                </Link>
                            </li>
                            <li>
                                <Link
                                    :href="privacyPolicy()"
                                    class="block border-b border-border py-2 text-sm text-muted-foreground hover:text-foreground lg:border-0 lg:p-0"
                                >
                                    {{ $t('navigation.privacy_policy') }}
                                </Link>
                            </li>
                        </ul>
                    </div>
                </div>
            </nav>
        </header>

        <main class="flex-1">
            <div class="mx-auto w-full max-w-7xl px-4 py-8 lg:px-6">
                <slot />
            </div>
        </main>

        <footer class="border-t border-border bg-background px-4 py-8 sm:px-6">
            <div class="mx-auto max-w-7xl">
                <div class="md:flex md:justify-between">
                    <div class="mb-6 md:mb-0">
                        <Link :href="home()" class="flex items-center gap-2">
                            <AppLogo />
                        </Link>
                    </div>
                    <div
                        class="grid gap-8 sm:gap-6"
                        :class="enabledFooterSocialLinks.length > 0 ? 'grid-cols-2 sm:grid-cols-2' : 'grid-cols-1'"
                    >
                        <div v-if="enabledFooterSocialLinks.length > 0">
                            <h2 class="mb-4 text-sm font-semibold uppercase tracking-wide text-foreground">
                                {{ $t('navigation.follow_us') }}
                            </h2>
                            <ul class="space-y-3 text-sm text-muted-foreground">
                                <li v-for="link in enabledFooterSocialLinks" :key="link.key">
                                    <a
                                        :href="link.url"
                                        target="_blank"
                                        rel="noreferrer noopener"
                                        class="hover:text-foreground hover:underline"
                                    >
                                        {{ link.label }}
                                    </a>
                                </li>
                            </ul>
                        </div>

                        <div>
                            <h2 class="mb-4 text-sm font-semibold uppercase tracking-wide text-foreground">
                                {{ $t('navigation.legal') }}
                            </h2>
                            <ul class="space-y-3 text-sm text-muted-foreground">
                                <li>
                                    <Link :href="privacyPolicy()" class="hover:text-foreground hover:underline">
                                        {{ $t('navigation.privacy_policy') }}
                                    </Link>
                                </li>
                                <li>
                                    <Link :href="termsOfService()" class="hover:text-foreground hover:underline">
                                        {{ $t('navigation.terms_of_service') }}
                                    </Link>
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>
                <hr class="my-6 border-border lg:my-8" />
                <div class="sm:flex sm:items-center sm:justify-between">
                    <span class="text-sm text-muted-foreground sm:text-center">
                        &copy; {{ new Date().getFullYear() }} {{ $t('general.all_rights_reserved') }}
                    </span>
                    <div v-if="enabledFooterSocialLinks.length > 0" class="mt-4 flex flex-wrap gap-5 sm:mt-0 sm:justify-center">
                        <a
                            v-for="link in enabledFooterSocialLinks"
                            :key="`icon-${link.key}`"
                            :href="link.url"
                            target="_blank"
                            rel="noreferrer noopener"
                            class="text-muted-foreground transition-colors hover:text-foreground"
                            :aria-label="link.label"
                            :title="link.label"
                        >
                            <SocialIcon :platform="link.key" class="h-5 w-5" />
                            <span class="sr-only">{{ link.label }}</span>
                        </a>
                    </div>
                </div>
            </div>
        </footer>
    </div>
    <LanguagePickerModal />
    <CookieConsentOverlay />
</template>
