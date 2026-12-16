<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('imltd_screenings', function (Blueprint $table) {
            $table->id();
            $table->string('lab_ref_code', 36)->unique();

            $table->foreignId('blood_donation_id')
                ->unique()
                ->constrained('blood_donations')
                ->cascadeOnDelete();
            $table->foreignId('facility_id')
                ->constrained('facilities')
                ->cascadeOnDelete();
            $table->foreignId('analyst_id')
                ->constrained('users')
                ->cascadeOnDelete();

            $table->string('test_method', 40)->default('chlia_elisa');
            $table->string('hiv_result', 20);
            $table->string('hbsag_result', 20);
            $table->string('hcv_result', 20);
            $table->string('syphilis_result', 20);

            $table->string('outcome', 32)->index();
            $table->json('reactive_parameters')->nullable();
            $table->string('disposal_protocol_code', 64)->nullable();
            $table->text('lab_notes')->nullable();

            $table->timestamp('screened_at')->index();
            $table->timestamps();

            $table->index(['facility_id', 'outcome']);
            $table->index(['facility_id', 'screened_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('imltd_screenings');
    }
};
