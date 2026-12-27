<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

class CatalogRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'filters' => ['sometimes', 'array', 'max:30'],
            'filters.*' => ['required', 'array', 'list', 'max:50'],
            'filters.*.*' => ['required', 'string', 'max:120'],
            'q' => ['nullable', 'string', 'max:100'],
            'sale' => ['sometimes', 'in:1'],
            'min' => ['sometimes', 'integer', 'between:0,2147483647'],
            'max' => ['sometimes', 'integer', 'between:0,2147483647', ...($this->has('min') ? ['gte:min'] : [])],
            'sort' => ['sometimes', 'string', 'in:featured,newest,name-asc,name-desc,price-asc,price-desc'],
            'perPage' => ['sometimes', 'integer', 'in:12,24,36'],
            'page' => ['sometimes', 'integer', 'between:1,1000000'],
        ];
    }

    protected function failedValidation(Validator $validator): void
    {
        abort(422);
    }

    public function selection(): array
    {
        $data = $this->validated();
        abort_if(array_diff_key($this->query(), $this->rules()), 422);
        $slug = $this->route('category');
        if ($slug !== null) {
            abort_if(isset($data['filters']['category']), 422);
            $data['filters']['category'] = [$slug];
        }

        return $data;
    }
}
