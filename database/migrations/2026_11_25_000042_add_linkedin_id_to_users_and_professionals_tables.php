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
        if (Schema::hasTable('users') && !Schema::hasColumn('users', 'linkedin_id')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('linkedin_id')->nullable()->after('facebook_id')->index();
            });
        }

        if (Schema::hasTable('professionals') && !Schema::hasColumn('professionals', 'linkedin_id')) {
            Schema::table('professionals', function (Blueprint $table) {
                $table->string('linkedin_id')->nullable()->after('facebook_id')->index();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('users') && Schema::hasColumn('users', 'linkedin_id')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropIndex(['linkedin_id']);
                $table->dropColumn('linkedin_id');
            });
        }

        if (Schema::hasTable('professionals') && Schema::hasColumn('professionals', 'linkedin_id')) {
            Schema::table('professionals', function (Blueprint $table) {
                $table->dropIndex(['linkedin_id']);
                $table->dropColumn('linkedin_id');
            });
        }
    }
};
