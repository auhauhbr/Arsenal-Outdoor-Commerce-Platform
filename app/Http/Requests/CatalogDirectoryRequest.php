<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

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

        return [
            'q' => ['nullable', 'string', 'max:100', 'not_regex:/\x00/'],
            'state' => [$categories ? 'in:active,inactive,inherited' : 'in:active,inactive'],
            'sort' => [$categories ? 'in:name,slug,position,products,updated' : 'in:name,slug,products,visible,updated'],
            'direction' => ['in:asc,desc'],
            'view' => [$categories ? 'in:tree,table' : 'in:table'],
            'page' => ['integer', 'between:1,1000000'],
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
