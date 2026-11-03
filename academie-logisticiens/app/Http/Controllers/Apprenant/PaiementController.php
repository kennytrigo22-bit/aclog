<?php

namespace App\Http\Controllers\Apprenant;

use App\Http\Controllers\Controller;
use App\Models\CodePromo;
use App\Models\Formation;
use App\Models\Inscription;
use App\Models\NotificationInterne;
use App\Models\Paiement;
use App\Models\Parametre;
use App\Services\Chariow;
use App\Services\ValidationPaiement;
use Illuminate\Http\Request;

class PaiementController extends Controller
{
    public function initier(Formation $formation)
    {
        $user = auth()->user();

        abort_unless($formation->is_published || $user->role === 'admin', 404);

        $dejaInscrit = Inscription::where('user_id', $user->id)
            ->where('formation_id', $formation->id)
            ->whereIn('statut', ['active', 'terminee'])
            ->exists();

        if ($dejaInscrit) {
            return redirect()->route('apprenant.cours.index')
                ->with('info', 'Vous êtes déjà inscrit à cette formation.');
        }

        $numeroPaiement = Parametre::valeur('numero_paiement', '+242 068 287 915');
        $nomBeneficiaire = Parametre::valeur('nom_beneficiaire', 'Didi Chance AMBIA');
        $operateurs = Parametre::valeur('operateurs_mobile_money', 'MTN et Airtel');
        $delai = Parametre::valeur('delai_validation_paiement', 30);

        $chariowDispo = app(Chariow::class)->disponiblePour($formation);

        return view('apprenant.paiement.initier', compact(
            'formation', 'user', 'numeroPaiement', 'nomBeneficiaire', 'operateurs', 'delai', 'chariowDispo'
        ));
    }

    /** Paiement via Chariow : commande enregistree ici, puis redirection vers la page de paiement Chariow. */
    public function chariow(Formation $formation, Chariow $chariow)
    {
        $user = auth()->user();
        abort_unless($formation->is_published && $chariow->disponiblePour($formation), 404);

        if (Inscription::where('user_id', $user->id)->where('formation_id', $formation->id)->whereIn('statut', ['active', 'terminee'])->exists()) {
            return redirect()->route('apprenant.cours.index')->with('info', 'Vous êtes déjà inscrit à cette formation.');
        }

        // Une commande Chariow recente non payee est reutilisee (retour arriere, double clic...).
        $paiement = Paiement::where('user_id', $user->id)->where('formation_id', $formation->id)
            ->where('methode', 'chariow')->where('statut', 'en_attente')
            ->where('created_at', '>=', now()->subDay())->latest()->first()
            ?? Paiement::create([
                'user_id' => $user->id,
                'formation_id' => $formation->id,
                'methode' => 'chariow',
                'montant' => $formation->prix_effectif,
                'statut' => 'en_attente',
            ]);

        $adresse = $chariow->adressePaiement($paiement, $user, $formation);

        if ($adresse['deja_achete']) {
            return redirect()->route('apprenant.paiement.chariow.retour', $paiement)
                ->with('info', 'Chariow indique que vous avez déjà acheté cette formation. Votre accès sera activé dès réception de la confirmation ; sinon, contactez le support.');
        }

        if (!$adresse['url']) {
            return back()->with('error', 'Le paiement en ligne est momentanément indisponible pour cette formation. Contactez-nous ou réessayez plus tard.');
        }

        // Page relais : la CSP (form-action 'self') interdit d'enchainer un envoi de formulaire sur une redirection externe.
        return view('apprenant.paiement.redirection', ['url' => $adresse['url'], 'formation' => $formation]);
    }

    /**
     * Retour depuis Chariow : page d'attente qui se met a jour seule.
     * La confirmation arrive par Pulse ; si une cle API est configuree, on interroge aussi la vente (secours).
     */
    public function retourChariow(Paiement $paiement, Chariow $chariow, ValidationPaiement $validation)
    {
        abort_unless($paiement->user_id === auth()->id(), 404);
        $this->verifierVente($paiement, $chariow, $validation);
        $paiement->load('formation');

        return view('apprenant.paiement.chariow-retour', compact('paiement'));
    }

    /** Retour generique (lien de redirection configure sur le produit Chariow) : derniere commande Chariow de l'apprenant. */
    public function retourChariowGenerique()
    {
        $paiement = Paiement::where('user_id', auth()->id())->where('methode', 'chariow')->latest()->first();

        return $paiement
            ? redirect()->route('apprenant.paiement.chariow.retour', $paiement)
            : redirect()->route('apprenant.dashboard')->with('info', 'Votre paiement est en cours de vérification. La formation sera débloquée automatiquement dès sa confirmation.');
    }

