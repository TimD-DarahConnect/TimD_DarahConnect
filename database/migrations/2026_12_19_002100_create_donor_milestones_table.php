<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('donor_milestones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('donor_id')
                ->constrained('users')
                ->cascadeOnDelete();
            $table->unsignedSmallInteger('milestone_tier');
            $table->string('badge_code', 36);
            $table->string('badge_title', 120);
            $table->string('certificate_number', 40)->unique();
            $table->string('verification_hash', 64)->unique();
            $table->unsignedSmallInteger('donations_at_award')->default(1);
            $table->timestamp('awarded_at');
            $table->timestamps();

            $table->unique(['donor_id', 'milestone_tier'], 'donor_milestones_donor_tier_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('donor_milestones');
    }
};
