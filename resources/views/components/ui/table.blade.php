@props([
    'striped' => false,
    'hoverable' => true,
])

<div {{ $attributes->merge(['class' => 'ds-card overflow-hidden [&:hover]:transform-none [&:hover]:shadow-[var(--shadow-card)]']) }}>
    <div class="overflow-x-auto ds-scrollbar">
        <table @class([
            'min-w-full divide-y divide-border/80 text-sm dark:divide-slate-800',
        ])>
            @isset($head)
                <thead class="bg-slate-50/80 dark:bg-slate-900/60">
                    {{ $head }}
                </thead>
            @endisset

            <tbody @class([
                'divide-y divide-border/80 bg-white dark:divide-slate-800 dark:bg-slate-950',
                ' [&>tr:nth-child(even)]:bg-slate-50/60 dark:[&>tr:nth-child(even)]:bg-slate-900/30' => $striped,
                '[&>tr]:transition [&>tr:hover]:bg-primary/[0.03] dark:[&>tr:hover]:bg-primary/10' => $hoverable,
            ])>
                @php
                    // Prefer named slot:body (dipakai di Master Data), fallback ke default slot.
                    $bodyContent = isset($body) ? $body : $slot;
                @endphp
                @if (trim((string) $bodyContent) !== '')
                    {{ $bodyContent }}
                @else
                    @isset($empty)
                        <tr>
                            <td colspan="100" class="px-5 py-12">
                                {{ $empty }}
                            </td>
                        </tr>
                    @endisset
                @endif
            </tbody>
        </table>
    </div>
</div>
