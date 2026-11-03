<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Parametre;
use App\Services\Chariow;
use Illuminate\Http\Request;

/** Reglages Chariow (page Parametres). La cle API et le secret de signature sont chiffres en base. */
class ChariowParametreController extends Controller
{
    public function update(Request $request)
    {
        $data = $request->validate([
            'chariow_actif' => ['nullable', 'boolean'],
            'chariow_boutique_url' => ['nullable', 'url:https', 'max:255'],
            'chariow_api_key' => ['nullable', 'string', 'max:255', 'regex:/^\S+$/'],
            'chariow_pulse_secret' => ['nullable', 'string', 'max:255', 'regex:/^\S+$/'],
            'effacer_api_key' => ['nullable', 'boolean'],
            'effacer_pulse_secret' => ['nullable', 'boolean'],
        ], [], [
            'chariow_boutique_url' => 'adresse de la boutique',
            'chariow_api_key' => 'clé API',
            'chariow_pulse_secret' => 'secret de signature',
        ]);

        Parametre::definir('chariow_actif', $request->boolean('chariow_actif') ? '1' : '0');
        Parametre::definir('chariow_boutique_url', rtrim((string) ($data['chariow_boutique_url'] ?? ''), '/'));

        // Champ laisse vide = valeur actuelle conservee (elle n'est jamais renvoyee dans le formulaire).
        foreach (['api_key', 'pulse_secret'] as $cle) {
            if ($request->boolean("effacer_{$cle}")) {
                Chariow::enregistrerSecret("chariow_{$cle}", '');
            } elseif (filled($data["chariow_{$cle}"] ?? null)) {
                Chariow::enregistrerSecret("chariow_{$cle}", trim($data["chariow_{$cle}"]));
            }
        }

        return redirect(route('admin.parametres') . '#chariow')->with('success', 'Réglages Chariow enregistrés.');
    }
}
