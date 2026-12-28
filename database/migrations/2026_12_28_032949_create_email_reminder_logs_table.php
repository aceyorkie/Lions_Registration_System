<?php

use App\Enums\ReminderLogStatus;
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
        Schema::create('email_reminder_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('email_reminder_id')->constrained('email_reminders')->cascadeOnDelete();
            $table->foreignId('participant_id')->constrained('participants')->cascadeOnDelete();
            $table->foreignId('activity_id')->nullable()->constrained('activities')->nullOnDelete();
            $table->string('dedupe_key', 191)->unique();
            $table->string('recipient_email');
            $table->string('subject');
            $table->string('status', 20)->default(ReminderLogStatus::Sent->value)->index();
            $table->text('error_message')->nullable();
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
