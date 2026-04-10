import { createInertiaApp, router } from '@inertiajs/vue3';
import { I18n, i18nVue, loadLanguageAsync } from 'laravel-vue-i18n';
import { initializeTheme } from '@/composables/useAppearance';
import AppLayout from '@/layouts/AppLayout.vue';
import AuthLayout from '@/layouts/AuthLayout.vue';
import SettingsLayout from '@/layouts/settings/Layout.vue';

const appName = import.meta.env.VITE_APP_NAME || 'Laravel';
const languages = import.meta.glob('../../lang/*.json');
const fallbackLocale = 'en';

type InitialPagePayload = {
    props?: {
        locale?: {
            current?: string;
        };
    };
};

const getInitialLocale = (): string => {
    if (typeof document === 'undefined') {
        return fallbackLocale;
    }

    const pageDataElement = document.querySelector<HTMLScriptElement>('script[data-page]');
    const pageElement = document.getElementById('app');
    const pageData = pageDataElement?.textContent ?? pageElement?.dataset.page;

    if (pageData) {
        try {
            const page = JSON.parse(pageData) as InitialPagePayload;
            const locale = page.props?.locale?.current;

            if (typeof locale === 'string' && locale.length > 0) {
                return locale;
            }
        } catch {
            // Fall back to the HTML lang attribute when the initial page payload is unavailable.
        }
    }

    return document.documentElement.lang || fallbackLocale;
};

const resolveLanguage = async (lang: string) => {
    const normalizedLang = lang.toLowerCase();
    const directMatch = languages[`../../lang/${normalizedLang}.json`];

    if (directMatch) {
        return await directMatch();
    }

    const shortLang = normalizedLang.split('-')[0];
    const shortMatch = languages[`../../lang/${shortLang}.json`];

    if (shortMatch) {
        return await shortMatch();
    }

    return await languages[`../../lang/${fallbackLocale}.json`]();
};

const i18nOptions = {
    lang: getInitialLocale(),
    fallbackLang: fallbackLocale,
    resolve: (lang: string) => resolveLanguage(lang),
};

const syncLanguage = async (locale?: string): Promise<void> => {
    if (!locale) {
        return;
    }

    if (typeof document !== 'undefined') {
        document.documentElement.lang = locale;
    }

    await loadLanguageAsync(locale);
};

const bootstrap = async (): Promise<void> => {
    I18n.getSharedInstance(i18nOptions as never);
    await syncLanguage(i18nOptions.lang);

    createInertiaApp({
        withApp: (app) => {
            app.use(i18nVue, i18nOptions as never);

            router.on('success', async (event) => {
                const locale = event.detail.page.props.locale?.current;

                await syncLanguage(typeof locale === 'string' ? locale : undefined);
            });
        },
        title: (title) => (title ? `${title} - ${appName}` : appName),
        layout: (name) => {
            switch (true) {
                case name === 'Welcome':
                case name === 'Error':
                    return null;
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
};

void bootstrap();

// This will set light / dark mode on page load...
initializeTheme();
