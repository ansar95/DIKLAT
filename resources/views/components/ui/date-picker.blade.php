@props([
    'label' => null,
    'name' => null,
    'value' => null,
    'hint' => null,
    'error' => null,
    'required' => false,
    'disabled' => false,
    'min' => null,
    'max' => null,
])

<div {{ $attributes->only('class')->merge(['class' => 'w-full']) }}>
    @if ($label)
        <label for="{{ $name }}" class="ds-label">
            {{ $label }}
            @if ($required)
                <span class="text-danger">*</span>
            @endif
        </label>
    @endif

    <div class="relative">
        <input
            @if ($name) id="{{ $name }}" name="{{ $name }}" @endif
            type="date"
            @if (! is_null($value)) value="{{ $value }}" @endif
            @if ($min) min="{{ $min }}" @endif
            @if ($max) max="{{ $max }}" @endif
            @if ($required) required @endif
            @if ($disabled) disabled @endif
            {{ $attributes->except('class')->merge([
                'class' => 'ds-input dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100 ' . ($error ? 'border-danger ring-2 ring-danger/15' : ''),
            ]) }}
        />

        <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-3 text-text-secondary">
            <x-heroicon-o-calendar-days class="h-4 w-4" />
        </div>
    </div>

    @if ($hint && ! $error)
        <p class="ds-help">{{ $hint }}</p>
    @endif

    @if ($error)
        <p class="ds-error">{{ $error }}</p>
    @endif
</div>
