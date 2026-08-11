@props([
    'steps' => [],
    'current' => 1,
])

@php
    $totalSteps = count($steps);
    $currentStep = max(1, min((int) $current, max(1, $totalSteps)));
@endphp

<nav
    aria-label="Langkah wizard"
    {{ $attributes->merge(['class' => 'w-full']) }}
>
    <ol class="flex items-center">
        @foreach ($steps as $index => $step)
            @php
                $stepNumber = $index + 1;
                $isCompleted = $stepNumber < $currentStep;
                $isCurrent = $stepNumber === $currentStep;
                $isUpcoming = $stepNumber > $currentStep;
            @endphp

            <li @class(['flex items-center', 'flex-1' => ! $loop->last])>
                <div class="flex items-center gap-3">
                    <span @class([
                        'flex h-8 w-8 shrink-0 items-center justify-center rounded-full text-xs font-bold transition',
                        'bg-primary text-white shadow-soft' => $isCurrent,
                        'bg-success text-white' => $isCompleted,
                        'border border-border bg-white text-text-secondary dark:border-slate-700 dark:bg-slate-900' => $isUpcoming,
                    ])>
                        @if ($isCompleted)
                            <x-heroicon-o-check class="h-4 w-4" />
                        @else
                            {{ $stepNumber }}
                        @endif
                    </span>

                    <span @class([
                        'hidden text-sm font-medium sm:block',
                        'text-primary' => $isCurrent,
                        'text-text-primary dark:text-white' => $isCompleted,
                        'text-text-secondary' => $isUpcoming,
                    ])>
                        {{ is_array($step) ? ($step['label'] ?? $step) : $step }}
                    </span>
                </div>

                @if (! $loop->last)
                    <div @class([
                        'mx-3 hidden h-0.5 flex-1 sm:block',
                        $isCompleted ? 'bg-success/60' : 'bg-border dark:bg-slate-700',
                    ])></div>
                @endif
            </li>
        @endforeach
    </ol>
</nav>
