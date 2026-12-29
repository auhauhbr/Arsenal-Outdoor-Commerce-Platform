<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class Product extends Model
{
    use HasFactory;

    protected $guarded = ['id', 'display_cents'];

    protected $casts = ['name' => 'array', 'description' => 'array', 'featured' => 'boolean', 'is_new' => 'boolean', 'published_at' => 'datetime'];

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderBy('position');
    }

    public function values(): HasMany
    {
        return $this->hasMany(ProductAttributeValue::class);
    }

    public const PUBLICATION_DUE = "products.status = 'published' AND products.published_at <= ?";

    public const MISSING_ATTRIBUTES = <<<'SQL'
        FROM category_attributes ca
        WHERE ca.category_id = products.category_id AND ca.required
        AND NOT EXISTS (SELECT 1 FROM product_attribute_values v
            WHERE v.product_id = products.id AND v.attribute_id = ca.attribute_id)
        SQL;

    /** Each condition must hold before publishing, regardless of the current status. */
    public static function publicationRequirements(): array
    {
        $categories = Category::active()->select('categories.id')->toSql();

        return [
            'image' => 'EXISTS (SELECT 1 FROM product_images WHERE product_id = products.id)',
            'brand' => 'EXISTS (SELECT 1 FROM brands WHERE id = products.brand_id AND active)',
            'category' => "products.category_id IN ($categories)",
            'english_name' => "coalesce(length(trim(products.name->>'en')), 0) > 0 AND jsonb_typeof(products.name->'en') = 'string'",
            'attributes' => 'NOT EXISTS (SELECT 1 '.self::MISSING_ATTRIBUTES.')',
        ];
    }

    public function scopeMatchingNameOrSku(Builder $query, string $term): Builder
    {
        return $query->whereRaw("strpos(lower(concat_ws(' ', sku, name->>'en', name->>'es', name->>'pt-BR')), lower(?)) > 0", [$term]);
    }

    public function scopeReady(Builder $query): Builder
    {
        foreach (self::publicationRequirements() as $condition) {
            $query->whereRaw($condition);
        }

        return $query;
    }

    public function scopeVisible(Builder $query): Builder
    {
        return $query->ready()->whereRaw(self::PUBLICATION_DUE, [now()]);
    }

    public function publish(): void
    {
        DB::transaction(function () {
            if (! static::ready()->whereKey($this->id)->lockForUpdate()->first()) {
                throw ValidationException::withMessages(['product' => ['The product is incomplete or inactive.']]);
            }
            $this->update(['published_at' => now(), 'status' => 'published']);
        });
    }

    public function card(): array
    {
        $image = $this->images->first();
        $locale = app()->getLocale();

        return [
            'id' => $this->slug, 'name' => $this->name[$locale] ?? $this->name['en'],
            'description' => $this->description[$locale] ?? $this->description['en'] ?? '',
            'brand' => $this->brand->name, 'image' => $image->path,
            'alt' => $image->alt[$locale] ?? $image->alt['en'] ?? '',
            'cents' => $this->price_cents, 'amount' => $this->display_cents,
            'saving' => $this->discount, 'fresh' => $this->is_new,
        ];
    }

    public function details(): array
    {
        $locale = app()->getLocale();
        $translate = static fn (?array $text) => $text[$locale] ?? $text['en'] ?? '';
        $values = $this->values->keyBy('attribute_id');
        $specifications = [];
        foreach ($this->category->specifications as $attribute) {
            $entry = $values->get($attribute->id);
            if (! $entry) {
                continue;
            }
            $value = match ($attribute->type) {
                'select' => $translate($entry->option->name),
                'boolean' => $entry->boolean_value,
                'number' => $entry->number_value,
                'text' => $translate($entry->text_value),
            };
            if ($value !== null && $value !== '') {
                $specifications[] = [
                    'name' => $translate($attribute->name),
                    'type' => $attribute->type,
                    'value' => $value,
                    'unit' => $attribute->unit,
                ];
            }
        }

        return $this->card() + [
            'sku' => $this->sku,
            'category' => ['slug' => $this->category->slug, 'name' => $translate($this->category->name)],
            'gallery' => $this->images->map(fn ($image) => [
                'path' => $image->path,
                'alt' => $translate($image->alt),
            ]),
            'specifications' => $specifications,
        ];
    }
}
