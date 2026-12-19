<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('conversation_id')->constrained('conversations')->cascadeOnDelete();
            $table->foreignId('expediteur_id')->constrained('utilisateurs');
            $table->text('contenu');
            $table->timestamp('date_envoi')->useCurrent();
            $table->boolean('lu')->default(false);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('messages');
    }
};
