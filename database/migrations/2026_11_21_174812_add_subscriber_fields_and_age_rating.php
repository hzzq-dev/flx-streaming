<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_admin')->default(false)->after('password');
            $table->string('first_name')->nullable()->after('name');
            $table->string('last_name')->nullable()->after('first_name');
            $table->date('birth_date')->nullable()->after('last_name');
            $table->string('phone', 30)->nullable()->after('email');
            $table->string('cpf', 14)->nullable()->unique()->after('phone');
            $table->string('country', 100)->nullable()->after('cpf');
            $table->string('state', 100)->nullable()->after('country');
            $table->string('city', 150)->nullable()->after('state');
            $table->string('address')->nullable()->after('city');
            $table->string('gender', 50)->nullable()->after('address');
            $table->string('sexual_orientation', 60)->nullable()->after('gender');
        });

        // Garante que sua conta atual continue como administradora no /admin
        DB::table('users')->update(['is_admin' => true]);

        Schema::table('videos', function (Blueprint $table) {
            $table->string('age_rating', 5)->default('L')->after('duration');
            $table->boolean('is_kids')->default(false)->after('age_rating');
        });
    }

    public function down(): void
    {
        Schema::table('videos', function (Blueprint $table) {
            $table->dropColumn(['age_rating', 'is_kids']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['cpf']);
            $table->dropColumn([
                'is_admin', 'first_name', 'last_name', 'birth_date',
                'phone', 'cpf', 'country', 'state', 'city', 'address',
                'gender', 'sexual_orientation',
            ]);
        });
    }
};