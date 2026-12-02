<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('journal_actions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('agence_id')->nullable()->constrained('agences')->nullOnDelete();
            $table->string('action', 60);
            $table->string('entite', 60);
            $table->unsignedBigInteger('entite_id');
            $table->json('details')->nullable();
            $table->string('adresse_ip', 45)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['entite', 'entite_id']);
            $table->index(['user_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('journal_actions');
    }
};