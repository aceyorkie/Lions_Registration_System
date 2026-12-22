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
            if (! Schema::hasColumn('ticket_allocations', 'council_user_id')) {
                $table->foreignId('council_user_id')
                    ->nullable()
                    ->after('payment_token')
                    ->constrained('users')
                    ->nullOnDelete();
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('ticket_allocations', function (Blueprint $table) {
            if (Schema::hasColumn('ticket_allocations', 'council_user_id')) {
                $table->dropConstrainedForeignId('council_user_id');
            }
        });
    }
};
