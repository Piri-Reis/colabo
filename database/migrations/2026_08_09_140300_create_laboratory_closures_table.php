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
        Schema::create('laboratory_closures', function (Blueprint $table) {
            $table->id();
            $table->foreignId('laboratory_id')->constrained()->cascadeOnDelete();
            $table->dateTime('start_datetime');
            $table->dateTime('end_datetime');
            // jour_ferie | fermeture_exceptionnelle | fermeture_annuelle | autre
            $table->string('type');
            $table->text('reason')->nullable();
            $table->timestamps();

            $table->index(['laboratory_id', 'start_datetime', 'end_datetime'], 'laboratory_closures_period_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('laboratory_closures');
    }
};
