<?php

use App\Models\Product;
use Database\Seeders\CatalogSeeder;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->seed(CatalogSeeder::class);
});

it('shows a localized published product without private fields', function ($language, $name, $material) {
    $this->get("/$language/products/boot")->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('Product')->where('product.name', $name)->where('product.sku', 'ARS-BOOT')
        ->where('product.amount', 9799)->missing('product.status')->missing('product.created_at')
        ->has('product.gallery', 1)->where('product.gallery.0.alt', $name)
        ->where('product.specifications.0.value', $material)->has('related', 0));
})->with([
    ['en', 'Summit Mid Waterproof Hiking Boots', 'Leather'],
    ['es', 'Botas impermeables Summit Mid', 'Cuero'],
    ['pt-br', 'Botas impermeáveis de trilha Summit Mid', 'Couro'],
]);

it('rejects missing and hidden products', function ($status) {
    if ($status !== 'missing') {
        Product::whereSlug('shirt')->update(['status' => $status]);
    }
    $this->get('/en/products/'.($status === 'missing' ? 'unknown' : 'shirt'))->assertNotFound();
})->with(['draft', 'archived', 'missing']);

it('orders images and category specifications and preserves false', function () {
    $shirt = Product::whereSlug('shirt')->firstOrFail();
    $shirt->images()->create(['path' => '/images/departments/clothing.webp', 'position' => 2, 'alt' => ['en' => 'Fabric']]);
    $shirt->values()->whereHas('attribute', fn ($q) => $q->whereSlug('color'))->delete();
    $shirt->category->specifications()->updateExistingPivot($shirt->category->specifications->first()->id, ['position' => 12]);
    $this->get('/pt-br/products/shirt')->assertInertia(fn (Assert $page) => $page
        ->where('product.gallery.1.alt', 'Fabric')->has('product.specifications', 4)
        ->where('product.specifications.0.name', 'Peso')->where('product.specifications.0.unit', 'g')
        ->where('product.specifications.1.value', false)->where('product.specifications.2.value', 'Lavar à máquina')
        ->where('product.specifications.3.name', 'Material'));
});

it('only includes other visible products of the same category', function () {
    Product::whereSlug('cap')->update(['status' => 'draft']);
    $this->get('/en/products/shirt')->assertInertia(fn (Assert $page) => $page
        ->has('related', 1)->where('related.0.id', 'jacket'));
});
