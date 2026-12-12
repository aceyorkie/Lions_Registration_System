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
        Schema::create('ticket_allocations', function (Blueprint $table) {
            $table->id();
            $table->string('allocation_code', 20)->unique();
            $table->string('council', 120)->index();
            $table->unsignedInteger('start_number');
            $table->unsignedInteger('end_number');
            $table->boolean('can_approve_payments')->default(true);
            $table->foreignId('allocated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('allocated_by_name')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['start_number', 'end_number']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ticket_allocations');
    }
};
