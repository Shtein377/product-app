
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('child_journal_photos', function (Blueprint $table) {
            $table->id();

            $table->foreignId('child_journal_entry_id')
                ->constrained('child_journal_entries')
                ->cascadeOnDelete();

            $table->string('path');

            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->unsignedInteger('sort_order')->default(0);

            $table->timestamps();
            $table->softDeletes();

            $table->index([
                'child_journal_entry_id',
                'sort_order',
            ]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('child_journal_photos');
    }
};
