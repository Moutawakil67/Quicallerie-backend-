<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reservations', function (Blueprint $table) {
            $table->id();
            $table->char('uuid', 36)->unique();
            $table->string('numero', 30)->unique();
            $table->foreignId('agence_id')->constrained('agences')->restrictOnDelete();
            $table->foreignId('client_id')->constrained('clients')->restrictOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->dateTime('date_reservation');
            $table->dateTime('date_expiration');
            $table->string('statut', 30)->default('ACTIVE');
            $table->foreignId('liberee_par_user_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->dateTime('liberee_at')->nullable();
            $table->timestamps();

            $table->index(['statut', 'date_expiration']);
        });

        Schema::create('lignes_reservation', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reservation_id')->constrained('reservations')->restrictOnDelete();
            $table->foreignId('produit_id')->constrained('produits')->restrictOnDelete();
            $table->unsignedInteger('quantite');
            $table->timestamps();
        });

        if (DB::getDriverName() !== 'sqlite') {
            DB::statement('ALTER TABLE reservations ADD CONSTRAINT chk_reservations_exp CHECK (date_expiration > date_reservation)');
            DB::statement("ALTER TABLE reservations ADD CONSTRAINT chk_reservations_statut CHECK (statut IN ('ACTIVE','HONOREE','EXPIREE','ANNULEE'))");
            DB::statement('ALTER TABLE lignes_reservation ADD CONSTRAINT chk_lignes_reservation_qte CHECK (quantite > 0)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('lignes_reservation');
        Schema::dropIfExists('reservations');
    }
};
