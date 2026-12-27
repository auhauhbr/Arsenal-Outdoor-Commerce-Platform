<?php

use App\Enums\AdminRole;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\CatalogSeeder;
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
