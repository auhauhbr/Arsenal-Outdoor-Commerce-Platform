<?php

namespace App\Http\Controllers\Admin;

use App\CatalogHealthQuery;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AdminHomeController extends Controller
{
    public function __invoke(Request $request, CatalogHealthQuery $catalog): Response
    {
        return Inertia::render('Admin/Home', ['staff' => $request->user()->staffIdentity()] + $catalog->dashboard());
    }
}
