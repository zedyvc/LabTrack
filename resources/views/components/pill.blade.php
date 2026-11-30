@props(['variant' => 'secondary'])
<span {{ $attributes->merge(['class' => 'pill pill-'.$variant]) }}>{{ $slot }}</span>
