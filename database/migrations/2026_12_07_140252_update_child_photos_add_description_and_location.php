
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('child_photos', function (Blueprint $table) {
            $table->renameColumn('caption', 'title');
        });

        Schema::table('child_photos', function (Blueprint $table) {
            $table->string('title', 100)->nullable()->change();

            $table->string('description', 300)->nullable()->after('title');
            $table->string('location', 120)->nullable()->after('description');
        });
    }

    public function down(): void
    {
        Schema::table('child_photos', function (Blueprint $table) {
            $table->dropColumn(['description', 'location']);
        });

        Schema::table('child_photos', function (Blueprint $table) {
            $table->renameColumn('title', 'caption');
        });

        Schema::table('child_photos', function (Blueprint $table) {
            $table->text('caption')->nullable()->change();
        });
    }
};
