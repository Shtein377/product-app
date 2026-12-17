
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('child_vaccinations', function (Blueprint $table) {
            $table->id();

            $table->foreignId('child_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->string('vaccine_name', 200);

            $table->string('disease', 200)->nullable();

            $table->string('status', 20)->default('planned');

            $table->date('planned_at')->nullable();

            $table->date('vaccinated_at')->nullable();

            $table->string('dose', 100)->nullable();

            $table->string('batch_number', 100)->nullable();

            $table->string('manufacturer', 200)->nullable();

            $table->string('institution', 200)->nullable();

            $table->text('reaction')->nullable();

            $table->text('notes')->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->index(
                ['child_id', 'status'],
                'child_vaccinations_child_status_index'
            );

            $table->index(
                ['child_id', 'planned_at'],
                'child_vaccinations_child_planned_at_index'
            );

            $table->index(
                ['child_id', 'vaccinated_at'],
                'child_vaccinations_child_vaccinated_at_index'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('child_vaccinations');
    }
};
