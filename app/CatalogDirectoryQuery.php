<?php

namespace App;

use App\Models\Brand;
use App\Models\Category;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class CatalogDirectoryQuery
{
    private function entries(bool $categories, bool $detail = false): Builder
    {
        $query = $categories ? Category::query() : Brand::query();
        if (! $detail) {
            $query->select('id', 'slug', 'active', 'updated_at');
            if ($categories) {
                $query->addSelect('parent_id', 'position', 'image');
            }
        }
        $query->withCount('products');
        if (! $categories || $detail) {
            $query->withCount(['products as visible_count' => fn ($products) => $products->visible()]);
        }
        if ($categories) {
            $query->selectRaw("coalesce(name->>?, name->>'en') AS label", [app()->getLocale()])
                ->selectRaw('categories.id IN ('.Category::activeIds().') AS effective')
                ->selectSub(DB::table('categories as parent')
                    ->selectRaw("coalesce(parent.name->>?, parent.name->>'en')", [app()->getLocale()])
                    ->whereColumn('parent.id', 'categories.parent_id'), 'parent_name');
        } else {
            $query->selectRaw('name AS label, active AS effective');
        }

        return $query;
    }

    public function page(bool $categories, array $filters): array
    {
        $tree = ($filters['view'] ?? 'table') === 'tree';
        $match = $categories ? Category::query() : Brand::query();
        if (($filters['q'] ?? '') !== '') {
            $text = $categories ? "concat_ws(' ', slug, name->>'en', name->>'es', name->>'pt-BR')" : "concat_ws(' ', slug, name)";
            $match->whereRaw("strpos(lower($text), lower(?)) > 0", [$filters['q']]);
        }
        match ($filters['state'] ?? '') {
            'active' => $match->where('active', true),
            'inactive' => $match->where('active', false),
            'inherited' => $match->where('active', true)->whereNotIn('id', Category::active()->select('id')),
            default => null,
        };

        $query = $this->entries($categories);
        if ($tree) {
            if (isset($filters['state']) || isset($filters['q'])) {
                $match->select('id', 'parent_id');
                $query->whereRaw("id IN (WITH RECURSIVE matches AS (
                    {$match->toSql()} UNION SELECT c.id, c.parent_id FROM categories c JOIN matches m ON c.id = m.parent_id
                ) SELECT id FROM matches)", $match->getBindings());
            }
            $items = $query->orderBy('position')->orderBy('id')->get();

            return ['items' => $items, 'current' => 1, 'last' => 1, 'total' => $items->count()];
        }

        $column = match ($filters['sort'] ?? ($categories ? 'position' : 'name')) {
            'slug' => 'slug',
            'position' => 'position',
            'updated' => 'updated_at',
            'products' => 'products_count',
            'visible' => 'visible_count',
            default => 'label',
        };
        $page = $query->whereIn('id', $match->select('id'))
            ->orderBy($column, $filters['direction'] ?? 'asc')->orderBy('id')
            ->paginate(15, page: (int) ($filters['page'] ?? 1));

        return ['items' => $page->items(), 'total' => $page->total(), 'current' => $page->currentPage(), 'last' => $page->lastPage()];
    }

    public function detail(Brand|Category $entry): Brand|Category
    {
        return $this->entries($entry instanceof Category, detail: true)->findOrFail($entry->id);
    }

    public function parents(?Category $entry)
    {
        $query = Category::query()->select('id')->selectRaw("coalesce(name->>?, name->>'en') AS label", [app()->getLocale()]);
        if ($entry) {
            $query->whereRaw('id NOT IN (WITH RECURSIVE branch AS (
                SELECT id FROM categories WHERE id = ?
                UNION ALL SELECT c.id FROM categories c JOIN branch b ON c.parent_id = b.id
            ) SELECT id FROM branch)', [$entry->id]);
        }

        return $query->orderBy('label')->orderBy('id')->get();
    }
}
