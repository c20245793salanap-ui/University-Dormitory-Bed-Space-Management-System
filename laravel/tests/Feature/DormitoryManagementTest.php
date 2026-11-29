<?php

namespace Tests\Feature;

use App\Models\BedSlot;
use App\Models\DormBuilding;
use App\Models\DormContract;
use App\Models\DormRoom;
use App\Models\Student;
use App\Models\User;
use App\Services\DormitoryService;
use Database\Seeders\DormitorySampleDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DormitoryManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_creating_a_room_creates_its_bed_slots(): void
    {
        $this->authenticate();

        $building = DormBuilding::query()->create([
            'code' => 'NORTH',
            'name' => 'North Hall',
            'floor_count' => 3,
            'status' => 'active',
        ]);

        $response = $this->postJson('/dorm-rooms', [
            'dorm_building_id' => $building->id,
            'room_number' => '101',
            'floor_number' => 1,
            'capacity' => 2,
            'room_type' => 'shared',
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.room_number', '101')
            ->assertJsonCount(2, 'data.bed_slots');

        $this->assertDatabaseCount('bed_slots', 2);
    }

    public function test_an_active_contract_cannot_double_book_a_bed_slot(): void
    {
        $this->authenticate();

        $building = DormBuilding::query()->create([
            'code' => 'EAST',
            'name' => 'East Hall',
            'floor_count' => 2,
            'status' => 'active',
        ]);
        $room = DormRoom::query()->create([
            'dorm_building_id' => $building->id,
            'room_number' => '202',
            'floor_number' => 2,
            'capacity' => 1,
            'room_type' => 'single',
            'status' => 'active',
        ]);
        $bedSlot = BedSlot::query()->create([
            'dorm_room_id' => $room->id,
            'slot_number' => 1,
            'status' => 'available',
        ]);
        $firstStudent = $this->createStudent('STU-001');
        $secondStudent = $this->createStudent('STU-002');
        $contract = [
            'bed_slot_id' => $bedSlot->id,
            'start_date' => '2026-11-01',
            'monthly_rate' => 500,
            'status' => 'active',
        ];

        $firstContract = $this->postJson('/dorm-contracts', $contract + [
            'student_id' => $firstStudent->id,
            'security_deposit' => 1000,
            'total_paid' => 500,
        ]);

        $firstContract->assertCreated()
            ->assertJsonPath('data.security_deposit', '1000.00')
            ->assertJsonPath('data.total_paid', '500.00');

        $this->assertDatabaseHas('bed_slots', [
            'id' => $bedSlot->id,
            'status' => 'occupied',
        ]);

        $this->postJson('/dorm-contracts', array_merge($contract, [
            'student_id' => $secondStudent->id,
            'status' => 'pending',
        ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('bed_slot_id');

        $this->postJson('/dorm-contracts', $contract + ['student_id' => $secondStudent->id])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('bed_slot_id');

        $contractId = $firstContract->json('data.id');

        $this->patchJson("/dorm-contracts/{$contractId}", ['status' => 'completed'])
            ->assertOk();

        $this->assertDatabaseHas('bed_slots', [
            'id' => $bedSlot->id,
            'status' => 'available',
        ]);
    }

    public function test_guest_cannot_create_a_dorm_room(): void
    {
        $this->postJson('/dorm-rooms', [])->assertUnauthorized();
    }

    public function test_staff_cannot_modify_dormitory_records(): void
    {
        $this->actingAs(User::factory()->create());

        $this->postJson('/dorm-rooms', [])->assertForbidden();
        $this->postJson('/dorm-contracts', [])->assertForbidden();
    }

    public function test_admin_command_promotes_an_existing_account(): void
    {
        $user = User::factory()->create(['email' => 'admin@example.com']);

        $this->artisan('dormitory:make-admin', ['email' => $user->email])
            ->assertExitCode(0);

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'role' => 'admin',
        ]);
    }

    public function test_registration_cannot_assign_admin_role(): void
    {
        $this->post('/register', [
            'name' => 'New Staff',
            'email' => 'new-staff@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'admin',
        ])->assertRedirect('/login');

        $this->assertDatabaseHas('users', [
            'email' => 'new-staff@example.com',
            'role' => 'staff',
        ]);
    }

    public function test_contract_creation_dependencies_exclude_pending_and_occupied_slots(): void
    {
        $this->authenticate();
        $this->seed(DormitorySampleDataSeeder::class);

        $this->getJson('/dorm-contracts/create')
            ->assertOk()
            ->assertJsonCount(2, 'data.bed_slots');
    }

    public function test_dashboard_displays_live_occupancy_and_room_data(): void
    {
        $this->authenticate();
        $this->seed(DormitorySampleDataSeeder::class);

        $this->getJson('/api/home')
            ->assertOk()
            ->assertJsonPath('rooms.0.dorm_building.name', 'Main Building')
            ->assertJsonPath('recentContracts.0.bed_slot.dorm_room.dorm_building.name', 'North Hall');

        $this->get('/')
            ->assertOk()
            ->assertSeeText('Dormitory overview')
            ->assertSeeText('29% of active bed spaces')
            ->assertSeeText('North Hall')
            ->assertSeeText('102')
            ->assertDontSee('BSIS-2026-002');
    }

    public function test_sample_seeder_connects_records_and_synchronizes_bed_statuses(): void
    {
        $this->seed(DormitorySampleDataSeeder::class);

        $this->assertDatabaseCount('students', 5);
        $this->assertDatabaseCount('dorm_buildings', 5);
        $this->assertDatabaseCount('dorm_rooms', 5);
        $this->assertDatabaseCount('bed_slots', 7);
        $this->assertDatabaseCount('dorm_contracts', 5);

        $room = DormRoom::query()
            ->where('room_number', '101')
            ->whereHas('dormBuilding', fn ($query) => $query->where('code', 'MAIN'))
            ->with('dormBuilding', 'bedSlots')
            ->firstOrFail();

        $this->assertSame('Main Building', $room->dormBuilding->name);
        $this->assertCount(2, $room->bedSlots);

        $activeContracts = DormContract::query()
            ->where('status', 'active')
            ->with('student', 'bedSlot')
            ->get();

        $this->assertCount(2, $activeContracts);

        foreach ($activeContracts as $contract) {
            $this->assertSame('occupied', $contract->bedSlot->status);
            $this->assertNotEmpty($contract->student->student_number);
        }

        $pendingContracts = DormContract::query()
            ->where('status', 'pending')
            ->with('bedSlot')
            ->get();

        foreach ($pendingContracts as $contract) {
            $this->assertSame('available', $contract->bedSlot->status);
        }

        $this->seed(DormitorySampleDataSeeder::class);
        $this->assertDatabaseCount('dorm_contracts', 5);
    }

    public function test_service_normalizes_student_and_building_values(): void
    {
        $service = app(DormitoryService::class);

        $building = $service->createBuilding([
            'code' => ' north ',
            'name' => '  nORTh HALL  ',
            'floor_count' => 3,
            'status' => 'active',
        ]);
        $student = $service->createStudent([
            'student_number' => ' stu - 123 ',
            'first_name' => '  Jane  ',
            'last_name' => '  Doe  ',
            'phone' => '+1 (555) 123-4567',
            'status' => 'active',
        ]);

        $this->assertSame('NORTH', $building->code);
        $this->assertSame('North Hall', $building->name);
        $this->assertSame('STU-123', $student->student_number);
        $this->assertSame('+15551234567', $student->phone);
    }

    private function authenticate(): void
    {
        $user = User::factory()->create();
        $user->forceFill(['role' => 'admin'])->save();

        $this->actingAs($user);
    }

    private function createStudent(string $studentNumber): Student
    {
        return Student::query()->create([
            'student_number' => $studentNumber,
            'first_name' => 'Test',
            'last_name' => 'Student',
            'status' => 'active',
        ]);
    }
}
