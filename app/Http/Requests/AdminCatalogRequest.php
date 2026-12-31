<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

abstract class AdminCatalogRequest extends FormRequest
{
    public function rules(): array
    {
        $id = ['integer', 'min:1', 'max:'.PHP_INT_MAX];

        return [
            'q' => ['string', 'max:100', 'not_regex:/\x00/'],
            'status' => ['string', 'in:published,draft,archived'],
            'category' => $id,
            'brand' => $id,
            'page' => ['integer', 'between:1,1000000'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            if (array_diff_key($this->query(), $this->rules())) {
                $validator->errors()->add('filters', __('admin.invalid_filters'));
            }
        }];
    }

    protected function failedValidation(Validator $validator): void
    {
        $message = __('admin.invalid_filters');
        if ($this->expectsJson()) {
            throw new HttpResponseException(response()->json(['message' => $message], 422));
        }

        throw new HttpResponseException(to_route($this->route()->getName(), $this->route()->parameters())
            ->withErrors(['filters' => $message]));
    }
}
