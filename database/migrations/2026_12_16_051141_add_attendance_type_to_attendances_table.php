<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('attendances', function (Blueprint $table) {
            $table->string('attendance_type', 20)->default('activity')->after('checkin_code')->index();
            $table->string('unique_scope', 40)->nullable()->after('activity_id');
        });

        // Backfill existing attendance rows as activity check-ins
        DB::table('attendances')
            ->whereNull('unique_scope')
            ->get(['id', 'activity_id'])
            ->each(function (object $row): void {
                DB::table('attendances')
                    ->where('id', $row->id)
                    ->update([
                        'attendance_type' => 'activity',
                        'unique_scope' => $row->activity_id !== null ? 'activity:'.$row->activity_id : 'main_venue',
                    ]);
            });

        Schema::table('attendances', function (Blueprint $table) {
            $table->unsignedBigInteger('activity_id')->nullable()->change();
            $table->string('unique_scope', 40)->nullable(false)->change();
            $table->unique(['participant_id', 'unique_scope'], 'attendances_participant_scope_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('attendances', function (Blueprint $table) {
            $table->dropUnique('attendances_participant_scope_unique');
            $table->dropIndex(['attendance_type']);
            $table->dropColumn(['attendance_type', 'unique_scope']);
        });
    }
};
