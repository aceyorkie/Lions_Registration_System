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
        Schema::create('ticket_physical_distributions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticket_assignment_id')->constrained('ticket_assignments')->cascadeOnDelete();
            $table->unsignedInteger('start_number');
            $table->unsignedInteger('end_number');
            $table->unsignedInteger('quantity');
            $table->date('release_date');
            $table->foreignId('released_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('released_by_name')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['ticket_assignment_id', 'start_number', 'end_number'], 'tpd_assignment_range_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ticket_physical_distributions');
    }
};
