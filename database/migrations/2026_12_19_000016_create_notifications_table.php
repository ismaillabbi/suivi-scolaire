<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Historique des notifications reçues par un utilisateur.
        Schema::create('notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('utilisateur_id')->constrained('utilisateurs')->cascadeOnDelete();
            $table->enum('type', ['absence', 'note', 'message', 'annonce']);
            $table->text('contenu');
            $table->timestamp('date')->useCurrent();
            $table->boolean('lu')->default(false);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notifications');
    }
};
