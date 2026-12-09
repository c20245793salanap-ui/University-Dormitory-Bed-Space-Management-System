<?php

namespace Tests\Feature;

use App\Models\BedSlot;
use App\Models\DormBuilding;
use App\Models\DormContract;
use App\Models\DormRoom;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class DormitoryManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->admin()->create());
    }

    public function test_dashboard_shows_occupancy_and_recent_contracts(): void
    {
        $building = DormBuilding::factory()->create(['building_name' => 'North Hall']);
        $room = DormRoom::factory()->for($building, 'dormBuilding')->create(['room_number' => '201']);
        $slot = BedSlot::factory()->for($room, 'dormRoom')->create([
            'bed_slot' => 'A',
            'status' => 'Occupied',
        ]);
        $student = Student::factory()->create([
            'student_id' => 'BSIS-2026-001',
            'student_name' => 'Juan Dela Cruz',
        ]);
        DormContract::factory()->for($student)->for($slot, 'bedSlot')->create([
            'lease_status' => 'Active',
        ]);

        $this->get(route('dormitory.dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dormitory/Dashboard')
                ->where('occupancyRate', 100)
                ->where('recentContracts.0.student.student_name', 'Juan Dela Cruz')
                ->where('recentContracts.0.bed_slot.dorm_room.dorm_building.building_name', 'North Hall'));
    }

    public function test_student_management_page_lists_records_and_renders_the_form(): void
    {
        Student::factory()->create([
            'student_id' => 'BSIS-2026-010',
            'student_name' => 'Ana Garcia',
        ]);

        $this->get(route('dormitory.students.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dormitory/Manage')
                ->where('definition.title', 'Students')
                ->where('records.data.0.student_id', 'BSIS-2026-010')
                ->where('records.data.0.student_name', 'Ana Garcia'));
    }

    public function test_room_and_bed_slot_tables_show_the_related_building_name(): void
    {
        $building = DormBuilding::factory()->create(['building_name' => 'North Hall']);
        $room = DormRoom::factory()->for($building, 'dormBuilding')->create(['room_number' => '201']);
        $bedSlot = BedSlot::factory()->for($room, 'dormRoom')->create(['bed_slot' => 'A']);
        $student = Student::factory()->create(['student_name' => 'Ana Garcia']);
        DormContract::factory()->for($student)->for($bedSlot, 'bedSlot')->create();

        $this->get(route('dormitory.rooms.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('definition.columns.0.value', 'dorm_building.building_name')
                ->where('records.data.0.dorm_building.building_name', 'North Hall')
                ->where('records.data.0.room_number', '201'));

        $this->get(route('dormitory.bed-slots.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('definition.columns.0.value', 'dorm_room.dorm_building.building_name')
                ->where('records.data.0.dorm_room.dorm_building.building_name', 'North Hall')
                ->where('records.data.0.dorm_room.room_number', '201')
                ->where('records.data.0.bed_slot', 'A'));

        $this->get(route('dormitory.contracts.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('definition.columns.1.value', 'bed_slot.dorm_room.room_number')
                ->where('records.data.0.student.student_name', 'Ana Garcia')
                ->where('records.data.0.bed_slot.dorm_room.room_number', '201')
                ->where('records.data.0.bed_slot.bed_slot', 'A'));
    }

    public function test_archiving_a_student_preserves_the_student_and_contract_history(): void
    {
        $student = Student::factory()->create();
        $contract = DormContract::factory()->for($student)->create();

        $this->post(route('dormitory.students.archive', ['student' => $student->id]))
            ->assertRedirect(route('dormitory.students.index'))
            ->assertSessionHas('success', 'Student archived successfully.');

        $this->assertModelExists($student);
        $this->assertNotNull($student->fresh()->archived_at);
        $this->assertDatabaseHas('dorm_contracts', [
            'id' => $contract->id,
            'student_id' => $student->id,
        ]);
    }

    public function test_archived_students_are_hidden_from_the_active_list_and_can_be_restored(): void
    {
        $student = Student::factory()->create();

        $this->post(route('dormitory.students.archive', ['student' => $student->id]))
            ->assertRedirect(route('dormitory.students.index'));

        $this->get(route('dormitory.students.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('archived', false)
                ->where('records.total', 0));

        $this->get(route('dormitory.students.index', ['archived' => 1]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('archived', true)
                ->where('records.total', 1)
                ->where('records.data.0.id', $student->id));

        $this->post(route('dormitory.students.restore', ['student' => $student->id]))
            ->assertRedirect(route('dormitory.students.index', ['archived' => 1]))
            ->assertSessionHas('success', 'Student restored successfully.');

        $this->assertDatabaseHas('students', [
            'id' => $student->id,
            'archived_at' => null,
        ]);
        $this->get(route('dormitory.students.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('records.total', 1)
                ->where('records.data.0.id', $student->id));
    }

    public function test_archived_students_are_not_offered_for_new_contracts(): void
    {
        $student = Student::factory()->create();

        $this->post(route('dormitory.students.archive', ['student' => $student->id]))
            ->assertRedirect(route('dormitory.students.index'));

        $this->get(route('dormitory.contracts.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('formOptions.student_id', []));
    }

    public function test_archived_buildings_hide_but_preserve_their_descendants_until_restored(): void
    {
        $building = DormBuilding::factory()->create();
        $room = DormRoom::factory()->for($building, 'dormBuilding')->create();
        $bedSlot = BedSlot::factory()->for($room, 'dormRoom')->create();

        $this->post(route('dormitory.buildings.archive', ['building' => $building->id]))
            ->assertRedirect(route('dormitory.buildings.index'))
            ->assertSessionHas('success', 'Building archived successfully.');

        $this->assertModelExists($building);
        $this->assertModelExists($room);
        $this->assertModelExists($bedSlot);
        $this->assertNotNull($building->fresh()->archived_at);
        $this->get(route('dormitory.rooms.index'))
            ->assertInertia(fn (Assert $page) => $page->where('records.total', 0));
        $this->get(route('dormitory.bed-slots.index'))
            ->assertInertia(fn (Assert $page) => $page->where('records.total', 0));

        $this->post(route('dormitory.buildings.restore', ['building' => $building->id]))
            ->assertRedirect(route('dormitory.buildings.index', ['archived' => 1]))
            ->assertSessionHas('success', 'Building restored successfully.');

        $this->assertDatabaseHas('dorm_buildings', [
            'id' => $building->id,
            'archived_at' => null,
        ]);
        $this->get(route('dormitory.rooms.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('records.total', 1)
                ->where('records.data.0.id', $room->id));
        $this->get(route('dormitory.bed-slots.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('records.total', 1)
                ->where('records.data.0.id', $bedSlot->id));
    }

    public function test_room_and_bed_slot_archives_can_be_restored_without_deleting_records(): void
    {
        $room = DormRoom::factory()->create();
        $bedSlot = BedSlot::factory()->for($room, 'dormRoom')->create();

        $this->post(route('dormitory.bed-slots.archive', ['bedSlot' => $bedSlot->id]))
            ->assertRedirect(route('dormitory.bed-slots.index'))
            ->assertSessionHas('success', 'Bed slot archived successfully.');
        $this->post(route('dormitory.bed-slots.restore', ['bedSlot' => $bedSlot->id]))
            ->assertRedirect(route('dormitory.bed-slots.index', ['archived' => 1]))
            ->assertSessionHas('success', 'Bed slot restored successfully.');

        $this->assertModelExists($bedSlot);
        $this->assertDatabaseHas('bed_slots', [
            'id' => $bedSlot->id,
            'archived_at' => null,
        ]);

        $this->post(route('dormitory.rooms.archive', ['room' => $room->id]))
            ->assertRedirect(route('dormitory.rooms.index'))
            ->assertSessionHas('success', 'Room archived successfully.');
        $this->get(route('dormitory.bed-slots.index'))
            ->assertInertia(fn (Assert $page) => $page->where('records.total', 0));

        $this->post(route('dormitory.rooms.restore', ['room' => $room->id]))
            ->assertRedirect(route('dormitory.rooms.index', ['archived' => 1]))
            ->assertSessionHas('success', 'Room restored successfully.');

        $this->assertModelExists($room);
        $this->get(route('dormitory.bed-slots.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('records.total', 1)
                ->where('records.data.0.id', $bedSlot->id));
    }

    public function test_active_buildings_cannot_be_archived_while_beds_are_occupied(): void
    {
        $building = DormBuilding::factory()->create();
        $room = DormRoom::factory()->for($building, 'dormBuilding')->create();
        $bedSlot = BedSlot::factory()->for($room, 'dormRoom')->create([
            'status' => 'Occupied',
        ]);
        DormContract::factory()->for($bedSlot, 'bedSlot')->create([
            'lease_status' => 'Active',
        ]);

        $this->from(route('dormitory.buildings.index'))
            ->post(route('dormitory.buildings.archive', ['building' => $building->id]))
            ->assertRedirect(route('dormitory.buildings.index'))
            ->assertSessionHas('error', 'Archive its active contracts and free its occupied beds before archiving this building.');

        $this->assertDatabaseHas('dorm_buildings', [
            'id' => $building->id,
            'archived_at' => null,
        ]);
    }

    public function test_dashboard_counts_only_active_students(): void
    {
        Student::factory()->create();
        $archivedStudent = Student::factory()->create();

        $this->post(route('dormitory.students.archive', ['student' => $archivedStudent->id]))
            ->assertRedirect(route('dormitory.students.index'));

        $this->get(route('dormitory.dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('studentCount', 1));
    }

    public function test_non_admin_cannot_archive_a_student(): void
    {
        $student = Student::factory()->create();

        $this->actingAs(User::factory()->create(['is_admin' => false]))
            ->post(route('dormitory.students.archive', ['student' => $student->id]))
            ->assertForbidden();

        $this->assertDatabaseHas('students', [
            'id' => $student->id,
            'archived_at' => null,
        ]);
    }

    public function test_delete_endpoints_are_unavailable_for_dormitory_records(): void
    {
        $student = Student::factory()->create();
        $building = DormBuilding::factory()->create();
        $room = DormRoom::factory()->for($building, 'dormBuilding')->create();
        $bedSlot = BedSlot::factory()->for($room, 'dormRoom')->create();
        $contract = DormContract::factory()->for($student)->for($bedSlot, 'bedSlot')->create();

        $this->delete('/students/'.$student->id)->assertMethodNotAllowed();
        $this->delete('/buildings/'.$building->id)->assertMethodNotAllowed();
        $this->delete('/rooms/'.$room->id)->assertMethodNotAllowed();
        $this->delete('/bed-slots/'.$bedSlot->id)->assertMethodNotAllowed();
        $this->delete('/contracts/'.$contract->id)->assertMethodNotAllowed();

        $this->assertModelExists($student);
        $this->assertModelExists($building);
        $this->assertModelExists($room);
        $this->assertModelExists($bedSlot);
        $this->assertModelExists($contract);
    }

    public function test_student_names_reject_numbers_and_other_characters(): void
    {
        $this->from(route('dormitory.students.index'))
            ->post(route('dormitory.students.store'), [
                'student_id' => 'BSIS-2026-099',
                'student_name' => 'Maria 123',
            ])
            ->assertRedirect(route('dormitory.students.index'))
            ->assertSessionHasErrors([
                'student_name' => 'Student name may contain letters and spaces only.',
            ]);

        $this->assertDatabaseCount('students', 0);
    }

    public function test_student_records_can_be_created_and_duplicate_student_ids_are_rejected(): void
    {
        $studentData = [
            'student_id' => ' bsis-2026-002 ',
            'student_name' => '<strong>Maria Santos</strong>',
        ];

        $this->post(route('dormitory.students.store'), $studentData)
            ->assertRedirect(route('dormitory.students.index'));

        $this->assertDatabaseHas('students', [
            'student_id' => 'BSIS-2026-002',
            'student_name' => 'Maria Santos',
        ]);

        $this->from(route('dormitory.students.index'))
            ->post(route('dormitory.students.store'), [
                'student_id' => '<strong>BSIS-2026-002</strong>',
                'student_name' => 'Another Student',
            ])
            ->assertRedirect(route('dormitory.students.index'))
            ->assertSessionHasErrors([
                'student_id' => 'That student ID is already registered.',
            ]);

        $this->assertDatabaseCount('students', 1);
    }

    public function test_room_numbers_are_unique_per_building_not_globally(): void
    {
        $firstBuilding = DormBuilding::factory()->create();
        $secondBuilding = DormBuilding::factory()->create();
        DormRoom::factory()->for($firstBuilding, 'dormBuilding')->create(['room_number' => '101']);

        $this->post(route('dormitory.rooms.store'), [
            'dorm_building_id' => $secondBuilding->id,
            'room_number' => '101',
        ])->assertRedirect(route('dormitory.rooms.index'));

        $this->from(route('dormitory.rooms.index'))
            ->post(route('dormitory.rooms.store'), [
                'dorm_building_id' => $firstBuilding->id,
                'room_number' => '101',
            ])
            ->assertRedirect(route('dormitory.rooms.index'))
            ->assertSessionHasErrors('room_number');

        $this->assertDatabaseCount('dorm_rooms', 2);
    }

    public function test_room_records_can_be_updated(): void
    {
        $building = DormBuilding::factory()->create();
        $room = DormRoom::factory()->for($building, 'dormBuilding')->create([
            'room_number' => '101',
        ]);

        $this->put(route('dormitory.rooms.update', ['room' => $room->id]), [
            'dorm_building_id' => $building->id,
            'room_number' => '102',
        ])->assertRedirect(route('dormitory.rooms.index'));

        $this->assertDatabaseHas('dorm_rooms', [
            'id' => $room->id,
            'room_number' => '102',
        ]);
    }

    public function test_building_names_are_title_cased_before_storage(): void
    {
        $this->post(route('dormitory.buildings.store'), [
            'building_name' => '  mAiN bUiLdInG  ',
        ])->assertRedirect(route('dormitory.buildings.index'));

        $this->assertDatabaseHas('dorm_buildings', [
            'building_name' => 'Main Building',
        ]);
    }

    public function test_contract_end_cannot_be_before_the_start_date(): void
    {
        $student = Student::factory()->create();
        $slot = BedSlot::factory()->create();

        $this->from(route('dormitory.contracts.index'))
            ->post(route('dormitory.contracts.store'), [
                'student_id' => $student->id,
                'bed_slot_id' => $slot->id,
                'monthly_rate' => 99,
                'contract_start' => '2026-12-01',
                'contract_end' => '2026-11-30',
                'security_deposit' => 2500,
                'total_paid' => 0,
                'lease_status' => 'Pending',
            ])
            ->assertRedirect(route('dormitory.contracts.index'))
            ->assertSessionHasErrors('contract_end');

        $this->assertDatabaseCount('dorm_contracts', 0);
    }

    public function test_contracts_can_be_created_for_existing_students_and_bed_slots(): void
    {
        $student = Student::factory()->create();
        $slot = BedSlot::factory()->create();

        $contractData = [
            'student_id' => $student->id,
            'bed_slot_id' => $slot->id,
            'monthly_rate' => 99,
            'contract_start' => '2026-11-01',
            'contract_end' => '2027-05-31',
            'security_deposit' => 2500,
            'total_paid' => 0.08,
            'lease_status' => 'Pending',
        ];

        $this->post(route('dormitory.contracts.store'), $contractData)
            ->assertRedirect(route('dormitory.contracts.index'));

        $this->assertDatabaseHas('dorm_contracts', [
            'student_id' => $student->id,
            'bed_slot_id' => $slot->id,
            'lease_status' => 'Pending',
            'total_paid' => '2599.00',
        ]);
        $this->assertSame(
            '2026-11-01',
            DormContract::query()->firstOrFail()->contract_start->toDateString(),
        );
    }

    public function test_contract_form_marks_total_paid_as_a_calculated_value(): void
    {
        $this->get(route('dormitory.contracts.create'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dormitory/Manage')
                ->where('definition.fields.6.name', 'total_paid')
                ->where('definition.fields.6.readonly', true)
                ->where('definition.fields.2.max', '999999.99')
                ->where('definition.fields.5.max', '999999.99'));
    }

    public function test_contract_rejects_amounts_above_the_digit_limits(): void
    {
        $student = Student::factory()->create();
        $slot = BedSlot::factory()->create();

        $this->from(route('dormitory.contracts.index'))
            ->post(route('dormitory.contracts.store'), [
                'student_id' => $student->id,
                'bed_slot_id' => $slot->id,
                'monthly_rate' => 1000000,
                'contract_start' => '2026-11-01',
                'contract_end' => '2027-05-31',
                'security_deposit' => 1000000,
                'lease_status' => 'Pending',
            ])
            ->assertRedirect(route('dormitory.contracts.index'))
            ->assertSessionHasErrors([
                'monthly_rate' => 'The monthly rate must have at most 6 digits and up to 2 decimal places.',
                'security_deposit' => 'The security deposit must have at most 6 digits and up to 2 decimal places.',
            ]);

        $this->assertDatabaseCount('dorm_contracts', 0);
    }

    public function test_contract_accepts_amounts_with_six_digits_and_two_decimal_places(): void
    {
        $student = Student::factory()->create();
        $slot = BedSlot::factory()->create();

        $this->post(route('dormitory.contracts.store'), [
            'student_id' => $student->id,
            'bed_slot_id' => $slot->id,
            'monthly_rate' => '999999.99',
            'contract_start' => '2026-11-01',
            'contract_end' => '2027-05-31',
            'security_deposit' => '999999.99',
            'lease_status' => 'Pending',
        ])->assertRedirect(route('dormitory.contracts.index'));

        $this->assertDatabaseHas('dorm_contracts', [
            'student_id' => $student->id,
            'monthly_rate' => '999999.99',
            'security_deposit' => '999999.99',
            'total_paid' => '1999999.98',
        ]);
    }

    public function test_contract_rejects_amounts_with_more_than_two_decimal_places(): void
    {
        $student = Student::factory()->create();
        $slot = BedSlot::factory()->create();

        $this->from(route('dormitory.contracts.index'))
            ->post(route('dormitory.contracts.store'), [
                'student_id' => $student->id,
                'bed_slot_id' => $slot->id,
                'monthly_rate' => '123.456',
                'contract_start' => '2026-11-01',
                'contract_end' => '2027-05-31',
                'security_deposit' => '2500.00',
                'lease_status' => 'Pending',
            ])
            ->assertRedirect(route('dormitory.contracts.index'))
            ->assertSessionHasErrors([
                'monthly_rate' => 'The monthly rate must have at most 6 digits and up to 2 decimal places.',
            ]);

        $this->assertDatabaseCount('dorm_contracts', 0);
    }

    public function test_contract_update_rejects_amounts_above_six_digits(): void
    {
        $contract = DormContract::factory()->create();

        $this->from(route('dormitory.contracts.index'))
            ->put(route('dormitory.contracts.update', ['contract' => $contract->id]), [
                'student_id' => $contract->student_id,
                'bed_slot_id' => $contract->bed_slot_id,
                'monthly_rate' => '1000000',
                'contract_start' => '2026-11-01',
                'contract_end' => '2027-05-31',
                'security_deposit' => '2500.00',
                'lease_status' => 'Pending',
            ])
            ->assertRedirect(route('dormitory.contracts.index'))
            ->assertSessionHasErrors([
                'monthly_rate' => 'The monthly rate must have at most 6 digits and up to 2 decimal places.',
            ]);

        $this->assertDatabaseHas('dorm_contracts', [
            'id' => $contract->id,
            'monthly_rate' => $contract->monthly_rate,
        ]);
    }

    public function test_active_contract_lifecycle_synchronizes_bed_occupancy(): void
    {
        $student = Student::factory()->create();
        $secondStudent = Student::factory()->create();
        $slot = BedSlot::factory()->create(['status' => 'Vacant']);
        $contractData = [
            'student_id' => $student->id,
            'bed_slot_id' => $slot->id,
            'monthly_rate' => 99,
            'contract_start' => '2026-11-01',
            'contract_end' => '2027-05-31',
            'security_deposit' => 2500,
            'total_paid' => 0,
            'lease_status' => 'Active',
        ];

        $this->post(route('dormitory.contracts.store'), $contractData)
            ->assertRedirect(route('dormitory.contracts.index'));
        $this->assertDatabaseHas('bed_slots', ['id' => $slot->id, 'status' => 'Occupied']);

        $this->from(route('dormitory.contracts.index'))
            ->post(route('dormitory.contracts.store'), [
                ...$contractData,
                'student_id' => $secondStudent->id,
            ])
            ->assertSessionHasErrors([
                'bed_slot_id' => 'This bed slot already has an active contract.',
            ]);

        $contract = DormContract::query()->firstOrFail();
        $this->put(route('dormitory.contracts.update', ['contract' => $contract->id]), [
            ...$contractData,
            'lease_status' => 'Pending',
        ])->assertRedirect(route('dormitory.contracts.index'));
        $this->assertDatabaseHas('bed_slots', ['id' => $slot->id, 'status' => 'Vacant']);

        $this->put(route('dormitory.contracts.update', ['contract' => $contract->id]), $contractData)
            ->assertRedirect(route('dormitory.contracts.index'));
        $this->assertDatabaseHas('bed_slots', ['id' => $slot->id, 'status' => 'Occupied']);

        $this->post(route('dormitory.contracts.archive', ['contract' => $contract->id]))
            ->assertRedirect(route('dormitory.contracts.index'))
            ->assertSessionHas('success', 'Contract archived successfully.');
        $this->assertModelExists($contract);
        $this->assertNotNull($contract->fresh()->archived_at);
        $this->assertDatabaseHas('bed_slots', ['id' => $slot->id, 'status' => 'Vacant']);

        $this->post(route('dormitory.contracts.restore', ['contract' => $contract->id]))
            ->assertRedirect(route('dormitory.contracts.index', ['archived' => 1]))
            ->assertSessionHas('success', 'Contract restored successfully.');
        $this->assertDatabaseHas('dorm_contracts', [
            'id' => $contract->id,
            'archived_at' => null,
        ]);
        $this->assertDatabaseHas('bed_slots', ['id' => $slot->id, 'status' => 'Occupied']);
    }

    public function test_contract_total_paid_is_recalculated_when_the_contract_is_updated(): void
    {
        $contract = DormContract::factory()->create([
            'monthly_rate' => 99,
            'security_deposit' => 1500,
            'total_paid' => 0,
        ]);

        $this->put(route('dormitory.contracts.update', ['contract' => $contract->id]), [
            'student_id' => $contract->student_id,
            'bed_slot_id' => $contract->bed_slot_id,
            'monthly_rate' => 99,
            'contract_start' => $contract->contract_start->toDateString(),
            'contract_end' => $contract->contract_end->toDateString(),
            'security_deposit' => 1800,
            'total_paid' => 0.08,
            'lease_status' => 'Pending',
        ])->assertRedirect(route('dormitory.contracts.index'));

        $this->assertDatabaseHas('dorm_contracts', [
            'id' => $contract->id,
            'monthly_rate' => '99.00',
            'security_deposit' => '1800.00',
            'total_paid' => '1899.00',
        ]);
    }

    public function test_contract_creation_requires_an_available_bed_slot(): void
    {
        $student = Student::factory()->create();
        $slot = BedSlot::factory()->create(['status' => 'Occupied']);

        $this->from(route('dormitory.contracts.index'))
            ->post(route('dormitory.contracts.store'), [
                'student_id' => $student->id,
                'bed_slot_id' => $slot->id,
                'monthly_rate' => 99,
                'contract_start' => '2026-11-01',
                'contract_end' => '2027-05-31',
                'security_deposit' => 2500,
                'total_paid' => 0,
                'lease_status' => 'Pending',
            ])
            ->assertRedirect(route('dormitory.contracts.index'))
            ->assertSessionHasErrors([
                'bed_slot_id' => 'This bed slot is no longer vacant. Choose an available bed slot.',
            ]);

        $this->assertDatabaseCount('dorm_contracts', 0);
    }

    public function test_contract_sign_off_is_rejected_if_the_bed_slot_is_no_longer_vacant(): void
    {
        $contract = DormContract::factory()->create([
            'lease_status' => 'Pending',
        ]);
        BedSlot::query()->whereKey($contract->bed_slot_id)->update(['status' => 'Occupied']);

        $this->from(route('dormitory.contracts.index'))
            ->put(route('dormitory.contracts.update', ['contract' => $contract->id]), [
                'student_id' => $contract->student_id,
                'bed_slot_id' => $contract->bed_slot_id,
                'monthly_rate' => $contract->monthly_rate,
                'contract_start' => $contract->contract_start->toDateString(),
                'contract_end' => $contract->contract_end->toDateString(),
                'security_deposit' => $contract->security_deposit,
                'total_paid' => $contract->total_paid,
                'lease_status' => 'Active',
            ])
            ->assertRedirect(route('dormitory.contracts.index'))
            ->assertSessionHasErrors([
                'bed_slot_id' => 'This bed slot is no longer vacant. Choose an available bed slot.',
            ]);

        $this->assertDatabaseHas('dorm_contracts', [
            'id' => $contract->id,
            'lease_status' => 'Pending',
        ]);
        $this->assertDatabaseHas('bed_slots', [
            'id' => $contract->bed_slot_id,
            'status' => 'Occupied',
        ]);
    }

    public function test_contract_edit_form_formats_dates_for_date_inputs(): void
    {
        $contract = DormContract::factory()->create([
            'contract_start' => '2026-11-01',
            'contract_end' => '2027-05-31',
        ]);

        $this->get(route('dormitory.contracts.edit', [
            'contract' => $contract->id,
        ]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dormitory/Manage')
                ->where('editing.contract_start', '2026-11-01')
                ->where('editing.contract_end', '2027-05-31'));
    }

    public function test_archived_active_contract_cannot_be_restored_when_bed_is_occupied(): void
    {
        $building = DormBuilding::factory()->create();
        $room = DormRoom::factory()->for($building, 'dormBuilding')->create();
        $bedSlot = BedSlot::factory()->for($room, 'dormRoom')->create();
        $contract = DormContract::factory()->for($bedSlot, 'bedSlot')->create([
            'lease_status' => 'Active',
        ]);

        $this->post(route('dormitory.contracts.archive', ['contract' => $contract->id]))
            ->assertRedirect(route('dormitory.contracts.index'));

        $otherStudent = Student::factory()->create();
        DormContract::factory()->for($otherStudent)->for($bedSlot, 'bedSlot')->create([
            'lease_status' => 'Active',
        ]);

        $this->from(route('dormitory.contracts.index', ['archived' => 1]))
            ->post(route('dormitory.contracts.restore', ['contract' => $contract->id]))
            ->assertRedirect(route('dormitory.contracts.index', ['archived' => 1]))
            ->assertSessionHas('error', 'This active contract cannot be restored because its bed is occupied or archived.');

        $this->assertNotNull($contract->fresh()->archived_at);
    }
}
