<?php

use App\Enums\AdminRole;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\CatalogSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    $this->actingAs(User::factory()->create(['active' => true, 'admin_role' => AdminRole::Admin]), 'admin');
});

function categoryFields(array $overrides = []): array
{
    return array_replace([
        'name' => ['en' => 'Mountaineering', 'es' => 'Montañismo', 'pt-BR' => 'Montanhismo'],
        'description' => ['en' => 'Mountain gear', 'pt-BR' => 'Equipamento'],
        'position' => 7, 'image' => '/images/departments/packs.webp',
        'highlight_image' => '/images/camping.webp',
    ], $overrides);
}

it('manages a brand with a stable unique slug and preserves filters', function () {
    $url = '/pt-br/admin/brands';
    $fields = ['name' => 'Trail Gear', 'slug' => 'trail-gear', 'active' => true];
    $this->post($url, $fields)->assertRedirect($url);
    $brand = Brand::sole();
    $this->get("$url/$brand->id")->assertOk()->assertInertia(fn ($page) => $page->where('entry.name', 'Trail Gear'));
    $this->post($url, $fields)->assertSessionHasErrors(['slug' => 'Este slug já está em uso.']);
    $this->put("$url/$brand->id", ['slug' => 'new', 'name' => 'New'])->assertSessionHasErrors('slug');
    $this->put("$url/$brand->id?q=trail&state=active", ['name' => 'Trail Pro'])->assertRedirect("$url?q=trail&state=active");
    $this->get("$url?q=gear&state=active")->assertInertia(fn ($page) => $page
        ->where('entries.total', 1)->where('entries.items.0.label', 'Trail Pro')->where('selection.q', 'gear'));
    expect($brand->refresh()->slug)->toBe('trail-gear');
    $impact = $this->getJson("$url/$brand->id/impact?operation=delete")->assertOk()->assertJsonPath('deletable', true)->json();
    $this->delete("$url/$brand->id", ['token' => $impact['token']])->assertRedirect($url);
    $this->assertModelMissing($brand);
});

it('stores translated categories and allows only the local image collection', function () {
    $url = '/en/admin/categories';
    $fields = ['slug' => 'mountains', 'active' => true] + categoryFields();
    $this->post($url, array_replace($fields, ['image' => '/images/../private']))->assertSessionHasErrors('image');
    $this->post($url, array_replace($fields, ['highlight_image' => 'https://example.test/image']))->assertSessionHasErrors('highlight_image');
    $this->post($url, array_replace($fields, ['name' => ['es' => 'prueba']]))->assertSessionHasErrors('name.en');
    $this->post($url, $fields)->assertRedirect($url);
    $category = Category::sole();
    expect($category->name['es'])->toBe('Montañismo')->and($category->description['pt-BR'])->toBe('Equipamento');
    $this->get('/pt-br/admin/categories')->assertInertia(fn ($page) => $page->where('entries.items.0.label', 'Montanhismo'));
    $this->post($url, $fields)->assertSessionHasErrors('slug');
    $this->put("$url/$category->id", categoryFields(['name' => ['en' => 'Alpine'], 'highlight_image' => null]))->assertRedirect($url);
    expect($category->refresh()->name)->toBe(['en' => 'Alpine'])->and($category->highlight_image)->toBeNull()
        ->and($category->slug)->toBe('mountains');
    $token = $this->getJson("$url/$category->id/impact?operation=delete")->assertOk()->json('token');
    $this->delete("$url/$category->id", compact('token'))->assertRedirect($url);
    $this->assertModelMissing($category);
});

it('supports a minimal category with a numeric slug, English fallback and default image', function () {
    $parent = Category::factory()->create();
    Product::factory()->for($parent)->published()->create();
    $this->post('/es/admin/categories', [
        'slug' => '0', 'name' => ['en' => 'Zero'], 'parent_id' => $parent->id, 'position' => 0, 'active' => true,
    ])->assertRedirect('/es/admin/categories');
    $category = Category::whereSlug('0')->firstOrFail();
    expect($category->image)->toBe(Category::DEFAULT_IMAGE)->and($category->description)->toBe([])
        ->and($category->parent_id)->toBe($parent->id);
    $this->get('/es/catalog/0')->assertInertia(fn ($page) => $page
        ->where('products.total', 0)->where('selection.filters.category.0', '0'));
    $this->get('/es/admin/categories?view=tree&q=zero')->assertInertia(fn ($page) => $page
        ->where('entries.total', 2)->missing('entries.items.0.description'));
    $this->get("/es/admin/categories/$category->id")->assertInertia(fn ($page) => $page
        ->where('entry.label', 'Zero')->where('entry.visible_count', 0));
});

