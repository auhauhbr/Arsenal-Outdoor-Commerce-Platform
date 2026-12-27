<?php

namespace App\Http\Requests;

use App\Models\CatalogAttribute;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Rule;

class CatalogDirectoryRequest extends FormRequest
{
    public const FILTERS = ['q', 'state', 'sort', 'direction', 'view', 'page'];

    public function authorize(): bool
    {
        return $this->user()->can('edit-catalog-entries');
    }

    public function rules(): array
    {
        $categories = $this->routeIs('admin.categories.*');

        $common = [
            'q' => ['nullable', 'string', 'max:100', 'not_regex:/\x00/'],
            'direction' => ['in:asc,desc'],
            'page' => ['integer', 'between:1,1000000'],
        ];
        if ($this->routeIs('admin.attributes.*')) {
            return $common + [
                'kind' => [Rule::in(CatalogAttribute::TYPES)],
                'category' => ['bail', 'integer', 'min:1', 'exists:categories,id'],
                'linked' => ['boolean'],
                'used' => ['boolean'],
                'sort' => ['in:name,slug,type,options,categories,products'],
            ];
        }

        return $common + [
            'state' => [$categories ? 'in:active,inactive,inherited' : 'in:active,inactive'],
            'sort' => [$categories ? 'in:name,slug,position,products,updated' : 'in:name,slug,products,visible,updated'],
            'view' => [$categories ? 'in:tree,table' : 'in:table'],
        ];
    }

    protected function failedValidation(Validator $validator): void
    {
        $message = __('admin.invalid_filters');
        if ($this->expectsJson()) {
            throw new HttpResponseException(response()->json(['message' => $message], 422));
        }

        throw new HttpResponseException(redirect($this->url())->withErrors(['filters' => $message]));
    }
}
