<?php

namespace App;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CatalogImpact
{
    public function preview(Brand|Category $entry, string $operation, ?int $parent = null): array
    {
        $category = $entry instanceof Category;
        $active = match ($operation) {
            'activate' => true,
            'deactivate', 'delete' => false,
            default => $entry->active,
        };

        if ($category) {
            if ($operation === 'move') {
                $entry->assertParent($parent);
            } else {
                $parent = $entry->parent_id;
            }
        }

        $activeIds = Category::activeIds();
        $current = Product::visible()->select('products.id');
        $requirements = Product::publicationRequirements();
        unset($requirements[$category ? 'category' : 'brand']);
        $conditions = implode(' AND ', $requirements);
        $due = Product::PUBLICATION_DUE;
        $branch = $category ? <<<'SQL'
            SELECT id, id IN (SELECT id FROM enabled), ?::boolean AND
                (?::bigint IS NULL OR ?::bigint IN (SELECT id FROM enabled))
            FROM categories WHERE id = ?
            UNION ALL
            SELECT c.id, b.before AND c.active, b.after AND c.active
            FROM categories c JOIN branch b ON c.parent_id = b.id
            SQL : 'SELECT id, active, ?::boolean FROM brands WHERE id = ?';
        $bindings = $category ? [$active, $parent, $parent, $entry->id] : [$active, $entry->id];
        $key = $category ? 'category_id' : 'brand_id';

        // Only the affected dimension changes. Keep all other publication requirements intact.
        $stats = DB::selectOne(<<<SQL
            WITH RECURSIVE enabled AS ($activeIds),
            branch(id, before, after) AS ($branch),
            affected AS (
                SELECT products.id, b.id AS owner, products.id IN ({$current->toSql()}) AS visible,
                    b.after AND ($due) AND $conditions AS future
                FROM products JOIN branch b ON b.id = products.$key
            )
            SELECT count(*) FILTER (WHERE owner = ?) AS direct,
                count(*) FILTER (WHERE owner <> ?) AS indirect,
                count(*) FILTER (WHERE visible) AS visible,
                count(*) FILTER (WHERE visible AND NOT future) AS lost,
                count(*) FILTER (WHERE NOT visible AND future) AS gained,
                (SELECT count(*) FROM branch WHERE id <> ?) AS descendants,
                (SELECT count(*) FROM branch WHERE id <> ? AND before <> after) AS changed,
                (SELECT after FROM branch WHERE id = ?) AS effective,
                (SELECT bit_xor(hash_record_extended(row(id, before, after), 0)) FROM branch) AS branch_hash,
                bit_xor(hash_record_extended(row(id, owner, visible, future), 0)) AS product_hash
            FROM affected
            SQL, [...$bindings, ...$current->getBindings(), now(), ...array_fill(0, 5, $entry->id)]);

        $stats->attributes = $category ? $entry->specifications()->count() : 0;
        $stats->deletable = ! ($stats->direct || $stats->descendants || $stats->attributes);
        $token = hash_hmac('sha256', json_encode([
            auth()->id(), $entry->getTable(), $entry->id, $entry->getAttributes(), $operation, $parent, $stats,
        ], JSON_THROW_ON_ERROR), config('app.key'));
        unset($stats->branch_hash, $stats->product_hash);

        return ['token' => $token, ...((array) $stats)];
    }

    public function confirm(Brand|Category $entry, string $operation, ?int $parent, string $token): void
    {
        $impact = $this->preview($entry, $operation, $parent);
        if (! hash_equals($impact['token'], $token)) {
            throw ValidationException::withMessages(['impact' => __('directory.changed')]);
        }

        if ($operation === 'delete' && ! $impact['deletable']) {
            throw ValidationException::withMessages(['impact' => __('directory.dependencies')]);
        }
    }
}
