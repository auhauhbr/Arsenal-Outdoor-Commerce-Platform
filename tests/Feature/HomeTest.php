<?php

use Inertia\Testing\AssertableInertia as Assert;

it('defaults to English', function () {
    $this->get('/')->assertRedirect('/en');
    $this->withCookie('language', 'de')->get('/')->assertRedirect('/en');
});

it('uses the selected language on the home page and subsequent visits', function (string $path, string $locale) {
    $this->withoutVite()->get("/$path")
        ->assertOk()
        ->assertSee('lang="'.$locale.'"', false)
        ->assertCookie('language', $path)
        ->assertInertia(fn (Assert $page) => $page->component('Home')->where('locale', $locale));

    $this->withCookie('language', $path)->get('/')->assertRedirect("/$path");
})->with([['en', 'en'], ['es', 'es'], ['pt-br', 'pt-BR']]);

it('rejects unknown language paths', function () {
    $this->get('/fr')->assertNotFound();
});