it('rechecks visibility inside a category branch and preserves its own states', function () {
    $root = Category::factory()->create();
    $child = Category::factory()->for($root, 'parent')->create();
    $inactive = Category::factory()->for($child, 'parent')->create(['active' => false]);
    $product = Product::factory()->for($root)->published()->create();
    Product::factory()->for($child)->published()->create();
    Product::factory()->for($child)->published()->create()->update(['published_at' => now()->addDay()]);
    Product::factory()->for($inactive)->create();
    $url = "/en/admin/categories/$root->id";
    $impact = $this->getJson("$url/impact?operation=deactivate")->assertOk()->assertJson([
        'direct' => 1, 'indirect' => 3, 'descendants' => 2, 'changed' => 1, 'visible' => 2, 'lost' => 2, 'gained' => 0,
    ])->json();
    $this->patch("$url/status", ['active' => false, 'token' => $impact['token']])->assertSessionHasNoErrors();
    expect($root->refresh()->active)->toBeFalse()->and($child->refresh()->active)->toBeTrue()
        ->and($inactive->refresh()->active)->toBeFalse()->and(Product::visible()->count())->toBe(0);
    $this->get('/en/admin/categories?state=inherited')->assertInertia(fn ($page) => $page->where('entries.total', 1)
        ->where('entries.items.0.id', $child->id)->where('entries.items.0.effective', false));
    $this->get('/en/admin/categories?state=inherited&view=tree')->assertInertia(fn ($page) => $page->where('entries.total', 2));
    $impact = $this->getJson("$url/impact?operation=activate")->assertOk()->assertJsonPath('gained', 2)->json();
    $product->images()->delete();
    $this->patch("$url/status", ['active' => true, 'token' => $impact['token']])->assertSessionHasErrors('impact');
    expect($root->refresh()->active)->toBeFalse();
    $impact = $this->getJson("$url/impact?operation=activate")->assertJsonPath('gained', 1)->json();
    $this->patch("$url/status", ['active' => true, 'token' => $impact['token']])->assertRedirect('/en/admin/categories');
    expect(Product::visible()->count())->toBe(1)->and(Product::whereStatus('published')->count())->toBe(3)
        ->and($inactive->refresh()->active)->toBeFalse();
});

it('limits editors to inactive creation and ordinary edits', function (string $directory) {
    $editor = User::factory()->create(['active' => true, 'admin_role' => AdminRole::Editor]);
    $this->actingAs($editor, 'admin');
    $category = $directory === 'categories';
    $base = "/es/admin/$directory";
    $fields = $category ? categoryFields() : ['name' => 'Trail'];
    $data = ['slug' => 'trail'] + $fields;
    $this->get($base)->assertInertia(fn ($page) => $page->where('canChangeStatus', false)->where('canDelete', false));
    $this->post($base, ['active' => true] + $data)->assertForbidden();
    $this->post($base, $data)->assertRedirect($base);
    $entry = $category ? Category::sole() : Brand::sole();
    $url = "$base/$entry->id";
    expect($entry->active)->toBeFalse();
    $this->get("$url/edit")->assertInertia(fn ($page) => $page->where('canMove', false)->where('readonly', false));
    $this->get($url)->assertOk();
    $this->put($url, ['active' => true] + $fields)->assertForbidden();
    $this->put($url, ['parent_id' => null] + $fields)->assertForbidden();
    $this->getJson("$url/impact?operation=activate")->assertForbidden();
    $this->patch("$url/status", ['active' => true])->assertForbidden();
    $this->delete($url)->assertForbidden();
    $fields['name'] = $category ? ['en' => 'Edited'] : 'Edited';
    $this->put($url, $fields)->assertRedirect($base);
    $entry->refresh();
    expect($entry->name)->toEqual($fields['name'])->and($entry->active)->toBeFalse();
    $entry->update(['slug' => 'forged', 'active' => true, 'parent_id' => 99, 'image' => 'forged']);
    expect($entry->refresh()->slug)->toBe('trail')->and($entry->active)->toBeFalse()
        ->and($entry->parent_id)->toBeNull()->and($entry->image)->not->toBe('forged');
})->with(['brands', 'categories']);

