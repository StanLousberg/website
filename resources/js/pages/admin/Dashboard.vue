<script setup lang="ts">
import { Head, usePage } from '@inertiajs/vue3';
import type { ApexOptions } from 'apexcharts';
import { trans } from 'laravel-vue-i18n';
import { ShieldCheck, Globe } from 'lucide-vue-next';
import { computed } from 'vue';
import VueApexCharts from 'vue3-apexcharts';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { useAppearance } from '@/composables/useAppearance';
import { dashboard as adminDashboard } from '@/routes/admin';
import type { LocaleOption } from '@/types/locale';

const { resolvedAppearance } = useAppearance();

const props = defineProps<{
    userStats: {
        totalUsers: number;
        activeUsers: number;
        twoFactorPercentage: number;
        newUsersLastWeek: number;
        usersByLocale: Record<string, number>;
        userGrowthChart: {
            labels: string[];
            totalUsers: number[];
            activeUsers: number[];
            newUsers: number[];
        };
    };
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'pages.admin_dashboard.breadcrumb',
                href: adminDashboard(),
            },
        ],
    },
});

const page = usePage();
const localeOptions = computed<LocaleOption[]>(() => page.props.locale.options);

function localeLabel(locale: string): string {
    if (locale === 'unknown') {
        return '?';
    }

    return localeOptions.value.find((option) => option.value === locale)?.label ?? locale.toUpperCase();
}

function localeFlag(locale: string): string | null {
    return localeOptions.value.find((option) => option.value === locale)?.flag ?? null;
}

const chartSeries = computed(() => [
    {
        name: trans('pages.admin_dashboard.chart.total_users'),
        data: props.userStats.userGrowthChart.totalUsers,
    },
    {
        name: trans('pages.admin_dashboard.chart.active_users'),
        data: props.userStats.userGrowthChart.activeUsers,
    },
    {
        name: trans('pages.admin_dashboard.chart.new_users'),
        data: props.userStats.userGrowthChart.newUsers,
    },
]);

const chartOptions = computed<ApexOptions>(() => ({
    chart: {
        type: 'area',
        toolbar: { show: false },
        background: 'transparent',
        animations: { enabled: true, speed: 400 },
    },
    theme: {
        mode: resolvedAppearance.value === 'dark' ? 'dark' : 'light',
    },
    dataLabels: { enabled: false },
    stroke: { curve: 'smooth', width: 2 },
    fill: {
        type: 'gradient',
        gradient: {
            opacityFrom: 0.3,
            opacityTo: 0.05,
        },
    },
    xaxis: {
        categories: props.userStats.userGrowthChart.labels,
        labels: { style: { fontSize: '12px' } },
    },
    yaxis: {
        labels: { style: { fontSize: '12px' } },
        min: 0,
    },
    tooltip: { shared: true, intersect: false },
    legend: { position: 'top', horizontalAlign: 'right' },
    grid: { strokeDashArray: 4 },
    colors: ['#6366f1', '#22c55e', '#f59e0b'],
}));
</script>

