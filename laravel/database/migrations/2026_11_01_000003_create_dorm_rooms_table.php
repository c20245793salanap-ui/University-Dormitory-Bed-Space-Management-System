<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dorm_rooms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('dorm_building_id')->constrained()->restrictOnDelete();
            $table->string('room_number', 20);
            $table->unsignedSmallInteger('floor_number')->default(0);
            $table->unsignedSmallInteger('capacity');
            $table->string('room_type')->default('shared');
            $table->string('status')->default('active');
            $table->text('description')->nullable();
            $table->timestamps();
            $table->unique(['dorm_building_id', 'room_number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dorm_rooms');
    }
};
