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
            if (! Schema::hasColumn('ticket_allocations', 'payment_deadline')) {
                $table->date('payment_deadline')->nullable()->after('total_amount');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('ticket_allocations', function (Blueprint $table) {
            if (Schema::hasColumn('ticket_allocations', 'payment_deadline')) {
                $table->dropColumn('payment_deadline');
            }
        });
    }
};
