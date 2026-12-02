<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ventes', function (Blueprint $table) {
            $table->id();
            $table->char('uuid', 36)->unique();
            $table->string('numero', 30)->unique();
            $table->foreignId('agence_id')->constrained('agences')->restrictOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('client_id')->nullable()->constrained('clients')->restrictOnDelete();
            $table->foreignId('remise_id')->nullable()->unique()->constrained('remises')->restrictOnDelete();
            $table->foreignId('devis_id')->nullable()->unique()->constrained('devis')->restrictOnDelete();
            $table->foreignId('reservation_id')->nullable()->unique()->constrained('reservations')->restrictOnDelete();
            $table->dateTime('date_vente');
            $table->unsignedBigInteger('montant_brut');
            $table->unsignedBigInteger('montant_remise')->default(0);
            $table->unsignedBigInteger('montant_total');
            $table->string('mode_paiement', 30);
            $table->string('reference_mobile_money', 60)->nullable();
            $table->date('date_echeance')->nullable();
            $table->string('statut', 30)->default('VALIDEE')->index();
            $table->string('motif_annulation', 255)->nullable();
            $table->foreignId('annulee_par_user_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->dateTime('annulee_at')->nullable();
            $table->timestamps();

            $table->index(['agence_id', 'date_vente']);
        });

        Schema::create('lignes_vente', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vente_id')->constrained('ventes')->restrictOnDelete();
            $table->foreignId('produit_id')->constrained('produits')->restrictOnDelete();
            $table->unsignedInteger('quantite');
            $table->unsignedBigInteger('prix_unitaire');
            $table->string('type_prix', 20);
            $table->unsignedBigInteger('montant_ligne');
            $table->timestamps();
        });

        if (DB::getDriverName() !== 'sqlite') {
            DB::statement('ALTER TABLE ventes ADD CONSTRAINT chk_ventes_remise CHECK (montant_remise <= montant_brut)');
            DB::statement('ALTER TABLE ventes ADD CONSTRAINT chk_ventes_total CHECK (montant_total = montant_brut - montant_remise)');
            DB::statement("ALTER TABLE ventes ADD CONSTRAINT chk_ventes_mode CHECK (mode_paiement IN ('ESPECES','MOBILE_MONEY','CREDIT'))");
            DB::statement("ALTER TABLE ventes ADD CONSTRAINT chk_ventes_statut CHECK (statut IN ('VALIDEE','ANNULEE'))");
            DB::statement("ALTER TABLE ventes ADD CONSTRAINT chk_ventes_credit_client CHECK (mode_paiement <> 'CREDIT' OR client_id IS NOT NULL)");
            DB::statement("ALTER TABLE ventes ADD CONSTRAINT chk_ventes_annulation CHECK (statut <> 'ANNULEE' OR (motif_annulation IS NOT NULL AND annulee_par_user_id IS NOT NULL))");
            DB::statement("ALTER TABLE ventes ADD CONSTRAINT chk_ventes_momo_ref CHECK (mode_paiement <> 'MOBILE_MONEY' OR reference_mobile_money IS NOT NULL)");
            DB::statement('ALTER TABLE lignes_vente ADD CONSTRAINT chk_lignes_vente_qte CHECK (quantite > 0)');
            DB::statement("ALTER TABLE lignes_vente ADD CONSTRAINT chk_lignes_vente_type CHECK (type_prix IN ('DETAIL','GROS'))");
            DB::statement('ALTER TABLE lignes_vente ADD CONSTRAINT chk_lignes_vente_montant CHECK (montant_ligne = quantite * prix_unitaire)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('lignes_vente');
        Schema::dropIfExists('ventes');
    }
};
