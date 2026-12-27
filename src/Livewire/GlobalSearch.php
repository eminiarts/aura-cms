<?php

namespace Aura\Base\Livewire;

use Aura\Base\Resource;
use Aura\Base\Resources\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;

class GlobalSearch extends Component
{
    private const RESULT_LIMIT = 15;

    public $bookmarks;

    public $search = '';

    public function getSearchResultsProperty(): array|Collection
    {
        if (blank($this->search)) {
            return [];
        }

        $searchResults = collect();

        foreach (app('aura')::getResources() as $resource) {
            if ($searchResults->count() >= self::RESULT_LIMIT) {
                break;
            }

            if (! $resource::getGlobalSearch() || in_array($resource::getSlug(), [
                'resource', 'flow', 'flowlog', 'operation', 'flowoperation', 'operationlog', 'option', 'team', 'user',
            ], true)) {
                continue;
            }

            $model = app($resource);
            if (! Gate::allows('viewAny', $model)) {
                continue;
            }

            $fields = $model->getSearchableFields()->pluck('slug')->all();
            if ($fields === []) {
                continue;
            }

            $results = $resource::query()
                ->searchIn($fields, $this->search, $model)
                ->limit(self::RESULT_LIMIT - $searchResults->count())
                ->get();

            $searchResults->push(...$results);
        }

        if ($searchResults->count() < self::RESULT_LIMIT && Gate::allows('viewAny', app(User::class))) {
            $userResults = User::where('name', 'like', '%'.$this->search.'%')
                ->orWhere('email', 'like', '%'.$this->search.'%')
                ->limit(self::RESULT_LIMIT - $searchResults->count())
                ->get();

            $searchResults->push(...$userResults);
        }

        return $searchResults->map(function (Resource $item): Resource {
            $item['type'] = $item->getType();
            // Attachments have no view page, only the media index.
            $item['view_url'] = $item->viewUrl() ?? $item->indexUrl();

            return $item;
        })->groupBy('type');
    }

    public function mount()
    {
        // if global search is disabled, abort with 403
        if (! config('aura.features.global_search')) {
            abort(403, 'Global search is disabled');
        }

        if (auth()->check()) {
            $this->bookmarks = auth()->user()->getOptionBookmarks();
        } else {
            $this->bookmarks = [];
        }
    }

    public function render()
    {
        if (auth()->check()) {
            $this->bookmarks = auth()->user()->getOptionBookmarks();
        } else {
            $this->bookmarks = [];
        }

        return view('aura::livewire.global-search');
    }
}
