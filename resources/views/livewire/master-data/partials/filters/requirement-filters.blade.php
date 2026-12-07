<div class="flex flex-col gap-2 sm:flex-row">
    @include('livewire.master-data.partials.filters.service-select', ['services' => $services])
    <x-ui.select name="filter_category" class="sm:w-48" wire:model.live="filterCategory" label="">
        <option value="">Semua Kategori</option>
        @foreach ($categories as $category)
            <option value="{{ $category->value }}">{{ $category->label() }}</option>
        @endforeach
    </x-ui.select>
</div>
