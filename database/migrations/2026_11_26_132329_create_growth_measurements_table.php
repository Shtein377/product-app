<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('growth_measurements', function (Blueprint $table) {
            $table->id();

            $table->foreignId('child_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->date('measured_at');

            $table->decimal('height_cm', 5, 1)->nullable();
            $table->decimal('weight_kg', 5, 2)->nullable();

            $table->decimal('head_circumference_cm', 5, 1)->nullable();

            $table->text('notes')->nullable();

            $table->timestamps();

            $table->index(['child_id', 'measured_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('growth_measurements');
    }
};