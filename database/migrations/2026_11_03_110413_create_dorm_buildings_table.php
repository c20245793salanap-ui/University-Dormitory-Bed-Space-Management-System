<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasTable('dorm_buildings')) {
            Schema::create('dorm_buildings', function (Blueprint $table) {
                $table->id();
                $table->string('building_name')->unique();
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('dorm_buildings', 'code')) {
            return;
        }

        Schema::dropIfExists('dorm_buildings');
    }
};
