<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('care_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('caregiver_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('patient_id')->nullable()->constrained('users')->cascadeOnDelete();
            $table->string('patient_email');
            $table->boolean('from_patient');
            $table->timestamps();
            $table->unique(['caregiver_id', 'patient_email']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('care_requests');
    }
};
