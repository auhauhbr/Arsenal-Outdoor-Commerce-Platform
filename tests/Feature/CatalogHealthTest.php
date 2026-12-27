<?php

use App\CatalogHealthQuery;
use App\Enums\AdminRole;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\CatalogSeeder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

function staffMember(AdminRole $role = AdminRole::Editor, bool $active = true): User
{
    return User::factory()->create(['admin_role' => $role, 'active' => $active]);
}

function healthProps(string $url = '/en/admin/catalog-health'): array
{
    return test()->get($url)->assertOk()->viewData('page')['props'];
}

it('requires active administrative access to both read-only pages', function (string $path) {
    $url = '/pt-br/admin'.$path;
    $this->get($url)->assertRedirect('/pt-br/admin/login');
    $this->actingAs(staffMember(active: false), 'admin')->get($url)->assertRedirect('/pt-br/admin/login');
    $this->assertGuest('admin');
    $this->actingAs(User::factory()->create(['active' => true]), 'admin')->get($url)->assertRedirect('/pt-br/admin/login');
    $this->post($url)->assertMethodNotAllowed();
})->with(['', '/catalog-health']);

it('serves localized health data to authorized staff only', function (AdminRole $role, string $language, string $locale) {
    $this->seed(CatalogSeeder::class);
    $user = staffMember($role);
    $this->actingAs($user, 'admin')->get("/$language/admin/catalog-health?q=ARS-BOOT")
        ->assertInertia(fn (Assert $page) => $page->component('Admin/CatalogHealth')
            ->where('locale', $locale)->where('staff', ['name' => $user->name, 'role' => $role->value])
            ->missing('departments')->where('products.total', 1)
            ->where('products.items.0.category', Product::whereSlug('boot')->first()->category->name[$locale])
            ->where('products.items.0.publicSlug', 'boot'));

    $this->get("/$language")->assertInertia(fn (Assert $page) => $page->missing('health')->missing('staff')->missing('coverage'));
})->with([[AdminRole::Admin, 'en', 'en'], [AdminRole::Editor, 'es', 'es'], [AdminRole::Editor, 'pt-br', 'pt-BR']]);

it('reports zero coverage and no recent changes for an empty catalog', function () {
    $this->actingAs(staffMember(), 'admin');
    $data = healthProps('/en/admin');
    expect($data['overview'])->toEqual(['total' => 0, 'published' => 0, 'draft' => 0, 'archived' => 0])
        ->and($data['recent'])->toBeEmpty()
        ->and(array_column($data['coverage'], 'expected'))->toBe([0, 0, 0])
        ->and(array_column($data['coverage'], 'percent'))->toBe([0, 0, 0])
        ->and(healthProps()['products']['items'])->toBeEmpty();
});

it('keeps quality independent of publication, scheduling and visibility', function () {
    $this->seed(CatalogSeeder::class);
    Product::whereSlug('cap')->update(['status' => 'draft']);
    Product::whereSlug('pack')->update(['status' => 'archived']);
    Product::whereSlug('cup')->update(['published_at' => now()->addDay()]);
    Product::whereSlug('tent')->first()->images()->delete();
    $this->actingAs(staffMember(), 'admin');
    $dashboard = healthProps('/en/admin');
    expect($dashboard['overview'])->toEqual(['total' => 12, 'published' => 10, 'draft' => 1, 'archived' => 1])
        ->and($dashboard['health'])->toEqual(['ready' => 11, 'attention' => 0, 'blocked' => 1, 'image' => 1,
            'translation' => 0, 'attributes' => 0, 'hidden' => 2]);

    $list = healthProps()['products']['items'];
    $rows = collect($list)->keyBy('sku');
    foreach (['ARS-CAP', 'ARS-PACK', 'ARS-CUP'] as $sku) {
        expect($rows[$sku]['quality'])->toBe('ready')->and($rows[$sku]['publicSlug'])->toBeNull();
    }
    expect($rows['ARS-CUP']['scheduled'])->toBeTrue()
        ->and($rows['ARS-TENT']['issues'])->toBe([['code' => 'image', 'blocking' => true]])
        ->and(collect($list)->pluck('publicSlug')->filter()->sort()->values()->all())->toBe(Product::visible()->orderBy('slug')->pluck('slug')->all())
        ->and(healthProps('/en/admin/catalog-health?issue=hidden')['products']['total'])->toBe(2);
});

