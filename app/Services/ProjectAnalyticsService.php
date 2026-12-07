<?php

namespace App\Services;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ProjectAnalyticsService
{
    private const FIELD_NAMES = ['Web Dev', 'Game Dev', 'UI/UX', 'Graphic Design'];

    private const STATUSES = [
        'Draft',
        'Submitted',
        'In Review',
        'Revision Required',
        'Resubmitted',
        'Approved',
        'Published',
        'Archived',
    ];

    private const IN_REVIEW_STATUSES = ['Submitted', 'In Review', 'Revision Required', 'Resubmitted'];

    public function periods(): Collection
    {
        return DB::table('mentoring_periods')
            ->orderByDesc('start_date')
            ->orderBy('period_name')
            ->get(['period_id', 'period_name', 'is_active']);
    }

    public function analytics(?string $periodId): array
    {
        $fields = DB::table('mentoring_fields')
            ->whereIn('field_name', self::FIELD_NAMES)
            ->get(['field_id', 'field_name'])
            ->keyBy('field_name');

        $fieldProjectCounts = $this->projectQuery($periodId)
            ->select('field_id', 'status')
            ->selectRaw('COUNT(*) as total')
            ->groupBy('field_id', 'status')
            ->get()
            ->groupBy('field_id');

        $statusCounts = array_fill_keys(self::STATUSES, 0);
        $submissionCount = 0;
        $publishedCount = 0;
        $reviewProcessCount = 0;

        foreach ($fieldProjectCounts as $fieldCounts) {
            foreach ($fieldCounts as $count) {
                $statusCounts[$count->status] = ($statusCounts[$count->status] ?? 0) + (int) $count->total;
            }
        }

        foreach (self::STATUSES as $status) {
            if ($status !== 'Draft') {
                $submissionCount += $statusCounts[$status];
            }
        }

        $publishedCount = $statusCounts['Published'];
        foreach (self::IN_REVIEW_STATUSES as $status) {
            $reviewProcessCount += $statusCounts[$status];
        }

        $fieldReviewAverages = DB::table('reviews')
            ->join('projects', 'projects.project_id', '=', 'reviews.project_id')
            ->whereNotNull('reviews.score')
            ->when($periodId !== null, fn (Builder $query) => $query->where('projects.period_id', $periodId))
            ->select('projects.field_id')
            ->selectRaw('AVG(reviews.score) as average_score')
            ->groupBy('projects.field_id')
            ->get()
            ->keyBy('field_id');

        $fieldMemberCounts = DB::table('project_members')
            ->join('projects', 'projects.project_id', '=', 'project_members.project_id')
            ->where('projects.status', '<>', 'Draft')
            ->when($periodId !== null, fn (Builder $query) => $query->where('projects.period_id', $periodId))
            ->select('projects.field_id')
            ->selectRaw('COUNT(DISTINCT project_members.user_id) as total')
            ->groupBy('projects.field_id')
            ->get()
            ->keyBy('field_id');

        $fieldRows = [];
        $chartSubmissions = [];
        $chartPublished = [];

        foreach (self::FIELD_NAMES as $fieldName) {
            $field = $fields->get($fieldName);
            $projectCounts = $field ? ($fieldProjectCounts->get($field->field_id) ?? collect()) : collect();
            $countsByStatus = $projectCounts->keyBy('status');
            $fieldSubmissionCount = $projectCounts
                ->whereNotIn('status', ['Draft'])
                ->sum('total');
            $fieldPublishedCount = (int) ($countsByStatus->get('Published')->total ?? 0);

            $fieldRows[] = [
                'name' => $fieldName,
                'submission_count' => (int) $fieldSubmissionCount,
                'revision_count' => (int) ($countsByStatus->get('Revision Required')->total ?? 0),
                'approved_count' => (int) ($countsByStatus->get('Approved')->total ?? 0),
                'published_count' => $fieldPublishedCount,
                'participant_count' => (int) ($field ? ($fieldMemberCounts->get($field->field_id)->total ?? 0) : 0),
                'average_score' => $field ? ($fieldReviewAverages->get($field->field_id)->average_score ?? null) : null,
            ];
            $chartSubmissions[] = (int) $fieldSubmissionCount;
            $chartPublished[] = $fieldPublishedCount;
        }

        $overallAverage = DB::table('reviews')
            ->join('projects', 'projects.project_id', '=', 'reviews.project_id')
            ->whereNotNull('reviews.score')
            ->when($periodId !== null, fn (Builder $query) => $query->where('projects.period_id', $periodId))
            ->avg('reviews.score');

        $activeParticipantCount = DB::table('users')
            ->join('roles', 'roles.role_id', '=', 'users.role_id')
            ->where('roles.role_name', 'Peserta')
            ->where('users.is_active', true)
            ->count();

        $createdParticipantUsers = $this->projectQuery($periodId)
            ->join('users as participants', 'participants.user_id', '=', 'projects.created_by')
            ->join('roles as participant_roles', 'participant_roles.role_id', '=', 'participants.role_id')
            ->where('projects.status', '<>', 'Draft')
            ->where('participant_roles.role_name', 'Peserta')
            ->where('participants.is_active', true)
            ->select('projects.created_by as user_id');

        $memberParticipantUsers = DB::table('project_members')
            ->join('projects', 'projects.project_id', '=', 'project_members.project_id')
            ->join('users as participants', 'participants.user_id', '=', 'project_members.user_id')
            ->join('roles as participant_roles', 'participant_roles.role_id', '=', 'participants.role_id')
            ->where('projects.status', '<>', 'Draft')
            ->where('participant_roles.role_name', 'Peserta')
            ->where('participants.is_active', true)
            ->when($periodId !== null, fn (Builder $query) => $query->where('projects.period_id', $periodId))
            ->select('project_members.user_id');

        $participatingParticipantCount = DB::query()
            ->fromSub($createdParticipantUsers->union($memberParticipantUsers), 'participating_users')
            ->distinct()
            ->count('user_id');

        $activeMentorReviewerCount = DB::table('reviews')
            ->join('projects', 'projects.project_id', '=', 'reviews.project_id')
            ->join('users as mentors', 'mentors.user_id', '=', 'reviews.reviewer_id')
            ->join('roles as mentor_roles', 'mentor_roles.role_id', '=', 'mentors.role_id')
            ->where('mentor_roles.role_name', 'Mentor')
            ->when($periodId !== null, fn (Builder $query) => $query->where('projects.period_id', $periodId))
            ->distinct()
            ->count('reviews.reviewer_id');

        return [
            'total_submissions' => $submissionCount,
            'published_count' => $publishedCount,
            'publish_rate' => $submissionCount > 0 ? ($publishedCount / $submissionCount) * 100 : 0,
            'review_process_count' => $reviewProcessCount,
            'average_score' => $overallAverage !== null ? (float) $overallAverage : null,
            'draft_count' => $statusCounts['Draft'],
            'status_counts' => $statusCounts,
            'fields' => $fieldRows,
            'field_chart' => [
                'labels' => self::FIELD_NAMES,
                'submissions' => $chartSubmissions,
                'published' => $chartPublished,
            ],
            'status_chart' => [
                'labels' => self::STATUSES,
                'values' => array_values($statusCounts),
            ],
            'participation' => [
                'participants' => $participatingParticipantCount,
                'active_participants' => $activeParticipantCount,
                'mentor_reviewers' => $activeMentorReviewerCount,
            ],
        ];
    }

    private function projectQuery(?string $periodId): Builder
    {
        return DB::table('projects')
            ->when($periodId !== null, fn (Builder $query) => $query->where('period_id', $periodId));
    }
}
