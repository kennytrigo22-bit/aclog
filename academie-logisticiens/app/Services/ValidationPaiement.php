<?php

namespace App\Services;

use App\Models\Inscription;
use App\Models\NotificationInterne;
use App\Models\Paiement;
use App\Notifications\PaiementValide;
use Illuminate\Support\Facades\DB;

/** Validation d'un paiement : par l'administrateur (Mobile Money) ou automatiquement (vente Chariow confirmee). */
class ValidationPaiement
{
    /** @return bool false si le paiement etait deja valide (rien n'est refait) */
    public function valider(Paiement $paiement, ?int $validePar = null, array $details = []): bool
    {
        $fait = DB::transaction(function () use ($paiement, $validePar, $details) {
            $p = Paiement::lockForUpdate()->find($paiement->id);
            if (!$p || $p->statut === 'valide') {
                return false;
            }

            $p->update([
                'statut' => 'valide',
                'valide_par' => $validePar,
                'valide_at' => now(),
                'details' => $details ? array_merge($p->details ?? [], $details) : $p->details,
            ]);

            Inscription::updateOrCreate(
                ['user_id' => $p->user_id, 'formation_id' => $p->formation_id],
                ['statut' => 'active']
            );

            if ($p->jetons_utilises > 0) {
                $user = $p->user;
                $user->update(['jetons' => max(0, $user->jetons - $p->jetons_utilises)]);
            }

            $paiement->setRawAttributes($p->getAttributes(), true);

            return true;
        });

        if ($fait) {
            $paiement->loadMissing('user', 'formation');
            NotificationInterne::create([
                'user_id' => $paiement->user_id,
                'type' => 'paiement_valide',
                'titre' => 'Formation débloquée',
                'message' => "Votre paiement pour « {$paiement->formation?->titre} » est confirmé. Vous pouvez commencer la formation.",
                'created_at' => now(),
            ]);
            try {
                $paiement->user->notify(new PaiementValide($paiement));
            } catch (\Throwable) {
            }
        }

        return $fait;
    }
}
