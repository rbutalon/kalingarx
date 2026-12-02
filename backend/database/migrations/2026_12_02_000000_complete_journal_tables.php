<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('medications', function (Blueprint $table) {
            $table->foreignId('patient_id')->nullable()->constrained('users')->cascadeOnDelete();
            $table->string('name')->nullable();
            $table->string('dosage')->nullable();
            $table->string('frequency')->nullable();
            $table->text('notes')->nullable();
            $table->boolean('is_active')->default(true);
        });
        Schema::table('medication_schedules', function (Blueprint $table) {
            $table->foreignId('medication_id')->nullable()->constrained()->cascadeOnDelete();
            $table->time('scheduled_time')->nullable();
            $table->json('days_of_week')->nullable();
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->date('generated_until')->nullable();
            $table->boolean('is_active')->default(true);
        });
        Schema::table('dose_logs', function (Blueprint $table) {
            $table->foreignId('patient_id')->nullable()->constrained('users')->cascadeOnDelete();
            $table->foreignId('schedule_id')->nullable()->constrained('medication_schedules')->cascadeOnDelete();
            $table->date('due_date')->nullable();
            $table->time('due_time')->nullable();
            $table->string('medication_name')->nullable();
            $table->string('dosage')->nullable();
            $table->string('status')->default('pending');
            $table->timestamp('logged_at')->nullable();
            $table->unique(['schedule_id', 'due_date']);
            $table->index(['patient_id', 'due_date']);
        });
    }

    public function down(): void
    {
        Schema::table('dose_logs', function (Blueprint $table) {
            $table->dropUnique(['schedule_id', 'due_date']);
            $table->dropIndex(['patient_id', 'due_date']);
            $table->dropForeign(['patient_id']);
            $table->dropForeign(['schedule_id']);
            $table->dropColumn(['patient_id', 'schedule_id', 'due_date', 'due_time', 'medication_name', 'dosage', 'status', 'logged_at']);
        });
        Schema::table('medication_schedules', function (Blueprint $table) {
            $table->dropForeign(['medication_id']);
            $table->dropColumn(['medication_id', 'scheduled_time', 'days_of_week', 'start_date', 'end_date', 'generated_until', 'is_active']);
        });
        Schema::table('medications', function (Blueprint $table) {
            $table->dropForeign(['patient_id']);
            $table->dropColumn(['patient_id', 'name', 'dosage', 'frequency', 'notes', 'is_active']);
        });
    }
};