<template>
    <Head :title="$t('pages.admin_dashboard.meta_title')" />

    <div class="flex flex-1 flex-col gap-4 p-4">
        <div class="grid grid-cols-1 gap-4 lg:grid-cols-3">
            <!-- Left: 2/3 chart -->
            <Card class="lg:col-span-2">
                <CardHeader
                    class="flex flex-col gap-3 pb-2 sm:flex-row sm:items-start sm:justify-between"
                >
                    <CardTitle class="text-sm font-medium">
                        {{ $t('pages.admin_dashboard.chart.title') }}
                    </CardTitle>

                    <div class="grid grid-cols-3 gap-2">
                        <div
                            class="bg-muted/50 rounded-lg border border-border/60 px-2 py-2 text-center sm:px-3"
                        >
                            <div class="text-muted-foreground truncate text-[10px] uppercase tracking-wide sm:text-[11px]">
                                {{ $t('pages.admin_dashboard.stats.total_users') }}
                            </div>
                            <div class="text-sm font-semibold text-foreground">
                                {{ userStats.totalUsers }}
                            </div>
                        </div>

                        <div
                            class="bg-muted/50 rounded-lg border border-border/60 px-2 py-2 text-center sm:px-3"
                        >
                            <div class="text-muted-foreground truncate text-[10px] uppercase tracking-wide sm:text-[11px]">
                                {{ $t('pages.admin_dashboard.stats.active_users') }}
                            </div>
                            <div class="text-sm font-semibold text-foreground">
                                {{ userStats.activeUsers }}
                            </div>
                        </div>

                        <div
                            class="bg-muted/50 rounded-lg border border-border/60 px-2 py-2 text-center sm:px-3"
                        >
                            <div class="text-muted-foreground truncate text-[10px] uppercase tracking-wide sm:text-[11px]">
                                {{ $t('pages.admin_dashboard.stats.new_users') }}
                            </div>
                            <div class="text-sm font-semibold text-foreground">
                                {{ userStats.newUsersLastWeek }}
                            </div>
                        </div>
                    </div>
                </CardHeader>

                <CardContent>
                    <VueApexCharts
                        type="area"
                        height="280"
                        :options="chartOptions"
                        :series="chartSeries"
                    />
                </CardContent>
            </Card>

            <!-- Right: 1/3 two stacked cards -->
            <div class="flex flex-col gap-4">
                <!-- 2FA card -->
                <Card>
                    <CardHeader class="flex flex-row items-center justify-between pb-2">
                        <CardTitle class="text-sm font-medium">
                            {{ $t('pages.admin_dashboard.stats.two_factor') }}
                        </CardTitle>
                        <ShieldCheck class="text-muted-foreground size-4" />
                    </CardHeader>
                    <CardContent class="space-y-3">
                        <div class="text-2xl font-bold">{{ userStats.twoFactorPercentage }}%</div>

                        <div class="bg-muted h-2 w-full overflow-hidden rounded-full">
                            <div
                                class="h-2 rounded-full bg-indigo-500 transition-all"
                                :style="{ width: `${userStats.twoFactorPercentage}%` }"
                            />
                        </div>

                        <p class="text-muted-foreground text-xs">
                            {{ $t('pages.admin_dashboard.stats.two_factor_description') }}
                        </p>
                    </CardContent>
                </Card>

                <!-- Languages card -->
                <Card class="flex-1">
                    <CardHeader class="flex flex-row items-center justify-between pb-2">
                        <CardTitle class="text-sm font-medium">
                            {{ $t('pages.admin_dashboard.stats.languages') }}
                        </CardTitle>
                        <Globe class="text-muted-foreground size-4" />
                    </CardHeader>
                    <CardContent>
                        <div class="flex flex-col gap-2">
                            <div
                                v-for="(count, locale) in userStats.usersByLocale"
                                :key="locale"
                                class="flex items-center justify-between"
                            >
                                <div class="flex items-center gap-2">
                                    <span
                                        v-if="localeFlag(locale)"
                                        class="fi rounded-sm"
                                        :class="`fi-${localeFlag(locale)}`"
                                        style="font-size: 1.1rem;"
                                    />
                                    <span v-else class="text-muted-foreground text-base">&#127760;</span>
                                    <span class="text-sm font-medium">{{ localeLabel(locale) }}</span>
                                </div>
                                <span class="text-muted-foreground text-sm">{{ count }}</span>
                            </div>

                            <p
                                v-if="!Object.keys(userStats.usersByLocale).length"
                                class="text-muted-foreground text-xs"
                            >
                                {{ $t('pages.admin_dashboard.stats.no_data') }}
                            </p>
                        </div>
                    </CardContent>
                </Card>
            </div>
        </div>
    </div>
</template>
