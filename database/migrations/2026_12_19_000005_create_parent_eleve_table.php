<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Table pivot : relation plusieurs-à-plusieurs entre parents et élèves.
        Schema::create('parent_eleve', function (Blueprint $table) {
            $table->foreignId('parent_id')->constrained('utilisateurs')->cascadeOnDelete();
            $table->foreignId('eleve_id')->constrained('eleves')->cascadeOnDelete();
            $table->enum('lien', ['pere', 'mere', 'tuteur']);
            $table->primary(['parent_id', 'eleve_id']); // clé primaire composée
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('parent_eleve');
    }
};
