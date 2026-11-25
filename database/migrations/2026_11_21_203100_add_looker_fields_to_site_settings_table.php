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
    Schema::table('site_settings', function (Blueprint $table) {
        $table->boolean('looker_enabled')->default(false)->after('custom_head_scripts');
        $table->string('looker_api_token', 100)->nullable()->after('looker_enabled');
    });
}

public function down(): void
{
    Schema::table('site_settings', function (Blueprint $table) {
        $table->dropColumn(['looker_enabled', 'looker_api_token']);
    });
}
};
