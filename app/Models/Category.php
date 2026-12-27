<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class Category extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'description', 'position'];

    protected $casts = ['name' => 'array', 'description' => 'array', 'active' => 'boolean'];

    public const DEFAULT_IMAGE = '/mark.svg';

    public static function images(): array
    {
        return [self::DEFAULT_IMAGE, ...array_map(
            fn ($path) => '/images/departments/'.basename($path),
            glob(public_path('images/departments/*.webp'))
        )];
    }

    public static function highlights(): array
    {
        return ['/images/camping.webp', '/images/fishing.webp', '/images/footwear.webp'];
    }

    protected static function booted(): void
    {
        static::saving(function (Category $category) {
            if ($category->isDirty('parent_id')) {
                $category->assertParent($category->parent_id);
            }
        });
    }

    public function assertParent(?int $parent): void
    {
        if ($parent === null) {
            return;
        }

        $ancestors = DB::selectOne('WITH RECURSIVE ancestors AS (
            SELECT id, parent_id FROM categories WHERE id = ?
            UNION SELECT c.id, c.parent_id FROM categories c JOIN ancestors a ON c.id = a.parent_id
        ) SELECT count(*) AS total, bool_or(id = ?::bigint) AS cycle FROM ancestors', [$parent, $this->id]);
        if (! $ancestors->total || $ancestors->cycle) {
            throw ValidationException::withMessages(['parent_id' => __('directory.invalid_parent')]);
        }
    }

    public static function activeIds(): string
    {
        return 'WITH RECURSIVE tree AS (
            SELECT id FROM categories WHERE active AND parent_id IS NULL
            UNION ALL SELECT c.id FROM categories c JOIN tree t ON t.id = c.parent_id WHERE c.active
        ) SELECT id FROM tree';
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->whereRaw('categories.id IN ('.self::activeIds().')');
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('position');
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    public function specifications(): BelongsToMany
    {
        return $this->belongsToMany(CatalogAttribute::class, 'category_attributes', 'category_id', 'attribute_id')
            ->withPivot(['required', 'filterable', 'comparable', 'position'])->orderByPivot('position')->orderBy('attributes.id');
    }

    public static function navigation(): array
    {
        $locale = app()->getLocale();

        return self::active()->orderBy('position')->orderBy('id')->get()->map(fn (self $category) => [
            'slug' => $category->slug, 'name' => $category->name[$locale] ?? $category->name['en'],
            'description' => $category->description[$locale] ?? $category->description['en'] ?? '',
            'image' => $category->image, 'highlight' => $category->highlight_image,
        ])->all();
    }
}
