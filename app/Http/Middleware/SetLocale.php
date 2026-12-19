<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    public const LANGUES = ['ar', 'fr', 'en'];

    // Choisit la langue de chaque requête :
    // 1) la langue enregistrée dans le compte de l'utilisateur connecté,
    // 2) sinon la langue gardée en session,
    // 3) sinon la langue par défaut (config/app.php).
    public function handle(Request $request, Closure $next): Response
    {
        // L'API n'a pas de session : on ne lit la session que si elle existe.
        $langue = $request->user()?->langue ?? ($request->hasSession() ? $request->session()->get('langue') : null);

        if (in_array($langue, self::LANGUES, true)) {
            App::setLocale($langue);
        }

        return $next($request);
    }
}
