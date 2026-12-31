<?php

use App\Enums\AdminRole;
use App\Models\CatalogAttribute;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\CatalogSeeder;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->seed(CatalogSeeder::class);
    $this->editor = User::factory()->create(['admin_role' => AdminRole::Editor, 'active' => true]);
    $this->admin = User::factory()->create(['admin_role' => AdminRole::Admin, 'active' => true]);
    $this->actingAs($this->editor, 'admin');
    $this->url = '/en/admin/products';
    $this->data = Product::whereSlug('jacket')->firstOrFail()->only(['brand_id', 'category_id'])
        + ['sku' => 'NEW-001', 'slug' => 'new-item'];
    $this->ids = CatalogAttribute::pluck('id', 'slug');
});

it('creates an incomplete draft and keeps the list filters', function () {
    $this->get($this->url.'/create?status=draft')->assertInertia(fn (Assert $page) => $page
        ->component('Admin/ProductEntry')->where('selection.status', 'draft')->where('entry', null));
    $this->post($this->url.'?status=draft', $this->data)->assertRedirect($this->url.'?status=draft');
    $item = Product::whereSku('NEW-001')->firstOrFail();
    expect($item->status)->toBe('draft')->and($item->price_cents)->toBeNull()
        ->and($item->images)->toBeEmpty()->and($item->name)->toBeEmpty();
    $this->get("$this->url/$item->id/edit")->assertOk();
});

it('saves typed fields, local images and rounded prices without losing false or zero', function () {
    $ids = $this->ids;
    $this->post($this->url, $this->data + [
        'images' => ['/images/gear/boot.webp'], 'price_cents' => 1001, 'discount' => 50,
        'values' => [$ids['material'] => 'cotton', $ids['waterproof'] => true, $ids['weight'] => '25'],
    ])->assertSessionHasNoErrors();
    $item = Product::whereSku('NEW-001')->firstOrFail();
    $image = $item->images->first();
    $values = [$ids['waterproof'] => false, $ids['weight'] => 0, $ids['care'] => ['en' => 'Wash', 'es' => 'Lavar']];
    $this->put("$this->url/$item->id", Arr::except($this->data, 'slug') + [
        'values' => $values, 'images' => ['/images/gear/cap.webp'], 'name' => ['en' => 'New'],
    ])->assertSessionHasNoErrors();
    $item->refresh();
    expect($item->images->pluck('path')->all())->toBe(['/images/gear/boot.webp', '/images/gear/cap.webp'])
        ->and($item->images->first()->id)->toBe($image->id)->and($item->display_cents)->toBe(501);
    $this->get("$this->url/$item->id")->assertInertia(fn (Assert $page) => $page->where('readonly', true)
        ->where("entry.values.{$ids['waterproof']}", false)->where("entry.values.{$ids['weight']}", '0.0000')
        ->where("entry.values.{$ids['care']}.es", 'Lavar')->where("entry.values.{$ids['material']}", 'cotton'));
});

it('rejects duplicate identifiers, incompatible attributes and invalid data', function () {
    $this->post($this->url, array_replace($this->data, ['sku' => 'ARS-BOOT', 'slug' => 'boot',
        'status' => 'published', 'discount' => 101, 'images' => ['https://example.org/a.webp'],
    ]))->assertSessionHasErrors(['sku', 'slug', 'status', 'discount', 'images.0']);
    $id = $this->ids['material'];
    $this->post($this->url, $this->data + ['values' => [$id => 'brown']])->assertSessionHasErrors("values.$id");
    $this->post($this->url, $this->data + ['values' => [9999999 => false]])->assertSessionHasErrors('values');
    $this->post($this->url, $this->data + ['discount' => 5])->assertSessionHasErrors('price_cents');
    expect(Product::whereSku('NEW-001')->exists())->toBeFalse();
});

it('allows editors to read but not change published or archived records', function () {
    $item = Product::whereSlug('boot')->firstOrFail();
    $url = "$this->url/$item->id";
    foreach (['published', 'archived'] as $status) {
        $item->update(['status' => $status]);
        $this->get($url)->assertInertia(fn (Assert $page) => $page->where('canEdit', false));
        $this->get($url.'/edit')->assertForbidden();
        $this->put($url, [])->assertForbidden();
    }
});

it('requires explicit loss confirmation and retains compatible attributes on a category change', function () {
    $this->actingAs($this->admin, 'admin');
    $item = Product::whereSlug('boot')->firstOrFail();
    $url = "$this->url/$item->id";
    $data = $item->only(['brand_id', 'sku', 'name']) + ['category_id' => Category::whereSlug('fishing')->firstOrFail()->id];
    $this->put($url, $data)->assertSessionHasErrors('category_id');
    expect($item->fresh()->category_id)->toBe($item->category_id);
    $this->put($url, $data + ['discard' => [$this->ids['waterproof']]])->assertSessionHasNoErrors();
    expect($item->refresh()->category_id)->toBe($data['category_id'])
        ->and($item->values->pluck('attribute_id')->all())->not->toContain($this->ids['waterproof'])
        ->and(Product::visible()->whereKey($item->id)->exists())->toBeTrue();
});

it('rolls back invalid published edits and keeps the original slug and publication state', function () {
    $this->actingAs($this->admin, 'admin');
    $item = Product::whereSlug('boot')->firstOrFail();
    $url = "$this->url/$item->id";
    $data = $item->only(['brand_id', 'category_id', 'name']) + ['sku' => 'REVISED'];
    $this->put($url, $data + ['slug' => 'other'])->assertSessionHasErrors('slug');
    $this->put($url, $data + ['values' => [$this->ids['material'] => null],
        'images' => ['/images/gear/pack.webp']])->assertSessionHasErrors('product');
    expect($item->refresh()->sku)->toBe('ARS-BOOT')->and($item->images)->toHaveCount(1)
        ->and(Product::visible()->whereKey($item->id)->exists())->toBeTrue();
    $this->put($url, $data)->assertSessionHasNoErrors();
    expect($item->refresh()->sku)->toBe('REVISED')->and($item->status)->toBe('published')->and($item->slug)->toBe('boot');
});
