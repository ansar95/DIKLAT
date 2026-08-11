@props([
    'action' => null,
    'method' => 'POST',
    'wireSubmit' => null,
])

@php
    $isGet = strtoupper($method) === 'GET';
    $needsMethodSpoof = ! in_array(strtoupper($method), ['GET', 'POST']);
@endphp

<form
    @if ($action) action="{{ $action }}" @endif
    method="{{ $isGet ? 'GET' : 'POST' }}"
    @if ($wireSubmit) wire:submit="{{ $wireSubmit }}" @endif
    {{ $attributes->merge(['class' => 'space-y-5']) }}
>
    @csrf

    @if ($needsMethodSpoof)
        @method($method)
    @endif

    {{ $slot }}
</form>
