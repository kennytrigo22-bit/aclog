<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Formation;
use App\Models\FormationRessource;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/** Supports de cours (PDF, Word, PowerPoint, video...) deposes tels quels, sans analyse IA, et telechargeables par les apprenants. */
class SupportCoursController extends Controller
{
    /** Taille maximale d'un fichier, en Ko (videos comprises). */
    public const TAILLE_MAX_KO = 512000;

    public function store(Request $request, Formation $formation)
    {
        $request->validate([
            'fichiers' => ['required', 'array', 'min:1', 'max:20'],
            'fichiers.*' => ['required', 'file', 'extensions:' . implode(',', FormationRessource::EXTENSIONS_SUPPORT), 'max:' . self::TAILLE_MAX_KO],
            'titre' => ['nullable', 'string', 'max:255'],
        ], [
            'fichiers.required' => 'Choisissez au moins un fichier.',
            'fichiers.*.extensions' => 'Formats acceptés : PDF, Word, PowerPoint, Excel, vidéo (MP4, WEBM, MOV), audio (MP3) ou ZIP.',
            'fichiers.*.max' => 'Chaque fichier doit faire au plus 500 Mo.',
            'fichiers.*.uploaded' => "Le fichier n'a pas pu être envoyé (taille maximale du serveur dépassée ?).",
        ]);

        $fichiers = $request->file('fichiers');
        foreach ($fichiers as $fichier) {
            // Le titre saisi ne s'applique que si un seul fichier est envoye ; sinon, le nom de chaque fichier.
            FormationRessource::enregistrerSupport($formation, $fichier, count($fichiers) === 1 ? $request->input('titre') : null);
        }

        return redirect(route('admin.formations.contenu', $formation) . '#supports')
            ->with('success', count($fichiers) . ' support(s) de cours ajouté(s).');
    }

    public function update(Request $request, FormationRessource $ressource)
    {
        abort_unless($ressource->estSupport(), 404);
        $ressource->update($request->validate(['titre' => ['required', 'string', 'max:255']]));

        return redirect(route('admin.formations.contenu', $ressource->formation_id) . '#supports')->with('success', 'Support renommé.');
    }

    public function telecharger(FormationRessource $ressource)
    {
        $disk = Storage::disk('local');
        abort_unless($ressource->fichier && $disk->exists($ressource->fichier), 404);

        return $disk->download($ressource->fichier, $ressource->nom_fichier ?: basename($ressource->fichier));
    }

    public function destroy(FormationRessource $ressource)
    {
        abort_unless($ressource->estSupport(), 404);
        $formationId = $ressource->formation_id;
        $ressource->delete(); // le fichier est supprime par le modele

        return redirect(route('admin.formations.contenu', $formationId) . '#supports')->with('success', 'Support supprimé.');
    }
}
