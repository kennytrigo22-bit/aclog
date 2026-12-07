<?php

namespace App\Http\Controllers\PublicSite;

use App\Http\Controllers\Controller;
use App\Models\Formation;
use App\Support\Catalogue;

class HomeController extends Controller
{
    public function index()
    {
        $publiees = Formation::where('is_published', true)->withCount('modules')->orderBy('ordre')->get();

        // Formation a la une : la premiere mise en avant, sinon la premiere publiee
        $aLaUne = $publiees->firstWhere('is_featured', true) ?? $publiees->first();

        $nbFormations = Catalogue::total($publiees);

        $galerie = \App\Models\GalerieMedia::visibles()->limit(12)->get();
        $galerieTotal = \App\Models\GalerieMedia::where('actif', true)->count();

        return view('public.home', compact('aLaUne', 'nbFormations', 'galerie', 'galerieTotal'));
    }

    public function galerie()
    {
        $medias = \App\Models\GalerieMedia::visibles()->get();

        return view('public.galerie', compact('medias'));
    }
}
