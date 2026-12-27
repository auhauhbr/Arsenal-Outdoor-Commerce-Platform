<?php

use App\Models\AttributeOption;
use App\Models\Brand;
use App\Models\CatalogAttribute;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductAttributeValue;
use App\Models\ProductImage;
use Database\Seeders\CatalogSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Validation\ValidationException;

beforeEach(function () {
    $this->seed(CatalogSeeder::class);
});

it('seeds the same records twice and resolves the relationships', function () {
    $this->seed(CatalogSeeder::class);
    expect(Product::count())->toBe(12)
        ->and(Category::count())->toBe(8)
        ->and(Brand::count())->toBe(7)
        ->and(ProductImage::count())->toBe(12)
        ->and(CatalogAttribute::count())->toBe(5)
        ->and(AttributeOption::count())->toBe(13)
        ->and(ProductAttributeValue::count())->toBe(49);
    $boot = Product::whereSlug('boot')->firstOrFail();
    $value = $boot->values()->whereNotNull('option_id')->whereHas('attribute', fn ($q) => $q->whereSlug('material'))->firstOrFail();
    expect($boot->category->slug)->toBe('footwear')
        ->and($boot->brand->name)->toBe('Ironwood')
        ->and($boot->images->first()->path)->toBe('/images/gear/boot.webp')
        ->and($boot->category->specifications->first()->pivot->required)->toBeTrue()
        ->and($value->option->slug)->toBe('leather')
        ->and($value->product->is($boot))->toBeTrue()
        ->and($value->attribute->is($value->option->attribute))->toBeTrue();
});

it('prevents indirect category cycles and hides inactive branches', function () {
    $parent = Category::factory()->create();
    $child = Category::factory()->for($parent, 'parent')->create();
    $leaf = Category::whereSlug('clothing')->firstOrFail();
    $leaf->forceFill(['parent_id' => $child->id])->save();
    expect(fn () => $parent->forceFill(['parent_id' => $leaf->id])->save())->toThrow(ValidationException::class);
    $parent->refresh()->forceFill(['active' => false])->save();
    expect(Product::visible()->count())->toBe(9);
});

it('rejects invalid product updates', function (array $patch, string $state) {
    expect(fn () => Product::whereSlug('boot')->update($patch))->toThrow(QueryException::class, $state);
})->with([
    [['sku' => 'ARS-PACK'], '23505'],
    [['slug' => 'pack'], '23505'],
    [['price_cents' => -1], '23514'],
    [['price_cents' => null], '23514'],
    [['status' => 'hidden'], '23514'],
    [['name' => '{}'], '23514'],
    [['category_id' => 999999], '23503'],
]);

it('rejects a duplicate image position', function () {
    $product = Product::first();
    expect(fn () => $product->images()->create(['position' => 0, 'path' => '/images/gear/shirt.webp', 'alt' => ['en' => 'Other']]))->toThrow(QueryException::class, '23505');
});

it('enforces attribute type, category and option consistency', function (string $invalid) {
    $product = Product::whereSlug('boot')->first();
    $value = $product->values()->whereHas('attribute', fn ($q) => $q->whereSlug('material'))->first();
    $changes = match ($invalid) {
        'option' => ['option_id' => AttributeOption::whereSlug('orange')->first()->id],
        'category' => ['category_id' => Category::whereSlug('clothing')->first()->id],
        'type' => ['type' => 'boolean', 'option_id' => null, 'boolean_value' => true],
        'unconfigured' => ['attribute_id' => CatalogAttribute::whereSlug('care')->first()->id, 'option_id' => null, 'type' => 'text', 'text_value' => ['en' => 'Dry']],
        'multiple' => ['number_value' => 42],
        'missing' => ['option_id' => null],
    };
    expect(fn () => $value->update($changes))->toThrow(QueryException::class, $invalid === 'multiple' || $invalid === 'missing' ? '23514' : '23503');
})->with(['option', 'category', 'type', 'unconfigured', 'multiple', 'missing']);

it('requires an image and every mandatory attribute for publication', function () {
    $boot = Product::whereSlug('boot')->first();
    $boot->update(['status' => 'draft']);
    $image = $boot->images->first();
    $image->delete();
    expect(fn () => $boot->publish())->toThrow(ValidationException::class);
    $boot->images()->save($image);
    $boot->publish();
    expect($boot->status)->toBe('published');
    $boot->values()->delete();
    expect(Product::visible()->whereKey($boot)->exists())->toBeFalse();
    expect(fn () => $boot->publish())->toThrow(ValidationException::class);
});
