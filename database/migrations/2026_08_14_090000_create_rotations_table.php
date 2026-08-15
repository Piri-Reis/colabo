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
        Schema::create('rotations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('laboratory_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->text('description')->nullable();
            // Nombre de semaines du cycle (1, 2 ou 3) — RULES.md §13.
            $table->unsignedTinyInteger('weeks_count');
            // Date d'ancrage du cycle : sert au futur moteur à calculer la
            // semaine active par arithmétique de dates (ROADMAP Phase 6).
            $table->date('start_date');
            $table->boolean('active')->default(true);
            $table->timestamps();

            $table->index('active');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('rotations');
    }
};
