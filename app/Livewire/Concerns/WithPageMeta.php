<?php

namespace App\Livewire\Concerns;

trait WithPageMeta
{
    public function pageTitle(): string
    {
        return property_exists($this, 'title') ? (string) $this->title : config('diklat.name');
    }

    public function pageDescription(): string
    {
        return property_exists($this, 'description') ? (string) $this->description : '';
    }
}
