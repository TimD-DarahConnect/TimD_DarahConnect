<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('crossmatch_tests', function (Blueprint $table) {
            $table->id();
            $table->string('crossmatch_code', 32)->unique();
            $table->foreignId('blood_request_id')->constrained('blood_requests')->cascadeOnDelete();
            $table->foreignId('blood_unit_id')->constrained('blood_units')->cascadeOnDelete();
            $table->foreignId('facility_id')->constrained('facilities')->cascadeOnDelete();
            $table->foreignId('tested_by')->constrained('users')->cascadeOnDelete();

            $table->string('patient_sample_code', 48);
            $table->string('test_method', 32)->default('gel_card');
            $table->boolean('abo_rh_compatible')->default(true);

            // Serological crossmatch phases
            $table->string('major_phase', 20)->default('negative');
            $table->string('minor_phase', 20)->default('negative');
            $table->string('auto_control', 20)->default('negative');
            $table->string('direct_coombs', 20)->default('negative');

            $table->string('result', 24)->index();
            $table->json('evaluation_reasons')->nullable();
            $table->text('lab_notes')->nullable();
            $table->timestamp('tested_at');
            $table->timestamps();

            $table->index(['blood_request_id', 'result']);
            $table->index(['blood_unit_id', 'tested_at']);
            $table->index(['facility_id', 'tested_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('crossmatch_tests');
    }
};
