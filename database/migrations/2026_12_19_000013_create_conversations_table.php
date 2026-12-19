<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Une conversation entre un parent et un membre de l'école, à propos d'un élève.
        Schema::create('conversations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('parent_id')->constrained('utilisateurs');
            $table->foreignId('interlocuteur_id')->constrained('utilisateurs');
            $table->foreignId('eleve_id')->constrained('eleves')->cascadeOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('conversations');
    }
};
