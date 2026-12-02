<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fournisseurs', function (Blueprint $table) {
            $table->id();
            $table->string('nom', 160);
            $table->string('contact', 160)->nullable();
            $table->boolean('actif')->default(true);
            $table->timestamps();
        });

        Schema::create('fournisseur_produit', function (Blueprint $table) {
            $table->foreignId('fournisseur_id')->constrained('fournisseurs')->restrictOnDelete();
            $table->foreignId('produit_id')->constrained('produits')->restrictOnDelete();
            $table->unsignedBigInteger('prix_achat_reference')->nullable();
            $table->primary(['fournisseur_id', 'produit_id']);
        });

        Schema::create('commandes', function (Blueprint $table) {
            $table->id();
            $table->string('numero', 30)->unique();
            $table->foreignId('fournisseur_id')->constrained('fournisseurs')->restrictOnDelete();
            $table->foreignId('agence_id')->constrained('agences')->restrictOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->date('date_commande');
            $table->string('statut', 30)->default('EN_ATTENTE');
            $table->timestamps();
        });

        Schema::create('lignes_commande', function (Blueprint $table) {
            $table->id();
            $table->foreignId('commande_id')->constrained('commandes')->restrictOnDelete();
            $table->foreignId('produit_id')->constrained('produits')->restrictOnDelete();
            $table->unsignedInteger('quantite_commandee');
            $table->unsignedInteger('quantite_recue')->default(0);
            $table->unsignedBigInteger('prix_unitaire');
            $table->timestamps();
        });

        if (DB::getDriverName() !== 'sqlite') {
            DB::statement("ALTER TABLE commandes ADD CONSTRAINT chk_commandes_statut CHECK (statut IN ('EN_ATTENTE','PARTIELLEMENT_LIVREE','TOTALEMENT_LIVREE'))");
            DB::statement('ALTER TABLE lignes_commande ADD CONSTRAINT chk_lignes_commande_qte CHECK (quantite_commandee > 0)');
            DB::statement('ALTER TABLE lignes_commande ADD CONSTRAINT chk_lignes_commande_recue CHECK (quantite_recue <= quantite_commandee)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('lignes_commande');
        Schema::dropIfExists('commandes');
        Schema::dropIfExists('fournisseur_produit');
        Schema::dropIfExists('fournisseurs');
    }
};
