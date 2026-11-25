<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
{
    Schema::table('user_video_lists', function (Blueprint $table) {
        if (! Schema::hasColumn('user_video_lists', 'created_at')) {
            $table->timestamp('created_at')->nullable();
        }
        if (! Schema::hasColumn('user_video_lists', 'updated_at')) {
            $table->timestamp('updated_at')->nullable();
        }
    });
}

public function down(): void
{
    Schema::table('user_video_lists', function (Blueprint $table) {
        $table->dropColumn(['created_at', 'updated_at']);
    });
}
};
