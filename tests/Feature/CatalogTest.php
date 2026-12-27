<?php

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use Database\Seeders\CatalogSeeder;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->seed(CatalogSeeder::class);
});

it('preserves the approved home shelves and localized card data', function () {
    $this->get('/pt-br')->assertInertia(fn (Assert $page) => $page
        ->has('featured', 12)->has('arrivals', 6)->has('camp', 6)->has('departments', 8)
        ->where('featured.0.name', 'Botas impermeáveis de trilha Summit Mid')
        ->where('featured.0.amount', 9799)->where('camp.0.id', 'cup')
        ->where('departments.1.name', 'Pesca'));
});

it('never exposes hidden products through lists, search, facets or shelves', function (string $reason) {
    $product = Product::whereSlug('pack')->firstOrFail();
    match ($reason) {
        'inactive' => $product->brand->update(['active' => false]),
        'scheduled' => $product->update(['published_at' => now()->addDay()]),
        default => $product->update(['status' => $reason]),
    };
    $this->get('/en')->assertInertia(function (Assert $page) {
        foreach (['featured', 'arrivals', 'camp'] as $shelf) {
            $page->where($shelf, fn ($items) => ! collect($items)->contains('id', 'pack'));
        }
    });
    $this->get('/en/catalog?q=timberline')->assertInertia(fn (Assert $page) => $page->where('products.total', 0));
    $this->get('/en/catalog')->assertInertia(fn (Assert $page) => $page
        ->where('products.total', $reason === 'inactive' ? 9 : 11)
        ->where('groups', fn ($groups) => ! collect($groups)->pluck('options')->flatten(1)->contains('value', 'packs')));
})->with(['draft', 'archived', 'inactive', 'scheduled']);
