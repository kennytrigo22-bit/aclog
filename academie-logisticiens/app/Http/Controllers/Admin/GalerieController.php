<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\GalerieMedia;
use Illuminate\Http\Request;

/** Galerie photos / videos de l'accueil et de la page Galerie. */
class GalerieController extends Controller
{
    /** Taille maximale d'un fichier, en Ko (videos comprises). */
    public const TAILLE_MAX_KO = 204800;

    public function index()
    {
        $medias = GalerieMedia::orderBy('ordre')->orderByDesc('id')->get();

        return view('admin.galerie.index', compact('medias'));
    }

    public function store(Request $request)
    {
        $extensions = implode(',', array_merge(GalerieMedia::EXTENSIONS_IMAGE, GalerieMedia::EXTENSIONS_VIDEO));
        $request->validate([
            'fichiers' => ['required', 'array', 'min:1', 'max:30'],
            'fichiers.*' => ['required', 'file', "extensions:{$extensions}", 'max:' . self::TAILLE_MAX_KO],
            'titre' => ['nullable', 'string', 'max:255'],
        ], [
            'fichiers.required' => 'Choisissez au moins une photo ou une vidéo.',
            'fichiers.*.extensions' => 'Formats acceptés : photos JPG, PNG, WEBP et vidéos MP4, WEBM, MOV.',
            'fichiers.*.max' => 'Chaque fichier doit faire au plus 200 Mo.',
            'fichiers.*.uploaded' => "Le fichier n'a pas pu être envoyé (taille maximale du serveur dépassée ?).",
        ]);

        $fichiers = $request->file('fichiers');
        $ordre = (int) GalerieMedia::max('ordre');
        foreach ($fichiers as $fichier) {
            $video = in_array(strtolower($fichier->getClientOriginalExtension()), GalerieMedia::EXTENSIONS_VIDEO, true);
            // Une "image" doit en etre une vraiment (pas un fichier deguise) : verification du contenu.
            if (!$video && !@getimagesize($fichier->getRealPath())) {
                return back()->withErrors(['fichiers' => "« {$fichier->getClientOriginalName()} » n'est pas une image valide."]);
            }
        }
        foreach ($fichiers as $fichier) {
            $video = in_array(strtolower($fichier->getClientOriginalExtension()), GalerieMedia::EXTENSIONS_VIDEO, true);
            GalerieMedia::create([
                'type' => $video ? 'video' : 'image',
                'fichier' => $fichier->store('galerie', 'public'),
                'titre' => count($fichiers) === 1 ? $request->input('titre') : null,
                'ordre' => ++$ordre,
            ]);
        }

        return back()->with('success', count($fichiers) . ' élément(s) ajouté(s) à la galerie.');
    }

    public function update(Request $request, GalerieMedia $media)
    {
        $data = $request->validate([
            'titre' => ['nullable', 'string', 'max:255'],
            'ordre' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ]);
        $media->update(['titre' => $data['titre'] ?? null, 'ordre' => $data['ordre'] ?? $media->ordre]);

        return back()->with('success', 'Élément mis à jour.');
    }

    public function toggle(GalerieMedia $media)
    {
        $media->update(['actif' => !$media->actif]);

        return back()->with('success', $media->actif ? 'Élément affiché sur le site.' : 'Élément masqué du site.');
    }

    public function destroy(GalerieMedia $media)
    {
        $media->delete(); // le fichier est supprime par le modele

        return back()->with('success', 'Élément supprimé de la galerie.');
    }
}
