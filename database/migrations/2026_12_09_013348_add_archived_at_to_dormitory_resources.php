<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        foreach (['dorm_buildings', 'dorm_rooms', 'bed_slots', 'dorm_contracts'] as $tableName) {
            if (Schema::hasTable($tableName) && ! Schema::hasColumn($tableName, 'archived_at')) {
                Schema::table($tableName, function (Blueprint $table): void {
                    $table->timestamp('archived_at')->nullable();
                });
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $tableNames = ['dorm_buildings', 'dorm_rooms', 'bed_slots', 'dorm_contracts'];

        foreach ($tableNames as $tableName) {
            if (
                Schema::hasTable($tableName)
                && Schema::hasColumn($tableName, 'archived_at')
                && DB::table($tableName)->whereNotNull('archived_at')->exists()
            ) {
                throw new RuntimeException("Cannot remove archived_at while archived {$tableName} exist.");
            }
        }

        foreach ($tableNames as $tableName) {
            if (Schema::hasTable($tableName) && Schema::hasColumn($tableName, 'archived_at')) {
                Schema::table($tableName, function (Blueprint $table): void {
                    $table->dropColumn('archived_at');
                });
            }
        }
    }
};
