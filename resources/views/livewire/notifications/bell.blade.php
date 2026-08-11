<div>
    <x-ui.notification-panel :count="$unreadCount">
        <div class="flex items-center justify-between border-b border-border px-4 py-2 dark:border-slate-800">
            <p class="text-xs text-text-secondary">{{ $unreadCount }} belum dibaca</p>
            @if ($unreadCount > 0)
                <button type="button" class="text-xs font-medium text-primary hover:underline" wire:click="markAllRead">
                    Tandai semua dibaca
                </button>
            @endif
        </div>

        @forelse ($notifications as $notification)
            @php
                $data = $notification->data ?? [];
            @endphp
            <button
                type="button"
                wire:click="markAsRead('{{ $notification->id }}')"
                class="flex w-full gap-3 border-b border-border/70 px-4 py-3 text-left transition hover:bg-slate-50 dark:border-slate-800 dark:hover:bg-slate-900 {{ $notification->read_at ? 'opacity-70' : '' }}"
            >
                <span @class([
                    'mt-1 h-2.5 w-2.5 shrink-0 rounded-full',
                    'bg-primary' => ! $notification->read_at,
                    'bg-slate-300' => $notification->read_at,
                ])></span>
                <span class="min-w-0 flex-1">
                    <span class="block text-sm font-medium text-text-primary dark:text-white">
                        {{ $data['title'] ?? 'Notifikasi' }}
                    </span>
                    <span class="mt-0.5 block text-xs text-text-secondary">
                        {{ $data['message'] ?? '' }}
                    </span>
                    <span class="mt-1 block text-[11px] text-text-secondary">
                        {{ $notification->created_at?->diffForHumans() }}
                    </span>
                </span>
            </button>
        @empty
            <div class="px-4 py-8 text-center text-sm text-text-secondary">
                Tidak ada notifikasi
            </div>
        @endforelse
    </x-ui.notification-panel>
</div>
