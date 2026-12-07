<?php

namespace Tests\Feature\Admin;

use App\Models\GalerieMedia;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class GalerieTest extends TestCase
{
    public function test_admin_adds_photos_and_videos_and_they_show_on_home_and_gallery_page(): void
    {
        Storage::fake('public');
        $this->actingAs($this->admin());

        $this->post(route('admin.galerie.store'), ['fichiers' => [
            UploadedFile::fake()->image('remise.jpg', 800, 600),
            UploadedFile::fake()->create('session.mp4', 500, 'video/mp4'),
        ]])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertSame(['image', 'video'], GalerieMedia::orderBy('ordre')->pluck('type')->all());
        $photo = GalerieMedia::where('type', 'image')->firstOrFail();
        Storage::disk('public')->assertExists($photo->fichier);

        $this->patch(route('admin.galerie.update', $photo), ['titre' => 'Remise des certificats', 'ordre' => 0])->assertRedirect();
        $this->get(route('admin.galerie.index'))->assertOk()->assertSee('Remise des certificats');

        // Accueil : carrousel juste apres "Nos filieres", bouton Voir plus ; page Galerie ; lien du pied de page
        $home = $this->get('/')->assertOk()->assertSee('Le cabinet en images')->assertSee($photo->url, false)->getContent();
        $this->assertGreaterThan(strpos($home, 'Trois piliers pour'), strpos($home, 'data-gal'));
        $this->assertStringContainsString('href="' . route('galerie') . '"', $home);
        $this->get(route('galerie'))->assertOk()->assertSee('Remise des certificats')->assertSee('video/mp4', false);

        // Masquer : disparait du site ; supprimer : fichier efface
        $this->patch(route('admin.galerie.toggle', $photo));
        $this->get(route('galerie'))->assertDontSee('Remise des certificats');
        $this->delete(route('admin.galerie.destroy', $photo))->assertRedirect();
        Storage::disk('public')->assertMissing($photo->fichier);
    }

    public function test_empty_gallery_hides_home_section_and_bad_files_are_refused(): void
    {
        Storage::fake('public');
        $this->get('/')->assertOk()->assertDontSee('Le cabinet en images');
        $this->get(route('galerie'))->assertOk()->assertSee('bientôt publiées');

        $this->actingAs($this->admin());
        $this->post(route('admin.galerie.store'), ['fichiers' => [UploadedFile::fake()->create('script.php', 1)]])->assertSessionHasErrors('fichiers.0');
        // Faux fichier image (contenu non image)
        $this->post(route('admin.galerie.store'), ['fichiers' => [UploadedFile::fake()->create('faux.jpg', 2, 'image/jpeg')]])->assertSessionHasErrors();
        $this->assertSame(0, GalerieMedia::count());
    }

    public function test_learners_cannot_manage_the_gallery(): void
    {
        $this->actingAs($this->apprenant())->get(route('admin.galerie.index'))->assertForbidden();
    }
}
