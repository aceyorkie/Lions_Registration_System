<?php

use App\Enums\ReminderLogStatus;
use App\Enums\ReminderScope;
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
        Schema::dropIfExists('email_reminder_logs');
        Schema::dropIfExists('email_reminders');

        Schema::create('email_reminder_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('participant_id')->constrained('participants')->cascadeOnDelete();
            $table->string('scope', 20)->default(ReminderScope::MainEvent->value)->index();
            $table->string('reminder_type', 40)->index();
            $table->foreignId('activity_id')->nullable()->constrained('activities')->nullOnDelete();
            $table->string('dedupe_key', 191)->unique();
            $table->string('recipient_email');
            $table->string('subject');
            $table->json('metadata')->nullable();
            $table->string('status', 20)->default(ReminderLogStatus::Queued->value)->index();
            $table->text('error_message')->nullable();
            $table->timestamp('queued_at')->nullable();
            $table->timestamp('sent_at')->nullable()->index();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('email_reminder_logs');
    }
};
