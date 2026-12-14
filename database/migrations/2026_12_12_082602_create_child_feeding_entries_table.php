<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('child_feeding_entries', function (Blueprint $table) {
            $table->id();

            $table->foreignId('child_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            // Тип кормления
            $table->string('type', 30);

            // Дата и время кормления
            $table->dateTime('fed_at');

            // Грудное вскармливание
            $table->unsignedSmallInteger('duration_minutes')->nullable();
            $table->string('breast_side', 10)->nullable();

            // Сцеженное молоко и смесь
            $table->unsignedSmallInteger('amount_ml')->nullable();

            // Прикорм и обычное питание
            $table->string('food_name', 150)->nullable();
            $table->decimal('quantity_value', 8, 2)->nullable();
            $table->string('quantity_unit', 10)->nullable();

            // Тип приёма пищи для старших детей
            $table->string('meal_type', 20)->nullable();

            // Наблюдаемая реакция и заметки
            $table->text('reaction')->nullable();
            $table->text('notes')->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->index(['child_id', 'fed_at']);
            $table->index(['child_id', 'type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('child_feeding_entries');
    }
};
