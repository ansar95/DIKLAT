@props([
    'label' => null,
    'name' => null,
    'type' => 'text',
    'value' => null,
    'placeholder' => null,
    'hint' => null,
    'error' => null,
    'required' => false,
    'disabled' => false,
    'size' => 'md',
])

@php
    $inputId = $attributes->get('id') ?? ($name ?: 'input-' . uniqid());

    $sizeClasses = [
        'sm' => 'ds-input-sm',
        'md' => '',
        'lg' => 'ds-input-lg',
    ];

    $inputClasses = implode(' ', array_filter([
        'ds-input dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100',
        $sizeClasses[$size] ?? '',
        $error ? 'ds-input-error' : '',
    ]));
@endphp

<div {{ $attributes->only('class')->merge(['class' => 'w-full']) }}>
    @if ($label)
        <label for="{{ $inputId }}" class="ds-label">
            {{ $label }}
            @if ($required)
                <span class="text-danger">*</span>
            @endif
        </label>
    @endif

    <input
        id="{{ $inputId }}"
        @if ($name) name="{{ $name }}" @endif
        type="{{ $type }}"
        @if (! is_null($value)) value="{{ $value }}" @endif
        @if ($placeholder) placeholder="{{ $placeholder }}" @endif
        @if ($required) required @endif
        @if ($disabled) disabled @endif
        @if ($error) aria-invalid="true" aria-describedby="{{ $inputId }}-error" @endif
        {{ $attributes->except('class')->merge(['class' => $inputClasses]) }}
    />

    @if ($hint && ! $error)
        <p class="ds-help">{{ $hint }}</p>
    @endif

    @if ($error)
        <p class="ds-error" id="{{ $inputId }}-error">{{ $error }}</p>
    @endif
</div>
