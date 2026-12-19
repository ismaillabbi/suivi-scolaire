<?php

use App\Http\Middleware\SetLocale;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('accueil');
});

// Changer la langue : on la garde en session et, si l'utilisateur est connecté, dans son compte.
Route::get('/langue/{code}', function (Request $request, string $code) {
    abort_unless(in_array($code, SetLocale::LANGUES, true), 404);

    $request->session()->put('langue', $code);
    $request->user()?->update(['langue' => $code]);

    return back();
})->name('langue');
