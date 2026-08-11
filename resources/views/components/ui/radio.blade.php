@props([
    'label' => null,
    'name' => null,
    'value' => '',
    'checked' => false,
    'error' => null,
    'disabled' => false,
])

@php
    $inputId = $name ? $name . '-' . ($value ?: 'default') : 'radio-' . uniqid();
@endphp

<div {{ $attributes->only('class')->merge(['class' => 'w-full']) }}>
    <label for="{{ $inputId }}" class="flex cursor-pointer items-center gap-3">
        <input
            type="radio"
            id="{{ $inputId }}"
            @if ($name) name="{{ $name }}" @endif
            value="{{ $value }}"
            @checked($checked)
            @if ($disabled) disabled @endif
            {{ $attributes->except('class')->merge([
                'class' => 'ds-focus h-4 w-4 border-border text-primary focus:ring-primary/30 dark:border-slate-600 dark:bg-slate-900',
            ]) }}
        />

        @if ($label)
            <span class="text-sm font-medium text-text-primary dark:text-slate-100">{{ $label }}</span>
        @endif
    </label>

    @if ($error)
        <p class="ds-error ml-7">{{ $error }}</p>
    @endif
</div>
