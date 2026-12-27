<?php

use App\Models\CatalogAttribute;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\CatalogSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    $this->actingAs(User::factory()->create(['active' => true, 'admin_role' => 'admin']), 'admin');
});

function attributePreview(CatalogAttribute $item, array $data): array
{
    return test()->getJson("/en/admin/attributes/$item->id/impact?".http_build_query($data))->assertOk()->json();
}

function attributeChange(CatalogAttribute $item, array $data, ?array $preview = null)
{
    $preview ??= attributePreview($item, $data);

    return test()->patch("/en/admin/attributes/$item->id/changes", $data + ['token' => $preview['token']]);
}

it('creates translated definitions, protects the slug and limits units to numbers', function (string $type) {
    $url = '/pt-br/admin/attributes';
    $data = ['slug' => 'depth', 'name' => ['en' => 'Depth', 'pt-BR' => 'Profundidade', 'es' => ' '], 'type' => $type];
    if ($type === 'number') {
        $data['unit'] = 'm';
    } else {
        $this->post($url, $data + ['unit' => 'm'])->assertSessionHasErrors('unit');
    }
    $this->post($url, $data)->assertSessionHasNoErrors();
    $item = CatalogAttribute::sole();
    expect($item->type)->toBe($type)->and($item->unit)->toBe($data['unit'] ?? null)->and($item->name)->not->toHaveKey('es');
    $this->post($url, $data)->assertSessionHasErrors('slug');
    $this->get($url)->assertInertia(fn ($page) => $page->where('entries.items.0.label', 'Profundidade'));
    $this->get('/es/admin/attributes')->assertInertia(fn ($page) => $page->where('entries.items.0.label', 'Depth'));
    $this->put("$url/$item->id", ['name' => ['en' => 'Updated'], 'slug' => 'new'])->assertSessionHasErrors('slug');
    $this->put("$url/$item->id?kind=$type", ['name' => ['en' => 'Updated']])->assertRedirect("$url/$item->id?kind=$type");
    expect($item->refresh()->name['pt-BR'])->toBe('Profundidade')->and($item->name['en'])->toBe('Updated');
    if ($type !== 'select') {
        $this->post("$url/$item->id/options", ['slug' => 'blue', 'name' => ['en' => 'Blue']])->assertSessionHasErrors('name');
    }
    $change = ['operation' => 'structure', 'type' => $type === 'text' ? 'boolean' : 'text'];
    attributeChange($item, $change)->assertSessionHasNoErrors();
    expect($item->refresh()->type)->toBe($change['type'])->and($item->unit)->toBeNull();
    attributeChange($item, ['operation' => 'deleteAttribute'])->assertSessionHasNoErrors();
    $this->assertModelMissing($item);
})->with(CatalogAttribute::TYPES);

it('rejects collisions with public facets and malformed definitions', function () {
    $url = '/en/admin/attributes';
    foreach (['category', 'brand', 'filters', 'sort', 'page', 'bad slug', str_repeat('a', 81)] as $slug) {
        $this->post($url, ['name' => ['en' => 'Test'], 'slug' => $slug, 'type' => 'number'])->assertSessionHasErrors('slug');
    }
    $this->post($url, ['name' => ['es' => 'Test'], 'slug' => 'depth', 'type' => 'invalid'])->assertSessionHasErrors(['type', 'name.en']);
    $this->assertDatabaseCount('attributes', 0);
});