it('counts distinct affected products and explains every required attribute and inactive ancestor', function () {
    $this->seed(CatalogSeeder::class);
    $boot = Product::whereSlug('boot')->first();
    $boot->category->specifications()->updateExistingPivot(
        $boot->category->specifications()->where('slug', 'color')->first()->id, ['required' => true]
    );
    $boot->values()->delete();
    $boot->images()->delete();
    $boot->brand->forceFill(['active' => false])->save();
    $boot->category->forceFill(['parent_id' => Category::factory()->create(['active' => false])->id])->save();
    $boot->update(['description' => [], 'name' => ['en' => 'Boots']]);

    $this->actingAs(staffMember(), 'admin');
    $dashboard = healthProps('/en/admin');
    $row = healthProps('/en/admin/catalog-health?issue=attributes')['products']['items'][0];
    $codes = collect($row['issues'])->pluck('code')->countBy();
    expect($row['quality'])->toBe('blocked')->and($row['publicSlug'])->toBeNull()
        ->and($codes['name'])->toBe(2)->and($codes['description'])->toBe(3)
        ->and($codes['image'])->toBe(1)->and($codes['brand'])->toBe(1)->and($codes['category'])->toBe(1)
        ->and($codes['attributes'])->toBe($boot->category->specifications()->wherePivot('required', true)->count())
        ->and(collect($row['issues'])->pluck('attribute')->filter())->toContain('Material', 'Color')
        ->and($dashboard['health']['translation'])->toBe(1)
        ->and($dashboard['health']['attributes'])->toBe(1);

    foreach ($dashboard['health'] as $key => $count) {
        $filter = in_array($key, CatalogHealthQuery::QUALITIES) ? 'quality' : 'issue';
        $data = healthProps("/en/admin/catalog-health?$filter=$key");
        expect($data['products']['total'])->toBe($count)->and($data['health'])->toBe($dashboard['health']);
    }
    expect(healthProps('/en/admin/catalog-health?issue=category')['products']['total'])->toBe(1)
        ->and(healthProps('/en/admin/catalog-health?issue=brand')['products']['total'])->toBe(3);
});

it('counts stored fields per language without treating fallback or whitespace as translations', function () {
    $this->actingAs(staffMember(), 'admin');
    $product = Product::factory()->published()->create([
        'name' => ['en' => 'Trail lamp', 'es' => null, 'pt-BR' => 'Lanterna'],
        'description' => ['en' => '', 'es' => 'Lámpara', 'pt-BR' => "  \t "],
    ]);
    $product->images()->update(['position' => 4]);
    $product->images()->create(['path' => '/images/gear/pack.webp', 'position' => 8, 'alt' => []]);
    Product::factory()->create(['name' => ['en' => '   '], 'description' => ['en' => 'Sample', 'es' => '']]);
    $data = healthProps('/es/admin');
    expect($data['health']['attention'])->toBe(1)->and($data['health']['blocked'])->toBe(1)
        ->and($data['health']['translation'])->toBe(2)
        ->and(array_column($data['coverage'], 'expected'))->toBe([4, 4, 4])
        ->and(array_column($data['coverage'], 'complete'))->toBe([2, 1, 1])
        ->and(array_column($data['coverage'], 'percent'))->toEqual([50, 25, 25]);

    $row = healthProps('/es/admin/catalog-health?translation=es&issue=name&quality=attention')['products']['items'][0];
    expect($row['name'])->toBe('Trail lamp')->and($row['publicSlug'])->toBe($product->slug)
        ->and($row['image'])->toBe('/images/gear/boot.webp')->and($row['issues'])->toHaveCount(3)
        ->and(collect($row['issues'])->pluck('blocking')->unique()->all())->toBe([false])
        ->and(healthProps('/es/admin/catalog-health?translation=es&issue=description&quality=attention')['products']['total'])->toBe(0);
    $row = healthProps('/es/admin/catalog-health?quality=blocked')['products']['items'][0];
    expect($row['issues'])->toContain(['code' => 'name', 'locale' => 'en', 'blocking' => true]);
});

it('orders distributions by count and id and keeps empty groups out of product pagination', function () {
    $groups = Category::factory(3)->create();
    $brands = Brand::factory(3)->create();
    foreach ([1, 1, 2, 0] as $index) {
        Product::factory()->for($groups[$index])->for($brands[$index])->create();
    }
    $category = Category::factory()->create();
    $brand = Brand::factory()->create();
    Category::factory()->create(['active' => false]);
    Brand::factory()->create(['active' => false]);
    $this->actingAs(staffMember(), 'admin');
    $data = healthProps('/en/admin');
    foreach (['categories' => $groups, 'brands' => $brands] as $key => $items) {
        expect(collect($data[$key])->pluck('total')->all())->toBe([2, 1, 1, 0, 0])
            ->and(collect($data[$key])->take(3)->pluck('id')->all())->toBe([$items[1]->id, $items[0]->id, $items[2]->id]);
    }
    $list = healthProps('/en/admin/catalog-health?quality=ready');
    expect($list['products']['total'])->toBe(0);
    foreach (['categories' => $category, 'brands' => $brand] as $key => $empty) {
        expect(collect($list[$key])->where('active', true)->where('total', 0)->pluck('id')->all())->toBe([$empty->id]);
    }
});

