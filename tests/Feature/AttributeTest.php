<?php

use App\Models\CatalogAttribute;
use App\Models\User;
use Database\Seeders\CatalogSeeder;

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
