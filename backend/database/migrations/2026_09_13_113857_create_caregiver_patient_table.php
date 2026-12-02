<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
   public function up(): void
{
    Schema::create('caregiver_patient', function (Blueprint $table) {
        $table->id();
        $table->foreignId('caregiver_id')->constrained('users')->cascadeOnDelete();
        $table->foreignId('patient_id')->constrained('users')->cascadeOnDelete();
        $table->timestamps();

        $table->unique(['caregiver_id', 'patient_id']); // prevent duplicate links
    });
}

public function down(): void
{
    Schema::dropIfExists('caregiver_patient');
}
};
