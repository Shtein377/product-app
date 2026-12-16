
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('child_medical_records', function (Blueprint $table) {
            $table->id();

            $table->foreignId('child_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->string('type', 30);
            $table->string('title', 150);
            $table->date('occurred_at');

            $table->text('diagnosis')->nullable();
            $table->string('specialist', 150)->nullable();
            $table->string('institution', 200)->nullable();
            $table->text('notes')->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->index(['child_id', 'occurred_at']);
            $table->index(['child_id', 'type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('child_medical_records');
    }
};
