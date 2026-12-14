<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('child_sleep_entries', function (Blueprint $table) {
            $table->id();

            $table->foreignId('child_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            // day или night
            $table->string('type', 10);

            // Начало и окончание сна
            $table->dateTime('started_at');
            $table->dateTime('ended_at')->nullable();

            // Количество ночных пробуждений
            $table->unsignedTinyInteger('night_wakings')->nullable();

            // Заметки
            $table->text('notes')->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->index(['child_id', 'started_at']);
            $table->index(['child_id', 'type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('child_sleep_entries');
    }
};
