<div class="space-y-4 p-5">
    <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
        <div class="flex flex-1 flex-col gap-3 sm:flex-row">
            <x-ui.search-box
                class="flex-1"
                placeholder="{{ $searchPlaceholder ?? 'Cari data...' }}"
                wire:model.live.debounce.300ms="search"
            />
            <x-ui.select
                name="status_filter"
                class="sm:w-48"
                wire:model.live="status"
            >
                <option value="">Semua Status</option>
                <option value="active">Aktif</option>
                <option value="inactive">Nonaktif</option>
            </x-ui.select>
            @isset($filterView)
                @include($filterView, $filterData ?? [])
            @endisset
            @isset($filters)
                {{ $filters }}
            @endisset
        </div>

        <x-ui.button wire:click="openCreate" icon="heroicon-o-plus">
            {{ $addLabel ?? 'Tambah Data' }}
        </x-ui.button>
    </div>
</div>
