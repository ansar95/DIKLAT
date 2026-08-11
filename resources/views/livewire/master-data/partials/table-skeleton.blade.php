<div class="space-y-2 px-5 py-4" wire:loading.class="opacity-50">
    @for ($i = 0; $i < ($rows ?? 5); $i++)
        <x-ui.skeleton variant="table-row" />
    @endfor
</div>
