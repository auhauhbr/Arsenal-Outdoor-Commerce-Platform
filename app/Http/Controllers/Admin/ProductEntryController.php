<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\ProductEntryRequest;
use App\Http\Requests\ProductIndexRequest;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\ProductAttributes;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class ProductEntryController extends Controller
{
    public function __construct(private ProductAttributes $attributes) {}

    public function form(ProductIndexRequest $request, string $language, ?Product $product = null): Response
    {
        $product?->load('values.option', 'images');
        $readonly = $request->routeIs('*.show');

        return Inertia::render('Admin/ProductEntry', [
            'staff' => $request->user()->staffIdentity(),
            'selection' => (object) $request->validated(),
            'readonly' => $readonly,
            'canEdit' => ! $product || $request->user()->can('edit-product', $product),
            'entry' => $product ? $product->only(['id', 'sku', 'slug', 'name', 'description', 'status',
                'brand_id', 'category_id', 'price_cents', 'discount', 'display_cents']) + [
                    'values' => (object) $this->attributes->fields($product),
                    'images' => $product->images->pluck('path'),
                ] : null,
            'brands' => Brand::orderBy('name')->get(['id', 'name']),
            'categories' => Category::with('specifications.options')
                ->when($readonly, fn ($query) => $query->whereKey($product->category_id))
                ->orderBy('position')->get(['id', 'name']),
            'images' => $readonly ? [] : ProductImage::available(),
        ]);
    }

    public function save(ProductEntryRequest $request, string $language, ?Product $product = null): RedirectResponse
    {
        $data = $request->validated();
        try {
            DB::transaction(function () use ($data, $product) {
                DB::statement('LOCK TABLE brands, categories IN SHARE MODE');
                DB::statement('LOCK TABLE products IN ROW EXCLUSIVE MODE');
                if ($product) {
                    $entry = Product::with('values.option', 'images')->lockForUpdate()->findOrFail($product->id);
                    Gate::authorize('edit-product', $entry);
                } else {
                    $entry = new Product(['status' => 'draft', 'discount' => 0, 'name' => [], 'description' => []]);
                }
                $rows = $this->attributes->prepare($entry, $data['category_id'], $data['values'] ?? [], $data['discard'] ?? []);
                $entry->fill(Arr::only($data, ['sku', 'slug', 'category_id', 'brand_id', 'price_cents', 'discount']));
                foreach (['name', 'description'] as $field) {
                    $entry->$field = array_filter($data[$field] ?? $entry->$field, fn ($text) => filled($text));
                }
                if ($entry->discount && $entry->price_cents === null) {
                    throw ValidationException::withMessages(['price_cents' => __('directory.discount')]);
                }
                if ($entry->status === 'published' && blank($entry->name['en'] ?? null)) {
                    throw ValidationException::withMessages(['name.en' => __('directory.required')]);
                }

                // A chave composta exige remover os vínculos antes de trocar a categoria.
                if ($entry->exists && $entry->values->isNotEmpty()) {
                    $keep = $entry->isDirty('category_id') ? [] : array_column($rows, 'attribute_id');
                    $entry->values()->whereNotIn('attribute_id', $keep)->delete();
                }
                $entry->updated_at = now();
                $entry->save();
                if ($rows) {
                    $entry->values()->upsert($rows, ['product_id', 'attribute_id']);
                }
                $images = $entry->images;
                $position = $images->isEmpty() ? 0 : $images->max('position') + 1;
                foreach (array_diff($data['images'] ?? [], $images->pluck('path')->all()) as $path) {
                    $entry->images()->create(['path' => $path, 'position' => $position++, 'alt' => $entry->name]);
                }
                if ($entry->status === 'published' && ! Product::ready()->whereKey($entry->id)->exists()) {
                    throw ValidationException::withMessages(['product' => __('directory.published')]);
                }
            }, 3);
        } catch (UniqueConstraintViolationException $error) {
            if (str_contains($error->getMessage(), 'products_sku_key')) {
                throw ValidationException::withMessages(['sku' => __('directory.sku')]);
            }
            if (str_contains($error->getMessage(), 'products_slug_key')) {
                throw ValidationException::withMessages(['slug' => __('directory.duplicate')]);
            }
            throw $error;
        }

        return to_route('admin.products.index', ['language' => $language] + $request->query())
            ->with('notice', __('directory.'.($product ? 'edit' : 'created')));
    }
}
