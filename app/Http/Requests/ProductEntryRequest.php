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
        $data = $this->isJson() ? $this->json()->all() : $this->request->all();
        // O multipart converte booleanos em strings. Os atributos seguem em JSON.
        if (isset($data['values']) && is_string($data['values']) && ! $this->isJson()) {
            $data['values'] = json_decode($data['values'], true);
        }

        $data = array_replace_recursive($data, $this->allFiles());
        // O PHP separa os arquivos dos demais campos e pode inverter a ordem das chaves.
        if (is_array($data['gallery'] ?? null)) {
            ksort($data['gallery'], SORT_NUMERIC);
        }

        return $data;
    }

    public function rules(): array
    {
        $local = Rule::in(ProductImage::available());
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
            'images' => ['array', 'list', 'max:8', 'missing_with:gallery,removed'],
            'gallery' => ['array', 'list', 'max:8'],
            'gallery.*' => ['array:id,local,file,alt'],
            'gallery.*.id' => ['sometimes', ...$id, 'distinct'],
            'gallery.*.local' => ['sometimes', 'required', 'string', 'distinct', $local],
            'gallery.*.file' => ['bail', 'sometimes', 'required', 'file', 'max:5120'],
            'gallery.*.alt' => ['array:en,es,pt-BR'],
            'gallery.*.alt.*' => [...$text, 'max:255'],
            'removed' => ['array', 'list', 'max:8'],
            'removed.*' => [...$id, 'distinct'],
            'images.*' => ['required', 'string', 'distinct', $local],
        ];
    }

    public function messages(): array
    {
        return [
            'sku.unique' => __('directory.sku'),
            'slug.unique' => __('directory.duplicate'),
            'slug.regex' => __('directory.slug_format'),
            'slug.missing' => __('directory.fixed_slug'),
            'gallery.max' => __('directory.image_limit'),
            'images.max' => __('directory.image_limit'),
            'gallery.*.file.*' => __('directory.upload'),
            'gallery.*.alt.*.*' => __('directory.alt'),
            'gallery.*.*' => __('directory.image'),
            'removed.*.*' => __('directory.image'),
            'images.*.*' => __('directory.image'),
            '*.required' => __('directory.required'),
            'name.en.required' => __('directory.required'),
            'name.*.*' => __('directory.invalid'),
            'description.*.*' => __('directory.invalid'),
            '*.*' => __('directory.invalid'),
        ];
    }
}
