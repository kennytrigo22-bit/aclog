<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Categorie;
use App\Models\Formation;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/** Categories (filieres) de formations, gerees depuis la page Parametres. */
class CategorieController extends Controller
{
    public function store(Request $request)
    {
        $data = $request->validateWithBag('categories', [
            'nom' => ['required', 'string', 'max:120'],
            'couleur' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
        ], [], ['nom' => 'nom de la catégorie']);

        $base = Str::slug($data['nom']) ?: 'categorie';
        $cle = Str::limit($base, 55, '');
        for ($i = 2; Categorie::where('cle', $cle)->exists(); $i++) {
            $cle = Str::limit($base, 55, '') . '-' . $i;
        }

        Categorie::create([
            'cle' => $cle,
            'nom' => $data['nom'],
            'couleur' => $data['couleur'] ?? '#0E3A6B',
            'ordre' => (int) Categorie::max('ordre') + 1,
        ]);

        return $this->retour('Catégorie « ' . $data['nom'] . ' » ajoutée.');
    }

    public function update(Request $request, Categorie $categorie)
    {
        $data = $request->validateWithBag('categories', [
            'nom' => ['required', 'string', 'max:120'],
            'couleur' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'ordre' => ['nullable', 'integer', 'min:0', 'max:999'],
        ], [], ['nom' => 'nom de la catégorie']);

        $categorie->update($data + ['ordre' => $categorie->ordre]);

        return $this->retour('Catégorie « ' . $categorie->nom . ' » modifiée.');
    }

    public function destroy(Categorie $categorie)
    {
        $nb = Formation::where('categorie', $categorie->cle)->count();
        if ($nb > 0) {
            return $this->retour("Impossible de supprimer « {$categorie->nom} » : {$nb} formation(s) l'utilisent encore. Changez d'abord leur catégorie.", 'error');
        }

        $categorie->delete();

        return $this->retour('Catégorie supprimée.');
    }

    private function retour(string $message, string $type = 'success')
    {
        return redirect(route('admin.parametres') . '#categories')->with($type, $message);
    }
}
