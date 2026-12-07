<?php

namespace App\Http\Controllers\Pengurus;

use App\Http\Controllers\Controller;
use App\Services\ProjectAnalyticsService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

class DashboardActionsController extends Controller
{
    public function exportRecap(Request $request, ProjectAnalyticsService $analytics): Response
    {
        abort_unless($request->user()->role?->role_name === 'Pengurus KSM', 403, 'Fitur ini khusus pengurus.');

        $summary = $analytics->analytics(null);
        $projectRows = DB::table('projects')
            ->join('mentoring_fields', 'mentoring_fields.field_id', '=', 'projects.field_id')
            ->join('mentoring_periods', 'mentoring_periods.period_id', '=', 'projects.period_id')
            ->join('users as creators', 'creators.user_id', '=', 'projects.created_by')
            ->leftJoinSub(
                DB::table('project_members')
                    ->select('project_id')
                    ->selectRaw('COUNT(DISTINCT user_id) as member_count')
                    ->groupBy('project_id'),
                'member_totals',
                'member_totals.project_id',
                '=',
                'projects.project_id',
            )
            ->leftJoinSub(
                DB::table('reviews')
                    ->whereNotNull('score')
                    ->select('project_id')
                    ->selectRaw('AVG(score) as average_score')
                    ->groupBy('project_id'),
                'review_averages',
                'review_averages.project_id',
                '=',
                'projects.project_id',
            )
            ->orderBy('projects.created_at')
            ->orderBy('projects.project_id')
            ->select([
                'projects.project_id',
                'projects.title',
                'mentoring_fields.field_name',
                'mentoring_periods.period_name',
                'creators.name as creator_name',
                'projects.status',
                'projects.submitted_at',
                'projects.published_at',
                'projects.updated_at',
                'member_totals.member_count',
                'review_averages.average_score',
            ])
            ->get();

        return Pdf::loadView('pengurus.exports.recap', [
            'summary' => $summary,
            'projects' => $projectRows,
            'generatedAt' => now(),
        ])
            ->setPaper('a4', 'landscape')
            ->download('rekap-dashboard-pengurus-'.now()->format('Ymd-His').'.pdf');
    }

    public function synchronizeStatuses(Request $request): RedirectResponse
    {
        abort_unless($request->user()->role?->role_name === 'Pengurus KSM', 403, 'Fitur ini khusus pengurus.');

        $filters = $request->validate([
            'field' => ['nullable', 'string', 'max:20'],
        ]);

        return redirect()
            ->route('dashboard.pengurus', $filters)
            ->with('status', 'Dashboard dimuat ulang dengan data terbaru dari database. Status project tidak diubah.');
    }
}
