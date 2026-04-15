<script setup lang="ts">
import { computed, ref } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import { ChevronsUpDown } from 'lucide-vue-next';
import AppLogo from '@/components/AppLogo.vue';
import CookieConsentOverlay from '@/components/CookieConsentOverlay.vue';
import LanguagePickerModal from '@/components/LanguagePickerModal.vue';
import SocialIcon from '@/components/SocialIcon.vue';
import UserInfo from '@/components/UserInfo.vue';
import UserMenuContent from '@/components/UserMenuContent.vue';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { home, login, privacyPolicy, register, termsOfService } from '@/routes';
import type { Auth } from '@/types';

const mobileMenuOpen = ref(false);

type FooterSocialLink = {
    key: string;
    label: string;
    enabled: boolean;
    url: string;
};

const page = usePage<{
    auth: Auth;
    footer?: {
        socialLinks?: FooterSocialLink[];
    };
}>();

const auth = computed(() => page.props.auth);

const navigationLinks = computed(() => [
    {
        label: 'navigation.home',
        href: home(),
        active: page.url === '/',
    },
]);

const legalLinks = computed(() => [
    { label: 'navigation.privacy_policy', href: privacyPolicy() },
    { label: 'navigation.terms_of_service', href: termsOfService() },
]);

const enabledFooterSocialLinks = computed(() => (
    page.props.footer?.socialLinks?.filter((link) => link.enabled) ?? []
));
</script>

<template>
    <div class="flex min-h-screen flex-col bg-[radial-gradient(circle_at_top,_hsl(var(--primary)/0.12),_transparent_38%),linear-gradient(180deg,_hsl(var(--background)),_hsl(var(--muted)/0.28)_55%,_hsl(var(--background)))] text-foreground">
        <header class="sticky top-0 z-50 border-b border-border/70 bg-background/90 backdrop-blur-xl">
            <nav class="px-4 py-4 lg:px-6">
                <div class="mx-auto flex max-w-7xl items-center justify-between gap-4">
                    <div class="flex items-center gap-6">
                        <Link :href="home()" class="flex shrink-0 items-center gap-2">
                            <AppLogo />
                        </Link>

                        <div class="hidden items-center gap-6 lg:flex">
                            <Link
                                v-for="link in navigationLinks"
                                :key="link.label"
                                :href="link.href"
                                class="relative px-1 py-2 text-sm font-medium transition-colors"
                                :class="link.active
                                    ? 'text-foreground'
                                    : 'text-muted-foreground hover:text-foreground'"
                            >
                                {{ $t(link.label) }}

                                <span
                                    v-if="link.active"
                                    class="absolute bottom-0 left-0 h-0.5 w-full rounded-full bg-primary"
                                />
                            </Link>
                        </div>
                    </div>

                    <div class="flex items-center gap-2">
                        <DropdownMenu v-if="auth.user">
                            <DropdownMenuTrigger :as-child="true">
                                <Button
                                    variant="ghost"
                                    class="h-11 rounded-full border border-border/60 bg-background px-3 text-left shadow-sm transition-all hover:border-border hover:bg-accent/60 focus-visible:ring-2 focus-visible:ring-ring"
                                >
                                    <div class="flex min-w-0 items-center gap-3">
                                        <UserInfo :user="auth.user" />
                                        <ChevronsUpDown class="size-4 shrink-0 text-muted-foreground" />
                                    </div>
                                </Button>
                            </DropdownMenuTrigger>
                            <DropdownMenuContent align="end" class="w-56 rounded-xl">
                                <UserMenuContent :user="auth.user" />
                            </DropdownMenuContent>
                        </DropdownMenu>

                        <template v-else>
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
                        </template>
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
                </div>

                <div
                    v-if="mobileMenuOpen"
                    class="mx-auto mt-4 max-w-7xl rounded-3xl border border-border/70 bg-card/95 p-4 shadow-sm lg:hidden"
                >
                    <div class="space-y-2">
                        <Link
                            v-for="link in navigationLinks"
                            :key="`mobile-${link.label}`"
                            :href="link.href"
                            class="block rounded-2xl px-4 py-3 text-sm font-medium text-foreground transition-colors hover:bg-accent hover:text-accent-foreground"
                            @click="mobileMenuOpen = false"
                        >
                            {{ $t(link.label) }}
                        </Link>
                    </div>
                </div>
            </nav>
        </header>

        <main class="flex-1">
            <div class="mx-auto w-full max-w-7xl px-4 py-10 lg:px-6 lg:py-14">
                <slot />
            </div>
        </main>

        <footer class="border-t border-border/70 bg-background/95 px-4 py-8 sm:px-6">
            <div class="mx-auto max-w-7xl">
                <div class="flex flex-col gap-8 md:flex-row md:items-start md:justify-between">
                    <div class="max-w-sm space-y-3">
                        <Link :href="home()" class="flex items-center gap-2">
                            <AppLogo />
                        </Link>
                    </div>

                    <div class="grid gap-8 sm:grid-cols-2 sm:gap-12">
                        <div>
                            <h2 class="mb-4 text-sm font-semibold uppercase tracking-[0.2em] text-foreground">Navigatie</h2>
                            <ul class="space-y-3 text-sm text-muted-foreground">
                                <li v-for="link in navigationLinks" :key="`footer-${link.label}`">
                                    <Link :href="link.href" class="transition-colors hover:text-foreground hover:underline">
                                        {{ $t(link.label) }}
                                    </Link>
                                </li>
                            </ul>
                        </div>

                        <div>
                            <h2 class="mb-4 text-sm font-semibold uppercase tracking-[0.2em] text-foreground">
                                {{ $t('navigation.legal') }}
                            </h2>
                            <ul class="space-y-3 text-sm text-muted-foreground">
                                <li v-for="link in legalLinks" :key="`legal-${link.label}`">
                                    <Link :href="link.href" class="transition-colors hover:text-foreground hover:underline">
                                        {{ $t(link.label) }}
                                    </Link>
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>
                <hr class="my-6 border-border/70 lg:my-8" />
                <div class="sm:flex sm:items-center sm:justify-between">
                    <span class="text-sm text-muted-foreground sm:text-center">
                        &copy; {{ new Date().getFullYear() }} {{ $t('general.all_rights_reserved') }}
                    </span>
                    <div v-if="enabledFooterSocialLinks.length > 0" class="mt-4 flex flex-wrap items-center gap-4 sm:mt-0 sm:justify-end">
                        <a
                            v-for="link in enabledFooterSocialLinks"
                            :key="`footer-social-${link.key}`"
                            :href="link.url"
                            target="_blank"
                            rel="noreferrer noopener"
                            class="text-muted-foreground transition-colors hover:text-foreground"
                            :aria-label="link.label"
                            :title="link.label"
                        >
                            <SocialIcon :platform="link.key" class="size-5" />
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
