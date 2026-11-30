@extends('layouts.app')
@section('title', 'Insights')

@section('content')
    <div class="page-head">
        <div>
            <h1 class="lt-page-title">Insights</h1>
            <p class="lt-page-sub">Which units break most often, how fast repairs are done, and who uses the laboratory.</p>
        </div>
        <div class="seg" role="tablist" aria-label="Period">
            @foreach ($periods as $d => $label)
                <a href="{{ route('insights', ['days' => $d]) }}" class="{{ $days === $d ? 'active' : '' }}" role="tab" aria-selected="{{ $days === $d ? 'true' : 'false' }}">{{ $label }}</a>
            @endforeach
        </div>
    </div>

    <div class="row g-3 mb-3">
        @foreach ([
            ['Issues reported', $kpis['issues'], 'bi-exclamation-triangle', 'blue', $kpis['open_issues'].' still open'],
            ['Average repair time', $kpis['avg_repair_days'] !== null ? $kpis['avg_repair_days'].' d' : '—', 'bi-stopwatch', 'warning', 'From report to fixed'],
            ['Repairs completed', $kpis['repairs'], 'bi-tools', 'success', '₱'.number_format($kpis['repair_cost'], 2).' spent'],
            ['Overdue tasks', $kpis['overdue_tasks'], 'bi-clock-history', $kpis['overdue_tasks'] ? 'danger' : 'secondary', 'Past the scheduled date'],
            ['Lab sessions', $kpis['sessions'], 'bi-calendar2-week', 'primary', $kpis['students'].' student visits'],
            ['Lab hours used', $kpis['lab_hours'], 'bi-hourglass-split', 'info', 'Time In to Time Out'],
            ['Preventive tasks done', $kpis['preventive_done'], 'bi-calendar-check', 'accent', 'Recorded in the log'],
            ['Preventive on time', $kpis['preventive_on_time'] !== null ? $kpis['preventive_on_time'].'%' : '—', 'bi-check2-circle', 'success', 'Done on or before due date'],
        ] as [$label, $value, $icon, $variant, $hint])
            <div class="col-6 col-xl-3">
                <div class="card stat-card is-{{ $variant }}">
                    <div class="stat-icon bg-soft-{{ $variant }}"><i class="bi {{ $icon }}"></i></div>
                    <div class="overflow-hidden">
                        <div class="stat-label">{{ $label }}</div>
                        <div class="stat-value">{{ $value }}</div>
                        <div class="stat-hint text-truncate">{{ $hint }}</div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="row g-3 mb-3">
        <div class="col-lg-7">
            <div class="card h-100">
                <div class="card-header">
                    <h2 class="card-title-sm">Issues and repairs per month</h2>
                    <div class="card-sub">
                        <span class="legend-dot" style="background:var(--lt-blue)"></span>Issues reported
                        <span class="legend-dot ms-3" style="background:var(--lt-primary)"></span>Repairs completed
                    </div>
                </div>
                <div class="card-body"><div class="chart-box"><canvas id="monthsChart" role="img" aria-label="Issues reported and repairs completed per month"></canvas></div></div>
            </div>
        </div>
        <div class="col-lg-5">
            <div class="card h-100">
                <div class="card-header">
                    <h2 class="card-title-sm">Units with the most issues</h2>
                    <div class="card-sub">Candidates for replacement</div>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead><tr><th>Unit</th><th class="text-center">Issues</th><th class="text-center">Tasks</th><th>Status</th></tr></thead>
                        <tbody>
                        @forelse ($topUnits as $u)
                            <tr>
                                <td><a href="{{ route('equipment.show', $u) }}" class="fw-semibold text-decoration-none">{{ $u->property_no }}</a><div class="cell-sub">{{ $u->name }}</div></td>
                                <td class="text-center"><x-pill :variant="$u->issues_count >= 3 ? 'danger' : ($u->issues_count == 2 ? 'warning' : 'secondary')" class="pill-plain">{{ $u->issues_count }}</x-pill></td>
                                <td class="text-center">{{ $u->tasks_count }}</td>
                                <td><x-pill :variant="\App\Models\Equipment::statusBadge($u->status)">{{ $u->status }}</x-pill></td>
                            </tr>
                        @empty
                            <tr><td colspan="4"><div class="empty-state py-4"><i class="bi bi-emoji-smile"></i>No issues in this period.</div></td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header"><h2 class="card-title-sm">Lab hours by section</h2><div class="card-sub">Top 10 · sessions with Time In</div></div>
                <div class="card-body">
                    @if ($bySection->isEmpty())
                        <div class="empty-state py-4"><i class="bi bi-bar-chart"></i>No sessions in this period.</div>
                    @else
                        <div class="chart-box" style="height: {{ max(160, $bySection->count() * 34) }}px"><canvas id="sectionChart" role="img" aria-label="Lab hours by section"></canvas></div>
                    @endif
                </div>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header"><h2 class="card-title-sm">Lab hours by teacher</h2><div class="card-sub">Top 10 · sessions with Time In</div></div>
                <div class="card-body">
                    @if ($byTeacher->isEmpty())
                        <div class="empty-state py-4"><i class="bi bi-bar-chart"></i>No sessions in this period.</div>
                    @else
                        <div class="chart-box" style="height: {{ max(160, $byTeacher->count() * 34) }}px"><canvas id="teacherChart" role="img" aria-label="Lab hours by teacher"></canvas></div>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('vendor/chartjs/chart.umd.min.js') }}"></script>
    <script>
        (function () {
            const months = @json($months);
            const bySection = @json($bySection);
            const byTeacher = @json($byTeacher);

            LT.chart(document.getElementById('monthsChart'), c => ({
                type: 'bar',
                data: {
                    labels: months.map(m => m.label),
                    datasets: [
                        { label: 'Issues reported', data: months.map(m => m.issues), backgroundColor: c('blue'), borderRadius: 5, maxBarThickness: 26 },
                        { label: 'Repairs completed', data: months.map(m => m.repairs), backgroundColor: c('primary'), borderRadius: 5, maxBarThickness: 26 },
                    ],
                },
                options: {
                    maintainAspectRatio: false,
                    plugins: { legend: { display: false } },
                    scales: { x: { grid: { display: false } }, y: { beginAtZero: true, ticks: { precision: 0 }, border: { display: false } } },
                },
            }));

            const hbar = (el, rows, color) => LT.chart(el, c => ({
                type: 'bar',
                data: {
                    labels: rows.map(r => r.label),
                    datasets: [{ label: 'Hours', data: rows.map(r => r.hours), backgroundColor: c(color), borderRadius: 5, maxBarThickness: 22 }],
                },
                options: {
                    indexAxis: 'y',
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false },
                        tooltip: { callbacks: { afterLabel: ctx => rows[ctx.dataIndex].sessions + ' session(s)' } },
                    },
                    scales: { x: { beginAtZero: true, border: { display: false } }, y: { grid: { display: false } } },
                },
            }));
            if (bySection.length) hbar(document.getElementById('sectionChart'), bySection, 'primary');
            if (byTeacher.length) hbar(document.getElementById('teacherChart'), byTeacher, 'accent');
        })();
    </script>
@endpush
