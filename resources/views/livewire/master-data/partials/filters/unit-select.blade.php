<x-ui.select name="filter_unit" class="sm:w-56" wire:model.live="filterUnitId">
    <option value="">Semua Unit / Ruangan</option>
    @foreach ($units as $unit)
        <option value="{{ $unit->id }}">{{ $unit->name }}</option>
    @endforeach
</x-ui.select>
