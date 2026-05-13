import { createInertiaApp, router } from '@inertiajs/vue3';
import { I18n, i18nVue, loadLanguageAsync } from 'laravel-vue-i18n';
import { createApp, createSSRApp, h } from 'vue';
import { initializeTheme } from '@/composables/useAppearance';
import AppLayout from '@/layouts/AppLayout.vue';
import AuthLayout from '@/layouts/AuthLayout.vue';
import GuestLayout from '@/layouts/GuestLayout.vue';
import SettingsLayout from '@/layouts/settings/Layout.vue';

const appName = import.meta.env.VITE_APP_NAME || 'Laravel';
const fallbackLocale = 'en';

type PagePropsWithLocale = {
    locale?: {
        current?: string;
    };
};

const languages = import.meta.glob(['../../lang/*.json', '!../../lang/php_*.json'], {
    eager: true,
    import: 'default',
}) as Record<string, Record<string, unknown>>;
const fallbackMessages = languages[`../../lang/${fallbackLocale}.json`] ?? {};

const translationMessages = (messages: Record<string, unknown>): Record<string, string> => Object.fromEntries(
    Object.entries(messages).filter((entry): entry is [string, string] => typeof entry[1] === 'string'),
);

/**
 * Returns the flat translation messages for a locale synchronously.
 * Falls back progressively: exact locale → short locale → fallback locale.
 */
const resolveLanguage = (lang: string): Record<string, string> => {
    const normalizedLang = lang.replace('_', '-');
    const normalizedLowerLang = normalizedLang.toLowerCase();
    const shortLang = normalizedLowerLang.split(/[-_]/)[0];
    const directMessages = languages[`../../lang/${lang}.json`]
        ?? languages[`../../lang/${normalizedLang}.json`]
        ?? languages[`../../lang/${normalizedLowerLang}.json`];
    const shortMessages = languages[`../../lang/${shortLang}.json`];

    if (directMessages) {
        return translationMessages(directMessages);
    }

    if (shortMessages) {
        return translationMessages(shortMessages);
    }

    // laravel-vue-i18n internally resolves both "xx" and "php_xx".
    // If we fallback to "en" for missing php_* files, English keys can override
    // the active locale and make the UI appear untranslated after language switches.
    if (lang.startsWith('php_')) {
        return {};
    }

    return translationMessages(fallbackMessages);
};

const getLocaleFromProps = (pageProps: Record<string, unknown> | undefined): string => {
    const locale = (pageProps as PagePropsWithLocale | undefined)?.locale?.current;

    return typeof locale === 'string' && locale.length > 0 ? locale : fallbackLocale;
};

const applyLocale = (i18n: I18n, locale: string): void => {
    i18n.loadLanguage(locale);

    if (typeof document !== 'undefined') {
        document.documentElement.lang = locale;
    }
};

createInertiaApp({
    setup({ el, App, props, plugin }) {
        const isServer = el === null;
        const initialLocale = getLocaleFromProps(props.initialPage.props as Record<string, unknown>);

        const i18nOptions = {
            lang: initialLocale,
            fallbackLang: fallbackLocale,
            resolve: resolveLanguage,
            shared: true,
        };

        // Initialize shared i18n and synchronously apply the locale before any render,
        // preventing flashes of translation keys and placeholder mismatches.
        const i18n = I18n.getSharedInstance(i18nOptions as never, true);
        applyLocale(i18n, initialLocale);

        const isHydrating = !isServer && el.hasAttribute('data-server-rendered');
        const vueApp = isServer || isHydrating
            ? createSSRApp({ render: () => h(App, props) })
            : createApp({ render: () => h(App, props) });

        vueApp.use(plugin);
        vueApp.use(i18nVue, i18nOptions as never);

        if (!isServer) {
            router.on('success', (event) => {
                const locale = getLocaleFromProps(event.detail.page.props as Record<string, unknown>);

                // Keep runtime language changes on the shared instance in sync using
                // the library's async switching API.
                void loadLanguageAsync(locale);

                if (typeof document !== 'undefined') {
                    document.documentElement.lang = locale;
                }
            });

            initializeTheme();
            vueApp.mount(el);
        }

        return vueApp;
    },
    title: (title) => (title ? `${title} - ${appName}` : appName),
    layout: (name) => {
        switch (true) {
            case name === 'Error':
                return null;
            case name === 'Home':
            case name === 'TermsOfService':
            case name === 'PrivacyPolicy':
                return GuestLayout;
            case name.startsWith('auth/'):
                return AuthLayout;
            case name.startsWith('settings/'):
                return [AppLayout, SettingsLayout];
            default:
                return AppLayout;
        }
    },
    progress: {
        color: '#4B5563',
    },
});
