<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Analitik Capstone - KSM Multimedia</title>
    <script src="https://cdn.tailwindcss.com"></script>
    @vite(['resources/css/landing.css', 'resources/css/dashboard.css'])
</head>
<body class="font-sans antialiased text-gray-800 flex flex-col min-h-screen">
    @include('pengurus.partials.navbar')

    <div class="participant-layout pengurus-layout">
        @include('pengurus.partials.sidebar', ['activeMenu' => 'analytics'])

        <main class="participant-content mentor-content pengurus-content">
            <header class="mb-6 flex flex-col gap-4 border-b border-slate-200 pb-5 lg:flex-row lg:items-end lg:justify-between">
                <div>
                    <p class="text-xs font-bold uppercase tracking-[0.12em] text-ksm">Laporan Pengelolaan</p>
                    <h1 class="mt-1 text-2xl font-extrabold tracking-tight text-slate-900 sm:text-3xl">Analitik &amp; Statistik Capstone Project</h1>
                    <p class="mt-1 max-w-3xl text-sm text-slate-500">Statistik project sesuai periode mentoring; dashboard utama menampilkan ringkasan operasional dan antrean tindakan.</p>
                </div>
                <form method="GET" action="{{ route('pengurus.analytics') }}" class="flex flex-col gap-2 sm:flex-row sm:items-end">
                    <label class="text-xs font-semibold text-slate-600">
                        <span class="mb-1 block">Periode Mentoring</span>
                        <select name="period_id" class="mentor-status-select min-w-56">
                            <option value="all" @selected($selectedPeriod === null)>Semua Periode</option>
                            @foreach ($periods as $period)
                                <option value="{{ $period->period_id }}" @selected($selectedPeriod === $period->period_id)>
                                    {{ $period->period_name }}{{ $period->is_active ? ' (Aktif)' : '' }}
                                </option>
                            @endforeach
                        </select>
                    </label>
                    <button type="submit" class="mentor-filter-button analytics-period-submit" aria-label="Terapkan filter periode" title="Terapkan filter periode">
                        <svg class="h-5 w-5" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="m5 12 4 4L19 6"/></svg>
                        <span class="sr-only">Terapkan</span>
                    </button>
                </form>
            </header>

            <section class="mb-5 grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-4" aria-label="KPI capstone">
                <article class="mentor-stat-card pengurus-stat-card">
                    <div>
                        <p class="text-xs font-medium text-slate-500">Total Submission</p>
                        <p class="mt-1 text-2xl font-bold text-ksm">{{ number_format($analytics['total_submissions']) }}</p>
                        <p class="text-[0.65rem] text-slate-500">Semua project selain Draft</p>
                    </div>
                    <span class="mentor-stat-icon bg-red-100 text-ksm" aria-hidden="true">▣</span>
                </article>
                <article class="mentor-stat-card pengurus-stat-card">
                    <div>
                        <p class="text-xs font-medium text-slate-500">Project Published</p>
                        <p class="mt-1 text-2xl font-bold text-slate-900">{{ number_format($analytics['published_count']) }}</p>
                        <p class="text-[0.65rem] text-slate-500">Publish Rate {{ number_format($analytics['publish_rate'], 1) }}%</p>
                    </div>
                    <span class="mentor-stat-icon bg-emerald-100 text-emerald-700" aria-hidden="true">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="m5 12 4 4L19 6"/></svg>
                    </span>
                </article>
                <article class="mentor-stat-card pengurus-stat-card">
                    <div>
                        <p class="text-xs font-medium text-slate-500">Dalam Proses Review &amp; Revisi</p>
                        <p class="mt-1 text-2xl font-bold text-slate-900">{{ number_format($analytics['review_process_count']) }}</p>
                        <p class="text-[0.65rem] text-slate-500">Submitted, In Review, Revisi, Resubmitted</p>
                    </div>
                    <span class="mentor-stat-icon bg-indigo-100 text-indigo-700" aria-hidden="true">▧</span>
                </article>
                <article class="mentor-stat-card pengurus-stat-card">
                    <div>
                        <p class="text-xs font-medium text-slate-500">Rata-rata Skor Evaluasi</p>
                        @if ($analytics['average_score'] !== null)
                            <p class="mt-1 text-2xl font-bold text-slate-900">{{ number_format($analytics['average_score'], 1) }}</p>
                            <p class="text-[0.65rem] text-slate-500">Skor dari seluruh review</p>
                        @else
                            <p class="mt-1 text-2xl font-bold text-slate-900">-</p>
                            <p class="text-[0.65rem] text-slate-500">Belum ada review berskor</p>
                        @endif
                    </div>
                    <span class="mentor-stat-icon bg-amber-100 text-amber-700" aria-hidden="true">◎</span>
                </article>
            </section>

            <div class="mb-5 grid grid-cols-1 gap-4 xl:grid-cols-2">
                <section class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5" aria-labelledby="field-chart-title">
                    <div class="mb-3">
                        <h2 id="field-chart-title" class="text-base font-bold text-slate-900">Distribusi Project per Bidang Mentoring</h2>
                        <p class="mt-1 text-xs text-slate-500">Perbandingan seluruh submission non-Draft dengan project Published.</p>
                    </div>
                    @if ($analytics['total_submissions'] === 0)
                        <p class="rounded-lg bg-slate-50 px-4 py-8 text-center text-sm text-slate-500">Belum ada submission pada periode ini.</p>
                    @else
                        <div class="relative h-72 w-full"><canvas id="fieldChart" role="img" aria-label="Grafik submission dan publikasi per bidang"></canvas></div>
                    @endif
                </section>
                <section class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5" aria-labelledby="status-chart-title">
                    <div class="mb-3">
                        <h2 id="status-chart-title" class="text-base font-bold text-slate-900">Komposisi Status Project</h2>
                        <p class="mt-1 text-xs text-slate-500">Distribusi seluruh status lifecycle termasuk Draft dan Archived.</p>
                    </div>
                    @if (array_sum($analytics['status_chart']['values']) === 0)
                        <p class="rounded-lg bg-slate-50 px-4 py-8 text-center text-sm text-slate-500">Belum ada data project pada periode ini.</p>
                    @else
                        <div class="relative h-72 w-full"><canvas id="statusChart" role="img" aria-label="Grafik komposisi status project"></canvas></div>
                    @endif
                </section>
            </div>

            <section class="mb-5 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm" aria-labelledby="field-table-title">
                <div class="border-b border-slate-100 p-4 sm:p-5">
                    <h2 id="field-table-title" class="text-base font-bold text-slate-900">Ringkasan Performa per Bidang Mentoring</h2>
                    <p class="mt-1 text-xs text-slate-500">Jumlah anggota dihitung unik dari project_members pada project non-Draft.</p>
                </div>
                <div class="overflow-x-auto">
                    <table class="mentor-review-table w-full min-w-[900px] text-left">
                        <thead>
                            <tr>
                                <th>Bidang Mentoring</th>
                                <th>Total Submission</th>
                                <th>Butuh Revisi</th>
                                <th>Approved (Menunggu Publikasi)</th>
                                <th>Published</th>
                                <th>Total Peserta Terlibat</th>
                                <th>Rata-rata Skor Review</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($analytics['fields'] as $field)
                                <tr>
                                    <td class="font-semibold">{{ $field['name'] }}</td>
                                    <td>{{ number_format($field['submission_count']) }}</td>
                                    <td>{{ number_format($field['revision_count']) }}</td>
                                    <td>{{ number_format($field['approved_count']) }}</td>
                                    <td><span class="mentor-status-badge bg-emerald-100 text-emerald-800">{{ number_format($field['published_count']) }}</span></td>
                                    <td>{{ number_format($field['participant_count']) }}</td>
                                    <td>{{ $field['average_score'] !== null ? number_format((float) $field['average_score'], 1) : '-' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @if ($analytics['total_submissions'] === 0 && $analytics['draft_count'] === 0)
                    <p class="border-t border-slate-100 px-4 py-3 text-center text-sm text-slate-500">Tidak ada project untuk ditampilkan pada periode ini.</p>
                @endif
            </section>

            <section aria-labelledby="participation-title">
                <div class="mb-3">
                    <h2 id="participation-title" class="text-base font-bold text-slate-900">Ringkasan Partisipasi Pengguna Sistem</h2>
                    <p class="mt-1 text-xs text-slate-500">Partisipasi peserta mengikuti filter periode; total peserta aktif berlaku untuk seluruh sistem.</p>
                </div>
                <div class="grid grid-cols-1 gap-3 md:grid-cols-3">
                    <article class="mentor-stat-card pengurus-stat-card">
                        <div>
                            <p class="text-xs font-medium text-slate-500">Peserta Berpartisipasi</p>
                            <p class="mt-1 text-2xl font-bold text-ksm">{{ number_format($analytics['participation']['participants']) }} <span class="text-base font-semibold text-slate-500">/ {{ number_format($analytics['participation']['active_participants']) }}</span></p>
                            <p class="text-[0.65rem] text-slate-500">Peserta aktif yang terlibat dalam project</p>
                        </div>
                        <span class="mentor-stat-icon bg-indigo-100 text-indigo-700" aria-hidden="true">◎</span>
                    </article>
                    <article class="mentor-stat-card pengurus-stat-card">
                        <div>
                            <p class="text-xs font-medium text-slate-500">Mentor Aktif Mereview</p>
                            <p class="mt-1 text-2xl font-bold text-slate-900">{{ number_format($analytics['participation']['mentor_reviewers']) }}</p>
                            <p class="text-[0.65rem] text-slate-500">Mentor dengan review pada periode ini</p>
                        </div>
                        <span class="mentor-stat-icon bg-emerald-100 text-emerald-700" aria-hidden="true">▧</span>
                    </article>
                    <article class="mentor-stat-card pengurus-stat-card">
                        <div>
                            <p class="text-xs font-medium text-slate-500">Total Draft Tersimpan</p>
                            <p class="mt-1 text-2xl font-bold text-slate-900">{{ number_format($analytics['draft_count']) }}</p>
                            <p class="text-[0.65rem] text-slate-500">Project berstatus Draft pada periode ini</p>
                        </div>
                        <span class="mentor-stat-icon bg-amber-100 text-amber-700" aria-hidden="true">▤</span>
                    </article>
                </div>
            </section>
        </main>
    </div>

    @include('pengurus.partials.footer')

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        const fieldChartElement = document.getElementById('fieldChart');
        if (fieldChartElement) {
            new Chart(fieldChartElement, {
                type: 'bar',
                data: {
                    labels: @json($analytics['field_chart']['labels']),
                    datasets: [
                        {
                            label: 'Total Submission',
                            data: @json($analytics['field_chart']['submissions']),
                            backgroundColor: '#b4232f',
                            borderRadius: 5,
                        },
                        {
                            label: 'Project Published',
                            data: @json($analytics['field_chart']['published']),
                            backgroundColor: '#4f46e5',
                            borderRadius: 5,
                        },
                    ],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: { y: { beginAtZero: true, ticks: { precision: 0 } } },
                },
            });
        }

        const statusChartElement = document.getElementById('statusChart');
        if (statusChartElement) {
            new Chart(statusChartElement, {
                type: 'doughnut',
                data: {
                    labels: @json($analytics['status_chart']['labels']),
                    datasets: [{
                        data: @json($analytics['status_chart']['values']),
                        backgroundColor: ['#94a3b8', '#2563eb', '#6366f1', '#f59e0b', '#0ea5e9', '#14b8a6', '#16a34a', '#475569'],
                        borderWidth: 1,
                    }],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { position: 'bottom' } },
                },
            });
        }
    </script>
</body>
</html>
