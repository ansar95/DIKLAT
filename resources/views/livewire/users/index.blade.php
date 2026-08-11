<div>
    <x-layout.page-header :title="$title" :description="$description" :breadcrumbs="[['label' => 'Manajemen Pengguna'], ['label' => 'Pengguna']]" />

    <x-ui.card :padding="false">
        <div class="space-y-4 p-5">
            <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
                <div class="flex flex-1 flex-col gap-3 sm:flex-row">
                    <x-ui.search-box class="flex-1" placeholder="Cari pengguna..." wire:model.live.debounce.300ms="search" />
                    <x-ui.select name="status_filter" class="sm:w-48" wire:model.live="status">
                        <option value="">Semua Status</option>
                        <option value="active">Aktif</option>
                        <option value="inactive">Nonaktif</option>
                    </x-ui.select>
                    <x-ui.select name="role_filter" class="sm:w-52" wire:model.live="role_id">
                        <option value="">Semua Role</option>
                        @foreach ($roles as $role)
                            <option value="{{ $role->id }}">{{ $role->label ?? $role->name }}</option>
                        @endforeach
                    </x-ui.select>
                </div>
                @can('create', App\Models\User::class)
                    <x-ui.button wire:click="openCreate" icon="heroicon-o-plus">Tambah Pengguna</x-ui.button>
                @endcan
            </div>
        </div>

        <div wire:loading.flex wire:target="search,status,role_id,sortBy,delete,save,toggleActive" class="flex-col">
            @include('livewire.master-data.partials.table-skeleton')
        </div>
        <div wire:loading.remove wire:target="search,status,role_id,sortBy,delete,save,toggleActive">
            @if ($records->total() === 0)
                <x-ui.empty-state title="Belum ada pengguna" description="Tambahkan akun petugas baru." icon="heroicon-o-user-group">
                    @can('create', App\Models\User::class)
                        <x-slot:actions><x-ui.button size="sm" icon="heroicon-o-plus" wire:click="openCreate">Tambah Pengguna</x-ui.button></x-slot:actions>
                    @endcan
                </x-ui.empty-state>
            @else
                <x-ui.table>
                    <x-slot:head>
                        <tr>
                            <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">Pengguna</th>
                            <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">Username</th>
                            <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">Email</th>
                            <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">Telepon</th>
                            <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">Role</th>
                            <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">Status</th>
                            <th class="px-5 py-3 text-right text-xs font-semibold uppercase tracking-wide text-text-secondary">Aksi</th>
                        </tr>
                    </x-slot:head>
                    <x-slot:body>
                        @foreach ($records as $record)
                            <tr wire:key="user-{{ $record->id }}" class="border-t border-border dark:border-slate-800">
                                <td class="px-5 py-3">
                                    <div class="flex items-center gap-3">
                                        <x-ui.avatar :name="$record->name" :src="$record->avatarUrl()" size="sm" />
                                        <span class="text-sm font-medium">{{ $record->name }}</span>
                                    </div>
                                </td>
                                <td class="px-5 py-3 text-sm">{{ $record->username }}</td>
                                <td class="px-5 py-3 text-sm">{{ $record->email }}</td>
                                <td class="px-5 py-3 text-sm">{{ $record->phone ?? '—' }}</td>
                                <td class="px-5 py-3">
                                    <div class="flex flex-wrap gap-1">
                                        @forelse ($record->roles as $role)
                                            <x-ui.badge :style="'background-color: '.($role->color ?? '#6E0323').'20; color: '.($role->color ?? '#6E0323')">
                                                {{ $role->label ?? $role->name }}
                                            </x-ui.badge>
                                        @empty
                                            <span class="text-xs text-text-secondary">—</span>
                                        @endforelse
                                    </div>
                                </td>
                                <td class="px-5 py-3">@include('livewire.master-data.partials.status-badge', ['active' => $record->is_active])</td>
                                <td class="px-5 py-3 text-right">
                                    <div class="flex items-center justify-end gap-1">
                                        <x-ui.icon-button icon="heroicon-o-eye" label="Detail" variant="ghost" size="sm" wire:click="openDetail('{{ $record->id }}')" />
                                        @can('update', $record)
                                            <x-ui.icon-button icon="heroicon-o-pencil-square" label="Edit" variant="ghost" size="sm" wire:click="openEdit('{{ $record->id }}')" />
                                        @endcan
                                        @can('update', $record)
                                            <x-ui.icon-button icon="heroicon-o-arrow-path" label="Toggle Status" variant="ghost" size="sm" wire:click="toggleActive('{{ $record->id }}')" />
                                        @endcan
                                        @can('resetPassword', $record)
                                            <x-ui.icon-button icon="heroicon-o-key" label="Reset Password" variant="ghost" size="sm" wire:click="openResetPassword('{{ $record->id }}')" />
                                        @endcan
                                        @can('delete', $record)
                                            <x-ui.icon-button icon="heroicon-o-trash" label="Hapus" variant="ghost" size="sm" wire:click="confirmDelete('{{ $record->id }}')" />
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </x-slot:body>
                </x-ui.table>
                @if ($records->hasPages())
                    <div class="border-t border-border px-5 py-4 dark:border-slate-800">{{ $records->links() }}</div>
                @endif
            @endif
        </div>
    </x-ui.card>

    <x-master-data.form-drawer :title="$editingId ? 'Edit Pengguna' : 'Tambah Pengguna'" width="36rem">
        <div class="space-y-4">
            <x-ui.file-upload label="Avatar" wire:model="avatar" :error="$errors->first('avatar')" />
            @if ($editingId)
                <x-ui.checkbox label="Hapus avatar saat ini" wire:model="remove_avatar" />
            @endif
            <x-ui.input label="Nama" wire:model="name" required :error="$errors->first('name')" />
            <x-ui.input label="Username" wire:model="username" required :error="$errors->first('username')" />
            <x-ui.input label="Email" type="email" wire:model="email" required :error="$errors->first('email')" />
            <x-ui.input label="Nomor HP" wire:model="phone" :error="$errors->first('phone')" />
            @if (! $editingId)
                <x-ui.input label="Password" type="password" wire:model="password" required :error="$errors->first('password')" />
                <x-ui.input label="Konfirmasi Password" type="password" wire:model="password_confirmation" required />
            @endif
            <x-ui.input label="Unit Kerja" wire:model="work_unit" :error="$errors->first('work_unit')" />
            <x-ui.input label="Jabatan" wire:model="position" :error="$errors->first('position')" />
            <x-ui.toggle label="Status Aktif" wire:model="is_active" :checked="$is_active" />
            <x-ui.toggle label="Notifikasi Email" wire:model="email_notifications" :checked="$email_notifications" />
            <div>
                <p class="mb-2 text-sm font-medium text-text-primary dark:text-white">Role</p>
                <div class="max-h-48 space-y-2 overflow-y-auto rounded-lg border border-border p-3 dark:border-slate-800">
                    @foreach ($roles as $role)
                        <x-ui.checkbox
                            :label="$role->label ?? $role->name"
                            wire:model="role_ids"
                            :value="$role->id"
                        />
                    @endforeach
                </div>
                @error('role_ids')<p class="mt-1 text-xs text-danger">{{ $message }}</p>@enderror
            </div>
        </div>
    </x-master-data.form-drawer>

    <x-master-data.detail-drawer title="Detail Pengguna">
        @if ($detail)
            <div class="space-y-4">
                <div class="flex items-center gap-4">
                    <x-ui.avatar :name="$detail->name" :src="$detail->avatarUrl()" size="lg" />
                    <div>
                        <p class="font-semibold">{{ $detail->name }}</p>
                        <p class="text-sm text-text-secondary">{{ $detail->username }} · {{ $detail->email }}</p>
                    </div>
                </div>
                <dl class="space-y-3 text-sm">
                    <div><dt class="text-text-secondary">Telepon</dt><dd class="mt-1">{{ $detail->phone ?? '—' }}</dd></div>
                    <div><dt class="text-text-secondary">Unit Kerja</dt><dd class="mt-1">{{ $detail->work_unit ?? '—' }}</dd></div>
                    <div><dt class="text-text-secondary">Jabatan</dt><dd class="mt-1">{{ $detail->position ?? '—' }}</dd></div>
                    <div>
                        <dt class="text-text-secondary">Role</dt>
                        <dd class="mt-1 flex flex-wrap gap-1">
                            @foreach ($detail->roles as $role)
                                <x-ui.badge>{{ $role->label ?? $role->name }}</x-ui.badge>
                            @endforeach
                        </dd>
                    </div>
                </dl>
            </div>
        @endif
    </x-master-data.detail-drawer>

    @include('livewire.master-data.partials.delete-modal', ['title' => 'Hapus Pengguna'])

    <div x-data="{ open: @entangle('showResetPassword') }" x-cloak>
        <template x-teleport="body">
            <div x-show="open" class="fixed inset-0 z-[var(--ds-z-modal)] flex items-end justify-center p-4 sm:items-center" role="dialog" aria-modal="true" @keydown.escape.window="open = false; $wire.closeResetPassword()">
                <div class="ds-overlay" @click="open = false; $wire.closeResetPassword()"></div>
                <div x-show="open" @click.stop class="relative z-10 w-full max-w-md">
                    <div class="ds-card overflow-hidden shadow-elevated">
                        <div class="border-b border-border/80 px-5 py-4 dark:border-slate-800">
                            <h2 class="text-lg font-semibold text-text-primary dark:text-white">Reset Password</h2>
                        </div>
                        <div class="space-y-4 px-5 py-4">
                            <x-ui.checkbox label="Generate password otomatis" wire:model.live="autoGeneratePassword" />
                            @unless ($autoGeneratePassword)
                                <x-ui.input label="Password Baru" type="password" wire:model="newPassword" :error="$errors->first('newPassword')" />
                            @endunless
                        </div>
                        <div class="flex items-center justify-end gap-2 border-t border-border/80 px-5 py-4 dark:border-slate-800">
                            <x-ui.button variant="ghost" wire:click="closeResetPassword">Batal</x-ui.button>
                            <x-ui.button wire:click="submitResetPassword" wire:loading.attr="disabled">Reset Password</x-ui.button>
                        </div>
                    </div>
                </div>
            </div>
        </template>
    </div>
</div>
