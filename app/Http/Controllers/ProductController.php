<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProductController extends Controller
{
    public function image(string $filename): StreamedResponse
    {
        $disk = Storage::disk('local');
        $path = 'products/'.$filename;
        abort_unless($disk->exists($path), 404);

        return $disk->response($path, null, [
            'Content-Type' => 'image/webp',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'public, max-age=31536000, immutable',
        ]);
    }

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
