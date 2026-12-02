<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('remises', function (Blueprint $table) {
            $table->id();
            $table->foreignId('agence_id')->constrained('agences')->restrictOnDelete();
            $table->foreignId('demandeur_user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('approbateur_user_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->unsignedBigInteger('montant');
            $table->decimal('pourcentage', 5, 2);
            $table->string('motif', 255)->nullable();
            $table->string('statut', 30)->default('EN_ATTENTE');
            $table->dateTime('decided_at')->nullable();
            $table->timestamps();
        });

        if (DB::getDriverName() !== 'sqlite') {
            DB::statement('ALTER TABLE remises ADD CONSTRAINT chk_remises_montant CHECK (montant > 0)');
            DB::statement('ALTER TABLE remises ADD CONSTRAINT chk_remises_pourcentage CHECK (pourcentage > 0 AND pourcentage <= 100)');
            DB::statement("ALTER TABLE remises ADD CONSTRAINT chk_remises_statut CHECK (statut IN ('EN_ATTENTE','APPROUVEE','REFUSEE','UTILISEE'))");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('remises');
    }
};
