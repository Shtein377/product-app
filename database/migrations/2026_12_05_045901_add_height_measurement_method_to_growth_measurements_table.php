
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('growth_measurements', function (Blueprint $table) {
            $table->string('height_measurement_method', 20)
                ->nullable()
                ->after('height_cm');
        });
    }

    public function down(): void
    {
        Schema::table('growth_measurements', function (Blueprint $table) {
            $table->dropColumn('height_measurement_method');
        });
    }
};
