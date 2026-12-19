<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Cycle : primaire, moyen ou secondaire.
        Schema::create('cycles', function (Blueprint $table) {
            $table->id();
            $table->string('nom');
            $table->unsignedTinyInteger('note_max'); // barème : 10 ou 20
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cycles');
    }
};
