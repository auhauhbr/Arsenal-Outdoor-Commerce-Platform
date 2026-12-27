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

it('filters the public collection', function (string $suffix, int $count) {
    $this->get('/en/catalog'.$suffix)->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('Catalog')->where('products.total', $count)->has('products.items', $count));
})->with([
    ['/camping', 3],
    ['?filters[category][]=clothing&filters[category][]=camping', 6],
    ['?filters[brand][]=ironwood', 3],
    ['?filters[material][]=cotton', 2],
    ['?filters[waterproof][]=false', 5],
    ['?filters[weight][]=95', 1],
    ['?filters[care][]=Hand%20wash', 2],
    ['?sale=1', 4],
    ['?min=9799&max=9799', 1],
    ['?q=Ironwood%20boots', 1],
    ['?filters[brand][]=ironwood&filters[material][]=plastic', 0],
    ['?filters[brand][]=ironwood&filters[brand][]=north-fork&filters[material][]=steel', 2],
]);

it('counts distinct products and ignores only the group being counted', function () {
    Product::whereSlug('cup')->first()->images()->create(['path' => '/images/gear/lantern.webp', 'alt' => ['en' => 'Detail'], 'position' => 1]);
    $response = $this->get('/en/catalog?filters[brand][]=north-fork&filters[material][]=steel');
    $groups = collect($response->viewData('page')['props']['groups'])->keyBy('key');
    expect(collect($groups['brand']['options'])->pluck('count', 'value')->only(['ironwood', 'north-fork', 'ozark-field'])->all())
        ->toEqual(['ironwood' => 1, 'north-fork' => 1, 'ozark-field' => 1])
        ->and(collect($groups['material']['options'])->sum('count'))->toBe(3)
        ->and(collect($groups['category']['options'])->sum('count'))->toBe(1);
});
