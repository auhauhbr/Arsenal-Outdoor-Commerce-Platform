<?php

namespace App\Http\Controllers;

use App\CatalogQuery;
use App\Http\Requests\CatalogRequest;
use Inertia\Inertia;
use Inertia\Response;

class CatalogController extends Controller
{
    public function __invoke(CatalogRequest $request): Response
    {
        $selection = $request->selection() + ['sort' => 'featured', 'perPage' => '12'];
        $catalog = new CatalogQuery($selection);

        return Inertia::render('Catalog', [
            'selection' => $selection,
            'groups' => $catalog->groups(),
            'products' => $catalog->page(),
        ]);
    }
}
