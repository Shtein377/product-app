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
        Schema::create('child_photos', function (Blueprint $table) {
            $table->id();

            $table->foreignId('child_id')
                ->constrained()
                ->restrictOnDelete();

            $table->foreignId('growth_measurement_id')
                ->nullable()
                ->constrained()
                ->nullOnDelete();

            $table->string('path');

            $table->text('caption')->nullable();

            $table->date('taken_at')->nullable();

            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->unsignedInteger('sort_order')->default(0);

            $table->timestamps();
            $table->softDeletes();

            $table->index(['child_id', 'taken_at']);
            $table->index(['child_id', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('child_photos');
    }
};
