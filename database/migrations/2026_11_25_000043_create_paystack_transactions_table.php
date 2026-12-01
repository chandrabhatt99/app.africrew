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
        if (!Schema::hasTable('paystack_transactions')) {
            Schema::create('paystack_transactions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('staffing_request_id')->nullable()->index();
                $table->foreignId('user_id')->nullable()->index();
                $table->string('reference')->unique()->index();
                $table->string('access_code')->nullable();
                $table->decimal('amount', 12, 2)->default(0.00);
                $table->string('currency', 10)->default('KES');
                $table->string('channel')->nullable(); // card, bank, mobile_money, etc.
                $table->string('status')->default('pending')->index(); // pending, success, failed, abandoned
                $table->string('customer_email')->nullable();
                $table->string('customer_phone')->nullable();
                $table->string('paystack_transaction_id')->nullable()->index();
                $table->timestamp('paid_at')->nullable();
                $table->json('metadata')->nullable();
                $table->json('raw_response')->nullable();
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('paystack_transactions');
    }
};
