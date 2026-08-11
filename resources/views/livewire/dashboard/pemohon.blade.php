<div>
    <x-layout.page-header
        :title="$title"
        :description="$description"
        :breadcrumbs="[['label' => 'Dashboard']]"
    >
        <x-slot:actions>
            <x-ui.button variant="primary" icon="heroicon-o-plus" :href="route('applications.create')" class="print:hidden">
                Buat Pengajuan
            </x-ui.button>
        </x-slot:actions>
    </x-layout.page-header>

    <div class="space-y-6">
        <div class="rounded-[var(--radius-xl)] border border-primary/15 bg-gradient-to-br from-primary/10 via-white to-secondary/10 p-6 dark:from-primary/20 dark:via-slate-950 dark:to-secondary/10">
            <p class="text-sm font-medium text-text-secondary">Ringkasan pengajuan Anda</p>
            <div class="mt-2 flex flex-wrap items-end justify-between gap-4">
                <div>
                    <p class="text-4xl font-bold tracking-tight text-primary">{{ number_format($total) }}</p>
                    <p class="mt-1 text-sm text-text-secondary">Total pengajuan yang Anda buat</p>
                </div>
                <a href="{{ route('applications.index') }}" wire:navigate class="text-sm font-semibold text-primary hover:underline">
                    Lihat semua pengajuan →
                </a>
            </div>
        </div>

        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            @foreach ($stats as $stat)
                <x-ui.statistic-card
                    :label="$stat['label']"
                    :value="number_format($stat['value'])"
                    :icon="$stat['icon']"
                    :tone="$stat['tone']"
                    :href="$stat['href']"
                />
            @endforeach
        </div>

        <div>
            <h2 class="mb-3 text-sm font-semibold uppercase tracking-wide text-text-secondary">Status Pengajuan Saat Ini</h2>
            <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
                @foreach ($statusItems as $item)
                    <a
                        href="{{ $item['href'] }}"
                        wire:navigate
                        class="rounded-[var(--radius-lg)] border border-border bg-white p-4 transition hover:border-primary/40 hover:bg-primary/5 dark:border-slate-800 dark:bg-slate-950 dark:hover:bg-slate-900"
                    >
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="text-sm font-semibold text-text-primary dark:text-white">{{ $item['label'] }}</p>
                                <p class="mt-1 text-xs text-text-secondary">{{ $item['hint'] }}</p>
                            </div>
                            <x-ui.badge :variant="$item['tone'] === 'secondary' ? 'info' : $item['tone']">
                                {{ number_format($item['value']) }}
                            </x-ui.badge>
                        </div>
                    </a>
                @endforeach
            </div>
        </div>

        <div class="grid gap-6 xl:grid-cols-12">
            <div class="xl:col-span-4">
                <x-ui.card title="Aksi Cepat" subtitle="Layanan yang sering Anda butuhkan">
                    <div class="space-y-3">
                        @foreach ($quickActions as $action)
                            <a
                                href="{{ $action['href'] }}"
                                wire:navigate
                                class="flex items-start gap-3 rounded-[var(--radius-lg)] border border-border p-3 transition hover:border-primary/40 hover:bg-primary/5 dark:border-slate-800"
                            >
                                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-primary/10 text-primary">
                                    <x-dynamic-component :component="$action['icon']" class="h-5 w-5" />
                                </div>
                                <div class="min-w-0">
                                    <p class="text-sm font-semibold">{{ $action['label'] }}</p>
                                    <p class="mt-0.5 text-xs text-text-secondary">{{ $action['description'] }}</p>
                                </div>
                            </a>
                        @endforeach
                    </div>
                </x-ui.card>

                @if (count($alerts))
                    <x-ui.card class="mt-6" title="Perlu Perhatian" subtitle="Tindak lanjut untuk pengajuan Anda">
                        <ul class="space-y-2">
                            @foreach ($alerts as $alert)
                                <li>
                                    <a href="{{ $alert['href'] }}" wire:navigate class="flex items-center justify-between rounded-[var(--radius-md)] bg-amber-50 px-3 py-2 text-sm text-amber-900 hover:bg-amber-100 dark:bg-amber-950/40 dark:text-amber-100">
                                        <span>{{ $alert['label'] }}</span>
                                        <x-ui.badge variant="warning">{{ $alert['value'] }}</x-ui.badge>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </x-ui.card>
                @endif

                <x-ui.card class="mt-6" title="Notifikasi" subtitle="Pemberitahuan terkait akun Anda">
                    <div class="mb-4 flex items-center justify-between">
                        <x-ui.badge variant="primary">{{ $unreadNotifications }} belum dibaca</x-ui.badge>
                        @if ($unreadNotifications > 0)
                            <button type="button" class="text-xs font-medium text-primary hover:underline" wire:click="markAllNotificationsRead">
                                Tandai semua dibaca
                            </button>
                        @endif
                    </div>
                    <div class="max-h-64 space-y-2 overflow-y-auto ds-scrollbar">
                        @forelse ($notifications as $notification)
                            @php $data = $notification->data ?? []; @endphp
                            <button
                                type="button"
                                wire:click="markNotificationRead('{{ $notification->id }}')"
                                class="flex w-full gap-3 rounded-[var(--radius-md)] border border-border px-3 py-2 text-left text-sm transition hover:bg-slate-50 dark:border-slate-800 dark:hover:bg-slate-900 {{ $notification->read_at ? 'opacity-60' : '' }}"
                            >
                                <span class="mt-1 h-2 w-2 shrink-0 rounded-full {{ $notification->read_at ? 'bg-slate-300' : 'bg-secondary' }}"></span>
                                <span class="min-w-0 flex-1">
                                    <span class="block font-medium">{{ $data['title'] ?? 'Notifikasi' }}</span>
                                    <span class="block text-xs text-text-secondary">{{ $data['message'] ?? '' }}</span>
                                    <span class="mt-1 block text-[11px] text-text-secondary">{{ $notification->created_at?->diffForHumans() }}</span>
                                </span>
                            </button>
                        @empty
                            <x-ui.empty-state title="Belum ada notifikasi" description="Notifikasi terkait pengajuan akan muncul di sini." icon="heroicon-o-bell" />
                        @endforelse
                    </div>
                </x-ui.card>
            </div>

            <div class="xl:col-span-8">
                <x-ui.card title="Pengajuan Terbaru Saya" subtitle="Posisi proses masing-masing pengajuan">
                    <x-ui.table>
                        <x-slot:head>
                            <tr>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">Nomor</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">Judul</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">Jenis</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">Status Saat Ini</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">Diperbarui</th>
                            </tr>
                        </x-slot:head>
                        @forelse ($recentApplications as $record)
                            <tr class="border-t border-border dark:border-slate-800" wire:key="pemohon-app-{{ $record->id }}">
                                <td class="px-4 py-3">
                                    <a href="{{ route('applications.show', $record) }}" class="text-sm font-semibold text-primary hover:underline" wire:navigate>
                                        {{ $record->displayNumber() }}
                                    </a>
                                </td>
                                <td class="px-4 py-3 text-sm">{{ $record->title }}</td>
                                <td class="px-4 py-3 text-sm">{{ $record->service?->name }}</td>
                                <td class="px-4 py-3">
                                    <x-ui.badge :variant="$record->status?->color() ?? 'gray'">{{ $record->status?->label() }}</x-ui.badge>
                                </td>
                                <td class="px-4 py-3 text-sm text-text-secondary">{{ $record->updated_at?->format('d/m/Y H:i') }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-4 py-8">
                                    <x-ui.empty-state
                                        title="Belum ada pengajuan"
                                        description="Mulai dengan membuat pengajuan izin penelitian atau pengambilan data."
                                        icon="heroicon-o-document-plus"
                                    >
                                        <x-slot:actions>
                                            <x-ui.button variant="primary" :href="route('applications.create')">Buat Pengajuan</x-ui.button>
                                        </x-slot:actions>
                                    </x-ui.empty-state>
                                </td>
                            </tr>
                        @endforelse
                    </x-ui.table>
                </x-ui.card>
            </div>
        </div>
    </div>
</div>
