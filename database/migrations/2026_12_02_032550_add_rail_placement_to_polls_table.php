<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('polls', function (Blueprint $table) {
            if (! Schema::hasColumn('polls', 'rail_target')) {
                $table->string('rail_target', 120)->nullable()->after('video_id');
            }
            if (! Schema::hasColumn('polls', 'rail_position')) {
                $table->unsignedInteger('rail_position')->nullable()->after('rail_target');
            }
        });
    }

    public function down(): void
    {
        Schema::table('polls', function (Blueprint $table) {
            if (Schema::hasColumn('polls', 'rail_position')) {
                $table->dropColumn('rail_position');
            }
            if (Schema::hasColumn('polls', 'rail_target')) {
                $table->dropColumn('rail_target');
            }
        });
    }
};
