<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Classe d'association Annee–Matiere : porte le coefficient.
        Schema::create('programme', function (Blueprint $table) {
            $table->foreignId('annee_id')->constrained('annees')->cascadeOnDelete();
            $table->foreignId('matiere_id')->constrained('matieres')->cascadeOnDelete();
            $table->decimal('coefficient', 3, 1);
            $table->primary(['annee_id', 'matiere_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('programme');
    }
};
