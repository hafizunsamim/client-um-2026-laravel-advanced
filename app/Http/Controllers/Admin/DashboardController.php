<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $tenantId = $request->user()->tenant_id;
        $weekStart = now()->startOfWeek();

        $stats = Cache::remember(Booking::dashboardCacheKey($tenantId), now()->addMinutes(10), fn () => $this->stats($tenantId));

        return view('admin.dashboard', compact('stats', 'weekStart'));
    }

    /**
     * @return array<string, mixed>
     */
    private function stats(int $tenantId): array
    {
        $weekStart = now()->startOfWeek();
        $weekEnd = now()->endOfWeek();

        $thisWeek = Booking::where('tenant_id', $tenantId)
            ->active()
            ->whereBetween('starts_at', [$weekStart, $weekEnd]);

        $decided = Booking::where('tenant_id', $tenantId)
            ->whereIn('status', ['approved', 'rejected'])
            ->where('starts_at', '>=', now()->subDays(30));

        return [
            'bookings_this_week' => (clone $thisWeek)->count(),
            'hours_this_week' => round((float) (clone $thisWeek)
                ->sum(DB::raw('EXTRACT(EPOCH FROM (ends_at - starts_at)) / 3600')), 1),
            'pending' => Booking::where('tenant_id', $tenantId)->where('status', 'pending')->count(),
            'approval_rate' => (clone $decided)->count() > 0
                ? round((clone $decided)->where('status', 'approved')->count() / (clone $decided)->count() * 100)
                : 0,
            'busiest' => Booking::query()
                ->join('facilities', 'facilities.id', '=', 'bookings.facility_id')
                ->where('bookings.tenant_id', $tenantId)
                ->whereIn('bookings.status', Booking::ACTIVE)
                ->whereBetween('bookings.starts_at', [$weekStart, $weekEnd])
                ->groupBy('facilities.name')
                ->orderByDesc('total')
                ->limit(5)
                ->get(['facilities.name', DB::raw('count(*) as total')])
                ->toArray(),
            'by_building' => Booking::query()
                ->join('facilities', 'facilities.id', '=', 'bookings.facility_id')
                ->join('buildings', 'buildings.id', '=', 'facilities.building_id')
                ->where('bookings.tenant_id', $tenantId)
                ->whereIn('bookings.status', Booking::ACTIVE)
                ->whereBetween('bookings.starts_at', [$weekStart, $weekEnd])
                ->groupBy('buildings.name')
                ->orderBy('buildings.name')
                ->get(['buildings.name', DB::raw('count(*) as total')])
                ->toArray(),
        ];
    }
}
