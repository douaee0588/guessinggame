<?php
declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;

abstract class Controller
{
    /**
     * Page d'un service (espace client ou professionnel), avec le menu commun.
     * Les données de la mise en page sont préparées avant la vue : certains composants
     * (écran vide…) utilisent la photo de la page.
     */
    protected function page(string $view, string $title, array $options, array $data = []): View
    {
        $layoutData = module_layout_data($title, $options);
        response_header('Cache-Control: private, no-store, max-age=0');
        response_header('X-Frame-Options: DENY');
        return view($view, $data + ['layoutData' => $layoutData]);
    }

    /** Page publique de la plateforme (accueil, entreprises). */
    protected function platformPage(string $view, array $data, array $ctx, string $title, string $description,
        array $nav, array $switch, string $cta, string $ctaHref): View
    {
        return view($view, $data + ['layoutData' => compact('ctx', 'title', 'description', 'nav', 'ctaHref', 'cta', 'switch')]);
    }

    /** Page de l'espace professionnel (création, documents, photos, tableau de bord). */
    protected function proPage(string $view, array $data, string $title, string $bodyClass = '', array $css = [], array $js = []): View
    {
        return view($view, $data + ['layoutData' => compact('title', 'bodyClass', 'css', 'js')]);
    }
}
