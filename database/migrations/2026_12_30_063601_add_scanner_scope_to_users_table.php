<?php

use App\Enums\UserRole;
use App\Models\Attendance;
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
        Schema::table('users', function (Blueprint $table): void {
            $table->string('scanner_scope', 20)->nullable()->after('council');
        });

        DB::table('users')
            ->where('role', UserRole::Scanner->value)
            ->whereNotNull('assigned_activity_id')
            ->update(['scanner_scope' => Attendance::TYPE_ACTIVITY]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn('scanner_scope');
        });
    }
};
