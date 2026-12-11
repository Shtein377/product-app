
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('child_photos', function (Blueprint $table) {
            $table->dropConstrainedForeignId('journal_entry_id');
        });
    }

    public function down(): void
    {
        Schema::table('child_photos', function (Blueprint $table) {
            $table->foreignId('journal_entry_id')
                ->nullable()
                ->after('growth_measurement_id')
                ->constrained('child_journal_entries')
                ->nullOnDelete();
        });
    }
};
