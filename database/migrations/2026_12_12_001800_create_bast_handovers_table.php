<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bast_handovers', function (Blueprint $table) {
            $table->id();
            $table->string('bast_number', 36)->unique();
            $table->string('verification_hash', 64)->unique();

            $table->foreignId('crossmatch_test_id')
                ->unique()
                ->constrained('crossmatch_tests')
                ->cascadeOnDelete();
            $table->foreignId('blood_request_id')
                ->constrained('blood_requests')
                ->cascadeOnDelete();
            $table->foreignId('blood_unit_id')
                ->constrained('blood_units')
                ->cascadeOnDelete();
            $table->foreignId('facility_id')
                ->constrained('facilities')
                ->cascadeOnDelete();
            $table->foreignId('handed_over_by')
                ->constrained('users')
                ->cascadeOnDelete();
            $table->foreignId('confirmed_by_user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->string('recipient_name', 120);
            $table->string('recipient_relationship', 60);
            $table->string('recipient_id_number', 40)->nullable();
            $table->string('recipient_phone', 30)->nullable();
            $table->decimal('handover_temperature_c', 4, 1);
            $table->boolean('bag_visual_ok')->default(true);
            $table->text('handover_notes')->nullable();

            $table->string('status', 32)->default('issued_awaiting_signature')->index();
            $table->timestamp('staff_signed_at');
            $table->timestamp('recipient_signed_at')->nullable();
            $table->timestamps();

            $table->index(['facility_id', 'status']);
            $table->index(['blood_request_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bast_handovers');
    }
};
