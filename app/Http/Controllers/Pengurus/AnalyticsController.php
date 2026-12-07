<?php

namespace App\Http\Controllers\Pengurus;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Services\ProjectAnalyticsService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\DB;

class AnalyticsController extends Controller
{
    public function __invoke(Request $request, ProjectAnalyticsService $analytics): View
    {
        abort_unless($request->user()->role?->role_name === 'Pengurus KSM', 403, 'Fitur ini khusus pengurus.');

        $periods = $analytics->periods();
        $activePeriod = $periods->firstWhere('is_active', true);
        $periodIds = $periods->pluck('period_id')->all();
        $validated = $request->validate([
            'period_id' => ['nullable', 'string', Rule::in([...$periodIds, 'all'])],
        ]);
        $selectedPeriod = array_key_exists('period_id', $validated)
            ? ($validated['period_id'] === 'all' ? null : $validated['period_id'])
            : $activePeriod?->period_id;

        return view('pengurus.analytics', [
            'periods' => $periods,
            'selectedPeriod' => $selectedPeriod,
            'analytics' => $analytics->analytics($selectedPeriod),
            'activeMenu' => 'analytics',
            'activePeriod' => $activePeriod?->period_name,
            'pendingApprovalCount' => Project::query()->where('status', 'Approved')->count(),
        ]);
    }
}
