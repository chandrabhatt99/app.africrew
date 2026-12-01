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
        if (!Schema::hasTable('otp_verifications')) {
            Schema::create('otp_verifications', function (Blueprint $table) {
                $table->id();
                $table->string('phone', 30)->index();
                $table->string('otp', 10);
                $table->string('type', 30); // 'crew', 'client'
                $table->json('payload')->nullable(); // holds validated registration data
                $table->unsignedSmallInteger('attempts')->default(0);
                $table->timestamp('verified_at')->nullable();
                $table->timestamp('expires_at');
                $table->timestamps();

                $table->index(['phone', 'type']);
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('otp_verifications');
    }
};
