<x-widget name="recent_issues" :title="\App\Support\Dashboard::label('recent_issues', $user)" :hidden="$hidden" :link="route('issues.index')" link-label="View all">
    @forelse ($recentIssues as $i)
        <a href="{{ route('issues.show', $i) }}" class="list-row">
            <span class="flex-grow-1 overflow-hidden">
                <span class="d-block fw-semibold text-truncate">{{ $i->equipment->property_no }} · {{ \Illuminate\Support\Str::limit($i->description, 48) }}</span>
                <span class="d-block cell-sub">
                    {{ $user->isReporter() ? '' : $i->reporter->name.' · ' }}{{ $i->report_date->format('M j') }}
                    @if (in_array($i->priority, ['High', 'Urgent'], true)) · <span class="text-{{ $i->priority === 'Urgent' ? 'danger' : 'warning' }}">{{ $i->priority }}</span>@endif
                </span>
            </span>
            <x-pill :variant="\App\Models\IssueReport::statusBadge($i->status)">{{ \App\Models\IssueReport::LABELS[$i->status] }}</x-pill>
        </a>
    @empty
        <p class="empty-line">No reports yet.
            @if ($user->canDo('issues', 'create'))<a href="{{ route('issues.index', ['new' => 1]) }}">Report an issue</a>@endif
        </p>
    @endforelse
</x-widget>
