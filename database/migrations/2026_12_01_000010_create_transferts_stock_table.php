<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transferts_stock', function (Blueprint $table) {
            $table->id();
            $table->string('numero', 30)->unique();
            $table->foreignId('produit_id')->constrained('produits')->restrictOnDelete();
            $table->foreignId('agence_source_id')->constrained('agences')->restrictOnDelete();
            $table->foreignId('agence_destination_id')->constrained('agences')->restrictOnDelete();
            $table->unsignedInteger('quantite');
            $table->foreignId('initie_par_user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('valide_par_user_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->string('statut', 30)->default('EN_ATTENTE');
            $table->dateTime('date_envoi');
            $table->dateTime('date_reception')->nullable();
            $table->timestamps();

            $table->index(['statut', 'agence_destination_id']);
        });

        if (DB::getDriverName() !== 'sqlite') {
            DB::statement('ALTER TABLE transferts_stock ADD CONSTRAINT chk_transferts_qte CHECK (quantite > 0)');
            DB::statement('ALTER TABLE transferts_stock ADD CONSTRAINT chk_transferts_agences CHECK (agence_source_id <> agence_destination_id)');
            DB::statement("ALTER TABLE transferts_stock ADD CONSTRAINT chk_transferts_statut CHECK (statut IN ('EN_ATTENTE','VALIDE','ANNULE'))");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('transferts_stock');
    }
};
