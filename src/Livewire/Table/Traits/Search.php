<?php

namespace Aura\Base\Livewire\Table\Traits;

use Illuminate\Database\Eloquent\Builder;

trait Search
{
    public $search;

    public function applySearch(Builder $query): Builder
    {
        if (blank($this->search)) {
            return $query;
        }

        if (method_exists($this->model, 'modifySearch')) {
            return $this->model->modifySearch($query, $this->search);
        }

        $fields = $this->model->getSearchableFields()->pluck('slug')->all();

        return $this->model->constrainFieldSearch($query, $fields, $this->search);
    }

    public function updatedSearch()
    {
        $this->resetPage();
    }
}
