<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('donor_cards', function (Blueprint $table) {
            $table->id();
            $table->foreignId('donor_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->string('card_number', 32)->unique();
            $table->string('card_token', 64)->unique();
            $table->text('encrypted_payload');
            $table->string('status', 20)->default('active')->index();
            $table->timestamp('issued_at');
            $table->timestamp('token_rotated_at')->nullable();
            $table->timestamp('last_scanned_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('donor_cards');
    }
};
