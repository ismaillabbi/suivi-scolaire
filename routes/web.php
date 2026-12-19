<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Enseignant;
use App\Http\Controllers\Personnel;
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

    // Étape 4 : relecture, publication des notes et relevé avec moyennes.
    Route::get('evaluations', [Admin\EvaluationController::class, 'index'])->name('evaluations.index');
    Route::get('evaluations/{evaluation}', [Admin\EvaluationController::class, 'show'])->name('evaluations.show');
    Route::post('evaluations/{evaluation}/publier', [Admin\EvaluationController::class, 'publier'])->name('evaluations.publier');
    Route::post('evaluations/{evaluation}/depublier', [Admin\EvaluationController::class, 'depublier'])->name('evaluations.depublier');
    Route::get('releve', Admin\ReleveController::class)->name('releve');

    // Étape 5 : absences et justifications.
    Route::get('absences', [Admin\AbsenceController::class, 'index'])->name('absences.index');
    Route::post('absences/{absence}/valider', [Admin\AbsenceController::class, 'valider'])->name('absences.valider');
    Route::post('absences/{absence}/refuser', [Admin\AbsenceController::class, 'refuser'])->name('absences.refuser');
    Route::get('absences/{absence}/justificatif', [Admin\AbsenceController::class, 'justificatif'])->name('absences.justificatif');

    // Étape 8 : annonces à sens unique.
    Route::get('annonces', [Admin\AnnonceController::class, 'index'])->name('annonces.index');
    Route::post('annonces', [Admin\AnnonceController::class, 'store'])->name('annonces.store');
    Route::delete('annonces/{annonce}', [Admin\AnnonceController::class, 'destroy'])->name('annonces.destroy');
});

// Étape 8 : messagerie privée avec les parents (administration et enseignants).
Route::middleware(['auth', 'role:admin,enseignant'])->prefix('messages')->name('messages.')->group(function () {
    Route::get('/', [Personnel\MessageController::class, 'index'])->name('index');
    Route::post('/', [Personnel\MessageController::class, 'store'])->name('store');
    Route::get('{conversation}', [Personnel\MessageController::class, 'show'])->name('show');
    Route::post('{conversation}', [Personnel\MessageController::class, 'repondre'])->name('repondre');
});

// Espace enseignant.
Route::middleware(['auth', 'role:enseignant'])->prefix('enseignant')->name('enseignant.')->group(function () {
    Route::get('/', Enseignant\AccueilController::class)->name('accueil');

    // Étape 4 : évaluations et saisie des notes (seulement dans les classes affectées).
    Route::get('notes', [Enseignant\NoteController::class, 'index'])->name('notes.index');
    Route::post('evaluations', [Enseignant\NoteController::class, 'storeEvaluation'])->name('evaluations.store');
    Route::get('evaluations/{evaluation}/notes', [Enseignant\NoteController::class, 'saisie'])->name('notes.saisie');
    Route::put('evaluations/{evaluation}/notes', [Enseignant\NoteController::class, 'enregistrer'])->name('notes.enregistrer');

    // Étape 5 : l'appel (absences par séance).
    Route::get('absences', [Enseignant\AbsenceController::class, 'index'])->name('absences.index');
    Route::post('absences', [Enseignant\AbsenceController::class, 'store'])->name('absences.store');
});
