<?php

use App\Enums\EmailDeliveryStatus;
use App\Enums\PaymentStatus;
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
        Schema::create('participants', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 40)->unique();
            $table->string('full_name');
            $table->string('email')->index();
            $table->text('address');
            $table->string('activity', 100)->index();
            $table->string('activity_name');
            $table->string('club', 100)->index();
            $table->string('club_name');
            $table->decimal('payment_amount', 10, 2)->default(1500.00);
            $table->string('payment_method', 100)->default('Bank Transfer / QR Code');
            $table->string('payment_reference', 80)->nullable();
            $table->string('payment_proof_path');
            $table->string('payment_proof_original_name');
            $table->string('payment_proof_mime', 100)->nullable();
            $table->string('payment_status', 20)->default(PaymentStatus::Pending->value)->index();
            $table->foreignId('payment_reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('payment_reviewed_at')->nullable();
            $table->string('qr_token', 64)->nullable()->unique();
            $table->timestamp('qr_generated_at')->nullable();
            $table->string('email_status', 20)->default(EmailDeliveryStatus::Pending->value)->index();
            $table->timestamp('email_sent_at')->nullable();
            $table->text('email_note')->nullable();
            $table->string('attendance_status', 30)->default('Not Checked In');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('participants');
    }
};
