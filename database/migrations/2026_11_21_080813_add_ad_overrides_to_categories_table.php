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
    Schema::table('categories', function (Blueprint $table) {
        $table->string('gam_vast_ad_unit')->nullable()->after('is_active');
        $table->longText('ad_watch_sidebar_code')->nullable()->after('gam_vast_ad_unit');
    });
}

public function down(): void
{
    Schema::table('categories', function (Blueprint $table) {
        $table->dropColumn(['gam_vast_ad_unit', 'ad_watch_sidebar_code']);
    });
}
};
