<?php

use App\Enums\AdminRole;
use App\Models\Product;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

it('restricts the product list to active staff', function () {
    $url = '/es/admin/products';
    $this->post($url)->assertRedirect('/es/admin/login');
    $this->get($url)->assertRedirect('/es/admin/login');
    $editor = User::factory()->create(['admin_role' => AdminRole::Editor, 'active' => false]);
    $this->actingAs($editor, 'admin')->get($url)->assertRedirect('/es/admin/login');
    $editor->active = true;
    $this->actingAs($editor, 'admin')->get($url)->assertInertia(fn (Assert $page) => $page->component('Admin/Products'));
    $this->post($url)->assertSessionHasErrors(['sku', 'slug']);
});

it('combines translated search and directory filters using the rounded promotional price', function () {
    $this->actingAs(User::factory()->create(['admin_role' => AdminRole::Admin, 'active' => true]), 'admin');
    $item = Product::factory()->published()->create([
        'name' => ['en' => 'Shirt', 'pt-BR' => 'Camisa'], 'sku' => 'TEST-ABC', 'price_cents' => 1001, 'discount' => 50,
    ]);
    $same = ['name' => $item->name, 'category_id' => $item->category_id, 'brand_id' => $item->brand_id];
    Product::factory()->published()->create($same + ['price_cents' => 501]);
    Product::factory()->create($same + ['price_cents' => 1001, 'discount' => 50]);
    $url = "/en/admin/products?category=$item->category_id&brand=$item->brand_id&status=published&sale=1&min=501&max=501";
    $this->get($url.'&q=camisa')->assertInertia(fn (Assert $page) => $page->where('products.total', 1)
        ->where('products.items.0.cents', 1001)->where('products.items.0.amount', 501)
        ->where('products.items.0.saving', 50)->where('products.items.0.publicSlug', $item->slug));
    $item->images()->delete();
    $this->get('/pt-br/admin/products?q=test-abc')->assertInertia(fn (Assert $page) => $page
        ->where('products.items.0.name', 'Camisa')->where('products.items.0.publicSlug', null));
    $this->getJson('/en/admin/products?min=502&max=501')->assertUnprocessable();
    $this->getJson('/en/admin/products?perPage=36')->assertUnprocessable();
});

it('paginates by effective price and orders localized names and updates', function () {
    $this->actingAs(User::factory()->create(['admin_role' => AdminRole::Editor, 'active' => true]), 'admin');
    Product::factory(12)->create(['name' => ['en' => 'Middle'], 'price_cents' => 800]);
    $first = Product::factory()->create(['price_cents' => 1200, 'discount' => 50,
        'name' => ['en' => 'Zulu', 'es' => 'Alfa'], 'updated_at' => now()->subDay()]);
    foreach (['price-desc&perPage=12&page=2', 'name-asc', 'updated-asc'] as $sort) {
        $this->get('/es/admin/products?sort='.$sort)->assertInertia(fn (Assert $page) => $page
            ->where('products.last', 2)->where('products.items.0.id', $first->id)->where('products.items.0.publicSlug', null));
    }
});
