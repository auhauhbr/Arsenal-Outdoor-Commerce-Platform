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
        'inactive' => $product->brand->forceFill(['active' => false])->save(),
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

it('sorts deterministically', function (string $sort, string $first) {
    $this->get('/en/catalog?sort='.$sort)->assertInertia(fn (Assert $page) => $page->where('products.items.0.id', $first));
})->with([
    ['featured', 'boot'], ['newest', 'pack'], ['name-asc', 'tent'], ['name-desc', 'pack'], ['price-asc', 'cap'], ['price-desc', 'cooler'],
]);

it('paginates tied prices without duplicates or extra queries per row', function () {
    $category = Category::factory()->create();
    $brand = Brand::factory()->create();
    Product::factory(37)->for($category)->for($brand)->published()->create(['price_cents' => 100]);
    DB::enableQueryLog();
    $url = '/en/catalog/'.$category->slug.'?sort=price-asc';
    $first = $this->get($url)->viewData('page')['props']['products'];
    $queries = count(DB::getQueryLog());
    DB::flushQueryLog();
    $second = $this->get($url.'&page=2')->viewData('page')['props']['products'];
    $third = $this->get($url.'&perPage=36')->viewData('page')['props']['products'];
    expect($first['last'])->toBe(4)->and($second['current'])->toBe(2)
        ->and(array_intersect(array_column($first['items'], 'id'), array_column($second['items'], 'id')))->toBeEmpty()
        ->and($third['items'])->toHaveCount(36)
        ->and(count(DB::getQueryLog()))->toBeLessThanOrEqual($queries * 2);
    $this->get($url.'&perPage=24')->assertInertia(fn (Assert $page) => $page->has('products.items', 24));
});

it('supports localized search, stable option identifiers and English fallback', function () {
    $this->get('/pt-br/catalog?q=binoculos')->assertInertia(fn (Assert $page) => $page
        ->where('products.items.0.name', 'Binóculos Ridge 10×42'));
    $this->get('/es/catalog/footwear?filters[material][]=leather')->assertInertia(fn (Assert $page) => $page
        ->where('products.items.0.name', 'Botas impermeables Summit Mid')
        ->where('products.items.0.description', 'Botas de cuero con tobillo acolchado y suela resistente.'));
    $product = Product::factory()->published()->create(['name' => ['en' => 'Winter gloves']]);
    $this->get('/es/catalog/'.$product->category->slug)->assertInertia(fn (Assert $page) => $page
        ->where('products.items.0.name', 'Winter gloves'));
});

it('rejects invalid parameters', function (string $query) {
    $this->get('/en/catalog?'.$query)->assertStatus(422);
})->with(['sort=random', 'perPage=100', 'page=-1', 'min=-2', 'min=300&max=50', 'filters[brand]=foo', 'filters[brand][]=invalid', 'filters[material][]=green', 'filters[unknown][]=no', 'q[]=bad', 'sale=0', 'debug=1']);

it('distinguishes active empty departments from inactive and unknown slugs', function () {
    $category = Category::factory()->create(['slug' => 'empty']);
    $this->get('/en/catalog/empty')->assertInertia(fn (Assert $page) => $page
        ->where('products.total', 0)->where('selection.filters.category.0', 'empty'));
    $category->forceFill(['active' => false])->save();
    $this->get('/en/catalog/empty')->assertNotFound();
    $this->get('/en/catalog/unknown')->assertNotFound();
});

it('returns consistent translations for filter options, category and language changes', function () {
    foreach (['en' => 'Leather', 'es' => 'Cuero', 'pt-br' => 'Couro'] as $path => $label) {
        $props = $this->get("/$path/catalog/footwear?filters[material][]=leather&sort=price-asc")->assertOk()->viewData('page')['props'];
        $material = collect($props['groups'])->firstWhere('key', 'material');
        expect(collect($material['options'])->firstWhere('value', 'leather')['label'])->toBe($label)
            ->and($props['products']['items'][0]['id'])->toBe('boot')
            ->and($props['selection']['sort'])->toBe('price-asc');
    }
});
