<x-widget name="usage_chart" title="Lab usage · last 7 days" :hidden="$hidden" :link="$user->canDo('reports') ? route('insights') : null" link-label="Insights">
    <div class="chart-box" style="height:220px"><canvas id="usageChart" role="img" aria-label="Students who used the laboratory per day, last 7 days"></canvas></div>
    <details class="mt-2 small">
        <summary class="text-muted">Show as table</summary>
        <table class="table table-sm mt-2">
            <thead><tr><th>Day</th><th class="text-end">Sessions</th><th class="text-end">Students</th></tr></thead>
            <tbody>
            @foreach ($usage as $u)
                <tr><td>{{ $u['label'] }}</td><td class="text-end">{{ $u['sessions'] }}</td><td class="text-end">{{ $u['students'] }}</td></tr>
            @endforeach
            </tbody>
        </table>
    </details>
</x-widget>
