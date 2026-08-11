<x-ui.select name="filter_service" class="sm:w-56" wire:model.live="filterServiceId" label="">
    <option value="">Semua Layanan</option>
    @foreach ($services as $service)
        <option value="{{ $service->id }}">{{ $service->name }}</option>
    @endforeach
</x-ui.select>
