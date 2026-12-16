
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('child_medical_record_attachments', function (Blueprint $table) {
            $table->id();

            $table->foreignId('child_medical_record_id')
                ->constrained('child_medical_records')
                ->cascadeOnDelete();

            $table->foreignId('uploaded_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->string('original_name');
            $table->string('path');
            $table->string('mime_type', 150);
            $table->unsignedBigInteger('size');

            $table->timestamps();

            $table->index('child_medical_record_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('child_medical_record_attachments');
    }
};
