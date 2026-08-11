<div>
    <x-layout.page-header :title="$title" :description="$description" :breadcrumbs="[['label' => 'Manajemen Pengguna'], ['label' => 'Hak Akses Role']]" />

    <x-ui.card class="mb-6">
        <div class="max-w-md">
            <x-ui.select label="Pilih Role" wire:model.live="roleId">
                <option value="">— Pilih role —</option>
                @foreach ($roles as $role)
                    @if ($role->name !== 'Super Admin')
                        <option value="{{ $role->id }}">{{ $role->label ?? $role->name }}</option>
                    @endif
                @endforeach
            </x-ui.select>
        </div>
    </x-ui.card>

    @if ($roleId)
        <div class="grid gap-6 lg:grid-cols-[220px_1fr]">
            <x-ui.card :padding="false">
                <div class="border-b border-border px-4 py-3 text-sm font-semibold dark:border-slate-800">Modul</div>
                <nav class="p-2">
                    @foreach ($groupedPermissions as $module => $permissions)
                        <div class="rounded-lg px-3 py-2 text-sm text-text-secondary">
                            {{ $moduleLabels[$module] ?? $module }}
                            <span class="text-xs">({{ $permissions->count() }})</span>
                        </div>
                    @endforeach
                </nav>
            </x-ui.card>

            <div class="space-y-4">
                @foreach ($groupedPermissions as $module => $permissions)
                    <x-ui.card>
                        <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
                            <h3 class="font-semibold text-text-primary dark:text-white">{{ $moduleLabels[$module] ?? $module }}</h3>
                            <div class="flex gap-2">
                                <x-ui.button size="sm" variant="outline" wire:click="selectAllInModule('{{ $module }}')">Pilih Semua</x-ui.button>
                                <x-ui.button size="sm" variant="ghost" wire:click="deselectAllInModule('{{ $module }}')">Hapus Semua</x-ui.button>
                            </div>
                        </div>
                        <div class="grid gap-2 sm:grid-cols-2">
                            @foreach ($permissions as $permission)
                                <x-ui.checkbox
                                    :label="$permission->label ?? $permission->name"
                                    :hint="$permission->name"
                                    :checked="in_array($permission->id, $selectedPermissionIds)"
                                    wire:click="togglePermission({{ $permission->id }})"
                                />
                            @endforeach
                        </div>
                    </x-ui.card>
                @endforeach
            </div>
        </div>
    @else
        <x-ui.empty-state title="Pilih role terlebih dahulu" description="Gunakan dropdown di atas untuk mengatur hak akses." icon="heroicon-o-shield-check" />
    @endif
</div>
