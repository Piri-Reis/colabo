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
        Schema::create('schedule_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('schedule_id')->constrained()->cascadeOnDelete();
            // Toujours l'employé prévu par le gabarit, même lorsque l'affectation
            // est finalement impossible (status=absent|non_couvert) : une case "?"
            // reste rattachée à la ligne de l'employé initialement prévu.
            $table->foreignId('employee_id')->constrained()->cascadeOnDelete();
            $table->foreignId('position_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('position_schedule_id')->nullable()->constrained()->restrictOnDelete();
            // Traçabilité vers la ligne de gabarit d'origine, utile au recalcul.
            $table->foreignId('rotation_assignment_id')->nullable()->constrained()->nullOnDelete();
            $table->date('date');
            $table->time('start_time')->nullable();
            $table->time('end_time')->nullable();
            $table->boolean('is_rest_day')->default(false);
            // prevu | confirme | absent | remplacement | non_couvert (DATABASE.md §18).
            $table->string('status')->default('prevu');
            // Code court de la règle bloquante en cause lorsque status est
            // absent|non_couvert (RULES.md §2 et §26) : ex. laboratoire_ferme,
            // jour_ferie, absence, indisponibilite, chevauchement, repos_minimum,
            // temps_travail_max, profil_incompatible, competence_manquante,
            // effectif_minimum.
            $table->string('uncovered_reason')->nullable();
            // automatique | manuel | remplacement.
            $table->string('source')->default('automatique');
            $table->foreignId('replacement_for_id')->nullable()->constrained('schedule_assignments')->nullOnDelete();
            $table->timestamps();

            $table->index(['schedule_id', 'date']);
            $table->index(['employee_id', 'date']);
            $table->unique(['schedule_id', 'employee_id', 'date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('schedule_assignments');
    }
};
