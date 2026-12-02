<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('retours', function (Blueprint $table) {
            $table->id();
            $table->char('uuid', 36)->unique();
            $table->string('type', 20);
            $table->foreignId('produit_id')->constrained('produits')->restrictOnDelete();
            $table->foreignId('agence_id')->constrained('agences')->restrictOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('vente_id')->nullable()->constrained('ventes')->restrictOnDelete();
            $table->foreignId('fournisseur_id')->nullable()->constrained('fournisseurs')->restrictOnDelete();
            $table->unsignedInteger('quantite');
            $table->string('motif', 255);
            $table->string('decision', 20)->nullable();
            $table->dateTime('date_retour');
            $table->timestamps();
        });

        if (DB::getDriverName() !== 'sqlite') {
            DB::statement("ALTER TABLE retours ADD CONSTRAINT chk_retours_type CHECK (type IN ('CLIENT','FOURNISSEUR'))");
            DB::statement('ALTER TABLE retours ADD CONSTRAINT chk_retours_qte CHECK (quantite > 0)');
            DB::statement("ALTER TABLE retours ADD CONSTRAINT chk_retours_decision CHECK (decision IS NULL OR decision IN ('REMBOURSEMENT','ECHANGE'))");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('retours');
    }
};
