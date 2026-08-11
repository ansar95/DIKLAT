<?php

namespace App\Livewire\MasterData\Concerns;

use App\Livewire\Concerns\InteractsWithToast;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Livewire\Attributes\Url;
use Livewire\WithPagination;

trait InteractsWithMasterTable
{
    use InteractsWithToast;
    use WithPagination;

    #[Url(as: 'q')]
    public string $search = '';

    #[Url]
    public string $status = '';

    #[Url]
    public string $sort = 'created_at';

    #[Url]
    public string $direction = 'desc';

    public int $perPage = 15;

    public bool $showForm = false;

    public bool $showDetail = false;

    public bool $confirmingDelete = false;

    public ?string $editingId = null;

    public ?string $deletingId = null;

    public ?string $detailId = null;

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingStatus(): void
    {
        $this->resetPage();
    }

    public function sortBy(string $column): void
    {
        if ($this->sort === $column) {
            $this->direction = $this->direction === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sort = $column;
            $this->direction = 'asc';
        }

        $this->resetPage();
    }

    public function openCreate(): void
    {
        $this->resetFormState();
        $this->editingId = null;
        $this->showForm = true;
        $this->showDetail = false;
    }

    public function openEdit(string $id): void
    {
        $this->resetValidation();
        $this->editingId = $id;
        $this->fillForm($id);
        $this->showForm = true;
        $this->showDetail = false;
    }

    public function openDetail(string $id): void
    {
        $this->detailId = $id;
        $this->showDetail = true;
        $this->showForm = false;
    }

    public function closePanels(): void
    {
        $this->showForm = false;
        $this->showDetail = false;
        $this->confirmingDelete = false;
        $this->editingId = null;
        $this->detailId = null;
        $this->deletingId = null;
        $this->resetValidation();
    }

    public function confirmDelete(string $id): void
    {
        $this->deletingId = $id;
        $this->confirmingDelete = true;
    }

    abstract protected function fillForm(string $id): void;

    abstract protected function resetFormState(): void;

    /**
     * @return array<string, mixed>
     */
    protected function tableParams(array $filters = []): array
    {
        return [
            'search' => $this->search,
            'status' => $this->status,
            'sort' => $this->sort,
            'direction' => $this->direction,
            'per_page' => $this->perPage,
            'filters' => $filters,
        ];
    }

    abstract protected function records(): LengthAwarePaginator;
}
