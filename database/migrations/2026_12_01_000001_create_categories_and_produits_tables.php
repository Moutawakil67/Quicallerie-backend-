<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('nom', 120)->unique();
            $table->string('description', 255)->nullable();
            $table->timestamps();
        });

        Schema::create('produits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('categorie_id')->constrained('categories')->restrictOnDelete();
            $table->string('nom', 160)->index();
            $table->text('description')->nullable();
            $table->unsignedBigInteger('prix_detail');
            $table->unsignedBigInteger('prix_gros');
            $table->unsignedInteger('stock_minimum')->default(0);
            $table->boolean('actif')->default(true);
            $table->timestamps();
        });

        if (DB::getDriverName() !== 'sqlite') {
            DB::statement('ALTER TABLE produits ADD CONSTRAINT chk_produits_prix CHECK (prix_gros <= prix_detail)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('produits');
        Schema::dropIfExists('categories');
    }
};
