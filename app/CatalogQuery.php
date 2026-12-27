<?php

namespace App;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CatalogQuery
{
    private array $filters;

    private string $locale;

    public function __construct(private readonly array $input)
    {
        $this->filters = $input['filters'] ?? [];
        $this->locale = app()->getLocale();
    }

    private function candidates(): Builder
    {
        $query = Product::query();
        if (isset($this->input['min'])) {
            $query->where('display_cents', '>=', $this->input['min']);
        }
        if (isset($this->input['max'])) {
            $query->where('display_cents', '<=', $this->input['max']);
        }
        if (isset($this->input['sale'])) {
            $query->where('discount', '>', 0);
        }
        $text = $this->input['q'] ?? '';
        if ($text !== '') {
            $query->join('brands as b', 'b.id', 'products.brand_id')
                ->join('categories as c', 'c.id', 'products.category_id');
            foreach (preg_split('/\s+/u', trim($text), -1, PREG_SPLIT_NO_EMPTY) as $word) {
                $query->whereRaw("strpos(translate(lower(concat_ws(' ',
                    coalesce(products.name->>?,products.name->>'en'), b.name,
                    coalesce(c.name->>?,c.name->>'en'), products.sku)),
                    'áàâãäéèêëíìîïóòôõöúùûüçñ','aaaaaeeeeiiiiooooouuuucn'), ?) > 0",
                    [$this->locale, $this->locale, strtolower(Str::ascii($word))]);
            }
        }

        return $query;
    }

    public function page(): array
    {
        $query = $this->candidates()->visible()->select('products.*')->with(['brand', 'images']);
        if ($this->filters) {
            $query->whereIn('products.id', DB::table('catalog_facets')->select('product_id')
                ->whereRaw('jsonb_exists(?::jsonb -> facet, token)', [json_encode($this->filters)])
                ->groupBy('product_id')->havingRaw('count(distinct facet) = ?', [count($this->filters)]));
        }
        $sort = $this->input['sort'] ?? 'featured';
        $direction = str_ends_with($sort, '-desc') ? 'desc' : 'asc';
        match ($sort) {
            'newest' => $query->orderByDesc('products.published_at'),
            'name-asc','name-desc' => $query->orderByRaw("lower(coalesce(products.name->>?, products.name->>'en')) $direction", [$this->locale]),
            'price-asc','price-desc' => $query->orderByRaw("products.display_cents $direction NULLS LAST"),
            default => $query->orderByDesc('products.featured')->orderBy('products.position'),
        };
        $page = $query->orderBy('products.id')->paginate((int) ($this->input['perPage'] ?? 12), page: (int) ($this->input['page'] ?? 1));

        return ['items' => $page->getCollection()->map->card(), 'total' => $page->total(), 'current' => $page->currentPage(), 'last' => $page->lastPage()];
    }
}
