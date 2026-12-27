<?php

namespace App;

use App\Models\CatalogAttribute;
use App\Models\Product;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AttributeImpact
{
    public function preview(CatalogAttribute $attribute, array $data): array
    {
        $op = $data['operation'];
        $category = isset($data['category_id']) ? (int) $data['category_id'] : null;
        $option = isset($data['option_id']) ? $attribute->options()->findOrFail($data['option_id']) : null;
        $links = DB::table('category_attributes')->where('attribute_id', $attribute->id)
            ->when($category, fn ($q) => $q->where('category_id', $category))->orderBy('category_id')->get();
        $link = $links->first();
        if ($category && ($op === 'attach' ? $link !== null : $link === null)) {
            throw ValidationException::withMessages(['impact' => __('directory.changed')]);
        }
        $required = (bool) ($link->required ?? false);
        $next = match ($op) {
            'detach' => false,
            'attach' => (bool) $data['required'],
            'configure' => $data['field'] === 'required' ? (bool) $data['enabled'] : $required,
            default => $required,
        };

        $visible = Product::visible()->select('products.id');
        $conditions = Product::publicationRequirements();
        unset($conditions['attributes']);
        $other = implode(' AND ', $conditions);
        $missing = Product::MISSING_ATTRIBUTES;
        $due = Product::PUBLICATION_DUE;
        $scope = $category ? 'products.category_id = ?' : 'products.category_id IN (SELECT category_id FROM category_attributes WHERE attribute_id = ?)';
        // A value row is present even when the stored value is false or zero.
        $stats = DB::selectOne(<<<SQL
            WITH affected AS (
                SELECT products.id, products.category_id, v.id AS value_id, v.option_id,
                    products.id IN ({$visible->toSql()}) AS visible,
                    NOT EXISTS (SELECT 1 $missing AND ca.attribute_id <> ?) AS complete,
                    ($due) AND $other AS eligible
                FROM products LEFT JOIN product_attribute_values v
                    ON v.product_id=products.id AND v.attribute_id=?
                WHERE $scope
            )
            SELECT count(*) AS direct, count(value_id) AS filled,
                count(*) FILTER (WHERE value_id IS NULL) AS missing,
                count(*) FILTER (WHERE visible) AS visible,
                count(value_id) FILTER (WHERE visible) AS filter_products,
                count(*) FILTER (WHERE value_id IS NULL AND complete AND ?::boolean) AS incomplete,
                count(*) FILTER (WHERE visible AND value_id IS NULL AND ?::boolean) AS lost,
                count(*) FILTER (WHERE NOT visible AND value_id IS NULL AND eligible AND complete AND ?::boolean) AS gained,
                count(*) FILTER (WHERE option_id=?) AS uses,
                bit_xor(hash_record_extended(row(id,category_id,value_id,option_id,visible,complete,eligible),0)) AS fingerprint
            FROM affected
            SQL, [...$visible->getBindings(), $attribute->id, now(), $attribute->id, $category ?? $attribute->id,
            ! $required && $next, ! $required && $next, $required && ! $next, $option?->id]);
        $stats->categories = $category ? 1 : $links->count();
        $stats->options = $attribute->options()->count();
        $reason = match (true) {
            $op === 'deleteAttribute' && $links->isNotEmpty() => 'linked',
            $op === 'deleteAttribute' && $stats->options > 0 => 'options',
            $op === 'removeOption' && $stats->uses > 0 => 'used',
            $op === 'detach' && $stats->filled > 0 => 'used',
            $op === 'structure' && $attribute->type !== $data['type'] && $stats->options > 0 => 'options',
            $op === 'structure' && $stats->filled > 0 && ($attribute->type !== $data['type'] || $attribute->unit !== ($data['unit'] ?? null)) => 'used',
            default => null,
        };
        $stats->blocked = $reason ? __('attribute.'.$reason) : null;
        // Normalize query string flags and JSON booleans to the same signed operation.
        unset($data['token'], $data['category_id'], $data['option_id']);
        foreach (['enabled', 'required', 'filterable', 'comparable'] as $flag) {
            if (isset($data[$flag])) {
                $data[$flag] = (bool) $data[$flag];
            }
        }
        ksort($data);
        $signature = [$category, $option?->getAttributes(), $data];
        $token = hash_hmac('sha256', json_encode([auth()->id(), $attribute->getAttributes(), $links, $signature, $stats], JSON_THROW_ON_ERROR), config('app.key'));
        unset($stats->fingerprint);

        return ['token' => $token, ...(array) $stats];
    }

    public function confirm(CatalogAttribute $attribute, array $data): void
    {
        $impact = $this->preview($attribute, $data);
        if (! hash_equals($impact['token'], $data['token'])) {
            throw ValidationException::withMessages(['impact' => __('directory.changed')]);
        }
        if ($impact['blocked']) {
            throw ValidationException::withMessages(['impact' => $impact['blocked']]);
        }
    }
}
