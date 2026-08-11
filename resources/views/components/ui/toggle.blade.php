@props([
    'label' => null,
    'name' => null,
    'checked' => false,
    'hint' => null,
    'error' => null,
    'disabled' => false,
    'description' => null,
])

@php
    $inputId = $name ?: 'toggle-' . uniqid();
@endphp

<div
    x-data="{ on: @js($checked) }"
    {{ $attributes->only('class')->merge(['class' => 'w-full']) }}
>
    <div class="flex items-start justify-between gap-4">
        <div class="min-w-0 flex-1">
            @if ($label)
                <label for="{{ $inputId }}" class="block text-sm font-medium text-text-primary dark:text-slate-100">
                    {{ $label }}
                </label>
            @endif

            @if ($description)
                <p class="mt-0.5 text-xs text-text-secondary">{{ $description }}</p>
            @endif

            @if ($hint && ! $error)
                <p class="mt-1 text-xs text-text-secondary">{{ $hint }}</p>
            @endif
        </div>

        <button
            type="button"
            role="switch"
            :aria-checked="on"
            @if ($label) aria-label="{{ $label }}" @endif
            @if ($disabled) disabled @endif
            @click="if (!$el.disabled) { on = !on; $refs.toggleInput.checked = on; $refs.toggleInput.dispatchEvent(new Event('change', { bubbles: true })) }"
            :class="on ? 'bg-primary' : 'bg-slate-300 dark:bg-slate-600'"
            class="ds-focus relative inline-flex h-6 w-11 shrink-0 cursor-pointer rounded-full border-2 border-transparent transition-colors duration-200 ease-in-out disabled:cursor-not-allowed disabled:opacity-60"
        >
            <span
                aria-hidden="true"
                :class="on ? 'translate-x-5' : 'translate-x-0'"
                class="pointer-events-none inline-block h-5 w-5 transform rounded-full bg-white shadow-soft ring-0 transition duration-200 ease-in-out"
            ></span>
        </button>

        <input
            type="checkbox"
            x-ref="toggleInput"
            id="{{ $inputId }}"
            class="sr-only"
            @if ($name) name="{{ $name }}" @endif
            @checked($checked)
            @disabled($disabled)
            x-init="on = $el.checked"
            @change="on = $el.checked"
            {{ $attributes->except('class') }}
        />
    </div>

    @if ($error)
        <p class="ds-error">{{ $error }}</p>
    @endif
</div>
