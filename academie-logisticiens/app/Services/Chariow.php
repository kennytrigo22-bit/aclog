<?php

namespace App\Services;

use App\Models\Formation;
use App\Models\Paiement;
use App\Models\Parametre;
use App\Models\User;
use App\Support\ProfilOptions;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Paiement des formations via Chariow (https://chariow.dev).
 *
 * - Avec une cle API : le site cree la session de paiement (POST /v1/checkout) avec l'identifiant du paiement
 *   en metadonnees et l'adresse de retour, puis redirige l'apprenant vers la page de paiement Chariow.
 * - Sans cle API : redirection vers le lien de paiement du produit renseigne sur la formation.
 * Dans les deux cas, la notification "Pulse" successful.sale (signee HMAC-SHA256) debloque la formation.
 */
class Chariow
{
    public const API = 'https://api.chariow.com/v1';

    /** Ventes considerees comme payees. */
    public const STATUTS_PAYES = ['completed', 'settled'];

    public function actif(): bool
    {
        return Parametre::valeur('chariow_actif', '0') === '1';
    }

    /** Chariow propose le paiement de cette formation (integration active + produit renseigne). */
    public function disponiblePour(Formation $formation): bool
    {
        return $this->actif() && $formation->estSurChariow();
    }

    public function boutiqueUrl(): string
    {
        return trim((string) Parametre::valeur('chariow_boutique_url', '')) ?: 'https://chariow.com';
    }

    public function cleApi(): ?string
    {
        return $this->secret('chariow_api_key');
    }

    public function secretPulse(): ?string
    {
        return $this->secret('chariow_pulse_secret');
    }

    /** Valeur masquee pour l'affichage dans l'administration (ex. sk_live_••••a1b2). */
    public function masque(?string $valeur): ?string
    {
        if (!$valeur) {
            return null;
        }
        $prefixe = preg_match('/^[a-z]+_(live_|test_)?/', $valeur, $m) ? $m[0] : '';

        return $prefixe . '••••' . Str::substr($valeur, -4);
    }

    /** Les secrets sont chiffres en base (APP_KEY) et ne sont jamais renvoyes en clair dans les formulaires. */
    public static function enregistrerSecret(string $cle, string $valeur): void
    {
        Parametre::definir($cle, $valeur === '' ? '' : Crypt::encryptString($valeur));
    }

    private function secret(string $cle): ?string
    {
        $brut = (string) Parametre::valeur($cle, '');
        if ($brut === '') {
            return null;
        }
        try {
            return Crypt::decryptString($brut);
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Adresse de la page de paiement Chariow pour ce paiement.
     * Essaie l'API (session liee au paiement), sinon le lien du produit pre-rempli avec les coordonnees de l'apprenant.
     *
     * @return array{url: ?string, deja_achete: bool}
     */
    public function adressePaiement(Paiement $paiement, User $user, Formation $formation): array
    {
        if ($this->cleApi() && filled($formation->chariow_product_id)) {
            $reponse = $this->creerSession($paiement, $user, $formation);
            if ($reponse !== null) {
                return $reponse;
            }
        }

        return ['url' => $this->lienProduit($user, $formation), 'deja_achete' => false];
    }

    /** @return array{url: ?string, deja_achete: bool}|null null si l'API n'a pas pu creer la session */
    private function creerSession(Paiement $paiement, User $user, Formation $formation): ?array
    {
        $pays = ProfilOptions::codePays($user->pays);
        $telephone = self::numeroNational((string) $user->telephone, $pays);
        if ($telephone === '' || $pays === 'XX') {
            return null; // l'API exige un telephone et un pays : la page produit les demandera
        }

        $corps = [
            'product_id' => $formation->chariow_product_id,
            'email' => $user->email,
            'first_name' => Str::limit((string) ($user->prenom ?: $user->name), 50, ''),
            'last_name' => Str::limit((string) $user->name, 50, ''),
            'phone' => ['number' => $telephone, 'country_code' => $pays],
            'redirect_url' => route('apprenant.paiement.chariow.retour', $paiement),
            'custom_metadata' => [
                'paiement_id' => (string) $paiement->id,
                'user_id' => (string) $user->id,
                'formation_id' => (string) $formation->id,
            ],
        ];
        if (request()->ip()) {
            $corps['customer_ip'] = request()->ip();
        }

        try {
            $r = Http::withToken($this->cleApi())->acceptJson()->timeout(20)->post(self::API . '/checkout', $corps);
        } catch (\Throwable $e) {
            Log::warning('Chariow checkout injoignable', ['erreur' => $e->getMessage()]);

            return null;
        }

        if (!$r->successful()) {
            Log::warning('Chariow checkout refuse', ['statut' => $r->status(), 'message' => $r->json('message'), 'erreurs' => $r->json('errors')]);

            return null;
        }

        $data = $r->json('data') ?? [];
        $saleId = data_get($data, 'purchase.id');
        if ($saleId) {
            $paiement->update(['reference_externe' => $saleId]);
        }

        return match ($data['step'] ?? null) {
            'payment' => ['url' => data_get($data, 'payment.checkout_url'), 'deja_achete' => false],
            'completed' => ['url' => route('apprenant.paiement.chariow.retour', $paiement), 'deja_achete' => false],
            'already_purchased' => ['url' => null, 'deja_achete' => true],
            default => null,
        };
    }

    /** Indicatifs telephoniques des pays proposes a l'inscription. */
    private const INDICATIFS = [
        'CG' => '242', 'CD' => '243', 'CM' => '237', 'GA' => '241', 'TD' => '235', 'CF' => '236', 'GQ' => '240', 'AO' => '244',
        'BI' => '257', 'RW' => '250', 'SN' => '221', 'CI' => '225', 'BJ' => '229', 'TG' => '228', 'ML' => '223', 'BF' => '226',
        'NE' => '227', 'GN' => '224', 'GW' => '245', 'MR' => '222', 'GM' => '220', 'GH' => '233', 'NG' => '234', 'LR' => '231',
        'SL' => '232', 'CV' => '238', 'MA' => '212', 'DZ' => '213', 'TN' => '216', 'LY' => '218', 'EG' => '20', 'SD' => '249',
        'SS' => '211', 'ET' => '251', 'ER' => '291', 'DJ' => '253', 'SO' => '252', 'KE' => '254', 'UG' => '256', 'TZ' => '255',
        'MZ' => '258', 'MG' => '261', 'MU' => '230', 'SC' => '248', 'KM' => '269', 'ZM' => '260', 'ZW' => '263', 'MW' => '265',
        'BW' => '267', 'NA' => '264', 'ZA' => '27', 'LS' => '266', 'SZ' => '268', 'ST' => '239', 'FR' => '33', 'BE' => '32',
        'CH' => '41', 'CA' => '1', 'US' => '1', 'GB' => '44', 'DE' => '49', 'IT' => '39', 'ES' => '34', 'PT' => '351',
        'CN' => '86', 'IN' => '91', 'BR' => '55', 'AE' => '971', 'TR' => '90',
    ];

    /** Numero sans indicatif (chiffres uniquement), comme l'attend l'API : "+242 06 123 45 67" -> "061234567". */
    public static function numeroNational(string $telephone, string $pays): string
    {
        $chiffres = preg_replace('/\D+/', '', $telephone);
        $international = str_starts_with(trim($telephone), '+') || str_starts_with($chiffres, '00');
        $chiffres = preg_replace('/^00/', '', $chiffres);
        $indicatif = self::INDICATIFS[$pays] ?? null;

        if ($indicatif && $international && str_starts_with($chiffres, $indicatif)) {
            $chiffres = substr($chiffres, strlen($indicatif));
        }

        return $chiffres;
    }

    /** Lien de paiement du produit (renseigne sur la formation), pre-rempli avec les coordonnees de l'apprenant. */
    public function lienProduit(User $user, Formation $formation): ?string
    {
        $url = trim((string) $formation->chariow_url);
        if ($url === '' && filled($formation->chariow_product_id)) {
            $url = rtrim($this->boutiqueUrl(), '/') . '/' . $formation->chariow_product_id . '/checkout';
        }
        if ($url === '' || !Str::startsWith($url, 'https://')) {
            return null;
        }

        $params = array_filter([
            'email' => $user->email,
            'first_name' => $user->prenom ?: $user->name,
            'last_name' => $user->name,
            'country' => ProfilOptions::codePays($user->pays) !== 'XX' ? ProfilOptions::codePays($user->pays) : null,
        ]);

        return $url . (str_contains($url, '?') ? '&' : '?') . http_build_query($params);
    }

    /** Lit une vente sur Chariow (verification de secours au retour de l'apprenant). */
    public function vente(string $saleId): ?array
    {
        if (!$this->cleApi() || !preg_match('/^[A-Za-z0-9_-]{3,120}$/', $saleId)) {
            return null;
        }
        try {
            $r = Http::withToken($this->cleApi())->acceptJson()->timeout(15)->get(self::API . '/sales/' . $saleId);
        } catch (\Throwable) {
            return null;
        }

        return $r->successful() ? $r->json('data') : null;
    }

    /** Signature "sha256=<hex>" = HMAC-SHA256 du corps brut avec le secret de signature du Pulse (whsec_...). */
    public function signatureValide(string $corpsBrut, ?string $signature): bool
    {
        $secret = $this->secretPulse();
        if (!$secret || !$signature || !str_starts_with($signature, 'sha256=')) {
            return false;
        }

        return hash_equals('sha256=' . hash_hmac('sha256', $corpsBrut, $secret), $signature);
    }

    /** Le produit de la vente correspond-il a la formation ? (seulement verifiable avec un identifiant prd_...) */
    public static function produitCorrespond(Formation $formation, ?string $produitId): bool
    {
        $attendu = (string) $formation->chariow_product_id;

        return !str_starts_with($attendu, 'prd_') || !$produitId || $produitId === $attendu;
    }
}
