<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Trois modalites de certificat : "e_learning" (genere automatiquement apres le cours sur la plateforme),
 * "en_ligne" (formation en ligne organisee, certificat genere par l'admin) et "presentiel".
 * Les certificats existants "en_ligne" sont tous issus de la plateforme : ils deviennent "e_learning".
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('certificats')->where('mode', 'en_ligne')->update(['mode' => 'e_learning']);

        Schema::table('certificats', function (Blueprint $table) {
            $table->string('mode', 20)->default('e_learning')->change();
        });
    }

    public function down(): void
    {
        DB::table('certificats')->where('mode', 'e_learning')->update(['mode' => 'en_ligne']);

        Schema::table('certificats', function (Blueprint $table) {
            $table->string('mode', 20)->default('en_ligne')->change();
        });
    }
};
