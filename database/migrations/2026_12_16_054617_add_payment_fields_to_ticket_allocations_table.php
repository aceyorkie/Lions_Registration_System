<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('ticket_allocations', function (Blueprint $table) {
            if (! Schema::hasColumn('ticket_allocations', 'council_email')) {
                $table->string('council_email')->nullable()->after('council');
            }
            if (! Schema::hasColumn('ticket_allocations', 'quantity')) {
                $table->unsignedInteger('quantity')->default(0)->after('end_number');
            }
            if (! Schema::hasColumn('ticket_allocations', 'price_per_ticket')) {
                $table->decimal('price_per_ticket', 10, 2)->default(100.00)->after('quantity');
            }
            if (! Schema::hasColumn('ticket_allocations', 'total_amount')) {
                $table->decimal('total_amount', 12, 2)->default(0.00)->after('price_per_ticket');
            }
            if (! Schema::hasColumn('ticket_allocations', 'payment_token')) {
                $table->string('payment_token', 64)->nullable()->unique()->after('allocation_code');
            }
            if (! Schema::hasColumn('ticket_allocations', 'payment_status')) {
                $table->string('payment_status', 30)->default('Unpaid')->index()->after('total_amount');
            }
            if (! Schema::hasColumn('ticket_allocations', 'payment_method')) {
                $table->string('payment_method', 80)->nullable()->after('payment_status');
            }
            if (! Schema::hasColumn('ticket_allocations', 'payment_reference')) {
                $table->string('payment_reference', 120)->nullable()->after('payment_method');
            }
            if (! Schema::hasColumn('ticket_allocations', 'payment_proof_path')) {
                $table->string('payment_proof_path')->nullable()->after('payment_reference');
            }
            if (! Schema::hasColumn('ticket_allocations', 'payment_proof_original_name')) {
                $table->string('payment_proof_original_name')->nullable()->after('payment_proof_path');
            }
            if (! Schema::hasColumn('ticket_allocations', 'payment_proof_mime')) {
                $table->string('payment_proof_mime', 100)->nullable()->after('payment_proof_original_name');
            }
            if (! Schema::hasColumn('ticket_allocations', 'payment_submitted_at')) {
                $table->timestamp('payment_submitted_at')->nullable()->after('payment_proof_mime');
            }
            if (! Schema::hasColumn('ticket_allocations', 'payment_reviewed_by')) {
                $table->foreignId('payment_reviewed_by')->nullable()->after('payment_submitted_at')->constrained('users')->nullOnDelete();
            }
            if (! Schema::hasColumn('ticket_allocations', 'payment_reviewed_by_name')) {
                $table->string('payment_reviewed_by_name')->nullable()->after('payment_reviewed_by');
            }
            if (! Schema::hasColumn('ticket_allocations', 'payment_reviewed_at')) {
                $table->timestamp('payment_reviewed_at')->nullable()->after('payment_reviewed_by_name');
            }
            if (! Schema::hasColumn('ticket_allocations', 'rejection_reason')) {
                $table->text('rejection_reason')->nullable()->after('payment_reviewed_at');
            }
        });

        // Backfill existing allocations with quantity, total_amount, and unique payment_token
        DB::table('ticket_allocations')
            ->get(['id', 'start_number', 'end_number', 'price_per_ticket', 'payment_token'])
            ->each(function (object $row): void {
                $qty = max(0, ((int) $row->end_number) - ((int) $row->start_number) + 1);
                $price = (float) ($row->price_per_ticket ?: 100.00);
                DB::table('ticket_allocations')
                    ->where('id', $row->id)
                    ->update([
                        'quantity' => $qty,
                        'price_per_ticket' => $price,
                        'total_amount' => $qty * $price,
                        'payment_token' => $row->payment_token ?: 'alloc-'.Str::lower(Str::random(20)),
                    ]);
            });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('ticket_allocations', function (Blueprint $table) {
            if (Schema::hasColumn('ticket_allocations', 'payment_reviewed_by')) {
                $table->dropConstrainedForeignId('payment_reviewed_by');
            }

            $columns = array_values(array_filter([
                'council_email',
                'quantity',
                'price_per_ticket',
                'total_amount',
                'payment_token',
                'payment_status',
                'payment_method',
                'payment_reference',
                'payment_proof_path',
                'payment_proof_original_name',
                'payment_proof_mime',
                'payment_submitted_at',
                'payment_reviewed_by_name',
                'payment_reviewed_at',
                'rejection_reason',
            ], fn (string $col): bool => Schema::hasColumn('ticket_allocations', $col)));

            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });
    }
};
