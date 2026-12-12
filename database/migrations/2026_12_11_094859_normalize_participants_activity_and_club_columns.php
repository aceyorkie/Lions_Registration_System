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
        if (Schema::hasColumn('participants', 'activity') && Schema::hasTable('activities')) {
            $activitiesBySlug = DB::table('activities')->pluck('id', 'slug');

            DB::table('participants')
                ->whereNull('activity_id')
                ->whereNotNull('activity')
                ->get(['id', 'activity'])
                ->each(function (object $row) use ($activitiesBySlug): void {
                    $activityId = $activitiesBySlug[$row->activity] ?? null;
                    if ($activityId !== null) {
                        DB::table('participants')
                            ->where('id', $row->id)
                            ->update(['activity_id' => $activityId]);
                    }
                });
        }

        if (Schema::hasColumn('participants', 'club') && Schema::hasTable('clubs')) {
            $clubsBySlug = DB::table('clubs')->pluck('id', 'slug');

            DB::table('participants')
                ->whereNull('club_id')
                ->whereNotNull('club')
                ->get(['id', 'club'])
                ->each(function (object $row) use ($clubsBySlug): void {
                    $clubId = $clubsBySlug[$row->club] ?? null;
                    if ($clubId !== null) {
                        DB::table('participants')
                            ->where('id', $row->id)
                            ->update(['club_id' => $clubId]);
                    }
                });
        }

        Schema::table('participants', function (Blueprint $table) {
            if (Schema::hasColumn('participants', 'activity')) {
                $table->dropIndex(['activity']);
            }
            if (Schema::hasColumn('participants', 'club')) {
                $table->dropIndex(['club']);
            }
        });

        Schema::table('participants', function (Blueprint $table) {
            $columnsToDrop = array_values(array_filter(
                ['activity', 'activity_name', 'club', 'club_name'],
                fn (string $col): bool => Schema::hasColumn('participants', $col),
            ));

            if ($columnsToDrop !== []) {
                $table->dropColumn($columnsToDrop);
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('participants', function (Blueprint $table) {
            $table->string('activity', 100)->nullable()->index()->after('activity_id');
            $table->string('activity_name')->nullable()->after('activity');
            $table->string('club', 100)->nullable()->index()->after('club_id');
            $table->string('club_name')->nullable()->after('club');
        });
    }
};
