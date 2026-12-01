{{-- One row action, drawn as an icon button ($mode = 'icon') or a menu item ($mode = 'item'). See components/row-actions. --}}
@php
    $variant = $a['variant'] ?? 'secondary';
    $isIcon = $mode === 'icon';
    $class = $isIcon
        ? 'btn btn-icon '.(! empty($a['solid']) ? 'btn-'.$variant : 'btn-soft-'.$variant)
        : 'dropdown-item'.($variant === 'danger' ? ' text-danger' : '');
    $extra = $a['attrs'] ?? [];
    if (! empty($a['modal'])) {
        $extra = ['data-bs-toggle' => 'modal', 'data-bs-target' => $a['modal']] + $extra;
    }
    $attr = fn (array $list) => collect($list)->map(fn ($v, $k) => $k.'="'.e($v).'"')->join(' ');
    $tip = $isIcon ? 'aria-label="'.e($a['label']).'" data-tip="'.e($a['label']).'"' : '';
@endphp
@if (! ($a['enabled'] ?? true))
    {{-- Not possible for this row: greyed out, not clickable; the wrapper carries the tooltip (disabled buttons get no hover events). --}}
    @php $why = $a['label'].' – '.($a['reason'] ?? 'not available'); @endphp
    @if ($isIcon)
        <span class="ra-disabled" tabindex="0" data-tip="{{ $why }}" aria-label="{{ $why }}" role="img">
            <button type="button" class="btn btn-icon" disabled aria-hidden="true" tabindex="-1"><i class="bi {{ $a['icon'] }}"></i></button>
        </span>
    @else
        <button type="button" class="dropdown-item" disabled title="{{ $a['reason'] ?? '' }}"><i class="bi {{ $a['icon'] }} me-2" aria-hidden="true"></i>{{ $a['label'] }}</button>
    @endif
@elseif (! empty($a['href']))
    <a href="{{ $a['href'] }}" class="{{ $class }}" {!! $tip !!} @if (! empty($a['target'])) target="{{ $a['target'] }}" @endif>
        <i class="bi {{ $a['icon'] }}{{ $isIcon ? '' : ' me-2' }}" aria-hidden="true"></i>@unless ($isIcon){{ $a['label'] }}@endunless
    </a>
@elseif (! empty($a['form']))
    <form method="POST" action="{{ $a['form'] }}" {!! $attr($a['confirm'] ?? []) !!}>
        @csrf
        @if (($a['method'] ?? 'POST') !== 'POST') @method($a['method']) @endif
        @foreach ($a['fields'] ?? [] as $name => $value)
            <input type="hidden" name="{{ $name }}" value="{{ $value }}">
        @endforeach
        <button class="{{ $class }}" {!! $tip !!}>
            <i class="bi {{ $a['icon'] }}{{ $isIcon ? '' : ' me-2' }}" aria-hidden="true"></i>@unless ($isIcon){{ $a['label'] }}@endunless
        </button>
    </form>
@else
    <button type="button" class="{{ $class }}" {!! $tip !!} {!! $attr($extra) !!}>
        <i class="bi {{ $a['icon'] }}{{ $isIcon ? '' : ' me-2' }}" aria-hidden="true"></i>@unless ($isIcon){{ $a['label'] }}@endunless
    </button>
@endif
