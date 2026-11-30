{{-- Hidden fields that let a modal form re-open with its action after a validation error. --}}
@props(['id', 'action', 'method' => 'POST', 'title' => null])
@php
    $isOld = old('_modal') === $id;
    $currentAction = $isOld ? old('_modal_action', $action) : $action;
    $currentMethod = $isOld ? old('_modal_method', $method) : $method;
@endphp
@csrf
<input type="hidden" name="_modal" value="{{ $id }}">
<input type="hidden" name="_modal_action" value="{{ $currentAction }}">
<input type="hidden" name="_modal_method" value="{{ $currentMethod }}">
<input type="hidden" name="_method" value="{{ $currentMethod }}">
@if ($title)
    <input type="hidden" name="_modal_title" value="{{ $isOld ? old('_modal_title', $title) : $title }}">
@endif
