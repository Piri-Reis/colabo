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
        Schema::create('schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('laboratory_id')->constrained()->cascadeOnDelete();
            // Gabarit source de la génération. Nul si le planning n'a jamais été
            // (re)généré depuis une rotation (cas non couvert par cette phase).
            $table->foreignId('rotation_id')->nullable()->constrained()->nullOnDelete();
            $table->date('start_date');
            $table->date('end_date');
            // brouillon | previsionnel | modifie | valide | verrouille (CLAUDE.md §15).
            $table->string('status')->default('brouillon');
            $table->unsignedInteger('version')->default(1);
            // Chaîne les versions successives d'un même planning (RULES.md §22-23).
            $table->foreignId('previous_version_id')->nullable()->constrained('schedules')->nullOnDelete();
            $table->dateTime('generated_at')->nullable();
            $table->dateTime('validated_at')->nullable();
            $table->dateTime('locked_at')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('validated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['laboratory_id', 'start_date', 'end_date']);
            $table->index('status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('schedules');
    }
};
