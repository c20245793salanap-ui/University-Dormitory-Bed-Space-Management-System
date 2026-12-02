<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bed_slots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('dorm_room_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('slot_number');
            $table->string('status')->default('available');
            $table->timestamps();
            $table->unique(['dorm_room_id', 'slot_number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bed_slots');
    }
};
