<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('devis', function (Blueprint $table) {
            $table->id();
            $table->string('numero', 30)->unique();
            $table->foreignId('agence_id')->constrained('agences')->restrictOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('client_id')->nullable()->constrained('clients')->restrictOnDelete();
            $table->date('date_devis');
            $table->date('date_validite');
            $table->unsignedBigInteger('montant_total');
            $table->string('statut', 30)->default('BROUILLON');
            $table->timestamps();
        });

        Schema::create('lignes_devis', function (Blueprint $table) {
            $table->id();
            $table->foreignId('devis_id')->constrained('devis')->restrictOnDelete();
            $table->foreignId('produit_id')->constrained('produits')->restrictOnDelete();
            $table->unsignedInteger('quantite');
            $table->unsignedBigInteger('prix_unitaire');
            $table->unsignedBigInteger('montant_ligne');
            $table->timestamps();
        });

        if (DB::getDriverName() !== 'sqlite') {
            DB::statement('ALTER TABLE devis ADD CONSTRAINT chk_devis_validite CHECK (date_validite >= date_devis)');
            DB::statement("ALTER TABLE devis ADD CONSTRAINT chk_devis_statut CHECK (statut IN ('BROUILLON','VALIDE','EXPIRE','CONVERTI'))");
            DB::statement('ALTER TABLE lignes_devis ADD CONSTRAINT chk_lignes_devis_qte CHECK (quantite > 0)');
            DB::statement('ALTER TABLE lignes_devis ADD CONSTRAINT chk_lignes_devis_montant CHECK (montant_ligne = quantite * prix_unitaire)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('lignes_devis');
        Schema::dropIfExists('devis');
    }
};
