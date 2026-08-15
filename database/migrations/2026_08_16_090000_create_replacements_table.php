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
        Schema::create('replacements', function (Blueprint $table) {
            $table->id();
            // La ligne originale (employé absent/non couvert). Jamais mutée :
            // voir schedule_assignments.replacement_for_id pour la ligne
            // concrète du remplaçant, créée séparément (Phase 11, décision K2).
            $table->foreignId('schedule_assignment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('absent_employee_id')->constrained('employees')->restrictOnDelete();
            // Nul tant qu'aucun candidat n'est retenu (DATABASE.md §20).
            $table->foreignId('replacement_employee_id')->nullable()->constrained('employees')->restrictOnDelete();
            $table->text('reason')->nullable();
            // propose | accepte | refuse | annule (DATABASE.md §20).
            $table->string('status');
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->index(['schedule_assignment_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('replacements');
    }
};
