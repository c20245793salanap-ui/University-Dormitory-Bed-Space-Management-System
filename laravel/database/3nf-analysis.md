# Dormitory Occupancy Data: 3NF Analysis

## Unnormalized relation

The source relation is:

`dorm_raw_occupancy(contract_id, student_id, student_name, dorm_building, room_number, bed_slot, monthly_rate, contract_start, contract_end, security_deposit, total_paid, lease_status)`

Each row represents a contract, but it repeats descriptive data for the student, building, room, and bed slot. A student with multiple contracts repeats their name; each contract in the same building repeats the building name; rooms and bed slots are repeated across contract history. This makes updates inconsistent and makes deleting a contract risk deleting the only copy of a student's or room's descriptive data.

## Functional dependencies

The intended dependencies are:

- `contract_id -> student_id, bed_slot_id, monthly_rate, contract_start, contract_end, security_deposit, total_paid, lease_status`
- `student_id -> student_name`
- `building_id -> building_name`
- `(building_id, room_number) -> dorm_room_id`
- `(dorm_room_id, bed_slot) -> bed_slot_id, bed_status`
- `bed_slot_id -> dorm_room_id, bed_slot, bed_status`

The flat relation therefore contains transitive dependencies such as `contract_id -> student_id -> student_name` and `contract_id -> bed_slot_id -> dorm_room_id -> building_id -> building_name`. Building and room attributes depend on their own identifiers, not directly on the contract key.

## 3NF decomposition

The application stores the domain data in five tables:

1. `students`: student identifier and student attributes. `student_number` is unique; names are stored with the student, not repeated on contracts.
2. `dorm_buildings`: building code and name. The building name is unique.
3. `dorm_rooms`: room attributes and `dorm_building_id`. `(dorm_building_id, room_number)` is unique.
4. `bed_slots`: bed label/number, status, and `dorm_room_id`. `(dorm_room_id, slot_number)` is unique.
5. `dorm_contracts`: student and bed-slot foreign keys plus contract dates, rate, deposit, amount paid, and lease status.

Each table's non-key attributes describe that table's key; room and building facts are not stored in contracts, and student facts are not repeated there. Foreign keys connect contracts to students and bed slots, bed slots to rooms, and rooms to buildings. This removes the partial and transitive dependencies in the raw relation and gives the domain schema 3NF structure.

## Status and sample-data mapping

The raw `bed_slot` labels `A`, `B`, and so on are represented as `slot_number` values `1`, `2`, and so on within a room. Contract status is stored in `dorm_contracts.status`; bed status is stored in `bed_slots.status`. Active contracts occupy their bed slots. Pending contracts leave the bed physically available, but their slots are reserved from being assigned to another pending or active contract.

Framework tables such as `users`, `sessions`, `cache`, and `password_reset_tokens` support Laravel and are separate from the five-table dormitory domain decomposition.
