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
        if (! Schema::hasColumn('students', 'student_number')) {
            return;
        }

        Schema::table('students', function (Blueprint $table): void {
            if (! Schema::hasColumn('students', 'student_id')) {
                $table->string('student_id', 30)->nullable();
            }

            if (! Schema::hasColumn('students', 'student_name')) {
                $table->string('student_name')->nullable();
            }
        });

        Schema::table('dorm_buildings', function (Blueprint $table): void {
            if (! Schema::hasColumn('dorm_buildings', 'building_name')) {
                $table->string('building_name')->nullable();
            }
        });

        Schema::table('bed_slots', function (Blueprint $table): void {
            if (! Schema::hasColumn('bed_slots', 'bed_slot')) {
                $table->string('bed_slot', 20)->nullable();
            }
        });

        Schema::table('dorm_contracts', function (Blueprint $table): void {
            if (! Schema::hasColumn('dorm_contracts', 'contract_start')) {
                $table->date('contract_start')->nullable();
            }

            if (! Schema::hasColumn('dorm_contracts', 'contract_end')) {
                $table->date('contract_end')->nullable();
            }

            if (! Schema::hasColumn('dorm_contracts', 'lease_status')) {
                $table->string('lease_status', 20)->nullable();
            }
        });

        DB::statement('UPDATE students SET student_id = student_number WHERE student_id IS NULL');
        DB::statement("UPDATE students SET student_name = TRIM(CONCAT_WS(' ', first_name, last_name)) WHERE student_name IS NULL");
        DB::statement('UPDATE dorm_buildings SET building_name = name WHERE building_name IS NULL');
        DB::statement('UPDATE bed_slots SET bed_slot = CAST(slot_number AS CHAR) WHERE bed_slot IS NULL');
        DB::statement('UPDATE dorm_contracts SET contract_start = start_date WHERE contract_start IS NULL');
        DB::statement('UPDATE dorm_contracts SET contract_end = end_date WHERE contract_end IS NULL');
        DB::statement("UPDATE dorm_contracts SET lease_status = CASE LOWER(status) WHEN 'active' THEN 'Active' WHEN 'pending' THEN 'Pending' ELSE status END WHERE lease_status IS NULL");
        DB::table('bed_slots')->whereRaw('LOWER(status) = ?', ['available'])->update(['status' => 'Vacant']);
        DB::table('bed_slots')->whereRaw('LOWER(status) = ?', ['occupied'])->update(['status' => 'Occupied']);

        if (Schema::hasColumn('users', 'role') && Schema::hasColumn('users', 'is_admin')) {
            DB::table('users')
                ->whereRaw('LOWER(role) = ?', ['admin'])
                ->update(['is_admin' => true]);
        }

        Schema::table('students', function (Blueprint $table): void {
            $table->string('student_number')->nullable()->change();
            $table->string('first_name')->nullable()->change();
            $table->string('last_name')->nullable()->change();
        });

        Schema::table('dorm_buildings', function (Blueprint $table): void {
            $table->string('code')->nullable()->change();
            $table->string('name')->nullable()->change();
        });

        Schema::table('dorm_rooms', function (Blueprint $table): void {
            $table->string('room_number', 30)->nullable(false)->change();
            $table->smallInteger('capacity')->unsigned()->nullable()->change();
        });

        Schema::table('bed_slots', function (Blueprint $table): void {
            $table->smallInteger('slot_number')->unsigned()->nullable()->change();
            $table->string('status')->default('Vacant')->change();
        });

        Schema::table('dorm_contracts', function (Blueprint $table): void {
            $table->date('start_date')->nullable()->change();
            $table->string('status')->default('pending')->nullable()->change();
        });

        if (! Schema::hasIndex('students', ['student_id'], 'unique')) {
            Schema::table('students', function (Blueprint $table): void {
                $table->unique('student_id');
            });
        }

        if (! Schema::hasIndex('dorm_buildings', ['building_name'], 'unique')) {
            Schema::table('dorm_buildings', function (Blueprint $table): void {
                $table->unique('building_name');
            });
        }

        if (! Schema::hasIndex('bed_slots', ['dorm_room_id', 'bed_slot'], 'unique')) {
            Schema::table('bed_slots', function (Blueprint $table): void {
                $table->unique(['dorm_room_id', 'bed_slot']);
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('students', 'student_number')) {
            throw new RuntimeException('This migration cannot be rolled back because it preserves and adapts populated dormitory records.');
        }
    }
};
