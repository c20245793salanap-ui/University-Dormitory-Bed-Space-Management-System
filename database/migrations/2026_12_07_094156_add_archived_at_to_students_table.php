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
        if (Schema::hasTable('students') && ! Schema::hasColumn('students', 'archived_at')) {
            Schema::table('students', function (Blueprint $table): void {
                $table->timestamp('archived_at')->nullable();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! Schema::hasColumn('students', 'archived_at')) {
            return;
        }

        if (DB::table('students')->whereNotNull('archived_at')->exists()) {
            throw new RuntimeException('Cannot remove archived_at while archived students exist.');
        }

        Schema::table('students', function (Blueprint $table): void {
            $table->dropColumn('archived_at');
        });
    }
};