it('combines filters with literal SKU and multilingual name searches', function () {
    $this->seed(CatalogSeeder::class);
    $this->actingAs(staffMember(), 'admin');
    $boot = Product::whereSlug('boot')->first();
    $filters = ['status' => 'published', 'brand' => $boot->brand_id, 'category' => $boot->category_id,
        'quality' => 'ready', 'q' => 'impermeáveis'];
    $url = '/es/admin/catalog-health?';
    $data = healthProps($url.http_build_query($filters));
    expect($data['products']['total'])->toBe(1)->and($data['products']['items'][0]['sku'])->toBe($boot->sku)
        ->and(healthProps($url.'q=ars-boot')['products']['total'])->toBe(1)
        ->and(healthProps($url.'q=%25')['products']['total'])->toBe(0)
        ->and(healthProps($url.'product='.$boot->id)['products']['total'])->toBe(1)
        ->and(healthProps($url.http_build_query([...$filters, 'status' => 'draft']))['products']['total'])->toBe(0);
});

it('orders tied timestamps consistently and bounds database queries as the catalog grows', function () {
    $this->actingAs(staffMember(), 'admin');
    $this->freezeSecond();
    $factory = Product::factory()->for(Category::factory()->create())->for(Brand::factory()->create());
    $first = $factory->create();
    DB::enableQueryLog();
    $measure = function (string $url) {
        DB::flushQueryLog();
        $props = healthProps($url);
        expect(DB::getQueryLog())->toHaveCount(3);

        return $props;
    };
    $measure('/en/admin');
    $measure('/en/admin/catalog-health');
    $others = $factory->count(31)->create();
    $this->travel(1)->hour();
    $first->update(['sku' => 'LATEST']);
    $recent = $measure('/en/admin')['recent'];
    $url = '/en/admin/catalog-health?status=draft';
    $page = $measure($url)['products'];
    $next = $measure($url.'&page=2')['products'];
    $last = $measure($url.'&page=3')['products'];
    expect($recent)->toHaveCount(8)->and($recent[0]['id'])->toBe($first->id)
        ->and($recent[0]['updated'])->toBe(now()->toISOString())
        ->and($page['last'])->toBe(3)->and($next['current'])->toBe(2)
        ->and(array_column($page['items'], 'id'))->toEqual(array_slice([$first->id, ...$others->pluck('id')->reverse()->values()->all()], 0, 15))
        ->and(array_column($recent, 'id'))->toBe(array_slice(array_column($page['items'], 'id'), 0, 8))
        ->and(array_intersect(array_column($page['items'], 'id'), array_column($next['items'], 'id')))->toBeEmpty()
        ->and($last['items'])->toHaveCount(2);

    $this->get($url.'&page=4')->assertRedirect($url.'&page=3');
});

it('loads the session user once in addition to the three catalog queries', function () {
    $staff = staffMember();
    $this->withSession([Auth::guard('admin')->getName() => $staff->id]);
    DB::enableQueryLog();

    foreach (['/en/admin', '/en/admin/catalog-health'] as $path) {
        Auth::forgetGuards();
        DB::flushQueryLog();
        $this->get($path)->assertOk();
        expect(DB::getQueryLog())->toHaveCount(4)
            ->and(DB::getQueryLog()[0]['query'])->toContain('"users"');
    }
});

it('rejects invalid filter shapes, values and arbitrary ordering', function (string $query) {
    $this->actingAs(staffMember(), 'admin');
    $this->getJson('/en/admin/catalog-health?'.$query)->assertUnprocessable()->assertJsonPath('message', 'Invalid catalog filters. Check your search and try again.');
    $this->get('/pt-br/admin/catalog-health?'.$query)->assertRedirect('/pt-br/admin/catalog-health')
        ->assertSessionHasErrors(['filters' => 'Filtros de catálogo inválidos. Revise a busca e tente novamente.']);
})->with(['status=hidden', 'quality=all', 'issue=other', 'translation=fr', 'q[]=one', 'brand=-1', 'category=invalid',
    'page=0', 'sort=name', 'q='.str_repeat('x', 101)]);
