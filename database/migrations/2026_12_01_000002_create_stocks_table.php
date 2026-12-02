<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stocks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('produit_id')->constrained('produits')->restrictOnDelete();
            $table->foreignId('agence_id')->constrained('agences')->restrictOnDelete();
            $table->unsignedInteger('quantite')->default(0);
            $table->unsignedInteger('quantite_reservee')->default(0);
            $table->timestamps();

            $table->unique(['produit_id', 'agence_id']);
        });

        if (DB::getDriverName() !== 'sqlite') {
            DB::statement('ALTER TABLE stocks ADD CONSTRAINT chk_stocks_reservee CHECK (quantite_reservee <= quantite)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('stocks');
    }
};
