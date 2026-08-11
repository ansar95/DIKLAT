@props([
    'label' => null,
    'name' => null,
    'value' => '1',
    'checked' => false,
    'hint' => null,
    'error' => null,
    'disabled' => false,
])

@php
    $inputId = $name ? $name . '-' . $value : 'checkbox-' . uniqid();
@endphp

<div {{ $attributes->only('class')->merge(['class' => 'w-full']) }}>
    <label for="{{ $inputId }}" class="flex cursor-pointer items-start gap-3">
        <input
            type="checkbox"
            id="{{ $inputId }}"
            @if ($name) name="{{ $name }}" @endif
            value="{{ $value }}"
            @checked($checked)
            @if ($disabled) disabled @endif
            {{ $attributes->except('class')->merge([
                'class' => 'ds-focus mt-0.5 h-4 w-4 rounded border-border text-primary focus:ring-primary/30 dark:border-slate-600 dark:bg-slate-900',
            ]) }}
        />

        <span class="min-w-0 flex-1">
            @if ($label)
                <span class="block text-sm font-medium text-text-primary dark:text-slate-100">{{ $label }}</span>
            @endif

            @if ($hint)
                <span class="mt-0.5 block text-xs text-text-secondary">{{ $hint }}</span>
            @endif
        </span>
    </label>

    @if ($error)
        <p class="ds-error ml-7">{{ $error }}</p>
    @endif
</div>
