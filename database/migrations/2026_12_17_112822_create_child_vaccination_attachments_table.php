
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('child_vaccination_attachments', function (Blueprint $table) {
            $table->id();

            $table->foreignId('child_vaccination_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->foreignId('uploaded_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->string('original_name');

            $table->string('path');

            $table->string('mime_type', 100);

            $table->unsignedBigInteger('size');

            $table->timestamps();

            $table->index(
                'child_vaccination_id',
                'child_vaccination_attachments_vaccination_index'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('child_vaccination_attachments');
    }
};
