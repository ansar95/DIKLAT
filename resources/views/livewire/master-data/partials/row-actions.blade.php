<div class="flex items-center justify-end gap-1">
    @if ($showDetail ?? true)
        <x-ui.icon-button
            icon="heroicon-o-eye"
            label="Detail"
            variant="ghost"
            size="sm"
            wire:click="openDetail('{{ $id }}')"
        />
    @endif
    <x-ui.icon-button
        icon="heroicon-o-pencil-square"
        label="Edit"
        variant="ghost"
        size="sm"
        wire:click="openEdit('{{ $id }}')"
    />
    <x-ui.icon-button
        icon="heroicon-o-arrow-path"
        label="Toggle Status"
        variant="ghost"
        size="sm"
        wire:click="toggleActive('{{ $id }}')"
    />
    <x-ui.icon-button
        icon="heroicon-o-trash"
        label="Hapus"
        variant="ghost"
        size="sm"
        wire:click="confirmDelete('{{ $id }}')"
    />
</div>
