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
    $leaf->update(['parent_id' => $child->id]);
    expect(fn () => $parent->update(['parent_id' => $leaf->id]))->toThrow(ValidationException::class);
    $parent->refresh()->update(['active' => false]);
    expect(Product::visible()->count())->toBe(9);
});
