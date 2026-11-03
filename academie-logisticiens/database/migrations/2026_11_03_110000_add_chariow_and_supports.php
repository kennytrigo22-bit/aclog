<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('formations', function (Blueprint $table) {
            $table->string('chariow_product_id', 120)->nullable()->after('video_intro');
            $table->string('chariow_url', 500)->nullable()->after('chariow_product_id');
        });

        Schema::table('paiements', function (Blueprint $table) {
            $table->string('methode', 30)->default('mobile_money')->after('formation_id');
            $table->string('reference_externe', 120)->nullable()->after('methode')->index();
            $table->json('details')->nullable()->after('note_admin');
        });

        // Journal des notifications Chariow (Pulses) : anti-doublon et suivi des ventes non rapprochees.
        Schema::create('chariow_pulses', function (Blueprint $table) {
            $table->id();
            $table->string('delivery_id', 120)->unique();
            $table->string('evenement', 60);
            $table->string('sale_id', 120)->nullable()->index();
            $table->foreignId('paiement_id')->nullable()->constrained()->nullOnDelete();
            $table->string('statut', 30);
            $table->string('message')->nullable();
            $table->string('email_client')->nullable();
            $table->string('produit')->nullable();
            $table->longText('payload')->nullable();
            $table->timestamps();
        });

        Schema::table('formation_ressources', function (Blueprint $table) {
            $table->unsignedBigInteger('taille')->nullable()->after('mime');
        });
    }

    public function down(): void
    {
        Schema::table('formation_ressources', fn (Blueprint $t) => $t->dropColumn('taille'));
        Schema::dropIfExists('chariow_pulses');
        Schema::table('paiements', fn (Blueprint $t) => $t->dropColumn(['methode', 'reference_externe', 'details']));
        Schema::table('formations', fn (Blueprint $t) => $t->dropColumn(['chariow_product_id', 'chariow_url']));
    }
};