    public function statut(Paiement $paiement, Chariow $chariow, ValidationPaiement $validation)
    {
        abort_unless($paiement->user_id === auth()->id(), 404);

        // Verification de secours au plus une fois par minute et par commande
        if (\Illuminate\Support\Facades\RateLimiter::attempt("chariow-vente:{$paiement->id}", 1, fn () => true, 60)) {
            $this->verifierVente($paiement, $chariow, $validation);
        }

        return response()->json([
            'statut' => $paiement->fresh()->statut,
            'url' => route('apprenant.cours.index'),
        ]);
    }

    private function verifierVente(Paiement $paiement, Chariow $chariow, ValidationPaiement $validation): void
    {
        if ($paiement->statut !== 'en_attente' || !$paiement->estChariow() || !$paiement->reference_externe) {
            return;
        }

        $vente = $chariow->vente($paiement->reference_externe);
        if ($vente && in_array($vente['status'] ?? null, Chariow::STATUTS_PAYES, true)
            && Chariow::produitCorrespond($paiement->formation, data_get($vente, 'product.id'))) {
            $validation->valider($paiement, null, array_filter([
                'chariow_vente' => $vente['id'] ?? null,
                'montant_paye' => data_get($vente, 'amount.formatted'),
                'devise' => data_get($vente, 'amount.currency'),
                'verifie_par' => 'api',
            ]));
        }
    }

    public function confirmer(Request $request, Formation $formation)
    {
        $request->validate([
            'capture_paiement' => 'required|file|mimes:jpg,jpeg,png,pdf|max:5120',
            'code_promo' => 'nullable|string|max:50',
            'utiliser_jetons' => 'nullable|boolean',
        ]);

        $user = auth()->user();

        abort_unless($formation->is_published, 404);

        $dejaAcces = Inscription::where('user_id', $user->id)->where('formation_id', $formation->id)
            ->whereIn('statut', ['active', 'terminee'])->exists();
        if ($dejaAcces) {
            return redirect()->route('apprenant.cours.index')->with('info', 'Vous etes deja inscrit a cette formation.');
        }

        $enAttente = Paiement::where('user_id', $user->id)->where('formation_id', $formation->id)
            ->where('statut', 'en_attente')->exists();
        if ($enAttente) {
            return redirect()->route('apprenant.dashboard')->with('info', 'Un paiement est deja en attente de validation pour cette formation.');
        }

        $montant = $formation->prix_effectif;
        $codePromo = null;
        $montantPromo = null;
        $jetonsUtilises = 0;

        if ($request->filled('code_promo')) {
            $codePromo = CodePromo::where('code', $request->code_promo)->first();
            if ($codePromo && $codePromo->estValide() && $codePromo->seAppliqueA($formation)) {
                if ($codePromo->type === 'pourcentage') {
                    $montantPromo = max(0, $montant - round($montant * min(100, $codePromo->valeur) / 100));
                } else {
                    $montantPromo = max(0, $montant - $codePromo->valeur);
                }
                $montant = $montantPromo;
            } else {
                $codePromo = null;
            }
        }

        $jetonsReserves = (int) Paiement::where('user_id', $user->id)->where('statut', 'en_attente')->sum('jetons_utilises');
        $jetonsDisponibles = max(0, $user->jetons - $jetonsReserves);

        if ($request->boolean('utiliser_jetons') && $jetonsDisponibles > 0) {
            $jetonsUtilises = min($jetonsDisponibles, $montant);
            $montant -= $jetonsUtilises;
        }

        $path = $request->file('capture_paiement')->store('paiements', 'local');

        $paiement = Paiement::create([
            'user_id' => $user->id,
            'formation_id' => $formation->id,
            'montant' => $formation->prix_effectif,
            'montant_promo' => $montantPromo,
            'code_promo_id' => $codePromo?->id,
            'jetons_utilises' => $jetonsUtilises,
            'capture_paiement' => $path,
            'statut' => 'en_attente',
        ]);

        Inscription::updateOrCreate(
            ['user_id' => $user->id, 'formation_id' => $formation->id],
            ['statut' => 'en_attente']
        );

        NotificationInterne::create([
            'user_id' => $user->id,
            'type' => 'paiement_recu',
            'titre' => 'Commande reçue',
            'message' => "Votre commande pour « {$formation->titre} » a été reçue. Validation sous " . Parametre::valeur('delai_validation_paiement', 30) . " minutes maximum.",
            'created_at' => now(),
        ]);

        if ($codePromo) {
            $codePromo->increment('nb_utilisations_actuel');
        }

        return view('apprenant.paiement.confirmation', compact('paiement', 'formation'));
    }
}
