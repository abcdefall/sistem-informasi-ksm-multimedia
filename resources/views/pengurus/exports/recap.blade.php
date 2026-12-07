<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <style>
        @page {
            size: A4 landscape;
            margin: 24px;
        }

        body {
            color: #1e293b;
            font-family: DejaVu Sans, sans-serif;
            font-size: 9px;
        }

        h1, h2, p {
            margin: 0;
        }

        h1 {
            color: #0f172a;
            font-size: 19px;
        }

        h2 {
            color: #0f172a;
            font-size: 12px;
            margin-bottom: 7px;
        }

        .header {
            border-bottom: 2px solid #b4232f;
            margin-bottom: 14px;
            padding-bottom: 10px;
        }

        .muted {
            color: #64748b;
            margin-top: 4px;
        }

        .kpis {
            border-collapse: separate;
            border-spacing: 6px 0;
            margin: 0 -6px 14px;
            width: 100%;
        }

        .kpis td {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            padding: 8px;
            width: 25%;
        }

        .kpi-label {
            color: #64748b;
            font-size: 8px;
        }

        .kpi-value {
            color: #0f172a;
            font-size: 15px;
            font-weight: bold;
            margin-top: 4px;
        }

        section {
            margin-bottom: 14px;
        }

        table.data {
            border-collapse: collapse;
            table-layout: fixed;
            width: 100%;
        }

        table.data th,
        table.data td {
            border: 1px solid #cbd5e1;
            overflow-wrap: break-word;
            padding: 5px;
            text-align: left;
            vertical-align: top;
        }

        table.data th {
            background: #f1f5f9;
            color: #334155;
            font-size: 8px;
        }

        table.data td.numeric,
        table.data th.numeric {
            text-align: right;
        }

        table.projects {
            font-size: 7px;
        }

        table.projects th,
        table.projects td {
            padding: 4px 3px;
        }

        thead {
            display: table-header-group;
        }

        tr {
            page-break-inside: avoid;
        }

        .empty {
            color: #64748b;
            font-style: italic;
            padding: 8px 0;
        }

        .footer {
            border-top: 1px solid #e2e8f0;
            color: #64748b;
            font-size: 8px;
            margin-top: 12px;
            padding-top: 6px;
        }
    </style>
</head>
<body>
    <header class="header">
        <h1>Rekap Pengelolaan Capstone Project</h1>
        <p class="muted">Sistem Informasi KSM Multimedia · Semua periode mentoring</p>
        <p class="muted">Dibuat pada {{ $generatedAt->format('d/m/Y H:i') }}</p>
    </header>

    <table class="kpis">
        <tr>
            <td>
                <p class="kpi-label">Total Submission</p>
                <p class="kpi-value">{{ number_format($summary['total_submissions']) }}</p>
            </td>
            <td>
                <p class="kpi-label">Project Published</p>
                <p class="kpi-value">{{ number_format($summary['published_count']) }}</p>
                <p class="muted">Publish Rate {{ number_format($summary['publish_rate'], 1) }}%</p>
            </td>
            <td>
                <p class="kpi-label">Dalam Proses Review &amp; Revisi</p>
                <p class="kpi-value">{{ number_format($summary['review_process_count']) }}</p>
            </td>
            <td>
                <p class="kpi-label">Rata-rata Skor Evaluasi</p>
                <p class="kpi-value">{{ $summary['average_score'] !== null ? number_format($summary['average_score'], 1) : '-' }}</p>
            </td>
        </tr>
    </table>

    <section>
        <h2>Ringkasan Status Project</h2>
        <table class="data">
            <thead>
                <tr>
                    <th>Status Lifecycle</th>
                    <th class="numeric">Jumlah Project</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($summary['status_counts'] as $status => $count)
                    <tr>
                        <td>{{ $status }}</td>
                        <td class="numeric">{{ number_format($count) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </section>

    <section>
        <h2>Ringkasan Performa per Bidang Mentoring</h2>
        <table class="data">
            <thead>
                <tr>
                    <th>Bidang Mentoring</th>
                    <th class="numeric">Total Submission</th>
                    <th class="numeric">Butuh Revisi</th>
                    <th class="numeric">Approved (Menunggu Publikasi)</th>
                    <th class="numeric">Published</th>
                    <th class="numeric">Total Peserta Terlibat</th>
                    <th class="numeric">Rata-rata Skor Review</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($summary['fields'] as $field)
                    <tr>
                        <td>{{ $field['name'] }}</td>
                        <td class="numeric">{{ number_format($field['submission_count']) }}</td>
                        <td class="numeric">{{ number_format($field['revision_count']) }}</td>
                        <td class="numeric">{{ number_format($field['approved_count']) }}</td>
                        <td class="numeric">{{ number_format($field['published_count']) }}</td>
                        <td class="numeric">{{ number_format($field['participant_count']) }}</td>
                        <td class="numeric">{{ $field['average_score'] !== null ? number_format((float) $field['average_score'], 1) : '-' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </section>

    <section>
        <h2>Daftar Semua Project ({{ number_format($projects->count()) }})</h2>
        @if ($projects->isEmpty())
            <p class="empty">Belum ada project untuk direkap.</p>
        @else
            <table class="data projects">
                <thead>
                    <tr>
                        <th style="width: 8%">ID Project</th>
                        <th style="width: 16%">Judul</th>
                        <th style="width: 8%">Bidang</th>
                        <th style="width: 10%">Periode</th>
                        <th style="width: 11%">Pembuat</th>
                        <th style="width: 8%">Status</th>
                        <th style="width: 9%">Submission</th>
                        <th style="width: 9%">Publikasi</th>
                        <th style="width: 9%">Diperbarui</th>
                        <th style="width: 6%">Anggota</th>
                        <th style="width: 6%">Skor Review</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($projects as $project)
                        <tr>
                            <td>{{ $project->project_id }}</td>
                            <td>{{ $project->title }}</td>
                            <td>{{ $project->field_name }}</td>
                            <td>{{ $project->period_name }}</td>
                            <td>{{ $project->creator_name }}</td>
                            <td>{{ $project->status }}</td>
                            <td>{{ $project->submitted_at ? \Illuminate\Support\Carbon::parse($project->submitted_at)->format('d/m/Y H:i') : '-' }}</td>
                            <td>{{ $project->published_at ? \Illuminate\Support\Carbon::parse($project->published_at)->format('d/m/Y H:i') : '-' }}</td>
                            <td>{{ $project->updated_at ? \Illuminate\Support\Carbon::parse($project->updated_at)->format('d/m/Y H:i') : '-' }}</td>
                            <td class="numeric">{{ number_format((int) ($project->member_count ?? 0)) }}</td>
                            <td class="numeric">{{ $project->average_score !== null ? number_format((float) $project->average_score, 1) : '-' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </section>

    <footer class="footer">Laporan internal untuk Pengurus KSM Multimedia.</footer>
</body>
</html>
