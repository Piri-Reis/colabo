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
        Schema::create('rotation_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rotation_week_id')->constrained()->cascadeOnDelete();
            $table->foreignId('employee_id')->constrained()->cascadeOnDelete();
            // 0 = dimanche ... 6 = samedi (convention Carbon::dayOfWeek)
            $table->unsignedTinyInteger('day_of_week');
            $table->foreignId('position_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('position_schedule_id')->nullable()->constrained()->restrictOnDelete();
            // true = jour de repos explicite : position_id/position_schedule_id
            // doivent alors être nuls (cohérence vérifiée en application).
            $table->boolean('is_rest_day')->default(false);
            $table->timestamps();

            $table->unique(['rotation_week_id', 'employee_id', 'day_of_week'], 'rotation_assignments_week_employee_day_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('rotation_assignments');
    }
};
