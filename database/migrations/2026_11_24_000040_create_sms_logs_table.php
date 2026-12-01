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
        if (!Schema::hasTable('sms_logs')) {
            Schema::create('sms_logs', function (Blueprint $table) {
                $table->id();
                $table->string('recipient_phone', 30);
                $table->string('recipient_type', 30)->nullable(); // 'client', 'crew', 'admin'
                $table->unsignedBigInteger('recipient_id')->nullable(); // user_id or professional_id
                $table->string('stage', 50); // 'registration', 'booking_request', 'booking_confirmed', 'payment'
                $table->string('reference_id', 60)->nullable(); // Request ID (AFR-00123), M-Pesa Receipt, etc.
                $table->text('message');
                $table->string('provider', 30)->default('africastalking'); // africastalking, twilio, log
                $table->string('provider_message_id', 100)->nullable();
                $table->enum('status', ['queued', 'sent', 'delivered', 'failed'])->default('queued');
                $table->decimal('cost', 10, 4)->nullable();
                $table->string('currency', 10)->default('KES');
                $table->text('error_message')->nullable();
                $table->timestamps();

                $table->index(['recipient_phone', 'created_at']);
                $table->index('reference_id');
                $table->index('stage');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sms_logs');
    }
};
