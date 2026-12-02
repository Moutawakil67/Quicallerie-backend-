<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('paiements', function (Blueprint $table) {
            $table->id();
            $table->char('uuid', 36)->unique();
            $table->foreignId('vente_id')->constrained('ventes')->restrictOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->unsignedBigInteger('montant');
            $table->string('mode', 30);
            $table->string('reference', 60)->nullable();
            $table->dateTime('date_paiement');
            $table->timestamps();
        });

        if (DB::getDriverName() !== 'sqlite') {
            DB::statement('ALTER TABLE paiements ADD CONSTRAINT chk_paiements_montant CHECK (montant > 0)');
            DB::statement("ALTER TABLE paiements ADD CONSTRAINT chk_paiements_mode CHECK (mode IN ('ESPECES','MOBILE_MONEY'))");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('paiements');
    }
};
