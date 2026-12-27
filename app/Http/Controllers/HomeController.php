<?php

namespace App\Http\Controllers;

use App\Http\Middleware\Storefront;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class HomeController extends Controller
{
    public function redirect(Request $request): RedirectResponse
    {
        $language = $request->cookie('language', 'en');

        return to_route('home', isset(Storefront::LOCALES[$language]) ? $language : 'en');
    }

    public function show(): Response
    {
        $base = Product::visible()->with(['brand', 'images']);
        $featured = (clone $base)->where('featured', true)->orderBy('position')->orderBy('id')->limit(12);
        $camp = (clone $base)->whereNotNull('camp_position')->orderBy('camp_position')->orderBy('id')->limit(12);

        return Inertia::render('Home', [
            'featured' => $featured->get()->map->card(),
            'arrivals' => (clone $base)->where('is_new', true)->orderBy('position')->orderBy('id')->limit(12)->get()->map->card(),
            'camp' => $camp->get()->map->card(),
        ]);
    }
}
