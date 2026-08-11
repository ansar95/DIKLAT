<x-ui.select name="filter_campus" class="sm:w-56" wire:model.live="filterCampusId">
    <option value="">Semua Kampus</option>
    @foreach ($campuses as $campus)
        <option value="{{ $campus->id }}">{{ $campus->name }}</option>
    @endforeach
</x-ui.select>