it('protects the directory from guests and deactivated staff', function () {
    $this->actingAsGuest('admin')->get('/en/admin/brands')->assertRedirect('/en/admin/login');
    $this->get('/es/admin/categories/987654/edit')->assertRedirect('/es/admin/login');
    $this->actingAs(User::factory()->create(['admin_role' => 'admin', 'active' => false]), 'admin')
        ->post('/en/admin/categories', categoryFields())->assertRedirect('/en/admin/login');
    $this->assertDatabaseCount('categories', 0);
});

it('rejects cycles even if an initially valid parent is concurrently moved into the branch', function () {
    $root = Category::factory()->create();
    $child = Category::factory()->for($root, 'parent')->create();
    $other = Category::factory()->create();
    $url = "/en/admin/categories/$root->id";
    foreach ([$root, $child] as $invalid) {
        $this->getJson("$url/impact?operation=move&parent_id=$invalid->id")
            ->assertUnprocessable()->assertJsonValidationErrors('parent_id');
    }
    $token = $this->getJson("$url/impact?operation=move&parent_id=$other->id")->assertOk()->json('token');
    $other->forceFill(['parent_id' => $child->id])->save();
    $this->put($url, categoryFields(['parent_id' => $other->id, 'token' => $token]))->assertSessionHasErrors('parent_id');
    expect($root->refresh()->parent_id)->toBeNull();
});

it('moves a branch only after confirmation and serializes concurrent hierarchy writers', function () {
    $root = Category::factory()->create();
    $child = Category::factory()->for($root, 'parent')->create();
    $other = Category::factory()->create(['active' => false]);
    $product = Product::factory()->for($child)->published()->create();
    $url = "/en/admin/categories/$root->id";
    $move = categoryFields(['parent_id' => $other->id]);
    $this->put($url, $move)->assertSessionHasErrors('token');
    $token = $this->getJson("$url/impact?operation=move&parent_id=$other->id")
        ->assertOk()->assertJson(['changed' => 1, 'lost' => 1, 'effective' => false])->json('token');
    $this->put($url, $move + compact('token'))->assertRedirect('/en/admin/categories');
    expect($root->refresh()->parent_id)->toBe($other->id)->and($product->refresh()->status)->toBe('published')
        ->and(Product::visible()->count())->toBe(0);
    // The outer test transaction still owns the locks from the successful move.
    config(['database.connections.catalog_writer' => config('database.connections.pgsql')]);
    $writer = DB::connection('catalog_writer');
    try {
        expect(fn () => $writer->transaction(fn () => $writer->statement('LOCK TABLE categories IN ROW EXCLUSIVE MODE NOWAIT')))
            ->toThrow(QueryException::class, '55P03');
    } finally {
        DB::purge('catalog_writer');
    }
    $token = $this->getJson("$url/impact?operation=move&parent_id=")->assertOk()->assertJsonPath('gained', 1)->json('token');
    $this->put($url, categoryFields(['parent_id' => null, 'token' => $token]))->assertSessionHasNoErrors();
    expect($root->refresh()->parent_id)->toBeNull()->and(Product::visible()->count())->toBe(1);
});

it('protects dependent products, descendants and attribute links from deletion', function () {
    $this->seed(CatalogSeeder::class);
    $product = Product::whereSlug('boot')->firstOrFail();
    $parent = Category::factory()->create();
    Category::factory()->for($parent, 'parent')->create();
    $linked = Category::factory()->create();
    $linked->specifications()->attach($product->category->specifications()->first()->id);
    foreach ([$product->brand, $product->category, $parent, $linked] as $entry) {
        $url = '/en/admin/'.$entry->getTable().'/'.$entry->id;
        $impact = $this->getJson("$url/impact?operation=delete")->assertOk()->assertJsonPath('deletable', false)->json();
        $this->delete($url, ['token' => $impact['token']])->assertSessionHasErrors('impact');
        $this->assertModelExists($entry);
    }
    expect($linked->specifications()->count())->toBe(1);
});

it('requires new approval when an equally sized set of products changes or a dependency appears', function () {
    $brand = Brand::factory()->create();
    $url = "/en/admin/brands/$brand->id";
    $delete = $this->getJson("$url/impact?operation=delete")->json('token');
    $first = Product::factory()->for($brand)->published()->create();
    $second = Product::factory()->for($brand)->published()->create();
    $second->update(['status' => 'draft']);
    $this->delete($url, ['token' => $delete])->assertSessionHasErrors('impact');
    $token = $this->getJson("$url/impact?operation=deactivate")->assertJsonPath('lost', 1)->json('token');
    $first->update(['status' => 'archived']);
    $second->publish();
    $this->patch("$url/status", ['active' => false, 'token' => $token])->assertSessionHasErrors('impact');
    expect($brand->refresh()->active)->toBeTrue();
});

