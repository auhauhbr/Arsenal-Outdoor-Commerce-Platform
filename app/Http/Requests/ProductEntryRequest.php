<?php

namespace App\Http\Requests;

use App\Models\ProductImage;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProductEntryRequest extends FormRequest
{
    public function authorize(): bool
    {
        $product = $this->route('product');

        return $product ? $this->user()->can('edit-product', $product) : $this->user()->can('access-admin');
    }

    public function validationData(): array
    {
        return $this->isJson() ? $this->json()->all() : $this->request->all();
    }

    public function rules(): array
    {
        $product = $this->route('product');
        $id = ['bail', 'required', 'integer', 'min:1', 'max:'.PHP_INT_MAX];
        $text = ['nullable', 'string', 'not_regex:/\x00/'];

        return [
            'status' => ['missing'],
            'published_at' => ['missing'],
            'sku' => ['bail', 'required', 'string', 'max:80', 'not_regex:/\x00/', Rule::unique('products')->ignore($product)],
            'slug' => $product ? ['missing'] : ['bail', 'required', 'string', 'max:150',
                'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/D', Rule::unique('products')],
            'brand_id' => [...$id, 'exists:brands,id'],
            'category_id' => [...$id, 'exists:categories,id'],
            'name' => ['array:en,es,pt-BR'],
            'name.en' => [$product?->status === 'published' ? 'required' : 'nullable', 'string'],
            'name.*' => [...$text, 'max:255'],
            'description' => ['array:en,es,pt-BR'],
            'description.*' => [...$text, 'max:5000'],
            'price_cents' => ['nullable', 'integer', 'between:0,2147483647'],
            'discount' => ['integer', 'between:0,100'],
            'values' => ['array'],
            'discard' => ['array', 'list'],
            'discard.*' => ['integer', 'distinct'],
            'images' => ['array', 'list'],
            'images.*' => ['required', 'string', 'distinct', Rule::in(ProductImage::available())],
        ];
    }

    public function messages(): array
    {
        return [
            'sku.unique' => __('directory.sku'),
            'slug.unique' => __('directory.duplicate'),
            'slug.regex' => __('directory.slug_format'),
            'slug.missing' => __('directory.fixed_slug'),
            'images.*.*' => __('directory.image'),
            '*.required' => __('directory.required'),
            'name.en.required' => __('directory.required'),
            'name.*.*' => __('directory.invalid'),
            'description.*.*' => __('directory.invalid'),
            '*.*' => __('directory.invalid'),
        ];
    }
}