it('scopes options, preserves identifiers and refuses to cascade deletes', function () {
    $this->seed(CatalogSeeder::class);
    $item = CatalogAttribute::whereSlug('material')->firstOrFail();
    $color = CatalogAttribute::whereSlug('color')->firstOrFail();
    $url = "/en/admin/attributes/$item->id/options";
    $data = ['name' => ['en' => 'Wool'], 'slug' => 'wool'];
    $this->post($url, $data)->assertSessionHasNoErrors();
    $option = $item->options()->whereSlug('wool')->firstOrFail();
    $this->post($url, $data)->assertSessionHasErrors('slug');
    $this->post("/en/admin/attributes/$color->id/options", $data)->assertSessionHasNoErrors();
    $this->put("/en/admin/attributes/$color->id/options/$option->id", ['name' => ['en' => 'Other']])->assertNotFound();
    $this->put("$url/$option->id", ['name' => ['en' => 'Wool', 'es' => 'Lana']])->assertSessionHasNoErrors();
    expect($option->refresh()->name['es'])->toBe('Lana');
    attributeChange($item, ['operation' => 'removeOption', 'option_id' => $option->id])->assertSessionHasNoErrors();
    $this->assertModelMissing($option);
    $leather = $item->options()->whereSlug('leather')->firstOrFail();
    foreach ([['operation' => 'removeOption', 'option_id' => $leather->id], ['operation' => 'deleteAttribute'], ['operation' => 'structure', 'type' => 'text']] as $data) {
        $preview = attributePreview($item, $data);
        expect($preview['blocked'])->not->toBeNull();
        attributeChange($item, $data, $preview)->assertSessionHasErrors('impact');
    }
    expect($leather->values()->count())->toBeGreaterThan(0);
});

it('lets editors translate names and options but rejects structural requests', function () {
    $this->seed(CatalogSeeder::class);
    $item = CatalogAttribute::whereSlug('material')->firstOrFail();
    $option = $item->options()->first();
    $this->actingAsGuest('admin')->get('/en/admin/attributes')->assertRedirect('/en/admin/login');
    $this->actingAs(User::factory()->create(['admin_role' => 'editor', 'active' => true]), 'admin');
    $url = "/en/admin/attributes/$item->id";
    $name = ['name' => ['en' => 'Edited']];
    $this->get($url)->assertInertia(fn ($page) => $page->where('manage', false)->has('item.options'));
    $this->get('/en/admin/categories/'.$item->categories()->first()->id)->assertInertia(fn ($page) => $page->has('specifications.linked')->where('manage', false));
    $this->get('/en/admin/attributes/create')->assertForbidden();
    $this->post('/en/admin/attributes', $name)->assertForbidden();
    $this->put($url, $name)->assertSessionHasNoErrors();
    $this->put("$url/options/$option->id", $name)->assertSessionHasNoErrors();
    $this->put($url, $name + ['type' => 'number'])->assertForbidden();
    $this->put("$url/options/$option->id", $name + ['slug' => 'new'])->assertForbidden();
    $this->post("$url/options", $name)->assertForbidden();
    $this->getJson("$url/impact?operation=deleteAttribute")->assertForbidden();
    $this->patch("$url/changes", ['operation' => 'up'])->assertForbidden();
    $item->update(['slug' => 'forged', 'type' => 'text']);
    expect($item->refresh()->type)->toBe('select')->and($item->slug)->toBe('material')
        ->and($item->name['en'])->toBe('Edited')->and($option->refresh()->name['en'])->toBe('Edited');
});

it('applies requirements only in the selected category and recalculates health without republishing', function () {
    $this->seed(CatalogSeeder::class);
    $boot = Product::whereSlug('boot')->first();
    $category = $boot->category;
    $item = CatalogAttribute::whereSlug('care')->first();
    $attach = ['operation' => 'attach', 'category_id' => $category->id, 'required' => false, 'filterable' => false, 'comparable' => true];
    attributeChange($item, $attach)->assertSessionHasNoErrors();
    $change = ['operation' => 'configure', 'category_id' => $category->id, 'field' => 'required', 'enabled' => true];
    $preview = attributePreview($item, $change);
    expect($preview['lost'])->toBe($category->products()->count())->and($preview['missing'])->toBe($preview['lost'])->and($preview['incomplete'])->toBe($preview['lost']);
    $this->patch("/en/admin/attributes/$item->id/changes", $change)->assertSessionHasErrors('token');
    attributeChange($item, $change, $preview)->assertSessionHasNoErrors();
    expect($item->categories()->wherePivot('required', true)->count())->toBe(1)->and($boot->refresh()->status)->toBe('published');
    $this->get('/en/products/boot')->assertNotFound();
    $this->get('/en/admin/catalog-health?issue=attributes')->assertInertia(fn ($page) => $page->where('products.total', $preview['lost']));
    $this->get('/en/admin')->assertInertia(fn ($page) => $page->where('health.hidden', $preview['lost']));
    $boot->images()->delete();
    $change['enabled'] = false;
    $after = attributePreview($item, $change);
    expect($after['gained'])->toBe($preview['lost'] - 1);
    attributeChange($item, $change, $after)->assertSessionHasNoErrors();
    expect(Product::visible()->count())->toBe(11);
    $this->get('/en/admin/catalog-health?issue=image')->assertInertia(fn ($page) => $page->where('products.total', 1));
    attributeChange($item, ['operation' => 'detach', 'category_id' => $category->id])->assertSessionHasNoErrors();
    expect($item->categories()->count())->toBe(1);
});

