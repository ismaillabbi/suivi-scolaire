<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

// Vérifie que les trois langues ont exactement les mêmes clés,
// et que chaque clé utilisée dans le code existe.
class TraductionsTest extends TestCase
{
    private function cles(array $tableau, string $prefixe = ''): array
    {
        $cles = [];
        foreach ($tableau as $cle => $valeur) {
            $cles = array_merge($cles, is_array($valeur) ? $this->cles($valeur, $prefixe.$cle.'.') : [$prefixe.$cle]);
        }

        return $cles;
    }

    private function langue(string $code): array
    {
        return $this->cles(require __DIR__.'/../../lang/'.$code.'/app.php');
    }

    public function test_les_trois_langues_ont_les_memes_cles(): void
    {
        $ar = $this->langue('ar');
        sort($ar);
        foreach (['fr', 'en'] as $code) {
            $autre = $this->langue($code);
            sort($autre);
            $this->assertSame($ar, $autre, "Les clés de $code diffèrent de l'arabe");
        }
    }

    public function test_chaque_cle_utilisee_dans_le_code_existe(): void
    {
        $existantes = $this->langue('ar');
        $racine = __DIR__.'/../..';
        $fichiers = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($racine.'/resources/views'));
        $code = file_get_contents($racine.'/routes/web.php');
        foreach ($fichiers as $f) {
            if ($f->isFile()) {
                $code .= file_get_contents($f->getPathname());
            }
        }
        foreach (glob($racine.'/app/{Http/Controllers/{,*/},Models/,Services/}*.php', GLOB_BRACE) as $f) {
            $code .= file_get_contents($f);
        }
        preg_match_all("/__\\('app\\.([a-z_.]+)'/", $code, $trouvees);
        foreach (array_unique($trouvees[1]) as $cle) {
            if (str_ends_with($cle, '.')) {
                continue; // clé construite dynamiquement, ex. 'app.onglet.'.$o
            }
            $this->assertContains($cle, $existantes, "Clé manquante : app.$cle");
        }
    }
}
