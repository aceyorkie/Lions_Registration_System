<?php

use App\Enums\ReminderScope;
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
        Schema::table('email_reminders', function (Blueprint $table) {
            $table->string('scope', 20)
                ->default(ReminderScope::MainEvent->value)
                ->after('name')
                ->index();
        });

        Schema::table('email_reminders', function (Blueprint $table) {
            $table->renameColumn('offset_value', 'send_offset_value');
            $table->renameColumn('offset_unit', 'send_offset_unit');
            $table->renameColumn('subject', 'subject_template');
            $table->renameColumn('body', 'body_template');
        });

        DB::table('email_reminders')
            ->whereNotNull('activity_id')
            ->update(['scope' => ReminderScope::Activity->value]);

        Schema::table('email_reminder_logs', function (Blueprint $table) {
            $table->string('scope', 20)
                ->default(ReminderScope::MainEvent->value)
                ->after('participant_id')
                ->index();
        });

        DB::table('email_reminder_logs')
            ->whereNotNull('activity_id')
            ->update(['scope' => ReminderScope::Activity->value]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('email_reminder_logs', function (Blueprint $table) {
            $table->dropColumn('scope');
        });

        Schema::table('email_reminders', function (Blueprint $table) {
            $table->renameColumn('send_offset_value', 'offset_value');
            $table->renameColumn('send_offset_unit', 'offset_unit');
            $table->renameColumn('subject_template', 'subject');
            $table->renameColumn('body_template', 'body');
        });

        Schema::table('email_reminders', function (Blueprint $table) {
            $table->dropColumn('scope');
        });
    }
};
