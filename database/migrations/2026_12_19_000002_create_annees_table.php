<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Année d'étude à l'intérieur d'un cycle (ex : 4AM).
        Schema::create('annees', function (Blueprint $table) {
            $table->id();
            $table->string('nom');
            $table->foreignId('cycle_id')->constrained('cycles');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('annees');
    }
};
