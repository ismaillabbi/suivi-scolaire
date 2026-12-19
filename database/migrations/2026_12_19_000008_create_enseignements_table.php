<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Un enseignant enseigne une matière dans une classe.
        Schema::create('enseignements', function (Blueprint $table) {
            $table->foreignId('enseignant_id')->constrained('utilisateurs')->cascadeOnDelete();
            $table->foreignId('classe_id')->constrained('classes')->cascadeOnDelete();
            $table->foreignId('matiere_id')->constrained('matieres')->cascadeOnDelete();
            $table->primary(['enseignant_id', 'classe_id', 'matiere_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('enseignements');
    }
};
