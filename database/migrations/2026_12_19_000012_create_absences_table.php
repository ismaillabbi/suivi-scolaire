<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Absence par séance.
        Schema::create('absences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('eleve_id')->constrained('eleves')->cascadeOnDelete();
            $table->date('date');
            $table->time('heure_debut');
            $table->time('heure_fin');
            $table->foreignId('matiere_id')->constrained('matieres');
            $table->foreignId('enseignant_id')->constrained('utilisateurs');
            $table->enum('statut', ['non_justifiee', 'en_attente', 'justifiee', 'refusee'])
                ->default('non_justifiee');
            $table->text('motif')->nullable();          // raison donnée par le parent
            $table->string('justificatif')->nullable(); // chemin de la photo du justificatif
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('absences');
    }
};
