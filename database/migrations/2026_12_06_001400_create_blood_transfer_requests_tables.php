<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('blood_transfer_requests', function (Blueprint $table) {
            $table->id();
            $table->string('spd_number', 36)->unique();
            $table->foreignId('requesting_facility_id')->constrained('facilities')->cascadeOnDelete();
            $table->foreignId('target_udd_facility_id')->constrained('facilities')->cascadeOnDelete();
            $table->foreignId('requested_by')->constrained('users')->cascadeOnDelete();

            $table->string('urgency_level', 16)->default('urgent');
            $table->timestamp('needed_at');
            $table->string('clinical_purpose', 180);
            $table->text('request_notes')->nullable();

            $table->string('status', 24)->default('submitted')->index();
            $table->timestamp('submitted_at');
            $table->timestamp('cancelled_at')->nullable();
            $table->text('cancellation_reason')->nullable();

            // Cold-chain dispatch & hospital arrival audit columns
            $table->foreignId('authorized_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('authorized_at')->nullable();
            $table->text('authorization_notes')->nullable();
            $table->string('coolbox_seal_number', 64)->nullable();
            $table->string('courier_name', 120)->nullable();
            $table->decimal('departure_temperature_c', 4, 1)->nullable();
            $table->timestamp('dispatched_at')->nullable();

            $table->foreignId('received_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('received_at')->nullable();
            $table->decimal('arrival_temperature_c', 4, 1)->nullable();
            $table->boolean('seal_intact')->nullable();
            $table->boolean('cold_chain_excursion')->default(false);
            $table->text('receipt_notes')->nullable();

            $table->timestamps();

            $table->index(['requesting_facility_id', 'status'], 'btr_req_facility_status_idx');
            $table->index(['target_udd_facility_id', 'status'], 'btr_udd_facility_status_idx');
        });

        Schema::create('blood_transfer_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('blood_transfer_request_id')
                ->constrained('blood_transfer_requests')
                ->cascadeOnDelete();
            $table->string('blood_type', 3);
            $table->string('rhesus', 1);
            $table->string('component_type', 10);
            $table->unsignedSmallInteger('quantity_requested');
            $table->unsignedSmallInteger('quantity_approved')->default(0);
            $table->unsignedSmallInteger('quantity_received_ok')->default(0);
            $table->unsignedSmallInteger('quantity_rejected_damaged')->default(0);
            $table->json('assigned_barcodes')->nullable();
            $table->string('item_notes', 255)->nullable();
            $table->timestamps();

            $table->unique(
                ['blood_transfer_request_id', 'blood_type', 'rhesus', 'component_type'],
                'bti_request_group_component_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('blood_transfer_items');
        Schema::dropIfExists('blood_transfer_requests');
    }
};
