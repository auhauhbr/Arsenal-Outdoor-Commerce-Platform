<?php

namespace App\Http\Requests;

use App\CatalogHealthQuery;
use App\Http\Middleware\SetLocale;
use Illuminate\Validation\Rule;

class CatalogHealthRequest extends AdminCatalogRequest
{
    public function rules(): array
    {
        return parent::rules() + [
            'quality' => ['string', Rule::in(CatalogHealthQuery::QUALITIES)],
            'issue' => ['string', Rule::in(CatalogHealthQuery::ISSUES)],
            'translation' => ['string', Rule::in(SetLocale::LOCALES)],
            'product' => ['integer', 'min:1', 'max:'.PHP_INT_MAX],
        ];
    }
}
