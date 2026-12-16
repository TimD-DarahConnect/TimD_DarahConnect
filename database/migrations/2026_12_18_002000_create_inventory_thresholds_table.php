<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inventory_thresholds', function (Blueprint $table) {
            $table->id();
            $table->foreignId('facility_id')
                ->constrained('facilities')
                ->cascadeOnDelete();
            $table->string('blood_type', 5);
            $table->string('rhesus', 5);
            $table->string('component_type', 10);
            $table->unsignedSmallInteger('minimum_safe_bags')->default(3);
            $table->unsignedSmallInteger('warning_buffer_bags')->default(5);
            $table->foreignId('updated_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamps();

            $table->unique(
                ['facility_id', 'blood_type', 'rhesus', 'component_type'],
                'inv_thresh_fac_bt_rh_comp_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_thresholds');
    }
};
