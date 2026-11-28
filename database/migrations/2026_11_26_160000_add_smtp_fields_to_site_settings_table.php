<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('site_settings', function (Blueprint $table) {
            if (! Schema::hasColumn('site_settings', 'mail_enabled')) {
                $table->boolean('mail_enabled')->default(false);
                $table->string('mail_host')->nullable();
                $table->unsignedInteger('mail_port')->nullable();
                $table->string('mail_encryption', 10)->nullable();
                $table->string('mail_username')->nullable();
                $table->text('mail_password')->nullable();
                $table->string('mail_from_address')->nullable();
                $table->string('mail_from_name')->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('site_settings', function (Blueprint $table) {
            $cols = [
                'mail_enabled',
                'mail_host',
                'mail_port',
                'mail_encryption',
                'mail_username',
                'mail_password',
                'mail_from_address',
                'mail_from_name',
            ];
            foreach ($cols as $col) {
                if (Schema::hasColumn('site_settings', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
