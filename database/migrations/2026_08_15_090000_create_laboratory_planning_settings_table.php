<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('laboratory_planning_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('laboratory_id')->unique()->constrained()->cascadeOnDelete();
            // Repos minimum en heures entre deux journées de travail (RULES.md §15).
            // Nul = aucun minimum configuré : le moteur ne bloque pas sur ce critère.
            $table->unsignedTinyInteger('min_rest_hours')->nullable();
            // "bloquant" ou "alerte" : comportement du moteur en cas de dépassement
            // du temps de travail contractuel (RULES.md §14 : "selon la configuration").
            $table->string('max_weekly_hours_mode')->default('alerte');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('laboratory_planning_settings');
    }
};
