<?php

namespace App\Http\Requests;

use App\CatalogHealthQuery;
use App\Http\Middleware\SetLocale;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Rule;

class CatalogHealthRequest extends FormRequest
{
    public function rules(): array
    {
        $id = ['integer', 'min:1', 'max:'.PHP_INT_MAX];

        return [
            'q' => ['string', 'max:100', 'not_regex:/\x00/'],
            'quality' => ['string', Rule::in(CatalogHealthQuery::QUALITIES)],
            'issue' => ['string', Rule::in(CatalogHealthQuery::ISSUES)],
            'translation' => ['string', Rule::in(SetLocale::LOCALES)],
            'status' => ['string', 'in:published,draft,archived'],
            'category' => $id,
            'brand' => $id,
            'product' => $id,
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

        throw new HttpResponseException(to_route('admin.catalog-health', $this->route('language'))
            ->withErrors(['filters' => $message]));
    }
}
