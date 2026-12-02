<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('clients', function (Blueprint $table) {
            $table->id();
            $table->char('uuid', 36)->unique();
            $table->string('nom', 160);
            $table->string('telephone', 30)->nullable()->index();
            $table->string('adresse', 255)->nullable();
            $table->string('type', 30)->default('PARTICULIER');
            $table->boolean('actif')->default(true);
            $table->timestamps();
        });

        if (DB::getDriverName() !== 'sqlite') {
            DB::statement("ALTER TABLE clients ADD CONSTRAINT chk_clients_type CHECK (type IN ('PARTICULIER','MACON','ENTREPRENEUR','AUTRE'))");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('clients');
    }
};
