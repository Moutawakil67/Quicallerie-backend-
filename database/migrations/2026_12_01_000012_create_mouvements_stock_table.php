<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mouvements_stock', function (Blueprint $table) {
            $table->id();
            $table->char('uuid', 36)->unique();
            $table->foreignId('produit_id')->constrained('produits')->restrictOnDelete();
            $table->foreignId('agence_id')->constrained('agences')->restrictOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->string('type', 20);
            $table->unsignedInteger('quantite');
            $table->string('origine', 30);
            $table->string('categorie_motif', 30)->nullable();
            $table->string('motif', 255)->nullable();
            $table->foreignId('vente_id')->nullable()->constrained('ventes')->restrictOnDelete();
            $table->foreignId('retour_id')->nullable()->constrained('retours')->restrictOnDelete();
            $table->foreignId('ligne_commande_id')->nullable()->constrained('lignes_commande')->restrictOnDelete();
            $table->foreignId('transfert_id')->nullable()->constrained('transferts_stock')->restrictOnDelete();
            $table->dateTime('date_mouvement')->index();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['produit_id', 'agence_id', 'date_mouvement']);
        });

        if (DB::getDriverName() !== 'sqlite') {
            DB::statement("ALTER TABLE mouvements_stock ADD CONSTRAINT chk_mvt_type CHECK (type IN ('ENTREE','SORTIE'))");
            DB::statement('ALTER TABLE mouvements_stock ADD CONSTRAINT chk_mvt_qte CHECK (quantite > 0)');
            DB::statement("ALTER TABLE mouvements_stock ADD CONSTRAINT chk_mvt_origine CHECK (origine IN ('VENTE','ANNULATION_VENTE','RECEPTION','TRANSFERT','RETOUR','PERTE','MANUEL'))");
            DB::statement("ALTER TABLE mouvements_stock ADD CONSTRAINT chk_mvt_cat CHECK (categorie_motif IS NULL OR categorie_motif IN ('CASSE','VOL','PEREMPTION','AUTRE'))");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('mouvements_stock');
    }
};
