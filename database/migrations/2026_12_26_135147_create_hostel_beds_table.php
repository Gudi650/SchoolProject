<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hostel_beds', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hostel_room_id')->constrained('hostel_rooms')->cascadeOnDelete();
            $table->unsignedTinyInteger('bed_number');
            $table->enum('status', ['vacant', 'occupied', 'reserved', 'maintenance'])->default('vacant');
            $table->timestamps();
            $table->unique(['hostel_room_id', 'bed_number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hostel_beds');
    }
};
