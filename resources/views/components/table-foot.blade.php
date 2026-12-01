{{--
    Footer for every paginated table: "Showing x–y of n" · Rows per page · page links.
    <x-table-foot :rows="$equipment" />   ($rows is a LengthAwarePaginator)
    Changing "Rows per page" keeps the current search and filters and goes back to page 1.
--}}
@props(['rows', 'noun' => null])
@php
    $perPage = $rows->perPage();
    $keep = collect(request()->query())->except(['per_page', 'page']);
@endphp
<div class="table-foot">
    <span class="cell-sub">
        @if ($rows->total())
            Showing {{ $rows->firstItem() }}–{{ $rows->lastItem() }} of {{ $rows->total() }}{{ $noun ? ' '.$noun : '' }}
        @else
            Nothing to show
        @endif
    </span>
    <form method="GET" class="d-flex align-items-center gap-2">
        @foreach ($keep as $name => $value)
            @if (is_array($value))
                @foreach ($value as $v)<input type="hidden" name="{{ $name }}[]" value="{{ $v }}">@endforeach
            @else
                <input type="hidden" name="{{ $name }}" value="{{ $value }}">
            @endif
        @endforeach
        @php $selectId = 'perPage-'.\Illuminate\Support\Str::random(6); @endphp
        <label for="{{ $selectId }}" class="cell-sub mb-0">Rows per page</label>
        <select id="{{ $selectId }}" name="per_page" class="form-select form-select-sm w-auto" onchange="this.form.submit()">
            @foreach (\App\Support\PerPage::OPTIONS as $n)
                <option value="{{ $n }}" @selected($perPage === $n)>{{ $n }}</option>
            @endforeach
        </select>
    </form>
    @if ($rows->hasPages())<div class="ms-lg-auto">{{ $rows->links() }}</div>@endif
</div>