it('reflects edits in storefront navigation, filters, product details, dashboard and diagnostics', function () {
    $this->seed(CatalogSeeder::class);
    $boot = Product::whereSlug('boot')->firstOrFail();
    $brand = $boot->brand;
    $category = $boot->category;
    $url = "/pt-br/admin/brands/$brand->id";
    $this->put($url, ['name' => 'New Ironwood'])->assertSessionHasNoErrors();
    $this->put("/pt-br/admin/categories/$category->id", categoryFields())->assertSessionHasNoErrors();
    $this->get('/pt-br')->assertInertia(fn ($page) => $page->where('departments', fn ($items) => collect($items)->contains(
        fn ($item) => $item['name'] === 'Montanhismo' && $item['image'] === '/images/departments/packs.webp'
    )));
    $this->get('/pt-br/catalog/footwear?filters[brand][]=ironwood')->assertInertia(fn ($page) => $page
        ->where('products.total', 1)->where('products.items.0.brand', 'New Ironwood'));
    $this->get('/pt-br/products/boot')->assertInertia(fn ($page) => $page->where('product.category.name', 'Montanhismo'));
    $this->get('/pt-br/admin/brands?q=ironwood')->assertInertia(fn ($page) => $page
        ->where('entries.items.0.products_count', 3)->where('entries.items.0.visible_count', 3));
    $token = $this->getJson("$url/impact?operation=deactivate")->assertJsonPath('lost', 3)->json('token');
    $this->patch("$url/status", ['active' => false, 'token' => $token])->assertSessionHasNoErrors();
    $this->get('/pt-br/products/boot')->assertNotFound();
    $this->get('/pt-br/admin')->assertInertia(fn ($page) => $page->where('health.hidden', 3)->where('overview.published', 12));
    $this->get('/pt-br/admin/catalog-health?issue=brand')->assertInertia(fn ($page) => $page->where('products.total', 3));
    $boot->update(['status' => 'draft']);
    $token = $this->getJson("$url/impact?operation=activate")->assertJsonPath('gained', 2)->json('token');
    $this->patch("$url/status", ['active' => true, 'token' => $token])->assertSessionHasNoErrors();
    expect(Product::visible()->count())->toBe(11)->and($boot->refresh()->status)->toBe('draft');
});

it('preserves edits and deliberate removals on normal demonstration seeding', function () {
    $this->seed(CatalogSeeder::class);
    $brand = Brand::whereSlug('ironwood')->first();
    $brand->forceFill(['name' => 'Revised', 'active' => false])->save();
    $parent = Category::factory()->create();
    $category = Category::whereSlug('clothing')->first();
    $category->forceFill(['active' => false, 'parent_id' => $parent->id, 'name' => ['en' => 'Changed'], 'position' => 128])->save();
    Product::whereSlug('reel')->delete();
    Category::whereSlug('fishing')->delete();
    Brand::whereSlug('driftwater')->delete();
    $this->seed();
    $this->seed(CatalogSeeder::class);
    expect($brand->refresh()->name)->toBe('Revised')->and($brand->active)->toBeFalse()
        ->and($category->refresh()->parent_id)->toBe($parent->id)->and($category->name['en'])->toBe('Changed')
        ->and($category->position)->toBe(128)->and($category->active)->toBeFalse()
        ->and(Product::count())->toBe(11)->and(Category::whereSlug('fishing')->exists())->toBeFalse()
        ->and(Brand::whereSlug('driftwater')->exists())->toBeFalse();
});

it('paginates sorted records and loads deep trees without queries per level', function () {
    Brand::factory(18)->create(['name' => 'Matching name']);
    $this->get('/en/admin/brands?q=matching&sort=name&direction=desc&page=2')->assertInertia(fn ($page) => $page
        ->where('entries.total', 18)->where('entries.current', 2)->has('entries.items', 3)->where('selection.direction', 'desc'));
    $this->getJson('/en/admin/brands?sort=invalid')->assertUnprocessable();
    $this->getJson('/en/admin/categories?view=invalid')->assertUnprocessable();
    $parent = Category::factory()->create();
    foreach (range(1, 20) as $level) {
        $parent = Category::factory()->for($parent, 'parent')->create(['slug' => 'node-'.$level]);
    }
    DB::enableQueryLog();
    DB::flushQueryLog();
    $this->get('/en/admin/categories?view=tree&q=node-20')->assertInertia(fn ($page) => $page->where('entries.total', 21));
    expect(DB::getQueryLog())->toHaveCount(1);
});
