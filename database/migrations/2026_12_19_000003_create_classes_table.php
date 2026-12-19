<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('classes', function (Blueprint $table) {
            $table->id();
            $table->string('nom');                       // ex : 4AM-2
            $table->string('filiere')->nullable();       // vide hors secondaire
            $table->string('annee_scolaire', 9);         // ex : 2026/2027
            $table->foreignId('annee_id')->constrained('annees');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('classes');
    }
};
