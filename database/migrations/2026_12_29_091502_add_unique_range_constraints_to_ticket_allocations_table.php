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
        Schema::table('ticket_allocations', function (Blueprint $table) {
            $table->unique('start_number', 'ticket_allocations_start_number_unique');
            $table->unique('end_number', 'ticket_allocations_end_number_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('ticket_allocations', function (Blueprint $table) {
            $table->dropUnique('ticket_allocations_start_number_unique');
            $table->dropUnique('ticket_allocations_end_number_unique');
        });
    }
};
