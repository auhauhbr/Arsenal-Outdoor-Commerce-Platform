<?php

namespace App;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ProductAttributes
{
    public function fields(Product $product): array
    {
        return $product->values->mapWithKeys(fn ($value) => [
            $value->attribute_id => match ($value->type) {
                'select' => $value->option->slug,
                'boolean' => $value->boolean_value,
                'number' => $value->number_value,
                'text' => $value->text_value,
            },
        ])->all();
    }

    public function prepare(Product $product, int $categoryId, array $values, array $discard): array
    {
        $attributes = Category::findOrFail($categoryId)->specifications()->with('options')->get()->keyBy('id');
        $stored = $product->exists ? $this->fields($product) : [];
        $lost = array_diff_key($stored, $attributes->all());
        if (array_diff(array_keys($lost), $discard)) {
            throw ValidationException::withMessages(['category_id' => __('directory.loss')]);
        }
        if (array_diff_key($values, $attributes->all())) {
            throw ValidationException::withMessages(['values' => __('directory.invalid')]);
        }

        $rows = [];
        foreach ($values + array_diff_key($stored, $lost) as $id => $value) {
            $attribute = $attributes[$id];
            if ($attribute->type === 'text' && is_array($value)) {
                $value = array_filter($value, fn ($text) => $text !== null && $text !== '');
            }
            if ($value === null || $value === '' || ($attribute->type === 'text' && $value === [])) {
                continue;
            }
            $key = "values.$id";
            $rules = match ($attribute->type) {
                'select' => [$key => ['string', Rule::in($attribute->options->pluck('slug'))]],
                'number' => [$key => ['numeric', 'regex:/^-?\d{1,10}(?:\.\d{1,4})?$/D']],
                'boolean' => [$key => ['boolean:strict']],
                'text' => [$key => ['array:en,es,pt-BR'], "$key.en" => ['required'], "$key.*" => ['string', 'max:5000', 'not_regex:/\x00/']],
            };
            Validator::make(['values' => [$id => $value]], $rules, [
                "$key.*" => __('directory.invalid'), "$key.*.*" => __('directory.invalid'),
                "$key.en.required" => __('directory.required'),
            ])->validate();

            $rows[] = [
                'attribute_id' => $id, 'category_id' => $categoryId, 'type' => $attribute->type,
                'option_id' => $attribute->type === 'select' ? $attribute->options->firstWhere('slug', '===', $value)->id : null,
                'number_value' => $attribute->type === 'number' ? $value : null,
                'boolean_value' => $attribute->type === 'boolean' ? $value : null,
                'text_value' => $attribute->type === 'text' ? json_encode($value, JSON_THROW_ON_ERROR) : null,
            ];
        }

        return $rows;
    }
}
