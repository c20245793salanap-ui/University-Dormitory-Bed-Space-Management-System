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
        Schema::table('dorm_contracts', function (Blueprint $table) {
            $table->decimal('security_deposit', 10, 2)->default(0);
            $table->decimal('total_paid', 10, 2)->default(0);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('dorm_contracts', function (Blueprint $table) {
            $table->dropColumn(['security_deposit', 'total_paid']);
        });
    }
};
