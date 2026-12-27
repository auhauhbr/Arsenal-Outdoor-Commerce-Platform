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
                ->whereRaw('jsonb_exists(?::jsonb -> facet, token)', [json_encode((object) $this->filters)])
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

    public function groups(): array
    {
        $visible = Product::visible()->select('products.id');
        $eligible = $this->candidates()->select('products.id');
        // Each option ignores its own group, while requiring matches in every other selected group.
        $rows = DB::select(<<<SQL
            WITH visible AS ({$visible->toSql()}),
            eligible AS ({$eligible->toSql()}),
            selection AS (SELECT ?::jsonb AS choices),
            facets AS (
                SELECT f.*, e.id IS NOT NULL AS eligible,
                    array_agg(f.facet) FILTER (WHERE jsonb_exists(choices -> f.facet, f.token))
                        OVER (PARTITION BY f.product_id) AS matched
                FROM catalog_facets f
                JOIN visible v ON v.id=f.product_id
                LEFT JOIN eligible e ON e.id=f.product_id
                CROSS JOIN selection
            )
            SELECT facet,token,kind,unit,label,heading,min(position) AS position,
                count(DISTINCT product_id) FILTER (WHERE eligible AND
                    ARRAY(SELECT jsonb_object_keys(choices) FROM selection) <@ array_append(matched,facet)) AS hits
            FROM facets
            GROUP BY facet,token,kind,unit,label,heading
            ORDER BY min(position), facet, CASE WHEN kind='number' THEN token::numeric END, token
        SQL, [...$visible->getBindings(), ...$eligible->getBindings(), json_encode((object) $this->filters)]);

        $groups = [];
        $unknown = $this->filters;
        foreach ($rows as $row) {
            $key = $row->facet;
            $groups[$key] ??= ['key' => $key, 'name' => $this->translate($row->heading), 'type' => $row->kind, 'unit' => $row->unit, 'options' => []];
            $groups[$key]['options'][] = ['value' => $row->token, 'label' => $this->translate($row->label) ?? $row->token, 'count' => $row->hits];
            if (isset($unknown[$key])) {
                $unknown[$key] = array_diff($unknown[$key], [$row->token]);
            }
        }
        // An active department may have no published products yet.
        if (! empty($unknown['category'])) {
            $slugs = array_unique($unknown['category']);
            $empty = Category::active()->whereIn('slug', $slugs)->get();
            abort_unless($empty->count() === count($slugs), 404);
            $groups['category'] ??= ['key' => 'category', 'type' => 'category', 'name' => null, 'unit' => null, 'options' => []];
            foreach ($empty as $category) {
                $groups['category']['options'][] = [
                    'value' => $category->slug,
                    'label' => $category->name[$this->locale] ?? $category->name['en'],
                    'count' => 0,
                ];
            }
            unset($unknown['category']);
        }
        abort_if(array_filter($unknown), 422);

        return array_values($groups);
    }

    private function translate(?string $json): ?string
    {
        if (! $json) {
            return null;
        }
        $text = json_decode($json, true);

        return $text[$this->locale] ?? $text['en'] ?? null;
    }
}
