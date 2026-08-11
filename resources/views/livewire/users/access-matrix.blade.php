<div>
    <x-layout.page-header :title="$title" :description="$description" :breadcrumbs="[['label' => 'Manajemen Pengguna'], ['label' => 'Hak Akses Pengguna']]" />

    <x-ui.card class="mb-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-end">
            <div class="max-w-md flex-1">
                <x-ui.select label="Pilih Pengguna" wire:model.live="userId">
                    <option value="">— Pilih pengguna —</option>
                    @foreach ($users as $user)
                        <option value="{{ $user->id }}">{{ $user->name }} ({{ $user->username }})</option>
                    @endforeach
                </x-ui.select>
            </div>
            @if ($userId)
                <x-ui.button wire:click="save" icon="heroicon-o-check">Simpan Perubahan</x-ui.button>
            @endif
        </div>
    </x-ui.card>

    @if ($selectedUser)
        <div class="space-y-4">
            @foreach ($groupedPermissions as $module => $permissions)
                <x-ui.card>
                    <h3 class="mb-4 font-semibold text-text-primary dark:text-white">{{ $moduleLabels[$module] ?? $module }}</h3>
                    <div class="space-y-3">
                        @foreach ($permissions as $permission)
                            @php
                                $current = $overrides[$permission->id] ?? 'inherit';
                                $fromRoles = $selectedUser->roles->filter(fn ($role) => $role->hasPermissionTo($permission->name))->pluck('label', 'name');
                            @endphp
                            <div class="flex flex-col gap-2 rounded-lg border border-border p-3 sm:flex-row sm:items-center sm:justify-between dark:border-slate-800">
                                <div class="min-w-0">
                                    <p class="text-sm font-medium">{{ $permission->label ?? $permission->name }}</p>
                                    <p class="font-mono text-xs text-text-secondary">{{ $permission->name }}</p>
                                    @if ($fromRoles->isNotEmpty())
                                        <p class="mt-1 text-xs text-secondary">Dari role: {{ $fromRoles->values()->join(', ') }}</p>
                                    @endif
                                </div>
                                <div class="flex shrink-0 gap-2">
                                    @foreach (['inherit' => 'Inherit', 'allow' => 'Allow', 'deny' => 'Deny'] as $value => $label)
                                        <label class="inline-flex cursor-pointer items-center gap-1.5 rounded-lg border px-3 py-1.5 text-xs font-medium transition {{ $current === $value ? 'border-primary bg-primary/10 text-primary' : 'border-border text-text-secondary dark:border-slate-700' }}">
                                            <input type="radio" name="perm_{{ $permission->id }}" value="{{ $value }}" class="sr-only" @checked($current === $value) wire:click="setOverride({{ $permission->id }}, '{{ $value }}')" />
                                            {{ $label }}
                                        </label>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                    </div>
                </x-ui.card>
            @endforeach
        </div>
    @else
        <x-ui.empty-state title="Pilih pengguna terlebih dahulu" description="Atur override permission inherit / allow / deny." icon="heroicon-o-user-circle" />
    @endif
</div>
