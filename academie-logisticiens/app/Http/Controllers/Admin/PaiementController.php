<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ChariowPulse;
use App\Models\Paiement;
use App\Notifications\PaiementRejete;
use App\Services\ValidationPaiement;
use Illuminate\Http\Request;

class PaiementController extends Controller
{
    public function index(Request $request)
    {
        $query = Paiement::with(['user', 'formation']);

        if ($request->filled('statut')) {
            $query->where('statut', $request->statut);
        }

        $paiements = $query->orderByDesc('created_at')->paginate(20);

        // Ventes Chariow payees qu'on n'a pas pu rattacher a un compte (e-mail inconnu, produit non associe...)
        $ventesNonRapprochees = ChariowPulse::where('statut', ChariowPulse::NON_RAPPROCHE)
            ->where('created_at', '>=', now()->subDays(60))->latest()->limit(20)->get();
        $dernierPulse = ChariowPulse::latest('id')->first();

        return view('admin.paiements.index', compact('paiements', 'ventesNonRapprochees', 'dernierPulse'));
    }

    public function capture(Paiement $paiement)
    {
        $disk = \Illuminate\Support\Facades\Storage::disk('local');
        abort_unless($paiement->capture_paiement && $disk->exists($paiement->capture_paiement), 404);

        return $disk->response($paiement->capture_paiement);
    }

    public function valider(Paiement $paiement)
    {
        if ($paiement->statut === 'valide') {
            return back()->with('error', 'Ce paiement est deja valide.');
        }

        app(ValidationPaiement::class)->valider($paiement, auth()->id());

        return back()->with('success', 'Paiement validé et inscription activée.');
    }

    /** Vente Chariow non rapprochee que l'equipe a reglee a la main (acces active, remboursement...). */
    public function venteTraitee(ChariowPulse $pulse)
    {
        $pulse->update(['statut' => ChariowPulse::TRAITE, 'message' => 'Traitée manuellement par ' . auth()->user()->name . '.']);

        return back()->with('success', 'Vente marquée comme traitée.');
    }

    public function rejeter(Request $request, Paiement $paiement)
    {
        if ($paiement->statut === 'valide') {
            return back()->with('error', 'Un paiement deja valide ne peut plus etre rejete.');
        }

        $request->validate(['note_admin' => 'required|string|max:500']);

        $paiement->update([
            'statut' => 'rejete',
            'note_admin' => $request->note_admin,
            'valide_par' => auth()->id(),
            'valide_at' => now(),
        ]);

        try {
            $paiement->user->notify(new PaiementRejete($paiement));
        } catch (\Throwable) {}

        return back()->with('success', 'Paiement rejeté.');
    }
}
