<x-ui.select name="filter_category" class="sm:w-56" wire:model.live="filterCategory" label="">
    <option value="">Semua Kategori</option>
    @foreach ($categories as $item)
        <option value="{{ $item->value }}">{{ $item->label() }}</option>
    @endforeach
</x-ui.select>
@if ($filterCategory !== \App\Support\Enums\TariffCategory::Internship->value)
    @include('livewire.master-data.partials.filters.service-select', ['services' => $services])
@endif
