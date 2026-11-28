<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('notifications')) {
            Schema::create('notifications', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->string('type');
                $table->morphs('notifiable');
                $table->text('data');
                $table->timestamp('read_at')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('notification_campaigns')) {
            Schema::create('notification_campaigns', function (Blueprint $table) {
                $table->id();
                $table->string('title');
                $table->text('body');
                $table->string('url')->nullable();
                $table->boolean('send_local')->default(true);
                $table->boolean('send_onesignal')->default(false);
                $table->boolean('send_email')->default(false);
                $table->string('audience')->default('all'); // all | verified | admins
                $table->unsignedInteger('local_count')->default(0);
                $table->unsignedInteger('email_count')->default(0);
                $table->string('onesignal_status')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        Schema::table('site_settings', function (Blueprint $table) {
            if (! Schema::hasColumn('site_settings', 'onesignal_enabled')) {
                $table->boolean('onesignal_enabled')->default(false);
                $table->string('onesignal_app_id')->nullable();
                $table->text('onesignal_rest_api_key')->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('site_settings', function (Blueprint $table) {
            foreach (['onesignal_enabled', 'onesignal_app_id', 'onesignal_rest_api_key'] as $col) {
                if (Schema::hasColumn('site_settings', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
        Schema::dropIfExists('notification_campaigns');
        Schema::dropIfExists('notifications');
    }
};
