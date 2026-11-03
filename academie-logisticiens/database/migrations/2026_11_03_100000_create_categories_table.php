<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('cle', 60)->unique();
            $table->string('nom', 120);
            $table->string('couleur', 7)->default('#0E3A6B');
            $table->unsignedInteger('ordre')->default(0);
            $table->timestamps();
        });

        // La categorie d'une formation devient libre (cle d'une ligne de "categories") au lieu d'une liste figee.
        Schema::table('formations', function (Blueprint $table) {
            $table->string('categorie', 60)->change();
        });

        // Filieres reprises de l'ancien config/catalogue.php, puis toute categorie deja utilisee par une formation.
        $lignes = [
            ['cle' => 'logistique', 'nom' => 'Logistique', 'couleur' => '#0E3A6B'],
            ['cle' => 'transport', 'nom' => 'Transport', 'couleur' => '#3F7BB5'],
            ['cle' => 'commerce', 'nom' => 'Commerce international', 'couleur' => '#C08A2B'],
            ['cle' => 'douane', 'nom' => 'Douane et transit', 'couleur' => '#1B5393'],
        ];
        $connues = array_column($lignes, 'cle');
        foreach (DB::table('formations')->distinct()->pluck('categorie') as $cle) {
            $cle = Str::lower((string) $cle);
            if ($cle !== '' && !in_array($cle, $connues, true)) {
                $lignes[] = ['cle' => $cle, 'nom' => Str::ucfirst($cle), 'couleur' => '#0E3A6B'];
                $connues[] = $cle;
            }
        }
        foreach ($lignes as $i => $l) {
            DB::table('categories')->insert($l + ['ordre' => $i + 1, 'created_at' => now(), 'updated_at' => now()]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('categories');
    }
};
