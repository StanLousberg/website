<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class AdminDashboardController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $totalUsers = User::count();
        $activeUsers = User::where('last_seen_at', '>=', now()->subDays(30))->count();
        $twoFactorCount = User::whereNotNull('two_factor_confirmed_at')->count();
        $twoFactorPercentage = $totalUsers > 0 ? round($twoFactorCount / $totalUsers * 100) : 0;
        $newUsersLastWeek = User::where('created_at', '>=', now()->subWeek())->count();

        $usersByLocale = User::select('locale', DB::raw('COUNT(*) as count'))
            ->groupBy('locale')
            ->orderByDesc('count')
            ->get()
            ->mapWithKeys(fn ($row) => [($row->locale ?? 'unknown') => (int) $row->count])
            ->all();

        $userGrowthChart = $this->buildUserGrowthChart();

        return Inertia::render('admin/Dashboard', [
            'userStats' => [
                'totalUsers' => $totalUsers,
                'activeUsers' => $activeUsers,
                'twoFactorPercentage' => $twoFactorPercentage,
                'newUsersLastWeek' => $newUsersLastWeek,
                'usersByLocale' => $usersByLocale,
                'userGrowthChart' => $userGrowthChart,
            ],
        ]);
    }

    /**
     * Build weekly time-series data for the last 8 weeks.
     *
     * @return array{labels: array<string>, totalUsers: array<int>, activeUsers: array<int>, newUsers: array<int>}
     */
    private function buildUserGrowthChart(): array
    {
        $weeks = collect(range(7, 0))->map(fn (int $weeksAgo): CarbonInterface => now()->startOfWeek()->subWeeks($weeksAgo));

        $labels = $weeks->map(fn (CarbonInterface $weekStart): string => $weekStart->format('d M'))->all();

        $newUsersPerWeek = User::select(
            DB::raw('YEARWEEK(created_at, 1) as yw'),
            DB::raw('COUNT(*) as count')
        )
            ->where('created_at', '>=', now()->startOfWeek()->subWeeks(7))
            ->groupBy('yw')
            ->pluck('count', 'yw');

        $activeUsersPerWeek = User::select(
            DB::raw('YEARWEEK(last_seen_at, 1) as yw'),
            DB::raw('COUNT(*) as count')
        )
            ->whereNotNull('last_seen_at')
            ->where('last_seen_at', '>=', now()->startOfWeek()->subWeeks(7))
            ->groupBy('yw')
            ->pluck('count', 'yw');

        // Build a cumulative total per week snapshot
        $cumulativeTotals = $this->buildCumulativeTotals($weeks);

        $newUsers = $weeks->map(fn (CarbonInterface $weekStart): int => (int) ($newUsersPerWeek[$weekStart->format('oW')] ?? 0))->all();
        $activeUsers = $weeks->map(fn (CarbonInterface $weekStart): int => (int) ($activeUsersPerWeek[$weekStart->format('oW')] ?? 0))->all();
        $totalUsers = $cumulativeTotals->all();

        return compact('labels', 'newUsers', 'activeUsers', 'totalUsers');
    }

    /**
     * @param  Collection<int, CarbonInterface>  $weeks
     * @return Collection<int, int>
     */
    private function buildCumulativeTotals(Collection $weeks): Collection
    {
        return $weeks->map(function (CarbonInterface $weekStart): int {
            return User::where('created_at', '<=', $weekStart->copy()->endOfWeek())->count();
        });
    }
}
