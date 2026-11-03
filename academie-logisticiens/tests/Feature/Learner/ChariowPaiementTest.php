<?php

namespace Tests\Feature\Learner;

use App\Models\ChariowPulse;
use App\Models\Inscription;
use App\Models\Paiement;
use App\Models\Parametre;
use App\Services\Chariow;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ChariowPaiementTest extends TestCase
{
    private const SECRET = 'whsec_test_secret_123';

    private function configurer(bool $avecApi = false): void
    {
        Parametre::definir('chariow_actif', '1');
        Parametre::definir('chariow_boutique_url', 'https://aclog.mychariow.com');
        Chariow::enregistrerSecret('chariow_pulse_secret', self::SECRET);
        if ($avecApi) {
            Chariow::enregistrerSecret('chariow_api_key', 'sk_live_cle_de_test');
        }
    }

    private function pulse(array $payload, ?string $secret = self::SECRET, string $livraison = 'dlv_1')
    {
        // Corps compact avec "\/" echappes, comme l'envoie Chariow : la signature porte sur ces octets exacts.
        $brut = json_encode($payload);
        $headers = [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_PULSE_DELIVERY_ID' => $livraison,
            'HTTP_X_PULSE_EVENT' => $payload['event'] ?? '',
        ];
        if ($secret) {
            $headers['HTTP_X_CHARIOW_SIGNATURE'] = 'sha256=' . hash_hmac('sha256', $brut, $secret);
        }

        return $this->call('POST', '/webhooks/chariow', [], [], [], $headers, $brut);
    }

    private function vente(array $over = []): array
    {
        return array_replace_recursive([
            'event' => 'successful.sale',
            'sale' => ['id' => 'sal_abc123', 'status' => 'completed', 'amount' => ['formatted' => '25 000 FCFA', 'currency' => 'XOF'], 'custom_metadata' => null],
            'product' => ['id' => 'prd_formation1', 'name' => 'Formation'],
            'customer' => ['email' => 'inconnu@example.test'],
            'store' => ['url' => 'https://aclog.mychariow.com/path'],
        ], $over);
    }

    public function test_successful_sale_with_metadata_unlocks_the_course_automatically(): void
    {
        $this->configurer();
        $user = $this->apprenant();
        $f = $this->formation(['chariow_product_id' => 'prd_formation1']);
        $p = $this->paiement($user, $f, ['methode' => 'chariow']);

        $this->pulse($this->vente(['sale' => ['custom_metadata' => ['paiement_id' => (string) $p->id, 'user_id' => (string) $user->id]]]))->assertOk();

        $p->refresh();
        $this->assertSame('valide', $p->statut);
        $this->assertNull($p->valide_par);
        $this->assertSame('sal_abc123', $p->reference_externe);
        $this->assertSame('25 000 FCFA', $p->details['montant_paye']);
        $this->assertTrue(Inscription::where('user_id', $user->id)->where('formation_id', $f->id)->where('statut', 'active')->exists());
        $this->assertSame(ChariowPulse::TRAITE, ChariowPulse::firstOrFail()->statut);

        // Nouvelle tentative de la meme livraison : ignoree sans erreur
        $this->pulse($this->vente(), self::SECRET, 'dlv_1')->assertOk();
        $this->assertSame(1, ChariowPulse::count());
    }

    public function test_sale_made_on_the_store_is_matched_by_customer_email_and_product(): void
    {
        $this->configurer();
        $user = $this->apprenant(['email' => 'acheteur@example.test']);
        $f = $this->formation(['chariow_product_id' => 'prd_formation1']);

        $this->pulse($this->vente(['customer' => ['email' => 'Acheteur@Example.test']]))->assertOk();

        $p = Paiement::where('user_id', $user->id)->firstOrFail();
        $this->assertSame(['chariow', 'valide', $f->id], [$p->methode, $p->statut, $p->formation_id]);
    }

    public function test_unknown_buyer_is_listed_for_the_admin_and_nothing_is_unlocked(): void
    {
        $this->configurer();
        $this->formation(['chariow_product_id' => 'prd_formation1']);

        $this->pulse($this->vente())->assertOk();

        $this->assertSame(0, Paiement::count());
        $this->assertSame(ChariowPulse::NON_RAPPROCHE, ChariowPulse::firstOrFail()->statut);
        $this->actingAs($this->admin())->get(route('admin.paiements.index'))->assertOk()
            ->assertSee('Ventes Chariow à traiter manuellement')->assertSee('inconnu@example.test');
    }

    public function test_invalid_or_missing_signature_is_rejected(): void
    {
        $this->configurer();
        $user = $this->apprenant();
        $f = $this->formation(['chariow_product_id' => 'prd_formation1']);
        $p = $this->paiement($user, $f, ['methode' => 'chariow']);
        $payload = $this->vente(['sale' => ['custom_metadata' => ['paiement_id' => (string) $p->id]]]);

        $this->pulse($payload, 'whsec_mauvais')->assertStatus(401);
        $this->pulse($payload, null)->assertStatus(401);

        $this->assertSame('en_attente', $p->fresh()->statut);
        $this->assertSame(0, ChariowPulse::count());
    }

    public function test_product_mismatch_and_test_pulses_do_not_unlock(): void
    {
        $this->configurer();
        $user = $this->apprenant();
        $f = $this->formation(['chariow_product_id' => 'prd_formation1']);
        $p = $this->paiement($user, $f, ['methode' => 'chariow']);

        $this->pulse($this->vente(['product' => ['id' => 'prd_autre'], 'sale' => ['custom_metadata' => ['paiement_id' => (string) $p->id]]]), self::SECRET, 'dlv_a')->assertOk();
        $this->assertSame('en_attente', $p->fresh()->statut);

        $this->pulse(['event' => 'successful.sale', 'note' => 'test', 'sale' => ['id' => 'test_sale_1']], self::SECRET, 'dlv_b')->assertOk();
        $this->assertSame(ChariowPulse::IGNORE, ChariowPulse::where('delivery_id', 'dlv_b')->value('statut'));
    }

    public function test_failed_sale_closes_the_pending_order(): void
    {
        $this->configurer();
        $user = $this->apprenant();
        $f = $this->formation(['chariow_product_id' => 'prd_formation1']);
        $p = $this->paiement($user, $f, ['methode' => 'chariow', 'reference_externe' => 'sal_x']);

        $this->pulse(['event' => 'failed.sale', 'sale' => ['id' => 'sal_x', 'status' => 'failed']])->assertOk();

        $this->assertSame('rejete', $p->fresh()->statut);
    }

    public function test_buy_button_creates_an_api_checkout_and_redirects_to_chariow(): void
    {
        $this->configurer(avecApi: true);
        Http::fake(['api.chariow.com/v1/checkout' => Http::response(['data' => [
            'step' => 'payment',
            'purchase' => ['id' => 'sal_new1', 'status' => 'awaiting_payment'],
            'payment' => ['checkout_url' => 'https://pay.chariow.com/checkout/xyz'],
        ]])]);
        $user = $this->apprenant(['telephone' => '+242 06 123 45 67']);
        $f = $this->formation(['chariow_product_id' => 'prd_formation1']);

        $this->actingAs($user)->get(route('apprenant.paiement.initier', $f))->assertOk()->assertSee('Payer en ligne avec Chariow');
        $this->post(route('apprenant.paiement.chariow', $f))->assertOk()->assertSee('https://pay.chariow.com/checkout/xyz', false);

        $p = Paiement::firstOrFail();
        $this->assertSame(['chariow', 'en_attente', 'sal_new1'], [$p->methode, $p->statut, $p->reference_externe]);
        Http::assertSent(fn ($r) => $r->hasHeader('Authorization', 'Bearer sk_live_cle_de_test')
            && $r['product_id'] === 'prd_formation1'
            && $r['custom_metadata']['paiement_id'] === (string) $p->id
            && $r['phone'] === ['number' => '061234567', 'country_code' => 'CG']
            && $r['redirect_url'] === route('apprenant.paiement.chariow.retour', $p));
    }

    public function test_without_api_key_the_product_link_is_used_prefilled(): void
    {
        $this->configurer();
        $user = $this->apprenant(['email' => 'lien@example.test']);
        $f = $this->formation(['chariow_url' => 'https://aclog.mychariow.com/prd_formation1/checkout']);

        $this->actingAs($user)->post(route('apprenant.paiement.chariow', $f))->assertOk()
            ->assertSee('https://aclog.mychariow.com/prd_formation1/checkout?email=lien%40example.test', false);
    }

    public function test_return_page_confirms_through_the_api_and_shows_status(): void
    {
        $this->configurer(avecApi: true);
        Http::fake(['api.chariow.com/v1/sales/sal_ret' => Http::response(['data' => ['id' => 'sal_ret', 'status' => 'completed', 'product' => ['id' => 'prd_formation1']]])]);
        $user = $this->apprenant();
        $f = $this->formation(['chariow_product_id' => 'prd_formation1']);
        $p = $this->paiement($user, $f, ['methode' => 'chariow', 'reference_externe' => 'sal_ret']);

        $this->actingAs($user)->get(route('apprenant.paiement.chariow.retour', $p))->assertOk()->assertSee('Paiement confirmé');
        $this->assertSame('valide', $p->fresh()->statut);
        $this->getJson(route('apprenant.paiement.statut', $p))->assertOk()->assertJsonPath('statut', 'valide');

        // La commande d'un autre apprenant n'est pas consultable
        $this->actingAs($this->apprenant())->get(route('apprenant.paiement.chariow.retour', $p))->assertNotFound();
    }

    public function test_formation_without_chariow_keeps_mobile_money_and_disabled_integration_hides_button(): void
    {
        $user = $this->apprenant();
        $f = $this->formation(['chariow_product_id' => 'prd_formation1']);

        $this->actingAs($user)->get(route('apprenant.paiement.initier', $f))->assertOk()->assertDontSee('Payer en ligne avec Chariow');
        $this->post(route('apprenant.paiement.chariow', $f))->assertNotFound();
    }

    public function test_admin_saves_encrypted_chariow_settings(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('admin.chariow.update'), [
            'chariow_actif' => '1',
            'chariow_api_key' => 'sk_live_abcdef123456',
            'chariow_pulse_secret' => 'whsec_zyx987',
        ])->assertRedirect();

        $chariow = app(Chariow::class);
        $this->assertTrue($chariow->actif());
        $this->assertSame('sk_live_abcdef123456', $chariow->cleApi());
        $this->assertNotSame('sk_live_abcdef123456', Parametre::where('cle', 'chariow_api_key')->value('valeur'), 'cle chiffree en base');

        // champ vide = cle conservee ; jamais affichee en clair
        $this->post(route('admin.chariow.update'), ['chariow_actif' => '1', 'chariow_api_key' => ''])->assertRedirect();
        $this->assertSame('sk_live_abcdef123456', app(Chariow::class)->cleApi());
        $this->get(route('admin.parametres'))->assertOk()->assertDontSee('sk_live_abcdef123456')->assertSee('sk_live_••••3456');

        // le formulaire generique ne peut pas ecrire les secrets en clair
        $this->post(route('admin.parametres.update'), ['parametres' => [['cle' => 'chariow_api_key', 'valeur' => 'pirate']]]);
        $this->assertSame('sk_live_abcdef123456', app(Chariow::class)->cleApi());

        $this->actingAs($this->gestionnaire())->post(route('admin.chariow.update'), ['chariow_actif' => '0'])->assertForbidden();
    }

    public function test_top_bar_shows_chariow_link_before_youtube(): void
    {
        // Lien de la boutique : section Contact des parametres, comme YouTube et Facebook
        $this->actingAs($this->admin())->post(route('admin.parametres.update'), ['parametres' => [
            ['cle' => 'chariow_boutique_url', 'valeur' => ' https://aclog.mychariow.com/ '],
        ]])->assertRedirect();
        $this->assertSame('https://aclog.mychariow.com', Parametre::valeur('chariow_boutique_url'));
        $this->get(route('admin.parametres'))->assertSee('Lien de la boutique Chariow');

        // Une adresse non https (ou du code) n'est pas enregistree
        $this->post(route('admin.parametres.update'), ['parametres' => [['cle' => 'chariow_boutique_url', 'valeur' => 'javascript:alert(1)']]]);
        $this->assertSame('', Parametre::valeur('chariow_boutique_url'));
        $this->assertStringContainsString('href="https://chariow.com"', $this->get('/')->getContent());

        Parametre::definir('chariow_boutique_url', 'https://aclog.mychariow.com');

        $html = $this->get('/')->assertOk()->getContent();
        $this->assertStringContainsString('href="https://aclog.mychariow.com"', $html);
        $this->assertLessThan(strpos($html, 'aria-label="YouTube"'), strpos($html, 'aria-label="Boutique Chariow"'));
    }
}
