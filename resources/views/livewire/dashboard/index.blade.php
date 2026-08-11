<div>
    <x-layout.page-header
        :title="$title"
        :description="$description"
        :breadcrumbs="[['label' => 'Dashboard']]"
        class="print:mb-4"
    >
        <x-slot:actions>
            <x-ui.button variant="outline" icon="heroicon-o-arrow-path" wire:click="resetFilters" class="print:hidden">Reset Filter</x-ui.button>
            <x-ui.button variant="outline" icon="heroicon-o-printer" onclick="window.print()" class="print:hidden">Cetak</x-ui.button>
            <x-ui.button variant="outline" icon="heroicon-o-arrow-down-tray" wire:click="exportExcel" class="print:hidden">Excel</x-ui.button>
            <x-ui.button variant="outline" icon="heroicon-o-document" wire:click="exportPdf" class="print:hidden">PDF</x-ui.button>
        </x-slot:actions>
    </x-layout.page-header>

    <x-ui.card class="mb-6 print:hidden" title="Filter Dashboard" subtitle="Statistik dan grafik menyesuaikan filter yang dipilih">
        <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-6">
            <x-ui.select label="Periode" wire:model.live="period">
                <option value="today">Hari ini</option>
                <option value="week">Minggu ini</option>
                <option value="month">Bulan ini</option>
                <option value="year">Tahun ini</option>
                <option value="last_30">30 hari terakhir</option>
                <option value="last_12_months">12 bulan terakhir</option>
                <option value="custom">Kustom</option>
            </x-ui.select>
            <x-ui.select label="Jenis Layanan" wire:model.live="type">
                <option value="">Semua jenis</option>
                @foreach ($types as $item)
                    <option value="{{ $item->value }}">{{ $item->label() }}</option>
                @endforeach
            </x-ui.select>
            <x-ui.select label="Status Permohonan" wire:model.live="status">
                <option value="">Semua status</option>
                @foreach ($statuses as $item)
                    <option value="{{ $item->value }}">{{ $item->label() }}</option>
                @endforeach
            </x-ui.select>
            <x-ui.select label="Kampus" wire:model.live="campus_id">
                <option value="">Semua kampus</option>
                @foreach ($campuses as $campus)
                    <option value="{{ $campus->id }}">{{ $campus->name }}</option>
                @endforeach
            </x-ui.select>
            <x-ui.select label="Unit Tujuan" wire:model.live="hospital_unit_id">
                <option value="">Semua unit</option>
                @foreach ($hospitalUnits as $unit)
                    <option value="{{ $unit->id }}">{{ $unit->name }}</option>
                @endforeach
            </x-ui.select>
            @if ($period === 'custom')
                <div class="grid grid-cols-2 gap-2 md:col-span-2 xl:col-span-1 2xl:col-span-1">
                    <x-ui.input label="Mulai" type="date" wire:model.live="period_start" />
                    <x-ui.input label="Selesai" type="date" wire:model.live="period_end" />
                </div>
            @endif
        </div>
    </x-ui.card>

    <div wire:loading.delay class="mb-6 print:hidden">
        <x-ui.skeleton variant="card" :lines="2" />
    </div>

    <div wire:loading.remove.delay class="space-y-6">
        {{-- Widgets --}}
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-6">
            <x-ui.statistic-card label="Permohonan Hari Ini" :value="$widgets['today']" icon="heroicon-o-sun" tone="secondary" />
            <x-ui.statistic-card label="Permohonan Minggu Ini" :value="$widgets['week']" icon="heroicon-o-calendar-days" tone="primary" />
            <x-ui.statistic-card label="Permohonan Bulan Ini" :value="$widgets['month']" icon="heroicon-o-calendar" tone="primary" />
            <x-ui.statistic-card label="Pendapatan Bulan Ini" :value="$widgets['revenue_month_formatted']" icon="heroicon-o-banknotes" tone="success" />
            <x-ui.statistic-card label="Rata-rata SLA" :value="$widgets['avg_sla_label']" icon="heroicon-o-clock" tone="warning" />
            <x-ui.statistic-card label="Total Surat Terbit" :value="$widgets['letters_total']" icon="heroicon-o-envelope-open" tone="secondary" :href="route('approvals.issued')" />
        </div>

        {{-- Stat cards --}}
        <div>
            <h2 class="mb-3 text-sm font-semibold uppercase tracking-wide text-text-secondary">Ringkasan Statistik</h2>
            <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-4">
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
        </div>

        {{-- Quick actions + alerts/notifications --}}
        <div class="grid gap-6 xl:grid-cols-12 print:hidden">
            <div class="xl:col-span-7">
                <x-ui.card title="Quick Action" subtitle="Akses cepat modul operasional">
                    <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                        @foreach ($quickActions as $action)
                            <a
                                href="{{ $action['href'] }}"
                                wire:navigate
                                class="group rounded-[var(--radius-lg)] border border-border p-4 transition hover:border-primary/40 hover:bg-primary/5 dark:border-slate-800"
                            >
                                <div class="mb-3 flex h-10 w-10 items-center justify-center rounded-xl bg-primary/10 text-primary transition group-hover:scale-105">
                                    <x-dynamic-component :component="$action['icon']" class="h-5 w-5" />
                                </div>
                                <p class="text-sm font-semibold">{{ $action['label'] }}</p>
                                <p class="mt-1 text-xs text-text-secondary">{{ $action['description'] }}</p>
                            </a>
                        @endforeach
                    </div>
                </x-ui.card>
            </div>

            <div class="space-y-6 xl:col-span-5">
                <x-ui.card title="Panel Notifikasi" subtitle="Notifikasi sistem dan antrean kerja">
                    <div class="mb-4 flex items-center justify-between">
                        <x-ui.badge variant="primary">{{ $unreadNotifications }} belum dibaca</x-ui.badge>
                        @if ($unreadNotifications > 0)
                            <button type="button" class="text-xs font-medium text-primary hover:underline" wire:click="markAllNotificationsRead">
                                Tandai semua dibaca
                            </button>
                        @endif
                    </div>

                    @if (count($alerts))
                        <ul class="mb-4 space-y-2">
                            @foreach ($alerts as $alert)
                                <li>
                                    <a href="{{ $alert['href'] }}" wire:navigate class="flex items-center justify-between rounded-[var(--radius-md)] bg-primary/5 px-3 py-2 text-sm hover:bg-primary/10">
                                        <span>{{ $alert['label'] }}</span>
                                        <x-ui.badge variant="primary">{{ $alert['value'] }}</x-ui.badge>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    @endif

                    <div class="max-h-72 space-y-2 overflow-y-auto ds-scrollbar">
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
                            <x-ui.empty-state title="Belum ada notifikasi" description="Notifikasi operasional akan muncul di sini." icon="heroicon-o-bell" />
                        @endforelse
                    </div>
                </x-ui.card>
            </div>
        </div>

        {{-- Charts --}}
        <div>
            <h2 class="mb-3 text-sm font-semibold uppercase tracking-wide text-text-secondary">Grafik Interaktif</h2>
            <div class="grid gap-6 xl:grid-cols-2" wire:key="charts-{{ $chartKey }}">
                @foreach ([
                    'per_month' => 'Permohonan per Bulan',
                    'by_service' => 'Jenis Layanan',
                    'by_campus' => 'Berdasarkan Kampus',
                    'by_study_program' => 'Program Studi',
                    'by_hospital_unit' => 'Unit / Instalasi Tujuan',
                    'by_status' => 'Status Permohonan',
                    'revenue' => 'Pendapatan Tarif per Bulan',
                ] as $key => $title)
                    <x-ui.chart-container :title="$title" height="280px">
                        @if (($charts[$key]['empty'] ?? false) || empty($charts[$key]['labels'] ?? []))
                            <x-ui.empty-state title="Tidak ada data" description="Sesuaikan filter untuk menampilkan grafik." icon="heroicon-o-chart-bar" />
                        @else
                            <div
                                class="w-full"
                                style="height: 240px;"
                                x-data="diklatChart(@js([
                                    'type' => $charts[$key]['type'],
                                    'labels' => $charts[$key]['labels'],
                                    'datasets' => $charts[$key]['datasets'],
                                ]))"
                                x-init="init()"
                                wire:ignore
                            >
                                <canvas x-ref="canvas"></canvas>
                            </div>
                        @endif
                    </x-ui.chart-container>
                @endforeach

                <x-ui.chart-container title="Rata-rata Waktu Penyelesaian (SLA)" height="280px">
                    <div class="flex h-full flex-col items-center justify-center">
                        <p class="text-4xl font-bold text-primary">{{ $widgets['avg_sla_label'] }}</p>
                        <p class="mt-2 text-sm text-text-secondary">Rata-rata hari dari pengajuan hingga surat terbit</p>
                        @if (($charts['sla']['value'] ?? 0) > 0)
                            <div class="mt-6 w-full max-w-md" x-data="diklatChart(@js([
                                'type' => 'bar',
                                'labels' => $charts['sla']['labels'],
                                'datasets' => $charts['sla']['datasets'],
                            ]))" x-init="init()" wire:ignore>
                                <div class="h-40"><canvas x-ref="canvas"></canvas></div>
                            </div>
                        @endif
                    </div>
                </x-ui.chart-container>
            </div>
        </div>

        {{-- Activity + recent applications --}}
        <div class="grid gap-6 xl:grid-cols-12">
            <div class="xl:col-span-5">
                <x-ui.card title="Aktivitas Terbaru" subtitle="Timeline operasional sistem">
                    @if (count($activities))
                        <ul class="space-y-4">
                            @foreach ($activities as $activity)
                                <li class="border-b border-border pb-3 last:border-0 last:pb-0 dark:border-slate-800">
                                    <div class="flex items-start justify-between gap-3">
                                        <div class="min-w-0">
                                            <p class="text-sm font-semibold">{{ $activity['title'] }}</p>
                                            <p class="text-xs text-text-secondary">{{ $activity['description'] }}</p>
                                            <p class="mt-1 text-[11px] text-text-secondary">
                                                {{ $activity['user'] }} · {{ $activity['registration'] ?? '-' }}
                                            </p>
                                        </div>
                                        <div class="shrink-0 text-right">
                                            <p class="text-[11px] text-text-secondary">{{ $activity['time'] }}</p>
                                            @if (! empty($activity['url']))
                                                <a href="{{ $activity['url'] }}" class="text-xs font-medium text-primary hover:underline" wire:navigate>Detail</a>
                                            @endif
                                        </div>
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    @else
                        <x-ui.empty-state title="Belum ada aktivitas" description="Aktivitas operasional akan tampil di sini." icon="heroicon-o-bolt" />
                    @endif
                </x-ui.card>
            </div>

            <div class="xl:col-span-7">
                <x-ui.card title="Permohonan Terbaru" subtitle="10 data terbaru sesuai filter">
                    <x-ui.table>
                        <x-slot:head>
                            <tr>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">Nomor Registrasi</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">Nama Pemohon</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">Jenis Layanan</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">Status</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">Tanggal</th>
                            </tr>
                        </x-slot:head>
                        @forelse ($recentApplications as $record)
                            <tr class="border-t border-border dark:border-slate-800" wire:key="dash-app-{{ $record->id }}">
                                <td class="px-4 py-3">
                                    <a href="{{ route('applications.show', $record) }}" class="text-sm font-semibold text-primary hover:underline" wire:navigate>
                                        {{ $record->displayNumber() }}
                                    </a>
                                </td>
                                <td class="px-4 py-3 text-sm">{{ $record->applicant?->full_name }}</td>
                                <td class="px-4 py-3 text-sm">{{ $record->service?->name }}</td>
                                <td class="px-4 py-3">
                                    <x-ui.badge :variant="$record->status?->color() ?? 'gray'">{{ $record->status?->label() }}</x-ui.badge>
                                </td>
                                <td class="px-4 py-3 text-sm text-text-secondary">{{ $record->created_at?->format('d/m/Y H:i') }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-4 py-8">
                                    <x-ui.empty-state title="Belum ada permohonan" description="Data permohonan terbaru akan muncul di sini." icon="heroicon-o-document-text" />
                                </td>
                            </tr>
                        @endforelse
                    </x-ui.table>
                </x-ui.card>
            </div>
        </div>
    </div>
</div>
