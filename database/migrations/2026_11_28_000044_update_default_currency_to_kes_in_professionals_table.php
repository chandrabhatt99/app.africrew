<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('professionals', 'currency')) {
            // Update column default to KES
            try {
                DB::statement("ALTER TABLE `professionals` MODIFY `currency` VARCHAR(10) NOT NULL DEFAULT 'KES'");
            } catch (\Throwable $e) {
                // In case platform/driver doesn't support statement directly
            }
            
            // Ensure global platform currency in system settings is set to KES
            try {
                if (Schema::hasTable('system_settings')) {
                    DB::table('system_settings')->updateOrInsert(
                        ['key' => 'currency_symbol'],
                        ['value' => 'KES', 'label' => 'Global Platform Currency']
                    );
                }
            } catch (\Throwable $e) {
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('professionals', 'currency')) {
            try {
                DB::statement("ALTER TABLE `professionals` MODIFY `currency` VARCHAR(10) NOT NULL DEFAULT 'USD'");
            } catch (\Throwable $e) {
            }
        }
    }
};
