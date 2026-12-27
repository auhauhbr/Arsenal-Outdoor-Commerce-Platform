<?php

namespace App\Http\Controllers\Admin;

use App\CatalogHealthQuery;
use App\Http\Controllers\Controller;
use App\Http\Requests\CatalogHealthRequest;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class CatalogHealthController extends Controller
{
    public function __invoke(CatalogHealthRequest $request, CatalogHealthQuery $catalog): Response|RedirectResponse
    {
        $filters = $request->validated();
        $data = $catalog->page($filters);
        if ($data['products']['current'] > $data['products']['last']) {
            return to_route('admin.catalog-health', [
                'language' => $request->route('language'),
                ...$filters,
                'page' => $data['products']['last'],
            ]);
        }

        return Inertia::render('Admin/CatalogHealth', ['staff' => $request->user()->staffIdentity()] + $data);
    }
}
