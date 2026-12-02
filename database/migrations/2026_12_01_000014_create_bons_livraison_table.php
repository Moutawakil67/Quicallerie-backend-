<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bons_livraison', function (Blueprint $table) {
            $table->id();
            $table->string('numero', 30)->unique();
            $table->foreignId('vente_id')->unique()->constrained('ventes')->restrictOnDelete();
            $table->string('adresse_livraison', 255);
            $table->string('nom_livreur', 120)->nullable();
            $table->string('chauffeur', 120)->nullable();
            $table->string('immatriculation', 30)->nullable();
            $table->unsignedBigInteger('frais_livraison')->default(0);
            $table->string('statut', 30)->default('PREPARE');
            $table->dateTime('date_livraison')->nullable();
            $table->timestamps();
        });

        if (DB::getDriverName() !== 'sqlite') {
            DB::statement("ALTER TABLE bons_livraison ADD CONSTRAINT chk_bl_statut CHECK (statut IN ('PREPARE','EN_ROUTE','LIVRE'))");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('bons_livraison');
    }
};
