<?php

namespace App;

use App\Http\Middleware\SetLocale;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class CatalogHealthQuery
{
    public const QUALITIES = ['ready', 'attention', 'blocked'];

    public const ISSUES = ['image', 'translation', 'name', 'description', 'attributes', 'brand', 'category', 'hidden'];

    private const PAGE_SIZE = 15;

    public function dashboard(): array
    {
        $report = $this->report([], 8);
        $coverage = [];
        $expected = 2 * $report->total;
        foreach (SetLocale::LOCALES as $key => $locale) {
            $complete = $report->{$key};
            $coverage[] = [
                'locale' => $locale, 'complete' => $complete, 'expected' => $expected,
                'percent' => $expected ? round(100 * $complete / $expected, 1) : 0,
            ];
        }

        return [
            'overview' => array_intersect_key((array) $report, array_flip(['total', 'published', 'draft', 'archived'])),
            'health' => $this->summary($report),
            'coverage' => $coverage,
            'recent' => $this->products($report, false),
        ] + $this->groups();
    }

    public function page(array $selection): array
    {
        $report = $this->report($selection, self::PAGE_SIZE);

        return [
            'health' => $this->summary($report),
            'selection' => (object) $selection,
            'products' => [
                'items' => $this->products($report, true),
                'total' => $report->matches,
                'current' => (int) ($selection['page'] ?? 1),
                'last' => max(1, (int) ceil($report->matches / self::PAGE_SIZE)),
            ],
        ] + $this->groups();
    }

    private function summary(object $report): array
    {
        return array_intersect_key((array) $report, array_flip([
            ...self::QUALITIES, 'image', 'translation', 'attributes', 'hidden',
        ]));
    }

    // Only stored strings count. Fallbacks are applied later, for display only.
    private function missingTranslations(string $field): string
    {
        $cases = [];
        foreach (SetLocale::LOCALES as $locale) {
            $cases[] = "CASE WHEN jsonb_typeof($field->'$locale') = 'string'
                AND ($field->>'$locale') ~ '[^[:space:]]' THEN NULL ELSE '$locale' END";
        }

        return 'array_remove(ARRAY['.implode(', ', $cases).'], NULL)';
    }

    private function checks(): Builder
    {
        $query = DB::table('products')->select('id', 'category_id', 'brand_id', 'status', 'updated_at')
            ->selectRaw('('.Product::PUBLICATION_DUE.') AS due', [now()])
            ->selectRaw($this->missingTranslations('name').' AS names')
            ->selectRaw($this->missingTranslations('description').' AS descriptions');

        $blockers = [];
        foreach (Product::publicationRequirements() as $code => $condition) {
            $blockers[] = "CASE WHEN NOT ($condition) THEN '$code' END";
        }

        return $query->selectRaw('array_remove(ARRAY['.implode(', ', $blockers).'], NULL) AS blockers');
    }

    private function matching(array $selection): Builder
    {
        $query = DB::table('health');
        foreach (['status' => 'status', 'quality' => 'quality', 'category' => 'category_id', 'brand' => 'brand_id', 'product' => 'id'] as $key => $column) {
            if (isset($selection[$key])) {
                $query->where($column, $selection[$key]);
            }
        }
        if (isset($selection['q'])) {
            $query->whereIn('id', DB::table('products')->select('id')
                ->whereRaw("strpos(lower(concat_ws(' ', sku, name->>'en', name->>'es', name->>'pt-BR')), lower(?)) > 0", [$selection['q']]));
        }
        if (isset($selection['translation'])) {
            $fields = match ($selection['issue'] ?? null) {
                'name' => 'names',
                'description' => 'descriptions',
                default => 'names || descriptions',
            };
            $query->whereRaw("? = ANY($fields)", [$selection['translation']]);
        }
        if (isset($selection['issue'])) {
            match ($selection['issue']) {
                'hidden' => $query->whereRaw('hidden'),
                'translation' => $query->whereRaw('incomplete'),
                'name' => $query->whereRaw('cardinality(names) > 0'),
                'description' => $query->whereRaw('cardinality(descriptions) > 0'),
                default => $query->whereRaw('? = ANY(blockers)', [$selection['issue']]),
            };
        }

        return $query;
    }

    // Evaluate publication rules once per product. Only the current page needs names, images and attribute details.
    private function report(array $selection, int $limit): object
    {
        $checks = $this->checks();
        $matching = $this->matching($selection);
        $offset = ((int) ($selection['page'] ?? 1) - 1) * $limit;
        $counts = [];
        foreach (SetLocale::LOCALES as $key => $locale) {
            $counts[] = "count(*) FILTER (WHERE NOT '$locale' = ANY(names))
                + count(*) FILTER (WHERE NOT '$locale' = ANY(descriptions)) AS \"$key\"";
        }
        $coverage = implode(",\n", $counts);
        $attributes = Product::MISSING_ATTRIBUTES;

        return DB::selectOne(<<<SQL
            WITH checks AS MATERIALIZED ({$checks->toSql()}),
            health AS (
                SELECT *, CASE WHEN cardinality(blockers) > 0 THEN 'blocked'
                    WHEN cardinality(names) + cardinality(descriptions) > 0 THEN 'attention'
                    ELSE 'ready' END AS quality,
                    cardinality(names) + cardinality(descriptions) > 0 AS incomplete,
                    status = 'published' AND (NOT due OR cardinality(blockers) > 0) AS hidden
                FROM checks
            ),
            matching AS ({$matching->toSql()}),
            page AS (
                SELECT * FROM matching ORDER BY updated_at DESC NULLS LAST, id DESC
                LIMIT ? OFFSET ?
            ),
            details AS (
                SELECT page.*, products.name, products.slug, products.sku, c.name AS category, b.name AS brand,
                    (SELECT path FROM product_images WHERE product_id = products.id ORDER BY position LIMIT 1) AS image,
                    CASE WHEN 'attributes' = ANY(blockers) THEN (
                        SELECT json_agg(a.name ORDER BY a.id) FROM attributes a WHERE a.id IN (
                            SELECT ca.attribute_id $attributes
                        )
                    ) END AS missing_attributes
                FROM page JOIN products USING (id)
                JOIN categories c ON c.id = products.category_id
                JOIN brands b ON b.id = products.brand_id
            )
            SELECT count(*) AS total,
                count(*) FILTER (WHERE status = 'published') AS published,
                count(*) FILTER (WHERE status = 'draft') AS draft,
                count(*) FILTER (WHERE status = 'archived') AS archived,
                count(*) FILTER (WHERE quality = 'ready') AS ready,
                count(*) FILTER (WHERE quality = 'attention') AS attention,
                count(*) FILTER (WHERE quality = 'blocked') AS blocked,
                count(*) FILTER (WHERE 'image' = ANY(blockers)) AS image,
                count(*) FILTER (WHERE 'attributes' = ANY(blockers)) AS attributes,
                count(*) FILTER (WHERE incomplete) AS translation,
                count(*) FILTER (WHERE hidden) AS hidden,
                $coverage,
                (SELECT count(*) FROM matching) AS matches,
                (SELECT json_agg(details ORDER BY updated_at DESC NULLS LAST, id DESC) FROM details) AS items
            FROM health
            SQL, [...$checks->getBindings(), ...$matching->getBindings(), $limit, $offset]);
    }

    private function products(object $report, bool $diagnose): array
    {
        $items = [];
        foreach (json_decode($report->items ?? '[]', true, flags: JSON_THROW_ON_ERROR) as $row) {
            $item = [
                'id' => $row['id'], 'sku' => $row['sku'], 'image' => $row['image'],
                'name' => $this->label($row['name']), 'category' => $this->label($row['category']),
                'brand' => $row['brand'], 'status' => $row['status'],
                'updated' => $row['updated_at'] ? Carbon::parse($row['updated_at'])->toISOString() : null,
            ];

            if ($diagnose) {
                $item['quality'] = $row['quality'];
                $item['issues'] = $this->issues($row);
                $item['publicSlug'] = $row['status'] === 'published' && ! $row['hidden'] ? $row['slug'] : null;
                $item['scheduled'] = $row['status'] === 'published' && ! $row['due'];
            }
            $items[] = $item;
        }

        return $items;
    }

    private function issues(array $row): array
    {
        $issues = [];
        foreach ($row['blockers'] as $code) {
            if ($code === 'attributes') {
                foreach ($row['missing_attributes'] as $attribute) {
                    $issues[] = ['code' => 'attributes', 'attribute' => $this->label($attribute), 'blocking' => true];
                }
            } elseif ($code !== 'english_name') {
                $issues[] = ['code' => $code, 'blocking' => true];
            }
        }
        foreach (['name' => $row['names'], 'description' => $row['descriptions']] as $code => $locales) {
            foreach ($locales as $locale) {
                $issues[] = [
                    'code' => $code, 'locale' => $locale,
                    'blocking' => $code === 'name' && $locale === 'en' && in_array('english_name', $row['blockers']),
                ];
            }
        }

        return $issues;
    }

    private function label(mixed $text): string
    {
        foreach ([app()->getLocale(), 'en'] as $locale) {
            if (is_string($text[$locale] ?? null) && trim($text[$locale]) !== '') {
                return $text[$locale];
            }
        }

        return '—';
    }

    private function groups(): array
    {
        $categories = Category::active()->select('categories.id')->toSql();
        $groups = [];
        foreach (['categories' => 'category_id', 'brands' => 'brand_id'] as $table => $key) {
            $active = $table === 'categories' ? "g.id IN ($categories)" : 'g.active';
            $groups[$table] = DB::table("$table as g")
                ->leftJoin('products as p', "p.$key", 'g.id')
                ->selectRaw("g.id, g.name, $active AS active, count(p.id) AS total")
                ->groupBy('g.id')->orderByDesc('total')->orderBy('g.id')->get()
                ->map(fn ($group) => [
                    'id' => $group->id, 'total' => $group->total, 'active' => $group->active,
                    'name' => $table === 'categories' ? $this->label(json_decode($group->name, true)) : $group->name,
                ]);
        }

        return $groups;
    }
}
