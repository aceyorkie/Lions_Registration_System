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
        Schema::create('activity_participant', function (Blueprint $table) {
            $table->id();
            $table->foreignId('activity_id')->constrained('activities')->cascadeOnDelete();
            $table->foreignId('participant_id')->constrained('participants')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['activity_id', 'participant_id']);
        });

        // Backfill existing participant -> activity_id links into the pivot table
        if (Schema::hasColumn('participants', 'activity_id')) {
            $now = now();
            $existing = DB::table('participants')
                ->whereNotNull('activity_id')
                ->get(['id', 'activity_id']);

            $rows = [];
            foreach ($existing as $row) {
                $rows[] = [
                    'activity_id' => $row->activity_id,
                    'participant_id' => $row->id,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            if ($rows !== []) {
                DB::table('activity_participant')->insertOrIgnore($rows);
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('activity_participant');
    }
};
