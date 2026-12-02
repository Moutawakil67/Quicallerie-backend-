<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('depenses', function (Blueprint $table) {
            $table->id();
            $table->char('uuid', 36)->unique();
            $table->foreignId('agence_id')->constrained('agences')->restrictOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->date('date_depense')->index();
            $table->unsignedBigInteger('montant');
            $table->string('libelle', 255);
            $table->string('categorie', 60)->nullable();
            $table->timestamps();
        });

        Schema::create('clotures_caisse', function (Blueprint $table) {
            $table->id();
            $table->char('uuid', 36)->unique();
            $table->foreignId('agence_id')->constrained('agences')->restrictOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->date('date_cloture');
            $table->unsignedBigInteger('total_especes');
            $table->unsignedBigInteger('total_mobile_money');
            $table->unsignedBigInteger('total_credit');
            $table->unsignedBigInteger('total_depenses');
            $table->bigInteger('benefice_net');
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['agence_id', 'date_cloture']);
        });

        if (DB::getDriverName() !== 'sqlite') {
            DB::statement('ALTER TABLE depenses ADD CONSTRAINT chk_depenses_montant CHECK (montant > 0)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('clotures_caisse');
        Schema::dropIfExists('depenses');
    }
};
