<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('professionals', function (Blueprint $table) {
            if (!Schema::hasColumn('professionals', 'uniform')) {
                $table->json('uniform')->nullable()->after('payment_details');
            }
            if (!Schema::hasColumn('professionals', 'journey_blogs')) {
                $table->json('journey_blogs')->nullable()->after('uniform');
            }
        });
    }

    public function down(): void
    {
        Schema::table('professionals', function (Blueprint $table) {
            if (Schema::hasColumn('professionals', 'uniform')) {
                $table->dropColumn('uniform');
            }
            if (Schema::hasColumn('professionals', 'journey_blogs')) {
                $table->dropColumn('journey_blogs');
            }
        });
    }
};
