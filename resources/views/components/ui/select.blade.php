@props([
    'label' => null,
    'name' => null,
    'hint' => null,
    'error' => null,
    'required' => false,
    'disabled' => false,
    'placeholder' => null,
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
        <select
            @if ($name) id="{{ $name }}" name="{{ $name }}" @endif
            @if ($required) required @endif
            @if ($disabled) disabled @endif
            {{ $attributes->except('class')->merge([
                'class' => 'ds-input appearance-none pr-10 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100 ' . ($error ? 'ds-input-error' : ''),
                'aria-invalid' => $error ? 'true' : 'false',
            ]) }}
        >
            @if ($placeholder)
                <option value="" disabled selected>{{ $placeholder }}</option>
            @endif
            {{ $slot }}
        </select>

        <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-3 text-text-secondary">
            <x-heroicon-o-chevron-down class="h-4 w-4" />
        </div>
    </div>

    @if ($hint && ! $error)
        <p class="ds-help">{{ $hint }}</p>
    @endif

    @if ($error)
        <p class="ds-error">{{ $error }}</p>
    @endif
</div>
