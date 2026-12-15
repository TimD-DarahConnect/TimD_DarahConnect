<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('blood_donations', function (Blueprint $table) {
            $table->id();
            $table->string('donation_code', 32)->unique();
            $table->string('bag_barcode', 64)->unique();

            $table->foreignId('physical_examination_id')
                ->unique()
                ->constrained('physical_examinations')
                ->cascadeOnDelete();
            $table->foreignId('facility_id')
                ->constrained('facilities')
                ->cascadeOnDelete();
            $table->foreignId('donor_id')
                ->constrained('users')
                ->cascadeOnDelete();
            $table->foreignId('phlebotomist_id')
                ->constrained('users')
                ->cascadeOnDelete();

            $table->string('blood_type', 5);
            $table->string('rhesus', 5);
            $table->string('component_type', 10)->default('WB');
            $table->string('bag_type', 30)->default('triple');
            $table->unsignedSmallInteger('volume_ml')->default(350);
            $table->string('venipuncture_arm', 10)->default('left');
            $table->unsignedTinyInteger('duration_minutes')->default(10);
            $table->string('donor_reaction', 30)->default('none');
            $table->text('reaction_notes')->nullable();

            $table->string('status', 30)->default('awaiting_imltd')->index();
            $table->timestamp('collected_at')->index();
            $table->timestamps();

            $table->index(['facility_id', 'status']);
            $table->index(['donor_id', 'collected_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('blood_donations');
    }
};