it('counts false and numeric zero as values and refreshes public facets', function (string $slug, string $field, mixed $value, string $token) {
    $this->seed(CatalogSeeder::class);
    $item = CatalogAttribute::whereSlug($slug)->first();
    $row = $item->values()->first();
    $row->update([$field => $value]);
    $category = $row->category_id;
    $change = ['operation' => 'configure', 'category_id' => $category, 'field' => 'required', 'enabled' => true];
    $preview = attributePreview($item, $change);
    expect($preview['filled'])->toBeGreaterThan(0);
    attributeChange($item, $change, $preview)->assertSessionHasNoErrors();
    expect(Product::visible()->whereKey($row->product_id)->exists())->toBeTrue();
    $this->get("/en/catalog?filters[$slug][]=$token")->assertInertia(fn ($page) => $page->where('products.total', fn ($total) => $total > 0));
    $change['field'] = 'filterable';
    $change['enabled'] = false;
    $filter = attributePreview($item, $change);
    expect($filter['filter_products'])->toBeGreaterThan(0)->and($filter['lost'])->toBe(0);
    attributeChange($item, $change, $filter)->assertSessionHasNoErrors();
    expect(DB::table('catalog_facets')->where('product_id', $row->product_id)->where('facet', $slug)->exists())->toBeFalse();
    $blocked = [['operation' => 'detach', 'category_id' => $category], ['operation' => 'structure', 'type' => 'text']];
    if ($slug === 'weight') {
        $blocked[] = ['operation' => 'structure', 'type' => 'number', 'unit' => 'kg'];
    }
    foreach ($blocked as $action) {
        attributeChange($item, $action)->assertSessionHasErrors('impact');
    }
    expect($row->refresh()->$field)->toBe($value)->and($item->refresh()->unit)->toBe($slug === 'weight' ? 'g' : null);
})->with([['weight', 'number_value', '0.0000', '0'], ['waterproof', 'boolean_value', false, 'false']]);

it('detects stale previews and serializes competing configuration changes', function () {
    $this->seed(CatalogSeeder::class);
    $item = CatalogAttribute::whereSlug('care')->first();
    $category = Category::factory()->create();
    $data = ['operation' => 'attach', 'category_id' => $category->id, 'required' => true, 'filterable' => true, 'comparable' => true];
    $preview = attributePreview($item, $data);
    attributeChange($item, array_replace($data, ['comparable' => false]), $preview)->assertSessionHasErrors('impact');
    Product::factory()->for($category)->published()->create();
    attributeChange($item, $data, $preview)->assertSessionHasErrors('impact');
    attributeChange($item, $data)->assertSessionHasNoErrors();
    config(['database.connections.attribute_writer' => config('database.connections.pgsql')]);
    $writer = DB::connection('attribute_writer');
    try {
        expect(fn () => $writer->transaction(fn () => $writer->statement('LOCK TABLE category_attributes IN ROW EXCLUSIVE MODE NOWAIT')))->toThrow(QueryException::class, '55P03');
    } finally {
        DB::purge('attribute_writer');
    }
});

