<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inventory_mutations', function (Blueprint $table) {
            $table->id();
            $table->string('mutation_code', 32)->unique();

            $table->foreignId('blood_unit_id')
                ->constrained('blood_units')
                ->cascadeOnDelete();
            $table->foreignId('facility_id')
                ->constrained('facilities')
                ->cascadeOnDelete();
            $table->foreignId('performed_by')
                ->constrained('users')
                ->cascadeOnDelete();

            $table->string('mutation_type', 32)->index();
            $table->string('previous_status', 24);
            $table->string('new_status', 24);

            $table->foreignId('destination_facility_id')
                ->nullable()
                ->constrained('facilities')
                ->nullOnDelete();
            $table->string('reference_code', 64)->nullable()->index();
            $table->string('recipient_name', 120)->nullable();
            $table->decimal('handover_temperature_c', 4, 1)->nullable();
            $table->text('reason_notes')->nullable();

            $table->timestamp('mutated_at')->index();
            $table->timestamps();

            $table->index(['facility_id', 'mutation_type']);
            $table->index(['blood_unit_id', 'mutated_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_mutations');
    }
};
