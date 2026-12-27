<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Inertia\Inertia;
use Inertia\Response;

class ProductController extends Controller
{
    public function __invoke(string $language, string $slug): Response
    {
        $product = Product::visible()->whereSlug($slug)
            ->with(['brand', 'images', 'category.specifications', 'values.option'])
            ->firstOrFail();

        $related = Product::visible()->where('category_id', $product->category_id)
            ->whereKeyNot($product->id)->with(['brand', 'images'])
            ->orderByDesc('featured')->orderBy('position')->orderBy('id')->limit(4)->get();

        return Inertia::render('Product', [
            'product' => $product->details(),
            'related' => $related->map->card(),
        ]);
    }
}
