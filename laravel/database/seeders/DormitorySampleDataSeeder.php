<?php

namespace Database\Seeders;

use App\Models\BedSlot;
use App\Models\DormBuilding;
use App\Models\DormContract;
use App\Models\DormRoom;
use App\Models\Student;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DormitorySampleDataSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::transaction(function (): void {
            $students = [];

            foreach ([
                ['student_number' => 'BSIS-2026-001', 'first_name' => 'Juan', 'last_name' => 'Dela Cruz'],
                ['student_number' => 'BSIS-2026-002', 'first_name' => 'Maria', 'last_name' => 'Santos'],
                ['student_number' => 'BSIS-2026-003', 'first_name' => 'Pedro', 'last_name' => 'Reyes'],
                ['student_number' => 'BSIS-2026-004', 'first_name' => 'Ana', 'last_name' => 'Garcia'],
                ['student_number' => 'BSIS-2026-005', 'first_name' => 'Luis', 'last_name' => 'Mendoza'],
            ] as $attributes) {
                $students[$attributes['student_number']] = Student::query()->updateOrCreate(
                    ['student_number' => $attributes['student_number']],
                    [
                        'first_name' => $attributes['first_name'],
                        'last_name' => $attributes['last_name'],
                        'status' => 'active',
                    ],
                );
            }

            $buildings = [];

            foreach ([
                ['code' => 'MAIN', 'name' => 'Main Building', 'floor_count' => 4],
                ['code' => 'NORTH', 'name' => 'North Hall', 'floor_count' => 3],
                ['code' => 'SOUTH', 'name' => 'South Hall', 'floor_count' => 3],
                ['code' => 'EAST', 'name' => 'East Wing', 'floor_count' => 4],
                ['code' => 'WEST', 'name' => 'West Wing', 'floor_count' => 4],
            ] as $attributes) {
                $buildings[$attributes['code']] = DormBuilding::query()->updateOrCreate(
                    ['code' => $attributes['code']],
                    [
                        'name' => $attributes['name'],
                        'floor_count' => $attributes['floor_count'],
                        'status' => 'active',
                    ],
                );
            }

            $rooms = [
                'MAIN-101' => ['building' => 'MAIN', 'number' => '101', 'floor' => 1, 'capacity' => 2, 'type' => 'shared'],
                'MAIN-102' => ['building' => 'MAIN', 'number' => '102', 'floor' => 1, 'capacity' => 1, 'type' => 'single'],
                'NORTH-201' => ['building' => 'NORTH', 'number' => '201', 'floor' => 2, 'capacity' => 1, 'type' => 'single'],
                'NORTH-202' => ['building' => 'NORTH', 'number' => '202', 'floor' => 2, 'capacity' => 2, 'type' => 'double'],
                'SOUTH-301' => ['building' => 'SOUTH', 'number' => '301', 'floor' => 3, 'capacity' => 1, 'type' => 'single'],
            ];
            $bedSlots = [];

            foreach ($rooms as $roomKey => $attributes) {
                $room = DormRoom::query()->updateOrCreate(
                    [
                        'dorm_building_id' => $buildings[$attributes['building']]->id,
                        'room_number' => $attributes['number'],
                    ],
                    [
                        'floor_number' => $attributes['floor'],
                        'capacity' => $attributes['capacity'],
                        'room_type' => $attributes['type'],
                        'status' => 'active',
                    ],
                );

                for ($slotNumber = 1; $slotNumber <= $room->capacity; $slotNumber++) {
                    $bedSlots[$roomKey][$slotNumber] = BedSlot::query()->updateOrCreate(
                        [
                            'dorm_room_id' => $room->id,
                            'slot_number' => $slotNumber,
                        ],
                        ['status' => 'available'],
                    );
                }
            }

            foreach ([
                [
                    'student_number' => 'BSIS-2026-001',
                    'room' => 'MAIN-101',
                    'slot' => 'A',
                    'monthly_rate' => 2500,
                    'contract_start' => '2026-11-01',
                    'contract_end' => '2027-05-31',
                    'security_deposit' => 2500,
                    'total_paid' => 0,
                    'status' => 'pending',
                ],
                [
                    'student_number' => 'BSIS-2026-002',
                    'room' => 'MAIN-102',
                    'slot' => 'A',
                    'monthly_rate' => 2200,
                    'contract_start' => '2026-10-15',
                    'contract_end' => '2027-04-14',
                    'security_deposit' => 2200,
                    'total_paid' => 1100,
                    'status' => 'active',
                ],
                [
                    'student_number' => 'BSIS-2026-003',
                    'room' => 'NORTH-201',
                    'slot' => 'A',
                    'monthly_rate' => 2000,
                    'contract_start' => '2026-12-01',
                    'contract_end' => '2027-05-30',
                    'security_deposit' => 2000,
                    'total_paid' => 0,
                    'status' => 'pending',
                ],
                [
                    'student_number' => 'BSIS-2026-005',
                    'room' => 'MAIN-101',
                    'slot' => 'B',
                    'monthly_rate' => 2300,
                    'contract_start' => '2026-09-01',
                    'contract_end' => '2027-02-28',
                    'security_deposit' => 2300,
                    'total_paid' => 2300,
                    'status' => 'active',
                ],
                [
                    'student_number' => 'BSIS-2026-004',
                    'room' => 'NORTH-202',
                    'slot' => 'B',
                    'monthly_rate' => 2400,
                    'contract_start' => '2026-11-15',
                    'contract_end' => '2027-05-14',
                    'security_deposit' => 2400,
                    'total_paid' => 0,
                    'status' => 'pending',
                ],
            ] as $attributes) {
                $slotNumber = ord($attributes['slot']) - ord('A') + 1;
                $bedSlot = $bedSlots[$attributes['room']][$slotNumber];
                $contract = DormContract::query()
                    ->where('student_id', $students[$attributes['student_number']]->id)
                    ->where('bed_slot_id', $bedSlot->id)
                    ->whereDate('start_date', $attributes['contract_start'])
                    ->first();
                $contractAttributes = [
                    'student_id' => $students[$attributes['student_number']]->id,
                    'bed_slot_id' => $bedSlot->id,
                    'start_date' => $attributes['contract_start'],
                    'end_date' => $attributes['contract_end'],
                    'monthly_rate' => $attributes['monthly_rate'],
                    'security_deposit' => $attributes['security_deposit'],
                    'total_paid' => $attributes['total_paid'],
                    'status' => $attributes['status'],
                ];

                if ($contract) {
                    $contract->update($contractAttributes);
                } else {
                    DormContract::query()->create($contractAttributes);
                }
            }

            foreach ($bedSlots as $roomSlots) {
                foreach ($roomSlots as $bedSlot) {
                    $isOccupied = DormContract::query()
                        ->where('bed_slot_id', $bedSlot->id)
                        ->where('status', 'active')
                        ->exists();

                    $bedSlot->update(['status' => $isOccupied ? 'occupied' : 'available']);
                }
            }
        });
    }
}
