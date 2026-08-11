@props([
    'label' => null,
    'name' => null,
    'value' => null,
    'placeholder' => null,
    'hint' => null,
    'error' => null,
    'required' => false,
    'disabled' => false,
    'rows' => 4,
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

    <textarea
        @if ($name) id="{{ $name }}" name="{{ $name }}" @endif
        rows="{{ $rows }}"
        @if ($placeholder) placeholder="{{ $placeholder }}" @endif
        @if ($required) required @endif
        @if ($disabled) disabled @endif
        {{ $attributes->except('class')->merge([
            'class' => 'ds-input min-h-[6rem] resize-y dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100 ' . ($error ? 'border-danger ring-2 ring-danger/15' : ''),
        ]) }}
    >{{ $value ?? $slot }}</textarea>

    @if ($hint && ! $error)
        <p class="ds-help">{{ $hint }}</p>
    @endif

    @if ($error)
        <p class="ds-error">{{ $error }}</p>
    @endif
</div>
