<?php

namespace App\Http\Controllers;

use App\Models\ChariowPulse;
use App\Models\Formation;
use App\Models\Paiement;
use App\Models\User;
use App\Services\Chariow;
use App\Services\ValidationPaiement;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Point d'arrivee des "Pulses" Chariow (webhooks) : une vente reussie debloque automatiquement la formation.
 * Contrat : https://chariow.dev/en/guides/pulse-security (signature HMAC du corps brut, anti-doublon par x-pulse-delivery-id).
 */
class ChariowPulseController extends Controller
{
    public function __invoke(Request $request, Chariow $chariow, ValidationPaiement $validation)
    {
        $brut = $request->getContent();

        if (!$chariow->signatureValide($brut, $request->header('x-chariow-signature'))) {
            return response('Signature invalide', 401);
        }

        $payload = json_decode($brut, true);
        $livraison = (string) $request->header('x-pulse-delivery-id');
        if (!is_array($payload) || $livraison === '') {
            return response('Requete invalide', 400);
        }

        try {
            $pulse = ChariowPulse::create([
                'delivery_id' => Str::limit($livraison, 120, ''),
                'evenement' => Str::limit((string) ($payload['event'] ?? $request->header('x-pulse-event')), 60, ''),
                'sale_id' => data_get($payload, 'sale.id'),
                'statut' => 'recu',
                'email_client' => Str::limit((string) data_get($payload, 'customer.email'), 250, ''),
                'produit' => Str::limit(trim(data_get($payload, 'product.name') . ' (' . data_get($payload, 'product.id') . ')'), 250, ''),
                'payload' => $brut,
            ]);
        } catch (UniqueConstraintViolationException) {
            return response('OK', 200); // nouvelle tentative d'une livraison deja traitee
        }

        [$statut, $message, $paiement] = match ($pulse->evenement) {
            'successful.sale' => $this->venteReussie($payload, $chariow, $validation),
            'failed.sale' => $this->venteEchouee($payload),
            default => [ChariowPulse::IGNORE, 'Événement non utilisé par le site.', null],
        };

        $pulse->update(['statut' => $statut, 'message' => Str::limit($message, 250), 'paiement_id' => $paiement?->id]);

        return response('OK', 200);
    }

    /** @return array{0: string, 1: string, 2: ?Paiement} */
    private function venteReussie(array $p, Chariow $chariow, ValidationPaiement $validation): array
    {
        $saleId = (string) data_get($p, 'sale.id');
        if (Str::startsWith($saleId, 'test_') || isset($p['note'])) {
            return [ChariowPulse::IGNORE, 'Notification de test reçue : la connexion avec Chariow fonctionne.', null];
        }

        $statutVente = data_get($p, 'sale.status');
        if ($statutVente && !in_array($statutVente, Chariow::STATUTS_PAYES, true)) {
            return [ChariowPulse::IGNORE, "Vente au statut « {$statutVente} » : rien à débloquer.", null];
        }

        $produitId = data_get($p, 'product.id');
        $paiement = $this->paiementDeLaVente($p);

        if (!$paiement) {
            // Achat fait directement sur la boutique : rattachement par l'e-mail du client et le produit.
            $user = User::where('email', Str::lower((string) data_get($p, 'customer.email')))->first();
            $formation = $produitId ? Formation::where('chariow_product_id', $produitId)
                ->orWhere('chariow_url', 'like', '%' . str_replace(['%', '_'], ['\%', '\_'], $produitId) . '%')->first() : null;

            if (!$user || !$formation) {
                $raison = !$formation ? 'aucune formation n\'est associée à ce produit Chariow' : 'aucun compte n\'utilise l\'e-mail du client';

                return [ChariowPulse::NON_RAPPROCHE, "Vente payée mais non rattachée : {$raison}.", null];
            }

            $paiement = Paiement::where('user_id', $user->id)->where('formation_id', $formation->id)
                ->where('methode', 'chariow')->where('statut', 'en_attente')->latest()->first()
                ?? Paiement::create([
                    'user_id' => $user->id,
                    'formation_id' => $formation->id,
                    'methode' => 'chariow',
                    'montant' => $formation->prix_effectif,
                    'statut' => 'en_attente',
                ]);
        }

        if (!Chariow::produitCorrespond($paiement->formation, $produitId)) {
            return [ChariowPulse::NON_RAPPROCHE, 'Le produit payé ne correspond pas à la formation de la commande.', $paiement];
        }

        if ($saleId && !$paiement->reference_externe) {
            $paiement->update(['reference_externe' => $saleId]);
        }

        $nouveau = $validation->valider($paiement, null, array_filter([
            'chariow_vente' => $saleId,
            'montant_paye' => data_get($p, 'sale.amount.formatted'),
            'devise' => data_get($p, 'sale.amount.currency'),
            'email_client' => data_get($p, 'customer.email'),
        ]));

        return [ChariowPulse::TRAITE, $nouveau ? 'Paiement confirmé : formation débloquée automatiquement.' : 'Paiement déjà validé.', $paiement];
    }

    /** @return array{0: string, 1: string, 2: ?Paiement} */
    private function venteEchouee(array $p): array
    {
        $paiement = $this->paiementDeLaVente($p);
        if ($paiement && $paiement->statut === 'en_attente') {
            $paiement->update(['statut' => 'rejete', 'note_admin' => 'Paiement échoué sur Chariow.', 'valide_at' => now()]);

            return [ChariowPulse::TRAITE, 'Paiement échoué : commande clôturée.', $paiement];
        }

        return [ChariowPulse::IGNORE, 'Échec de paiement sans commande en attente.', $paiement];
    }

    /** Commande du site liee a la vente : metadonnees envoyees a la creation du paiement, sinon identifiant de vente. */
    private function paiementDeLaVente(array $p): ?Paiement
    {
        $id = data_get($p, 'sale.custom_metadata.paiement_id');
        if ($id && ctype_digit((string) $id)) {
            $paiement = Paiement::with('formation')->where('methode', 'chariow')->find((int) $id);
            $userId = data_get($p, 'sale.custom_metadata.user_id');
            if ($paiement && (!$userId || (string) $paiement->user_id === (string) $userId)) {
                return $paiement;
            }
        }

        $saleId = data_get($p, 'sale.id');

        return $saleId ? Paiement::with('formation')->where('methode', 'chariow')->where('reference_externe', $saleId)->first() : null;
    }
}
