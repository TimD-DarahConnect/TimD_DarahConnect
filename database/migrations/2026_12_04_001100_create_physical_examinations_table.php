<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('physical_examinations', function (Blueprint $table) {
            $table->id();
            $table->string('exam_code', 32)->unique();
            $table->foreignId('facility_id')->constrained('facilities')->cascadeOnDelete();
            $table->foreignId('examiner_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('donor_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('donor_booking_id')->nullable()->constrained('donor_bookings')->nullOnDelete();
            $table->foreignId('donor_commitment_id')->nullable()->constrained('donor_commitments')->nullOnDelete();
            $table->string('checkin_channel', 24)->default('booking_qr');

            // Core pre-donor physical vitals (Permenkes RI No. 91/2015 & UDD PMI)
            $table->unsignedSmallInteger('systolic_bp');
            $table->unsignedSmallInteger('diastolic_bp');
            $table->decimal('hemoglobin_level', 4, 1);
            $table->decimal('weight_kg', 5, 1);
            $table->decimal('body_temperature_c', 4, 1)->default(36.6);
            $table->unsignedSmallInteger('pulse_bpm')->default(78);
            $table->boolean('arm_skin_healthy')->default(true);

            // Eligibility evaluation outcome
            $table->string('eligibility_status', 32)->index();
            $table->unsignedSmallInteger('recommended_bag_volume_ml')->nullable();
            $table->json('deferral_reasons')->nullable();
            $table->date('deferred_until')->nullable();
            $table->text('clinical_notes')->nullable();
            $table->timestamp('examined_at');
            $table->timestamps();

            $table->index(['facility_id', 'examined_at']);
            $table->index(['eligibility_status', 'examined_at']);
            $table->index(['donor_id', 'examined_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('physical_examinations');
    }
};
