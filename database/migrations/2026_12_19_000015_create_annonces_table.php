<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Annonce à sens unique : pas de commentaires.
        Schema::create('annonces', function (Blueprint $table) {
            $table->id();
            $table->string('titre');
            $table->text('contenu');
            $table->timestamp('date_publication')->useCurrent();
            $table->foreignId('auteur_id')->constrained('utilisateurs');
            // Cible : cycle_id et classe_id vides = toute l'école.
            $table->foreignId('cycle_id')->nullable()->constrained('cycles');
            $table->foreignId('classe_id')->nullable()->constrained('classes');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('annonces');
    }
};
