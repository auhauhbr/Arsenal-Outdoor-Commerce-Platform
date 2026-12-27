<?php

namespace App;

use App\Models\CatalogAttribute;
use App\Models\Category;

class AttributeQuery
{
    public function page(array $filters): array
    {
        $query = CatalogAttribute::withCount(['options', 'categories', 'values'])
            ->selectRaw("coalesce(name->>?,name->>'en') as label", [app()->getLocale()]);
        if (($filters['q'] ?? '') !== '') {
            $query->whereRaw("strpos(lower(concat_ws(' ', slug, name->>'en', name->>'es', name->>'pt-BR')),lower(?)) > 0", [$filters['q']]);
        }
        if (isset($filters['kind'])) {
            $query->where('type', $filters['kind']);
        }
        if (isset($filters['category'])) {
            $query->whereHas('categories', fn ($q) => $q->whereKey($filters['category']));
        }
        foreach (['linked' => 'categories', 'used' => 'values'] as $key => $relation) {
            if (isset($filters[$key])) {
                $query->has($relation, $filters[$key] ? '>=' : '<', 1);
            }
        }
        $sort = match ($filters['sort'] ?? 'name') {
            'type','slug' => $filters['sort'],
            'options' => 'options_count','categories' => 'categories_count','products' => 'values_count',
            default => 'label',
        };
        $page = $query->orderBy($sort, $filters['direction'] ?? 'asc')->orderBy('id')->paginate(15, page: (int) ($filters['page'] ?? 1));

        return ['items' => $page->items(), 'total' => $page->total(), 'current' => $page->currentPage(), 'last' => $page->lastPage()];
    }

    public function category(Category $category): array
    {
        $linked = $category->specifications()->with(['options' => fn ($query) => $query->orderBy('id')])
            ->withCount(['values' => fn ($q) => $q->where('category_id', $category->id)])->get();

        return [
            'linked' => $linked,
            'available' => auth()->user()->can('manage-attributes') ? CatalogAttribute::whereNotIn('id', $linked->modelKeys())
                ->orderBy('slug')->get(['id', 'name', 'slug', 'type']) : [],
        ];
    }
}