it('orders category attributes independently and preserves custom data after seeding', function () {
    $this->seed(CatalogSeeder::class);
    $item = CatalogAttribute::whereSlug('material')->first();
    $category = $item->categories()->first();
    $option = $item->options()->first();
    $url = "/en/admin/attributes/$item->id";
    $this->put($url, ['name' => ['en' => 'Materials']])->assertSessionHasNoErrors();
    $this->put("$url/options/$option->id", ['name' => ['en' => 'Option']])->assertSessionHasNoErrors();
    $this->patch("$url/changes", ['operation' => 'down', 'category_id' => $category->id])->assertSessionHasNoErrors();
    $this->seed();
    expect($item->refresh()->name['en'])->toBe('Materials')->and($option->refresh()->name['en'])->toBe('Option')
        ->and($category->specifications[1]->id)->toBe($item->id)->and($item->categories()->wherePivot('position', 1)->count())->toBe(1);
});

it('filters and paginates unused attributes with stable ordering', function () {
    $this->seed(CatalogSeeder::class);
    $url = '/en/admin/attributes';
    foreach (range(1, 17) as $id) {
        $this->post($url, ['name' => ['en' => 'New', 'es' => 'Nuevo'], 'slug' => 'test-'.$id, 'type' => 'text'])->assertSessionHasNoErrors();
    }
    $this->get("$url?q=nuevo&kind=text&linked=0&used=0&page=2&sort=products")->assertInertia(fn ($page) => $page
        ->where('entries.total', 17)->where('entries.items.0.slug', 'test-16')->where('selection.linked', '0'));
    $category = Category::whereSlug('clothing')->first();
    $this->get("$url?category=$category->id&linked=1&used=1")->assertInertia(fn ($page) => $page->where('entries.total', 5));
    $this->getJson("$url?sort=forged")->assertUnprocessable();
});

it('keeps numeric facet keys and decimal precision through the public catalog', function () {
    $category = Category::factory()->create();
    $product = Product::factory()->for($category)->published()->create();
    $this->post('/en/admin/attributes', ['name' => ['en' => 'Measure'], 'slug' => '0', 'type' => 'number', 'unit' => 'mm'])->assertSessionHasNoErrors();
    $item = CatalogAttribute::sole();
    attributeChange($item, ['operation' => 'attach', 'category_id' => $category->id, 'required' => false, 'filterable' => true, 'comparable' => false])->assertSessionHasNoErrors();
    $product->values()->create(['category_id' => $category->id, 'attribute_id' => $item->id, 'type' => 'number', 'number_value' => '123.4567']);
    $this->get('/en/catalog?filters[0][]=123.4567')->assertInertia(fn ($page) => $page->where('products.total', 1));
    $this->get('/en/products/'.$product->slug)->assertInertia(fn ($page) => $page->where('product.specifications.0.value', '123.4567'));
});

it('keeps category and option query counts constant as the directory grows', function () {
    $this->seed(CatalogSeeder::class);
    $category = Category::whereSlug('clothing')->first();
    $measure = function () use ($category) {
        DB::enableQueryLog();
        DB::flushQueryLog();
        $this->get('/en/admin/attributes')->assertOk();
        $this->get('/en/admin/categories/'.$category->id)->assertOk();
        $count = count(DB::getQueryLog());
        DB::disableQueryLog();

        return $count;
    };
    $initial = $measure();
    foreach (range(1, 5) as $i) {
        $this->post('/en/admin/attributes', ['name' => ['en' => 'Extra'], 'type' => 'select', 'slug' => 'extra-'.$i])->assertSessionHasNoErrors();
        $item = CatalogAttribute::whereSlug('extra-'.$i)->firstOrFail();
        $this->post("/en/admin/attributes/$item->id/options", ['name' => ['en' => 'Small'], 'slug' => 'small'])->assertSessionHasNoErrors();
        $category->specifications()->attach($item->id);
    }
    expect($measure())->toBe($initial);
});
