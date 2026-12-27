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

    public function scopeReady(Builder $query): Builder
    {
        return $query->whereHas('images')
            ->whereHas('brand', fn ($q) => $q->where('active', true))
            ->whereHas('category', fn ($q) => $q->active())
            ->whereRaw("coalesce(length(trim(products.name->>'en')),0) > 0")
            ->whereRaw('NOT EXISTS (
                SELECT 1 FROM category_attributes ca
                WHERE ca.category_id = products.category_id AND ca.required
                AND NOT EXISTS (SELECT 1 FROM product_attribute_values v
                    WHERE v.product_id = products.id AND v.attribute_id = ca.attribute_id)
            )');
    }

    public function scopeVisible(Builder $query): Builder
    {
        return $query->ready()->where('status', 'published')->where('published_at', '<=', now());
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
}
