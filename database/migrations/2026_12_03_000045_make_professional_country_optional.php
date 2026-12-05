<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('professionals', function (Blueprint $table) {
            $table->string('country')->nullable()->default('Kenya')->change();
        });
    }

    public function down(): void
    {
        DB::table('professionals')
            ->whereNull('country')
            ->update(['country' => 'Kenya']);

        Schema::table('professionals', function (Blueprint $table) {
            $table->string('country')->default('Kenya')->change();
        });
    }
};
