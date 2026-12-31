<?php

namespace App\Http\Controllers\Admin;

use App\CatalogHealthQuery;
use App\Http\Controllers\Controller;
use App\Http\Requests\ProductIndexRequest;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class ProductIndexController extends Controller
{
    public function __invoke(ProductIndexRequest $request, CatalogHealthQuery $catalog): Response|RedirectResponse
    {
        $filters = $request->validated();
        $locale = app()->getLocale();
        $label = "coalesce(nullif(trim(name->>?), ''), nullif(trim(name->>'en'), ''), '—')";
        $query = Product::query()->from('products as listed')->select('listed.*')
            ->selectRaw("$label as label", [$locale])
            ->addSelect(['visible' => Product::visible()->selectRaw('true')->whereColumn('products.id', 'listed.id')])
            ->with(['brand:id,name', 'category:id,name', 'images' => fn ($images) => $images->limit(1)]);

        foreach (['category' => 'category_id', 'brand' => 'brand_id', 'status' => 'status'] as $key => $column) {
            if (isset($filters[$key])) {
                $query->where($column, $filters[$key]);
            }
        }
        if (isset($filters['q'])) {
            $query->matchingNameOrSku($filters['q']);
        }
        foreach (['min' => '>=', 'max' => '<='] as $key => $operator) {
            if (isset($filters[$key])) {
                $query->where('display_cents', $operator, $filters[$key]);
            }
        }
        if (isset($filters['sale'])) {
            $query->where('discount', '>', 0);
        }

        [$sort, $direction] = explode('-', $filters['sort'] ?? 'updated-desc');
        $column = match ($sort) {
            'name' => "lower($label)",
            'price' => 'display_cents',
            'updated' => 'updated_at',
        };
        $page = $query->orderByRaw("$column $direction NULLS LAST", $sort === 'name' ? [$locale] : [])->orderBy('id')
            ->paginate((int) ($filters['perPage'] ?? 12), page: (int) ($filters['page'] ?? 1));
        if ($page->currentPage() > $page->lastPage()) {
            return to_route('admin.products.index', [
                'language' => $request->route('language'), ...$filters, 'page' => $page->lastPage(),
            ]);
        }

        return Inertia::render('Admin/Products', [
            'staff' => $request->user()->staffIdentity(),
            'selection' => (object) $filters,
            'notice' => session('notice'),
            'products' => [
                'current' => $page->currentPage(), 'last' => $page->lastPage(), 'total' => $page->total(),
                'items' => $page->getCollection()->map(fn (Product $product) => [
                    'canEdit' => $request->user()->can('edit-product', $product),
                    'id' => $product->id, 'sku' => $product->sku, 'name' => $product->label,
                    'image' => $product->images->first()?->path, 'brand' => $product->brand->name,
                    'category' => $product->category->name[$locale] ?? $product->category->name['en'] ?? '—',
                    'status' => $product->status, 'publicSlug' => $product->visible ? $product->slug : null,
                    'cents' => $product->price_cents, 'amount' => $product->display_cents, 'saving' => $product->discount,
                    'updated' => $product->updated_at?->toISOString(),
                ]),
            ],
        ] + $catalog->groups());
    }
}
