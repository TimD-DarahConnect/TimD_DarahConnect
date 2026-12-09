<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('blood_units', function (Blueprint $table) {
            $table->id();
            $table->string('bag_barcode', 48)->unique();
            $table->foreignId('facility_id')->constrained('facilities')->cascadeOnDelete();
            $table->foreignId('recorded_by')->constrained('users')->cascadeOnDelete();
            $table->unsignedBigInteger('blood_donation_id')->nullable()->index();

            $table->string('blood_type', 3);
            $table->string('rhesus', 1);
            $table->string('component_type', 10);
            $table->unsignedSmallInteger('volume_ml')->default(350);

            $table->date('collection_date');
            $table->date('expires_at');
            $table->string('storage_unit_code', 64);
            $table->decimal('storage_temperature_c', 4, 1);
            $table->string('imltd_lab_ref', 64);

            $table->string('status', 24)->default('available')->index();
            $table->text('notes')->nullable();
            $table->timestamp('stored_at');
            $table->timestamps();

            $table->index(['facility_id', 'status', 'expires_at']);
            $table->index(['component_type', 'blood_type', 'rhesus', 'status'], 'blood_units_matrix_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('blood_units');
    }
};
