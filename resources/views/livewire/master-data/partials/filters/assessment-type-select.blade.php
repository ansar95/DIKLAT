<x-ui.select name="filter_type" class="sm:w-48" wire:model.live="filterType">
    <option value="">Semua Tipe</option>
    @foreach ($types as $type)
        <option value="{{ $type->value }}">{{ $type->label() }}</option>
    @endforeach
</x-ui.select>
