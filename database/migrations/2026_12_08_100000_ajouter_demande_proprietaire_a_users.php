<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
{
    if (Schema::hasColumn('users', 'demande_proprietaire_le')) {
        return; // colonne déjà créée à la main : on enregistre simplement la migration
    }

    Schema::table('users', function (Blueprint $table) {
        // Date de la demande « devenir propriétaire » (NULL = aucune demande en cours)
        $table->timestamp('demande_proprietaire_le')->nullable()->after('derniere_connexion_at');
    });
}

public function down(): void
{
    if (! Schema::hasColumn('users', 'demande_proprietaire_le')) {
        return;
    }

    Schema::table('users', function (Blueprint $table) {
        $table->dropColumn('demande_proprietaire_le');
    });
}
};
