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
        Schema::create('ticket_assignments', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 30)->unique();
            $table->string('payment_token', 80)->unique();
            $table->foreignId('ticket_allocation_id')->nullable()->constrained('ticket_allocations')->nullOnDelete();
            $table->string('council', 120)->nullable()->index();
            $table->string('participant_name');
            $table->string('email')->index();
            $table->string('contact_number', 50)->nullable();
            $table->unsignedInteger('start_number');
            $table->unsignedInteger('end_number');
            $table->unsignedInteger('quantity');
            $table->decimal('price_per_ticket', 10, 2)->default(100.00);
            $table->decimal('total_amount', 12, 2);
            $table->foreignId('assigned_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('assigned_by_name')->nullable();
            $table->string('assigned_by_role', 20)->default('admin');
            $table->string('assignment_status', 20)->default('Assigned')->index();
            $table->string('payment_status', 30)->default('Unpaid')->index();
            $table->string('payment_method', 80)->nullable();
            $table->string('payment_reference', 120)->nullable();
            $table->string('payment_proof_path')->nullable();
            $table->string('payment_proof_original_name')->nullable();
            $table->string('payment_proof_mime', 100)->nullable();
            $table->timestamp('payment_submitted_at')->nullable();
            $table->foreignId('payment_reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('payment_reviewed_by_name')->nullable();
            $table->timestamp('payment_reviewed_at')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->string('digital_ticket_status', 30)->default('Not Generated');
            $table->timestamp('digital_generated_at')->nullable();
            $table->string('physical_status', 30)->default('Not Yet Released');
            $table->unsignedInteger('physical_released_qty')->default(0);
            $table->timestamps();

            $table->index(['start_number', 'end_number']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ticket_assignments');
    }
};
