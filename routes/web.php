<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Middleware\SetLocale;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Accueil : vers l'espace de l'utilisateur connecté, sinon vers la connexion.
Route::get('/', function (Request $request) {
    return $request->user()
        ? redirect(LoginController::accueil($request->user()->role))
        : redirect()->route('login');
});

// Changer la langue : gardée en session et, si l'utilisateur est connecté, dans son compte.
Route::get('/langue/{code}', function (Request $request, string $code) {
    abort_unless(in_array($code, SetLocale::LANGUES, true), 404);

    $request->session()->put('langue', $code);
    $request->user()?->update(['langue' => $code]);

    return back();
})->name('langue');

// Connexion (visiteurs seulement).
Route::middleware('guest')->group(function () {
    Route::get('/connexion', [LoginController::class, 'create'])->name('login');
    Route::post('/connexion', [LoginController::class, 'store'])->middleware('throttle:5,1');
});
Route::post('/deconnexion', [LoginController::class, 'destroy'])->middleware('auth')->name('logout');

// Espace administration : connecté ET rôle admin.
Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', Admin\TableauDeBordController::class)->name('tableau');
    Route::resource('cycles', Admin\CycleController::class)->except(['create', 'show']);
    Route::resource('annees', Admin\AnneeController::class)->except(['create', 'show']);
    Route::resource('classes', Admin\ClasseController::class)->except(['create', 'show'])->parameters(['classes' => 'classe']);
    Route::resource('matieres', Admin\MatiereController::class)->except(['create', 'show']);
    Route::resource('periodes', Admin\PeriodeController::class)->except(['create', 'show']);
    Route::get('programme', [Admin\ProgrammeController::class, 'index'])->name('programme.index');
    Route::post('programme', [Admin\ProgrammeController::class, 'store'])->name('programme.store');
    Route::delete('programme/{annee}/{matiere}', [Admin\ProgrammeController::class, 'destroy'])->name('programme.destroy');

    // Étape 3 : comptes, élèves et liens.
    Route::resource('comptes', Admin\CompteController::class)->except(['create', 'show'])->parameters(['comptes' => 'compte']);
    Route::resource('eleves', Admin\EleveController::class)->except(['create', 'show'])->parameters(['eleves' => 'eleve']);
    Route::post('eleves/{eleve}/parents', [Admin\EleveController::class, 'lierParent'])->name('eleves.parents.store');
    Route::delete('eleves/{eleve}/parents/{parent}', [Admin\EleveController::class, 'delierParent'])->name('eleves.parents.destroy');
    Route::get('enseignements', [Admin\EnseignementController::class, 'index'])->name('enseignements.index');
    Route::post('enseignements', [Admin\EnseignementController::class, 'store'])->name('enseignements.store');
    Route::delete('enseignements/{enseignant}/{classe}/{matiere}', [Admin\EnseignementController::class, 'destroy'])->name('enseignements.destroy');
});

// Espace enseignant (les pages de notes et d'absences viendront aux étapes suivantes).
Route::middleware(['auth', 'role:enseignant'])->prefix('enseignant')->name('enseignant.')->group(function () {
    Route::get('/', function (Request $request) {
        return view('enseignant.accueil', [
            'affectations' => $request->user()->enseignements()->with(['classe.annee.cycle', 'matiere'])->get(),
        ]);
    })->name('accueil');
});
