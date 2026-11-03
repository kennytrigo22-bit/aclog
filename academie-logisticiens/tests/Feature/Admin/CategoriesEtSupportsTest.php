<?php

namespace Tests\Feature\Admin;

use App\Models\Categorie;
use App\Models\FormationRessource;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CategoriesEtSupportsTest extends TestCase
{
    // ───────── Categories ─────────

    public function test_admin_creates_renames_and_deletes_categories(): void
    {
        $this->actingAs($this->admin());

        $this->post(route('admin.categories.store'), ['nom' => 'Achats & Approvisionnement', 'couleur' => '#123456'])->assertRedirect();
        $cat = Categorie::where('cle', 'achats-approvisionnement')->firstOrFail();

        $this->put(route('admin.categories.update', $cat), ['nom' => 'Achats', 'couleur' => '#654321', 'ordre' => 9])->assertRedirect();
        $this->assertSame(['Achats', '#654321', 9], [$cat->fresh()->nom, $cat->fresh()->couleur, $cat->fresh()->ordre]);
        $this->assertSame('achats-approvisionnement', $cat->fresh()->cle, 'la cle ne change pas : les formations restent rattachees');

        // Visible dans le formulaire de formation et utilisable
        $this->get(route('admin.formations.create'))->assertOk()->assertSee('Achats');
        $f = $this->formation(['categorie' => $cat->cle, 'titre' => 'Formation Achats']);
        $this->get('/formations')->assertOk()->assertSee('Achats (1)');
        $this->get(route('formations.show', $f))->assertSee('Achats');

        // Suppression refusee tant qu'une formation l'utilise
        $this->delete(route('admin.categories.destroy', $cat))->assertRedirect()->assertSessionHas('error');
        $this->assertModelExists($cat);

        $f->update(['categorie' => 'logistique']);
        $this->delete(route('admin.categories.destroy', $cat))->assertSessionHas('success');
        $this->assertModelMissing($cat);
    }

    public function test_formation_must_use_an_existing_category_and_gestionnaire_cannot_manage_them(): void
    {
        $this->actingAs($this->admin())->post(route('admin.formations.store'), [
            'titre' => 'X', 'description' => 'Y', 'categorie' => 'inexistante', 'niveau' => 'debutant', 'prix' => 1000, 'duree_heures' => 2,
        ])->assertSessionHasErrors('categorie');

        $this->actingAs($this->gestionnaire())->post(route('admin.categories.store'), ['nom' => 'Pirate'])->assertForbidden();
    }

    public function test_formation_stores_chariow_product(): void
    {
        $f = $this->formation();
        $this->actingAs($this->admin())->put(route('admin.formations.update', $f), [
            'titre' => $f->titre, 'description' => 'Desc', 'categorie' => 'douane', 'niveau' => 'debutant', 'prix' => 25000, 'duree_heures' => 10,
            'chariow_product_id' => ' prd_abc123 ', 'chariow_url' => 'https://aclog.mychariow.com/prd_abc123/checkout',
        ])->assertSessionHasNoErrors();

        $this->assertSame('prd_abc123', $f->fresh()->chariow_product_id);
        $this->assertTrue($f->fresh()->estSurChariow());

        $this->put(route('admin.formations.update', $f), [
            'titre' => $f->titre, 'description' => 'Desc', 'categorie' => 'douane', 'niveau' => 'debutant', 'prix' => 25000, 'duree_heures' => 10,
            'chariow_product_id' => 'prd abc<script>', 'chariow_url' => 'http://pas-securise.com',
        ])->assertSessionHasErrors(['chariow_product_id', 'chariow_url']);
    }

    // ───────── Supports de cours ─────────

    public function test_admin_uploads_course_materials_and_enrolled_learner_downloads_them(): void
    {
        Storage::fake('local');
        $f = $this->formation();
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('admin.supports.store', $f), ['fichiers' => [
            UploadedFile::fake()->create('Module 1.pdf', 300, 'application/pdf'),
            UploadedFile::fake()->create('Cours.pptx', 200, 'application/vnd.openxmlformats-officedocument.presentationml.presentation'),
            UploadedFile::fake()->create('Video intro.mp4', 2000, 'video/mp4'),
        ]])->assertRedirect()->assertSessionHasNoErrors();

        $supports = $f->supports()->get();
        $this->assertCount(3, $supports);
        $this->assertEqualsCanonicalizing(['PDF', 'PowerPoint', 'Vidéo'], $supports->pluck('genre')->all());
        $pdf = $supports->firstWhere('nom_fichier', 'Module 1.pdf');
        Storage::disk('local')->assertExists($pdf->fichier);

        $this->get(route('admin.formations.contenu', $f))->assertOk()->assertSee('Supports de cours')->assertSee('Module 1');

        // Format refuse
        $this->post(route('admin.supports.store', $f), ['fichiers' => [UploadedFile::fake()->create('virus.exe', 10)]])->assertSessionHasErrors('fichiers.0');

        // Apprenant inscrit : visible et telechargeable ; non inscrit : refuse
        $inscrit = $this->apprenant();
        $this->inscrire($inscrit, $f);
        $this->actingAs($inscrit)->get(route('apprenant.cours.index'))->assertOk()->assertSee('Module 1')->assertSee('Télécharger · PDF');
        $this->get(route('apprenant.ressources.telecharger', $pdf))->assertOk()->assertDownload('Module 1.pdf');
        $this->actingAs($this->apprenant())->get(route('apprenant.ressources.telecharger', $pdf))->assertForbidden();

        // Suppression : le fichier disparait aussi
        $this->actingAs($admin)->delete(route('admin.supports.destroy', $pdf))->assertRedirect();
        Storage::disk('local')->assertMissing($pdf->fichier);
        $this->assertCount(2, $f->supports()->get());
    }

    public function test_ai_import_keeps_uploaded_documents_as_course_materials(): void
    {
        Storage::fake('local');
        \Illuminate\Support\Facades\Http::fake(['*' => \Illuminate\Support\Facades\Http::response([], 500)]);
        $f = $this->formation();

        $this->actingAs($this->admin())->post(route('admin.formations.gemini.analyze', $f), [
            'mode_contenu' => 'ajouter', 'mode_examens' => 'ajouter', 'conserver_supports' => '1',
            'documents' => [UploadedFile::fake()->create('Plan de cours.docx', 50, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document')],
        ]);

        $support = FormationRessource::where('formation_id', $f->id)->where('type', FormationRessource::SUPPORT)->firstOrFail();
        $this->assertSame('Plan de cours.docx', $support->nom_fichier);
        Storage::disk('local')->assertExists($support->fichier);
    }

    // ───────── Annuaire : drapeaux ─────────

    public function test_certified_list_shows_country_flag(): void
    {
        $f = $this->formation();
        $this->certificat($this->apprenant(['pays' => 'Sénégal']), $f, ['is_public' => true]);

        $this->get(route('annuaire-certifies'))->assertOk()->assertSee('assets/flags/sn.svg', false)->assertSee('alt="Sénégal"', false);
    }
}
