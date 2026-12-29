<?php

namespace App\Http\Requests;

class ProductIndexRequest extends AdminCatalogRequest
{
    public function rules(): array
    {
        return parent::rules() + [
            'sale' => ['in:1'],
            'min' => ['integer', 'between:0,2147483647'],
            'max' => ['integer', 'between:0,2147483647', ...($this->has('min') ? ['gte:min'] : [])],
            'sort' => ['string', 'in:name-asc,name-desc,price-asc,price-desc,updated-asc,updated-desc'],
            'perPage' => ['integer', 'in:12,24,48'],
        ];
    }
}
